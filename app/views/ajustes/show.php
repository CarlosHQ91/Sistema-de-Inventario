<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-sliders-h me-2 text-warning"></i>Ajuste: <?= Helper::e($ajuste['numero']) ?></h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/ajustes-inventario">Ajustes</a></li>
                <li class="breadcrumb-item active"><?= Helper::e($ajuste['numero']) ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <?php if ($ajuste['estado'] === 'borrador'): ?>
            <?php if (Auth::hasPermission('inventario', 'editar')): ?>
            <button type="button" class="btn btn-success fw-semibold" id="btnAprobarAjuste">
                <i class="fas fa-check-circle me-1"></i> Aprobar y Aplicar a Kardex
            </button>
            <?php endif; ?>
            <?php if (Auth::hasPermission('inventario', 'eliminar')): ?>
            <button type="button" class="btn btn-outline-danger" id="btnCancelarAjuste">
                <i class="fas fa-times me-1"></i> Cancelar Ajuste
            </button>
            <?php endif; ?>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/ajustes-inventario" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Volver
        </a>
    </div>
</div>

<!-- Tarjeta de Información General -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-3">
                <span class="text-muted small">Estado del Documento:</span>
                <div>
                    <?php
                    $badgeEstado = [
                        'borrador'  => 'bg-secondary',
                        'aprobado'  => 'bg-success',
                        'cancelado' => 'bg-danger',
                    ][$ajuste['estado']] ?? 'bg-secondary';
                    ?>
                    <span class="badge <?= $badgeEstado ?> fs-6 mt-1"><?= ucfirst(Helper::e($ajuste['estado'])) ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <span class="text-muted small">Motivo:</span>
                <div class="fw-bold text-uppercase mt-1"><?= str_replace('_', ' ', Helper::e($ajuste['motivo'])) ?></div>
            </div>
            <div class="col-md-3">
                <span class="text-muted small">Fecha Creación:</span>
                <div class="fw-semibold mt-1"><?= Helper::formatDate($ajuste['created_at'], 'd/m/Y H:i') ?></div>
                <small class="text-muted">Por: <?= Helper::e($ajuste['creador_nombre'] ?? 'Sistema') ?></small>
            </div>
            <div class="col-md-3">
                <span class="text-muted small">Aprobación:</span>
                <div class="fw-semibold mt-1"><?= !empty($ajuste['aprobado_at']) ? Helper::formatDate($ajuste['aprobado_at'], 'd/m/Y H:i') : 'Pendiente' ?></div>
                <?php if (!empty($ajuste['aprobador_nombre'])): ?>
                    <small class="text-muted">Por: <?= Helper::e($ajuste['aprobador_nombre']) ?></small>
                <?php endif; ?>
            </div>
            <?php if (!empty($ajuste['descripcion'])): ?>
            <div class="col-12 mt-2 pt-2 border-top">
                <span class="text-muted small">Justificación:</span>
                <div class="mt-1"><?= Helper::e($ajuste['descripcion']) ?></div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Tabla de Detalles -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-boxes me-2 text-primary"></i>Líneas del Ajuste</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th>Almacén</th>
                        <th class="text-center">Stock Sistema</th>
                        <th class="text-center">Stock Real Físico</th>
                        <th class="text-center">Diferencia</th>
                        <th class="text-end">Costo Unit.</th>
                        <th class="text-end">Impacto Estimado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ajuste['detalles'] as $item): ?>
                    <?php
                    $diff = (float)$item['diferencia'];
                    $cost = (float)$item['costo_unitario'];
                    $impacto = $diff * $cost;
                    ?>
                    <tr>
                        <td class="font-monospace small fw-bold text-muted"><?= Helper::e($item['producto_sku']) ?></td>
                        <td class="fw-semibold text-dark"><?= Helper::e($item['producto_nombre']) ?></td>
                        <td><?= Helper::e($item['almacen_nombre']) ?></td>
                        <td class="text-center font-monospace"><?= number_format((float)$item['cantidad_sistema'], 3) ?> <?= Helper::e($item['unidad_abreviatura']) ?></td>
                        <td class="text-center font-monospace fw-bold"><?= number_format((float)$item['cantidad_real'], 3) ?> <?= Helper::e($item['unidad_abreviatura']) ?></td>
                        <td class="text-center font-monospace fw-bold <?= $diff > 0 ? 'text-success' : ($diff < 0 ? 'text-danger' : 'text-muted') ?>">
                            <?= $diff > 0 ? '+' : '' ?><?= number_format($diff, 3) ?>
                        </td>
                        <td class="text-end font-monospace small"><?= Helper::formatMoney($cost) ?></td>
                        <td class="text-end font-monospace fw-bold <?= $impacto >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= Helper::formatMoney($impacto) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Forms ocultos de acción -->
<form id="formAprobar" method="POST" action="<?= APP_URL ?>/ajustes-inventario/aprobar" style="display:none;">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int)$ajuste['id'] ?>">
</form>

<form id="formCancelar" method="POST" action="<?= APP_URL ?>/ajustes-inventario/cancelar" style="display:none;">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int)$ajuste['id'] ?>">
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnApprove = document.getElementById('btnAprobarAjuste');
    if (btnApprove) {
        btnApprove.addEventListener('click', function () {
            Swal.fire({
                title: '¿Aprobar ajuste de inventario?',
                text: 'Esta acción actualizará de forma definitiva el saldo en existencias y generará los movimientos en el Kardex.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, aprobar y aplicar',
                cancelButtonText: 'Cancelar'
            }).then((res) => {
                if (res.isConfirmed) {
                    document.getElementById('formAprobar').submit();
                }
            });
        });
    }

    const btnCancel = document.getElementById('btnCancelarAjuste');
    if (btnCancel) {
        btnCancel.addEventListener('click', function () {
            Swal.fire({
                title: '¿Cancelar ajuste?',
                text: 'El ajuste quedará marcado como cancelado y no afectará el stock.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, cancelar ajuste',
                cancelButtonText: 'No'
            }).then((res) => {
                if (res.isConfirmed) {
                    document.getElementById('formCancelar').submit();
                }
            });
        });
    }
});
</script>

