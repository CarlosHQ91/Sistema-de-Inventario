<?php
class AlmacenModel extends BaseModel {
    protected string $table = 'almacenes';

    public function getAllActive(): array {
        return $this->db->fetchAll(
            "SELECT a.*, s.nombre AS sucursal_nombre
             FROM almacenes a
             INNER JOIN sucursales s ON s.id = a.sucursal_id
             WHERE a.estado = 1 AND a.deleted_at IS NULL
             ORDER BY s.nombre, a.nombre"
        );
    }

    /**
     * Almacén activo de una sucursal (por defecto el de menor ID).
     */
    public function getBySucursal(int $sucursalId): array|false {
        return $this->db->fetch(
            "SELECT * FROM almacenes
             WHERE sucursal_id = ? AND estado = 1 AND deleted_at IS NULL
             ORDER BY id ASC LIMIT 1",
            [$sucursalId]
        );
    }
}

