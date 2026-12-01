<?php
// Vista: devoluciones/show.php
// Variables: $devolucion (array con 'detalles' anidado)
$detalles = $devolucion['detalles'] ?? [];
?>
<div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
    <div>
        <a href="<?= APP_URL ?>/devoluciones" class="btn btn-outline-secondary btn-sm me-2">
            <i class="fas fa-arrow-left me-1"></i> Volver
        </a>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-print me-1"></i> Imprimir
        </button>
    </div>
    <a href="<?= APP_URL ?>/ventas/ver?id=<?= (int)$devolucion['venta_id'] ?>" class="btn btn-outline-primary btn-sm">
        <i class="fas fa-receipt me-1"></i> Ver Venta #<?= htmlspecialchars($devolucion['venta_numero'], ENT_QUOTES, 'UTF-8') ?>
    </a>
</div>

<div class="row g-3">
    <div class="col-12">
        <div class="card shadow-sm border-warning">
            <div class="card-header bg-warning d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-undo me-2"></i>Devolución #<?= htmlspecialchars($devolucion['numero'], ENT_QUOTES, 'UTF-8') ?></h5>
                <span class="badge bg-dark fs-6"><?= htmlspecialchars(ucfirst($devolucion['estado']), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <small class="text-muted d-block">Cliente</small>
                        <strong><?= htmlspecialchars($devolucion['cliente_nombre'] . ' ' . ($devolucion['cliente_apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Venta Origen</small>
                        <strong><?= htmlspecialchars($devolucion['venta_numero'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Fecha</small>
                        <strong><?= htmlspecialchars(date('d/m/Y H:i', strtotime($devolucion['created_at'])), ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Registrado por</small>
                        <strong><?= htmlspecialchars($devolucion['creador_nombre'] ?? '—', ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Forma de reembolso</small>
                        <strong><?= htmlspecialchars($devolucion['forma_pago_nombre'] ?? 'Efectivo', ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="col-12">
                        <small class="text-muted d-block">Motivo</small>
                        <p class="mb-0"><?= htmlspecialchars($devolucion['motivo'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold"><i class="fas fa-boxes me-1"></i> Artículos Devueltos</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Producto</th>
                                <th class="text-end">Cantidad</th>
                                <th class="text-end">Precio Unit.</th>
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
                                <td class="text-end fw-semibold"><?= Helper::formatMoney($d['subtotal']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm border-warning">
            <div class="card-body text-center py-4">
                <p class="text-muted mb-1">Total Devuelto</p>
                <div class="display-5 fw-bold text-warning"><?= Helper::formatMoney($devolucion['total']) ?></div>
                <small class="text-muted">Stock reingresado automáticamente al almacén</small>
            </div>
        </div>
    </div>
</div>

