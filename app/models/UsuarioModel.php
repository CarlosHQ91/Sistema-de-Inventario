<?php
class UsuarioModel extends BaseModel {
    protected string $table = 'usuarios';

    /**
     * Busca un usuario por nombre de usuario o email (y obtiene el nombre del rol).
     */
    public static function findByUsuarioOEmail(string $value): array|false {
        $db = Database::getInstance();
        return $db->fetch(
            "SELECT u.*, r.nombre AS rol_nombre
             FROM usuarios u
             LEFT JOIN roles r ON r.id = u.rol_id
             WHERE (u.usuario = ? OR u.email = ?)
               AND u.deleted_at IS NULL
             LIMIT 1",
            [$value, $value]
        );
    }

    /**
     * Busca un usuario activo por ID para revalidar la sesión en cada petición.
     */
    public static function findActivoById(int $id): array|false {
        $db = Database::getInstance();
        return $db->fetch(
            "SELECT u.*, r.nombre AS rol_nombre
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id AND r.estado = 1
             WHERE u.id = ? AND u.deleted_at IS NULL AND u.estado = 1
             LIMIT 1",
            [$id]
        );
    }

    /**
     * Busca un usuario por ID.
     */
    public function findById(int $id): array|false {
        return $this->db->fetch(
            "SELECT u.*, r.nombre AS rol_nombre
             FROM usuarios u
             LEFT JOIN roles r ON r.id = u.rol_id
             WHERE u.id = ? AND u.deleted_at IS NULL
             LIMIT 1",
            [$id]
        );
    }

    /**
     * Incrementa el contador de intentos fallidos.
     */
    public static function incrementarIntentos(int $id): void {
        $db = Database::getInstance();
        $db->query(
            "UPDATE usuarios SET intentos_fallidos = intentos_fallidos + 1 WHERE id = ?",
            [$id]
        );
    }

    /**
     * Resetea el contador de intentos fallidos.
     */
    public static function resetearIntentos(int $id): void {
        $db = Database::getInstance();
        $db->query(
            "UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?",
            [$id]
        );
    }

    /**
     * Bloquea al usuario por N minutos.
     */
    public static function bloquearUsuario(int $id, int $minutos): void {
        $db = Database::getInstance();
        $db->query(
            "UPDATE usuarios SET bloqueado_hasta = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?",
            [$minutos, $id]
        );
    }

    /**
     * Verifica si el usuario está bloqueado actualmente.
     */
    public static function estaBloqueado(int $id): bool {
        $db  = Database::getInstance();
        $row = $db->fetch(
            "SELECT bloqueado_hasta FROM usuarios WHERE id = ? LIMIT 1",
            [$id]
        );
        if (!$row || empty($row['bloqueado_hasta'])) {
            return false;
        }
        return strtotime($row['bloqueado_hasta']) > time();
    }

    /**
     * Actualiza la marca de tiempo de último acceso.
     */
    public static function actualizarUltimoAcceso(int $id): void {
        $db = Database::getInstance();
        $db->query(
            "UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?",
            [$id]
        );
    }

    /**
     * Retorna todos los usuarios con sus roles y sucursales.
     */
    public function getAllWithDetails(): array {
        return $this->db->fetchAll(
            "SELECT u.*, r.nombre AS rol_nombre, s.nombre AS sucursal_nombre
             FROM usuarios u
             LEFT JOIN roles r ON r.id = u.rol_id
             LEFT JOIN sucursales s ON s.id = u.sucursal_id
             WHERE u.deleted_at IS NULL
             ORDER BY u.id ASC"
        );
    }

    /**
     * Crea un nuevo usuario.
     */
    public function createUsuario(array $data): int {
        $stmt = $this->db->getConnection()->prepare(
            "INSERT INTO usuarios (nombre, apellido, email, usuario, password, rol_id, sucursal_id, estado, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['nombre'],
            $data['apellido'],
            $data['email'],
            $data['usuario'],
            password_hash($data['password'], PASSWORD_BCRYPT),
            (int)$data['rol_id'],
            !empty($data['sucursal_id']) ? (int)$data['sucursal_id'] : null,
            isset($data['estado']) ? (int)$data['estado'] : 1,
            $data['created_by'] ?? null
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Actualiza un usuario existente (con opción de actualizar contraseña si se proporciona).
     */
    public function updateUsuario(int $id, array $data): bool {
        if (!empty($data['password'])) {
            $stmt = $this->db->getConnection()->prepare(
                "UPDATE usuarios SET nombre = ?, apellido = ?, email = ?, usuario = ?, password = ?, rol_id = ?, sucursal_id = ?, estado = ? WHERE id = ?"
            );
            return $stmt->execute([
                $data['nombre'],
                $data['apellido'],
                $data['email'],
                $data['usuario'],
                password_hash($data['password'], PASSWORD_BCRYPT),
                (int)$data['rol_id'],
                !empty($data['sucursal_id']) ? (int)$data['sucursal_id'] : null,
                isset($data['estado']) ? (int)$data['estado'] : 1,
                $id
            ]);
        } else {
            $stmt = $this->db->getConnection()->prepare(
                "UPDATE usuarios SET nombre = ?, apellido = ?, email = ?, usuario = ?, rol_id = ?, sucursal_id = ?, estado = ? WHERE id = ?"
            );
            return $stmt->execute([
                $data['nombre'],
                $data['apellido'],
                $data['email'],
                $data['usuario'],
                (int)$data['rol_id'],
                !empty($data['sucursal_id']) ? (int)$data['sucursal_id'] : null,
                isset($data['estado']) ? (int)$data['estado'] : 1,
                $id
            ]);
        }
    }

    /**
     * Borrado lógico del usuario.
     */
    public function deleteUsuario(int $id): bool {
        if ($id === 1) {
            throw new Exception("No es posible eliminar el superadministrador inicial.");
        }
        $stmt = $this->db->getConnection()->prepare(
            "UPDATE usuarios SET deleted_at = NOW(), estado = 0 WHERE id = ?"
        );
        return $stmt->execute([$id]);
    }

    /**
     * Retorna un array de strings 'modulo.accion' para el rol indicado.
     */
    public static function getPermisosPorRol(int $rolId): array {
        $db   = Database::getInstance();
        $rows = $db->fetchAll(
            "SELECT p.modulo, p.accion
             FROM permisos p
             INNER JOIN rol_permiso rp ON rp.permiso_id = p.id
             WHERE rp.rol_id = ?",
            [$rolId]
        );
        return array_map(fn($r) => $r['modulo'] . '.' . $r['accion'], $rows);
    }
}
