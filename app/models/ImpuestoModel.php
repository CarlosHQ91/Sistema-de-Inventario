<?php
class ImpuestoModel extends BaseModel {
    protected string $table = 'impuestos';
    protected bool $softDelete = false;

    public function getActive(): array {
        return $this->db->fetchAll(
            "SELECT id, nombre, porcentaje FROM impuestos WHERE estado = 1 ORDER BY porcentaje ASC"
        );
    }
}

