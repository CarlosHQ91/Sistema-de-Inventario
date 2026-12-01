<?php
class AjusteInventarioModel extends BaseModel {
    protected string $table = 'ajustes_inventario';
    protected bool $softDelete = false;

    public function getAllWithDetails(): array {
        return $this->db->fetchAll(
            "SELECT a.*,
                    u.usuario AS creador_nombre,
                    u2.usuario AS aprobador_nombre,
                    (SELECT COUNT(*) FROM ajustes_detalle ad WHERE ad.ajuste_id = a.id) AS total_items,
                    (SELECT COALESCE(SUM(abs(ad.diferencia)), 0) FROM ajustes_detalle ad WHERE ad.ajuste_id = a.id) AS total_unidades_ajustadas
             FROM ajustes_inventario a
             LEFT JOIN usuarios u ON u.id = a.created_by
             LEFT JOIN usuarios u2 ON u2.id = a.aprobado_por
             ORDER BY a.id DESC"
        );
    }

    public function findByIdWithDetails(int $id): array|false {
        $ajuste = $this->db->fetch(
            "SELECT a.*,
                    u.usuario AS creador_nombre,
                    u2.usuario AS aprobador_nombre
             FROM ajustes_inventario a
             LEFT JOIN usuarios u ON u.id = a.created_by
             LEFT JOIN usuarios u2 ON u2.id = a.aprobado_por
             WHERE a.id = ? LIMIT 1",
            [$id]
        );

        if (!$ajuste) {
            return false;
        }

        $ajuste['detalles'] = $this->db->fetchAll(
            "SELECT ad.*,
                    p.nombre AS producto_nombre,
                    p.sku AS producto_sku,
                    um.abreviatura AS unidad_abreviatura,
                    alm.nombre AS almacen_nombre,
                    pl.numero_lote AS lote_numero,
                    pl.fecha_vencimiento AS lote_vencimiento
             FROM ajustes_detalle ad
             INNER JOIN productos p ON p.id = ad.producto_id
             INNER JOIN unidades_medida um ON um.id = p.unidad_medida_id
             INNER JOIN almacenes alm ON alm.id = ad.almacen_id
             LEFT JOIN producto_lotes pl ON pl.id = ad.lote_id
             WHERE ad.ajuste_id = ?
             ORDER BY ad.id ASC",
            [$id]
        );

        return $ajuste;
    }

