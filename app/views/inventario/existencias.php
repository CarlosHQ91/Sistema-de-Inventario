<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-warehouse me-2 text-primary"></i>Existencias Valorizadas</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item active">Existencias</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <?php if (Auth::hasPermission('inventario', 'exportar')): ?>
        <a href="<?= APP_URL ?>/existencias/exportar" class="btn btn-outline-secondary">
            <i class="fas fa-file-csv me-1"></i> Exportar CSV
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Resumen KPI Valorizado -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Productos en Inventario</div>
                <div class="fs-4 fw-bold text-dark"><?= number_format((int)$totales['total_productos']) ?></div>
                <div class="small text-muted"><?= number_format((float)$totales['total_unidades'], 2) ?> unidades físicas</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Valorización al Costo</div>
                <div class="fs-4 fw-bold text-primary"><?= Helper::formatMoney((float)$totales['total_costo_valorizado']) ?></div>
                <div class="small text-muted">Capital invertido en almacén</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Valorización a PVP</div>
                <div class="fs-4 fw-bold text-success"><?= Helper::formatMoney((float)$totales['total_precio_valorizado']) ?></div>
                <div class="small text-muted">Venta estimada de existencias</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Ganancia Proyectada</div>
                <?php $ganancia = (float)$totales['total_precio_valorizado'] - (float)$totales['total_costo_valorizado']; ?>
                <div class="fs-4 fw-bold text-info"><?= Helper::formatMoney($ganancia) ?></div>
                <div class="small text-muted">Margen potencial total</div>
            </div>
        </div>
    </div>
</div>

<!-- Filtros -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= APP_URL ?>/existencias" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-semibold text-muted mb-1">Buscar Producto</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Nombre, SKU o Código..."
                           value="<?= Helper::e($filters['search'] ?? '') ?>">
                </div>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Filtrar por Almacén</label>
                <select name="almacen_id" class="form-select form-select-sm">
                    <option value="">Todos los almacenes</option>
                    <?php foreach ($almacenes as $a): ?>
                    <option value="<?= (int)$a['id'] ?>" <?= ((string)($filters['almacen_id'] ?? '') === (string)$a['id']) ? 'selected' : '' ?>>
                        <?= Helper::e($a['sucursal_nombre']) ?> — <?= Helper::e($a['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100">
                    <i class="fas fa-filter me-1"></i> Filtrar
                </button>
                <a href="<?= APP_URL ?>/existencias" class="btn btn-sm btn-outline-secondary" title="Limpiar">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de Existencias -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable" id="tablaExistencias">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th>Almacén</th>
                        <th class="text-center">Existencia</th>
                        <th class="text-end">Costo Prom.</th>
                        <th class="text-end">Valor Total</th>
                        <th class="text-end">PVP Unit.</th>
                        <th class="text-end">Ganancia Est.</th>
                        <th class="text-center">Alerta</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($existencias as $e): ?>
                    <?php
                    $cant = (float)$e['cantidad'];
                    $min  = (float)$e['stock_minimo'];
                    $reord= (float)$e['punto_reorden'];
                    if ($cant <= 0) {
                        $badge = 'bg-danger';
                        $lbl   = 'Sin stock';
                    } elseif ($cant <= $min) {
                        $badge = 'bg-warning text-dark';
                        $lbl   = 'Stock bajo';
                    } elseif ($reord > 0 && $cant <= $reord) {
                        $badge = 'bg-info text-dark';
                        $lbl   = 'Pto. Reorden';
                    } else {
                        $badge = 'bg-success';
                        $lbl   = 'Normal';
                    }
                    ?>
                    <tr>
                        <td class="font-monospace small fw-bold text-dark"><?= Helper::e($e['sku']) ?></td>
                        <td>
                            <div class="fw-semibold text-dark"><?= Helper::e($e['nombre']) ?></div>
                            <small class="text-muted"><?= Helper::e($e['categoria'] ?? 'Sin categoría') ?></small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border"><?= Helper::e($e['almacen']) ?></span>
                        </td>
                        <td class="text-center font-monospace fw-bold">
                            <?= number_format($cant, 3) ?>
                        </td>
                        <td class="text-end font-monospace text-muted"><?= Helper::formatMoney((float)$e['costo_promedio']) ?></td>
                        <td class="text-end font-monospace fw-bold text-primary"><?= Helper::formatMoney((float)$e['valor_total']) ?></td>
                        <td class="text-end font-monospace text-success"><?= Helper::formatMoney((float)$e['precio_venta']) ?></td>
                        <td class="text-end font-monospace fw-bold text-info"><?= Helper::formatMoney((float)$e['ganancia_potencial']) ?></td>
                        <td class="text-center">
                            <span class="badge <?= $badge ?> px-2 py-1"><?= $lbl ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

