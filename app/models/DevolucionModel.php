<?php
class DevolucionModel extends BaseModel {
    protected string $table = 'devoluciones';
    protected bool $softDelete = false;

    public function getAllWithDetails(array $filters = []): array {
        $sql = "SELECT d.*,
                       v.numero AS venta_numero,
                       c.nombre AS cliente_nombre,
                       c.apellido AS cliente_apellido,
                       a.nombre AS almacen_nombre,
                       u.usuario AS creador_nombre,
                       (SELECT COUNT(*) FROM devoluciones_detalle dd WHERE dd.devolucion_id = d.id) AS total_items,
                       (SELECT COALESCE(SUM(dd.cantidad), 0) FROM devoluciones_detalle dd WHERE dd.devolucion_id = d.id) AS total_unidades
                FROM devoluciones d
                INNER JOIN ventas v ON v.id = d.venta_id
                INNER JOIN clientes c ON c.id = d.cliente_id
                INNER JOIN almacenes a ON a.id = d.almacen_id
                LEFT JOIN usuarios u ON u.id = d.created_by
                WHERE 1=1";

        $params = [];

        if (!empty($filters['cliente_id'])) {
            $sql .= " AND d.cliente_id = ?";
            $params[] = (int)$filters['cliente_id'];
        }

        if (!empty($filters['fecha_desde'])) {
            $sql .= " AND DATE(d.created_at) >= ?";
            $params[] = $filters['fecha_desde'];
        }

        if (!empty($filters['fecha_hasta'])) {
            $sql .= " AND DATE(d.created_at) <= ?";
            $params[] = $filters['fecha_hasta'];
        }

        $sql .= " ORDER BY d.id DESC";

        return $this->db->fetchAll($sql, $params);
    }

    public function findByIdWithDetails(int $id): array|false {
        $dev = $this->db->fetch(
            "SELECT d.*,
                    v.numero AS venta_numero,
                    c.nombre AS cliente_nombre,
                    c.apellido AS cliente_apellido,
                    c.documento AS cliente_documento,
                    a.nombre AS almacen_nombre,
                    s.nombre AS sucursal_nombre,
                    fp.nombre AS forma_pago_nombre,
                    u.usuario AS creador_nombre
             FROM devoluciones d
             INNER JOIN ventas v ON v.id = d.venta_id
             INNER JOIN clientes c ON c.id = d.cliente_id
             INNER JOIN almacenes a ON a.id = d.almacen_id
             INNER JOIN sucursales s ON s.id = a.sucursal_id
             LEFT JOIN formas_pago fp ON fp.id = d.forma_pago_id
             LEFT JOIN usuarios u ON u.id = d.created_by
             WHERE d.id = ? LIMIT 1",
            [$id]
        );

        if (!$dev) {
            return false;
        }

        $dev['detalles'] = $this->db->fetchAll(
            "SELECT dd.*,
                    p.nombre AS producto_nombre,
                    p.sku AS producto_sku,
                    um.abreviatura AS unidad_abreviatura
             FROM devoluciones_detalle dd
             INNER JOIN productos p ON p.id = dd.producto_id
             INNER JOIN unidades_medida um ON um.id = p.unidad_medida_id
             WHERE dd.devolucion_id = ?
             ORDER BY dd.id ASC",
            [$id]
        );

        return $dev;
    }

