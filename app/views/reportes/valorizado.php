<?php
// Vista: reportes/valorizado.php
$almacenId   = (int)($_GET['almacen_id'] ?? 0);
$categoriaId = (int)($_GET['categoria_id'] ?? 0);
?>
<div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
    <div>
        <a href="<?= APP_URL ?>/reportes" class="btn btn-outline-secondary btn-sm me-2">
            <i class="fas fa-arrow-left me-1"></i> Reportes
        </a>
        <h1 class="h3 d-inline-block mb-0"><i class="fas fa-warehouse me-2 text-success"></i>Inventario Valorizado</h1>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-print me-1"></i> Imprimir / PDF
        </button>
        <a href="<?= APP_URL ?>/reportes/exportar-valorizado?<?= http_build_query($_GET) ?>" class="btn btn-outline-success btn-sm">
            <i class="fas fa-file-csv me-1"></i> Exportar CSV
        </a>
    </div>
</div>

<!-- Filtros -->
<div class="card shadow-sm mb-4 d-print-none">
    <div class="card-body py-2">
        <form method="GET" action="<?= APP_URL ?>/reportes/valorizado" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small mb-1">Almacén / Bodega</label>
                <select class="form-select form-select-sm" name="almacen_id">
                    <option value="">Todos los Almacenes</option>
                    <?php foreach ($almacenes as $alm): ?>
                    <option value="<?= (int)$alm['id'] ?>" <?= $almacenId === (int)$alm['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($alm['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label small mb-1">Categoría</label>
                <select class="form-select form-select-sm" name="categoria_id">
                    <option value="">Todas las Categorías</option>
                    <?php foreach ($categorias as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= $categoriaId === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-filter me-1"></i>Filtrar</button>
                <a href="<?= APP_URL ?>/reportes/valorizado" class="btn btn-outline-secondary btn-sm"><i class="fas fa-undo"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Resumen Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body py-2">
                <small class="text-muted d-block">Unidades en Existencia</small>
                <span class="fs-4 fw-bold text-dark"><?= Helper::formatNumber($totales['unidades']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body py-2">
                <small class="text-muted d-block">Valor Total al Costo</small>
                <span class="fs-4 fw-bold text-info"><?= Helper::formatMoney($totales['valor_costo']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body py-2">
                <small class="text-muted d-block">Valor Total a Precio Venta</small>
                <span class="fs-4 fw-bold text-primary"><?= Helper::formatMoney($totales['valor_venta']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body py-2">
                <small class="text-muted d-block">Margen Estimado Potencial</small>
                <span class="fs-4 fw-bold text-success"><?= Helper::formatMoney($totales['ganancia_potencial']) ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Tabla Detallada -->
<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaReporteValorizado" class="table table-hover table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Almacén</th>
                        <th class="text-end">Existencia</th>
                        <th class="text-end">Costo Unit.</th>
                        <th class="text-end">Precio Venta</th>
                        <th class="text-end">Valor al Costo</th>
                        <th class="text-end">Valor Venta</th>
                        <th class="text-end">Margen Potencial</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($item['sku'], ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td><strong><?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($item['categoria'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= htmlspecialchars($item['almacen'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-end fw-semibold"><?= Helper::formatNumber($item['cantidad']) ?></td>
                        <td class="text-end"><?= Helper::formatMoney($item['costo']) ?></td>
                        <td class="text-end"><?= Helper::formatMoney($item['precio_venta']) ?></td>
                        <td class="text-end fw-bold text-info"><?= Helper::formatMoney($item['valor_costo']) ?></td>
                        <td class="text-end fw-bold text-primary"><?= Helper::formatMoney($item['valor_venta']) ?></td>
                        <td class="text-end fw-bold text-success"><?= Helper::formatMoney($item['ganancia_potencial']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(function() {
    $('#tablaReporteValorizado').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        pageLength: 25,
        order: [[2, 'asc'], [1, 'asc']]
    });
});
</script>

