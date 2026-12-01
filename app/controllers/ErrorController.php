<?php
class ErrorController {
    public function notFound(): void {
        http_response_code(404);
        $pageTitle = 'Página no encontrada';
        require APP_PATH . '/views/errors/404.php';
    }

    public function forbidden(): void {
        http_response_code(403);
        $pageTitle = 'Acceso denegado';
        require APP_PATH . '/views/errors/403.php';
    }
}
