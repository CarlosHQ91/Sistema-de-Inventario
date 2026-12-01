<?php
class RecepcionModel extends BaseModel {
    protected string $table = 'recepciones';
    protected bool $softDelete = false;

    public function getAllWithDetails(array $filters = []): array {
        $sql = "SELECT r.*,
                       p.nombre AS proveedor_nombre,
                       a.nombre AS almacen_nombre,
                       s.nombre AS sucursal_nombre,
                       oc.numero AS orden_numero,
                       u.usuario AS creador_nombre,
                       (SELECT COUNT(*) FROM recepciones_detalle rd WHERE rd.recepcion_id = r.id) AS total_items,
                       (SELECT COALESCE(SUM(rd.cantidad), 0) FROM recepciones_detalle rd WHERE rd.recepcion_id = r.id) AS total_unidades
                FROM recepciones r
                INNER JOIN proveedores p ON p.id = r.proveedor_id
                INNER JOIN almacenes a ON a.id = r.almacen_id
                INNER JOIN sucursales s ON s.id = a.sucursal_id
                LEFT JOIN ordenes_compra oc ON oc.id = r.orden_id
                LEFT JOIN usuarios u ON u.id = r.created_by
                WHERE 1=1";

        $params = [];

        if (!empty($filters['proveedor_id'])) {
            $sql .= " AND r.proveedor_id = ?";
            $params[] = (int)$filters['proveedor_id'];
        }

        if (!empty($filters['almacen_id'])) {
            $sql .= " AND r.almacen_id = ?";
            $params[] = (int)$filters['almacen_id'];
        }

        if (!empty($filters['fecha_desde'])) {
            $sql .= " AND DATE(r.created_at) >= ?";
            $params[] = $filters['fecha_desde'];
        }

        if (!empty($filters['fecha_hasta'])) {
            $sql .= " AND DATE(r.created_at) <= ?";
            $params[] = $filters['fecha_hasta'];
        }

        $sql .= " ORDER BY r.id DESC";

        return $this->db->fetchAll($sql, $params);
    }

    public function findByIdWithDetails(int $id): array|false {
        $rec = $this->db->fetch(
            "SELECT r.*,
                    p.nombre AS proveedor_nombre,
                    p.rif_nit AS proveedor_rif,
                    a.nombre AS almacen_nombre,
                    s.nombre AS sucursal_nombre,
                    oc.numero AS orden_numero,
                    u.usuario AS creador_nombre
             FROM recepciones r
             INNER JOIN proveedores p ON p.id = r.proveedor_id
             INNER JOIN almacenes a ON a.id = r.almacen_id
             INNER JOIN sucursales s ON s.id = a.sucursal_id
             LEFT JOIN ordenes_compra oc ON oc.id = r.orden_id
             LEFT JOIN usuarios u ON u.id = r.created_by
             WHERE r.id = ? LIMIT 1",
            [$id]
        );

        if (!$rec) {
            return false;
        }

        $rec['detalles'] = $this->db->fetchAll(
            "SELECT rd.*,
                    p.nombre AS producto_nombre,
                    p.sku AS producto_sku,
                    um.abreviatura AS unidad_abreviatura,
                    pl.numero_lote AS lote_numero,
                    pl.fecha_vencimiento AS lote_vencimiento
             FROM recepciones_detalle rd
             INNER JOIN productos p ON p.id = rd.producto_id
             INNER JOIN unidades_medida um ON um.id = p.unidad_medida_id
             LEFT JOIN producto_lotes pl ON pl.id = rd.lote_id
             WHERE rd.recepcion_id = ?
             ORDER BY rd.id ASC",
            [$id]
        );

        return $rec;
    }

