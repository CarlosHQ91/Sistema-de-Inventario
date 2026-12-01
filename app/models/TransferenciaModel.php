<?php
class TransferenciaModel extends BaseModel {
    protected string $table = 'transferencias';
    protected bool $softDelete = false;

    public function getAllWithDetails(): array {
        return $this->db->fetchAll(
            "SELECT t.*,
                    ao.nombre AS almacen_origen_nombre,
                    so.nombre AS sucursal_origen_nombre,
                    ad.nombre AS almacen_destino_nombre,
                    sd.nombre AS sucursal_destino_nombre,
                    u.usuario AS creador_nombre,
                    (SELECT COUNT(*) FROM transferencias_detalle td WHERE td.transferencia_id = t.id) AS total_items,
                    (SELECT COALESCE(SUM(td.cantidad), 0) FROM transferencias_detalle td WHERE td.transferencia_id = t.id) AS total_unidades
             FROM transferencias t
             INNER JOIN almacenes ao ON ao.id = t.almacen_origen_id
             INNER JOIN sucursales so ON so.id = ao.sucursal_id
             INNER JOIN almacenes ad ON ad.id = t.almacen_destino_id
             INNER JOIN sucursales sd ON sd.id = ad.sucursal_id
             LEFT JOIN usuarios u ON u.id = t.created_by
             ORDER BY t.id DESC"
        );
    }

    public function findByIdWithDetails(int $id): array|false {
        $transf = $this->db->fetch(
            "SELECT t.*,
                    ao.nombre AS almacen_origen_nombre,
                    so.nombre AS sucursal_origen_nombre,
                    ad.nombre AS almacen_destino_nombre,
                    sd.nombre AS sucursal_destino_nombre,
                    u.usuario AS creador_nombre
             FROM transferencias t
             INNER JOIN almacenes ao ON ao.id = t.almacen_origen_id
             INNER JOIN sucursales so ON so.id = ao.sucursal_id
             INNER JOIN almacenes ad ON ad.id = t.almacen_destino_id
             INNER JOIN sucursales sd ON sd.id = ad.sucursal_id
             LEFT JOIN usuarios u ON u.id = t.created_by
             WHERE t.id = ? LIMIT 1",
            [$id]
        );

        if (!$transf) {
            return false;
        }

        $transf['detalles'] = $this->db->fetchAll(
            "SELECT td.*,
                    p.nombre AS producto_nombre,
                    p.sku AS producto_sku,
                    um.abreviatura AS unidad_abreviatura
             FROM transferencias_detalle td
             INNER JOIN productos p ON p.id = td.producto_id
             INNER JOIN unidades_medida um ON um.id = p.unidad_medida_id
             WHERE td.transferencia_id = ?
             ORDER BY td.id ASC",
            [$id]
        );

        return $transf;
    }

