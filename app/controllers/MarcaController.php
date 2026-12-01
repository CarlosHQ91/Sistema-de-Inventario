<?php
class MarcaController {
    private MarcaModel $model;

    public function __construct() {
        Auth::requireLogin();
        $this->model = new MarcaModel();
    }

    public function index(): void {
        Auth::requirePermission('marcas', 'ver');
        $marcas    = $this->model->getAllWithCount();
        $pageTitle = 'Gestión de Marcas';
        $view      = 'marcas/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function store(): void {
        Auth::requirePermission('marcas', 'crear');
        Csrf::checkRequest();

        $nombre      = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $estado      = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        if (empty($nombre)) {
            Helper::flashMessage('error', 'El nombre de la marca es obligatorio.');
            Helper::redirect(APP_URL . '/marcas');
        }

        $id = $this->model->create([
            'nombre'      => $nombre,
            'descripcion' => $descripcion ?: null,
            'estado'      => $estado,
            'created_by'  => Auth::id(),
        ]);

        if ($id) {
            Bitacora::registrar('CREAR', 'marcas', "Marca creada: {$nombre} (ID: {$id})");
            Helper::flashMessage('success', 'Marca creada exitosamente.');
        } else {
            Helper::flashMessage('error', 'Error al crear la marca.');
        }

        Helper::redirect(APP_URL . '/marcas');
    }

    public function update(): void {
        Auth::requirePermission('marcas', 'editar');
        Csrf::checkRequest();

        $id          = (int)($_POST['id'] ?? 0);
        $nombre      = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $estado      = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        if ($id <= 0 || empty($nombre)) {
            Helper::flashMessage('error', 'Datos inválidos para actualizar marca.');
            Helper::redirect(APP_URL . '/marcas');
        }

        $updated = $this->model->update($id, [
            'nombre'      => $nombre,
            'descripcion' => $descripcion ?: null,
            'estado'      => $estado,
        ]);

        if ($updated) {
            Bitacora::registrar('EDITAR', 'marcas', "Marca actualizada: {$nombre} (ID: {$id})");
            Helper::flashMessage('success', 'Marca actualizada exitosamente.');
        } else {
            Helper::flashMessage('error', 'Error al actualizar la marca.');
        }

        Helper::redirect(APP_URL . '/marcas');
    }

    public function delete(): void {
        Auth::requirePermission('marcas', 'eliminar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Helper::flashMessage('error', 'ID de marca no válido.');
            Helper::redirect(APP_URL . '/marcas');
        }

        if ($this->model->hasProducts($id)) {
            Helper::flashMessage('error', 'No se puede eliminar la marca porque tiene productos asociados.');
            Helper::redirect(APP_URL . '/marcas');
        }

        $marca = $this->model->findById($id);
        $deleted = $this->model->delete($id);

        if ($deleted) {
            Bitacora::registrar('ELIMINAR', 'marcas', "Marca eliminada: {$marca['nombre']} (ID: {$id})");
            Helper::flashMessage('success', 'Marca eliminada exitosamente.');
        } else {
            Helper::flashMessage('error', 'Error al eliminar la marca.');
        }

        Helper::redirect(APP_URL . '/marcas');
    }
}
