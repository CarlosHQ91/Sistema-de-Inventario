<?php
class CajaController {
    private CajaModel $model;

    private const DENOMINACIONES = [
        'billetes' => [100, 50, 20, 10, 5, 1],
        'monedas'  => [0.50, 0.25, 0.10, 0.05, 0.01],
    ];

    public function __construct() {
        Auth::requireLogin();
        $this->model = new CajaModel();
    }

    public function index(): void {
        Auth::requirePermission('cajas', 'ver');
        $turnoActual = $this->model->getTurnoAbierto(Auth::id());
        $resumen     = $turnoActual ? $this->model->getResumenTurno((int)$turnoActual['id']) : null;
        $movimientos = $turnoActual ? $this->model->getMovimientos((int)$turnoActual['id']) : [];
        $turnos      = $this->model->getAllTurnos();
        $cajas       = $this->model->getAllCajas();

        $pendientes = 0;
        foreach ($turnos as $t) {
            if ($t['estado_revision'] === 'pendiente') {
                $pendientes++;
            }
        }

        $pageTitle = 'Control de Cajas y Turnos';
        $view      = 'cajas/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function openProcess(): void {
        Auth::requirePermission('cajas', 'crear');
        Csrf::checkRequest();

        $cajaId       = (int)($_POST['caja_id'] ?? 1);
        $fondoInicial = (float)($_POST['fondo_inicial'] ?? 0.0);

        try {
            if ($fondoInicial < 0) {
                throw new Exception('El fondo inicial no puede ser negativo.');
            }
            $turnoId = $this->model->abrirTurno($cajaId, Auth::id(), $fondoInicial);
            Bitacora::registrar('CREAR', 'cajas', "Turno de caja abierto ID: {$turnoId} con fondo " . Helper::formatMoney($fondoInicial));
            Helper::flashMessage('success', 'Turno de caja abierto exitosamente. Ya puede operar en el POS.');
            Helper::redirect(APP_URL . '/pos');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al abrir caja: ' . $e->getMessage());
            Helper::redirect(APP_URL . '/cajas');
        }
    }

    public function closeProcess(): void {
        Auth::requirePermission('cajas', 'cerrar');
        Csrf::checkRequest();

        $turnoId  = (int)($_POST['turno_id'] ?? 0);
        $efectivo = (float)($_POST['total_efectivo_contado'] ?? 0.0);
        $notas    = trim($_POST['notas_cierre'] ?? '');

        $detalle          = [];
        $totalArqueo      = 0.0;
        $arqueoPost       = $_POST['arqueo'] ?? null;
        $hayDenominaciones = false;

        foreach (self::DENOMINACIONES as $grupo => $valores) {
            $detalle[$grupo] = [];
            foreach ($valores as $valor) {
                $key     = number_format((float)$valor, 2, '.', '');
                $cant    = max(0, (int)($arqueoPost[$grupo][$key] ?? 0));
                $subtotal = round($cant * (float)$valor, 2);
                $detalle[$grupo][$key] = ['cantidad' => $cant, 'subtotal' => $subtotal];
                $totalArqueo += $subtotal;
                if ($cant > 0) {
                    $hayDenominaciones = true;
                }
            }
        }

        // Solo reemplazar el total manual cuando exista un arqueo detallado
        // con al menos una denominación capturada.
        $manualRaw = trim((string)($_POST['total_efectivo_contado'] ?? ''));
        if ($hayDenominaciones) {
            $efectivo = round($totalArqueo, 2);
        } elseif ($manualRaw === '' || !is_numeric($manualRaw)) {
            Helper::flashMessage('error', 'Registre el arqueo por denominación o el total contado.');
            Helper::redirect(APP_URL . '/cajas');
        }

        try {
            $autorizado = Auth::hasPermission('cajas', 'autorizar');
            $resultado  = $this->model->cerrarTurno(
                $turnoId,
                $efectivo,
                $notas,
                $detalle,
                Auth::id(),
                $autorizado
            );

            Bitacora::registrar(
                'EDITAR',
                'cajas',
                "Turno de caja cerrado ID: {$turnoId}. Esperado: " . Helper::formatMoney($resultado['efectivo_esperado'])
                . ", contado: " . Helper::formatMoney($efectivo)
                . ", diferencia: " . Helper::formatMoney($resultado['diferencia'])
            );

            if ($resultado['requiere_revision']) {
                Helper::flashMessage('warning', 'Turno cerrado, pero la diferencia requiere revisión de un supervisor.');
            } else {
                Helper::flashMessage('success', 'Turno cerrado correctamente. El arqueo quedó registrado.');
            }
            Helper::redirect(APP_URL . '/cajas/ver?id=' . $turnoId);
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al cerrar turno: ' . $e->getMessage());
            Helper::redirect(APP_URL . '/cajas');
        }
    }

