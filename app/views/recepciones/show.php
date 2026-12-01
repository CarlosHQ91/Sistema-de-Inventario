<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-dolly me-2 text-success"></i>Recepción: <?= Helper::e($recepcion['numero']) ?></h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/recepciones">Recepciones</a></li>
                <li class="breadcrumb-item active"><?= Helper::e($recepcion['numero']) ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print();">
            <i class="fas fa-print me-1"></i> Imprimir Comprobante
        </button>
        <a href="<?= APP_URL ?>/recepciones" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Volver
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-3">
                <span class="text-muted small">Proveedor:</span>
                <div class="fw-bold text-dark mt-1"><?= Helper::e($recepcion['proveedor_nombre']) ?></div>
                <small class="text-muted font-monospace"><?= Helper::e($recepcion['proveedor_rif'] ?? '') ?></small>
            </div>
            <div class="col-md-3">
                <span class="text-muted small">Almacén Destino:</span>
                <div class="fw-bold text-dark mt-1"><?= Helper::e($recepcion['almacen_nombre']) ?></div>
                <small class="text-muted"><?= Helper::e($recepcion['sucursal_nombre']) ?></small>
            </div>
            <div class="col-md-3">
                <span class="text-muted small">Orden de Compra:</span>
                <div class="mt-1">
                    <?php if (!empty($recepcion['orden_numero'])): ?>
                        <a href="<?= APP_URL ?>/ordenes-compra/ver?id=<?= (int)$recepcion['orden_id'] ?>" class="badge bg-light text-primary border text-decoration-none fs-6">
                            <?= Helper::e($recepcion['orden_numero']) ?>
                        </a>
                    <?php else: ?>
                        <span class="badge bg-light text-muted border">Directa</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-3">
                <span class="text-muted small">Fecha Ingreso:</span>
                <div class="fw-semibold mt-1"><?= Helper::formatDate($recepcion['created_at'], 'd/m/Y H:i') ?></div>
                <small class="text-muted">Por: <?= Helper::e($recepcion['creador_nombre'] ?? 'Sistema') ?></small>
            </div>
            <?php if (!empty($recepcion['notas'])): ?>
            <div class="col-12 mt-2 pt-2 border-top">
                <span class="text-muted small">Notas:</span>
                <div><?= Helper::e($recepcion['notas']) ?></div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-boxes me-2 text-primary"></i>Mercadería Ingresada al Kardex</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th>Lote / Vencimiento</th>
                        <th class="text-center">Cantidad Recibida</th>
                        <th class="text-end">Costo Unit.</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recepcion['detalles'] as $item): ?>
                    <tr>
                        <td class="font-monospace small fw-bold text-muted"><?= Helper::e($item['producto_sku']) ?></td>
                        <td>
                            <div class="fw-semibold text-dark"><?= Helper::e($item['producto_nombre']) ?></div>
                        </td>
                        <td>
                            <?php if (!empty($item['lote_numero'])): ?>
                                <span class="badge bg-light text-dark border font-monospace"><i class="fas fa-barcode me-1"></i><?= Helper::e($item['lote_numero']) ?></span>
                                <?php if (!empty($item['lote_vencimiento'])): ?>
                                    <small class="text-muted ms-1">Vence: <?= Helper::formatDate($item['lote_vencimiento']) ?></small>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted small">Sin lote</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center font-monospace fw-bold text-success">
                            +<?= number_format((float)$item['cantidad'], 3) ?> <?= Helper::e($item['unidad_abreviatura']) ?>
                        </td>
                        <td class="text-end font-monospace"><?= Helper::formatMoney((float)$item['costo_unitario']) ?></td>
                        <td class="text-end font-monospace fw-bold text-dark"><?= Helper::formatMoney((float)$item['subtotal']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white p-3">
            <div class="row justify-content-end">
                <div class="col-md-3 text-end">
                    <span class="fw-semibold me-2">Costo Total Recibido:</span>
                    <span class="fs-5 font-monospace fw-bold text-success"><?= Helper::formatMoney((float)$recepcion['subtotal']) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

