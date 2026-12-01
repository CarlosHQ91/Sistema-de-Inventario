<?php
class BaseModel {
    protected Database $db;
    protected string $table = '';
    protected string $primaryKey = 'id';
    protected bool $softDelete = true;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Busca un registro por su clave primaria.
     */
    public function findById(int $id): array|false {
        $deleted = $this->softDelete ? " AND deleted_at IS NULL" : "";
        return $this->db->fetch(
            "SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = ? {$deleted} LIMIT 1",
            [$id]
        );
    }

    /**
     * Retorna todos los registros activos.
     */
    public function findAll(string $orderBy = 'id', string $direction = 'ASC'): array {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $deleted   = $this->softDelete ? " WHERE deleted_at IS NULL" : "";
        return $this->db->fetchAll(
            "SELECT * FROM `{$this->table}` {$deleted} ORDER BY `{$orderBy}` {$direction}"
        );
    }

    /**
     * Crea un nuevo registro y retorna el ID insertado.
     */
    public function create(array $data): int|false {
        if (empty($data)) {
            return false;
        }
        $cols        = array_keys($data);
        $placeholders = implode(', ', array_fill(0, count($cols), '?'));
        $colStr      = implode(', ', array_map(fn($c) => "`{$c}`", $cols));
        $this->db->query(
            "INSERT INTO `{$this->table}` ({$colStr}) VALUES ({$placeholders})",
            array_values($data)
        );
        return (int)$this->db->lastInsertId();
    }

    /**
     * Actualiza un registro por su clave primaria.
     */
    public function update(int $id, array $data): bool {
        if (empty($data)) {
            return false;
        }
        $sets = implode(', ', array_map(fn($c) => "`{$c}` = ?", array_keys($data)));
        $params = array_values($data);
        $params[] = $id;
        return $this->db->execute(
            "UPDATE `{$this->table}` SET {$sets} WHERE `{$this->primaryKey}` = ?",
            $params
        );
    }

    /**
     * Elimina lógicamente un registro (soft delete) o físicamente.
     */
    public function delete(int $id): bool {
        if ($this->softDelete) {
            return $this->db->execute(
                "UPDATE `{$this->table}` SET deleted_at = NOW() WHERE `{$this->primaryKey}` = ?",
                [$id]
            );
        }
        return $this->db->execute(
            "DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = ?",
            [$id]
        );
    }

    /**
     * Paginación: retorna ['data' => [], 'pagination' => []].
     */
    public function paginate(int $page = 1, int $perPage = ITEMS_PER_PAGE, string $where = '', array $params = [], string $orderBy = 'id', string $direction = 'ASC'): array {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $deletedCond = $this->softDelete ? "deleted_at IS NULL" : "1=1";
        $whereCond   = $where ? "({$deletedCond}) AND ({$where})" : $deletedCond;

        $total = (int)($this->db->fetch(
            "SELECT COUNT(*) AS cnt FROM `{$this->table}` WHERE {$whereCond}",
            $params
        )['cnt'] ?? 0);

        $pagination = Helper::paginate($total, $perPage, $page, '');
        $offset     = ($pagination['currentPage'] - 1) * $perPage;

        $stmt = $this->db->getConnection()->prepare(
            "SELECT * FROM `{$this->table}` WHERE {$whereCond} ORDER BY `{$orderBy}` {$direction} LIMIT ? OFFSET ?"
        );
        $pos = 1;
        foreach ($params as $value) {
            $stmt->bindValue($pos++, $value);
        }
        $stmt->bindValue($pos++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($pos++, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $data = $stmt->fetchAll();

        return ['data' => $data, 'pagination' => $pagination];
    }
}
