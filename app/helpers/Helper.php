<?php
class Helper {
    /**
     * Escapa HTML para salida segura.
     */
    public static function e(string $str): string {
        return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Redirige a la URL indicada y detiene la ejecución.
     */
    public static function redirect(string $url): void {
        header('Location: ' . $url);
        exit;
    }

    /**
     * Verifica si la solicitud es AJAX.
     */
    public static function isAjax(): bool {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Envía una respuesta JSON y detiene la ejecución.
     */
    public static function jsonResponse(array $data, int $code = 200): void {
        http_response_code($code);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Formatea un número como moneda con símbolo.
     */
    public static function formatMoney(float $amount): string {
        return CURRENCY_SYMBOL . ' ' . number_format(
            $amount,
            2,
            DECIMAL_SEPARATOR,
            THOUSANDS_SEPARATOR
        );
    }

    /**
     * Formatea una fecha MySQL al formato indicado.
     */
    public static function formatDate(string $date, string $format = 'd/m/Y'): string {
        if (empty($date) || $date === '0000-00-00') {
            return '';
        }
        try {
            $dt = new DateTime($date);
            return $dt->format($format);
        } catch (Exception $e) {
            return $date;
        }
    }

    /**
     * Genera un SKU único con prefijo opcional.
     */
    public static function generateSku(string $prefix = ''): string {
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $prefix));
        return $prefix . strtoupper(substr(md5(uniqid((string)rand(), true)), 0, 8));
    }

    /**
     * Sanitiza el nombre de un archivo para almacenamiento seguro.
     */
    public static function sanitizeFilename(string $filename): string {
        $filename = preg_replace('/[^A-Za-z0-9_.\-]/', '_', $filename);
        $filename = preg_replace('/_+/', '_', $filename);
        return trim($filename, '_');
    }

    /**
     * Calcula datos de paginación.
     *
     * @return array{total: int, perPage: int, currentPage: int, lastPage: int, from: int, to: int, baseUrl: string}
     */
    public static function paginate(int $total, int $perPage, int $currentPage, string $baseUrl): array {
        $perPage     = max(1, $perPage);
        $lastPage    = (int)ceil($total / $perPage);
        $currentPage = max(1, min($currentPage, $lastPage ?: 1));
        $from        = ($currentPage - 1) * $perPage + 1;
        $to          = min($currentPage * $perPage, $total);
        return [
            'total'       => $total,
            'perPage'     => $perPage,
            'currentPage' => $currentPage,
            'lastPage'    => $lastPage,
            'from'        => $total > 0 ? $from : 0,
            'to'          => $to,
            'baseUrl'     => $baseUrl,
        ];
    }

    /**
     * Guarda un mensaje flash en la sesión.
     */
    public static function flashMessage(string $type, string $message): void {
        $_SESSION['flash_messages'][] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    /**
     * Obtiene y limpia los mensajes flash de la sesión.
     */
    public static function getFlashMessages(): array {
        $messages = $_SESSION['flash_messages'] ?? [];
        unset($_SESSION['flash_messages']);
        return $messages;
    }

    /**
     * Formatea un número con decimales (sin símbolo de moneda).
     */
    public static function formatNumber(float $number, int $decimals = 2): string {
        return number_format($number, $decimals, '.', ',');
    }
}
