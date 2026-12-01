<?php
class VentaController {
    private VentaModel $model;
    private ClienteModel $clienteModel;

    public function __construct() {
        Auth::requireLogin();
        $this->model       = new VentaModel();
        $this->clienteModel = new ClienteModel();
    }

    public function index(): void {
        Auth::requirePermission('ventas', 'ver');
        $filters = [
            'fecha_desde'  => $_GET['fecha_desde']  ?? date('Y-m-01'),
            'fecha_hasta'  => $_GET['fecha_hasta']  ?? date('Y-m-d'),
            'cliente_id'   => $_GET['cliente_id']   ?? '',
            'estado'       => $_GET['estado']       ?? '',
            'search'       => $_GET['search']       ?? '',
        ];
        $ventas    = $this->model->getAllWithDetails($filters);
        $clientes  = $this->clienteModel->getAll('nombre', 'ASC');
        $pageTitle = 'Historial de Ventas';
        $view      = 'ventas/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function show(): void {
        Auth::requirePermission('ventas', 'ver');
        $id    = (int)($_GET['id'] ?? 0);
        $venta = $this->model->findByIdWithDetails($id);

        if (!$venta) {
            Helper::flashMessage('error', 'Venta no encontrada.');
            Helper::redirect(APP_URL . '/ventas');
        }

        $pageTitle = 'Venta #' . Helper::e($venta['numero']);
        $view      = 'ventas/show.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function receipt(): void {
        Auth::requirePermission('ventas', 'ver');
        $id    = (int)($_GET['id'] ?? 0);
        $venta = $this->model->findByIdWithDetails($id);

        if (!$venta) {
            Helper::flashMessage('error', 'Venta no encontrada.');
            Helper::redirect(APP_URL . '/ventas');
        }

        $config    = (new ConfiguracionModel())->getAllAsMap();
        $autoPrint = !empty($_GET['auto']);

        // Formato de impresión: parámetro explícito o el configurado por defecto.
        $formato = $_GET['formato'] ?? null;
        if (!is_string($formato) || $formato === '') {
            $formato = (string)($config['formato_ticket'] ?? '80mm');
        }
        if ($formato === 'a4') {
            $formato = 'carta';
        }
        if (!in_array($formato, ['58mm', '80mm', 'carta'], true)) {
            $formato = '80mm';
        }

        require APP_PATH . '/views/ventas/comprobante.php';
    }

    public function void(): void {
        Auth::requirePermission('ventas', 'eliminar');
        Csrf::checkRequest();

        $id     = (int)($_POST['id'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');

        if (!$id || !$motivo) {
            Helper::flashMessage('error', 'Debe ingresar el motivo de anulación.');
            Helper::redirect(APP_URL . '/ventas/ver?id=' . $id);
        }

        try {
            $this->model->anularVenta($id, $motivo, Auth::id());
            Bitacora::registrar('ELIMINAR', 'ventas', "Venta anulada ID: {$id}. Motivo: {$motivo}");
            Helper::flashMessage('success', 'Venta anulada correctamente.');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al anular: ' . $e->getMessage());
        }

        Helper::redirect(APP_URL . '/ventas/ver?id=' . $id);
    }

    public function export(): void {
        Auth::requirePermission('ventas', 'exportar');
        $filters = [
            'fecha_desde' => $_GET['fecha_desde'] ?? date('Y-m-01'),
            'fecha_hasta' => $_GET['fecha_hasta'] ?? date('Y-m-d'),
            'cliente_id'  => $_GET['cliente_id']  ?? '',
            'estado'      => $_GET['estado']      ?? '',
            'search'      => $_GET['search']      ?? '',
        ];
        $ventas = $this->model->getAllWithDetails($filters);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="ventas_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['Número', 'Fecha', 'Cliente', 'Artículos', 'Subtotal', 'Descuento', 'IVA incluido', 'Total', 'Estado', 'Vendedor']);
        foreach ($ventas as $v) {
            fputcsv($out, [
                $v['numero'],
                $v['created_at'],
                $v['cliente_nombre'] . ' ' . ($v['cliente_apellido'] ?? ''),
                $v['total_items'],
                number_format((float)$v['total'] + (float)$v['descuento'], 2),
                number_format($v['descuento'], 2),
                number_format($v['impuesto'], 2),
                number_format($v['total'], 2),
                $v['estado'],
                $v['vendedor_nombre'],
            ]);
        }
        fclose($out);
        exit;
    }
}

