<?php
class ClienteModel extends BaseModel {
    protected string $table = 'clientes';

    public function getAll(string $orderBy = 'nombre', string $direction = 'ASC'): array {
        return $this->db->fetchAll(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM ventas v WHERE v.cliente_id = c.id AND v.estado = 'completada') AS total_compras,
                    (SELECT COALESCE(SUM(v.total), 0) FROM ventas v WHERE v.cliente_id = c.id AND v.estado = 'completada') AS total_gastado
             FROM clientes c
             WHERE c.deleted_at IS NULL
             ORDER BY c.es_generico DESC, c.{$orderBy} {$direction}"
        );
    }

    public function getActive(): array {
        return $this->db->fetchAll(
            "SELECT id, nombre, apellido, razon_social, documento, limite_credito, es_generico
             FROM clientes
             WHERE estado = 1 AND deleted_at IS NULL
             ORDER BY es_generico DESC, nombre ASC"
        );
    }

    public function getHistorialCompras(int $clienteId): array {
        return $this->db->fetchAll(
            "SELECT v.*, u.usuario AS vendedor_nombre
             FROM ventas v
             LEFT JOIN usuarios u ON u.id = v.vendedor_id
             WHERE v.cliente_id = ?
             ORDER BY v.created_at DESC
             LIMIT 50",
            [$clienteId]
        );
    }
}

