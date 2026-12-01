<?php
/**
 * DashboardController – Fase 6: datos reales desde la DB.
 */
class DashboardController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index(): void {
        Auth::requireLogin();
        Auth::requirePermission('dashboard', 'ver');

        $conn = $this->db->getConnection();

        // ── Ventas de hoy ────────────────────────────────────────────────────
        $row = $this->db->fetch(
            "SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS cantidad
             FROM ventas WHERE DATE(created_at) = CURDATE() AND estado = 'completada'"
        );
        $ventasHoy      = (float)($row['total']    ?? 0);
        $ventasHoyCnt   = (int)  ($row['cantidad'] ?? 0);

        // ── Ventas del mes ───────────────────────────────────────────────────
        $row = $this->db->fetch(
            "SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS cantidad
             FROM ventas WHERE YEAR(created_at)=YEAR(NOW()) AND MONTH(created_at)=MONTH(NOW()) AND estado='completada'"
        );
        $ventasMes    = (float)($row['total']    ?? 0);
        $ventasMesCnt = (int)  ($row['cantidad'] ?? 0);

        // ── Productos con stock bajo ─────────────────────────────────────────
        $row = $this->db->fetch(
            "SELECT COUNT(*) AS cnt
             FROM productos p
             LEFT JOIN (SELECT producto_id, SUM(cantidad) AS total FROM existencias GROUP BY producto_id) e ON e.producto_id = p.id
             WHERE p.deleted_at IS NULL AND p.estado = 1
               AND (COALESCE(e.total, 0) <= p.stock_minimo OR COALESCE(e.total, 0) <= p.punto_reorden)
               AND (p.stock_minimo > 0 OR p.punto_reorden > 0)"
        );
        $productosStockBajo = (int)($row['cnt'] ?? 0);

        // ── Valor total del inventario (costo × existencia) ──────────────────
        $row = $this->db->fetch(
            "SELECT COALESCE(SUM(e.cantidad * e.costo_promedio), 0) AS valor
             FROM existencias e
             INNER JOIN productos p ON p.id = e.producto_id
             WHERE p.deleted_at IS NULL AND p.estado = 1"
        );
        $valorInventario = (float)($row['valor'] ?? 0);

        // ── Órdenes de compra pendientes ─────────────────────────────────────
        $row = $this->db->fetch(
            "SELECT COUNT(*) AS cnt FROM ordenes_compra WHERE estado IN ('borrador','enviada','recibida_parcial')"
        );
        $comprasPendientes = (int)($row['cnt'] ?? 0);

        // ── Ventas últimos 7 días (para gráfica) ─────────────────────────────
        $ventasUltimos7 = $this->db->fetchAll(
            "SELECT DATE(created_at) AS fecha, COALESCE(SUM(total),0) AS total, COUNT(*) AS cantidad
             FROM ventas
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND estado = 'completada'
             GROUP BY DATE(created_at)
             ORDER BY fecha ASC"
        );

