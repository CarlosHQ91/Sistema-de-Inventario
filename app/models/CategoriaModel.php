<?php
class CategoriaModel extends BaseModel {
    protected string $table = 'categorias';

    public function getAllWithParent(): array {
        return $this->db->fetchAll(
            "SELECT c.*, p.nombre AS padre_nombre,
                    (SELECT COUNT(*) FROM productos prod WHERE prod.categoria_id = c.id AND prod.deleted_at IS NULL) AS total_productos
             FROM categorias c
             LEFT JOIN categorias p ON p.id = c.padre_id
             WHERE c.deleted_at IS NULL
             ORDER BY c.nombre ASC"
        );
    }

    public function getActive(): array {
        return $this->db->fetchAll(
            "SELECT id, nombre, padre_id FROM categorias WHERE estado = 1 AND deleted_at IS NULL ORDER BY nombre ASC"
        );
    }

    public function hasProducts(int $id): bool {
        $row = $this->db->fetch(
            "SELECT COUNT(*) AS cnt FROM productos WHERE categoria_id = ? AND deleted_at IS NULL",
            [$id]
        );
        return ((int)($row['cnt'] ?? 0)) > 0;
    }
}

