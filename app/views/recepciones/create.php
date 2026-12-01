<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-dolly me-2 text-success"></i>Registrar Recepción de Mercadería</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/recepciones">Recepciones</a></li>
                <li class="breadcrumb-item active">Nueva</li>
            </ol>
        </nav>
    </div>
    <a href="<?= APP_URL ?>/recepciones" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </a>
</div>

<form method="POST" action="<?= APP_URL ?>/recepciones/crear" id="formRecepcion">
    <?= Csrf::field() ?>
    <?php if (!empty($orden)): ?>
        <input type="hidden" name="orden_id" value="<?= (int)$orden['id'] ?>">
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-info-circle me-2 text-primary"></i>Datos de Recepción</h6>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <?php if (!empty($orden)): ?>
                <div class="col-12">
                    <div class="alert alert-info py-2 mb-0 d-flex align-items-center gap-2">
                        <i class="fas fa-link fa-lg"></i>
                        <div>
                            Recepción vinculada a la Orden de Compra: <strong><?= Helper::e($orden['numero']) ?></strong>
                            (Proveedor: <?= Helper::e($orden['proveedor_nombre']) ?>)
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Proveedor <span class="text-danger">*</span></label>
                    <select name="proveedor_id" class="form-select" required <?= !empty($orden) ? 'style="pointer-events:none;background:#f8f9fa;"' : '' ?>>
                        <option value="">-- Seleccionar Proveedor --</option>
                        <?php foreach ($proveedores as $pv): ?>
                        <option value="<?= (int)$pv['id'] ?>" <?= (!empty($orden) && (int)$orden['proveedor_id'] === (int)$pv['id']) ? 'selected' : '' ?>>
                            <?= Helper::e($pv['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Almacén de Ingreso (Entra stock) <span class="text-danger">*</span></label>
                    <select name="almacen_id" class="form-select" required>
                        <option value="">-- Seleccionar Almacén --</option>
                        <?php foreach ($almacenes as $al): ?>
                        <option value="<?= (int)$al['id'] ?>"><?= Helper::e($al['sucursal_nombre']) ?> — <?= Helper::e($al['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Notas de Recepción (N° Factura proveedor, guía de remisión)</label>
                    <input type="text" name="notas" class="form-control" placeholder="Ej: Factura #F001-9876, entrega completa en buen estado">
                </div>
            </div>
        </div>
    </div>

    <!-- Líneas de Recepción -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-boxes me-2 text-secondary"></i>Productos a Ingresar</h6>
            <?php if (empty($orden)): ?>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddRowRec">
                <i class="fas fa-plus me-1"></i> Agregar Producto
            </button>
            <?php endif; ?>
        </div>
        <div class="card-body p-3">
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="min-width: 250px;">Producto <span class="text-danger">*</span></th>
                            <th style="width: 140px;">Cant. a Recibir <span class="text-danger">*</span></th>
                            <th style="width: 140px;">Costo Unit. <span class="text-danger">*</span></th>
                            <th style="width: 150px;">N° Lote (Opcional)</th>
                            <th style="width: 150px;">Fecha Vencimiento</th>
                            <?php if (empty($orden)): ?>
                            <th style="width: 50px;"></th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="tbodyRec">
                        <?php if (!empty($orden)): ?>
                            <?php foreach ($orden['detalles'] as $idx => $d): ?>
                            <?php
                            $pendiente = max(0, (float)$d['cantidad'] - (float)$d['cantidad_recibida']);
                            if ($pendiente <= 0) continue;
                            ?>
                            <tr>
                                <td>
                                    <input type="hidden" name="producto_id[]" value="<?= (int)$d['producto_id'] ?>">
                                    <input type="hidden" name="orden_detalle_id[]" value="<?= (int)$d['id'] ?>">
                                    <div class="fw-semibold text-dark"><?= Helper::e($d['producto_nombre']) ?></div>
                                    <small class="text-muted font-monospace"><?= Helper::e($d['producto_sku']) ?> (Pendiente: <?= number_format($pendiente, 2) ?> <?= Helper::e($d['unidad_abreviatura']) ?>)</small>
                                </td>
                                <td>
                                    <input type="number" step="0.001" min="0.001" max="<?= $pendiente ?>"
                                           name="cantidad[]" class="form-control form-control-sm text-center fw-bold"
                                           value="<?= number_format($pendiente, 3, '.', '') ?>" required>
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">$</span>
                                        <input type="number" step="0.01" min="0" name="costo_unitario[]"
                                               class="form-control" value="<?= number_format((float)$d['precio_unitario'], 2, '.', '') ?>" required>
                                    </div>
                                </td>
                                <td>
                                    <input type="text" name="numero_lote[]" class="form-control form-control-sm" placeholder="Ej: LOT-202611">
                                </td>
                                <td>
                                    <input type="date" name="fecha_vencimiento[]" class="form-control form-control-sm">
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= APP_URL ?>/recepciones" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-success btn-lg fw-semibold">
            <i class="fas fa-check-double me-1"></i> Confirmar e Ingresar a Inventario
        </button>
    </div>
</form>

<?php if (empty($orden)): ?>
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

    const tbody = document.getElementById('tbodyRec');
    const btnAdd = document.getElementById('btnAddRowRec');

    function addRow() {
        const tr = document.createElement('tr');

        let prodOptions = '<option value="">-- Seleccionar Producto --</option>';
        productosData.forEach(p => {
            prodOptions += `<option value="${p.id}" data-costo="${p.costo}">${p.sku} - ${p.nombre}</option>`;
        });

        tr.innerHTML = `
            <td>
                <select name="producto_id[]" class="form-select form-select-sm select-prod" required>
                    ${prodOptions}
                </select>
            </td>
            <td>
                <input type="number" step="0.001" min="0.001" name="cantidad[]" class="form-control form-control-sm text-center fw-bold" value="1.000" required>
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">$</span>
                    <input type="number" step="0.01" min="0" name="costo_unitario[]" class="form-control in-costo" value="0.00" required>
                </div>
            </td>
            <td>
                <input type="text" name="numero_lote[]" class="form-control form-control-sm" placeholder="Ej: LOT-1001">
            </td>
            <td>
                <input type="date" name="fecha_vencimiento[]" class="form-control form-control-sm">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-del"><i class="fas fa-trash"></i></button>
            </td>
        `;

        const sel = tr.querySelector('.select-prod');
        const inCost = tr.querySelector('.in-costo');
        sel.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (opt.value) inCost.value = parseFloat(opt.dataset.costo || 0).toFixed(2);
        });

        tr.querySelector('.btn-del').addEventListener('click', function () {
            if (tbody.children.length > 1) tr.remove();
        });

        tbody.appendChild(tr);
    }

    if (btnAdd) btnAdd.addEventListener('click', addRow);
    if (tbody.children.length === 0) addRow();
});
</script>
<?php endif; ?>

