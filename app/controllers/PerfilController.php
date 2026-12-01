<?php
class PerfilController {
    private UsuarioModel $model;
    private Database $db;

    public function __construct() {
        Auth::requireLogin();
        $this->model = new UsuarioModel();
        $this->db    = Database::getInstance();
    }

    public function index(): void {
        $usuario = $this->model->findById(Auth::id());
        if (!$usuario) {
            Helper::flashMessage('error', 'No se pudo cargar el perfil del usuario.');
            Auth::logout();
            Helper::redirect(APP_URL . '/login');
        }

        $sucursal = null;
        if (!empty($usuario['sucursal_id'])) {
            $sucursal = $this->db->fetch(
                "SELECT nombre FROM sucursales WHERE id = ? LIMIT 1",
                [(int)$usuario['sucursal_id']]
            );
        }

        $pageTitle = 'Mi Perfil';
        $view      = 'perfil/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function update(): void {
        Csrf::checkRequest();

        $usuario = $this->model->findById(Auth::id());
        if (!$usuario) {
            Helper::flashMessage('error', 'No se pudo cargar el perfil del usuario.');
            Auth::logout();
            Helper::redirect(APP_URL . '/login');
        }

        $nombre   = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $username = trim($_POST['usuario'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($nombre === '' || $apellido === '' || $email === '' || $username === '') {
            Helper::flashMessage('error', 'Todos los campos marcados con (*) son obligatorios.');
            Helper::redirect(APP_URL . '/perfil');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Helper::flashMessage('error', 'El correo electrónico no es válido.');
            Helper::redirect(APP_URL . '/perfil');
        }
        if ($password !== '' && strlen($password) < 6) {
            Helper::flashMessage('error', 'La contraseña debe tener al menos 6 caracteres.');
            Helper::redirect(APP_URL . '/perfil');
        }

        $duplicado = $this->db->fetch(
            "SELECT id FROM usuarios
             WHERE (usuario = ? OR email = ?) AND id <> ? AND deleted_at IS NULL
             LIMIT 1",
            [$username, $email, Auth::id()]
        );
        if ($duplicado) {
            Helper::flashMessage('error', 'El usuario o correo electrónico ya está registrado por otra cuenta.');
            Helper::redirect(APP_URL . '/perfil');
        }

        try {
            $this->model->updateUsuario(Auth::id(), [
                'nombre'      => $nombre,
                'apellido'    => $apellido,
                'email'       => $email,
                'usuario'     => $username,
                'password'    => $password !== '' ? $password : null,
                'rol_id'      => (int)$usuario['rol_id'],
                'sucursal_id' => $usuario['sucursal_id'] !== null ? (int)$usuario['sucursal_id'] : null,
                'estado'      => (int)$usuario['estado'],
            ]);

            $_SESSION['user']['nombre']   = $nombre;
            $_SESSION['user']['apellido'] = $apellido;
            $_SESSION['user']['usuario']  = $username;

            Bitacora::registrar('EDITAR', 'perfil', 'Actualización de datos del propio perfil');
            Helper::flashMessage('success', 'Perfil actualizado correctamente.');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al actualizar el perfil: ' . $e->getMessage());
        }

        Helper::redirect(APP_URL . '/perfil');
    }
}
