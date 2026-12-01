<?php
// Configuración de la aplicación
define('APP_NAME', 'Sistema de Inventario');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/inventario');
define('APP_ENV', 'development'); // development | production
define('APP_TIMEZONE', 'America/Guatemala');
define('APP_LANG', 'es');

// Rutas del sistema
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');

// Sesión
define('SESSION_LIFETIME', 3600); // 1 hora
define('SESSION_NAME', 'inv_session');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);

// Seguridad
define('BCRYPT_COST', 12);

// Paginación
define('ITEMS_PER_PAGE', 25);

// Moneda y formato
define('CURRENCY', 'USD');
define('CURRENCY_SYMBOL', '$');
define('DECIMAL_SEPARATOR', '.');
define('THOUSANDS_SEPARATOR', ',');

// Errores (desactivar en producción)
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

date_default_timezone_set(APP_TIMEZONE);
