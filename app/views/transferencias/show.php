<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-exchange-alt me-2 text-primary"></i>Transferencia: <?= Helper::e($transferencia['numero']) ?></h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/transferencias">Transferencias</a></li>
                <li class="breadcrumb-item active"><?= Helper::e($transferencia['numero']) ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <?php if ($transferencia['estado'] === 'borrador'): ?>
            <button type="button" class="btn btn-warning text-dark fw-semibold" id="btnDespachar">
                <i class="fas fa-truck-moving me-1"></i> Despachar / Enviar
            </button>
            <button type="button" class="btn btn-outline-danger" id="btnCancelar">
                <i class="fas fa-times me-1"></i> Cancelar
            </button>
        <?php elseif ($transferencia['estado'] === 'en_transito'): ?>
            <button type="button" class="btn btn-success fw-semibold" id="btnRecibir">
                <i class="fas fa-box-check me-1"></i> Confirmar Recepción en Destino
            </button>
            <button type="button" class="btn btn-outline-danger" id="btnCancelar">
                <i class="fas fa-undo me-1"></i> Cancelar y Revertir
            </button>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/transferencias" class="btn btn-outline-secondary">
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
                        'en_transito' => 'bg-warning text-dark',
                        'recibida'    => 'bg-success',
                        'cancelada'   => 'bg-danger',
                    ][$transferencia['estado']] ?? 'bg-secondary';
                    ?>
                    <span class="badge <?= $badgeEstado ?> fs-6 mt-1"><?= str_replace('_', ' ', ucfirst(Helper::e($transferencia['estado']))) ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <span class="text-muted small">Origen (Sale stock):</span>
                <div class="fw-bold mt-1 text-dark"><?= Helper::e($transferencia['almacen_origen_nombre']) ?></div>
                <small class="text-muted"><?= Helper::e($transferencia['sucursal_origen_nombre']) ?></small>
            </div>
            <div class="col-md-3">
                <span class="text-muted small">Destino (Ingresa stock):</span>
                <div class="fw-bold mt-1 text-dark"><?= Helper::e($transferencia['almacen_destino_nombre']) ?></div>
                <small class="text-muted"><?= Helper::e($transferencia['sucursal_destino_nombre']) ?></small>
            </div>
            <div class="col-md-3">
                <span class="text-muted small">Fecha / Creador:</span>
                <div class="fw-semibold mt-1"><?= Helper::formatDate($transferencia['created_at'], 'd/m/Y H:i') ?></div>
                <small class="text-muted">Por: <?= Helper::e($transferencia['creador_nombre'] ?? 'Sistema') ?></small>
            </div>
            <?php if (!empty($transferencia['notas'])): ?>
            <div class="col-12 mt-2 pt-2 border-top">
                <span class="text-muted small">Notas:</span>
                <div><?= Helper::e($transferencia['notas']) ?></div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-boxes me-2 text-primary"></i>Productos a Trasladar</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th class="text-center">Cantidad a Transferir</th>
                        <th class="text-end">Costo Unit.</th>
                        <th class="text-end">Valor Traslado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transferencia['detalles'] as $item): ?>
                    <?php
                    $cant = (float)$item['cantidad'];
                    $cost = (float)$item['costo_unitario'];
                    ?>
                    <tr>
                        <td class="font-monospace small fw-bold text-muted"><?= Helper::e($item['producto_sku']) ?></td>
                        <td class="fw-semibold text-dark"><?= Helper::e($item['producto_nombre']) ?></td>
                        <td class="text-center font-monospace fw-bold text-primary">
                            <?= number_format($cant, 3) ?> <?= Helper::e($item['unidad_abreviatura']) ?>
                        </td>
                        <td class="text-end font-monospace"><?= Helper::formatMoney($cost) ?></td>
                        <td class="text-end font-monospace fw-bold text-dark"><?= Helper::formatMoney($cant * $cost) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Forms ocultos -->
<form id="formDespachar" method="POST" action="<?= APP_URL ?>/transferencias/despachar" style="display:none;">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int)$transferencia['id'] ?>">
</form>
<form id="formRecibir" method="POST" action="<?= APP_URL ?>/transferencias/recibir" style="display:none;">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int)$transferencia['id'] ?>">
</form>
<form id="formCancelar" method="POST" action="<?= APP_URL ?>/transferencias/cancelar" style="display:none;">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int)$transferencia['id'] ?>">
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnDespachar = document.getElementById('btnDespachar');
    if (btnDespachar) {
        btnDespachar.addEventListener('click', function () {
            Swal.fire({
                title: '¿Despachar mercadería?',
                text: 'El stock se descontará del almacén origen y la transferencia quedará en tránsito.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, despachar',
                cancelButtonText: 'Cancelar'
            }).then((res) => { if (res.isConfirmed) document.getElementById('formDespachar').submit(); });
        });
    }

    const btnRecibir = document.getElementById('btnRecibir');
    if (btnRecibir) {
        btnRecibir.addEventListener('click', function () {
            Swal.fire({
                title: '¿Confirmar recepción de mercadería?',
                text: 'El stock ingresará formalmente al almacén destino y se cerrará la transferencia.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, recibir en destino',
                cancelButtonText: 'Cancelar'
            }).then((res) => { if (res.isConfirmed) document.getElementById('formRecibir').submit(); });
        });
    }

    const btnCancelar = document.getElementById('btnCancelar');
    if (btnCancelar) {
        btnCancelar.addEventListener('click', function () {
            Swal.fire({
                title: '¿Cancelar transferencia?',
                text: 'Si ya estaba en tránsito, el stock saliente se reintegrará al almacén de origen.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, cancelar transferencia',
                cancelButtonText: 'No'
            }).then((res) => { if (res.isConfirmed) document.getElementById('formCancelar').submit(); });
        });
    }
});
</script>

