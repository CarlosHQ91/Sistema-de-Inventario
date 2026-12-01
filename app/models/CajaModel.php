<?php
class CajaModel extends BaseModel {
    protected string $table = 'cajas';
    protected bool $softDelete = false;

    public function getAllCajas(): array {
        return $this->db->fetchAll(
            "SELECT c.*, s.nombre AS sucursal_nombre
             FROM cajas c
             INNER JOIN sucursales s ON s.id = c.sucursal_id
             WHERE c.estado = 1
             ORDER BY c.nombre ASC"
        );
    }

    public function getTurnoAbierto(int $usuarioId): array|false {
        return $this->db->fetch(
            "SELECT ct.*, c.nombre AS caja_nombre, c.sucursal_id AS sucursal_id,
                    s.nombre AS sucursal_nombre
             FROM cajas_turnos ct
             INNER JOIN cajas c ON c.id = ct.caja_id
             INNER JOIN sucursales s ON s.id = c.sucursal_id
             WHERE ct.usuario_id = ? AND ct.estado = 'abierto'
             LIMIT 1",
            [$usuarioId]
        );
    }

    public function getTurnoById(int $turnoId): array|false {
        return $this->db->fetch(
            "SELECT ct.*, c.nombre AS caja_nombre, s.nombre AS sucursal_nombre,
                    u.usuario AS usuario_nombre,
                    uc.usuario AS cerrado_por_nombre,
                    ur.usuario AS revisado_por_nombre
             FROM cajas_turnos ct
             INNER JOIN cajas c ON c.id = ct.caja_id
             INNER JOIN sucursales s ON s.id = c.sucursal_id
             INNER JOIN usuarios u ON u.id = ct.usuario_id
             LEFT JOIN usuarios uc ON uc.id = ct.cerrado_por
             LEFT JOIN usuarios ur ON ur.id = ct.revisado_por
             WHERE ct.id = ? LIMIT 1",
            [$turnoId]
        );
    }

