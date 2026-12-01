<?php
class ExistenciaModel extends BaseModel {
    protected string $table = 'existencias';
    protected bool $softDelete = false;

    public function getValorizadas(array $filters = []): array {
        $sql = "SELECT * FROM v_existencias_valorizadas WHERE 1=1";
        $params = [];

        if (!empty($filters['almacen_id'])) {
            $sql .= " AND almacen = (SELECT nombre FROM almacenes WHERE id = ?)";
            $params[] = (int)$filters['almacen_id'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (nombre LIKE ? OR sku LIKE ? OR codigo_barras LIKE ?)";
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql .= " ORDER BY categoria, nombre ASC";
        return $this->db->fetchAll($sql, $params);
    }

    public function getTotalesValorizados(?int $almacenId = null): array {
        $sql = "SELECT COUNT(DISTINCT id) AS total_productos,
                       COALESCE(SUM(cantidad), 0) AS total_unidades,
                       COALESCE(SUM(valor_total), 0) AS total_costo_valorizado,
                       COALESCE(SUM(precio_venta * cantidad), 0) AS total_precio_valorizado
                FROM v_existencias_valorizadas
                WHERE 1=1";
        $params = [];
        if (!empty($almacenId)) {
            $sql .= " AND almacen = (SELECT nombre FROM almacenes WHERE id = ?)";
            $params[] = $almacenId;
        }
        return $this->db->fetch($sql, $params) ?: [
            'total_productos' => 0,
            'total_unidades' => 0,
            'total_costo_valorizado' => 0,
            'total_precio_valorizado' => 0
        ];
    }

    public function getAlertasStock(): array {
        return $this->db->fetchAll("SELECT * FROM v_alertas_stock_bajo ORDER BY cantidad ASC");
    }

    public function getPorProductoYAlmacen(int $productoId, int $almacenId): array|false {
        return $this->db->fetch(
            "SELECT * FROM existencias WHERE producto_id = ? AND almacen_id = ? LIMIT 1",
            [$productoId, $almacenId]
        );
    }
}

