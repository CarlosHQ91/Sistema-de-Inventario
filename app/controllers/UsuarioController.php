<?php
class UsuarioController {
    private UsuarioModel $model;
    private RolModel $rolModel;
    private Database $db;

    public function __construct() {
        Auth::requireLogin();
        $this->model    = new UsuarioModel();
        $this->rolModel = new RolModel();
        $this->db       = Database::getInstance();
    }

    public function index(): void {
        Auth::requirePermission('usuarios', 'ver');
        $usuarios  = $this->model->getAllWithDetails();
        $roles     = $this->rolModel->getAllWithCounts();
        $pageTitle = 'Gestión de Usuarios';
        $view      = 'usuarios/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function create(): void {
        Auth::requirePermission('usuarios', 'crear');
        $roles      = $this->rolesAsignables();
        $sucursales = $this->db->fetchAll("SELECT id, nombre FROM sucursales WHERE estado = 1 ORDER BY nombre ASC");
        $usuario    = null;
        $pageTitle  = 'Nuevo Usuario';
        $view       = 'usuarios/form.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function store(): void {
        Auth::requirePermission('usuarios', 'crear');
        Csrf::checkRequest();

        $nombre     = trim($_POST['nombre'] ?? '');
        $apellido   = trim($_POST['apellido'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $username   = trim($_POST['usuario'] ?? '');
        $password   = $_POST['password'] ?? '';
        $rolId      = (int)($_POST['rol_id'] ?? 0);
        $sucursalId = (int)($_POST['sucursal_id'] ?? 0);
        $estado     = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        if (empty($nombre) || empty($apellido) || empty($email) || empty($username) || empty($password) || $rolId <= 0) {
            Helper::flashMessage('error', 'Todos los campos marcados con (*) son obligatorios.');
            Helper::redirect(APP_URL . '/usuarios/crear');
        }

        if (!$this->puedeAsignarRol($rolId)) {
            Helper::flashMessage('error', 'No tiene permiso para asignar el rol seleccionado.');
            Helper::redirect(APP_URL . '/usuarios/crear');
        }

        if (strlen($password) < 6) {
            Helper::flashMessage('error', 'La contraseña debe tener al menos 6 caracteres.');
            Helper::redirect(APP_URL . '/usuarios/crear');
        }

        // Verificar duplicados
        $existente = UsuarioModel::findByUsuarioOEmail($username);
        if ($existente) {
            Helper::flashMessage('error', 'El nombre de usuario ya está registrado.');
            Helper::redirect(APP_URL . '/usuarios/crear');
        }

        $existenteEmail = UsuarioModel::findByUsuarioOEmail($email);
        if ($existenteEmail) {
            Helper::flashMessage('error', 'El correo electrónico ya está registrado.');
            Helper::redirect(APP_URL . '/usuarios/crear');
        }

        try {
            $id = $this->model->createUsuario([
                'nombre'      => $nombre,
                'apellido'    => $apellido,
                'email'       => $email,
                'usuario'     => $username,
                'password'    => $password,
                'rol_id'      => $rolId,
                'sucursal_id' => $sucursalId > 0 ? $sucursalId : null,
                'estado'      => $estado,
                'created_by'  => Auth::id()
            ]);

            Bitacora::registrar('CREAR', 'usuarios', "Usuario creado: {$username} (ID: {$id})");
            Helper::flashMessage('success', 'Usuario registrado correctamente.');
            Helper::redirect(APP_URL . '/usuarios');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al crear usuario: ' . $e->getMessage());
            Helper::redirect(APP_URL . '/usuarios/crear');
        }
    }

    public function edit(): void {
        Auth::requirePermission('usuarios', 'editar');
        $id = (int)($_GET['id'] ?? 0);
        $usuario = $this->model->findById($id);

        if (!$usuario) {
            Helper::flashMessage('error', 'Usuario no encontrado.');
            Helper::redirect(APP_URL . '/usuarios');
        }

        // Impedir que un usuario distinto de id=1 edite al usuario id=1
        if ($id === 1 && Auth::id() !== 1) {
            Helper::flashMessage('error', 'Solo el Administrador principal (ID: 1) puede modificar su cuenta.');
            Helper::redirect(APP_URL . '/usuarios');
        }

        // Un usuario que no sea Administrador no puede editar la cuenta admin.
        if (Auth::rolId() !== 1 && (int)$usuario['rol_id'] === 1) {
            Helper::flashMessage('error', 'No tiene permiso para modificar una cuenta de Administrador.');
            Helper::redirect(APP_URL . '/usuarios');
        }

        $roles      = $this->rolesAsignables();
        $sucursales = $this->db->fetchAll("SELECT id, nombre FROM sucursales WHERE estado = 1 ORDER BY nombre ASC");
        $pageTitle  = 'Editar Usuario: ' . $usuario['usuario'];
        $view       = 'usuarios/form.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function update(): void {
        Auth::requirePermission('usuarios', 'editar');
        Csrf::checkRequest();

        $id         = (int)($_POST['id'] ?? 0);
        $nombre     = trim($_POST['nombre'] ?? '');
        $apellido   = trim($_POST['apellido'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $username   = trim($_POST['usuario'] ?? '');
        $password   = $_POST['password'] ?? '';
        $rolId      = (int)($_POST['rol_id'] ?? 0);
        $sucursalId = (int)($_POST['sucursal_id'] ?? 0);
        $estado     = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        if ($id <= 0 || empty($nombre) || empty($apellido) || empty($email) || empty($username) || $rolId <= 0) {
            Helper::flashMessage('error', 'Datos incompletos.');
            Helper::redirect(APP_URL . '/usuarios/editar?id=' . $id);
        }

        $objetivo = $this->model->findById($id);
        if (!$objetivo) {
            Helper::flashMessage('error', 'Usuario no encontrado.');
            Helper::redirect(APP_URL . '/usuarios');
        }

        $soyAdmin = Auth::rolId() === 1;

        // Impedir que un usuario distinto de id=1 edite al usuario id=1
        if ($id === 1 && Auth::id() !== 1) {
            Helper::flashMessage('error', 'Solo el Administrador principal (ID: 1) puede modificar su cuenta.');
            Helper::redirect(APP_URL . '/usuarios');
        }

        // Impedir que un no-administrador edite o secuestre cuentas admin.
        if (!$soyAdmin && (int)$objetivo['rol_id'] === 1) {
            Helper::flashMessage('error', 'No tiene permiso para modificar una cuenta de Administrador.');
            Helper::redirect(APP_URL . '/usuarios');
        }

        // Solo un Administrador puede asignar el rol 1.
        if (!$soyAdmin && $rolId === 1) {
            Helper::flashMessage('error', 'No tiene permiso para asignar el rol Administrador.');
            Helper::redirect(APP_URL . '/usuarios/editar?id=' . $id);
        }

        // No permitir cambiar la contraseña de otro administrador.
        if ((int)$objetivo['rol_id'] === 1 && $id !== Auth::id() && $password !== '') {
            Helper::flashMessage('error', 'No está permitido cambiar la contraseña de otro Administrador.');
            Helper::redirect(APP_URL . '/usuarios/editar?id=' . $id);
        }

        // Si es el admin inicial (id=1), no permitir cambiarle el rol o desactivarlo
        if ($id === 1) {
            $rolId  = 1;
            $estado = 1;
        }

        try {
            $this->model->updateUsuario($id, [
                'nombre'      => $nombre,
                'apellido'    => $apellido,
                'email'       => $email,
                'usuario'     => $username,
                'password'    => !empty($password) ? $password : null,
                'rol_id'      => $rolId,
                'sucursal_id' => $sucursalId > 0 ? $sucursalId : null,
                'estado'      => $estado,
            ]);

            Bitacora::registrar('EDITAR', 'usuarios', "Usuario actualizado: {$username} (ID: {$id})");
            Helper::flashMessage('success', 'Usuario actualizado correctamente.');
            Helper::redirect(APP_URL . '/usuarios');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al actualizar usuario: ' . $e->getMessage());
            Helper::redirect(APP_URL . '/usuarios/editar?id=' . $id);
        }
    }

    public function delete(): void {
        Auth::requirePermission('usuarios', 'eliminar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        if ($id === Auth::id()) {
            Helper::flashMessage('error', 'No puedes eliminar tu propia cuenta de usuario.');
            Helper::redirect(APP_URL . '/usuarios');
        }

        if ($id === 1) {
            Helper::flashMessage('error', 'No se puede eliminar la cuenta del Administrador principal.');
            Helper::redirect(APP_URL . '/usuarios');
        }

        $target = $this->model->findById($id);
        if (!$target) {
            Helper::flashMessage('error', 'Usuario no encontrado.');
            Helper::redirect(APP_URL . '/usuarios');
        }

        if (Auth::rolId() !== 1 && (int)$target['rol_id'] === 1) {
            Helper::flashMessage('error', 'No tiene permiso para eliminar una cuenta de Administrador.');
            Helper::redirect(APP_URL . '/usuarios');
        }

        try {
            $this->model->deleteUsuario($id);
            Bitacora::registrar('ELIMINAR', 'usuarios', "Usuario eliminado ID: {$id}");
            Helper::flashMessage('success', 'Usuario eliminado correctamente.');
        } catch (Exception $e) {
            Helper::flashMessage('error', $e->getMessage());
        }

        Helper::redirect(APP_URL . '/usuarios');
    }

    /**
     * Roles que el usuario autenticado puede asignar.
     * Solo un Administrador puede ver/asignar el rol Administrador (id 1).
     */
    private function rolesAsignables(): array {
        $roles = $this->rolModel->getAllWithCounts();
        if (Auth::rolId() !== 1) {
            $roles = array_values(array_filter(
                $roles,
                fn($r) => (int)$r['id'] !== 1
            ));
        }
        return $roles;
    }

    /**
     * Indica si el usuario autenticado puede asignar el rol indicado.
     */
    private function puedeAsignarRol(int $rolId): bool {
        if ($rolId <= 0) {
            return false;
        }
        if ($rolId === 1) {
            return Auth::rolId() === 1;
        }
        foreach ($this->rolesAsignables() as $rol) {
            if ((int)$rol['id'] === $rolId) {
                return true;
            }
        }
        return false;
    }
}

