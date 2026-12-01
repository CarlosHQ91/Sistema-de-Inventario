<?php
class UnidadMedidaModel extends BaseModel {
    protected string $table = 'unidades_medida';
    protected bool $softDelete = false;

    public function getActive(): array {
        return $this->db->fetchAll(
            "SELECT id, nombre, abreviatura FROM unidades_medida WHERE estado = 1 ORDER BY nombre ASC"
        );
    }
}

