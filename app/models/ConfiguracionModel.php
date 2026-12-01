<?php
class ConfiguracionModel extends BaseModel {
    protected string $table = 'configuracion';
    protected bool $softDelete = false;

    /**
     * Retorna todas las configuraciones como array asociativo clave => valor.
     */
    public function getAllAsMap(): array {
        $rows = $this->db->fetchAll("SELECT clave, valor, descripcion FROM configuracion");
        $map = [];
        foreach ($rows as $r) {
            $map[$r['clave']] = $r['valor'];
        }
        return $map;
    }

    /**
     * Retorna el listado completo de configuraciones con sus descripciones.
     */
    public function getAllRecords(): array {
        return $this->db->fetchAll("SELECT * FROM configuracion ORDER BY id ASC");
    }

    /**
     * Obtiene el valor de una clave específica.
     */
    public function get(string $clave, ?string $default = null): ?string {
        $row = $this->db->fetch("SELECT valor FROM configuracion WHERE clave = ? LIMIT 1", [$clave]);
        return $row ? $row['valor'] : $default;
    }

    /**
     * Actualiza una o varias claves de configuración.
     */
    public function updateMultiple(array $data): void {
        $stmt = $this->db->getConnection()->prepare(
            "UPDATE configuracion SET valor = ?, updated_at = NOW() WHERE clave = ?"
        );
        foreach ($data as $clave => $valor) {
            $stmt->execute([$valor, $clave]);
        }
    }
}