    public function crearDevolucion(int $ventaId, string $motivo, array $items, int $userId, ?int $formaPagoId = null, ?int $turnoId = null): int {
        $ventaModel = new VentaModel();
        $venta = $ventaModel->findByIdWithDetails($ventaId);
        if (!$venta || $venta['estado'] === 'anulada') {
            throw new Exception("La venta no existe o ya está anulada.");
        }
        if ($venta['estado'] !== 'completada') {
            throw new Exception("Solo se pueden devolver artículos de ventas completadas.");
        }

        if ($formaPagoId !== null) {
            $forma = $this->db->fetch(
                "SELECT id, tipo FROM formas_pago WHERE id = ? AND estado = 1 LIMIT 1",
                [$formaPagoId]
            );
            if (!$forma) {
                throw new Exception("La forma de reembolso seleccionada no es válida.");
            }
            if ($forma['tipo'] === 'efectivo' && $turnoId === null) {
                throw new Exception("Debe abrir un turno de caja para registrar un reembolso en efectivo.");
            }
        }

        // Detalle autoritativo de la venta (precio y cantidades vendidas)
        $detallesVenta = [];
        foreach ($venta['detalles'] as $vd) {
            $detallesVenta[(int)$vd['id']] = $vd;
        }

        // Cantidades ya devueltas previamente por cada línea de venta
        $devueltas = [];
        $rows = $this->db->fetchAll(
            "SELECT dd.venta_detalle_id, SUM(dd.cantidad) AS cantidad
             FROM devoluciones_detalle dd
             INNER JOIN devoluciones d ON d.id = dd.devolucion_id
             WHERE d.venta_id = ? AND d.estado = 'completada'
               AND dd.venta_detalle_id IS NOT NULL
             GROUP BY dd.venta_detalle_id",
            [$ventaId]
        );
        foreach ($rows as $r) {
            $devueltas[(int)$r['venta_detalle_id']] = (float)$r['cantidad'];
        }

        // Prorratear el descuento de cabecera entre las líneas para reembolsar
        // el neto realmente cobrado, no el bruto.
        $descuentoCabecera = (float)($venta['descuento'] ?? 0);
        $subtotalCabecera  = (float)($venta['subtotal'] ?? 0);

        // Validar y normalizar los ítems antes de abrir la transacción
        $itemsNormalizados = [];
        $totalDevolucion   = 0.0;

        foreach ($items as $it) {
            $vdId = (int)($it['venta_detalle_id'] ?? 0);
            $cant = round((float)($it['cantidad'] ?? 0), 3);

            if ($vdId <= 0 || !isset($detallesVenta[$vdId])) {
                throw new Exception("El artículo seleccionado no pertenece a la venta indicada.");
            }
            if ($cant <= 0) {
                throw new Exception("La cantidad a devolver debe ser mayor a cero.");
            }

            $vd = $detallesVenta[$vdId];
            $pId = (int)$vd['producto_id'];

            if ((int)($it['producto_id'] ?? 0) !== $pId) {
                throw new Exception("El producto no coincide con el detalle de la venta.");
            }

            $vendida   = (float)$vd['cantidad'];
            $yaDevuelta = $devueltas[$vdId] ?? 0.0;
            $disponible = round($vendida - $yaDevuelta, 3);

            if ($cant > $disponible + 0.0001) {
                throw new Exception(
                    "No se puede devolver {$cant} unidad(es) del producto '{$vd['producto_nombre']}'. " .
                    "Cantidad disponible para devolución: {$disponible}."
                );
            }

            $precioBruto  = round((float)$vd['precio_unitario'], 2);
            $subtotalLinea = round((float)$vd['subtotal'], 2);
            $descuentoLinea = ($subtotalCabecera > 0)
                ? round($descuentoCabecera * ($subtotalLinea / $subtotalCabecera), 2)
                : 0.0;
            $netoLinea = round($subtotalLinea - $descuentoLinea, 2);
            $precioNeto = $vendida > 0 ? round($netoLinea / $vendida, 2) : $precioBruto;
            $sub = round($cant * $precioNeto, 2);

            $itemsNormalizados[] = [
                'venta_detalle_id' => $vdId,
                'producto_id'      => $pId,
                'variante_id'      => $vd['variante_id'] !== null ? (int)$vd['variante_id'] : null,
                'lote_id'          => $vd['lote_id'] !== null ? (int)$vd['lote_id'] : null,
                'cantidad'         => $cant,
                'precio_unitario'  => $precioNeto,
                'subtotal'         => $sub,
            ];

            $totalDevolucion += $sub;
            $devueltas[$vdId] = $yaDevuelta + $cant;
        }

        if (empty($itemsNormalizados)) {
            throw new Exception("Debe especificar al menos un artículo a devolver.");
        }

        $stockService = new StockService();
        $this->db->beginTransaction();
        try {
            $stmtLock = $this->db->getConnection()->prepare(
                "SELECT estado, total FROM ventas WHERE id = ? FOR UPDATE"
            );
            $stmtLock->execute([$ventaId]);
            $ventaLock = $stmtLock->fetch();
            if (!$ventaLock || $ventaLock['estado'] !== 'completada') {
                throw new Exception("La venta ya no está disponible para devoluciones.");
            }

            // Revalidar cantidades con la venta bloqueada: dos devoluciones
            // simultáneas de la misma línea no deben superar lo vendido.
            $rowsLock = $this->db->fetchAll(
                "SELECT dd.venta_detalle_id, SUM(dd.cantidad) AS cantidad
                 FROM devoluciones_detalle dd
                 INNER JOIN devoluciones d ON d.id = dd.devolucion_id
                 WHERE d.venta_id = ? AND d.estado = 'completada'
                   AND dd.venta_detalle_id IS NOT NULL
                 GROUP BY dd.venta_detalle_id",
                [$ventaId]
            );
            $devueltasLock = [];
            foreach ($rowsLock as $r) {
                $devueltasLock[(int)$r['venta_detalle_id']] = (float)$r['cantidad'];
            }
            $solicitado = [];
            foreach ($itemsNormalizados as $it) {
                $vdId = $it['venta_detalle_id'];
                $solicitado[$vdId] = ($solicitado[$vdId] ?? 0.0) + $it['cantidad'];
            }
            foreach ($solicitado as $vdId => $cantSolicitada) {
                $vendida = (float)$detallesVenta[$vdId]['cantidad'];
                $disponible = round($vendida - ($devueltasLock[$vdId] ?? 0.0), 3);
                if ($cantSolicitada > $disponible + 0.0001) {
                    throw new Exception("La cantidad a devolver supera el saldo disponible de la línea.");
                }
            }

            $totalDevolucion = round($totalDevolucion, 2);
            $previos = $this->db->fetch(
                "SELECT COALESCE(SUM(dd.subtotal), 0) AS total
                 FROM devoluciones_detalle dd
                 INNER JOIN devoluciones d ON d.id = dd.devolucion_id
                 WHERE d.venta_id = ? AND d.estado = 'completada'",
                [$ventaId]
            );
            $reembolsado = (float)($previos['total'] ?? 0);
            if ($reembolsado + $totalDevolucion > (float)$ventaLock['total'] + 0.01) {
                throw new Exception("La devolución excede el total neto cobrado de la venta.");
            }

            $numero = $stockService->siguienteCorrelativo('devoluciones');

            $stmtDev = $this->db->getConnection()->prepare(
                "INSERT INTO devoluciones (numero, venta_id, cliente_id, almacen_id, motivo, forma_pago_id, turno_id, total, estado, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'completada', ?)"
            );
            $stmtDev->execute([
                $numero,
                $ventaId,
                (int)$venta['cliente_id'],
                (int)$venta['almacen_id'],
                $motivo,
                $formaPagoId,
                $turnoId,
                $totalDevolucion,
                $userId
            ]);
            $devolucionId = (int)$this->db->lastInsertId();

            $stmtDet = $this->db->getConnection()->prepare(
                "INSERT INTO devoluciones_detalle (devolucion_id, venta_detalle_id, producto_id, variante_id, lote_id, cantidad, precio_unitario, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            foreach ($itemsNormalizados as $it) {
                // Reingreso valorado al costo original de la salida en el Kardex
                // para esta venta (evita distorsionar el costo promedio ponderado).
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
                        $ventaId,
                        (int)$it['producto_id'],
                        $it['variante_id'] !== null ? (int)$it['variante_id'] : null,
                        $it['lote_id'] !== null ? (int)$it['lote_id'] : null,
                    ]
                );
                if ($costoRow && $costoRow['costo'] !== null) {
                    $costoUnitario = (float)$costoRow['costo'];
                } else {
                    $varCond = $it['variante_id'] ? "= {$it['variante_id']}" : "IS NULL";
                    $existencia = $this->db->fetch(
                        "SELECT costo_promedio FROM existencias
                         WHERE producto_id = ? AND almacen_id = ? AND variante_id {$varCond}
                         LIMIT 1",
                        [$it['producto_id'], (int)$venta['almacen_id']]
                    );
                    $costoUnitario = $existencia
                        ? (float)$existencia['costo_promedio']
                        : (float)($this->db->fetch(
                            "SELECT costo FROM productos WHERE id = ? LIMIT 1",
                            [$it['producto_id']]
                        )['costo'] ?? 0);
                }

                // Reingreso a inventario en Kardex
                $stockService->registrarMovimiento(
                    $it['producto_id'],
                    (int)$venta['almacen_id'],
                    'devolucion_cliente',
                    $it['cantidad'],
                    $costoUnitario,
                    $it['variante_id'],
                    $it['lote_id'],
                    'devolucion',
                    $devolucionId,
                    "Devolución {$numero} s/ Venta {$venta['numero']}: {$motivo}",
                    $userId
                );

                $stmtDet->execute([
                    $devolucionId,
                    $it['venta_detalle_id'],
                    $it['producto_id'],
                    $it['variante_id'],
                    $it['lote_id'],
                    $it['cantidad'],
                    $it['precio_unitario'],
                    $it['subtotal']
                ]);
            }

            $this->db->commit();
            return $devolucionId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}

