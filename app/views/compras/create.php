<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-shopping-cart me-2 text-primary"></i>Nueva Orden de Compra</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/ordenes-compra">Órdenes de Compra</a></li>
                <li class="breadcrumb-item active">Nueva</li>
            </ol>
        </nav>
    </div>
    <a href="<?= APP_URL ?>/ordenes-compra" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </a>
</div>

<form method="POST" action="<?= APP_URL ?>/ordenes-compra/crear" id="formOrdenCompra">
    <?= Csrf::field() ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-info-circle me-2 text-primary"></i>Datos del Proveedor y Condiciones</h6>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Proveedor <span class="text-danger">*</span></label>
                    <select name="proveedor_id" id="proveedor_id" class="form-select" required>
                        <option value="">-- Seleccionar Proveedor --</option>
                        <?php foreach ($proveedores as $pv): ?>
                        <option value="<?= (int)$pv['id'] ?>" data-credito="<?= (int)$pv['dias_credito'] ?>">
                            <?= Helper::e($pv['nombre']) ?> <?= !empty($pv['rif_nit']) ? '(' . Helper::e($pv['rif_nit']) . ')' : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Fecha Esperada de Entrega</label>
                    <input type="date" name="fecha_esperada" class="form-control" value="<?= date('Y-m-d', strtotime('+3 days')) ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Tasa de Impuesto (IVA)</label>
                    <div class="input-group">
                        <input type="number" step="0.01" min="0" name="impuesto_porcentaje" id="impuesto_pct" class="form-control" value="13.00">
                        <span class="input-group-text">%</span>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Notas / Observaciones</label>
                    <input type="text" name="notas" class="form-control" placeholder="Instrucciones de despacho, condiciones comerciales">
                </div>
            </div>
        </div>
    </div>

    <!-- Líneas de la Orden -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-boxes me-2 text-secondary"></i>Detalle de Productos a Comprar</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddRowOC">
                <i class="fas fa-plus me-1"></i> Agregar Producto
            </button>
        </div>
        <div class="card-body p-3">
            <div class="table-responsive">
                <table class="table table-bordered align-middle" id="tablaDetalleOC">
                    <thead class="table-light">
                        <tr>
                            <th style="min-width: 320px;">Producto <span class="text-danger">*</span></th>
                            <th style="width: 140px;">Cantidad <span class="text-danger">*</span></th>
                            <th style="width: 160px;">Costo Unit. Acordado <span class="text-danger">*</span></th>
                            <th style="width: 160px;">Subtotal</th>
                            <th style="width: 60px;"></th>
                        </tr>
                    </thead>
                    <tbody id="tbodyOC">
                    </tbody>
                </table>
            </div>

            <!-- Totales resumen -->
            <div class="row justify-content-end mt-3">
                <div class="col-md-4">
                    <table class="table table-sm table-borderless">
                        <tr>
                            <td class="text-end fw-semibold">Subtotal:</td>
                            <td class="text-end font-monospace" id="lblSubtotal"><?= Helper::formatMoney(0) ?></td>
                        </tr>
                        <tr>
                            <td class="text-end fw-semibold">Impuesto (<span id="lblTaxRate">13%</span>):</td>
                            <td class="text-end font-monospace" id="lblImpuesto"><?= Helper::formatMoney(0) ?></td>
                        </tr>
                        <tr class="border-top">
                            <td class="text-end fs-5 fw-bold">Total:</td>
                            <td class="text-end fs-5 font-monospace fw-bold text-success" id="lblTotal"><?= Helper::formatMoney(0) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= APP_URL ?>/ordenes-compra" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary btn-lg fw-semibold">
            <i class="fas fa-save me-1"></i> Guardar Orden de Compra
        </button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const productosData = <?= json_encode(array_map(function($p) {
        return [
            'id' => (int)$p['id'],
            'sku' => $p['sku'],
            'nombre' => $p['nombre'],
            'costo' => (float)$p['costo'],
            'unidad' => $p['unidad_abreviatura']
        ];
    }, $productos)) ?>;

    const tbody = document.getElementById('tbodyOC');
    const btnAdd = document.getElementById('btnAddRowOC');
    const taxRateInput = document.getElementById('impuesto_pct');

    function addRow() {
        const tr = document.createElement('tr');

        let prodOptions = '<option value="">-- Seleccionar Producto --</option>';
        productosData.forEach(p => {
            prodOptions += `<option value="${p.id}" data-costo="${p.costo}" data-unidad="${p.unidad}">${p.sku} - ${p.nombre} (Últ. costo: $${p.costo.toFixed(2)})</option>`;
        });

        tr.innerHTML = `
            <td>
                <select name="producto_id[]" class="form-select form-select-sm select-prod" required>
                    ${prodOptions}
                </select>
            </td>
            <td>
                <input type="number" step="0.001" min="0.001" name="cantidad[]" class="form-control form-control-sm text-center input-cant" required value="1.000">
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">$</span>
                    <input type="number" step="0.01" min="0" name="precio_unitario[]" class="form-control input-costo" required value="0.00">
                </div>
            </td>
            <td>
                <input type="text" class="form-control form-control-sm bg-light text-end font-monospace input-subtotal" readonly value="$0.00">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-del"><i class="fas fa-trash"></i></button>
            </td>
        `;

        const selProd = tr.querySelector('.select-prod');
        const inCant = tr.querySelector('.input-cant');
        const inCosto = tr.querySelector('.input-costo');
        const inSub = tr.querySelector('.input-subtotal');

        selProd.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (opt.value) {
                inCosto.value = parseFloat(opt.dataset.costo || 0).toFixed(2);
                calcLine();
            }
        });

        function calcLine() {
            const cant = parseFloat(inCant.value) || 0;
            const cost = parseFloat(inCosto.value) || 0;
            const sub = cant * cost;
            inSub.value = '$' + sub.toFixed(2);
            calcTotals();
        }

        inCant.addEventListener('input', calcLine);
        inCosto.addEventListener('input', calcLine);

        tr.querySelector('.btn-del').addEventListener('click', function () {
            if (tbody.children.length > 1) {
                tr.remove();
                calcTotals();
            }
        });

        tbody.appendChild(tr);
    }

    function calcTotals() {
        let subtotal = 0;
        document.querySelectorAll('#tbodyOC tr').forEach(tr => {
            const cant = parseFloat(tr.querySelector('.input-cant').value) || 0;
            const cost = parseFloat(tr.querySelector('.input-costo').value) || 0;
            subtotal += (cant * cost);
        });

        const taxRate = parseFloat(taxRateInput.value) || 0;
        const tax = subtotal * (taxRate / 100);
        const total = subtotal + tax;

        document.getElementById('lblSubtotal').textContent = '$' + subtotal.toFixed(2);
        document.getElementById('lblTaxRate').textContent = taxRate.toFixed(2) + '%';
        document.getElementById('lblImpuesto').textContent = '$' + tax.toFixed(2);
        document.getElementById('lblTotal').textContent = '$' + total.toFixed(2);
    }

    taxRateInput.addEventListener('input', calcTotals);
    btnAdd.addEventListener('click', addRow);
    addRow();
});
</script>

