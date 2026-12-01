<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-shopping-cart me-2 text-primary"></i>Orden de Compra: <?= Helper::e($orden['numero']) ?></h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/ordenes-compra">Órdenes de Compra</a></li>
                <li class="breadcrumb-item active"><?= Helper::e($orden['numero']) ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print();">
            <i class="fas fa-print me-1"></i> Imprimir OC
        </button>

        <?php if ($orden['estado'] === 'borrador'): ?>
            <button type="button" class="btn btn-warning text-dark fw-semibold" id="btnEnviarOC">
                <i class="fas fa-paper-plane me-1"></i> Enviar al Proveedor
            </button>
            <button type="button" class="btn btn-outline-danger" id="btnCancelarOC">
                <i class="fas fa-times me-1"></i> Cancelar
            </button>
        <?php elseif (in_array($orden['estado'], ['enviada', 'recibida_parcial'], true)): ?>
            <a href="<?= APP_URL ?>/recepciones/crear?orden_id=<?= (int)$orden['id'] ?>" class="btn btn-success fw-semibold">
                <i class="fas fa-dolly me-1"></i> Recibir Mercadería
            </a>
            <?php if ($orden['estado'] === 'enviada'): ?>
            <button type="button" class="btn btn-outline-danger" id="btnCancelarOC">
                <i class="fas fa-times me-1"></i> Cancelar
            </button>
            <?php endif; ?>
        <?php endif; ?>

        <a href="<?= APP_URL ?>/ordenes-compra" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Volver
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Proveedor -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-truck me-2 text-warning"></i>Proveedor</h6>
            </div>
            <div class="card-body p-4">
                <h5 class="fw-bold mb-1"><?= Helper::e($orden['proveedor_nombre']) ?></h5>
                <?php if (!empty($orden['proveedor_razon_social'])): ?>
                    <div class="text-muted small mb-2"><?= Helper::e($orden['proveedor_razon_social']) ?></div>
                <?php endif; ?>
                <ul class="list-unstyled small mb-0 mt-3">
                    <li class="mb-1"><span class="text-muted">NIT / RIF:</span> <span class="font-monospace fw-bold"><?= Helper::e($orden['proveedor_rif'] ?? '—') ?></span></li>
                    <li class="mb-1"><span class="text-muted">Teléfono:</span> <?= Helper::e($orden['proveedor_telefono'] ?? '—') ?></li>
                    <li class="mb-1"><span class="text-muted">Email:</span> <?= Helper::e($orden['proveedor_email'] ?? '—') ?></li>
                    <li class="mb-1"><span class="text-muted">Condiciones:</span> <span class="badge bg-light text-dark border"><?= (int)$orden['proveedor_dias_credito'] > 0 ? (int)$orden['proveedor_dias_credito'] . ' días de crédito' : 'Contado' ?></span></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Resumen de Orden -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-file-invoice me-2 text-primary"></i>Datos del Documento</h6>
            </div>
            <div class="card-body p-4">
                <?php
                $badgeEstado = [
                    'borrador'         => 'bg-secondary',
                    'enviada'          => 'bg-warning text-dark',
                    'recibida_parcial' => 'bg-info text-dark',
                    'recibida'         => 'bg-success',
                    'cancelada'        => 'bg-danger',
                ][$orden['estado']] ?? 'bg-secondary';
                ?>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted small">Estado de la Orden:</span>
                    <span class="badge <?= $badgeEstado ?> fs-6"><?= str_replace('_', ' ', ucfirst(Helper::e($orden['estado']))) ?></span>
                </div>
                <ul class="list-unstyled small mb-0">
                    <li class="mb-1"><span class="text-muted">Fecha Emisión:</span> <span class="fw-semibold"><?= Helper::formatDate($orden['created_at']) ?></span></li>
                    <li class="mb-1"><span class="text-muted">Fecha Entrega Esperada:</span> <span class="fw-semibold text-primary"><?= !empty($orden['fecha_esperada']) ? Helper::formatDate($orden['fecha_esperada']) : 'No especificada' ?></span></li>
                    <li class="mb-1"><span class="text-muted">Creada por:</span> <?= Helper::e($orden['creador_nombre'] ?? 'Sistema') ?></li>
                    <?php if (!empty($orden['notas'])): ?>
                    <li class="mt-2 pt-2 border-top"><span class="text-muted">Notas:</span> <?= Helper::e($orden['notas']) ?></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Tabla de Productos -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-boxes me-2 text-primary"></i>Productos Solicitados</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th class="text-center">Cant. Pedida</th>
                        <th class="text-center">Cant. Recibida</th>
                        <th class="text-center">Pendiente</th>
                        <th class="text-end">Costo Unit.</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orden['detalles'] as $item): ?>
                    <?php
                    $ped = (float)$item['cantidad'];
                    $rec = (float)$item['cantidad_recibida'];
                    $pen = max(0, $ped - $rec);
                    ?>
                    <tr>
                        <td class="font-monospace small fw-bold text-muted"><?= Helper::e($item['producto_sku']) ?></td>
                        <td>
                            <div class="fw-semibold text-dark"><?= Helper::e($item['producto_nombre']) ?></div>
                        </td>
                        <td class="text-center font-monospace fw-bold"><?= number_format($ped, 3) ?> <?= Helper::e($item['unidad_abreviatura']) ?></td>
                        <td class="text-center font-monospace text-success fw-bold"><?= number_format($rec, 3) ?></td>
                        <td class="text-center font-monospace <?= $pen > 0 ? 'text-danger fw-bold' : 'text-muted' ?>"><?= number_format($pen, 3) ?></td>
                        <td class="text-end font-monospace"><?= Helper::formatMoney((float)$item['precio_unitario']) ?></td>
                        <td class="text-end font-monospace fw-bold text-dark"><?= Helper::formatMoney((float)$item['subtotal']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white p-3">
            <div class="row justify-content-end">
                <div class="col-md-4">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-end fw-semibold">Subtotal:</td>
                            <td class="text-end font-monospace"><?= Helper::formatMoney((float)$orden['subtotal']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-end fw-semibold">Impuesto:</td>
                            <td class="text-end font-monospace"><?= Helper::formatMoney((float)$orden['impuesto']) ?></td>
                        </tr>
                        <tr class="border-top">
                            <td class="text-end fs-5 fw-bold">Total:</td>
                            <td class="text-end fs-5 font-monospace fw-bold text-success"><?= Helper::formatMoney((float)$orden['total']) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Forms ocultos -->
<form id="formEnviar" method="POST" action="<?= APP_URL ?>/ordenes-compra/enviar" style="display:none;">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int)$orden['id'] ?>">
</form>
<form id="formCancelar" method="POST" action="<?= APP_URL ?>/ordenes-compra/cancelar" style="display:none;">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int)$orden['id'] ?>">
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnSend = document.getElementById('btnEnviarOC');
    if (btnSend) {
        btnSend.addEventListener('click', function () {
            Swal.fire({
                title: '¿Marcar como enviada?',
                text: 'La orden de compra pasará a estado Enviada y quedará lista para recibir mercadería.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, marcar como enviada',
                cancelButtonText: 'Cancelar'
            }).then((res) => { if (res.isConfirmed) document.getElementById('formEnviar').submit(); });
        });
    }

    const btnCancel = document.getElementById('btnCancelarOC');
    if (btnCancel) {
        btnCancel.addEventListener('click', function () {
            Swal.fire({
                title: '¿Cancelar orden de compra?',
                text: 'La orden quedará cancelada.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, cancelar orden',
                cancelButtonText: 'No'
            }).then((res) => { if (res.isConfirmed) document.getElementById('formCancelar').submit(); });
        });
    }
});
</script>

