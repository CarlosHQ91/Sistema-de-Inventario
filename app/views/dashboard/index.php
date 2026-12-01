<?php
// Dashboard/index.php — Fase 6: datos reales con gráficas
// Variables: $stats, $ventasChart, $topProductos, $ultimasVentas, $listaStockBajo
?>

<!-- ═══ KPIs ═══════════════════════════════════════════════════════════════ -->
<div class="row g-3 mb-4">

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 p-3 bg-success bg-opacity-10 text-success">
                    <i class="fas fa-cash-register fa-2x"></i>
                </div>
                <div>
                    <div class="text-muted small">Ventas hoy</div>
                    <div class="fs-4 fw-bold"><?= Helper::formatMoney($stats['ventas_hoy']) ?></div>
                    <div class="text-muted" style="font-size:.75rem;"><?= (int)$stats['ventas_hoy_cnt'] ?> transacciones</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 p-3 bg-primary bg-opacity-10 text-primary">
                    <i class="fas fa-chart-line fa-2x"></i>
                </div>
                <div>
                    <div class="text-muted small">Ventas del mes</div>
                    <div class="fs-4 fw-bold"><?= Helper::formatMoney($stats['ventas_mes']) ?></div>
                    <div class="text-muted" style="font-size:.75rem;"><?= (int)$stats['ventas_mes_cnt'] ?> pedidos</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 p-3 bg-warning bg-opacity-10 text-warning">
                    <i class="fas fa-exclamation-triangle fa-2x"></i>
                </div>
                <div>
                    <div class="text-muted small">Stock bajo</div>
                    <div class="fs-4 fw-bold"><?= (int)$stats['productos_bajo'] ?></div>
                    <div class="text-muted" style="font-size:.75rem;">productos críticos</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 p-3 bg-info bg-opacity-10 text-info">
                    <i class="fas fa-warehouse fa-2x"></i>
                </div>
                <div>
                    <div class="text-muted small">Valor inventario</div>
                    <div class="fs-4 fw-bold"><?= Helper::formatMoney($stats['valor_inventario']) ?></div>
                    <div class="text-muted" style="font-size:.75rem;">al costo</div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ═══ Gráfica + Top productos ═══════════════════════════════════════════ -->
<div class="row g-3 mb-4">

    <!-- Ventas últimos 7 días -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                <strong><i class="fas fa-chart-bar me-2 text-primary"></i>Ventas — últimos 7 días</strong>
                <a href="<?= APP_URL ?>/reportes/ventas" class="btn btn-outline-primary btn-sm">Ver reporte</a>
            </div>
            <div class="card-body">
                <canvas id="graficaVentas" height="90"></canvas>
            </div>
        </div>
    </div>

    <!-- Top productos -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom">
                <strong><i class="fas fa-trophy me-2 text-warning"></i>Top 5 productos (mes)</strong>
            </div>
            <div class="card-body p-0">
                <?php if (empty($topProductos)): ?>
                <p class="text-muted text-center py-4">Sin ventas registradas este mes.</p>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($topProductos as $i => $tp): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <span class="badge bg-secondary me-2"><?= $i + 1 ?></span>
                            <span class="text-truncate" style="max-width:150px;" title="<?= htmlspecialchars($tp['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($tp['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold"><?= Helper::formatMoney($tp['total_ingresos']) ?></div>
                            <small class="text-muted"><?= Helper::formatNumber($tp['total_vendido']) ?> uds.</small>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<!-- ═══ Últimas ventas + Stock bajo ═══════════════════════════════════════ -->
