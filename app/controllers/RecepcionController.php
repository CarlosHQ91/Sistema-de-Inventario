<?php
class RecepcionController {
    private RecepcionModel $model;
    private OrdenCompraModel $ordenModel;
    private ProveedorModel $proveedorModel;
    private AlmacenModel $almacenModel;
    private ProductoModel $productoModel;

    public function __construct() {
        Auth::requireLogin();
        $this->model          = new RecepcionModel();
        $this->ordenModel     = new OrdenCompraModel();
        $this->proveedorModel = new ProveedorModel();
        $this->almacenModel   = new AlmacenModel();
        $this->productoModel  = new ProductoModel();
    }

    public function index(): void {
        Auth::requirePermission('compras', 'ver');

        $filters = [
            'proveedor_id' => $_GET['proveedor_id'] ?? '',
            'almacen_id'   => $_GET['almacen_id'] ?? '',
            'fecha_desde'  => $_GET['fecha_desde'] ?? '',
            'fecha_hasta'  => $_GET['fecha_hasta'] ?? '',
        ];

        $recepciones = $this->model->getAllWithDetails($filters);
        $proveedores = $this->proveedorModel->getActive();
        $almacenes   = $this->almacenModel->getAllActive();

        $pageTitle = 'Recepciones de Mercadería';
        $view      = 'recepciones/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function create(): void {
        Auth::requirePermission('compras', 'crear');

        $ordenId = (int)($_GET['orden_id'] ?? 0);
        $orden   = null;
        if ($ordenId > 0) {
            $orden = $this->ordenModel->findByIdWithDetails($ordenId);
            if (!$orden || !in_array($orden['estado'], ['enviada', 'recibida_parcial'], true)) {
                Helper::flashMessage('error', 'La orden de compra no existe o no se encuentra en estado enviada o recibida parcial para recepción.');
                Helper::redirect(APP_URL . '/ordenes-compra');
            }
        }

        $proveedores = $this->proveedorModel->getActive();
        $almacenes   = $this->almacenModel->getAllActive();
        $productos   = $this->productoModel->getAllWithDetails();

        $pageTitle = 'Registrar Recepción de Mercadería';
        $view      = 'recepciones/create.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function store(): void {
        Auth::requirePermission('compras', 'crear');
        Csrf::checkRequest();

        $ordenId     = !empty($_POST['orden_id']) ? (int)$_POST['orden_id'] : null;
        $proveedorId = (int)($_POST['proveedor_id'] ?? 0);
        $almacenId   = (int)($_POST['almacen_id'] ?? 0);
        $notas       = trim($_POST['notas'] ?? '');
        $prodIds          = (array)($_POST['producto_id'] ?? []);
        $ordenDetalleIds  = (array)($_POST['orden_detalle_id'] ?? []);
        $cantidades       = (array)($_POST['cantidad'] ?? []);
        $costos           = (array)($_POST['costo_unitario'] ?? []);
        $lotes            = (array)($_POST['numero_lote'] ?? []);
        $venceArray       = (array)($_POST['fecha_vencimiento'] ?? []);

        if ($proveedorId <= 0 || $almacenId <= 0 || empty($prodIds)) {
            Helper::flashMessage('error', 'Proveedor, almacén de destino y productos son requeridos.');
            Helper::redirect(APP_URL . '/recepciones/crear' . ($ordenId ? '?orden_id=' . $ordenId : ''));
        }

        $detalles = [];
        foreach ($prodIds as $idx => $pId) {
            $pId  = (int)$pId;
            $cant = (float)($cantidades[$idx] ?? 0);
            $cost = (float)($costos[$idx] ?? 0);
            if ($pId > 0 && $cant > 0) {
                $detalles[] = [
                    'producto_id'       => $pId,
                    'orden_detalle_id'  => !empty($ordenDetalleIds[$idx]) ? (int)$ordenDetalleIds[$idx] : null,
                    'cantidad'          => $cant,
                    'costo_unitario'    => $cost,
                    'numero_lote'       => !empty($lotes[$idx]) ? trim($lotes[$idx]) : null,
                    'fecha_vencimiento' => !empty($venceArray[$idx]) ? $venceArray[$idx] : null,
                ];
            }
        }

        if (empty($detalles)) {
            Helper::flashMessage('error', 'Indique cantidades mayores a 0 para recibir.');
            Helper::redirect(APP_URL . '/recepciones/crear' . ($ordenId ? '?orden_id=' . $ordenId : ''));
        }

        try {
            $ordenNumero = '';
            if ($ordenId) {
                $oc = $this->ordenModel->findById($ordenId);
                $ordenNumero = $oc['numero'] ?? '';
            }

            $id = $this->model->procesarRecepcion([
                'orden_id'     => $ordenId,
                'orden_numero' => $ordenNumero,
                'proveedor_id' => $proveedorId,
                'almacen_id'   => $almacenId,
                'estado'       => 'completa',
                'notas'        => $notas,
            ], $detalles, Auth::id());

            Bitacora::registrar('CREAR', 'compras', "Recepción de mercadería registrada e ingresada al stock ID: {$id}");
            Helper::flashMessage('success', 'Mercadería recibida exitosamente. El stock y costos promedio fueron actualizados en el Kardex.');
            Helper::redirect(APP_URL . '/recepciones/ver?id=' . $id);
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al procesar recepción: ' . $e->getMessage());
            Helper::redirect(APP_URL . '/recepciones/crear' . ($ordenId ? '?orden_id=' . $ordenId : ''));
        }
    }

    public function show(): void {
        Auth::requirePermission('compras', 'ver');
        $id = (int)($_GET['id'] ?? 0);
        $recepcion = $this->model->findByIdWithDetails($id);

        if (!$recepcion) {
            Helper::flashMessage('error', 'Recepción no encontrada.');
            Helper::redirect(APP_URL . '/recepciones');
        }

        $pageTitle = 'Recepción: ' . $recepcion['numero'];
        $view      = 'recepciones/show.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function export(): void {
        Auth::requirePermission('compras', 'exportar');
        $recepciones = $this->model->getAllWithDetails($_GET);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=recepciones_' . date('Ymd_His') . '.csv');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, ['ID', 'Número', 'Fecha', 'Orden Compra', 'Proveedor', 'Almacén', 'Sucursal', 'Subtotal', 'Items', 'Unidades', 'Usuario']);

        foreach ($recepciones as $r) {
            fputcsv($out, [
                $r['id'],
                $r['numero'],
                $r['created_at'],
                $r['orden_numero'] ?? 'Directa',
                $r['proveedor_nombre'],
                $r['almacen_nombre'],
                $r['sucursal_nombre'],
                $r['subtotal'],
                $r['total_items'],
                $r['total_unidades'],
                $r['creador_nombre'] ?? 'Sistema',
            ]);
        }
        fclose($out);
        exit;
    }
}