    public function movement(): void {
        Auth::requirePermission('cajas', 'movimiento');
        Csrf::checkRequest();

        $turnoId    = (int)($_POST['turno_id'] ?? 0);
        $tipo       = trim($_POST['tipo'] ?? '');
        $concepto   = trim($_POST['concepto'] ?? '');
        $monto      = (float)($_POST['monto'] ?? 0);
        $referencia = trim($_POST['referencia'] ?? '');

        try {
            $autorizado = Auth::hasPermission('cajas', 'autorizar');
            $movId = $this->model->registrarMovimiento(
                $turnoId,
                $tipo,
                $concepto,
                $monto,
                $referencia,
                Auth::id(),
                $autorizado
            );
            Bitacora::registrar('CREAR', 'cajas', "Movimiento de caja {$tipo} ID: {$movId} por " . Helper::formatMoney($monto) . " en turno {$turnoId}");
            Helper::flashMessage('success', 'Movimiento de caja registrado.');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al registrar movimiento: ' . $e->getMessage());
        }

        Helper::redirect(APP_URL . '/cajas');
    }

    public function show(): void {
        Auth::requirePermission('cajas', 'ver');
        $turnoId = (int)($_GET['id'] ?? 0);
        $turno   = $this->model->getTurnoById($turnoId);

        if (!$turno) {
            Helper::flashMessage('error', 'Turno de caja no encontrado.');
            Helper::redirect(APP_URL . '/cajas');
        }

        $resumen     = $this->model->getResumenTurno($turnoId);
        $movimientos = $this->model->getMovimientos($turnoId);
        $arqueo      = [];
        if (!empty($turno['detalle_arqueo'])) {
            $arqueo = json_decode($turno['detalle_arqueo'], true) ?: [];
        }
        $configModel = new ConfiguracionModel();
        $empresa     = $configModel->getAllAsMap();

        $pageTitle = 'Cierre de Caja #' . $turnoId;
        $view      = 'cajas/cierre.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function review(): void {
        Auth::requirePermission('cajas', 'autorizar');
        Csrf::checkRequest();

        $turnoId = (int)($_POST['turno_id'] ?? 0);
        $decision = trim($_POST['decision'] ?? '');
        $obs      = trim($_POST['observaciones_revision'] ?? '');

        try {
            $this->model->revisarTurno($turnoId, $decision, $obs, Auth::id());
            Bitacora::registrar('EDITAR', 'cajas', "Revisión de cierre turno {$turnoId}: {$decision}");
            Helper::flashMessage('success', 'Revisión de cierre registrada como ' . $decision . '.');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al revisar el cierre: ' . $e->getMessage());
        }

        Helper::redirect(APP_URL . '/cajas/ver?id=' . $turnoId);
    }

    public function reopen(): void {
        Auth::requirePermission('cajas', 'autorizar');
        Csrf::checkRequest();

        $turnoId = (int)($_POST['turno_id'] ?? 0);
        $motivo  = trim($_POST['motivo_reapertura'] ?? '');

        try {
            $this->model->reabrirTurno($turnoId, $motivo, Auth::id());
            Bitacora::registrar('EDITAR', 'cajas', "Turno de caja reabierto ID: {$turnoId}. Motivo: {$motivo}");
            Helper::flashMessage('success', 'Turno reabierto. Recuerde volver a cerrarlo al finalizar.');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al reabrir el turno: ' . $e->getMessage());
        }

        Helper::redirect(APP_URL . '/cajas');
    }

    public function export(): void {
        Auth::requirePermission('cajas', 'exportar');

        $turnos = $this->model->getAllTurnos();
        $filename = 'turnos_caja_' . date('Y-m-d_H-i') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'ID', 'Caja', 'Sucursal', 'Usuario', 'Apertura', 'Cierre',
            'Fondo inicial', 'Ventas totales', 'Ventas efectivo',
            'Devoluciones efectivo', 'Ingresos', 'Retiros', 'Gastos',
            'Esperado', 'Contado', 'Diferencia', 'Estado', 'Revisión',
            'Cerrado por', 'Revisado por', 'Observaciones'
        ]);

        foreach ($turnos as $t) {
            fputcsv($out, [
                $t['id'],
                $t['caja_nombre'],
                $t['sucursal_nombre'],
                $t['usuario_nombre'],
                $t['apertura_at'],
                $t['cierre_at'] ?? '',
                $t['fondo_inicial'],
                $t['total_ventas'],
                $t['total_efectivo_ventas'],
                $t['total_devoluciones'],
                $t['total_ingresos'],
                $t['total_retiros'],
                $t['total_gastos'],
                $t['efectivo_esperado'] ?? '',
                $t['total_efectivo_contado'] ?? '',
                $t['diferencia'] ?? '',
                $t['estado'],
                $t['estado_revision'],
                $t['cerrado_por_nombre'] ?? '',
                $t['revisado_por_nombre'] ?? '',
                $t['observaciones_revision'] ?? '',
            ]);
        }

        fclose($out);
        Bitacora::registrar('EXPORTAR', 'cajas', "Historial de turnos de caja exportado: {$filename}");
        exit;
    }
}
