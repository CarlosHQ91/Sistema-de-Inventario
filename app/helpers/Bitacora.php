<?php
class Bitacora {
    public static function registrar(string $accion, string $modulo, string $descripcion, mixed $datosAnteriores = null, mixed $datosNuevos = null): void {
        try {
            $db = Database::getInstance();
            $db->query(
                "INSERT INTO bitacora (usuario_id, accion, modulo, descripcion, datos_anteriores, datos_nuevos, ip, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    Auth::id(),
                    $accion,
                    $modulo,
                    $descripcion,
                    $datosAnteriores ? json_encode($datosAnteriores, JSON_UNESCAPED_UNICODE) : null,
                    $datosNuevos ? json_encode($datosNuevos, JSON_UNESCAPED_UNICODE) : null,
                    $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                    $_SERVER['HTTP_USER_AGENT'] ?? '',
                ]
            );
        } catch (Exception $e) {
            error_log("Error bitácora: " . $e->getMessage());
        }
    }
}
