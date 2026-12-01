<?php
class ProveedorController {
    private ProveedorModel $model;

    public function __construct() {
        Auth::requireLogin();
        $this->model = new ProveedorModel();
    }

    public function index(): void {
        Auth::requirePermission('proveedores', 'ver');
        $proveedores = $this->model->getAll('nombre', 'ASC');
        $pageTitle   = 'Gestión de Proveedores';
        $view        = 'proveedores/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function create(): void {
        Auth::requirePermission('proveedores', 'crear');
        $proveedor = null;
        $pageTitle = 'Nuevo Proveedor';
        $view      = 'proveedores/form.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function store(): void {
        Auth::requirePermission('proveedores', 'crear');
        Csrf::checkRequest();

        $nombre         = trim($_POST['nombre'] ?? '');
        $razonSocial    = trim($_POST['razon_social'] ?? '');
        $rifNit         = trim($_POST['rif_nit'] ?? '');
        $direccion      = trim($_POST['direccion'] ?? '');
        $telefono       = trim($_POST['telefono'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $contactoNombre = trim($_POST['contacto_nombre'] ?? '');
        $diasCredito    = (int)($_POST['dias_credito'] ?? 0);
        $estado         = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        if (empty($nombre)) {
            Helper::flashMessage('error', 'El nombre comercial del proveedor es requerido.');
            Helper::redirect(APP_URL . '/proveedores/crear');
        }

        $id = $this->model->create([
            'nombre'          => $nombre,
            'razon_social'    => $razonSocial ?: null,
            'rif_nit'         => $rifNit ?: null,
            'direccion'       => $direccion ?: null,
            'telefono'        => $telefono ?: null,
            'email'           => $email ?: null,
            'contacto_nombre' => $contactoNombre ?: null,
            'dias_credito'    => max(0, $diasCredito),
            'estado'          => $estado,
            'created_by'      => Auth::id(),
        ]);

        if ($id) {
            Bitacora::registrar('CREAR', 'proveedores', "Proveedor creado: {$nombre} (ID: {$id})");
            Helper::flashMessage('success', 'Proveedor creado exitosamente.');
            Helper::redirect(APP_URL . '/proveedores');
        } else {
            Helper::flashMessage('error', 'Error al guardar el proveedor.');
            Helper::redirect(APP_URL . '/proveedores/crear');
        }
    }

    public function edit(): void {
        Auth::requirePermission('proveedores', 'editar');
        $id = (int)($_GET['id'] ?? 0);
        $proveedor = $this->model->findById($id);

        if (!$proveedor) {
            Helper::flashMessage('error', 'Proveedor no encontrado.');
            Helper::redirect(APP_URL . '/proveedores');
        }

        $pageTitle = 'Editar Proveedor: ' . $proveedor['nombre'];
        $view      = 'proveedores/form.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function update(): void {
        Auth::requirePermission('proveedores', 'editar');
        Csrf::checkRequest();

        $id             = (int)($_POST['id'] ?? 0);
        $nombre         = trim($_POST['nombre'] ?? '');
        $razonSocial    = trim($_POST['razon_social'] ?? '');
        $rifNit         = trim($_POST['rif_nit'] ?? '');
        $direccion      = trim($_POST['direccion'] ?? '');
        $telefono       = trim($_POST['telefono'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $contactoNombre = trim($_POST['contacto_nombre'] ?? '');
        $diasCredito    = (int)($_POST['dias_credito'] ?? 0);
        $estado         = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        if ($id <= 0 || empty($nombre)) {
            Helper::flashMessage('error', 'Datos incompletos para actualizar proveedor.');
            Helper::redirect(APP_URL . '/proveedores');
        }

        $updated = $this->model->update($id, [
            'nombre'          => $nombre,
            'razon_social'    => $razonSocial ?: null,
            'rif_nit'         => $rifNit ?: null,
            'direccion'       => $direccion ?: null,
            'telefono'        => $telefono ?: null,
            'email'           => $email ?: null,
            'contacto_nombre' => $contactoNombre ?: null,
            'dias_credito'    => max(0, $diasCredito),
            'estado'          => $estado,
        ]);

        if ($updated) {
            Bitacora::registrar('EDITAR', 'proveedores', "Proveedor actualizado: {$nombre} (ID: {$id})");
            Helper::flashMessage('success', 'Proveedor actualizado exitosamente.');
        } else {
            Helper::flashMessage('error', 'Error al actualizar el proveedor.');
        }

        Helper::redirect(APP_URL . '/proveedores');
    }

    public function delete(): void {
        Auth::requirePermission('proveedores', 'eliminar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Helper::flashMessage('error', 'ID de proveedor inválido.');
            Helper::redirect(APP_URL . '/proveedores');
        }

        if ($this->model->hasPurchases($id)) {
            Helper::flashMessage('error', 'No se puede eliminar el proveedor porque tiene órdenes de compra asociadas.');
            Helper::redirect(APP_URL . '/proveedores');
        }

        $proveedor = $this->model->findById($id);
        $deleted   = $this->model->delete($id);

        if ($deleted) {
            Bitacora::registrar('ELIMINAR', 'proveedores', "Proveedor eliminado: {$proveedor['nombre']} (ID: {$id})");
            Helper::flashMessage('success', 'Proveedor eliminado exitosamente.');
        } else {
            Helper::flashMessage('error', 'Error al eliminar el proveedor.');
        }

        Helper::redirect(APP_URL . '/proveedores');
    }

    public function export(): void {
        Auth::requirePermission('proveedores', 'exportar');
        $proveedores = $this->model->getAll('nombre', 'ASC');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=proveedores_' . date('Ymd_His') . '.csv');

        $out = fopen('php://output', 'w');
        // BOM UTF-8 para Excel
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, ['ID', 'Nombre', 'Razón Social', 'NIT/RIF', 'Teléfono', 'Email', 'Contacto', 'Días Crédito', 'Estado']);

        foreach ($proveedores as $p) {
            fputcsv($out, [
                $p['id'],
                $p['nombre'],
                $p['razon_social'] ?? '',
                $p['rif_nit'] ?? '',
                $p['telefono'] ?? '',
                $p['email'] ?? '',
                $p['contacto_nombre'] ?? '',
                $p['dias_credito'],
                (int)$p['estado'] === 1 ? 'Activo' : 'Inactivo',
            ]);
        }
        fclose($out);
        exit;
    }
}
