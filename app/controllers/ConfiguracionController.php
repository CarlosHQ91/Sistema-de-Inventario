<?php
class ConfiguracionController {
    private ConfiguracionModel $model;
    private Database $db;

    public function __construct() {
        Auth::requireLogin();
        $this->model = new ConfiguracionModel();
        $this->db    = Database::getInstance();
    }

    public function index(): void {
        Auth::requirePermission('configuracion', 'ver');
        $config    = $this->model->getAllAsMap();
        $pageTitle = 'Configuración General del Sistema';
        $view      = 'configuracion/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function update(): void {
        Auth::requirePermission('configuracion', 'editar');
        Csrf::checkRequest();

        $data = [
            'empresa_nombre'      => trim($_POST['empresa_nombre'] ?? ''),
            'empresa_direccion'   => trim($_POST['empresa_direccion'] ?? ''),
            'moneda'              => trim($_POST['moneda'] ?? 'USD'),
            'moneda_simbolo'      => trim($_POST['moneda_simbolo'] ?? '$'),
            'impuesto_porcentaje' => (string)(float)($_POST['impuesto_porcentaje'] ?? 13),
            'formato_ticket'      => trim($_POST['formato_ticket'] ?? '80mm'),
            'stock_negativo'      => isset($_POST['stock_negativo']) ? '1' : '0',
            'metodo_valoracion'   => trim($_POST['metodo_valoracion'] ?? 'promedio_ponderado'),
            'correo_alertas'      => trim($_POST['correo_alertas'] ?? ''),
            'caja_diferencia_tolerada' => (string)max(0, (float)($_POST['caja_diferencia_tolerada'] ?? 1)),
            'caja_requiere_supervisor' => isset($_POST['caja_requiere_supervisor']) ? '1' : '0',
        ];

        try {
            $this->model->updateMultiple($data);
            Bitacora::registrar('EDITAR', 'configuracion', 'Parámetros del sistema actualizados');
            Helper::flashMessage('success', 'Configuración actualizada exitosamente.');
        } catch (Exception $e) {
            Helper::flashMessage('error', 'Error al guardar la configuración: ' . $e->getMessage());
        }

        Helper::redirect(APP_URL . '/configuracion');
    }

    /**
     * Genera un volcado completo de la base de datos SQL y lo descarga.
     */
    public function backup(): void {
        Auth::requirePermission('configuracion', 'exportar');

        // Nombre de archivo con fecha y hora
        $filename = 'respaldo_inventario_' . date('Y-m-d_H-i-s') . '.sql';

        $pdo = $this->db->getConnection();

        // Obtener todas las tablas
        $tables = [];
        $stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }

        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');

        fwrite($out, "-- ============================================================\n");
        fwrite($out, "-- Respaldo de Base de Datos - " . APP_NAME . "\n");
        fwrite($out, "-- Fecha: " . date('Y-m-d H:i:s') . "\n");
        fwrite($out, "-- Generado por usuario: " . htmlspecialchars(Auth::user()['usuario'] ?? 'admin') . "\n");
        fwrite($out, "-- ============================================================\n\n");
        fwrite($out, "SET FOREIGN_KEY_CHECKS=0;\n");
        fwrite($out, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
        fwrite($out, "START TRANSACTION;\n");
        fwrite($out, "SET time_zone = \"+00:00\";\n\n");

        foreach ($tables as $table) {
            // Estructura de la tabla
            $rowTable = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
            fwrite($out, "-- --------------------------------------------------------\n");
            fwrite($out, "-- Estructura de tabla para `{$table}`\n");
            fwrite($out, "-- --------------------------------------------------------\n");
            fwrite($out, "DROP TABLE IF EXISTS `{$table}`;\n");
            fwrite($out, $rowTable[1] . ";\n\n");

            // Datos de la tabla
            $stmtData = $pdo->query("SELECT * FROM `{$table}`");
            $columnCount = $stmtData->columnCount();

            if ($stmtData->rowCount() > 0) {
                fwrite($out, "-- Volcado de datos para la tabla `{$table}`\n");
                while ($row = $stmtData->fetch(PDO::FETCH_NUM)) {
                    $values = [];
                    for ($j = 0; $j < $columnCount; $j++) {
                        if ($row[$j] === null) {
                            $values[] = "NULL";
                        } else {
                            $values[] = $pdo->quote($row[$j]);
                        }
                    }
                    fwrite($out, "INSERT INTO `{$table}` VALUES(" . implode(", ", $values) . ");\n");
                }
                fwrite($out, "\n");
            }
        }

        fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
        fwrite($out, "COMMIT;\n");
        fclose($out);

        Bitacora::registrar('EXPORTAR', 'configuracion', "Respaldo de base de datos generado: {$filename}");
        exit;
    }

    /**
     * Auditoría y registro de bitácora.
     */
    public function bitacora(): void {
        Auth::requirePermission('configuracion', 'ver');

        $modulo = $_GET['modulo'] ?? '';
        $accion = $_GET['accion'] ?? '';
        $fecha  = $_GET['fecha']  ?? '';

        $sql = "SELECT b.*, u.usuario AS usuario_nombre, u.nombre, u.apellido
                FROM bitacora b
                LEFT JOIN usuarios u ON u.id = b.usuario_id
                WHERE 1=1";
        $params = [];

        if (!empty($modulo)) {
            $sql .= " AND b.modulo = ?";
            $params[] = $modulo;
        }

        if (!empty($accion)) {
            $sql .= " AND b.accion = ?";
            $params[] = $accion;
        }

        if (!empty($fecha)) {
            $sql .= " AND DATE(b.created_at) = ?";
            $params[] = $fecha;
        }

        $sql .= " ORDER BY b.id DESC LIMIT 300";
        $registros = $this->db->fetchAll($sql, $params);

        $modulos = $this->db->fetchAll("SELECT DISTINCT modulo FROM bitacora ORDER BY modulo ASC");
        $acciones = $this->db->fetchAll("SELECT DISTINCT accion FROM bitacora ORDER BY accion ASC");

        $pageTitle = 'Bitácora de Auditoría del Sistema';
        $view      = 'configuracion/bitacora.php';
        require APP_PATH . '/views/layouts/main.php';
    }
}

