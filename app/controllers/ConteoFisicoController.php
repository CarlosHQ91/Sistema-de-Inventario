<?php
class ConteoFisicoController {
    private ConteoFisicoModel $model;
    private AlmacenModel $almacenModel;

    public function __construct() {
        Auth::requireLogin();
        $this->model        = new ConteoFisicoModel();
        $this->almacenModel = new AlmacenModel();
    }

    public function index(): void {
        Auth::requirePermission('inventario', 'ver');
        $conteos   = $this->model->getAllWithDetails();
        $pageTitle = 'Tomas de Inventario Físico';
        $view      = 'conteos/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function create(): void {
        Auth::requirePermission('inventario', 'crear');
        $almacenes = $this->almacenModel->getAllActive();
        $pageTitle = 'Iniciar Nueva Toma de Inventario';
        $view      = 'conteos/create.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function store(): void {
        Auth::requirePermission('inventario', 'crear');
        Csrf::checkRequest();

        $almacenId = (int)($_POST['almacen_id'] ?? 0);
        $notas     = trim($_POST['notas'] ?? '');

        if ($almacenId <= 0) {
            Helper::flashMessage('error', 'Seleccione un almacén para el conteo.');
            Helper::redirect(APP_URL . '/conteo-fisico/crear');
        }

        try {
            $id = $this->model->crearConteo($almacenId, $notas, Auth::id());
            Bitacora::registrar('CREAR', 'inventario', "Toma de inventario iniciada ID: {$id}");
            Helper::flashMessage('success', 'Conteo físico iniciado. Ingrese las cantidades contadas.');
            Helper::redirect(APP_URL . '/conteo-fisico/ver?id=' . $id);
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al iniciar conteo: ' . $e->getMessage());
            Helper::redirect(APP_URL . '/conteo-fisico/crear');
        }
    }

    public function show(): void {
        Auth::requirePermission('inventario', 'ver');
        $id = (int)($_GET['id'] ?? 0);
        $conteo = $this->model->findByIdWithDetails($id);

        if (!$conteo) {
            Helper::flashMessage('error', 'Conteo no encontrado.');
            Helper::redirect(APP_URL . '/conteo-fisico');
        }

        $pageTitle = 'Conteo Físico: ' . $conteo['numero'];
        $view      = 'conteos/show.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function saveCounts(): void {
        Auth::requirePermission('inventario', 'editar');
        Csrf::checkRequest();

        $id = (int)($_POST['conteo_id'] ?? 0);
        $cantidades = (array)($_POST['cantidad_contada'] ?? []);

        try {
            $this->model->guardarConteo($id, $cantidades);
            Bitacora::registrar('EDITAR', 'inventario', "Cantidades de conteo físico guardadas ID: {$id}");
            Helper::flashMessage('success', 'Cantidades contadas guardadas correctamente.');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al guardar conteo: ' . $e->getMessage());
        }

        Helper::redirect(APP_URL . '/conteo-fisico/ver?id=' . $id);
    }

    public function applyAdjustment(): void {
        Auth::requirePermission('inventario', 'editar');
        Csrf::checkRequest();

        $id = (int)($_POST['conteo_id'] ?? 0);

        try {
            $ajusteId = $this->model->aplicarAjuste($id, Auth::id());
            if ($ajusteId > 0) {
                Bitacora::registrar('EDITAR', 'inventario', "Ajuste por conteo físico generado y aplicado ID: {$ajusteId}");
                Helper::flashMessage('success', 'Ajuste de inventario aplicado exitosamente al Kardex.');
            } else {
                Helper::flashMessage('info', 'Conteo finalizado sin diferencias de stock.');
            }
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al aplicar ajuste: ' . $e->getMessage());
        }

        Helper::redirect(APP_URL . '/conteo-fisico/ver?id=' . $id);
    }
}