    public function crearTransferencia(int $origenId, int $destinoId, ?string $notas, array $detalles, int $userId): int {
        if ($origenId === $destinoId) {
            throw new InvalidArgumentException("El almacén origen y destino no pueden ser el mismo.");
        }

        $stockService = new StockService();
        $numero = $stockService->siguienteCorrelativo('transferencias');

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->getConnection()->prepare(
                "INSERT INTO transferencias (numero, almacen_origen_id, almacen_destino_id, estado, notas, created_by)
                 VALUES (?, ?, ?, 'borrador', ?, ?)"
            );
            $stmt->execute([$numero, $origenId, $destinoId, $notas ?: null, $userId]);
            $transfId = (int)$this->db->lastInsertId();

            $stmtDet = $this->db->getConnection()->prepare(
                "INSERT INTO transferencias_detalle (transferencia_id, producto_id, cantidad, costo_unitario)
                 VALUES (?, ?, ?, ?)"
            );

            foreach ($detalles as $d) {
                $stmtDet->execute([
                    $transfId,
                    $d['producto_id'],
                    $d['cantidad'],
                    $d['costo_unitario']
                ]);
            }

            $this->db->commit();
            return $transfId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function despachar(int $id, int $userId): bool {
        $stockService = new StockService();
        $this->db->beginTransaction();

        try {
            $stmtLock = $this->db->getConnection()->prepare(
                "SELECT id, estado FROM transferencias WHERE id = ? FOR UPDATE"
            );
            $stmtLock->execute([$id]);
            $lock = $stmtLock->fetch();
            if (!$lock || $lock['estado'] !== 'borrador') {
                throw new Exception("La transferencia no existe o no está en borrador.");
            }

            $transf = $this->findByIdWithDetails($id);

            foreach ($transf['detalles'] as $item) {
                $stockService->registrarMovimiento(
                    (int)$item['producto_id'],
                    (int)$transf['almacen_origen_id'],
                    'transferencia_salida',
                    (float)$item['cantidad'],
                    (float)$item['costo_unitario'],
                    null,
                    null,
                    'transferencia',
                    $id,
                    "Envío Transferencia {$transf['numero']} hacia {$transf['almacen_destino_nombre']}",
                    $userId
                );
            }

            $stmtUpd = $this->db->getConnection()->prepare(
                "UPDATE transferencias SET estado = 'en_transito'
                 WHERE id = ? AND estado = 'borrador'"
            );
            $stmtUpd->execute([$id]);
            if ($stmtUpd->rowCount() !== 1) {
                throw new Exception("La transferencia cambió de estado durante el despacho. Intente nuevamente.");
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function recibir(int $id, int $userId): bool {
        $stockService = new StockService();
        $this->db->beginTransaction();

        try {
            $stmtLock = $this->db->getConnection()->prepare(
                "SELECT id, estado FROM transferencias WHERE id = ? FOR UPDATE"
            );
            $stmtLock->execute([$id]);
            $lock = $stmtLock->fetch();
            if (!$lock || $lock['estado'] !== 'en_transito') {
                throw new Exception("La transferencia no está en tránsito para ser recibida.");
            }

            $transf = $this->findByIdWithDetails($id);

            foreach ($transf['detalles'] as $item) {
                $stockService->registrarMovimiento(
                    (int)$item['producto_id'],
                    (int)$transf['almacen_destino_id'],
                    'transferencia_entrada',
                    (float)$item['cantidad'],
                    (float)$item['costo_unitario'],
                    null,
                    null,
                    'transferencia',
                    $id,
                    "Recepción Transferencia {$transf['numero']} desde {$transf['almacen_origen_nombre']}",
                    $userId
                );
            }

            $stmtUpd = $this->db->getConnection()->prepare(
                "UPDATE transferencias SET estado = 'recibida'
                 WHERE id = ? AND estado = 'en_transito'"
            );
            $stmtUpd->execute([$id]);
            if ($stmtUpd->rowCount() !== 1) {
                throw new Exception("La transferencia cambió de estado durante la recepción. Intente nuevamente.");
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function cancelar(int $id, int $userId): bool {
        $stockService = new StockService();
        $this->db->beginTransaction();

        try {
            $stmtLock = $this->db->getConnection()->prepare(
                "SELECT id, estado FROM transferencias WHERE id = ? FOR UPDATE"
            );
            $stmtLock->execute([$id]);
            $lock = $stmtLock->fetch();
            if (!$lock || in_array($lock['estado'], ['recibida', 'cancelada'], true)) {
                throw new Exception("No se puede cancelar una transferencia recibida o ya cancelada.");
            }

            $transf = $this->findByIdWithDetails($id);

            // Si ya estaba en tránsito, revertir las salidas
            if ($transf['estado'] === 'en_transito') {
                foreach ($transf['detalles'] as $item) {
                    $stockService->registrarMovimiento(
                        (int)$item['producto_id'],
                        (int)$transf['almacen_origen_id'],
                        'ajuste_entrada',
                        (float)$item['cantidad'],
                        (float)$item['costo_unitario'],
                        null,
                        null,
                        'transferencia',
                        $id,
                        "Reversión por cancelación de transferencia {$transf['numero']}",
                        $userId
                    );
                }
            }

            $stmtUpd = $this->db->getConnection()->prepare(
                "UPDATE transferencias SET estado = 'cancelada'
                 WHERE id = ? AND estado = ?"
            );
            $stmtUpd->execute([$id, $transf['estado']]);
            if ($stmtUpd->rowCount() !== 1) {
                throw new Exception("La transferencia cambió de estado durante la cancelación. Intente nuevamente.");
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}

