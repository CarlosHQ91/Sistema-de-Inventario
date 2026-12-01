<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-sliders-h me-2 text-warning"></i>Nuevo Ajuste de Inventario</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/ajustes-inventario">Ajustes</a></li>
                <li class="breadcrumb-item active">Nuevo</li>
            </ol>
        </nav>
    </div>
    <a href="<?= APP_URL ?>/ajustes-inventario" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver a Ajustes
    </a>
</div>

<form method="POST" action="<?= APP_URL ?>/ajustes-inventario/crear" id="formAjuste">
    <?= Csrf::field() ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-info-circle me-2 text-primary"></i>Datos del Ajuste</h6>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Motivo del Ajuste <span class="text-danger">*</span></label>
                    <select name="motivo" class="form-select" required>
                        <option value="">-- Seleccionar Motivo --</option>
                        <option value="error_conteo">Error de Conteo / Cuadre Físico</option>
                        <option value="merma">Merma Natural / Pérdida de Peso</option>
                        <option value="dano">Producto Dañado / Vencido</option>
                        <option value="robo">Robo / Hurto Detectado</option>
                        <option value="otro">Otro Motivo Justificado</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Justificación / Descripción detallada</label>
                    <input type="text" name="descripcion" class="form-control" placeholder="Explique brevemente la razón de este ajuste">
                </div>
            </div>
        </div>
    </div>

    <!-- Líneas del Ajuste -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-list me-2 text-secondary"></i>Productos a Ajustar</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddRow">
                <i class="fas fa-plus me-1"></i> Agregar Producto
            </button>
        </div>
        <div class="card-body p-3">
            <div class="table-responsive">
                <table class="table table-bordered align-middle" id="tablaDetallesAjuste">
                    <thead class="table-light">
                        <tr>
                            <th style="min-width: 250px;">Producto <span class="text-danger">*</span></th>
                            <th style="min-width: 200px;">Lote / Vencimiento</th>
                            <th style="min-width: 160px;">Almacén <span class="text-danger">*</span></th>
                            <th style="width: 130px;">Stock Sistema</th>
                            <th style="width: 140px;">Stock Real Físico <span class="text-danger">*</span></th>
                            <th style="width: 120px;">Diferencia</th>
                            <th style="width: 120px;">Costo Unit.</th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody id="tbodyAjuste">
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= APP_URL ?>/ajustes-inventario" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-warning text-dark fw-semibold">
            <i class="fas fa-save me-1"></i> Guardar Ajuste en Borrador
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
            'unidad' => $p['unidad_abreviatura'],
            'tiene_lote' => (int)$p['tiene_lote'],
        ];
    }, $productos)) ?>;

    const almacenesData = <?= json_encode(array_map(function($a) {
        return [
            'id' => (int)$a['id'],
            'nombre' => $a['sucursal_nombre'] . ' - ' . $a['nombre']
        ];
    }, $almacenes)) ?>;

    const lotesData = <?= json_encode(array_map(function($l) {
        return [
            'id' => (int)$l['id'],
            'producto_id' => (int)$l['producto_id'],
            'almacen_id' => (int)$l['almacen_id'],
            'numero' => $l['numero_lote'],
            'vence_fmt' => !empty($l['fecha_vencimiento']) ? Helper::formatDate($l['fecha_vencimiento']) : '',
            'vencido' => !empty($l['fecha_vencimiento']) && strtotime($l['fecha_vencimiento']) < strtotime(date('Y-m-d')),
            'costo' => (float)($l['costo_unitario'] ?? 0),
            'stock' => (float)$l['stock'],
        ];
    }, $lotes)) ?>;

    const prefill = <?= json_encode($prefill ?? ['producto_id' => 0, 'lote_id' => 0, 'almacen_id' => 0, 'motivo' => '']) ?>;

    const motivoSelect = document.querySelector('select[name="motivo"]');
    if (motivoSelect && prefill.motivo && motivoSelect.querySelector(`option[value="${prefill.motivo}"]`)) {
        motivoSelect.value = prefill.motivo;
    }

    const tbody = document.getElementById('tbodyAjuste');
    const btnAdd = document.getElementById('btnAddRow');

    function addRow(values) {
        values = values || {};
        const tr = document.createElement('tr');

        let prodOptions = '<option value="">-- Seleccionar Producto --</option>';
        productosData.forEach(p => {
            prodOptions += `<option value="${p.id}" data-costo="${p.costo}" data-stock="${p.stock}" data-unidad="${p.unidad}" data-tiene-lote="${p.tiene_lote}">${p.sku} - ${p.nombre}</option>`;
        });

        let almOptions = '';
        almacenesData.forEach(a => {
            almOptions += `<option value="${a.id}">${a.nombre}</option>`;
        });

        tr.innerHTML = `
            <td>
                <select name="producto_id[]" class="form-select form-select-sm select-prod" required>
                    ${prodOptions}
                </select>
            </td>
            <td>
                <select name="lote_id[]" class="form-select form-select-sm select-lote d-none">
                    <option value="">-- Sin lote --</option>
                </select>
                <span class="text-muted small lote-none">No aplica</span>
            </td>
            <td>
                <select name="almacen_id[]" class="form-select form-select-sm select-alm" required>
                    ${almOptions}
                </select>
            </td>
            <td>
                <input type="number" step="0.001" name="cantidad_sistema[]" class="form-control form-control-sm bg-light input-sistema" readonly value="0.000">
            </td>
            <td>
                <input type="number" step="0.001" min="0" name="cantidad_real[]" class="form-control form-control-sm input-real" required placeholder="0.000">
            </td>
            <td>
                <input type="text" class="form-control form-control-sm bg-light fw-bold input-diff" readonly value="0.000">
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="costo_unitario[]" class="form-control form-control-sm input-costo" value="0.00">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-del"><i class="fas fa-trash"></i></button>
            </td>
        `;

        const selectProd = tr.querySelector('.select-prod');
        const selectAlm  = tr.querySelector('.select-alm');
        const selectLote = tr.querySelector('.select-lote');
        const loteNone   = tr.querySelector('.lote-none');
        const inputSist  = tr.querySelector('.input-sistema');
        const inputReal  = tr.querySelector('.input-real');
        const inputDiff  = tr.querySelector('.input-diff');
        const inputCosto = tr.querySelector('.input-costo');

        function calcDiff() {
            const sist = parseFloat(inputSist.value) || 0;
            const real = parseFloat(inputReal.value);
            if (!isNaN(real)) {
                const diff = real - sist;
                inputDiff.value = (diff > 0 ? '+' : '') + diff.toFixed(3);
                inputDiff.className = 'form-control form-control-sm bg-light fw-bold ' + (diff >= 0 ? 'text-success' : 'text-danger');
            } else {
                inputDiff.value = '0.000';
            }
        }

        function productOption() {
            return selectProd.options[selectProd.selectedIndex];
        }

        function stockDesdeProducto() {
            const opt = productOption();
            if (opt && opt.value) {
                inputSist.value = parseFloat(opt.dataset.stock || 0).toFixed(3);
                inputCosto.value = parseFloat(opt.dataset.costo || 0).toFixed(2);
            } else {
                inputSist.value = '0.000';
            }
            calcDiff();
        }

        function aplicarLote() {
            if (!selectLote.classList.contains('d-none') && selectLote.value) {
                const opt = selectLote.options[selectLote.selectedIndex];
                inputSist.value = parseFloat(opt.dataset.stock || 0).toFixed(3);
                inputCosto.value = parseFloat(opt.dataset.costo || 0).toFixed(2);
                calcDiff();
            } else {
                stockDesdeProducto();
            }
        }

        function refrescarLotes(lotePreseleccionado) {
            const opt  = productOption();
            const prodId = opt && opt.value ? parseInt(opt.value) : 0;
            const tieneLote = opt && opt.value && opt.dataset.tieneLote === '1';
            const almId = parseInt(selectAlm.value) || 0;
            const lots = tieneLote
                ? lotesData.filter(l => l.producto_id === prodId && (!almId || l.almacen_id === almId))
                : [];

            if (tieneLote && lots.length) {
                let opts = '<option value="">-- Sin lote (ajuste general) --</option>';
                lots.forEach(l => {
                    const vence = l.vence_fmt ? ` · Vence ${l.vence_fmt}` : ' · Sin vencimiento';
                    const vencido = l.vencido ? ' · VENCIDO' : '';
                    opts += `<option value="${l.id}" data-stock="${l.stock}" data-costo="${l.costo}">${l.numero}${vence}${vencido} · Disp. ${Number(l.stock).toFixed(3)}</option>`;
                });
                selectLote.innerHTML = opts;
                selectLote.classList.remove('d-none');
                loteNone.classList.add('d-none');
                if (lotePreseleccionado) {
                    selectLote.value = String(lotePreseleccionado);
                }
            } else {
                selectLote.classList.add('d-none');
                selectLote.innerHTML = '<option value="">-- Sin lote --</option>';
                loteNone.classList.remove('d-none');
                loteNone.textContent = tieneLote ? 'Sin lotes con stock en este almacén' : 'No aplica';
            }

            aplicarLote();
        }

        selectProd.addEventListener('change', function () { refrescarLotes(); });
        selectAlm.addEventListener('change', function () { refrescarLotes(); });
        selectLote.addEventListener('change', function () {
            const opt = selectLote.options[selectLote.selectedIndex];
            if (opt && opt.value && opt.textContent.indexOf('VENCIDO') !== -1) {
                const motivo = document.querySelector('select[name="motivo"]');
                if (motivo && !motivo.value) motivo.value = 'dano';
            }
            aplicarLote();
        });
        inputReal.addEventListener('input', calcDiff);

        tr.querySelector('.btn-del').addEventListener('click', function () {
            if (tbody.children.length > 1) {
                tr.remove();
            }
        });

        tbody.appendChild(tr);

        if (values.producto_id) selectProd.value = String(values.producto_id);
        if (values.almacen_id) selectAlm.value = String(values.almacen_id);
        refrescarLotes(values.lote_id || 0);
    }

    btnAdd.addEventListener('click', function () { addRow(); });
    addRow(prefill); // Primera fila inicial (con prellenado desde vencimientos)
});
</script>

