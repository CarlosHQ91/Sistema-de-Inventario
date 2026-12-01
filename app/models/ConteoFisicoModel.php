<?php
class ConteoFisicoModel extends BaseModel {
    protected string $table = 'conteos_fisicos';
    protected bool $softDelete = false;

    public function getAllWithDetails(): array {
        return $this->db->fetchAll(
            "SELECT c.*,
                    a.nombre AS almacen_nombre,
                    s.nombre AS sucursal_nombre,
                    u.usuario AS creador_nombre,
                    (SELECT COUNT(*) FROM conteos_detalle cd WHERE cd.conteo_id = c.id) AS total_items,
                    (SELECT COUNT(*) FROM conteos_detalle cd WHERE cd.conteo_id = c.id AND cd.cantidad_contada IS NOT NULL) AS items_contados
             FROM conteos_fisicos c
             INNER JOIN almacenes a ON a.id = c.almacen_id
             INNER JOIN sucursales s ON s.id = a.sucursal_id
             LEFT JOIN usuarios u ON u.id = c.created_by
             ORDER BY c.id DESC"
        );
    }

    public function findByIdWithDetails(int $id): array|false {
        $conteo = $this->db->fetch(
            "SELECT c.*,
                    a.nombre AS almacen_nombre,
                    s.nombre AS sucursal_nombre,
                    u.usuario AS creador_nombre
             FROM conteos_fisicos c
             INNER JOIN almacenes a ON a.id = c.almacen_id
             INNER JOIN sucursales s ON s.id = a.sucursal_id
             LEFT JOIN usuarios u ON u.id = c.created_by
             WHERE c.id = ? LIMIT 1",
            [$id]
        );

        if (!$conteo) {
            return false;
        }

        $conteo['detalles'] = $this->db->fetchAll(
            "SELECT cd.*,
                    p.nombre AS producto_nombre,
                    p.sku AS producto_sku,
                    p.costo AS producto_costo,
                    um.abreviatura AS unidad_abreviatura
             FROM conteos_detalle cd
             INNER JOIN productos p ON p.id = cd.producto_id
             INNER JOIN unidades_medida um ON um.id = p.unidad_medida_id
             WHERE cd.conteo_id = ?
             ORDER BY p.nombre ASC",
            [$id]
        );

        return $conteo;
    }

    public function crearConteo(int $almacenId, ?string $notas, int $userId): int {
        $stockService = new StockService();
        $numero = $stockService->siguienteCorrelativo('conteos');

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->getConnection()->prepare(
                "INSERT INTO conteos_fisicos (numero, almacen_id, estado, notas, created_by)
                 VALUES (?, ?, 'en_progreso', ?, ?)"
            );
            $stmt->execute([$numero, $almacenId, $notas ?: null, $userId]);
            $conteoId = (int)$this->db->lastInsertId();

            // Población automática con existencias actuales del almacén
            $stmtDet = $this->db->getConnection()->prepare(
                "INSERT INTO conteos_detalle (conteo_id, producto_id, cantidad_sistema)
                 SELECT ?, p.id, COALESCE(e.total_stock, 0)
                 FROM productos p
                 LEFT JOIN (
                     SELECT producto_id, SUM(cantidad) AS total_stock
                     FROM existencias
                     WHERE almacen_id = ?
                     GROUP BY producto_id
                 ) e ON e.producto_id = p.id
                 WHERE p.deleted_at IS NULL AND p.estado = 1"
            );
            $stmtDet->execute([$conteoId, $almacenId]);

            $this->db->commit();
            return $conteoId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function guardarConteo(int $conteoId, array $cantidades): void {
        $stmt = $this->db->getConnection()->prepare(
            "UPDATE conteos_detalle SET cantidad_contada = ? WHERE id = ? AND conteo_id = ?"
        );
        foreach ($cantidades as $detalleId => $cant) {
            $val = ($cant !== '' && $cant !== null) ? (float)$cant : null;
            $stmt->execute([$val, (int)$detalleId, $conteoId]);
        }
    }

    /**
     * Aplica el ajuste de inventario generado a partir de las diferencias del conteo.
     */
    public function aplicarAjuste(int $conteoId, int $userId): int {
        $this->db->beginTransaction();
        try {
            // Bloquear el conteo: dos solicitudes simultáneas no deben
            // generar dos ajustes.
            $stmtLock = $this->db->getConnection()->prepare(
                "SELECT id, estado, numero FROM conteos_fisicos WHERE id = ? FOR UPDATE"
            );
            $stmtLock->execute([$conteoId]);
            $lock = $stmtLock->fetch();
            if (!$lock || $lock['estado'] === 'ajustado') {
                throw new Exception("El conteo no existe o ya fue ajustado.");
            }
            if (!in_array($lock['estado'], ['en_progreso', 'completado'], true)) {
                throw new Exception("El conteo está en estado '{$lock['estado']}' y no se puede ajustar.");
            }

            $conteo = $this->findByIdWithDetails($conteoId);

            $detallesAjuste = [];
            foreach ($conteo['detalles'] as $d) {
                if ($d['cantidad_contada'] === null) {
                    continue;
                }
                $diff = (float)$d['diferencia'];
                if ($diff != 0) {
                    $detallesAjuste[] = [
                        'producto_id'      => (int)$d['producto_id'],
                        'almacen_id'       => (int)$conteo['almacen_id'],
                        'cantidad_sistema' => (float)$d['cantidad_sistema'],
                        'cantidad_real'    => (float)$d['cantidad_contada'],
                        'costo_unitario'   => (float)$d['producto_costo'],
                    ];
                }
            }

            if (empty($detallesAjuste)) {
                // No hubo diferencias, solo marcar como completado
                $this->db->getConnection()->prepare(
                    "UPDATE conteos_fisicos SET estado = 'completado'
                     WHERE id = ? AND estado IN ('en_progreso', 'completado')"
                )->execute([$conteoId]);
                $this->db->commit();
                return 0;
            }

            // Crear y aprobar el ajuste dentro de la misma transacción.
            $ajusteModel = new AjusteInventarioModel();
            $ajusteId = $ajusteModel->crearAjuste([
                'motivo'      => 'error_conteo',
                'descripcion' => "Ajuste automático generado por Toma de Inventario Físico {$conteo['numero']}",
                'created_by'  => $userId,
            ], $detallesAjuste, false);

            $ajusteModel->aprobarAjuste($ajusteId, $userId, false);

            $stmtUpd = $this->db->getConnection()->prepare(
                "UPDATE conteos_fisicos SET estado = 'ajustado'
                 WHERE id = ? AND estado IN ('en_progreso', 'completado')"
            );
            $stmtUpd->execute([$conteoId]);
            if ($stmtUpd->rowCount() !== 1) {
                throw new Exception("El conteo cambió de estado durante el ajuste. Intente nuevamente.");
            }

            $this->db->commit();
            return $ajusteId;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}

