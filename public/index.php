<?php
require_once dirname(__DIR__) . '/config/config.php';

// Autoloader simple
spl_autoload_register(function ($class) {
    $paths = [
        APP_PATH . '/controllers/' . $class . '.php',
        APP_PATH . '/models/'      . $class . '.php',
        APP_PATH . '/helpers/'     . $class . '.php',
        APP_PATH . '/services/'    . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Iniciar sesión de forma segura
session_name(SESSION_NAME);
session_set_cookie_params([
    'lifetime' => SESSION_LIFETIME,
    'path'     => '/',
    'domain'   => '',
    'secure'   => false, // true en producción con HTTPS
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Enrutar
$router = new Router();
$router->dispatch();
