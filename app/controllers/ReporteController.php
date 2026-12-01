<?php
/**
 * ReporteController - Generación de reportes operativos, analíticos y financieros.
 */
class ReporteController {
    private Database $db;

    public function __construct() {
        Auth::requireLogin();
        Auth::requirePermission('reportes', 'ver');
        $this->db = Database::getInstance();
    }

    /**
     * Hub principal de reportes.
     */
    public function index(): void {
        $pageTitle = 'Centro de Reportes';
        $view      = 'reportes/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    /**
     * Reporte de Ventas y Utilidad Bruta por período.
     */
    public function ventas(): void {
        $fechaDesde   = $_GET['fecha_desde']   ?? date('Y-m-01');
        $fechaHasta   = $_GET['fecha_hasta']   ?? date('Y-m-d');
        $categoriaId  = (int)($_GET['categoria_id'] ?? 0);
        $vendedorId   = (int)($_GET['vendedor_id'] ?? 0);

        $sql = "SELECT v.numero, v.created_at AS fecha,
                       c.nombre AS cliente_nombre, c.apellido AS cliente_apellido,
                       u.usuario AS vendedor_nombre,
                       p.nombre AS producto_nombre, p.sku AS producto_sku,
                       cat.nombre AS categoria_nombre,
                       v.total AS venta_total,
                       vd.cantidad, vd.precio_unitario, vd.impuesto,
                       vd.subtotal AS linea_subtotal,
                       (v.descuento * vd.subtotal / NULLIF(v.subtotal, 0)) AS descuento_linea,
                       SUM(vd.subtotal - (v.descuento * vd.subtotal / NULLIF(v.subtotal, 0)))
                           OVER (PARTITION BY v.id) AS venta_neto_total,
                       COALESCE(dv.dev_cantidad, 0) AS dev_cantidad,
                       COALESCE(dv.dev_subtotal, 0) AS dev_subtotal,
                       COALESCE(kc.costo_promedio, p.costo) AS costo_unitario,
                       ROUND(
                           (vd.cantidad - COALESCE(dv.dev_cantidad, 0))
                           * COALESCE(kc.costo_promedio, p.costo), 2
                       ) AS costo_total
                FROM ventas_detalle vd
                INNER JOIN ventas v ON v.id = vd.venta_id
                INNER JOIN clientes c ON c.id = v.cliente_id
                INNER JOIN usuarios u ON u.id = v.vendedor_id
                INNER JOIN productos p ON p.id = vd.producto_id
                INNER JOIN categorias cat ON cat.id = p.categoria_id
                LEFT JOIN (
                    SELECT dd.venta_detalle_id,
                           SUM(dd.cantidad) AS dev_cantidad,
                           SUM(dd.subtotal) AS dev_subtotal
                    FROM devoluciones_detalle dd
                    INNER JOIN devoluciones d ON d.id = dd.devolucion_id
                    WHERE d.estado = 'completada'
                    GROUP BY dd.venta_detalle_id
                ) dv ON dv.venta_detalle_id = vd.id
                LEFT JOIN (
                    SELECT referencia_id, producto_id, variante_id,
                           SUM(cantidad * costo_unitario) / NULLIF(SUM(cantidad), 0) AS costo_promedio
                    FROM movimientos_inventario
                    WHERE tipo = 'salida_venta' AND referencia_tipo = 'venta'
                    GROUP BY referencia_id, producto_id, variante_id
                ) kc ON kc.referencia_id = v.id
                    AND kc.producto_id = vd.producto_id
                    AND kc.variante_id <=> vd.variante_id
                WHERE v.estado = 'completada'
                  AND DATE(v.created_at) >= ? AND DATE(v.created_at) <= ?";
        
        $params = [$fechaDesde, $fechaHasta];

        if ($categoriaId > 0) {
            $sql .= " AND p.categoria_id = ?";
            $params[] = $categoriaId;
        }

        if ($vendedorId > 0) {
            $sql .= " AND v.vendedor_id = ?";
            $params[] = $vendedorId;
        }

        $sql .= " ORDER BY v.created_at DESC, v.id DESC";

        $items = $this->procesarLineasVentas($this->db->fetchAll($sql, $params));

        $categorias = $this->db->fetchAll("SELECT id, nombre FROM categorias WHERE deleted_at IS NULL ORDER BY nombre ASC");
        $vendedores = $this->db->fetchAll("SELECT id, usuario FROM usuarios WHERE estado = 1 ORDER BY usuario ASC");

        $totales = [
            'unidades' => array_sum(array_column($items, 'cantidad')),
            'ventas'   => array_sum(array_column($items, 'subtotal')),
            'costo'    => array_sum(array_column($items, 'costo_total')),
            'utilidad' => array_sum(array_column($items, 'utilidad_bruta')),
        ];

        $pageTitle = 'Reporte de Ventas y Rentabilidad';
        $view      = 'reportes/ventas.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    /**
     * Exportar reporte de ventas a CSV.
     */
    public function exportarVentas(): void {
        Auth::requirePermission('reportes', 'exportar');

        $fechaDesde   = $_GET['fecha_desde']   ?? date('Y-m-01');
        $fechaHasta   = $_GET['fecha_hasta']   ?? date('Y-m-d');
        $categoriaId  = (int)($_GET['categoria_id'] ?? 0);
        $vendedorId   = (int)($_GET['vendedor_id'] ?? 0);

        $sql = "SELECT v.numero, v.created_at AS fecha,
                       CONCAT(c.nombre, ' ', COALESCE(c.apellido, '')) AS cliente,
                       u.usuario AS vendedor,
                       p.nombre AS producto, p.sku,
                       cat.nombre AS categoria,
                       v.total AS venta_total,
                       vd.cantidad, vd.precio_unitario, vd.impuesto,
                       vd.subtotal AS linea_subtotal,
                       (v.descuento * vd.subtotal / NULLIF(v.subtotal, 0)) AS descuento_linea,
                       SUM(vd.subtotal - (v.descuento * vd.subtotal / NULLIF(v.subtotal, 0)))
                           OVER (PARTITION BY v.id) AS venta_neto_total,
                       COALESCE(dv.dev_cantidad, 0) AS dev_cantidad,
                       COALESCE(dv.dev_subtotal, 0) AS dev_subtotal,
                       COALESCE(kc.costo_promedio, p.costo) AS costo_unitario,
                       ROUND(
                           (vd.cantidad - COALESCE(dv.dev_cantidad, 0))
                           * COALESCE(kc.costo_promedio, p.costo), 2
                       ) AS costo_total
                FROM ventas_detalle vd
                INNER JOIN ventas v ON v.id = vd.venta_id
                INNER JOIN clientes c ON c.id = v.cliente_id
                INNER JOIN usuarios u ON u.id = v.vendedor_id
                INNER JOIN productos p ON p.id = vd.producto_id
                INNER JOIN categorias cat ON cat.id = p.categoria_id
                LEFT JOIN (
                    SELECT dd.venta_detalle_id,
                           SUM(dd.cantidad) AS dev_cantidad,
                           SUM(dd.subtotal) AS dev_subtotal
                    FROM devoluciones_detalle dd
                    INNER JOIN devoluciones d ON d.id = dd.devolucion_id
                    WHERE d.estado = 'completada'
                    GROUP BY dd.venta_detalle_id
                ) dv ON dv.venta_detalle_id = vd.id
                LEFT JOIN (
                    SELECT referencia_id, producto_id, variante_id,
                           SUM(cantidad * costo_unitario) / NULLIF(SUM(cantidad), 0) AS costo_promedio
                    FROM movimientos_inventario
                    WHERE tipo = 'salida_venta' AND referencia_tipo = 'venta'
                    GROUP BY referencia_id, producto_id, variante_id
                ) kc ON kc.referencia_id = v.id
                    AND kc.producto_id = vd.producto_id
                    AND kc.variante_id <=> vd.variante_id
                WHERE v.estado = 'completada'
                  AND DATE(v.created_at) >= ? AND DATE(v.created_at) <= ?";
        
        $params = [$fechaDesde, $fechaHasta];
        if ($categoriaId > 0) {
            $sql .= " AND p.categoria_id = ?";
            $params[] = $categoriaId;
        }
        if ($vendedorId > 0) {
            $sql .= " AND v.vendedor_id = ?";
            $params[] = $vendedorId;
        }
        $sql .= " ORDER BY v.created_at DESC";

        $rows = $this->procesarLineasVentas($this->db->fetchAll($sql, $params));

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="reporte_ventas_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, ['Venta #', 'Fecha', 'Cliente', 'Vendedor', 'Producto', 'SKU', 'Categoría', 'Cantidad', 'Precio Unit.', 'Total Venta', 'Costo Total', 'Utilidad Bruta']);

        foreach ($rows as $r) {
            fputcsv($out, [
                $r['numero'],
                $r['fecha'],
                $r['cliente'],
                $r['vendedor'],
                $r['producto'],
                $r['sku'],
                $r['categoria'],
                $r['cantidad'],
                number_format((float)$r['precio_unitario'], 2),
                number_format((float)$r['subtotal'], 2),
                number_format((float)$r['costo_total'], 2),
                number_format((float)$r['utilidad_bruta'], 2)
            ]);
        }
        fclose($out);
        exit;
    }

    /**
     * Reporte de Inventario Valorizado (Costo vs Precio de Venta).
     */
    public function valorizado(): void {
        $almacenId   = (int)($_GET['almacen_id'] ?? 0);
        $categoriaId = (int)($_GET['categoria_id'] ?? 0);

        $sql = "SELECT p.id, p.sku, p.nombre, cat.nombre AS categoria,
                       a.nombre AS almacen,
                       e.cantidad, e.costo_promedio AS costo, p.precio_venta,
                       (e.cantidad * e.costo_promedio) AS valor_costo,
                       (e.cantidad * p.precio_venta) AS valor_venta,
                       ((e.cantidad * p.precio_venta) - (e.cantidad * e.costo_promedio)) AS ganancia_potencial
                FROM existencias e
                INNER JOIN productos p ON p.id = e.producto_id
                INNER JOIN almacenes a ON a.id = e.almacen_id
                INNER JOIN categorias cat ON cat.id = p.categoria_id
                WHERE p.deleted_at IS NULL AND p.estado = 1";
        
        $params = [];
        if ($almacenId > 0) {
            $sql .= " AND e.almacen_id = ?";
            $params[] = $almacenId;
        }
        if ($categoriaId > 0) {
            $sql .= " AND p.categoria_id = ?";
            $params[] = $categoriaId;
        }

        $sql .= " ORDER BY cat.nombre ASC, p.nombre ASC";
        $items = $this->db->fetchAll($sql, $params);

        $almacenes  = $this->db->fetchAll("SELECT id, nombre FROM almacenes WHERE estado = 1 ORDER BY nombre ASC");
        $categorias = $this->db->fetchAll("SELECT id, nombre FROM categorias WHERE deleted_at IS NULL ORDER BY nombre ASC");

        $totales = [
            'unidades'           => array_sum(array_column($items, 'cantidad')),
            'valor_costo'        => array_sum(array_column($items, 'valor_costo')),
            'valor_venta'        => array_sum(array_column($items, 'valor_venta')),
            'ganancia_potencial' => array_sum(array_column($items, 'ganancia_potencial')),
        ];

        $pageTitle = 'Inventario Valorizado';
        $view      = 'reportes/valorizado.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    /**
     * Exportar reporte valorizado a CSV.
     */
    public function exportarValorizado(): void {
        Auth::requirePermission('reportes', 'exportar');

        $almacenId   = (int)($_GET['almacen_id'] ?? 0);
        $categoriaId = (int)($_GET['categoria_id'] ?? 0);

        $sql = "SELECT p.sku, p.nombre, cat.nombre AS categoria,
                       a.nombre AS almacen,
                       e.cantidad, e.costo_promedio AS costo, p.precio_venta,
                       (e.cantidad * e.costo_promedio) AS valor_costo,
                       (e.cantidad * p.precio_venta) AS valor_venta,
                       ((e.cantidad * p.precio_venta) - (e.cantidad * e.costo_promedio)) AS margen
                FROM existencias e
                INNER JOIN productos p ON p.id = e.producto_id
                INNER JOIN almacenes a ON a.id = e.almacen_id
                INNER JOIN categorias cat ON cat.id = p.categoria_id
                WHERE p.deleted_at IS NULL AND p.estado = 1";
        $params = [];
        if ($almacenId > 0) {
            $sql .= " AND e.almacen_id = ?";
            $params[] = $almacenId;
        }
        if ($categoriaId > 0) {
            $sql .= " AND p.categoria_id = ?";
            $params[] = $categoriaId;
        }
        $sql .= " ORDER BY p.nombre ASC";

        $rows = $this->db->fetchAll($sql, $params);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="inventario_valorizado_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, ['SKU', 'Producto', 'Categoría', 'Almacén', 'Stock Actual', 'Costo Unit.', 'Precio Venta', 'Valor al Costo', 'Valor a Venta', 'Margen Potencial']);

        foreach ($rows as $r) {
            fputcsv($out, [
                $r['sku'],
                $r['nombre'],
                $r['categoria'],
                $r['almacen'],
                $r['cantidad'],
                number_format((float)$r['costo'], 2),
                number_format((float)$r['precio_venta'], 2),
                number_format((float)$r['valor_costo'], 2),
                number_format((float)$r['valor_venta'], 2),
                number_format((float)$r['margen'], 2)
            ]);
        }
        fclose($out);
        exit;
    }

    /**
     * Reporte de Alertas de Stock Bajo y Punto de Reorden.
     */
    public function stockBajo(): void {
        $sql = "SELECT p.id, p.sku, p.nombre, cat.nombre AS categoria_nombre,
                       m.nombre AS marca_nombre,
                       p.stock_minimo, p.punto_reorden, p.stock_maximo,
                       COALESCE(e.total_stock, 0) AS stock_actual,
                       pr.nombre AS proveedor_nombre, pr.telefono AS proveedor_telefono,
                       (p.stock_minimo - COALESCE(e.total_stock, 0)) AS deficit
                FROM productos p
                INNER JOIN categorias cat ON cat.id = p.categoria_id
                LEFT JOIN marcas m ON m.id = p.marca_id
                LEFT JOIN proveedores pr ON pr.id = p.proveedor_principal_id
                LEFT JOIN (
                    SELECT producto_id, SUM(cantidad) AS total_stock
                    FROM existencias
                    GROUP BY producto_id
                ) e ON e.producto_id = p.id
                WHERE p.deleted_at IS NULL AND p.estado = 1
                  AND (COALESCE(e.total_stock, 0) <= p.stock_minimo OR COALESCE(e.total_stock, 0) <= p.punto_reorden)
                  AND (p.stock_minimo > 0 OR p.punto_reorden > 0)
                ORDER BY (COALESCE(e.total_stock, 0) - p.stock_minimo) ASC";

        $items = $this->db->fetchAll($sql);

        $pageTitle = 'Alertas de Stock Bajo y Reorden';
        $view      = 'reportes/stock_bajo.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    /**
     * Reporte de Alertas de Vencimiento de Lotes (vencidos y próximos a vencer).
     */
    public function vencimientos(): void {
        $dias      = (int)($_GET['dias'] ?? 30);
        $almacenId = (int)($_GET['almacen_id'] ?? 0);

        if (!in_array($dias, [7, 15, 30, 60, 90], true)) {
            $dias = 30;
        }

        $items     = $this->getLotesVencimiento($dias, $almacenId);
        $almacenes = $this->db->fetchAll("SELECT id, nombre FROM almacenes WHERE estado = 1 ORDER BY nombre ASC");

        $resumen = [
            'lotes'      => count($items),
            'vencidos'   => 0,
            'criticos'   => 0,
            'por_vencer' => 0,
            'valor'      => 0.0,
        ];

        foreach ($items as $item) {
            $diasRestantes = (int)$item['dias_restantes'];
            $resumen['valor'] += (float)$item['valor_stock'];

            if ($diasRestantes < 0) {
                $resumen['vencidos']++;
            } elseif ($diasRestantes <= 7) {
                $resumen['criticos']++;
            } else {
                $resumen['por_vencer']++;
            }
        }

        $pageTitle = 'Alertas de Vencimiento de Lotes';
        $view      = 'reportes/vencimientos.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    /**
     * Exportar reporte de vencimientos a CSV.
     */
    public function exportarVencimientos(): void {
        Auth::requirePermission('reportes', 'exportar');

        $dias      = (int)($_GET['dias'] ?? 30);
        $almacenId = (int)($_GET['almacen_id'] ?? 0);

        if (!in_array($dias, [7, 15, 30, 60, 90], true)) {
            $dias = 30;
        }

        $rows = $this->getLotesVencimiento($dias, $almacenId);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="reporte_vencimientos_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, ['SKU', 'Producto', 'Categoría', 'Lote', 'Vencimiento', 'Días Restantes', 'Estado', 'Almacén', 'Stock Lote', 'Costo Unit.', 'Valor Stock', 'Proveedor', 'Teléfono']);

        foreach ($rows as $r) {
            $diasRestantes = (int)$r['dias_restantes'];
            $estado = $diasRestantes < 0 ? 'VENCIDO' : ($diasRestantes <= 7 ? 'CRÍTICO' : 'POR VENCER');

            fputcsv($out, [
                $r['sku'],
                $r['producto_nombre'],
                $r['categoria_nombre'],
                $r['numero_lote'],
                $r['fecha_vencimiento'],
                $diasRestantes,
                $estado,
                $r['almacen_nombre'],
                number_format((float)$r['stock_lote'], 3),
                number_format((float)$r['costo_unitario'], 2),
                number_format((float)$r['valor_stock'], 2),
                $r['proveedor_nombre'] ?? '',
                $r['proveedor_telefono'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    /**
     * Lotes con existencia disponible que vencen dentro del rango indicado.
     */
    private function getLotesVencimiento(int $dias, int $almacenId): array {
        $sql = "SELECT l.id AS lote_id, l.numero_lote, l.fecha_vencimiento, l.costo_unitario,
                       p.id AS producto_id, p.sku, p.nombre AS producto_nombre,
                       cat.nombre AS categoria_nombre,
                       pr.nombre AS proveedor_nombre, pr.telefono AS proveedor_telefono,
                       a.id AS almacen_id, a.nombre AS almacen_nombre,
                       mov.stock AS stock_lote,
                       (mov.stock * COALESCE(l.costo_unitario, p.costo, 0)) AS valor_stock,
                       DATEDIFF(l.fecha_vencimiento, CURDATE()) AS dias_restantes
                FROM producto_lotes l
                INNER JOIN productos p ON p.id = l.producto_id
                    AND p.deleted_at IS NULL AND p.estado = 1
                INNER JOIN categorias cat ON cat.id = p.categoria_id
                LEFT JOIN proveedores pr ON pr.id = l.proveedor_id
                INNER JOIN (
                    SELECT lote_id, almacen_id,
                           SUM(CASE WHEN tipo IN ('entrada_compra','ajuste_entrada','transferencia_entrada','devolucion_cliente','apertura')
                                    THEN cantidad ELSE -cantidad END) AS stock
                    FROM movimientos_inventario
                    WHERE lote_id IS NOT NULL
                    GROUP BY lote_id, almacen_id
                    HAVING stock > 0
                ) mov ON mov.lote_id = l.id
                INNER JOIN almacenes a ON a.id = mov.almacen_id AND a.estado = 1
                WHERE l.fecha_vencimiento IS NOT NULL
                  AND l.fecha_vencimiento <= DATE_ADD(CURDATE(), INTERVAL " . $dias . " DAY)";

        $params = [];
        if ($almacenId > 0) {
            $sql .= " AND mov.almacen_id = ?";
            $params[] = $almacenId;
        }

        $sql .= " ORDER BY l.fecha_vencimiento ASC, p.nombre ASC";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Reporte de Baja Rotación / Inventario Muerto y Clasificación ABC.
     */
    public function rotacion(): void {
        $diasSinVenta = (int)($_GET['dias'] ?? 30);
        if ($diasSinVenta < 7) $diasSinVenta = 30;

        // Productos sin salida de venta en los últimos X días pero con existencia > 0
        $sql = "SELECT p.id, p.sku, p.nombre, cat.nombre AS categoria,
                       COALESCE(e.total_stock, 0) AS stock_actual,
                       p.costo,
                       COALESCE(e.valor_costo, 0) AS capital_inmovilizado,
                       MAX(v.created_at) AS ultima_venta
                FROM productos p
                INNER JOIN categorias cat ON cat.id = p.categoria_id
                INNER JOIN (
                    SELECT producto_id,
                           SUM(cantidad) AS total_stock,
                           SUM(cantidad * costo_promedio) AS valor_costo
                    FROM existencias
                    GROUP BY producto_id
                    HAVING total_stock > 0
                ) e ON e.producto_id = p.id
                LEFT JOIN ventas_detalle vd ON vd.producto_id = p.id
                LEFT JOIN ventas v ON v.id = vd.venta_id AND v.estado = 'completada'
                WHERE p.deleted_at IS NULL AND p.estado = 1
                GROUP BY p.id
                HAVING (ultima_venta IS NULL OR ultima_venta < DATE_SUB(NOW(), INTERVAL ? DAY))
                ORDER BY capital_inmovilizado DESC";

        $sinMovimiento = $this->db->fetchAll($sql, [$diasSinVenta]);

        // Top productos ABC por volumen de facturación
        $sqlABC = "SELECT p.id, p.sku, p.nombre,
                          COALESCE(SUM(vd.subtotal), 0) AS total_ventas,
                          COALESCE(SUM(vd.cantidad), 0) AS total_unidades
                   FROM productos p
                   INNER JOIN ventas_detalle vd ON vd.producto_id = p.id
                   INNER JOIN ventas v ON v.id = vd.venta_id AND v.estado = 'completada'
                   WHERE p.deleted_at IS NULL
                   GROUP BY p.id
                   ORDER BY total_ventas DESC";
        $todosVendidos = $this->db->fetchAll($sqlABC);
        $totalGeneralVentas = array_sum(array_column($todosVendidos, 'total_ventas'));

        $acumulado = 0;
        foreach ($todosVendidos as &$prod) {
            $monto = (float)$prod['total_ventas'];
            $acumulado += $monto;
            $porcAcum = $totalGeneralVentas > 0 ? ($acumulado / $totalGeneralVentas) * 100 : 100;
            if ($porcAcum <= 80) {
                $prod['clase_abc'] = 'A';
            } elseif ($porcAcum <= 95) {
                $prod['clase_abc'] = 'B';
            } else {
                $prod['clase_abc'] = 'C';
            }
        }
        unset($prod);

        $pageTitle = 'Rotación de Inventario y Análisis ABC';
        $view      = 'reportes/rotacion.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    /**
     * Reporte de Compras por Proveedor y Período.
     */
    public function compras(): void {
        $fechaDesde  = $_GET['fecha_desde']  ?? date('Y-m-01');
        $fechaHasta  = $_GET['fecha_hasta']  ?? date('Y-m-d');
        $proveedorId = (int)($_GET['proveedor_id'] ?? 0);

        $sql = "SELECT oc.id, oc.numero, oc.created_at AS fecha, oc.estado,
                       pr.nombre AS proveedor_nombre, pr.rif_nit AS proveedor_documento,
                       oc.subtotal, oc.impuesto, oc.total,
                       (SELECT COUNT(*) FROM ordenes_compra_detalle ocd WHERE ocd.orden_id = oc.id) AS total_items
                FROM ordenes_compra oc
                INNER JOIN proveedores pr ON pr.id = oc.proveedor_id
                WHERE oc.estado IN ('recibida', 'recibida_parcial')
                  AND DATE(oc.created_at) >= ? AND DATE(oc.created_at) <= ?";
        $params = [$fechaDesde, $fechaHasta];

        if ($proveedorId > 0) {
            $sql .= " AND oc.proveedor_id = ?";
            $params[] = $proveedorId;
        }

        $sql .= " ORDER BY oc.id DESC";
        $compras = $this->db->fetchAll($sql, $params);

        $proveedores = $this->db->fetchAll("SELECT id, nombre FROM proveedores WHERE deleted_at IS NULL ORDER BY nombre ASC");

        $totales = [
            'compras' => array_sum(array_column($compras, 'total')),
            'items'   => array_sum(array_column($compras, 'total_items')),
        ];

        $pageTitle = 'Reporte de Compras';
        $view      = 'reportes/compras.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    /**
     * Asigna a cada línea su parte proporcional de ventas.total (que es la
     * fuente autoritativa de ingresos), restando devoluciones y calculando la
     * utilidad con el costo histórico del Kardex.
     */
    private function procesarLineasVentas(array $items): array {
        foreach ($items as &$it) {
            $netoLinea    = (float)$it['linea_subtotal'] - (float)$it['descuento_linea'];
            $netoTotal    = (float)$it['venta_neto_total'];
            $asignado     = $netoTotal != 0.0
                ? (float)$it['venta_total'] * ($netoLinea / $netoTotal)
                : $netoLinea;

            $subtotal = round($asignado - (float)$it['dev_subtotal'], 2);
            $tasaImp  = $netoLinea != 0.0 ? (float)$it['impuesto'] / $netoLinea : 0.0;
            $impNeto  = round(max(0, $subtotal) * $tasaImp, 2);

            $it['cantidad']       = (float)$it['cantidad'] - (float)$it['dev_cantidad'];
            $it['subtotal']       = $subtotal;
            $it['utilidad_bruta'] = round($subtotal - $impNeto - (float)$it['costo_total'], 2);
        }
        unset($it);

        return $items;
    }
}

