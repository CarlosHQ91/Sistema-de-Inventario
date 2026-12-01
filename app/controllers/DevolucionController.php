<?php
class DevolucionController {
    private DevolucionModel $model;
    private VentaModel      $ventaModel;

    public function __construct() {
        Auth::requireLogin();
        $this->model      = new DevolucionModel();
        $this->ventaModel = new VentaModel();
    }

    public function index(): void {
        Auth::requirePermission('ventas', 'ver');
        $filters = [
            'fecha_desde' => $_GET['fecha_desde'] ?? date('Y-m-01'),
            'fecha_hasta' => $_GET['fecha_hasta'] ?? date('Y-m-d'),
        ];
        $devoluciones = $this->model->getAllWithDetails($filters);
        $pageTitle    = 'Devoluciones de Clientes';
        $view         = 'devoluciones/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function create(): void {
        Auth::requirePermission('ventas', 'crear');
        $ventaId = (int)($_GET['venta_id'] ?? 0);
        $venta   = null;

        if ($ventaId > 0) {
            $venta = $this->ventaModel->findByIdWithDetails($ventaId);
            if ($venta && $venta['estado'] !== 'completada') {
                Helper::flashMessage('error', 'Solo se pueden crear devoluciones sobre ventas completadas.');
                Helper::redirect(APP_URL . '/ventas/ver?id=' . $ventaId);
            }
        }

        $formasPago = (new FormaPagoModel())->getActive();

        $pageTitle = 'Nueva Devolución';
        $view      = 'devoluciones/create.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function store(): void {
        Auth::requirePermission('ventas', 'crear');
        Csrf::checkRequest();

        $ventaId = (int)($_POST['venta_id'] ?? 0);
        $motivo  = trim($_POST['motivo'] ?? '');
        $formaPagoId = (int)($_POST['forma_pago_id'] ?? 0);
        $items   = $_POST['items'] ?? [];

        if (!$ventaId || !$motivo) {
            Helper::flashMessage('error', 'Datos incompletos. Venta y motivo son obligatorios.');
            Helper::redirect(APP_URL . '/devoluciones/crear?venta_id=' . $ventaId);
        }

        // Filtrar items con cantidad > 0
        $itemsFiltrados = [];
        foreach ($items as $item) {
            $cant = (float)($item['cantidad'] ?? 0);
            if ($cant > 0) {
                $itemsFiltrados[] = [
                    'venta_detalle_id' => (int)($item['venta_detalle_id'] ?? 0),
                    'producto_id'      => (int)($item['producto_id'] ?? 0),
                    'cantidad'         => $cant,
                    'precio_unitario'  => (float)($item['precio_unitario'] ?? 0),
                ];
            }
        }

        if (empty($itemsFiltrados)) {
            Helper::flashMessage('error', 'Debe especificar al menos un artículo a devolver.');
            Helper::redirect(APP_URL . '/devoluciones/crear?venta_id=' . $ventaId);
        }

        try {
            $turnoActual = (new CajaModel())->getTurnoAbierto((int)Auth::id());
            $turnoId     = $turnoActual ? (int)$turnoActual['id'] : null;
            $devolucionId = $this->model->crearDevolucion(
                $ventaId,
                $motivo,
                $itemsFiltrados,
                Auth::id(),
                $formaPagoId > 0 ? $formaPagoId : null,
                $turnoId
            );
            Bitacora::registrar('CREAR', 'devoluciones', "Devolución creada ID: {$devolucionId} sobre Venta ID: {$ventaId}");
            Helper::flashMessage('success', 'Devolución registrada correctamente.');
            Helper::redirect(APP_URL . '/devoluciones/ver?id=' . $devolucionId);
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error: ' . $e->getMessage());
            Helper::redirect(APP_URL . '/devoluciones/crear?venta_id=' . $ventaId);
        }
    }

    public function show(): void {
        Auth::requirePermission('ventas', 'ver');
        $id         = (int)($_GET['id'] ?? 0);
        $devolucion = $this->model->findByIdWithDetails($id);

        if (!$devolucion) {
            Helper::flashMessage('error', 'Devolución no encontrada.');
            Helper::redirect(APP_URL . '/devoluciones');
        }

        $pageTitle = 'Devolución #' . Helper::e($devolucion['numero']);
        $view      = 'devoluciones/show.php';
        require APP_PATH . '/views/layouts/main.php';
    }
}

