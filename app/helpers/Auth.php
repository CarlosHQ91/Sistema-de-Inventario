<?php
class Auth {
    /**
     * Intenta autenticar al usuario y devuelve true en éxito.
     */
    public static function login(string $usuario, string $password): bool {
        $db = Database::getInstance();
        $user = UsuarioModel::findByUsuarioOEmail($usuario);

        if (!$user) {
            self::registrarIntento($usuario, false);
            Helper::flashMessage('error', 'Usuario o contraseña incorrectos.');
            return false;
        }

        // Verificar si está bloqueado
        if (UsuarioModel::estaBloqueado($user['id'])) {
            Helper::flashMessage('error', 'Cuenta bloqueada temporalmente. Intente en ' . LOGIN_LOCKOUT_MINUTES . ' minutos.');
            self::registrarIntento($usuario, false);
            return false;
        }

        // Estado activo
        if ((int)$user['estado'] !== 1) {
            Helper::flashMessage('error', 'Cuenta inactiva. Contacte al administrador.');
            return false;
        }

        // Verificar contraseña
        if (!password_verify($password, $user['password'])) {
            UsuarioModel::incrementarIntentos($user['id']);
            if ((int)$user['intentos_fallidos'] + 1 >= MAX_LOGIN_ATTEMPTS) {
                UsuarioModel::bloquearUsuario($user['id'], LOGIN_LOCKOUT_MINUTES);
                Helper::flashMessage('error', 'Demasiados intentos fallidos. Cuenta bloqueada por ' . LOGIN_LOCKOUT_MINUTES . ' minutos.');
            } else {
                $restantes = MAX_LOGIN_ATTEMPTS - ((int)$user['intentos_fallidos'] + 1);
                Helper::flashMessage('error', 'Usuario o contraseña incorrectos. Intentos restantes: ' . $restantes);
            }
            self::registrarIntento($usuario, false);
            return false;
        }

        // Éxito: regenerar sesión
        session_regenerate_id(true);

        // Obtener permisos del rol
        $permisos = UsuarioModel::getPermisosPorRol((int)$user['rol_id']);

        $_SESSION['user'] = [
            'id'           => (int)$user['id'],
            'nombre'       => $user['nombre'],
            'apellido'     => $user['apellido'],
            'usuario'      => $user['usuario'],
            'rol_id'       => (int)$user['rol_id'],
            'rol_nombre'   => $user['rol_nombre'] ?? '',
            'sucursal_id'  => (int)($user['sucursal_id'] ?? 0),
            'ip'           => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'last_activity'=> time(),
            'permisos'     => $permisos,
        ];

        // Resetear intentos y registrar acceso
        UsuarioModel::resetearIntentos($user['id']);
        UsuarioModel::actualizarUltimoAcceso($user['id']);
        self::registrarIntento($usuario, true);
        Bitacora::registrar('LOGIN', 'auth', 'Inicio de sesión exitoso');

        return true;
    }

    /**
     * Cierra la sesión del usuario actual.
     * No llama a check() para evitar la recursión cuando la sesión ya expiró.
     */
    public static function logout(): void {
        if (!empty($_SESSION['user'])) {
            Bitacora::registrar('LOGOUT', 'auth', 'Cierre de sesión');
        }
        self::destroySession();
    }

    /**
     * Destruye la sesión limpiando datos y cookie.
     */
    private static function destroySession(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Verifica si hay una sesión activa, no expirada, con usuario vigente
     * y permisos sincronizados con la base de datos.
     */
    public static function check(): bool {
        if (empty($_SESSION['user'])) {
            return false;
        }
        // Verificar expiración
        if ((time() - (int)($_SESSION['user']['last_activity'] ?? 0)) > SESSION_LIFETIME) {
            self::destroySession();
            return false;
        }

        // Revalidar en cada petición: usuario activo, rol vigente y permisos.
        $id = (int)($_SESSION['user']['id'] ?? 0);
        $user = $id > 0 ? UsuarioModel::findActivoById($id) : false;
        if (!$user) {
            self::destroySession();
            return false;
        }

        $permisos = UsuarioModel::getPermisosPorRol((int)$user['rol_id']);
        $_SESSION['user'] = array_merge($_SESSION['user'], [
            'nombre'      => $user['nombre'],
            'apellido'    => $user['apellido'],
            'usuario'     => $user['usuario'],
            'rol_id'      => (int)$user['rol_id'],
            'rol_nombre'  => $user['rol_nombre'] ?? '',
            'sucursal_id' => (int)($user['sucursal_id'] ?? 0),
            'permisos'    => $permisos,
        ]);

        self::refreshActivity();
        return true;
    }

    /**
     * Redirige al login si no hay sesión activa.
     */
    public static function requireLogin(): void {
        if (!self::check()) {
            Helper::redirect(APP_URL . '/login');
        }
    }

    /**
     * Retorna los datos del usuario de la sesión.
     */
    public static function user(): array|null {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Verifica si el usuario tiene un permiso específico.
     * Los permisos están cacheados en sesión como array de 'modulo.accion'.
     */
    public static function hasPermission(string $modulo, string $accion): bool {
        $user = self::user();
        if (!$user) {
            return false;
        }
        // Rol 1 (super admin) tiene todos los permisos
        if ((int)$user['rol_id'] === 1) {
            return true;
        }
        $permisos = $user['permisos'] ?? [];
        return in_array($modulo . '.' . $accion, $permisos, true);
    }

    /**
     * Retorna 403 si el usuario no tiene el permiso indicado.
     */
    public static function requirePermission(string $modulo, string $accion): void {
        if (!self::hasPermission($modulo, $accion)) {
            http_response_code(403);
            $error = 'Acceso denegado';
            require APP_PATH . '/views/errors/403.php';
            exit;
        }
    }

    /**
     * Retorna el ID del usuario de sesión.
     */
    public static function id(): int|null {
        return isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
    }

    /**
     * Retorna el rol ID del usuario de sesión.
     */
    public static function rolId(): int|null {
        return isset($_SESSION['user']['rol_id']) ? (int)$_SESSION['user']['rol_id'] : null;
    }

    /**
     * Actualiza la marca de tiempo de última actividad.
     */
    public static function refreshActivity(): void {
        if (isset($_SESSION['user'])) {
            $_SESSION['user']['last_activity'] = time();
        }
    }

    // -------------------------------------------------------------------------
    // Helpers privados
    // -------------------------------------------------------------------------

    private static function registrarIntento(string $usuario, bool $exitoso): void {
        try {
            $db = Database::getInstance();
            $db->query(
                "INSERT INTO intentos_login (usuario, ip, exitoso) VALUES (?, ?, ?)",
                [$usuario, $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', $exitoso ? 1 : 0]
            );
        } catch (Exception $e) {
            error_log("Error registrando intento login: " . $e->getMessage());
        }
    }
}
