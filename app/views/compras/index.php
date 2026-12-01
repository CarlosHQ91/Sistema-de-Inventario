<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-shopping-cart me-2 text-primary"></i>Órdenes de Compra</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item active">Órdenes de Compra</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <?php if (Auth::hasPermission('compras', 'exportar')): ?>
        <a href="<?= APP_URL ?>/ordenes-compra/exportar?<?= http_build_query($_GET) ?>" class="btn btn-outline-secondary">
            <i class="fas fa-file-csv me-1"></i> Exportar CSV
        </a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('compras', 'crear')): ?>
        <a href="<?= APP_URL ?>/ordenes-compra/crear" class="btn btn-primary fw-semibold">
            <i class="fas fa-plus me-1"></i> Nueva Orden de Compra
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Filtros de búsqueda -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= APP_URL ?>/ordenes-compra" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Proveedor</label>
                <select name="proveedor_id" class="form-select form-select-sm">
                    <option value="">-- Todos los proveedores --</option>
                    <?php foreach ($proveedores as $pv): ?>
                    <option value="<?= (int)$pv['id'] ?>" <?= ((string)($filters['proveedor_id'] ?? '') === (string)$pv['id']) ? 'selected' : '' ?>>
                        <?= Helper::e($pv['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Estado</label>
                <select name="estado" class="form-select form-select-sm">
                    <option value="">-- Todos --</option>
                    <option value="borrador" <?= (($filters['estado'] ?? '') === 'borrador') ? 'selected' : '' ?>>Borrador</option>
                    <option value="enviada" <?= (($filters['estado'] ?? '') === 'enviada') ? 'selected' : '' ?>>Enviada</option>
                    <option value="recibida_parcial" <?= (($filters['estado'] ?? '') === 'recibida_parcial') ? 'selected' : '' ?>>Recibida Parcial</option>
                    <option value="recibida" <?= (($filters['estado'] ?? '') === 'recibida') ? 'selected' : '' ?>>Recibida Completa</option>
                    <option value="cancelada" <?= (($filters['estado'] ?? '') === 'cancelada') ? 'selected' : '' ?>>Cancelada</option>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Fecha Desde</label>
                <input type="date" name="fecha_desde" class="form-control form-control-sm" value="<?= Helper::e($filters['fecha_desde'] ?? '') ?>">
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Fecha Hasta</label>
                <input type="date" name="fecha_hasta" class="form-control form-control-sm" value="<?= Helper::e($filters['fecha_hasta'] ?? '') ?>">
            </div>

            <div class="col-6 col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100">
                    <i class="fas fa-filter me-1"></i> Filtrar
                </button>
                <a href="<?= APP_URL ?>/ordenes-compra" class="btn btn-sm btn-outline-secondary" title="Limpiar">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de Órdenes de Compra -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable" id="tablaOrdenesCompra">
                <thead class="table-light">
                    <tr>
                        <th>Número</th>
                        <th>Fecha</th>
                        <th>Proveedor</th>
                        <th class="text-center">Progreso Recepción</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">Total</th>
                        <th>Fecha Esperada</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end" style="width: 120px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ordenes as $oc): ?>
                    <?php
                    $badgeEstado = [
                        'borrador'         => 'bg-secondary',
                        'enviada'          => 'bg-warning text-dark',
                        'recibida_parcial' => 'bg-info text-dark',
                        'recibida'         => 'bg-success',
                        'cancelada'        => 'bg-danger',
                    ][$oc['estado']] ?? 'bg-secondary';

                    $ped = (float)$oc['total_unidades'];
                    $rec = (float)$oc['total_unidades_recibidas'];
                    $pct = $ped > 0 ? round(($rec / $ped) * 100) : 0;
                    ?>
                    <tr>
                        <td class="font-monospace fw-bold text-dark"><?= Helper::e($oc['numero']) ?></td>
                        <td class="small text-muted"><?= Helper::formatDate($oc['created_at']) ?></td>
                        <td>
                            <div class="fw-semibold text-dark"><?= Helper::e($oc['proveedor_nombre']) ?></div>
                            <small class="text-muted font-monospace"><?= Helper::e($oc['proveedor_rif'] ?? '') ?></small>
                        </td>
                        <td class="text-center" style="min-width: 130px;">
                            <div class="small fw-semibold mb-1"><?= number_format($rec, 1) ?> / <?= number_format($ped, 1) ?> (<?= $pct ?>%)</div>
                            <div class="progress" style="height: 5px;">
                                <div class="progress-bar <?= $pct >= 100 ? 'bg-success' : 'bg-primary' ?>" role="progressbar" style="width: <?= min(100, $pct) ?>%"></div>
                            </div>
                        </td>
                        <td class="text-end font-monospace text-muted small"><?= Helper::formatMoney((float)$oc['subtotal']) ?></td>
                        <td class="text-end font-monospace fw-bold text-dark"><?= Helper::formatMoney((float)$oc['total']) ?></td>
                        <td class="small text-muted"><?= !empty($oc['fecha_esperada']) ? Helper::formatDate($oc['fecha_esperada']) : '—' ?></td>
                        <td class="text-center">
                            <span class="badge <?= $badgeEstado ?>"><?= str_replace('_', ' ', ucfirst(Helper::e($oc['estado']))) ?></span>
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= APP_URL ?>/ordenes-compra/ver?id=<?= (int)$oc['id'] ?>" class="btn btn-outline-primary" title="Ver detalle">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if (in_array($oc['estado'], ['enviada', 'recibida_parcial'], true) && Auth::hasPermission('compras', 'crear')): ?>
                                <a href="<?= APP_URL ?>/recepciones/crear?orden_id=<?= (int)$oc['id'] ?>" class="btn btn-outline-success" title="Recibir mercadería">
                                    <i class="fas fa-dolly"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

