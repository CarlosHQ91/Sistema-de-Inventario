<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-clipboard-check me-2 text-success"></i>Toma de Inventario: <?= Helper::e($conteo['numero']) ?></h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/conteo-fisico">Conteos</a></li>
                <li class="breadcrumb-item active"><?= Helper::e($conteo['numero']) ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print();">
            <i class="fas fa-print me-1"></i> Imprimir Hoja de Conteo
        </button>
        <?php if ($conteo['estado'] !== 'ajustado'): ?>
            <?php if (Auth::hasPermission('inventario', 'editar')): ?>
            <button type="button" class="btn btn-warning text-dark fw-semibold" id="btnAjustarConteo">
                <i class="fas fa-magic me-1"></i> Generar y Aplicar Ajuste Automático
            </button>
            <?php endif; ?>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/conteo-fisico" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Volver
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-3">
                <span class="text-muted small">Estado:</span>
                <div>
                    <?php
                    $badgeEstado = [
                        'borrador'    => 'bg-secondary',
                        'en_progreso' => 'bg-primary',
                        'completado'  => 'bg-info text-dark',
                        'ajustado'    => 'bg-success',
                    ][$conteo['estado']] ?? 'bg-secondary';
                    ?>
                    <span class="badge <?= $badgeEstado ?> fs-6 mt-1"><?= ucfirst(Helper::e($conteo['estado'])) ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <span class="text-muted small">Almacén Auditado:</span>
                <div class="fw-bold mt-1 text-dark"><?= Helper::e($conteo['almacen_nombre']) ?></div>
                <small class="text-muted"><?= Helper::e($conteo['sucursal_nombre']) ?></small>
            </div>
            <div class="col-md-3">
                <span class="text-muted small">Fecha Apertura:</span>
                <div class="fw-semibold mt-1"><?= Helper::formatDate($conteo['created_at'], 'd/m/Y H:i') ?></div>
                <small class="text-muted">Por: <?= Helper::e($conteo['creador_nombre'] ?? 'Sistema') ?></small>
            </div>
            <div class="col-md-3">
                <span class="text-muted small">Total Productos:</span>
                <div class="fs-5 fw-bold text-dark mt-1"><?= count($conteo['detalles']) ?> items</div>
            </div>
        </div>
    </div>
</div>

<form method="POST" action="<?= APP_URL ?>/conteo-fisico/guardar" id="formGuardarConteo">
    <?= Csrf::field() ?>
    <input type="hidden" name="conteo_id" value="<?= (int)$conteo['id'] ?>">

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-tasks me-2 text-primary"></i>Planilla de Conteo Físico</h6>
            <?php if ($conteo['estado'] !== 'ajustado'): ?>
            <button type="submit" class="btn btn-sm btn-success no-print">
                <i class="fas fa-save me-1"></i> Guardar Cantidades Contadas
            </button>
            <?php endif; ?>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 120px;">SKU</th>
                            <th>Producto</th>
                            <th class="text-center" style="width: 140px;">Stock Sistema</th>
                            <th class="text-center" style="width: 160px;">Conteo Físico Real</th>
                            <th class="text-center" style="width: 130px;">Diferencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($conteo['detalles'] as $d): ?>
                        <?php
                        $sist = (float)$d['cantidad_sistema'];
                        $cont = $d['cantidad_contada'] !== null ? (float)$d['cantidad_contada'] : null;
                        $diff = $cont !== null ? ($cont - $sist) : null;
                        ?>
                        <tr>
                            <td class="font-monospace small fw-bold text-muted"><?= Helper::e($d['producto_sku']) ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= Helper::e($d['producto_nombre']) ?></div>
                            </td>
                            <td class="text-center font-monospace">
                                <?= number_format($sist, 3) ?> <?= Helper::e($d['unidad_abreviatura']) ?>
                            </td>
                            <td class="text-center">
                                <?php if ($conteo['estado'] !== 'ajustado'): ?>
                                    <input type="number" step="0.001" min="0"
                                           name="cantidad_contada[<?= (int)$d['id'] ?>]"
                                           class="form-control form-control-sm text-center font-monospace fw-bold input-count"
                                           value="<?= $cont !== null ? number_format($cont, 3, '.', '') : '' ?>"
                                           placeholder="Sin contar">
                                <?php else: ?>
                                    <span class="font-monospace fw-bold"><?= $cont !== null ? number_format($cont, 3) : '—' ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center font-monospace fw-bold">
                                <?php if ($diff !== null): ?>
                                    <span class="<?= $diff > 0 ? 'text-success' : ($diff < 0 ? 'text-danger' : 'text-muted') ?>">
                                        <?= $diff > 0 ? '+' : '' ?><?= number_format($diff, 3) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">Pendiente</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if ($conteo['estado'] !== 'ajustado'): ?>
        <div class="card-footer bg-white py-3 d-flex justify-content-end no-print">
            <button type="submit" class="btn btn-success fw-semibold">
                <i class="fas fa-save me-1"></i> Guardar Cantidades Contadas
            </button>
        </div>
        <?php endif; ?>
    </div>
</form>

<!-- Form oculto para aplicar ajuste automático -->
<form id="formAjustar" method="POST" action="<?= APP_URL ?>/conteo-fisico/ajustar" style="display:none;">
    <?= Csrf::field() ?>
    <input type="hidden" name="conteo_id" value="<?= (int)$conteo['id'] ?>">
</form>

<style>
@media print {
    .no-print, .sidebar, .navbar, .breadcrumb, footer, .btn {
        display: none !important;
    }
    .input-count {
        border: none !important;
        background: transparent !important;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnAjustar = document.getElementById('btnAjustarConteo');
    if (btnAjustar) {
        btnAjustar.addEventListener('click', function () {
            Swal.fire({
                title: '¿Aplicar ajuste automático?',
                text: 'Se creará y aprobará automáticamente un Ajuste de Inventario con todas las diferencias detectadas, actualizando el saldo de stock en el Kardex.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, generar y aplicar ajuste',
                cancelButtonText: 'Cancelar'
            }).then((res) => {
                if (res.isConfirmed) {
                    document.getElementById('formAjustar').submit();
                }
            });
        });
    }
});
</script>

