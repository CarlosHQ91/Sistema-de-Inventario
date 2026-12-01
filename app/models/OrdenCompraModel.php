<?php
class OrdenCompraModel extends BaseModel {
    protected string $table = 'ordenes_compra';
    protected bool $softDelete = false;

    public function getAllWithDetails(array $filters = []): array {
        $sql = "SELECT oc.*,
                       p.nombre AS proveedor_nombre,
                       p.rif_nit AS proveedor_rif,
                       u.usuario AS creador_nombre,
                       (SELECT COUNT(*) FROM ordenes_compra_detalle ocd WHERE ocd.orden_id = oc.id) AS total_items,
                       (SELECT COALESCE(SUM(ocd.cantidad), 0) FROM ordenes_compra_detalle ocd WHERE ocd.orden_id = oc.id) AS total_unidades,
                       (SELECT COALESCE(SUM(ocd.cantidad_recibida), 0) FROM ordenes_compra_detalle ocd WHERE ocd.orden_id = oc.id) AS total_unidades_recibidas
                FROM ordenes_compra oc
                INNER JOIN proveedores p ON p.id = oc.proveedor_id
                LEFT JOIN usuarios u ON u.id = oc.created_by
                WHERE 1=1";

        $params = [];

        if (!empty($filters['proveedor_id'])) {
            $sql .= " AND oc.proveedor_id = ?";
            $params[] = (int)$filters['proveedor_id'];
        }

        if (!empty($filters['estado'])) {
            $sql .= " AND oc.estado = ?";
            $params[] = $filters['estado'];
        }

        if (!empty($filters['fecha_desde'])) {
            $sql .= " AND DATE(oc.created_at) >= ?";
            $params[] = $filters['fecha_desde'];
        }

        if (!empty($filters['fecha_hasta'])) {
            $sql .= " AND DATE(oc.created_at) <= ?";
            $params[] = $filters['fecha_hasta'];
        }

        $sql .= " ORDER BY oc.id DESC";

        return $this->db->fetchAll($sql, $params);
    }

    public function findByIdWithDetails(int $id): array|false {
        $orden = $this->db->fetch(
            "SELECT oc.*,
                    p.nombre AS proveedor_nombre,
                    p.razon_social AS proveedor_razon_social,
                    p.rif_nit AS proveedor_rif,
                    p.telefono AS proveedor_telefono,
                    p.email AS proveedor_email,
                    p.direccion AS proveedor_direccion,
                    p.dias_credito AS proveedor_dias_credito,
                    u.usuario AS creador_nombre
             FROM ordenes_compra oc
             INNER JOIN proveedores p ON p.id = oc.proveedor_id
             LEFT JOIN usuarios u ON u.id = oc.created_by
             WHERE oc.id = ? LIMIT 1",
            [$id]
        );

        if (!$orden) {
            return false;
        }

        $orden['detalles'] = $this->db->fetchAll(
            "SELECT ocd.*,
                    p.nombre AS producto_nombre,
                    p.sku AS producto_sku,
                    p.tiene_lote,
                    um.abreviatura AS unidad_abreviatura
             FROM ordenes_compra_detalle ocd
             INNER JOIN productos p ON p.id = ocd.producto_id
             INNER JOIN unidades_medida um ON um.id = p.unidad_medida_id
             WHERE ocd.orden_id = ?
             ORDER BY ocd.id ASC",
            [$id]
        );

        return $orden;
    }

    public function crearOrden(array $header, array $detalles): int {
        $stockService = new StockService();
        $numero = $stockService->siguienteCorrelativo('compras');

        $this->db->beginTransaction();
        try {
            $subtotalGeneral = 0.0;
            foreach ($detalles as $d) {
                $subtotalGeneral += ((float)$d['cantidad'] * (float)$d['precio_unitario']);
            }
            $impuestoPorcentaje = (float)($header['impuesto_porcentaje'] ?? 13.0);
            $impuestoGeneral    = $subtotalGeneral * ($impuestoPorcentaje / 100);
            $totalGeneral       = $subtotalGeneral + $impuestoGeneral;

            $stmt = $this->db->getConnection()->prepare(
                "INSERT INTO ordenes_compra (numero, proveedor_id, estado, subtotal, impuesto, total, notas, fecha_esperada, created_by)
                 VALUES (?, ?, 'borrador', ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $numero,
                (int)$header['proveedor_id'],
                $subtotalGeneral,
                $impuestoGeneral,
                $totalGeneral,
                $header['notas'] ?: null,
                $header['fecha_esperada'] ?: null,
                $header['created_by']
            ]);
            $ordenId = (int)$this->db->lastInsertId();

            $stmtDet = $this->db->getConnection()->prepare(
                "INSERT INTO ordenes_compra_detalle (orden_id, producto_id, cantidad, precio_unitario, subtotal)
                 VALUES (?, ?, ?, ?, ?)"
            );

            foreach ($detalles as $d) {
                $sub = (float)$d['cantidad'] * (float)$d['precio_unitario'];
                $stmtDet->execute([
                    $ordenId,
                    $d['producto_id'],
                    $d['cantidad'],
                    $d['precio_unitario'],
                    $sub
                ]);
            }

            $this->db->commit();
            return $ordenId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Cambia el estado solo si la OC se encuentra en uno de los estados
     * permitidos; evita transiciones inválidas o concurrentes.
     */
    public function cambiarEstado(int $id, string $nuevoEstado, array $estadosPermitidos = []): bool {
        $sql    = "UPDATE ordenes_compra SET estado = ? WHERE id = ?";
        $params = [$nuevoEstado, $id];

        if (!empty($estadosPermitidos)) {
            $ph = implode(', ', array_fill(0, count($estadosPermitidos), '?'));
            $sql .= " AND estado IN ({$ph})";
            $params = array_merge($params, $estadosPermitidos);
        }

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() === 1;
    }

    /**
     * Consulta el historial de precios de compra registrados para un producto.
     */
    public function getHistorialPrecios(int $productoId): array {
        return $this->db->fetchAll(
            "SELECT ocd.precio_unitario,
                    ocd.cantidad,
                    oc.numero AS orden_numero,
                    oc.created_at AS fecha,
                    p.nombre AS proveedor_nombre
             FROM ordenes_compra_detalle ocd
             INNER JOIN ordenes_compra oc ON oc.id = ocd.orden_id
             INNER JOIN proveedores p ON p.id = oc.proveedor_id
             WHERE ocd.producto_id = ?
             ORDER BY oc.created_at DESC
             LIMIT 10",
            [$productoId]
        );
    }
}

