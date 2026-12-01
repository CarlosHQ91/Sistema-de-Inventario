<?php
class Csrf {
    public static function generateToken(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validateToken(string $token): bool {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Alias de validateToken() para peticiones AJAX (POS, etc.).
     */
    public static function verify(string $token): bool {
        return self::validateToken($token);
    }

    public static function field(): string {
        $token = self::generateToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function checkRequest(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!self::validateToken($token)) {
                http_response_code(403);
                $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
                    || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
                if ($isAjax) {
                    die(json_encode(['error' => 'Token CSRF inválido']));
                }
                Helper::flashMessage('error', 'La sesión expiró o el formulario no es válido. Intente nuevamente.');
                Helper::redirect($_SERVER['HTTP_REFERER'] ?? APP_URL . '/dashboard');
            }
        }
    }
}