        // Rellenar días sin ventas
        $ventasChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $fecha = date('Y-m-d', strtotime("-{$i} days"));
            $found = array_filter($ventasUltimos7, fn($r) => $r['fecha'] === $fecha);
            $found = reset($found);
            $ventasChart[] = [
                'fecha'    => date('d/m', strtotime($fecha)),
                'total'    => $found ? (float)$found['total']    : 0,
                'cantidad' => $found ? (int)  $found['cantidad'] : 0,
            ];
        }

        // ── Top 5 productos más vendidos (mes actual) ────────────────────────
        $topProductos = $this->db->fetchAll(
            "SELECT l.nombre,
                    SUM(l.cantidad_neta) AS total_vendido,
                    SUM(l.importe_neto) AS total_ingresos
             FROM (
                 SELECT p.id, p.nombre,
                        vd.cantidad - COALESCE(dv.dev_cantidad, 0) AS cantidad_neta,
                        COALESCE(
                            v.total
                            * (vd.subtotal - (v.descuento * vd.subtotal / NULLIF(v.subtotal, 0)))
                            / NULLIF(SUM(vd.subtotal - (v.descuento * vd.subtotal / NULLIF(v.subtotal, 0)))
                                     OVER (PARTITION BY v.id), 0),
                            vd.subtotal - (v.descuento * vd.subtotal / NULLIF(v.subtotal, 0))
                        ) - COALESCE(dv.dev_subtotal, 0) AS importe_neto
                 FROM ventas_detalle vd
                 INNER JOIN ventas v ON v.id = vd.venta_id
                 INNER JOIN productos p ON p.id = vd.producto_id
                 LEFT JOIN (
                     SELECT dd.venta_detalle_id,
                            SUM(dd.cantidad) AS dev_cantidad,
                            SUM(dd.subtotal) AS dev_subtotal
                     FROM devoluciones_detalle dd
                     INNER JOIN devoluciones d ON d.id = dd.devolucion_id
                     WHERE d.estado = 'completada'
                     GROUP BY dd.venta_detalle_id
                 ) dv ON dv.venta_detalle_id = vd.id
                 WHERE YEAR(v.created_at)=YEAR(NOW()) AND MONTH(v.created_at)=MONTH(NOW())
                   AND v.estado='completada'
             ) l
             GROUP BY l.id, l.nombre
             ORDER BY total_vendido DESC
             LIMIT 5"
        );

        // ── Últimas 5 ventas ─────────────────────────────────────────────────
        $ultimasVentas = $this->db->fetchAll(
            "SELECT v.id, v.numero, v.total, v.estado, v.created_at,
                    c.nombre AS cliente_nombre, c.apellido AS cliente_apellido
             FROM ventas v
             INNER JOIN clientes c ON c.id = v.cliente_id
             ORDER BY v.id DESC LIMIT 5"
        );

        // ── Productos con stock bajo (lista) ─────────────────────────────────
        $listaStockBajo = $this->db->fetchAll(
            "SELECT p.nombre, p.sku, p.stock_minimo,
                    COALESCE(e.total,0) AS stock_actual,
                    cat.nombre AS categoria
             FROM productos p
             INNER JOIN categorias cat ON cat.id = p.categoria_id
             LEFT JOIN (SELECT producto_id, SUM(cantidad) AS total FROM existencias GROUP BY producto_id) e ON e.producto_id = p.id
             WHERE p.deleted_at IS NULL AND p.estado = 1
               AND (COALESCE(e.total,0) <= p.stock_minimo OR COALESCE(e.total,0) <= p.punto_reorden)
               AND (p.stock_minimo > 0 OR p.punto_reorden > 0)
             ORDER BY (COALESCE(e.total,0)
                       - GREATEST(p.stock_minimo, p.punto_reorden)) ASC
             LIMIT 10"
        );

        // ── Lotes vencidos o próximos a vencer (30 días) ─────────────────────
        $subStockLotes = "SELECT lote_id, almacen_id,
                                 SUM(CASE WHEN tipo IN ('entrada_compra','ajuste_entrada','transferencia_entrada','devolucion_cliente','apertura')
                                          THEN cantidad ELSE -cantidad END) AS stock
                          FROM movimientos_inventario
                          WHERE lote_id IS NOT NULL
                          GROUP BY lote_id, almacen_id
                          HAVING stock > 0";

        $row = $this->db->fetch(
            "SELECT COUNT(*) AS cnt
             FROM producto_lotes l
             INNER JOIN productos p ON p.id = l.producto_id
                 AND p.deleted_at IS NULL AND p.estado = 1
             INNER JOIN ($subStockLotes) mov ON mov.lote_id = l.id
             INNER JOIN almacenes a ON a.id = mov.almacen_id AND a.estado = 1
             WHERE l.fecha_vencimiento IS NOT NULL
               AND l.fecha_vencimiento <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)"
        );
        $lotesPorVencerCnt = (int)($row['cnt'] ?? 0);

        $lotesPorVencer = $this->db->fetchAll(
            "SELECT l.id AS lote_id, l.numero_lote, l.fecha_vencimiento,
                    p.id AS producto_id, p.nombre, p.sku,
                    a.nombre AS almacen,
                    mov.stock AS stock_lote,
                    DATEDIFF(l.fecha_vencimiento, CURDATE()) AS dias_restantes
             FROM producto_lotes l
             INNER JOIN productos p ON p.id = l.producto_id
                 AND p.deleted_at IS NULL AND p.estado = 1
             INNER JOIN ($subStockLotes) mov ON mov.lote_id = l.id
             INNER JOIN almacenes a ON a.id = mov.almacen_id AND a.estado = 1
             WHERE l.fecha_vencimiento IS NOT NULL
               AND l.fecha_vencimiento <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
             ORDER BY l.fecha_vencimiento ASC, p.nombre ASC
             LIMIT 8"
        );

        $stats = [
            'ventas_hoy'         => $ventasHoy,
            'ventas_hoy_cnt'     => $ventasHoyCnt,
            'ventas_mes'         => $ventasMes,
            'ventas_mes_cnt'     => $ventasMesCnt,
            'productos_bajo'     => $productosStockBajo,
            'lotes_por_vencer'   => $lotesPorVencerCnt,
            'valor_inventario'   => $valorInventario,
            'compras_pendientes' => $comprasPendientes,
        ];

        $pageTitle = 'Dashboard';
        $view      = 'dashboard/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }
}
