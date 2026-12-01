<?php
class ProductoVarianteModel extends BaseModel {
    protected string $table = 'producto_variantes';
    protected bool $softDelete = false;

    public function getByProductoId(int $productoId): array {
        return $this->db->fetchAll(
            "SELECT pv.*, 
                    COALESCE(SUM(e.cantidad), 0) AS stock_total
             FROM producto_variantes pv
             LEFT JOIN existencias e ON e.variante_id = pv.id
             WHERE pv.producto_id = ?
             GROUP BY pv.id
             ORDER BY pv.id ASC",
            [$productoId]
        );
    }

    public function deleteByProductoId(int $productoId): void {
        $this->db->query("DELETE FROM producto_variantes WHERE producto_id = ?", [$productoId]);
    }
}

