<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-exchange-alt me-2 text-primary"></i>Nueva Transferencia</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/transferencias">Transferencias</a></li>
                <li class="breadcrumb-item active">Nueva</li>
            </ol>
        </nav>
    </div>
    <a href="<?= APP_URL ?>/transferencias" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver a Transferencias
    </a>
</div>

<form method="POST" action="<?= APP_URL ?>/transferencias/crear" id="formTransferencia">
    <?= Csrf::field() ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-map-marker-alt me-2 text-danger"></i>Ruta de Traslado</h6>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Almacén Origen (Sale stock) <span class="text-danger">*</span></label>
                    <select name="almacen_origen_id" id="almacen_origen" class="form-select" required>
                        <option value="">-- Seleccionar Origen --</option>
                        <?php foreach ($almacenes as $a): ?>
                        <option value="<?= (int)$a['id'] ?>"><?= Helper::e($a['sucursal_nombre']) ?> — <?= Helper::e($a['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2 text-center d-flex align-items-center justify-content-center pt-4">
                    <i class="fas fa-arrow-right fa-2x text-muted d-none d-md-block"></i>
                </div>

                <div class="col-md-5">
                    <label class="form-label fw-semibold">Almacén Destino (Entra stock) <span class="text-danger">*</span></label>
                    <select name="almacen_destino_id" id="almacen_destino" class="form-select" required>
                        <option value="">-- Seleccionar Destino --</option>
                        <?php foreach ($almacenes as $a): ?>
                        <option value="<?= (int)$a['id'] ?>"><?= Helper::e($a['sucursal_nombre']) ?> — <?= Helper::e($a['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Notas / Motivo del traslado</label>
                    <input type="text" name="notas" class="form-control" placeholder="Ej: Reabastecimiento de piso de ventas, solicitud sucursal">
                </div>
            </div>
        </div>
    </div>

    <!-- Productos a transferir -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-boxes me-2 text-primary"></i>Productos a Transferir</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddRowTransf">
                <i class="fas fa-plus me-1"></i> Agregar Producto
            </button>
        </div>
        <div class="card-body p-3">
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="min-width: 300px;">Producto <span class="text-danger">*</span></th>
                            <th style="width: 150px;">Stock Disponible</th>
                            <th style="width: 160px;">Cantidad a Enviar <span class="text-danger">*</span></th>
                            <th style="width: 140px;">Costo Unit.</th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody id="tbodyTransf">
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= APP_URL ?>/transferencias" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary fw-semibold">
            <i class="fas fa-save me-1"></i> Guardar en Borrador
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
            'stock' => (float)$p['stock_actual'],
            'unidad' => $p['unidad_abreviatura']
        ];
    }, $productos)) ?>;

    const tbody = document.getElementById('tbodyTransf');
    const btnAdd = document.getElementById('btnAddRowTransf');

    function addRow() {
        const tr = document.createElement('tr');

        let prodOptions = '<option value="">-- Seleccionar Producto --</option>';
        productosData.forEach(p => {
            prodOptions += `<option value="${p.id}" data-costo="${p.costo}" data-stock="${p.stock}" data-unidad="${p.unidad}">${p.sku} - ${p.nombre}</option>`;
        });

        tr.innerHTML = `
            <td>
                <select name="producto_id[]" class="form-select form-select-sm select-prod" required>
                    ${prodOptions}
                </select>
            </td>
            <td>
                <input type="text" class="form-control form-control-sm bg-light input-stock" readonly value="0.000">
            </td>
            <td>
                <input type="number" step="0.001" min="0.001" name="cantidad[]" class="form-control form-control-sm input-cant" required placeholder="0.000">
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="costo_unitario[]" class="form-control form-control-sm input-costo" value="0.00">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-del"><i class="fas fa-trash"></i></button>
            </td>
        `;

        const selProd = tr.querySelector('.select-prod');
        const inStock = tr.querySelector('.input-stock');
        const inCosto = tr.querySelector('.input-costo');

        selProd.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (opt.value) {
                inStock.value = parseFloat(opt.dataset.stock || 0).toFixed(3) + ' ' + opt.dataset.unidad;
                inCosto.value = parseFloat(opt.dataset.costo || 0).toFixed(2);
            } else {
                inStock.value = '0.000';
            }
        });

        tr.querySelector('.btn-del').addEventListener('click', function () {
            if (tbody.children.length > 1) {
                tr.remove();
            }
        });

        tbody.appendChild(tr);
    }

    btnAdd.addEventListener('click', addRow);
    addRow();
});
</script>

