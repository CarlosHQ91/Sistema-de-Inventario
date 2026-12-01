<?php
class AjusteInventarioController {
    private AjusteInventarioModel $model;
    private AlmacenModel $almacenModel;
    private ProductoModel $productoModel;

    public function __construct() {
        Auth::requireLogin();
        $this->model         = new AjusteInventarioModel();
        $this->almacenModel  = new AlmacenModel();
        $this->productoModel = new ProductoModel();
    }

    public function index(): void {
        Auth::requirePermission('inventario', 'ver');
        $ajustes   = $this->model->getAllWithDetails();
        $pageTitle = 'Ajustes de Inventario';
        $view      = 'ajustes/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function create(): void {
        Auth::requirePermission('inventario', 'crear');
        $almacenes = $this->almacenModel->getAllActive();
        $productos = $this->productoModel->getAllWithDetails();
        $lotes     = $this->model->getLotesConStock();
        $prefill   = [
            'producto_id' => (int)($_GET['producto_id'] ?? 0),
            'lote_id'     => (int)($_GET['lote_id'] ?? 0),
            'almacen_id'  => (int)($_GET['almacen_id'] ?? 0),
            'motivo'      => trim((string)($_GET['motivo'] ?? '')),
        ];
        $pageTitle = 'Nuevo Ajuste de Inventario';
        $view      = 'ajustes/create.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function store(): void {
        Auth::requirePermission('inventario', 'crear');
        Csrf::checkRequest();

        $motivo      = $_POST['motivo'] ?? '';
        $descripcion = trim($_POST['descripcion'] ?? '');
        $prodIds     = (array)($_POST['producto_id'] ?? []);
        $almIds      = (array)($_POST['almacen_id'] ?? []);
        $loteIds     = (array)($_POST['lote_id'] ?? []);
        $cantSist    = (array)($_POST['cantidad_sistema'] ?? []);
        $cantReal    = (array)($_POST['cantidad_real'] ?? []);
        $costos      = (array)($_POST['costo_unitario'] ?? []);

        if (empty($motivo) || empty($prodIds)) {
            Helper::flashMessage('error', 'Debe seleccionar un motivo y al menos un producto.');
            Helper::redirect(APP_URL . '/ajustes-inventario/crear');
        }

        $detalles = [];
        foreach ($prodIds as $idx => $pId) {
            $pId = (int)$pId;
            if ($pId > 0 && isset($cantReal[$idx]) && $cantReal[$idx] !== '') {
                $detalles[] = [
                    'producto_id'      => $pId,
                    'almacen_id'       => (int)($almIds[$idx] ?? 1),
                    'lote_id'          => !empty($loteIds[$idx]) ? (int)$loteIds[$idx] : null,
                    'cantidad_sistema' => (float)($cantSist[$idx] ?? 0),
                    'cantidad_real'    => (float)$cantReal[$idx],
                    'costo_unitario'   => (float)($costos[$idx] ?? 0),
                ];
            }
        }

        if (empty($detalles)) {
            Helper::flashMessage('error', 'No se especificaron cantidades válidas para el ajuste.');
            Helper::redirect(APP_URL . '/ajustes-inventario/crear');
        }

        try {
            $id = $this->model->crearAjuste([
                'motivo'      => $motivo,
                'descripcion' => $descripcion,
                'created_by'  => Auth::id(),
            ], $detalles);

            Bitacora::registrar('CREAR', 'inventario', "Ajuste de inventario creado ID: {$id}");
            Helper::flashMessage('success', 'Ajuste de inventario guardado en borrador.');
            Helper::redirect(APP_URL . '/ajustes-inventario/ver?id=' . $id);
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al crear el ajuste: ' . $e->getMessage());
            Helper::redirect(APP_URL . '/ajustes-inventario/crear');
        }
    }

    public function show(): void {
        Auth::requirePermission('inventario', 'ver');
        $id = (int)($_GET['id'] ?? 0);
        $ajuste = $this->model->findByIdWithDetails($id);

        if (!$ajuste) {
            Helper::flashMessage('error', 'Ajuste no encontrado.');
            Helper::redirect(APP_URL . '/ajustes-inventario');
        }

        $pageTitle = 'Detalle de Ajuste: ' . $ajuste['numero'];
        $view      = 'ajustes/show.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function approve(): void {
        Auth::requirePermission('inventario', 'editar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        try {
            $this->model->aprobarAjuste($id, Auth::id());
            Bitacora::registrar('EDITAR', 'inventario', "Ajuste de inventario aprobado y aplicado al Kardex ID: {$id}");
            Helper::flashMessage('success', 'Ajuste aprobado. Existencias y Kardex actualizados.');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al aprobar ajuste: ' . $e->getMessage());
        }

        Helper::redirect(APP_URL . '/ajustes-inventario/ver?id=' . $id);
    }

    public function cancel(): void {
        Auth::requirePermission('inventario', 'eliminar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        if ($this->model->cancelarAjuste($id)) {
            Bitacora::registrar('ELIMINAR', 'inventario', "Ajuste de inventario cancelado ID: {$id}");
            Helper::flashMessage('success', 'Ajuste cancelado.');
        } else {
            Helper::flashMessage('error', 'No se pudo cancelar el ajuste.');
        }

        Helper::redirect(APP_URL . '/ajustes-inventario/ver?id=' . $id);
    }
}

