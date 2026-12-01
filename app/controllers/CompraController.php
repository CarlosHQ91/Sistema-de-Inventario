<?php
class CompraController {
    private OrdenCompraModel $model;
    private ProveedorModel $proveedorModel;
    private ProductoModel $productoModel;

    public function __construct() {
        Auth::requireLogin();
        $this->model          = new OrdenCompraModel();
        $this->proveedorModel = new ProveedorModel();
        $this->productoModel  = new ProductoModel();
    }

    public function index(): void {
        Auth::requirePermission('compras', 'ver');

        $filters = [
            'proveedor_id' => $_GET['proveedor_id'] ?? '',
            'estado'       => $_GET['estado'] ?? '',
            'fecha_desde'  => $_GET['fecha_desde'] ?? '',
            'fecha_hasta'  => $_GET['fecha_hasta'] ?? '',
        ];

        $ordenes     = $this->model->getAllWithDetails($filters);
        $proveedores = $this->proveedorModel->getActive();
        $pageTitle   = 'Órdenes de Compra';
        $view        = 'compras/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function create(): void {
        Auth::requirePermission('compras', 'crear');
        $proveedores = $this->proveedorModel->getActive();
        $productos   = $this->productoModel->getAllWithDetails();
        $pageTitle   = 'Nueva Orden de Compra';
        $view        = 'compras/create.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function store(): void {
        Auth::requirePermission('compras', 'crear');
        Csrf::checkRequest();

        $proveedorId   = (int)($_POST['proveedor_id'] ?? 0);
        $fechaEsperada = !empty($_POST['fecha_esperada']) ? $_POST['fecha_esperada'] : null;
        $notas         = trim($_POST['notas'] ?? '');
        $impuestoPct   = (float)($_POST['impuesto_porcentaje'] ?? 13.0);
        $prodIds       = (array)($_POST['producto_id'] ?? []);
        $cantidades    = (array)($_POST['cantidad'] ?? []);
        $precios       = (array)($_POST['precio_unitario'] ?? []);

        if ($proveedorId <= 0 || empty($prodIds)) {
            Helper::flashMessage('error', 'Seleccione un proveedor y al menos un producto.');
            Helper::redirect(APP_URL . '/ordenes-compra/crear');
        }

        $detalles = [];
        foreach ($prodIds as $idx => $pId) {
            $pId = (int)$pId;
            $cant = (float)($cantidades[$idx] ?? 0);
            $prec = (float)($precios[$idx] ?? 0);
            if ($pId > 0 && $cant > 0) {
                $detalles[] = [
                    'producto_id'     => $pId,
                    'cantidad'        => $cant,
                    'precio_unitario' => $prec,
                ];
            }
        }

        if (empty($detalles)) {
            Helper::flashMessage('error', 'Agregue productos con cantidades válidas.');
            Helper::redirect(APP_URL . '/ordenes-compra/crear');
        }

        try {
            $id = $this->model->crearOrden([
                'proveedor_id'        => $proveedorId,
                'fecha_esperada'      => $fechaEsperada,
                'notas'               => $notas,
                'impuesto_porcentaje' => $impuestoPct,
                'created_by'          => Auth::id(),
            ], $detalles);

            Bitacora::registrar('CREAR', 'compras', "Orden de compra creada ID: {$id}");
            Helper::flashMessage('success', 'Orden de compra guardada en borrador.');
            Helper::redirect(APP_URL . '/ordenes-compra/ver?id=' . $id);
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al crear orden de compra: ' . $e->getMessage());
            Helper::redirect(APP_URL . '/ordenes-compra/crear');
        }
    }

    public function show(): void {
        Auth::requirePermission('compras', 'ver');
        $id = (int)($_GET['id'] ?? 0);
        $orden = $this->model->findByIdWithDetails($id);

        if (!$orden) {
            Helper::flashMessage('error', 'Orden de compra no encontrada.');
            Helper::redirect(APP_URL . '/ordenes-compra');
        }

        $pageTitle = 'Orden de Compra: ' . $orden['numero'];
        $view      = 'compras/show.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function send(): void {
        Auth::requirePermission('compras', 'editar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        if (!$this->model->cambiarEstado($id, 'enviada', ['borrador'])) {
            Helper::flashMessage('error', 'Solo una orden en borrador puede marcarse como enviada.');
            Helper::redirect(APP_URL . '/ordenes-compra/ver?id=' . $id);
        }
        Bitacora::registrar('EDITAR', 'compras', "Orden de compra enviada al proveedor ID: {$id}");
        Helper::flashMessage('success', 'Orden de compra marcada como enviada.');
        Helper::redirect(APP_URL . '/ordenes-compra/ver?id=' . $id);
    }

    public function cancel(): void {
        Auth::requirePermission('compras', 'eliminar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        if ($this->model->cambiarEstado($id, 'cancelada', ['borrador', 'enviada'])) {
            Bitacora::registrar('ELIMINAR', 'compras', "Orden de compra cancelada ID: {$id}");
            Helper::flashMessage('success', 'Orden de compra cancelada.');
        } else {
            Helper::flashMessage('error', 'No se puede cancelar una orden recibida o ya procesada.');
        }

        Helper::redirect(APP_URL . '/ordenes-compra/ver?id=' . $id);
    }

    public function export(): void {
        Auth::requirePermission('compras', 'exportar');
        $ordenes = $this->model->getAllWithDetails($_GET);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=ordenes_compra_' . date('Ymd_His') . '.csv');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, ['ID', 'Número', 'Proveedor', 'NIT/RIF', 'Fecha', 'Fecha Esperada', 'Subtotal', 'Impuesto', 'Total', 'Estado', 'Creado Por']);

        foreach ($ordenes as $oc) {
            fputcsv($out, [
                $oc['id'],
                $oc['numero'],
                $oc['proveedor_nombre'],
                $oc['proveedor_rif'] ?? '',
                $oc['created_at'],
                $oc['fecha_esperada'] ?? '',
                $oc['subtotal'],
                $oc['impuesto'],
                $oc['total'],
                $oc['estado'],
                $oc['creador_nombre'] ?? 'Sistema',
            ]);
        }
        fclose($out);
        exit;
    }

    public function priceHistory(): void {
        Auth::requirePermission('compras', 'ver');
        $productoId = (int)($_GET['producto_id'] ?? 0);
        $historial = $this->model->getHistorialPrecios($productoId);
        Helper::jsonResponse(['success' => true, 'data' => $historial]);
    }
}

