<?php
class MovimientoInventarioModel extends BaseModel {
    protected string $table = 'movimientos_inventario';
    protected bool $softDelete = false;

    public function getKardex(array $filters = []): array {
        $sql = "SELECT m.*,
                       p.nombre AS producto_nombre,
                       p.sku AS producto_sku,
                       u.abreviatura AS unidad_abreviatura,
                       a.nombre AS almacen_nombre,
                       s.nombre AS sucursal_nombre,
                       usr.usuario AS usuario_nombre,
                       pv.nombre AS variante_nombre,
                       pl.numero_lote AS lote_numero
                FROM movimientos_inventario m
                INNER JOIN productos p ON p.id = m.producto_id
                INNER JOIN unidades_medida u ON u.id = p.unidad_medida_id
                INNER JOIN almacenes a ON a.id = m.almacen_id
                INNER JOIN sucursales s ON s.id = a.sucursal_id
                LEFT JOIN usuarios usr ON usr.id = m.created_by
                LEFT JOIN producto_variantes pv ON pv.id = m.variante_id
                LEFT JOIN producto_lotes pl ON pl.id = m.lote_id
                WHERE 1=1";

        $params = [];

        if (!empty($filters['producto_id'])) {
            $sql .= " AND m.producto_id = ?";
            $params[] = (int)$filters['producto_id'];
        }

        if (!empty($filters['almacen_id'])) {
            $sql .= " AND m.almacen_id = ?";
            $params[] = (int)$filters['almacen_id'];
        }

        if (!empty($filters['tipo'])) {
            $sql .= " AND m.tipo = ?";
            $params[] = $filters['tipo'];
        }

        if (!empty($filters['fecha_desde'])) {
            $sql .= " AND DATE(m.created_at) >= ?";
            $params[] = $filters['fecha_desde'];
        }

        if (!empty($filters['fecha_hasta'])) {
            $sql .= " AND DATE(m.created_at) <= ?";
            $params[] = $filters['fecha_hasta'];
        }

        $sql .= " ORDER BY m.id DESC";

        if (!empty($filters['limit'])) {
            $sql .= " LIMIT " . (int)$filters['limit'];
        } else {
            $sql .= " LIMIT 500";
        }

        return $this->db->fetchAll($sql, $params);
    }
}

