<?php
class VentaModel extends BaseModel {
    protected string $table = 'ventas';
    protected bool $softDelete = false;

    public function getAllWithDetails(array $filters = []): array {
        $sql = "SELECT v.*,
                       c.nombre AS cliente_nombre,
                       c.apellido AS cliente_apellido,
                       c.documento AS cliente_documento,
                       u.usuario AS vendedor_nombre,
                       a.nombre AS almacen_nombre,
                       s.nombre AS sucursal_nombre,
                       (SELECT COUNT(*) FROM ventas_detalle vd WHERE vd.venta_id = v.id) AS total_items,
                       (SELECT COALESCE(SUM(vd.cantidad), 0) FROM ventas_detalle vd WHERE vd.venta_id = v.id) AS total_unidades
                FROM ventas v
                INNER JOIN clientes c ON c.id = v.cliente_id
                INNER JOIN usuarios u ON u.id = v.vendedor_id
                INNER JOIN almacenes a ON a.id = v.almacen_id
                INNER JOIN sucursales s ON s.id = a.sucursal_id
                WHERE 1=1";

        $params = [];

        if (!empty($filters['cliente_id'])) {
            $sql .= " AND v.cliente_id = ?";
            $params[] = (int)$filters['cliente_id'];
        }

        if (!empty($filters['estado'])) {
            $sql .= " AND v.estado = ?";
            $params[] = $filters['estado'];
        }

        if (!empty($filters['fecha_desde'])) {
            $sql .= " AND DATE(v.created_at) >= ?";
            $params[] = $filters['fecha_desde'];
        }

        if (!empty($filters['fecha_hasta'])) {
            $sql .= " AND DATE(v.created_at) <= ?";
            $params[] = $filters['fecha_hasta'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (v.numero LIKE ? OR c.nombre LIKE ? OR c.documento LIKE ?)";
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql .= " ORDER BY v.id DESC";

        if (!empty($filters['limit'])) {
            $sql .= " LIMIT " . (int)$filters['limit'];
        } else {
            $sql .= " LIMIT 200";
        }

        return $this->db->fetchAll($sql, $params);
    }

    public function findByIdWithDetails(int $id): array|false {
        $venta = $this->db->fetch(
            "SELECT v.*,
                    c.nombre AS cliente_nombre,
                    c.apellido AS cliente_apellido,
                    c.razon_social AS cliente_razon_social,
                    c.documento AS cliente_documento,
                    c.telefono AS cliente_telefono,
                    c.direccion AS cliente_direccion,
                    u.usuario AS vendedor_nombre,
                    a.nombre AS almacen_nombre,
                    s.nombre AS sucursal_nombre,
                    ua.usuario AS anulador_nombre
             FROM ventas v
             INNER JOIN clientes c ON c.id = v.cliente_id
             INNER JOIN usuarios u ON u.id = v.vendedor_id
             INNER JOIN almacenes a ON a.id = v.almacen_id
             INNER JOIN sucursales s ON s.id = a.sucursal_id
             LEFT JOIN usuarios ua ON ua.id = v.anulada_por
             WHERE v.id = ? LIMIT 1",
            [$id]
        );

        if (!$venta) {
            return false;
        }

        // Detalles
        $venta['detalles'] = $this->db->fetchAll(
            "SELECT vd.*,
                    p.nombre AS producto_nombre,
                    p.sku AS producto_sku,
                    p.codigo_barras AS producto_codigo_barras,
                    um.abreviatura AS unidad_abreviatura,
                    pl.numero_lote AS lote_numero
             FROM ventas_detalle vd
             INNER JOIN productos p ON p.id = vd.producto_id
             INNER JOIN unidades_medida um ON um.id = p.unidad_medida_id
             LEFT JOIN producto_lotes pl ON pl.id = vd.lote_id
             WHERE vd.venta_id = ?
             ORDER BY vd.id ASC",
            [$id]
        );

        // Pagos
        $venta['pagos'] = $this->db->fetchAll(
            "SELECT p.*, fp.nombre AS forma_pago_nombre, fp.tipo AS forma_pago_tipo
             FROM pagos p
             INNER JOIN formas_pago fp ON fp.id = p.forma_pago_id
             WHERE p.venta_id = ?
             ORDER BY p.id ASC",
            [$id]
        );

        return $venta;
    }

    /**
     * Registra una venta completa en POS: descuenta stock en Kardex y almacena pagos.
     */
    public function crearVenta(array $header, array $detalles, array $pagos, int $userId): int {
        $stockService  = new StockService();
        $almacenId     = (int)($header['almacen_id'] ?? 1);

        $this->db->beginTransaction();
        try {
            // Bloquear el turno: no se permite vender sobre un turno cerrado
            // ni durante el cierre del mismo.
            $stmtTurno = $this->db->getConnection()->prepare(
                "SELECT id, estado FROM cajas_turnos WHERE id = ? FOR UPDATE"
            );
            $stmtTurno->execute([(int)$header['turno_id']]);
            $turno = $stmtTurno->fetch();
            if (!$turno || $turno['estado'] !== 'abierto') {
                throw new Exception('El turno de caja no está abierto.');
            }

            $numero = $stockService->siguienteCorrelativo('ventas');

            // Normalizar y validar contra la base de datos: nunca confiar en
            // precios/impuestos/subtotales enviados por el navegador.
            $items            = [];
            $subtotalGeneral  = 0.0;
            $impuestoGeneral  = 0.0;

            foreach ($detalles as $item) {
                $pId   = (int)($item['producto_id'] ?? 0);
                $cant  = round((float)($item['cantidad'] ?? 0), 3);
                $varId = !empty($item['variante_id']) ? (int)$item['variante_id'] : null;
                $loteId = !empty($item['lote_id']) ? (int)$item['lote_id'] : null;

                if ($pId <= 0 || $cant <= 0) {
                    throw new Exception('El carrito contiene un artículo o cantidad inválidos.');
                }

                $prod = $this->db->fetch(
                    "SELECT p.costo, p.precio_venta,
                            COALESCE(i.porcentaje, 0) AS impuesto_porcentaje
                     FROM productos p
                     LEFT JOIN impuestos i ON i.id = p.impuesto_id
                     WHERE p.id = ? AND p.deleted_at IS NULL AND p.estado = 1
                     LIMIT 1",
                    [$pId]
                );
                if (!$prod) {
                    throw new Exception("El producto ID {$pId} no existe o está inactivo.");
                }

                $precio = round((float)$prod['precio_venta'], 2);
                $costo  = (float)$prod['costo'];

                if ($varId !== null) {
                    $variante = $this->db->fetch(
                        "SELECT id, costo, precio_venta FROM producto_variantes
                         WHERE id = ? AND producto_id = ? AND estado = 1 LIMIT 1",
                        [$varId, $pId]
                    );
                    if (!$variante) {
                        throw new Exception("La variante seleccionada del producto ID {$pId} no es válida.");
                    }
                    $precio = round((float)($variante['precio_venta'] ?? $precio), 2);
                    $costo  = (float)($variante['costo'] ?? $costo);
                }

                if ($loteId !== null) {
                    $lote = $this->db->fetch(
                        "SELECT id FROM producto_lotes WHERE id = ? AND producto_id = ? LIMIT 1",
                        [$loteId, $pId]
                    );
                    if (!$lote) {
                        throw new Exception("El lote seleccionado del producto ID {$pId} no es válido.");
                    }
                }

                $bruto  = round($precio * $cant, 2);
                // El precio de venta ya incluye impuestos: el impuesto es la
                // porción contenida en el bruto, no un monto adicional.
                $tasa   = (float)$prod['impuesto_porcentaje'];
                $imp    = $tasa > 0 ? round($bruto * $tasa / (100 + $tasa), 2) : 0.0;

                $items[] = [
                    'producto_id'     => $pId,
                    'variante_id'     => $varId,
                    'lote_id'         => $loteId,
                    'cantidad'        => $cant,
                    'precio_unitario' => $precio,
                    'descuento'       => 0.0,
                    'impuesto'        => $imp,
                    'subtotal'        => $bruto,
                    'costo'           => $costo,
                ];

                $subtotalGeneral += $bruto;
                $impuestoGeneral += $imp;
            }

            if (empty($items)) {
                throw new Exception('El carrito está vacío.');
            }

            $subtotalGeneral  = round($subtotalGeneral, 2);
            $impuestoGeneral  = round($impuestoGeneral, 2);
            $descuentoGeneral = min(max(0, round((float)($header['descuento'] ?? 0), 2)), $subtotalGeneral);
            // El impuesto ya está inmerso en el subtotal; no se suma al total.
            $totalGeneral     = max(0, round($subtotalGeneral - $descuentoGeneral, 2));

            // Validar que los pagos cubran el total y que las formas de pago
            // estén activas. El monto aplicado no puede exceder el total.
            $formasActivas = [];
            foreach ($this->db->fetchAll("SELECT id, tipo FROM formas_pago WHERE estado = 1") as $fp) {
                $formasActivas[(int)$fp['id']] = $fp['tipo'];
            }

            $totalPagado   = 0.0;
            $totalRecibido = 0.0;
            foreach ($pagos as $p) {
                $monto = round((float)($p['monto'] ?? 0), 2);
                if ($monto <= 0) {
                    continue;
                }
                $formaId = (int)($p['forma_pago_id'] ?? 0);
                if (!isset($formasActivas[$formaId])) {
                    throw new Exception('La forma de pago seleccionada no existe o está inactiva.');
                }

                $recibido = array_key_exists('recibido', $p)
                    ? round((float)$p['recibido'], 2)
                    : $monto;

                if ($recibido + 0.001 < $monto) {
                    throw new Exception('El efectivo recibido no cubre el monto del pago.');
                }

                $totalPagado   += $monto;
                $totalRecibido += $recibido;
            }
            if ($totalPagado + 0.001 < $totalGeneral) {
                throw new Exception('El monto pagado es insuficiente para cubrir el total de la venta.');
            }
            if ($totalPagado - 0.01 > $totalGeneral) {
                throw new Exception('El monto aplicado a los pagos excede el total de la venta.');
            }
            if ($totalRecibido + 0.001 < $totalGeneral) {
                throw new Exception('El efectivo recibido no cubre el total de la venta.');
            }

            // 1. Insertar Cabecera de Venta
            $stmtVenta = $this->db->getConnection()->prepare(
                "INSERT INTO ventas (numero, turno_id, cliente_id, vendedor_id, almacen_id, subtotal, descuento, impuesto, total, estado, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'completada', ?)"
            );
            $stmtVenta->execute([
                $numero,
                (int)$header['turno_id'],
                (int)$header['cliente_id'],
                $userId,
                $almacenId,
                $subtotalGeneral,
                $descuentoGeneral,
                $impuestoGeneral,
                $totalGeneral,
                $userId
            ]);
            $ventaId = (int)$this->db->lastInsertId();

            // 2. Insertar Detalles y Descontar Stock vía StockService
            $stmtDet = $this->db->getConnection()->prepare(
                "INSERT INTO ventas_detalle (venta_id, producto_id, variante_id, lote_id, cantidad, precio_unitario, descuento, impuesto, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            foreach ($items as $item) {
                // Costo de salida: costo promedio vigente en el almacén para
                // el producto y variante exactos.
                $varCond = $item['variante_id'] !== null
                    ? "= ?"
                    : "IS NULL";
                $paramsExist = [$item['producto_id'], $almacenId];
                if ($item['variante_id'] !== null) {
                    $paramsExist[] = $item['variante_id'];
                }
                $existencia = $this->db->fetch(
                    "SELECT costo_promedio FROM existencias
                     WHERE producto_id = ? AND almacen_id = ? AND variante_id {$varCond}
                     LIMIT 1",
                    $paramsExist
                );
                $costoUnitario = $existencia
                    ? (float)$existencia['costo_promedio']
                    : (float)$item['costo'];

                $stockService->registrarMovimiento(
                    $item['producto_id'],
                    $almacenId,
                    'salida_venta',
                    $item['cantidad'],
                    $costoUnitario,
                    $item['variante_id'],
                    $item['lote_id'],
                    'venta',
                    $ventaId,
                    "Venta POS {$numero}",
                    $userId
                );

                $stmtDet->execute([
                    $ventaId,
                    $item['producto_id'],
                    $item['variante_id'],
                    $item['lote_id'],
                    $item['cantidad'],
                    $item['precio_unitario'],
                    $item['descuento'],
                    $item['impuesto'],
                    $item['subtotal']
                ]);
            }

            // 3. Insertar Formas de Pago
            $stmtPago = $this->db->getConnection()->prepare(
                "INSERT INTO pagos (venta_id, forma_pago_id, monto, recibido, cambio, referencia, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            foreach ($pagos as $p) {
                $monto = round((float)($p['monto'] ?? 0), 2);
                if ($monto > 0) {
                    $recibido = array_key_exists('recibido', $p)
                        ? round((float)$p['recibido'], 2)
                        : $monto;
                    $recibido = max($recibido, $monto);
                    $cambio   = round(max(0.0, $recibido - $monto), 2);

                    $stmtPago->execute([
                        $ventaId,
                        (int)$p['forma_pago_id'],
                        $monto,
                        $recibido,
                        $cambio,
                        !empty($p['referencia']) ? trim($p['referencia']) : null,
                        $userId
                    ]);
                }
            }

            $this->db->commit();
            return $ventaId;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Anula una venta e ingresa nuevamente los productos al inventario.
     */
    public function anularVenta(int $id, string $motivo, int $userId): bool {
        $stockService = new StockService();
        $this->db->beginTransaction();

        try {
            // Bloquear la venta para evitar anulaciones simultáneas.
            $stmtVenta = $this->db->getConnection()->prepare(
                "SELECT * FROM ventas WHERE id = ? FOR UPDATE"
            );
            $stmtVenta->execute([$id]);
            $venta = $stmtVenta->fetch();

            if (!$venta || $venta['estado'] === 'anulada') {
                throw new Exception("La venta no existe o ya fue anulada.");
            }

            // No se puede anular una venta de un turno ya cerrado.
            $stmtTurno = $this->db->getConnection()->prepare(
                "SELECT id, estado FROM cajas_turnos WHERE id = ? FOR UPDATE"
            );
            $stmtTurno->execute([(int)$venta['turno_id']]);
            $turno = $stmtTurno->fetch();
            if (!$turno || $turno['estado'] !== 'abierto') {
                throw new Exception("No se puede anular una venta de un turno de caja cerrado.");
            }

            $devoluciones = $this->db->fetch(
                "SELECT COUNT(*) AS cnt FROM devoluciones WHERE venta_id = ? AND estado = 'completada'",
                [$id]
            );
            if ((int)($devoluciones['cnt'] ?? 0) > 0) {
                throw new Exception("No se puede anular la venta porque tiene devoluciones registradas.");
            }

            $detalles = $this->db->fetchAll(
                "SELECT vd.*, p.costo AS producto_costo
                 FROM ventas_detalle vd
                 INNER JOIN productos p ON p.id = vd.producto_id
                 WHERE vd.venta_id = ?",
                [$id]
            );

            foreach ($detalles as $item) {
                // Reingreso valorado al costo original de la salida en el
                // Kardex (no al costo promedio actual).
                $costoRow = $this->db->fetch(
                    "SELECT SUM(cantidad * costo_unitario) / NULLIF(SUM(cantidad), 0) AS costo
                     FROM movimientos_inventario
                     WHERE tipo = 'salida_venta'
                       AND referencia_tipo = 'venta'
                       AND referencia_id = ?
                       AND producto_id = ?
                       AND variante_id <=> ?
                       AND lote_id <=> ?",
                    [
                        $id,
                        (int)$item['producto_id'],
                        $item['variante_id'] !== null ? (int)$item['variante_id'] : null,
                        $item['lote_id'] !== null ? (int)$item['lote_id'] : null,
                    ]
                );
                $costoUnitario = ($costoRow && $costoRow['costo'] !== null)
                    ? (float)$costoRow['costo']
                    : (float)($item['producto_costo'] ?? 0);

                $stockService->registrarMovimiento(
                    (int)$item['producto_id'],
                    (int)$venta['almacen_id'],
                    'devolucion_cliente',
                    (float)$item['cantidad'],
                    $costoUnitario,
                    $item['variante_id'] !== null ? (int)$item['variante_id'] : null,
                    $item['lote_id'] !== null ? (int)$item['lote_id'] : null,
                    'anulacion_venta',
                    $id,
                    "Reingreso por anulación de venta {$venta['numero']}: {$motivo}",
                    $userId
                );
            }

            // Reembolso del efectivo cobrado: se registra egreso asociado al
            // turno abierto para que el arqueo lo refleje.
            $rowCash = $this->db->fetch(
                "SELECT COALESCE(SUM(p.monto), 0) AS total
                 FROM pagos p
                 INNER JOIN formas_pago fp ON fp.id = p.forma_pago_id
                 WHERE p.venta_id = ? AND fp.tipo = 'efectivo'",
                [$id]
            );
            $efectivoReembolsado = round((float)($rowCash['total'] ?? 0), 2);
            if ($efectivoReembolsado > 0) {
                $this->db->getConnection()->prepare(
                    "INSERT INTO caja_movimientos (turno_id, tipo, concepto, monto, referencia, created_by)
                     VALUES (?, 'gasto', ?, ?, ?, ?)"
                )->execute([
                    (int)$venta['turno_id'],
                    "Reembolso por anulación de venta {$venta['numero']}: {$motivo}",
                    $efectivoReembolsado,
                    "venta:{$id}",
                    $userId,
                ]);
            }

            $stmt = $this->db->getConnection()->prepare(
                "UPDATE ventas SET estado = 'anulada', motivo_anulacion = ?, anulada_por = ?, anulada_at = NOW()
                 WHERE id = ? AND estado = 'completada'"
            );
            $stmt->execute([$motivo, $userId, $id]);
            if ($stmt->rowCount() !== 1) {
                throw new Exception("La venta cambió de estado durante la anulación. Intente nuevamente.");
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}

