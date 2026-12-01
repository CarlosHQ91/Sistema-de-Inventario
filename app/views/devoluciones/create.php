<?php
// Vista: devoluciones/create.php
// Variables: $venta (array|null con 'detalles'), $ventaId (int)
$detalles = $venta['detalles'] ?? [];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fas fa-undo me-2 text-warning"></i>Nueva Devolución</h1>
    <a href="<?= APP_URL ?>/devoluciones" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </a>
</div>

<?php if (!$venta): ?>
<!-- Paso 1: Buscar venta -->
<div class="card shadow-sm mx-auto" style="max-width: 480px;">
    <div class="card-header fw-semibold">Buscar Venta</div>
    <div class="card-body">
        <p class="text-muted">Ingrese el ID o número de venta sobre la que desea registrar la devolución.</p>
        <form method="GET" action="<?= APP_URL ?>/devoluciones/crear" class="d-flex gap-2">
            <input type="number" class="form-control" name="venta_id" placeholder="ID de la venta" min="1" required>
            <button type="submit" class="btn btn-warning"><i class="fas fa-search me-1"></i>Buscar</button>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Paso 2: Formulario de devolución -->
<div class="card shadow-sm mb-3">
    <div class="card-header bg-warning">
        <strong>Venta Origen: #<?= htmlspecialchars($venta['numero'], ENT_QUOTES, 'UTF-8') ?></strong>
        — Cliente: <?= htmlspecialchars($venta['cliente_nombre'] . ' ' . ($venta['cliente_apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
        — Total: <?= Helper::formatMoney($venta['total']) ?>
    </div>
</div>

<form method="POST" action="<?= APP_URL ?>/devoluciones/crear" id="formDevolucion">
    <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">
    <input type="hidden" name="venta_id" value="<?= (int)$venta['id'] ?>">

    <div class="card shadow-sm mb-3">
        <div class="card-header fw-semibold"><i class="fas fa-boxes me-1"></i> Artículos a Devolver</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3"><input type="checkbox" id="checkAll" title="Seleccionar todos"></th>
                            <th>Producto</th>
                            <th class="text-end">Cant. Vendida</th>
                            <th class="text-end">Precio Unit.</th>
                            <th class="text-end" style="width: 130px;">Cant. a Devolver</th>
                            <th class="text-end">Subtotal Dev.</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detalles as $i => $d): ?>
                        <tr>
                            <td class="ps-3">
                                <input type="checkbox" class="itemCheck" data-idx="<?= $i ?>" onchange="toggleRow(this, <?= $i ?>)">
                                <input type="hidden" name="items[<?= $i ?>][venta_detalle_id]" value="<?= (int)$d['id'] ?>">
                                <input type="hidden" name="items[<?= $i ?>][producto_id]" value="<?= (int)$d['producto_id'] ?>">
                                <input type="hidden" name="items[<?= $i ?>][precio_unitario]" value="<?= (float)$d['precio_unitario'] ?>">
                            </td>
                            <td>
                                <?= htmlspecialchars($d['producto_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                <br><small class="text-muted"><?= htmlspecialchars($d['producto_sku'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                            </td>
                            <td class="text-end"><?= Helper::formatNumber($d['cantidad']) ?> <?= htmlspecialchars($d['unidad_abreviatura'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= Helper::formatMoney($d['precio_unitario']) ?></td>
                            <td class="text-end">
                                <input type="number"
                                    class="form-control form-control-sm text-end cantDev"
                                    name="items[<?= $i ?>][cantidad]"
                                    id="cant_<?= $i ?>"
                                    value="0"
                                    min="0"
                                    max="<?= (float)$d['cantidad'] ?>"
                                    step="1"
                                    data-precio="<?= (float)$d['precio_unitario'] ?>"
                                    data-idx="<?= $i ?>"
                                    disabled
                                    onchange="calcSubtotal(this)">
                            </td>
                            <td class="text-end fw-semibold" id="sub_<?= $i ?>">$ 0.00</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Motivo de la Devolución <span class="text-danger">*</span></label>
                    <textarea class="form-control" name="motivo" rows="2" required placeholder="Describa el motivo (producto defectuoso, error en pedido, etc.)..."></textarea>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Forma de reembolso</label>
                    <select class="form-select" name="forma_pago_id">
                        <?php foreach (($formasPago ?? []) as $fp): ?>
                        <option value="<?= (int)$fp['id'] ?>" <?= strtolower($fp['tipo']) === 'efectivo' ? 'selected' : '' ?>>
                            <?= htmlspecialchars($fp['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Para efectivo debe tener un turno de caja abierto.</small>
                </div>
                <div class="col-md-4 text-end">
                    <div class="fs-5 fw-bold">Total a Devolver: <span id="totalDevolucion" class="text-warning">$ 0.00</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= APP_URL ?>/devoluciones" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-warning" id="btnGuardar" disabled>
            <i class="fas fa-save me-1"></i> Registrar Devolución
        </button>
    </div>
</form>

<script>
document.getElementById('checkAll').addEventListener('change', function() {
    document.querySelectorAll('.itemCheck').forEach(cb => {
        cb.checked = this.checked;
        toggleRow(cb, cb.dataset.idx);
    });
});

function toggleRow(cb, idx) {
    const inp = document.getElementById('cant_' + idx);
    if (cb.checked) {
        inp.disabled = false;
        inp.value = inp.max;
        calcSubtotal(inp);
    } else {
        inp.disabled = true;
        inp.value = 0;
        document.getElementById('sub_' + idx).textContent = '$ 0.00';
        recalcTotal();
    }
}

function calcSubtotal(inp) {
    const idx    = inp.dataset.idx;
    const precio = parseFloat(inp.dataset.precio) || 0;
    const cant   = parseFloat(inp.value) || 0;
    const sub    = precio * cant;
    document.getElementById('sub_' + idx).textContent = '$ ' + sub.toFixed(2);
    recalcTotal();
}

function recalcTotal() {
    let total = 0;
    document.querySelectorAll('.cantDev').forEach(inp => {
        if (!inp.disabled) {
            total += (parseFloat(inp.dataset.precio) || 0) * (parseFloat(inp.value) || 0);
        }
    });
    document.getElementById('totalDevolucion').textContent = '$ ' + total.toFixed(2);
    document.getElementById('btnGuardar').disabled = total <= 0;
}
</script>
<?php endif; ?>

