<?php
class RolModel extends BaseModel {
    protected string $table = 'roles';
    protected bool $softDelete = false;

    /**
     * Retorna roles con el conteo de usuarios asignados.
     */
    public function getAllWithCounts(): array {
        return $this->db->fetchAll(
            "SELECT r.*,
                    (SELECT COUNT(*) FROM usuarios u WHERE u.rol_id = r.id AND u.deleted_at IS NULL) AS total_usuarios,
                    (SELECT COUNT(*) FROM rol_permiso rp WHERE rp.rol_id = r.id) AS total_permisos
             FROM roles r
             ORDER BY r.id ASC"
        );
    }

    /**
     * Retorna todos los permisos disponibles agrupados por módulo.
     */
    public function getAllPermisosGrouped(): array {
        $rows = $this->db->fetchAll("SELECT * FROM permisos ORDER BY modulo ASC, id ASC");
        $grouped = [];
        foreach ($rows as $r) {
            $grouped[$r['modulo']][] = $r;
        }
        return $grouped;
    }

    /**
     * Retorna los IDs de permisos asignados a un rol.
     */
    public function getPermisoIdsByRol(int $rolId): array {
        $rows = $this->db->fetchAll("SELECT permiso_id FROM rol_permiso WHERE rol_id = ?", [$rolId]);
        return array_map(fn($r) => (int)$r['permiso_id'], $rows);
    }

    /**
     * Sincroniza los permisos de un rol dentro de una transacción.
     */
    public function syncPermisos(int $rolId, array $permisoIds): void {
        if ($rolId === 1) {
            // El rol Administrador siempre debe tener todos los permisos
            return;
        }

        $this->db->beginTransaction();
        try {
            // Eliminar permisos actuales
            $this->db->query("DELETE FROM rol_permiso WHERE rol_id = ?", [$rolId]);

            // Insertar nuevos
            if (!empty($permisoIds)) {
                $stmt = $this->db->getConnection()->prepare(
                    "INSERT INTO rol_permiso (rol_id, permiso_id) VALUES (?, ?)"
                );
                foreach ($permisoIds as $pid) {
                    $stmt->execute([$rolId, (int)$pid]);
                }
            }

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}

