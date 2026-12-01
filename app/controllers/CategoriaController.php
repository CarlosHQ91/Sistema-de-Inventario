<?php
class CategoriaController {
    private CategoriaModel $model;

    public function __construct() {
        Auth::requireLogin();
        $this->model = new CategoriaModel();
    }

    public function index(): void {
        Auth::requirePermission('categorias', 'ver');
        $categorias = $this->model->getAllWithParent();
        $activas    = $this->model->getActive();
        $pageTitle  = 'Gestión de Categorías';
        $view       = 'categorias/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function store(): void {
        Auth::requirePermission('categorias', 'crear');
        Csrf::checkRequest();

        $nombre      = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $padreId     = !empty($_POST['padre_id']) ? (int)$_POST['padre_id'] : null;
        $estado      = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        if (empty($nombre)) {
            Helper::flashMessage('error', 'El nombre de la categoría es obligatorio.');
            Helper::redirect(APP_URL . '/categorias');
        }

        $id = $this->model->create([
            'nombre'      => $nombre,
            'descripcion' => $descripcion ?: null,
            'padre_id'    => $padreId,
            'estado'      => $estado,
            'created_by'  => Auth::id(),
        ]);

        if ($id) {
            Bitacora::registrar('CREAR', 'categorias', "Categoría creada: {$nombre} (ID: {$id})");
            Helper::flashMessage('success', 'Categoría creada exitosamente.');
        } else {
            Helper::flashMessage('error', 'Error al crear la categoría.');
        }

        Helper::redirect(APP_URL . '/categorias');
    }

    public function update(): void {
        Auth::requirePermission('categorias', 'editar');
        Csrf::checkRequest();

        $id          = (int)($_POST['id'] ?? 0);
        $nombre      = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $padreId     = !empty($_POST['padre_id']) ? (int)$_POST['padre_id'] : null;
        $estado      = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        if ($id <= 0 || empty($nombre)) {
            Helper::flashMessage('error', 'Datos inválidos para actualizar categoría.');
            Helper::redirect(APP_URL . '/categorias');
        }

        if ($padreId === $id) {
            Helper::flashMessage('error', 'Una categoría no puede ser su propia subcategoría.');
            Helper::redirect(APP_URL . '/categorias');
        }

        $updated = $this->model->update($id, [
            'nombre'      => $nombre,
            'descripcion' => $descripcion ?: null,
            'padre_id'    => $padreId,
            'estado'      => $estado,
        ]);

        if ($updated) {
            Bitacora::registrar('EDITAR', 'categorias', "Categoría actualizada: {$nombre} (ID: {$id})");
            Helper::flashMessage('success', 'Categoría actualizada exitosamente.');
        } else {
            Helper::flashMessage('error', 'Error al actualizar la categoría.');
        }

        Helper::redirect(APP_URL . '/categorias');
    }

    public function delete(): void {
        Auth::requirePermission('categorias', 'eliminar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Helper::flashMessage('error', 'ID de categoría no válido.');
            Helper::redirect(APP_URL . '/categorias');
        }

        if ($this->model->hasProducts($id)) {
            Helper::flashMessage('error', 'No se puede eliminar la categoría porque tiene productos asociados.');
            Helper::redirect(APP_URL . '/categorias');
        }

        $categoria = $this->model->findById($id);
        $deleted = $this->model->delete($id);

        if ($deleted) {
            Bitacora::registrar('ELIMINAR', 'categorias', "Categoría eliminada: {$categoria['nombre']} (ID: {$id})");
            Helper::flashMessage('success', 'Categoría eliminada exitosamente.');
        } else {
            Helper::flashMessage('error', 'Error al eliminar la categoría.');
        }

        Helper::redirect(APP_URL . '/categorias');
    }
}
