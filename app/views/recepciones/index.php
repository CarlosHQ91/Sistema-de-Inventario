<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-dolly me-2 text-success"></i>Recepciones de Mercadería</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item active">Recepciones</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <?php if (Auth::hasPermission('compras', 'exportar')): ?>
        <a href="<?= APP_URL ?>/recepciones/exportar?<?= http_build_query($_GET) ?>" class="btn btn-outline-secondary">
            <i class="fas fa-file-csv me-1"></i> Exportar CSV
        </a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('compras', 'crear')): ?>
        <a href="<?= APP_URL ?>/recepciones/crear" class="btn btn-success fw-semibold">
            <i class="fas fa-plus me-1"></i> Registrar Recepción
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= APP_URL ?>/recepciones" class="row g-2 align-items-end">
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

            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Almacén Destino</label>
                <select name="almacen_id" class="form-select form-select-sm">
                    <option value="">-- Todos --</option>
                    <?php foreach ($almacenes as $al): ?>
                    <option value="<?= (int)$al['id'] ?>" <?= ((string)($filters['almacen_id'] ?? '') === (string)$al['id']) ? 'selected' : '' ?>>
                        <?= Helper::e($al['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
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

            <div class="col-6 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100">
                    <i class="fas fa-filter me-1"></i> Filtrar
                </button>
                <a href="<?= APP_URL ?>/recepciones" class="btn btn-sm btn-outline-secondary" title="Limpiar">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable" id="tablaRecepciones">
                <thead class="table-light">
                    <tr>
                        <th>Número</th>
                        <th>Fecha</th>
                        <th>Orden de Compra</th>
                        <th>Proveedor</th>
                        <th>Almacén Destino</th>
                        <th class="text-center">Items</th>
                        <th class="text-center">Unidades</th>
                        <th class="text-end">Costo Total</th>
                        <th>Usuario</th>
                        <th class="text-end" style="width: 80px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recepciones as $r): ?>
                    <tr>
                        <td class="font-monospace fw-bold text-dark"><?= Helper::e($r['numero']) ?></td>
                        <td class="small text-muted"><?= Helper::formatDate($r['created_at'], 'd/m/Y H:i') ?></td>
                        <td>
                            <?php if (!empty($r['orden_numero'])): ?>
                                <a href="<?= APP_URL ?>/ordenes-compra/ver?id=<?= (int)$r['orden_id'] ?>" class="badge bg-light text-primary border text-decoration-none">
                                    <i class="fas fa-link me-1"></i><?= Helper::e($r['orden_numero']) ?>
                                </a>
                            <?php else: ?>
                                <span class="badge bg-light text-muted border">Directa</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark small"><?= Helper::e($r['proveedor_nombre']) ?></div>
                        </td>
                        <td>
                            <div class="small fw-semibold text-dark"><?= Helper::e($r['almacen_nombre']) ?></div>
                            <small class="text-muted"><?= Helper::e($r['sucursal_nombre']) ?></small>
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark border"><?= (int)$r['total_items'] ?></span></td>
                        <td class="text-center font-monospace fw-bold text-success"><?= number_format((float)$r['total_unidades'], 2) ?></td>
                        <td class="text-end font-monospace fw-bold text-dark"><?= Helper::formatMoney((float)$r['subtotal']) ?></td>
                        <td class="small text-muted"><?= Helper::e($r['creador_nombre'] ?? 'Sistema') ?></td>
                        <td class="text-end">
                            <a href="<?= APP_URL ?>/recepciones/ver?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary" title="Ver Detalle">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

