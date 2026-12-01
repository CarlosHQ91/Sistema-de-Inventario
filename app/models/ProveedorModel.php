<?php
class ProveedorModel extends BaseModel {
    protected string $table = 'proveedores';

    public function getAll(string $orderBy = 'nombre', string $direction = 'ASC'): array {
        return $this->db->fetchAll(
            "SELECT * FROM proveedores WHERE deleted_at IS NULL ORDER BY {$orderBy} {$direction}"
        );
    }

    public function getActive(): array {
        return $this->db->fetchAll(
            "SELECT id, nombre, razon_social, rif_nit, telefono, email, dias_credito 
             FROM proveedores 
             WHERE estado = 1 AND deleted_at IS NULL 
             ORDER BY nombre ASC"
        );
    }

    public function hasPurchases(int $id): bool {
        $row = $this->db->fetch(
            "SELECT COUNT(*) AS cnt FROM ordenes_compra WHERE proveedor_id = ?",
            [$id]
        );
        return ((int)($row['cnt'] ?? 0)) > 0;
    }
}

