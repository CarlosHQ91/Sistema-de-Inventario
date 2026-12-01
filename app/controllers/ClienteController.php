<?php
class ClienteController {
    private ClienteModel $model;

    public function __construct() {
        Auth::requireLogin();
        $this->model = new ClienteModel();
    }

    public function index(): void {
        Auth::requirePermission('clientes', 'ver');
        $clientes  = $this->model->getAll('nombre', 'ASC');
        $pageTitle = 'Gestión de Clientes';
        $view      = 'clientes/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function create(): void {
        Auth::requirePermission('clientes', 'crear');
        $cliente   = null;
        $pageTitle = 'Nuevo Cliente';
        $view      = 'clientes/form.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function store(): void {
        Auth::requirePermission('clientes', 'crear');
        Csrf::checkRequest();

        $nombre        = trim($_POST['nombre'] ?? '');
        $apellido      = trim($_POST['apellido'] ?? '');
        $razonSocial   = trim($_POST['razon_social'] ?? '');
        $documento     = trim($_POST['documento'] ?? '');
        $telefono      = trim($_POST['telefono'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $direccion     = trim($_POST['direccion'] ?? '');
        $limiteCredito = (float)($_POST['limite_credito'] ?? 0.0);
        $estado        = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        if (empty($nombre)) {
            Helper::flashMessage('error', 'El nombre del cliente es obligatorio.');
            Helper::redirect(APP_URL . '/clientes/crear');
        }

        $id = $this->model->create([
            'nombre'         => $nombre,
            'apellido'       => $apellido,
            'razon_social'   => $razonSocial ?: null,
            'documento'      => $documento ?: null,
            'telefono'       => $telefono ?: null,
            'email'          => $email ?: null,
            'direccion'      => $direccion ?: null,
            'limite_credito' => max(0, $limiteCredito),
            'es_generico'    => 0,
            'estado'         => $estado,
            'created_by'     => Auth::id(),
        ]);

        if ($id) {
            Bitacora::registrar('CREAR', 'clientes', "Cliente creado: {$nombre} {$apellido} (ID: {$id})");
            Helper::flashMessage('success', 'Cliente registrado exitosamente.');
            Helper::redirect(APP_URL . '/clientes');
        } else {
            Helper::flashMessage('error', 'Error al registrar el cliente.');
            Helper::redirect(APP_URL . '/clientes/crear');
        }
    }

    public function edit(): void {
        Auth::requirePermission('clientes', 'editar');
        $id = (int)($_GET['id'] ?? 0);
        $cliente = $this->model->findById($id);

        if (!$cliente) {
            Helper::flashMessage('error', 'Cliente no encontrado.');
            Helper::redirect(APP_URL . '/clientes');
        }

        $pageTitle = 'Editar Cliente: ' . $cliente['nombre'];
        $view      = 'clientes/form.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function update(): void {
        Auth::requirePermission('clientes', 'editar');
        Csrf::checkRequest();

        $id            = (int)($_POST['id'] ?? 0);
        $nombre        = trim($_POST['nombre'] ?? '');
        $apellido      = trim($_POST['apellido'] ?? '');
        $razonSocial   = trim($_POST['razon_social'] ?? '');
        $documento     = trim($_POST['documento'] ?? '');
        $telefono      = trim($_POST['telefono'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $direccion     = trim($_POST['direccion'] ?? '');
        $limiteCredito = (float)($_POST['limite_credito'] ?? 0.0);
        $estado        = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        if ($id <= 0 || empty($nombre)) {
            Helper::flashMessage('error', 'Datos incompletos para actualizar cliente.');
            Helper::redirect(APP_URL . '/clientes');
        }

        $updated = $this->model->update($id, [
            'nombre'         => $nombre,
            'apellido'       => $apellido,
            'razon_social'   => $razonSocial ?: null,
            'documento'      => $documento ?: null,
            'telefono'       => $telefono ?: null,
            'email'          => $email ?: null,
            'direccion'      => $direccion ?: null,
            'limite_credito' => max(0, $limiteCredito),
            'estado'         => $estado,
        ]);

        if ($updated) {
            Bitacora::registrar('EDITAR', 'clientes', "Cliente actualizado: {$nombre} {$apellido} (ID: {$id})");
            Helper::flashMessage('success', 'Cliente actualizado exitosamente.');
        } else {
            Helper::flashMessage('error', 'Error al actualizar el cliente.');
        }

        Helper::redirect(APP_URL . '/clientes');
    }

    public function delete(): void {
        Auth::requirePermission('clientes', 'eliminar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        $cliente = $this->model->findById($id);

        if ($cliente && (int)$cliente['es_generico'] === 1) {
            Helper::flashMessage('error', 'No se puede eliminar el cliente genérico del sistema.');
            Helper::redirect(APP_URL . '/clientes');
        }

        if ($this->model->delete($id)) {
            Bitacora::registrar('ELIMINAR', 'clientes', "Cliente eliminado ID: {$id}");
            Helper::flashMessage('success', 'Cliente eliminado.');
        } else {
            Helper::flashMessage('error', 'Error al eliminar cliente.');
        }

        Helper::redirect(APP_URL . '/clientes');
    }

    public function export(): void {
        Auth::requirePermission('clientes', 'exportar');
        $clientes = $this->model->getAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=clientes_' . date('Ymd_His') . '.csv');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, ['ID', 'Nombre', 'Apellido', 'Razón Social', 'NIT/DPI', 'Teléfono', 'Email', 'Dirección', 'Límite Crédito', 'Compras', 'Total Gastado', 'Estado']);

        foreach ($clientes as $c) {
            fputcsv($out, [
                $c['id'],
                $c['nombre'],
                $c['apellido'],
                $c['razon_social'] ?? '',
                $c['documento'] ?? '',
                $c['telefono'] ?? '',
                $c['email'] ?? '',
                $c['direccion'] ?? '',
                $c['limite_credito'],
                $c['total_compras'],
                $c['total_gastado'],
                (int)$c['estado'] === 1 ? 'Activo' : 'Inactivo',
            ]);
        }
        fclose($out);
        exit;
    }
}