    public function abrirTurno(int $cajaId, int $usuarioId, float $fondoInicial): int {
        $this->db->beginTransaction();
        try {
            // Bloquear la caja física para serializar aperturas concurrentes.
            $stmtCaja = $this->db->getConnection()->prepare(
                "SELECT id FROM cajas WHERE id = ? AND estado = 1 FOR UPDATE"
            );
            $stmtCaja->execute([$cajaId]);
            if (!$stmtCaja->fetch()) {
                throw new Exception('La caja seleccionada no existe o está inactiva.');
            }

            // Un usuario solo puede tener un turno abierto a la vez.
            $stmtPropio = $this->db->getConnection()->prepare(
                "SELECT id, caja_id FROM cajas_turnos
                 WHERE usuario_id = ? AND estado = 'abierto'
                 FOR UPDATE"
            );
            $stmtPropio->execute([$usuarioId]);
            $propio = $stmtPropio->fetch();
            if ($propio) {
                if ((int)$propio['caja_id'] === $cajaId) {
                    $this->db->commit();
                    return (int)$propio['id'];
                }
                throw new Exception('Ya tiene un turno abierto en otra caja. Ciérrelo antes de abrir otro.');
            }

            // Nadie más puede tener abierto un turno sobre la misma caja física.
            $stmtCajaAbierta = $this->db->getConnection()->prepare(
                "SELECT id, usuario_id FROM cajas_turnos
                 WHERE caja_id = ? AND estado = 'abierto'
                 FOR UPDATE"
            );
            $stmtCajaAbierta->execute([$cajaId]);
            $otro = $stmtCajaAbierta->fetch();
            if ($otro) {
                throw new Exception('La caja ya tiene un turno abierto por otro usuario.');
            }

            $stmt = $this->db->getConnection()->prepare(
                "INSERT INTO cajas_turnos (caja_id, usuario_id, fondo_inicial, estado, created_by)
                 VALUES (?, ?, ?, 'abierto', ?)"
            );
            $stmt->execute([$cajaId, $usuarioId, $fondoInicial, $usuarioId]);
            $turnoId = (int)$this->db->lastInsertId();

            $this->db->commit();
            return $turnoId;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Resumen real del turno: ventas, devoluciones en efectivo, movimientos y diferencia.
     */
    public function getResumenTurno(int $turnoId): array {
        $turno = $this->getTurnoById($turnoId);
        if (!$turno) {
            throw new Exception('Turno de caja no encontrado.');
        }

        $rowVentas = $this->db->fetch(
            "SELECT COALESCE(SUM(total), 0) AS total_ventas, COUNT(*) AS num_ventas
             FROM ventas WHERE turno_id = ? AND estado = 'completada'",
            [$turnoId]
        );

        // El efectivo físico ingresó al cajón aunque la venta luego se anule;
        // la anulación registra su propio egreso (gasto) en caja_movimientos.
        $rowEfectivo = $this->db->fetch(
            "SELECT COALESCE(SUM(p.monto), 0) AS total_efectivo
             FROM pagos p
             INNER JOIN ventas v ON v.id = p.venta_id
             INNER JOIN formas_pago fp ON fp.id = p.forma_pago_id
             WHERE v.turno_id = ? AND fp.tipo = 'efectivo'",
            [$turnoId]
        );

        $rowDevEf = $this->db->fetch(
            "SELECT COALESCE(SUM(d.total), 0) AS total_dev
             FROM devoluciones d
             INNER JOIN ventas v ON v.id = d.venta_id
             INNER JOIN formas_pago fp ON fp.id = d.forma_pago_id
             WHERE COALESCE(d.turno_id, v.turno_id) = ? AND d.estado = 'completada'
               AND fp.tipo = 'efectivo'",
            [$turnoId]
        );

        $rowDevTodas = $this->db->fetch(
            "SELECT COALESCE(SUM(d.total), 0) AS total_dev
             FROM devoluciones d
             INNER JOIN ventas v ON v.id = d.venta_id
             WHERE COALESCE(d.turno_id, v.turno_id) = ? AND d.estado = 'completada'",
            [$turnoId]
        );

        $movs = $this->getTotalesMovimientos($turnoId);
        $config = $this->getConfigCierre();

        $totalVentas = (float)$rowVentas['total_ventas'];
        $numVentas   = (int)$rowVentas['num_ventas'];
        $ventasEf    = (float)$rowEfectivo['total_efectivo'];
        $devEf       = (float)$rowDevEf['total_dev'];
        $devTodas    = (float)$rowDevTodas['total_dev'];
        $ingresos    = $movs['ingresos'];
        $retiros     = $movs['retiros'];
        $gastos      = $movs['gastos'];

        $esperado = round(
            (float)$turno['fondo_inicial']
            + $ventasEf
            + $ingresos
            - $devEf
            - $retiros
            - $gastos,
            2
        );

        $contado = $turno['total_efectivo_contado'] !== null
            ? (float)$turno['total_efectivo_contado']
            : null;
        $diferencia = $contado !== null ? round($contado - $esperado, 2) : null;

        // Un turno cerrado conserva la foto financiera original del cierre.
        if ($turno['estado'] === 'cerrado' && $turno['efectivo_esperado'] !== null) {
            $esperado    = (float)$turno['efectivo_esperado'];
            $contado     = $turno['total_efectivo_contado'] !== null ? (float)$turno['total_efectivo_contado'] : null;
            $diferencia  = $turno['diferencia'] !== null ? (float)$turno['diferencia'] : null;
            $totalVentas = (float)$turno['total_ventas'];
            $numVentas   = (int)$turno['num_ventas'];
            $ventasEf    = (float)$turno['total_efectivo_ventas'];
            $devEf       = (float)$turno['total_devoluciones_efectivo'];
            $devTodas    = (float)$turno['total_devoluciones'];
            $ingresos    = (float)$turno['total_ingresos'];
            $retiros     = (float)$turno['total_retiros'];
            $gastos      = (float)$turno['total_gastos'];
        }

        $requiereRevision = $turno['estado'] === 'abierto'
            ? ($config['requiere_supervisor'] && $diferencia !== null && abs($diferencia) > $config['tolerancia'])
            : ($turno['estado_revision'] === 'pendiente');

        return [
            'turno'                 => $turno,
            'total_ventas'          => $totalVentas,
            'num_ventas'            => $numVentas,
            'ventas_efectivo'       => $ventasEf,
            'devoluciones_efectivo' => $devEf,
            'devoluciones_total'    => $devTodas,
            'ingresos'              => $ingresos,
            'retiros'               => $retiros,
            'gastos'                => $gastos,
            'efectivo_esperado'     => $esperado,
            'efectivo_contado'      => $contado,
            'diferencia'            => $diferencia,
            'tolerancia'            => $config['tolerancia'],
            'requiere_supervisor'   => $config['requiere_supervisor'],
            'requiere_revision'     => $requiereRevision,
        ];
    }

    public function getTotalesMovimientos(int $turnoId): array {
        $rows = $this->db->fetchAll(
            "SELECT tipo, COALESCE(SUM(monto), 0) AS total
             FROM caja_movimientos WHERE turno_id = ? GROUP BY tipo",
            [$turnoId]
        );
        $totales = ['ingresos' => 0.0, 'retiros' => 0.0, 'gastos' => 0.0];
        foreach ($rows as $r) {
            if ($r['tipo'] === 'ingreso') {
                $totales['ingresos'] = (float)$r['total'];
            } elseif ($r['tipo'] === 'retiro') {
                $totales['retiros'] = (float)$r['total'];
            } elseif ($r['tipo'] === 'gasto') {
                $totales['gastos'] = (float)$r['total'];
            }
        }
        return $totales;
    }

    public function getMovimientos(int $turnoId): array {
        return $this->db->fetchAll(
            "SELECT cm.*, u.usuario AS usuario_nombre
             FROM caja_movimientos cm
             LEFT JOIN usuarios u ON u.id = cm.created_by
             WHERE cm.turno_id = ?
             ORDER BY cm.id ASC",
            [$turnoId]
        );
    }

    public function registrarMovimiento(int $turnoId, string $tipo, string $concepto, float $monto, ?string $referencia, int $usuarioId, bool $autorizado = false): int {
        $turno = $this->getTurnoById($turnoId);
        if (!$turno || $turno['estado'] !== 'abierto') {
            throw new Exception('El turno no está abierto.');
        }
        if (!$autorizado && (int)$turno['usuario_id'] !== $usuarioId) {
            throw new Exception('Solo puede registrar movimientos en su propio turno.');
        }
        if (!in_array($tipo, ['ingreso', 'retiro', 'gasto'], true)) {
            throw new Exception('Tipo de movimiento inválido.');
        }
        $concepto = trim($concepto);
        if ($concepto === '') {
            throw new Exception('El concepto del movimiento es obligatorio.');
        }
        if ($monto <= 0) {
            throw new Exception('El monto debe ser mayor a cero.');
        }

        $stmt = $this->db->getConnection()->prepare(
            "INSERT INTO caja_movimientos (turno_id, tipo, concepto, monto, referencia, created_by)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $turnoId,
            $tipo,
            $concepto,
            round($monto, 2),
            $referencia ?: null,
            $usuarioId,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function cerrarTurno(int $turnoId, float $efectivoContado, ?string $notas, array $detalleArqueo, int $usuarioId, bool $autorizado = false): array {
        if ($efectivoContado < 0) {
            throw new Exception('El efectivo contado no puede ser negativo.');
        }

        $this->db->beginTransaction();
        try {
            // Bloquear el turno: evita cierres simultáneos y ventas durante el cierre.
            $stmtLock = $this->db->getConnection()->prepare(
                "SELECT * FROM cajas_turnos WHERE id = ? FOR UPDATE"
            );
            $stmtLock->execute([$turnoId]);
            $turno = $stmtLock->fetch();

            if (!$turno || $turno['estado'] !== 'abierto') {
                throw new Exception('El turno no está abierto.');
            }
            if (!$autorizado && (int)$turno['usuario_id'] !== $usuarioId) {
                throw new Exception('Solo puede cerrar su propio turno.');
            }

            $resumen = $this->getResumenTurno($turnoId);
            $diferencia = round($efectivoContado - $resumen['efectivo_esperado'], 2);
            $requiereRevision = $resumen['requiere_supervisor']
                && abs($diferencia) > $resumen['tolerancia'];

            $stmt = $this->db->getConnection()->prepare(
                "UPDATE cajas_turnos SET
                    num_ventas = ?,
                    total_ventas = ?,
                    total_devoluciones = ?,
                    total_devoluciones_efectivo = ?,
                    total_efectivo_ventas = ?,
                    total_ingresos = ?,
                    total_retiros = ?,
                    total_gastos = ?,
                    efectivo_esperado = ?,
                    total_efectivo_contado = ?,
                    diferencia = ?,
                    detalle_arqueo = ?,
                    estado = 'cerrado',
                    estado_revision = ?,
                    cierre_at = NOW(),
                    cerrado_por = ?,
                    notas_cierre = ?
                 WHERE id = ? AND estado = 'abierto'"
            );
            $stmt->execute([
                $resumen['num_ventas'],
                $resumen['total_ventas'],
                $resumen['devoluciones_total'],
                $resumen['devoluciones_efectivo'],
                $resumen['ventas_efectivo'],
                $resumen['ingresos'],
                $resumen['retiros'],
                $resumen['gastos'],
                $resumen['efectivo_esperado'],
                round($efectivoContado, 2),
                $diferencia,
                !empty($detalleArqueo) ? json_encode($detalleArqueo, JSON_UNESCAPED_UNICODE) : null,
                $requiereRevision ? 'pendiente' : 'no_aplica',
                $usuarioId,
                $notas ?: null,
                $turnoId,
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception('El turno cambió de estado durante el cierre. Intente nuevamente.');
            }

            $this->db->commit();

            return [
                'diferencia'         => $diferencia,
                'requiere_revision'  => $requiereRevision,
                'efectivo_esperado'  => $resumen['efectivo_esperado'],
            ];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function revisarTurno(int $turnoId, string $decision, ?string $observaciones, int $usuarioId): bool {
        if (!in_array($decision, ['aprobado', 'rechazado'], true)) {
            throw new Exception('Decisión de revisión inválida.');
        }

        $this->db->beginTransaction();
        try {
            $stmtLock = $this->db->getConnection()->prepare(
                "SELECT * FROM cajas_turnos WHERE id = ? FOR UPDATE"
            );
            $stmtLock->execute([$turnoId]);
            $turno = $stmtLock->fetch();

            if (!$turno || $turno['estado'] !== 'cerrado') {
                throw new Exception('Solo se pueden revisar turnos cerrados.');
            }
            if ($turno['estado_revision'] !== 'pendiente') {
                throw new Exception('El turno no tiene una revisión pendiente.');
            }
            if ((int)($turno['cerrado_por'] ?? 0) === $usuarioId) {
                throw new Exception('La revisión debe realizarla un usuario distinto al que cerró el turno.');
            }

            $stmt = $this->db->getConnection()->prepare(
                "UPDATE cajas_turnos SET
                    estado_revision = ?,
                    revisado_por = ?,
                    revisado_at = NOW(),
                    observaciones_revision = ?
                 WHERE id = ? AND estado_revision = 'pendiente'"
            );
            $stmt->execute([$decision, $usuarioId, $observaciones ?: null, $turnoId]);
            if ($stmt->rowCount() !== 1) {
                throw new Exception('El turno cambió de estado durante la revisión. Intente nuevamente.');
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

    public function reabrirTurno(int $turnoId, string $motivo, int $usuarioId): bool {
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new Exception('Debe indicar el motivo de la reapertura.');
        }

        $this->db->beginTransaction();
        try {
            $stmtLock = $this->db->getConnection()->prepare(
                "SELECT * FROM cajas_turnos WHERE id = ? FOR UPDATE"
            );
            $stmtLock->execute([$turnoId]);
            $turno = $stmtLock->fetch();

            if (!$turno || $turno['estado'] !== 'cerrado') {
                throw new Exception('Solo se pueden reabrir turnos cerrados.');
            }

            $otroAbierto = $this->db->fetch(
                "SELECT id FROM cajas_turnos
                 WHERE caja_id = ? AND estado = 'abierto' AND id <> ?
                 LIMIT 1",
                [(int)$turno['caja_id'], $turnoId]
            );
            if ($otroAbierto) {
                throw new Exception('La caja ya tiene otro turno abierto. Ciérrelo antes de reabrir este.');
            }

            $nota = '[REAPERTURA ' . date('Y-m-d H:i:s') . ' por usuario #' . $usuarioId . '] ' . $motivo;
            $stmt = $this->db->getConnection()->prepare(
                "UPDATE cajas_turnos SET
                    estado = 'abierto',
                    estado_revision = 'no_aplica',
                    cierre_at = NULL,
                    num_ventas = 0,
                    total_ventas = 0,
                    total_devoluciones = 0,
                    total_devoluciones_efectivo = 0,
                    total_efectivo_ventas = 0,
                    total_ingresos = 0,
                    total_retiros = 0,
                    total_gastos = 0,
                    total_efectivo_contado = NULL,
                    diferencia = NULL,
                    efectivo_esperado = NULL,
                    detalle_arqueo = NULL,
                    cerrado_por = NULL,
                    revisado_por = NULL,
                    revisado_at = NULL,
                    observaciones_revision = NULL,
                    notas_cierre = CONCAT_WS('\\n', NULLIF(TRIM(COALESCE(notas_cierre, '')), ''), ?)
                 WHERE id = ? AND estado = 'cerrado'"
            );
            $stmt->execute([$nota, $turnoId]);
            if ($stmt->rowCount() !== 1) {
                throw new Exception('El turno cambió de estado durante la reapertura. Intente nuevamente.');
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

    public function getConfigCierre(): array {
        $rows = $this->db->fetchAll(
            "SELECT clave, valor FROM configuracion
             WHERE clave IN ('caja_diferencia_tolerada', 'caja_requiere_supervisor')"
        );
        $map = [];
        foreach ($rows as $r) {
            $map[$r['clave']] = $r['valor'];
        }
        return [
            'tolerancia'          => isset($map['caja_diferencia_tolerada']) ? (float)$map['caja_diferencia_tolerada'] : 1.00,
            'requiere_supervisor' => ($map['caja_requiere_supervisor'] ?? '1') === '1',
        ];
    }

    public function getAllTurnos(array $filters = []): array {
        $sql = "SELECT ct.*, c.nombre AS caja_nombre, s.nombre AS sucursal_nombre,
                       u.usuario AS usuario_nombre,
                       uc.usuario AS cerrado_por_nombre,
                       ur.usuario AS revisado_por_nombre
                FROM cajas_turnos ct
                INNER JOIN cajas c ON c.id = ct.caja_id
                INNER JOIN sucursales s ON s.id = c.sucursal_id
                INNER JOIN usuarios u ON u.id = ct.usuario_id
                LEFT JOIN usuarios uc ON uc.id = ct.cerrado_por
                LEFT JOIN usuarios ur ON ur.id = ct.revisado_por
                WHERE 1=1";
        $params = [];

        if (!empty($filters['estado'])) {
            $sql .= " AND ct.estado = ?";
            $params[] = $filters['estado'];
        }
        if (!empty($filters['estado_revision'])) {
            $sql .= " AND ct.estado_revision = ?";
            $params[] = $filters['estado_revision'];
        }
        if (!empty($filters['usuario_id'])) {
            $sql .= " AND ct.usuario_id = ?";
            $params[] = (int)$filters['usuario_id'];
        }

        $sql .= " ORDER BY ct.id DESC LIMIT 100";
        return $this->db->fetchAll($sql, $params);
    }
}
