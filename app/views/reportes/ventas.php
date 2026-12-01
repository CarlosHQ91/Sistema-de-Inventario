<?php
// Vista: reportes/ventas.php
$fechaDesde  = $_GET['fecha_desde']  ?? date('Y-m-01');
$fechaHasta  = $_GET['fecha_hasta']  ?? date('Y-m-d');
$categoriaId = (int)($_GET['categoria_id'] ?? 0);
$vendedorId  = (int)($_GET['vendedor_id'] ?? 0);
?>
<div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
    <div>
        <a href="<?= APP_URL ?>/reportes" class="btn btn-outline-secondary btn-sm me-2">
            <i class="fas fa-arrow-left me-1"></i> Reportes
        </a>
        <h1 class="h3 d-inline-block mb-0"><i class="fas fa-chart-line me-2 text-primary"></i>Ventas y Rentabilidad</h1>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-print me-1"></i> Imprimir / PDF
        </button>
        <a href="<?= APP_URL ?>/reportes/exportar-ventas?<?= http_build_query($_GET) ?>" class="btn btn-outline-success btn-sm">
            <i class="fas fa-file-csv me-1"></i> Exportar CSV
        </a>
    </div>
</div>

<!-- Filtros -->
<div class="card shadow-sm mb-4 d-print-none">
    <div class="card-body py-2">
        <form method="GET" action="<?= APP_URL ?>/reportes/ventas" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Fecha Desde</label>
                <input type="date" class="form-control form-control-sm" name="fecha_desde" value="<?= htmlspecialchars($fechaDesde, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Fecha Hasta</label>
                <input type="date" class="form-control form-control-sm" name="fecha_hasta" value="<?= htmlspecialchars($fechaHasta, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Categoría</label>
                <select class="form-select form-select-sm" name="categoria_id">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= $categoriaId === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Vendedor</label>
                <select class="form-select form-select-sm" name="vendedor_id">
                    <option value="">Todos</option>
                    <?php foreach ($vendedores as $vend): ?>
                    <option value="<?= (int)$vend['id'] ?>" <?= $vendedorId === (int)$vend['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($vend['usuario'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-filter me-1"></i>Filtrar</button>
                <a href="<?= APP_URL ?>/reportes/ventas" class="btn btn-outline-secondary btn-sm"><i class="fas fa-undo"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Resumen Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body py-2">
                <small class="text-muted d-block">Unidades Vendidas</small>
                <span class="fs-4 fw-bold text-dark"><?= Helper::formatNumber($totales['unidades']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body py-2">
                <small class="text-muted d-block">Total Facturación (Ingresos)</small>
                <span class="fs-4 fw-bold text-primary"><?= Helper::formatMoney($totales['ventas']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body py-2">
                <small class="text-muted d-block">Costo Mercadería Vendida (COGS)</small>
                <span class="fs-4 fw-bold text-secondary"><?= Helper::formatMoney($totales['costo']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body py-2">
                <small class="text-muted d-block">Utilidad Bruta (Ganancia)</small>
                <span class="fs-4 fw-bold text-success"><?= Helper::formatMoney($totales['utilidad']) ?></span>
                <?php if ($totales['ventas'] > 0): ?>
                    <small class="badge bg-success ms-1"><?= number_format(($totales['utilidad'] / $totales['ventas']) * 100, 1) ?>% margen</small>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tabla Detallada -->
<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaReporteVentas" class="table table-hover table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Venta #</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Producto / SKU</th>
                        <th>Categoría</th>
                        <th class="text-end">Cant.</th>
                        <th class="text-end">Precio U.</th>
                        <th class="text-end">Total Venta</th>
                        <th class="text-end">Costo Total</th>
                        <th class="text-end">Utilidad</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($item['numero'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($item['fecha'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($item['cliente_nombre'] . ' ' . ($item['cliente_apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?= htmlspecialchars($item['producto_nombre'], ENT_QUOTES, 'UTF-8') ?>
                            <br><small class="text-muted"><?= htmlspecialchars($item['producto_sku'], ENT_QUOTES, 'UTF-8') ?></small>
                        </td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($item['categoria_nombre'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td class="text-end"><?= Helper::formatNumber($item['cantidad']) ?></td>
                        <td class="text-end"><?= Helper::formatMoney($item['precio_unitario']) ?></td>
                        <td class="text-end fw-semibold"><?= Helper::formatMoney($item['subtotal']) ?></td>
                        <td class="text-end text-muted"><?= Helper::formatMoney($item['costo_total']) ?></td>
                        <td class="text-end fw-bold <?= (float)$item['utilidad_bruta'] >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= Helper::formatMoney($item['utilidad_bruta']) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(function() {
    $('#tablaReporteVentas').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        pageLength: 25,
        order: [[1, 'desc']]
    });
});
</script>

