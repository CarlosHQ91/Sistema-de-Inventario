<?php
// Vista: reportes/rotacion.php
$diasSinVenta = (int)($_GET['dias'] ?? 30);
?>
<div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
    <div>
        <a href="<?= APP_URL ?>/reportes" class="btn btn-outline-secondary btn-sm me-2">
            <i class="fas fa-arrow-left me-1"></i> Reportes
        </a>
        <h1 class="h3 d-inline-block mb-0"><i class="fas fa-hourglass-end me-2 text-danger"></i>Rotación de Inventario y Análisis ABC</h1>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-print me-1"></i> Imprimir / PDF
        </button>
    </div>
</div>

<ul class="nav nav-pills mb-4 d-print-none" id="pills-tab" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="pills-muerto-tab" data-bs-toggle="pill" data-bs-target="#pills-muerto" type="button" role="tab">
            <i class="fas fa-ban me-1 text-danger"></i> Inventario Inactivo (Muerto)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="pills-abc-tab" data-bs-toggle="pill" data-bs-target="#pills-abc" type="button" role="tab">
            <i class="fas fa-layer-group me-1 text-primary"></i> Clasificación ABC (Pareto)
        </button>
    </li>
</ul>

<div class="tab-content" id="pills-tabContent">
    <!-- Tab 1: Inventario Muerto -->
    <div class="tab-pane fade show active" id="pills-muerto" role="tabpanel">
        <div class="card shadow-sm mb-4 d-print-none">
            <div class="card-body py-2">
                <form method="GET" action="<?= APP_URL ?>/reportes/rotacion" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Período de inactividad</label>
                        <select class="form-select form-select-sm" name="dias">
                            <option value="15" <?= $diasSinVenta === 15 ? 'selected' : '' ?>>Sin ventas en los últimos 15 días</option>
                            <option value="30" <?= $diasSinVenta === 30 ? 'selected' : '' ?>>Sin ventas en los últimos 30 días</option>
                            <option value="60" <?= $diasSinVenta === 60 ? 'selected' : '' ?>>Sin ventas en los últimos 60 días</option>
                            <option value="90" <?= $diasSinVenta === 90 ? 'selected' : '' ?>>Sin ventas en los últimos 90 días</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-filter me-1"></i>Consultar</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0 text-danger"><i class="fas fa-exclamation-circle me-1"></i> Capital Inmovilizado</h5>
                <small class="text-muted">Productos con stock físico disponible que no registran ventas en el período seleccionado.</small>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tablaReporteInactivo" class="table table-hover table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>SKU</th>
                                <th>Producto</th>
                                <th>Categoría</th>
                                <th class="text-end">Stock Inmovilizado</th>
                                <th class="text-end">Costo Unit.</th>
                                <th class="text-end">Capital Detenido</th>
                                <th>Última Venta</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sinMovimiento as $sm): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($sm['sku'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                <td><strong><?= htmlspecialchars($sm['nombre'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($sm['categoria'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="text-end fw-semibold"><?= Helper::formatNumber($sm['stock_actual']) ?></td>
                                <td class="text-end"><?= Helper::formatMoney($sm['costo']) ?></td>
                                <td class="text-end fw-bold text-danger"><?= Helper::formatMoney($sm['capital_inmovilizado']) ?></td>
                                <td><?= $sm['ultima_venta'] ? htmlspecialchars(date('d/m/Y', strtotime($sm['ultima_venta'])), ENT_QUOTES, 'UTF-8') : '<span class="badge bg-secondary">Nunca vendido</span>' ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab 2: Clasificación ABC -->
    <div class="tab-pane fade" id="pills-abc" role="tabpanel">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 text-primary"><i class="fas fa-layer-group me-1"></i> Principio de Pareto (80/20)</h5>
                <small class="text-muted">Clase A: 80% de ingresos (artículos clave) | Clase B: 15% siguiente | Clase C: 5% restante.</small>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tablaReporteABC" class="table table-hover table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center">Clasificación</th>
                                <th>SKU</th>
                                <th>Producto</th>
                                <th class="text-end">Unidades Vendidas</th>
                                <th class="text-end">Total Facturado</th>
                                <th class="text-end">% s/ Total Facturación</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($todosVendidos as $abc): ?>
                            <?php 
                                $porc = $totalGeneralVentas > 0 ? ((float)$abc['total_ventas'] / $totalGeneralVentas) * 100 : 0;
                                $badgeColor = $abc['clase_abc'] === 'A' ? 'bg-success' : ($abc['clase_abc'] === 'B' ? 'bg-primary' : 'bg-secondary');
                            ?>
                            <tr>
                                <td class="text-center">
                                    <span class="badge <?= $badgeColor ?> fs-6 px-3">Clase <?= $abc['clase_abc'] ?></span>
                                </td>
                                <td><code><?= htmlspecialchars($abc['sku'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                <td><strong><?= htmlspecialchars($abc['nombre'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td class="text-end"><?= Helper::formatNumber($abc['total_unidades']) ?></td>
                                <td class="text-end fw-bold text-dark"><?= Helper::formatMoney($abc['total_ventas']) ?></td>
                                <td class="text-end fw-semibold"><?= number_format($porc, 2) ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(function() {
    $('#tablaReporteInactivo').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        pageLength: 25,
        order: [[5, 'desc']]
    });
    $('#tablaReporteABC').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        pageLength: 25,
        order: [[4, 'desc']]
    });
});
</script>

