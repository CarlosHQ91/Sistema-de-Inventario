<?php
class TransferenciaController {
    private TransferenciaModel $model;
    private AlmacenModel $almacenModel;
    private ProductoModel $productoModel;

    public function __construct() {
        Auth::requireLogin();
        $this->model         = new TransferenciaModel();
        $this->almacenModel  = new AlmacenModel();
        $this->productoModel = new ProductoModel();
    }

    public function index(): void {
        Auth::requirePermission('inventario', 'ver');
        $transferencias = $this->model->getAllWithDetails();
        $pageTitle      = 'Transferencias entre Almacenes';
        $view           = 'transferencias/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function create(): void {
        Auth::requirePermission('inventario', 'crear');
        $almacenes = $this->almacenModel->getAllActive();
        $productos = $this->productoModel->getAllWithDetails();
        $pageTitle = 'Nueva Transferencia';
        $view      = 'transferencias/create.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function store(): void {
        Auth::requirePermission('inventario', 'crear');
        Csrf::checkRequest();

        $origenId  = (int)($_POST['almacen_origen_id'] ?? 0);
        $destinoId = (int)($_POST['almacen_destino_id'] ?? 0);
        $notas     = trim($_POST['notas'] ?? '');
        $prodIds   = (array)($_POST['producto_id'] ?? []);
        $cantArray = (array)($_POST['cantidad'] ?? []);
        $costArray = (array)($_POST['costo_unitario'] ?? []);

        if ($origenId <= 0 || $destinoId <= 0 || $origenId === $destinoId) {
            Helper::flashMessage('error', 'Seleccione almacenes de origen y destino válidos y distintos.');
            Helper::redirect(APP_URL . '/transferencias/crear');
        }

        $detalles = [];
        foreach ($prodIds as $idx => $pId) {
            $pId = (int)$pId;
            $cant = (float)($cantArray[$idx] ?? 0);
            if ($pId > 0 && $cant > 0) {
                $detalles[] = [
                    'producto_id'    => $pId,
                    'cantidad'       => $cant,
                    'costo_unitario' => (float)($costArray[$idx] ?? 0),
                ];
            }
        }

        if (empty($detalles)) {
            Helper::flashMessage('error', 'Agregue al menos un producto con cantidad válida.');
            Helper::redirect(APP_URL . '/transferencias/crear');
        }

        try {
            $id = $this->model->crearTransferencia($origenId, $destinoId, $notas, $detalles, Auth::id());
            Bitacora::registrar('CREAR', 'inventario', "Transferencia creada ID: {$id}");
            Helper::flashMessage('success', 'Transferencia creada en borrador.');
            Helper::redirect(APP_URL . '/transferencias/ver?id=' . $id);
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al crear transferencia: ' . $e->getMessage());
            Helper::redirect(APP_URL . '/transferencias/crear');
        }
    }

    public function show(): void {
        Auth::requirePermission('inventario', 'ver');
        $id = (int)($_GET['id'] ?? 0);
        $transferencia = $this->model->findByIdWithDetails($id);

        if (!$transferencia) {
            Helper::flashMessage('error', 'Transferencia no encontrada.');
            Helper::redirect(APP_URL . '/transferencias');
        }

        $pageTitle = 'Transferencia: ' . $transferencia['numero'];
        $view      = 'transferencias/show.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function dispatch(): void {
        Auth::requirePermission('inventario', 'editar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        try {
            $this->model->despachar($id, Auth::id());
            Bitacora::registrar('EDITAR', 'inventario', "Transferencia despachada / en tránsito ID: {$id}");
            Helper::flashMessage('success', 'Transferencia despachada. Stock descontado del almacén origen.');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al despachar: ' . $e->getMessage());
        }

        Helper::redirect(APP_URL . '/transferencias/ver?id=' . $id);
    }

    public function receive(): void {
        Auth::requirePermission('inventario', 'editar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        try {
            $this->model->recibir($id, Auth::id());
            Bitacora::registrar('EDITAR', 'inventario', "Transferencia recibida ID: {$id}");
            Helper::flashMessage('success', 'Transferencia recibida con éxito. Stock ingresado al almacén destino.');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al recibir: ' . $e->getMessage());
        }

        Helper::redirect(APP_URL . '/transferencias/ver?id=' . $id);
    }

    public function cancel(): void {
        Auth::requirePermission('inventario', 'eliminar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        try {
            $this->model->cancelar($id, Auth::id());
            Bitacora::registrar('ELIMINAR', 'inventario', "Transferencia cancelada ID: {$id}");
            Helper::flashMessage('success', 'Transferencia cancelada.');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al cancelar: ' . $e->getMessage());
        }

        Helper::redirect(APP_URL . '/transferencias/ver?id=' . $id);
    }
}

