<?php
class RolController {
    private RolModel $model;

    public function __construct() {
        Auth::requireLogin();
        // Roles is part of security / administration
        Auth::requirePermission('configuracion', 'ver');
        $this->model = new RolModel();
    }

    public function index(): void {
        $roles     = $this->model->getAllWithCounts();
        $pageTitle = 'Roles y Permisos del Sistema';
        $view      = 'roles/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function permisos(): void {
        Auth::requirePermission('configuracion', 'editar');
        $id = (int)($_GET['id'] ?? 0);
        $rol = $this->model->findById($id);

        if (!$rol) {
            Helper::flashMessage('error', 'Rol no encontrado.');
            Helper::redirect(APP_URL . '/roles');
        }

        $permisosAgrupados = $this->model->getAllPermisosGrouped();
        $permisosAsignados = $this->model->getPermisoIdsByRol($id);

        $pageTitle = 'Permisos del Rol: ' . $rol['nombre'];
        $view      = 'roles/permisos.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function updatePermisos(): void {
        Auth::requirePermission('configuracion', 'editar');
        Csrf::checkRequest();

        $rolId      = (int)($_POST['rol_id'] ?? 0);
        $permisoIds = $_POST['permisos'] ?? [];

        if ($rolId <= 0) {
            Helper::flashMessage('error', 'Rol inválido.');
            Helper::redirect(APP_URL . '/roles');
        }

        if ($rolId === 1) {
            Helper::flashMessage('error', 'El rol Administrador siempre posee todos los permisos y no puede modificarse.');
            Helper::redirect(APP_URL . '/roles');
        }

        try {
            $this->model->syncPermisos($rolId, $permisoIds);
            Bitacora::registrar('EDITAR', 'roles', "Permisos actualizados para Rol ID: {$rolId} (" . count($permisoIds) . " permisos asignados)");
            Helper::flashMessage('success', 'Permisos del rol actualizados correctamente.');
            Helper::redirect(APP_URL . '/roles/permisos?id=' . $rolId);
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al guardar permisos: ' . $e->getMessage());
            Helper::redirect(APP_URL . '/roles/permisos?id=' . $rolId);
        }
    }
}

