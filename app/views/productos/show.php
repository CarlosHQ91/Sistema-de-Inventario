<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-box-open me-2 text-info"></i><?= Helper::e($producto['nombre']) ?></h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/productos">Productos</a></li>
                <li class="breadcrumb-item active"><?= Helper::e($producto['sku']) ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= APP_URL ?>/productos/etiquetas?id=<?= (int)$producto['id'] ?>" class="btn btn-outline-secondary">
            <i class="fas fa-barcode me-1"></i> Imprimir Etiquetas
        </a>
        <?php if (Auth::hasPermission('productos', 'editar')): ?>
        <a href="<?= APP_URL ?>/productos/editar?id=<?= (int)$producto['id'] ?>" class="btn btn-primary">
            <i class="fas fa-edit me-1"></i> Editar Producto
        </a>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/productos" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Volver
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Resumen KPI -->
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Precio de Venta</div>
                <div class="fs-4 fw-bold text-success"><?= Helper::formatMoney((float)$producto['precio_venta']) ?></div>
                <div class="small text-muted">Impuesto: <?= (float)$producto['impuesto_porcentaje'] ?>%</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Costo de Compra</div>
                <div class="fs-4 fw-bold text-dark"><?= Helper::formatMoney((float)$producto['costo']) ?></div>
                <div class="small text-muted">Último costo ponderado</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Margen de Ganancia</div>
                <?php
                $pv = (float)$producto['precio_venta'];
                $c  = (float)$producto['costo'];
                $mg = $pv > 0 ? (($pv - $c) / $pv) * 100 : 0;
                ?>
                <div class="fs-4 fw-bold <?= $mg >= 0 ? 'text-primary' : 'text-danger' ?>"><?= number_format($mg, 2) ?>%</div>
                <div class="small text-muted">Ganancia: <?= Helper::formatMoney(max(0, $pv - $c)) ?> / und</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Stock Total en Red</div>
                <?php
                $st = (float)$producto['stock_actual'];
                $sm = (float)$producto['stock_minimo'];
                ?>
                <div class="fs-4 fw-bold <?= $st <= 0 ? 'text-danger' : ($st <= $sm ? 'text-warning' : 'text-success') ?>">
                    <?= number_format($st, 2) ?> <?= Helper::e($producto['unidad_abreviatura']) ?>
                </div>
                <div class="small text-muted">Mín: <?= number_format($sm, 2) ?> | Reorden: <?= number_format((float)$producto['punto_reorden'], 2) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Detalle General e Imagen -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body text-center p-4">
                <div class="mb-3">
                    <?php if (!empty($producto['imagen']) && file_exists(UPLOAD_PATH . '/productos/' . $producto['imagen'])): ?>
                        <img src="<?= APP_URL ?>/public/uploads/productos/<?= Helper::e($producto['imagen']) ?>"
                             alt="<?= Helper::e($producto['nombre']) ?>" class="rounded border shadow-sm img-fluid" style="max-height: 220px; object-fit: cover;">
                    <?php else: ?>
                        <div class="bg-light rounded border d-flex align-items-center justify-content-center mx-auto text-muted" style="width: 180px; height: 180px;">
                            <i class="fas fa-image fa-3x"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <h5 class="fw-bold mb-1"><?= Helper::e($producto['nombre']) ?></h5>
                <span class="badge bg-secondary mb-2"><?= Helper::e($producto['categoria_nombre']) ?></span>
                <?php if (!empty($producto['marca_nombre'])): ?>
                    <span class="badge bg-light text-dark border mb-2"><?= Helper::e($producto['marca_nombre']) ?></span>
                <?php endif; ?>

                <ul class="list-group list-group-flush text-start mt-3 small">
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">SKU:</span>
                        <span class="fw-bold font-monospace"><?= Helper::e($producto['sku']) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Código de Barras:</span>
                        <span class="font-monospace"><?= Helper::e($producto['codigo_barras'] ?? '—') ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Unidad de Medida:</span>
                        <span><?= Helper::e($producto['unidad_nombre']) ?> (<?= Helper::e($producto['unidad_abreviatura']) ?>)</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Proveedor Principal:</span>
                        <span><?= Helper::e($producto['proveedor_nombre'] ?? '—') ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Estado:</span>
                        <span>
                            <?php if ((int)$producto['estado'] === 1): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactivo</span>
                            <?php endif; ?>
                        </span>
                    </li>
                </ul>

                <?php if (!empty($producto['descripcion'])): ?>
                <div class="mt-3 text-start small">
                    <span class="fw-semibold text-muted">Descripción:</span>
                    <p class="mb-0 text-dark"><?= nl2br(Helper::e($producto['descripcion'])) ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Pestañas de Existencias, Lotes y Variantes -->
    <div class="col-lg-8">
        <!-- Existencias por Almacén -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-warehouse me-2 text-primary"></i>Existencias por Almacén</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Sucursal</th>
                                <th>Almacén / Bodega</th>
                                <th class="text-end">Costo Promedio</th>
                                <th class="text-center">Cantidad Disponible</th>
                                <th class="text-end">Valorizado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($existencias)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">Sin existencias registradas en almacenes.</td></tr>
                            <?php else: ?>
                                <?php foreach ($existencias as $ex): ?>
                                <tr>
                                    <td class="fw-semibold"><?= Helper::e($ex['sucursal_nombre']) ?></td>
                                    <td><?= Helper::e($ex['almacen_nombre']) ?></td>
                                    <td class="text-end font-monospace"><?= Helper::formatMoney((float)$ex['costo_promedio']) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                            <?= number_format((float)$ex['cantidad'], 3) ?> <?= Helper::e($producto['unidad_abreviatura']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end font-monospace fw-bold text-success">
                                        <?= Helper::formatMoney((float)$ex['cantidad'] * (float)$ex['costo_promedio']) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Lotes y Vencimientos -->
        <?php if ((int)$producto['tiene_lote'] === 1): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-calendar-alt me-2 text-warning"></i>Lotes Registrados y Vencimiento</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Número Lote</th>
                                <th>Fecha Vencimiento</th>
                                <th>Proveedor</th>
                                <th class="text-end">Costo Unitario</th>
                                <th class="text-center">Cantidad Inicial</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lotes)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">No hay lotes ingresados aún. Se crean al recibir compras.</td></tr>
                            <?php else: ?>
                                <?php foreach ($lotes as $lot): ?>
                                <tr>
                                    <td class="font-monospace fw-bold"><?= Helper::e($lot['numero_lote']) ?></td>
                                    <td>
                                        <?php if (!empty($lot['fecha_vencimiento'])): ?>
                                            <?php
                                            $venceTime = strtotime($lot['fecha_vencimiento']);
                                            $diffDays = ($venceTime - time()) / 86400;
                                            $vColor = $diffDays < 0 ? 'text-danger fw-bold' : ($diffDays < 30 ? 'text-warning fw-bold' : 'text-dark');
                                            ?>
                                            <span class="<?= $vColor ?>"><?= Helper::formatDate($lot['fecha_vencimiento']) ?></span>
                                            <?php if ($diffDays < 0): ?>
                                                <span class="badge bg-danger ms-1">Vencido</span>
                                            <?php elseif ($diffDays < 30): ?>
                                                <span class="badge bg-warning text-dark ms-1">Próx. a vencer</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">Sin fecha</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= Helper::e($lot['proveedor_nombre'] ?? '—') ?></td>
                                    <td class="text-end font-monospace"><?= Helper::formatMoney((float)($lot['costo_unitario'] ?? 0)) ?></td>
                                    <td class="text-center"><?= number_format((float)$lot['cantidad_inicial'], 3) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Variantes -->
        <?php if ((int)$producto['tiene_variantes'] === 1): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-layer-group me-2 text-primary"></i>Variantes del Producto</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Variante</th>
                                <th>SKU</th>
                                <th class="text-end">Costo</th>
                                <th class="text-end">Precio Venta</th>
                                <th class="text-center">Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($variantes)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">Sin variantes registradas.</td></tr>
                            <?php else: ?>
                                <?php foreach ($variantes as $vr): ?>
                                <tr>
                                    <td class="fw-semibold"><?= Helper::e($vr['nombre']) ?></td>
                                    <td class="font-monospace text-muted"><?= Helper::e($vr['sku']) ?></td>
                                    <td class="text-end font-monospace"><?= Helper::formatMoney((float)($vr['costo'] ?? $producto['costo'])) ?></td>
                                    <td class="text-end font-monospace text-success fw-bold"><?= Helper::formatMoney((float)($vr['precio_venta'] ?? $producto['precio_venta'])) ?></td>
                                    <td class="text-center"><span class="badge bg-light text-dark border"><?= number_format((float)$vr['stock_total'], 2) ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