<div class="row g-3 mb-4">

    <!-- Últimas ventas -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                <strong><i class="fas fa-receipt me-2 text-success"></i>Últimas ventas</strong>
                <a href="<?= APP_URL ?>/ventas" class="btn btn-outline-secondary btn-sm">Ver todas</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr><th>Número</th><th>Cliente</th><th class="text-end">Total</th><th class="text-center">Estado</th><th>Hora</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ultimasVentas)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Sin ventas registradas.</td></tr>
                            <?php else: ?>
                            <?php foreach ($ultimasVentas as $v): ?>
                            <tr>
                                <td><a href="<?= APP_URL ?>/ventas/ver?id=<?= (int)$v['id'] ?>"><?= htmlspecialchars($v['numero'], ENT_QUOTES, 'UTF-8') ?></a></td>
                                <td><?= htmlspecialchars($v['cliente_nombre'] . ' ' . ($v['cliente_apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end fw-semibold"><?= Helper::formatMoney($v['total']) ?></td>
                                <td class="text-center">
                                    <?php if ($v['estado'] === 'completada'): ?>
                                        <span class="badge bg-success">OK</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Anulada</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small"><?= date('H:i', strtotime($v['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Stock bajo -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                <strong><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Alertas de stock</strong>
                <a href="<?= APP_URL ?>/reportes/stock-bajo" class="btn btn-outline-warning btn-sm">Ver reporte</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($listaStockBajo)): ?>
                <p class="text-success text-center py-4"><i class="fas fa-check-circle me-1"></i> Stock OK en todos los productos.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr><th>Producto</th><th class="text-end">Stock</th><th class="text-end">Mínimo</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($listaStockBajo as $p): ?>
                            <tr class="<?= (float)$p['stock_actual'] <= 0 ? 'table-danger' : 'table-warning' ?>">
                                <td>
                                    <div class="fw-semibold text-truncate" style="max-width:150px;" title="<?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <small class="text-muted"><?= htmlspecialchars($p['categoria'], ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                                <td class="text-end fw-bold <?= (float)$p['stock_actual'] <= 0 ? 'text-danger' : 'text-warning' ?>">
                                    <?= Helper::formatNumber($p['stock_actual']) ?>
                                </td>
                                <td class="text-end text-muted"><?= Helper::formatNumber($p['stock_minimo']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<!-- ═══ Lotes próximos a vencer ═════════════════════════════════════════════ -->
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                <strong>
                    <i class="fas fa-calendar-times me-2 text-danger"></i>Lotes próximos a vencer
                    <span class="badge bg-danger ms-1"><?= (int)$stats['lotes_por_vencer'] ?></span>
                </strong>
                <a href="<?= APP_URL ?>/reportes/vencimientos" class="btn btn-outline-danger btn-sm">Ver reporte</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($lotesPorVencer)): ?>
                <p class="text-success text-center py-4 mb-0"><i class="fas fa-check-circle me-1"></i> No hay lotes vencidos ni próximos a vencer en 30 días.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Producto</th>
                                <th>Lote</th>
                                <th>Vencimiento</th>
                                <th>Estado</th>
                                <th>Almacén</th>
                                <th class="text-end">Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lotesPorVencer as $lote): ?>
                            <?php
                                $diasRestantes = (int)$lote['dias_restantes'];
                                $vencido       = $diasRestantes < 0;
                                $critico       = !$vencido && $diasRestantes <= 7;

                                if ($vencido) {
                                    $textoEstado = 'Vencido hace ' . abs($diasRestantes) . ' día(s)';
                                    $badge       = 'bg-danger';
                                } elseif ($diasRestantes === 0) {
                                    $textoEstado = 'Vence hoy';
                                    $badge       = 'bg-danger';
                                } elseif ($critico) {
                                    $textoEstado = 'En ' . $diasRestantes . ' día(s)';
                                    $badge       = 'bg-warning text-dark';
                                } else {
                                    $textoEstado = 'En ' . $diasRestantes . ' día(s)';
                                    $badge       = 'bg-info text-dark';
                                }
                            ?>
                            <tr class="<?= $vencido ? 'table-danger' : ($critico ? 'table-warning' : '') ?>">
                                <td>
                                    <div class="fw-semibold text-truncate" style="max-width:260px;" title="<?= htmlspecialchars($lote['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($lote['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <small class="text-muted"><?= htmlspecialchars($lote['sku'], ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                                <td><span class="font-monospace"><?= htmlspecialchars($lote['numero_lote'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><?= Helper::formatDate($lote['fecha_vencimiento']) ?></td>
                                <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($textoEstado, ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><?= htmlspecialchars($lote['almacen'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end fw-bold"><?= Helper::formatNumber($lote['stock_lote']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($stats['lotes_por_vencer'] > count($lotesPorVencer)): ?>
                <div class="text-center text-muted small py-2 border-top">
                    Mostrando <?= count($lotesPorVencer) ?> de <?= (int)$stats['lotes_por_vencer'] ?> lotes. <a href="<?= APP_URL ?>/reportes/vencimientos">Ver todos</a>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ═══ Accesos rápidos ════════════════════════════════════════════════════ -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom">
        <strong><i class="fas fa-bolt me-2 text-warning"></i> Accesos rápidos</strong>
    </div>
    <div class="card-body d-flex flex-wrap gap-2">
        <?php if (Auth::hasPermission('ventas', 'crear')): ?>
        <a href="<?= APP_URL ?>/pos" class="btn btn-success"><i class="fas fa-cash-register me-1"></i> Nueva venta (POS)</a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('compras', 'crear')): ?>
        <a href="<?= APP_URL ?>/ordenes-compra/crear" class="btn btn-primary"><i class="fas fa-shopping-cart me-1"></i> Nueva compra</a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('productos', 'crear')): ?>
        <a href="<?= APP_URL ?>/productos/crear" class="btn btn-outline-secondary"><i class="fas fa-plus me-1"></i> Nuevo producto</a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('inventario', 'ver')): ?>
        <a href="<?= APP_URL ?>/existencias" class="btn btn-outline-info"><i class="fas fa-warehouse me-1"></i> Existencias</a>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/reportes" class="btn btn-outline-dark"><i class="fas fa-chart-bar me-1"></i> Reportes</a>
    </div>
</div>

<script>
// Gráfica de ventas últimos 7 días
(function() {
    const datos = <?= json_encode($ventasChart) ?>;
    const ctx   = document.getElementById('graficaVentas').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels:   datos.map(d => d.fecha),
            datasets: [{
                label: 'Ventas (Q)',
                data:  datos.map(d => d.total),
                backgroundColor: 'rgba(13, 110, 253, 0.6)',
                borderColor:     'rgba(13, 110, 253, 1)',
                borderWidth: 1,
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => '$ ' + parseFloat(ctx.raw).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',')
                    }
                }
            },
            scales: {
                y: { beginAtZero: true, ticks: { callback: v => '$ ' + v } }
            }
        }
    });
})();
</script>