    /**
     * Procesa la recepción física de mercadería e impacta directamente el inventario (Kardex).
     */
    public function procesarRecepcion(array $header, array $detalles, int $userId): int {
        $stockService = new StockService();

        $this->db->beginTransaction();
        try {
            $ordenId = !empty($header['orden_id']) ? (int)$header['orden_id'] : null;

            // Bloquear la OC y validar que realmente admita recepciones.
            if ($ordenId !== null) {
                $stmtOc = $this->db->getConnection()->prepare(
                    "SELECT id, numero, estado, proveedor_id FROM ordenes_compra WHERE id = ? FOR UPDATE"
                );
                $stmtOc->execute([$ordenId]);
                $orden = $stmtOc->fetch();
                if (!$orden) {
                    throw new Exception('La orden de compra no existe.');
                }
                if (!in_array($orden['estado'], ['enviada', 'recibida_parcial'], true)) {
                    throw new Exception("La orden de compra está en estado '{$orden['estado']}' y no admite recepciones.");
                }
                if ((int)$orden['proveedor_id'] !== (int)$header['proveedor_id']) {
                    throw new Exception('El proveedor de la recepción no coincide con la orden de compra.');
                }
                $header['orden_numero'] = $orden['numero'];
            }

            $subtotalGeneral = 0.0;
            foreach ($detalles as $d) {
                $cant  = (float)$d['cantidad'];
                $costo = (float)$d['costo_unitario'];
                if ($cant <= 0) {
                    throw new Exception('Las cantidades recibidas deben ser mayores a cero.');
                }
                if ($costo < 0) {
                    throw new Exception('El costo unitario no puede ser negativo.');
                }
                $subtotalGeneral += ($cant * $costo);
            }

            $numero = $stockService->siguienteCorrelativo('recepciones');

            $stmtRec = $this->db->getConnection()->prepare(
                "INSERT INTO recepciones (numero, orden_id, proveedor_id, almacen_id, estado, subtotal, notas, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmtRec->execute([
                $numero,
                $ordenId,
                (int)$header['proveedor_id'],
                (int)$header['almacen_id'],
                'completa',
                $subtotalGeneral,
                $header['notas'] ?: null,
                $userId
            ]);
            $recepcionId = (int)$this->db->lastInsertId();

            $stmtDet = $this->db->getConnection()->prepare(
                "INSERT INTO recepciones_detalle (recepcion_id, producto_id, variante_id, lote_id, cantidad, costo_unitario, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            foreach ($detalles as $item) {
                $pId      = (int)$item['producto_id'];
                $cant     = (float)$item['cantidad'];
                $costo    = (float)$item['costo_unitario'];
                $subtotal = $cant * $costo;
                $loteId   = null;
                $varianteId = !empty($item['variante_id']) ? (int)$item['variante_id'] : null;

                // Validar por línea de OC (no por producto: puede haber
                // líneas duplicadas del mismo producto).
                if ($ordenId !== null) {
                    $lineaId = !empty($item['orden_detalle_id']) ? (int)$item['orden_detalle_id'] : 0;
                    if ($lineaId <= 0) {
                        throw new Exception('Falta la línea de la orden de compra para uno de los productos.');
                    }
                    $stmtLinea = $this->db->getConnection()->prepare(
                        "SELECT * FROM ordenes_compra_detalle
                         WHERE id = ? AND orden_id = ? FOR UPDATE"
                    );
                    $stmtLinea->execute([$lineaId, $ordenId]);
                    $linea = $stmtLinea->fetch();
                    if (!$linea) {
                        throw new Exception('La línea de la orden de compra no existe.');
                    }
                    if ((int)$linea['producto_id'] !== $pId) {
                        throw new Exception('El producto recibido no coincide con la línea de la orden de compra.');
                    }
                    $pendiente = round((float)$linea['cantidad'] - (float)$linea['cantidad_recibida'], 3);
                    if ($pendiente <= 0) {
                        throw new Exception("La línea del producto ID {$pId} ya fue recibida por completo.");
                    }
                    if ($cant > $pendiente + 0.0001) {
                        throw new Exception("No se puede recibir {$cant} del producto ID {$pId}; pendiente: {$pendiente}.");
                    }
                    $varianteId = $linea['variante_id'] !== null ? (int)$linea['variante_id'] : $varianteId;

                    $stmtUpdLinea = $this->db->getConnection()->prepare(
                        "UPDATE ordenes_compra_detalle
                         SET cantidad_recibida = cantidad_recibida + ?
                         WHERE id = ? AND orden_id = ? AND cantidad_recibida + ? <= cantidad + 0.0001"
                    );
                    $stmtUpdLinea->execute([$cant, $lineaId, $ordenId, $cant]);
                    if ($stmtUpdLinea->rowCount() !== 1) {
                        throw new Exception('La línea de la orden de compra cambió durante la recepción. Intente nuevamente.');
                    }
                }

                // Crear o asociar lote si viene especificado
                if (!empty($item['numero_lote'])) {
                    $stmtLote = $this->db->getConnection()->prepare(
                        "INSERT INTO producto_lotes (producto_id, proveedor_id, numero_lote, fecha_vencimiento, fecha_fabricacion, costo_unitario, cantidad_inicial, created_by)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $stmtLote->execute([
                        $pId,
                        (int)$header['proveedor_id'],
                        trim($item['numero_lote']),
                        !empty($item['fecha_vencimiento']) ? $item['fecha_vencimiento'] : null,
                        !empty($item['fecha_fabricacion']) ? $item['fecha_fabricacion'] : null,
                        $costo,
                        $cant,
                        $userId
                    ]);
                    $loteId = (int)$this->db->lastInsertId();
                }

                // Registrar entrada de inventario en Kardex y existencias
                $stockService->registrarMovimiento(
                    $pId,
                    (int)$header['almacen_id'],
                    'entrada_compra',
                    $cant,
                    $costo,
                    $varianteId,
                    $loteId,
                    'recepcion',
                    $recepcionId,
                    "Recepción {$numero}" . (!empty($header['orden_numero']) ? " (OC: {$header['orden_numero']})" : ""),
                    $userId
                );

                // Insertar detalle de recepción
                $stmtDet->execute([
                    $recepcionId,
                    $pId,
                    $varianteId,
                    $loteId,
                    $cant,
                    $costo,
                    $subtotal
                ]);

                // Actualizar costo base en catálogo de productos
                $this->db->getConnection()->prepare(
                    "UPDATE productos SET costo = ? WHERE id = ?"
                )->execute([$costo, $pId]);
            }