    public function crearAjuste(array $header, array $detalles, bool $gestionarTransaccion = true): int {
        $stockService = new StockService();

        if ($gestionarTransaccion) {
            $this->db->beginTransaction();
        }
        try {
            $numero = $stockService->siguienteCorrelativo('ajustes');
            $stmt = $this->db->getConnection()->prepare(
                "INSERT INTO ajustes_inventario (numero, motivo, descripcion, estado, created_by)
                 VALUES (?, ?, ?, 'borrador', ?)"
            );
            $stmt->execute([
                $numero,
                $header['motivo'],
                $header['descripcion'] ?: null,
                $header['created_by']
            ]);
            $ajusteId = (int)$this->db->lastInsertId();

            $stmtDet = $this->db->getConnection()->prepare(
                "INSERT INTO ajustes_detalle (ajuste_id, producto_id, lote_id, almacen_id, cantidad_sistema, cantidad_real, costo_unitario)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            foreach ($detalles as $d) {
                $stmtDet->execute([
                    $ajusteId,
                    $d['producto_id'],
                    !empty($d['lote_id']) ? (int)$d['lote_id'] : null,
                    $d['almacen_id'],
                    $d['cantidad_sistema'],
                    $d['cantidad_real'],
                    $d['costo_unitario']
                ]);
            }

            if ($gestionarTransaccion) {
                $this->db->commit();
            }
            return $ajusteId;
        } catch (Exception $e) {
            if ($gestionarTransaccion && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Aprueba un ajuste e impacta el inventario vía StockService.
     */
    public function aprobarAjuste(int $id, int $aprobadoPor, bool $gestionarTransaccion = true): bool {
        $stockService = new StockService();

        if ($gestionarTransaccion) {
            $this->db->beginTransaction();
        }

        try {
            $stmtLock = $this->db->getConnection()->prepare(
                "SELECT id, estado FROM ajustes_inventario WHERE id = ? FOR UPDATE"
            );
            $stmtLock->execute([$id]);
            $ajusteLock = $stmtLock->fetch();
            if (!$ajusteLock || $ajusteLock['estado'] !== 'borrador') {
                throw new Exception("El ajuste no existe o ya no está en estado borrador.");
            }

            $ajuste = $this->findByIdWithDetails($id);

            foreach ($ajuste['detalles'] as $item) {
                $diff = (float)$item['diferencia']; // cantidad_real - cantidad_sistema
                $loteId = !empty($item['lote_id']) ? (int)$item['lote_id'] : null;

                if ($diff < 0 && $loteId !== null) {
                    $stockLote = $this->getStockLoteAlmacen($loteId, (int)$item['almacen_id']);
                    if ($stockLote + 0.0001 < abs($diff)) {
                        throw new Exception(
                            "Stock insuficiente en el lote {$item['lote_numero']}: " .
                            "disponible " . number_format($stockLote, 3) . ", solicitado " . number_format(abs($diff), 3) . "."
                        );
                    }
                }

                if ($diff > 0) {
                    // Entrada
                    $stockService->registrarMovimiento(
                        (int)$item['producto_id'],
                        (int)$item['almacen_id'],
                        'ajuste_entrada',
                        abs($diff),
                        (float)$item['costo_unitario'],
                        null,
                        $loteId,
                        'ajuste',
                        $id,
                        "Ajuste {$ajuste['numero']}: {$ajuste['motivo']}",
                        $aprobadoPor
                    );
                } elseif ($diff < 0) {
                    // Salida
                    $stockService->registrarMovimiento(
                        (int)$item['producto_id'],
                        (int)$item['almacen_id'],
                        'ajuste_salida',
                        abs($diff),
                        (float)$item['costo_unitario'],
                        null,
                        $loteId,
                        'ajuste',
                        $id,
                        "Ajuste {$ajuste['numero']}: {$ajuste['motivo']}",
                        $aprobadoPor
                    );
                }
            }

            $stmtUpd = $this->db->getConnection()->prepare(
                "UPDATE ajustes_inventario 
                 SET estado = 'aprobado', aprobado_por = ?, aprobado_at = NOW() 
                 WHERE id = ? AND estado = 'borrador'"
            );
            $stmtUpd->execute([$aprobadoPor, $id]);
            if ($stmtUpd->rowCount() !== 1) {
                throw new Exception("El ajuste cambió de estado durante la aprobación. Intente nuevamente.");
            }

            if ($gestionarTransaccion) {
                $this->db->commit();
            }
            return true;
        } catch (Exception $e) {
            if ($gestionarTransaccion && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Lotes con existencia disponible (calculada del Kardex) por almacén.
     */
    public function getLotesConStock(): array {
        return $this->db->fetchAll(
            "SELECT l.id, l.producto_id, l.numero_lote, l.fecha_vencimiento, l.costo_unitario,
                    mov.almacen_id, mov.stock
             FROM producto_lotes l
             INNER JOIN productos p ON p.id = l.producto_id
                 AND p.deleted_at IS NULL AND p.tiene_lote = 1
             INNER JOIN (
                 SELECT lote_id, almacen_id,
                        SUM(CASE WHEN tipo IN ('entrada_compra','ajuste_entrada','transferencia_entrada','devolucion_cliente','apertura')
                                 THEN cantidad ELSE -cantidad END) AS stock
                 FROM movimientos_inventario
                 WHERE lote_id IS NOT NULL
                 GROUP BY lote_id, almacen_id
             ) mov ON mov.lote_id = l.id AND mov.stock > 0
             INNER JOIN almacenes a ON a.id = mov.almacen_id AND a.estado = 1
             ORDER BY l.fecha_vencimiento IS NULL, l.fecha_vencimiento ASC, l.numero_lote ASC"
        );
    }

    /**
     * Existencia actual de un lote en un almacén según el Kardex.
     */
    public function getStockLoteAlmacen(int $loteId, int $almacenId): float {
        $row = $this->db->fetch(
            "SELECT COALESCE(SUM(CASE WHEN tipo IN ('entrada_compra','ajuste_entrada','transferencia_entrada','devolucion_cliente','apertura')
                                      THEN cantidad ELSE -cantidad END), 0) AS stock
             FROM movimientos_inventario
             WHERE lote_id = ? AND almacen_id = ?",
            [$loteId, $almacenId]
        );
        return (float)($row['stock'] ?? 0);
    }

    public function cancelarAjuste(int $id): bool {
        $stmt = $this->db->getConnection()->prepare(
            "UPDATE ajustes_inventario SET estado = 'cancelado' WHERE id = ? AND estado = 'borrador'"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }
}

