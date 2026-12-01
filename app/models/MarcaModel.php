<?php
class MarcaModel extends BaseModel {
    protected string $table = 'marcas';

    public function getAllWithCount(): array {
        return $this->db->fetchAll(
            "SELECT m.*,
                    (SELECT COUNT(*) FROM productos prod WHERE prod.marca_id = m.id AND prod.deleted_at IS NULL) AS total_productos
             FROM marcas m
             WHERE m.deleted_at IS NULL
             ORDER BY m.nombre ASC"
        );
    }

    public function getActive(): array {
        return $this->db->fetchAll(
            "SELECT id, nombre FROM marcas WHERE estado = 1 AND deleted_at IS NULL ORDER BY nombre ASC"
        );
    }

    public function hasProducts(int $id): bool {
        $row = $this->db->fetch(
            "SELECT COUNT(*) AS cnt FROM productos WHERE marca_id = ? AND deleted_at IS NULL",
            [$id]
        );
        return ((int)($row['cnt'] ?? 0)) > 0;
    }
}