            // Recalcular estado por línea y estado global de la OC.
            if ($ordenId !== null) {
                $resumen = $this->db->fetch(
                    "SELECT COUNT(*) AS total_lineas,
                            SUM(CASE WHEN cantidad_recibida >= cantidad - 0.0001 THEN 1 ELSE 0 END) AS completas
                     FROM ordenes_compra_detalle WHERE orden_id = ?",
                    [$ordenId]
                );
                $totalLineas = (int)($resumen['total_lineas'] ?? 0);
                $completas   = (int)($resumen['completas'] ?? 0);
                $nuevoEstado = ($totalLineas > 0 && $completas >= $totalLineas) ? 'recibida' : 'recibida_parcial';

                $stmtEstado = $this->db->getConnection()->prepare(
                    "UPDATE ordenes_compra SET estado = ?
                     WHERE id = ? AND estado IN ('enviada', 'recibida_parcial')"
                );
                $stmtEstado->execute([$nuevoEstado, $ordenId]);
                $estadoActual = $this->db->fetch(
                    "SELECT estado FROM ordenes_compra WHERE id = ?",
                    [$ordenId]
                );
                if (!$estadoActual || $estadoActual['estado'] !== $nuevoEstado) {
                    throw new Exception('La orden de compra cambió de estado durante la recepción.');
                }

                $this->db->getConnection()->prepare(
                    "UPDATE recepciones SET estado = ? WHERE id = ?"
                )->execute([$nuevoEstado === 'recibida' ? 'completa' : 'parcial', $recepcionId]);
            }

            $this->db->commit();
            return $recepcionId;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}

