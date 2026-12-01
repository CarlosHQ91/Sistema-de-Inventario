<?php
class FormaPagoModel extends BaseModel {
    protected string $table = 'formas_pago';
    protected bool $softDelete = false;

    public function getActive(): array {
        return $this->db->fetchAll(
            "SELECT * FROM formas_pago WHERE estado = 1 ORDER BY id ASC"
        );
    }

    public function getAll(string $orderBy = 'nombre', string $dir = 'ASC'): array {
        $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
        return $this->db->fetchAll("SELECT * FROM formas_pago ORDER BY {$orderBy} {$dir}");
    }
}

