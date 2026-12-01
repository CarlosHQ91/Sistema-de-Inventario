<?php
// Vista: ventas/show.php
// Variables: $venta (array con 'detalles' y 'pagos' anidados), $pageTitle
$detalles = $venta['detalles'] ?? [];
$pagos    = $venta['pagos']    ?? [];
// Subtotal bruto antes del descuento: el IVA ya está incluido en los precios.
$subtotalMostrar = round((float)$venta['total'] + (float)$venta['descuento'], 2);
?>
<div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
    <div>
        <a href="<?= APP_URL ?>/ventas" class="btn btn-outline-secondary btn-sm me-2">
            <i class="fas fa-arrow-left me-1"></i> Volver
        </a>
        <a href="<?= APP_URL ?>/ventas/comprobante?id=<?= (int)$venta['id'] ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-print me-1"></i> Imprimir Comprobante
        </a>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= APP_URL ?>/devoluciones/crear?venta_id=<?= (int)$venta['id'] ?>" class="btn btn-outline-warning btn-sm <?= $venta['estado'] !== 'completada' ? 'disabled' : '' ?>">
            <i class="fas fa-undo me-1"></i> Registrar Devolución
        </a>
        <?php if ($venta['estado'] === 'completada'): ?>
        <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalAnular">
            <i class="fas fa-ban me-1"></i> Anular Venta
        </button>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <!-- Encabezado de la venta -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Venta #<?= htmlspecialchars($venta['numero'], ENT_QUOTES, 'UTF-8') ?></h5>
                <?php if ($venta['estado'] === 'completada'): ?>
                    <span class="badge bg-success fs-6">Completada</span>
                <?php elseif ($venta['estado'] === 'anulada'): ?>
                    <span class="badge bg-danger fs-6">Anulada</span>
                <?php else: ?>
                    <span class="badge bg-warning text-dark fs-6">Pendiente</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <small class="text-muted d-block">Cliente</small>
                        <strong><?= htmlspecialchars($venta['cliente_nombre'] . ' ' . ($venta['cliente_apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                        <?php if (!empty($venta['cliente_documento'])): ?>
                        <br><small class="text-muted"><?= htmlspecialchars($venta['cliente_documento'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted d-block">Fecha y Hora</small>
                        <strong><?= htmlspecialchars(date('d/m/Y H:i:s', strtotime($venta['created_at'])), ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted d-block">Vendedor / Almacén</small>
                        <strong><?= htmlspecialchars($venta['vendedor_nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <br><small class="text-muted"><?= htmlspecialchars($venta['almacen_nombre'], ENT_QUOTES, 'UTF-8') ?></small>
                    </div>
                    <?php if ($venta['estado'] === 'anulada'): ?>
                    <div class="col-12">
                        <div class="alert alert-danger mb-0">
                            <strong><i class="fas fa-ban me-1"></i> Venta Anulada</strong>
                            <?php if (!empty($venta['anulada_por'])): ?>
                             por <?= htmlspecialchars($venta['anulador_nombre'] ?? 'Usuario', ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                            <?php if (!empty($venta['motivo_anulacion'])): ?>
                            <br><small>Motivo: <?= htmlspecialchars($venta['motivo_anulacion'], ENT_QUOTES, 'UTF-8') ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Detalle de artículos -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold"><i class="fas fa-boxes me-1"></i> Artículos</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Producto</th>
                                <th class="text-end">Cant.</th>
                                <th class="text-end">Precio Unit.</th>
                                <th class="text-end">Desc.</th>
                                <th class="text-end">IVA incl.</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($detalles as $d): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($d['producto_nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <br><small class="text-muted"><?= htmlspecialchars($d['producto_sku'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                                <td class="text-end"><?= Helper::formatNumber($d['cantidad']) ?> <?= htmlspecialchars($d['unidad_abreviatura'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end"><?= Helper::formatMoney($d['precio_unitario']) ?></td>
                                <td class="text-end text-danger"><?= Helper::formatMoney($d['descuento']) ?></td>
                                <td class="text-end"><?= Helper::formatMoney($d['impuesto']) ?></td>
                                <td class="text-end fw-semibold"><?= Helper::formatMoney($d['subtotal']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Totales y pagos -->
    <div class="col-lg-4">
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold"><i class="fas fa-calculator me-1"></i> Resumen</div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr>
                        <td>Subtotal:</td>
                        <td class="text-end"><?= Helper::formatMoney($subtotalMostrar) ?></td>
                    </tr>
                    <tr class="text-danger">
                        <td>Descuento:</td>
                        <td class="text-end">— <?= Helper::formatMoney($venta['descuento']) ?></td>
                    </tr>
                    <tr>
                        <td>IVA incluido:</td>
                        <td class="text-end"><?= Helper::formatMoney($venta['impuesto']) ?></td>
                    </tr>
                    <tr class="fw-bold fs-5 table-success">
                        <td>TOTAL:</td>
                        <td class="text-end"><?= Helper::formatMoney($venta['total']) ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header fw-semibold"><i class="fas fa-money-bill-wave me-1"></i> Pagos</div>
            <div class="card-body">
                <?php if (empty($pagos)): ?>
                <p class="text-muted text-center mb-0">Sin pagos registrados.</p>
                <?php else: ?>
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr><th>Forma de Pago</th><th>Referencia</th><th class="text-end">Monto</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pagos as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['forma_pago_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($p['referencia'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= Helper::formatMoney($p['monto']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Anular -->
<?php if ($venta['estado'] === 'completada'): ?>
<div class="modal fade" id="modalAnular" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= APP_URL ?>/ventas/anular">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">
            <input type="hidden" name="id" value="<?= (int)$venta['id'] ?>">
            <div class="modal-content border-danger">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-ban me-2"></i>Anular Venta</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        Esta acción revertirá el stock de todos los artículos y no podrá deshacerse.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Motivo de Anulación <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="motivo" rows="3" required placeholder="Describa el motivo de la anulación..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-ban me-1"></i> Confirmar Anulación</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

