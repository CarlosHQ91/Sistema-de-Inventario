<?php
class AuthController {
    public function login(): void {
        if (Auth::check()) {
            Helper::redirect(APP_URL . '/dashboard');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::checkRequest();
            $usuario  = trim($_POST['usuario'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($usuario) || empty($password)) {
                Helper::flashMessage('error', 'Usuario y contraseña son requeridos.');
            } elseif (Auth::login($usuario, $password)) {
                Helper::redirect(APP_URL . '/dashboard');
            } else {
                // El mensaje de error ya lo setea Auth::login en flash
            }
        }

        $pageTitle = 'Iniciar Sesión';
        require APP_PATH . '/views/auth/login.php';
    }

    public function logout(): void {
        // El cierre de sesión solo se acepta por POST con token CSRF.
        Csrf::checkRequest();
        Auth::logout();
        Helper::redirect(APP_URL . '/login');
    }
}
