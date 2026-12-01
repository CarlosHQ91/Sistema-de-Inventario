<?php
class InventarioController {
    private ExistenciaModel $existenciaModel;
    private MovimientoInventarioModel $kardexModel;
    private AlmacenModel $almacenModel;
    private ProductoModel $productoModel;

    public function __construct() {
        Auth::requireLogin();
        $this->existenciaModel = new ExistenciaModel();
        $this->kardexModel     = new MovimientoInventarioModel();
        $this->almacenModel    = new AlmacenModel();
        $this->productoModel   = new ProductoModel();
    }

    public function existencias(): void {
        Auth::requirePermission('inventario', 'ver');

        $filters = [
            'almacen_id' => $_GET['almacen_id'] ?? '',
            'search'     => trim($_GET['search'] ?? ''),
        ];

        $existencias = $this->existenciaModel->getValorizadas($filters);
        $almacenes   = $this->almacenModel->getAllActive();
        $totales     = $this->existenciaModel->getTotalesValorizados(!empty($filters['almacen_id']) ? (int)$filters['almacen_id'] : null);
        $alertas     = $this->existenciaModel->getAlertasStock();

        $pageTitle = 'Control de Existencias Valorizadas';
        $view      = 'inventario/existencias.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function kardex(): void {
        Auth::requirePermission('inventario', 'ver');

        $filters = [
            'producto_id' => $_GET['producto_id'] ?? '',
            'almacen_id'  => $_GET['almacen_id'] ?? '',
            'tipo'        => $_GET['tipo'] ?? '',
            'fecha_desde' => $_GET['fecha_desde'] ?? '',
            'fecha_hasta' => $_GET['fecha_hasta'] ?? '',
        ];

        $movimientos = $this->kardexModel->getKardex($filters);
        $productos   = $this->productoModel->getAllWithDetails();
        $almacenes   = $this->almacenModel->getAllActive();

        $pageTitle = 'Kardex de Movimientos';
        $view      = 'inventario/kardex.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function exportarExistencias(): void {
        Auth::requirePermission('inventario', 'exportar');
        $existencias = $this->existenciaModel->getValorizadas();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=existencias_valorizadas_' . date('Ymd_His') . '.csv');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, ['ID', 'SKU', 'Código Barras', 'Producto', 'Categoría', 'Sucursal', 'Almacén', 'Cantidad', 'Costo Promedio', 'Valor Total', 'Precio Venta', 'Ganancia Potencial', 'Stock Mínimo', 'Punto Reorden']);

        foreach ($existencias as $e) {
            fputcsv($out, [
                $e['id'],
                $e['sku'],
                $e['codigo_barras'] ?? '',
                $e['nombre'],
                $e['categoria'] ?? '',
                $e['sucursal'],
                $e['almacen'],
                $e['cantidad'],
                $e['costo_promedio'],
                $e['valor_total'],
                $e['precio_venta'],
                $e['ganancia_potencial'],
                $e['stock_minimo'],
                $e['punto_reorden'],
            ]);
        }
        fclose($out);
        exit;
    }

    public function exportarKardex(): void {
        Auth::requirePermission('inventario', 'exportar');
        $movimientos = $this->kardexModel->getKardex($_GET);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=kardex_' . date('Ymd_His') . '.csv');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, ['ID', 'Fecha', 'Tipo', 'SKU', 'Producto', 'Almacén', 'Cantidad', 'Costo Unit.', 'Saldo Ant.', 'Saldo Post.', 'Usuario', 'Notas']);

        foreach ($movimientos as $m) {
            fputcsv($out, [
                $m['id'],
                $m['created_at'],
                $m['tipo'],
                $m['producto_sku'],
                $m['producto_nombre'],
                $m['almacen_nombre'],
                $m['cantidad'],
                $m['costo_unitario'],
                $m['saldo_anterior'],
                $m['saldo_posterior'],
                $m['usuario_nombre'] ?? 'Sistema',
                $m['notas'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }
}

