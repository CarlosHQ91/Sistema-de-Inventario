<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-edit me-2 text-primary"></i>Editar Producto</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/productos">Productos</a></li>
                <li class="breadcrumb-item active">Editar</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= APP_URL ?>/productos/detalle?id=<?= (int)$producto['id'] ?>" class="btn btn-outline-info">
            <i class="fas fa-eye me-1"></i> Ver Detalle
        </a>
        <a href="<?= APP_URL ?>/productos" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Volver
        </a>
    </div>
</div>

<form method="POST" action="<?= APP_URL ?>/productos/editar" enctype="multipart/form-data" novalidate id="formProducto">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int)$producto['id'] ?>">

    <div class="row g-4">
        <!-- Columna Izquierda: Información Principal -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-info-circle me-2 text-primary"></i>Información General</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Nombre del Producto <span class="text-danger">*</span></label>
                            <input type="text" name="nombre" class="form-control" required
                                   value="<?= Helper::e($producto['nombre']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Categoría <span class="text-danger">*</span></label>
                            <select name="categoria_id" class="form-select" required>
                                <?php foreach ($categorias as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>" <?= ((int)$producto['categoria_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                                    <?= Helper::e($cat['nombre']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">SKU (Código interno) <span class="text-danger">*</span></label>
                            <input type="text" name="sku" class="form-control" required
                                   value="<?= Helper::e($producto['sku']) ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Código de Barras</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                                <input type="text" name="codigo_barras" class="form-control"
                                       value="<?= Helper::e($producto['codigo_barras'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Marca</label>
                            <select name="marca_id" class="form-select">
                                <option value="">-- Sin Marca / Genérica --</option>
                                <?php foreach ($marcas as $m): ?>
                                <option value="<?= (int)$m['id'] ?>" <?= ((int)($producto['marca_id'] ?? 0) === (int)$m['id']) ? 'selected' : '' ?>>
                                    <?= Helper::e($m['nombre']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Unidad de Medida <span class="text-danger">*</span></label>
                            <select name="unidad_medida_id" class="form-select" required>
                                <?php foreach ($unidades as $u): ?>
                                <option value="<?= (int)$u['id'] ?>" <?= ((int)$producto['unidad_medida_id'] === (int)$u['id']) ? 'selected' : '' ?>>
                                    <?= Helper::e($u['nombre']) ?> (<?= Helper::e($u['abreviatura']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Proveedor Principal</label>
                            <select name="proveedor_principal_id" class="form-select">
                                <option value="">-- Ninguno --</option>
                                <?php foreach ($proveedores as $prov): ?>
                                <option value="<?= (int)$prov['id'] ?>" <?= ((int)($producto['proveedor_principal_id'] ?? 0) === (int)$prov['id']) ? 'selected' : '' ?>>
                                    <?= Helper::e($prov['nombre']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Impuesto</label>
                            <select name="impuesto_id" class="form-select">
                                <option value="">-- Sin Impuesto (Exento) --</option>
                                <?php foreach ($impuestos as $imp): ?>
                                <option value="<?= (int)$imp['id'] ?>" <?= ((int)($producto['impuesto_id'] ?? 0) === (int)$imp['id']) ? 'selected' : '' ?>>
                                    <?= Helper::e($imp['nombre']) ?> (<?= number_format((float)$imp['porcentaje'], 2) ?>%)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Descripción detallada</label>
                            <textarea name="descripcion" class="form-control" rows="2"><?= Helper::e($producto['descripcion'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Precios y Control de Inventario -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-coins me-2 text-success"></i>Precios y Parámetros de Stock</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Costo de Compra (sin imp.)</label>
                            <div class="input-group">
                                <span class="input-group-text"><?= CURRENCY_SYMBOL ?></span>
                                <input type="number" step="0.01" min="0" name="costo" id="costo" class="form-control"
                                       value="<?= number_format((float)$producto['costo'], 2, '.', '') ?>">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Precio de Venta (PVP)</label>
                            <div class="input-group">
                                <span class="input-group-text"><?= CURRENCY_SYMBOL ?></span>
                                <input type="number" step="0.01" min="0" name="precio_venta" id="precio_venta" class="form-control"
                                       value="<?= number_format((float)$producto['precio_venta'], 2, '.', '') ?>">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Margen Estimado</label>
                            <div class="input-group">
                                <input type="text" id="margen_calc" class="form-control bg-light fw-bold" readonly value="0.00%">
                                <span class="input-group-text"><i class="fas fa-percentage"></i></span>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Stock Mínimo (Alerta)</label>
                            <input type="number" step="0.001" min="0" name="stock_minimo" class="form-control"
                                   value="<?= number_format((float)$producto['stock_minimo'], 3, '.', '') ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Punto de Reorden</label>
                            <input type="number" step="0.001" min="0" name="punto_reorden" class="form-control"
                                   value="<?= number_format((float)$producto['punto_reorden'], 3, '.', '') ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Stock Máximo</label>
                            <input type="number" step="0.001" min="0" name="stock_maximo" class="form-control"
                                   value="<?= $producto['stock_maximo'] !== null ? number_format((float)$producto['stock_maximo'], 3, '.', '') : '' ?>" placeholder="Opcional">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Variantes -->
            <?php $hasVars = (int)$producto['tiene_variantes'] === 1; ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" name="tiene_variantes" id="checkVariantes" <?= $hasVars ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold text-dark ms-2" for="checkVariantes">
                            <i class="fas fa-layer-group me-1 text-primary"></i> Este producto tiene variantes
                        </label>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddVariante" style="<?= $hasVars ? 'display:inline-block;' : 'display:none;' ?>">
                        <i class="fas fa-plus me-1"></i> Agregar Variante
                    </button>
                </div>
                <div class="card-body p-4" id="contenedorVariantes" style="<?= $hasVars ? 'display:block;' : 'display:none;' ?>">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle" id="tablaVariantes">
                            <thead class="table-light">
                                <tr>
                                    <th>Nombre Variante</th>
                                    <th>SKU Específico</th>
                                    <th style="width:130px;">Costo</th>
                                    <th style="width:130px;">Precio Venta</th>
                                    <th style="width:50px;"></th>
                                </tr>
                            </thead>
                            <tbody id="tbodyVariantes">
                                <?php if (!empty($variantes)): ?>
                                    <?php foreach ($variantes as $v): ?>
                                    <tr>
                                        <td><input type="text" name="variante_nombre[]" class="form-control form-control-sm" required value="<?= Helper::e($v['nombre']) ?>"></td>
                                        <td><input type="text" name="variante_sku[]" class="form-control form-control-sm" value="<?= Helper::e($v['sku']) ?>"></td>
                                        <td><input type="number" step="0.01" name="variante_costo[]" class="form-control form-control-sm" value="<?= $v['costo'] !== null ? number_format((float)$v['costo'], 2, '.', '') : '' ?>"></td>
                                        <td><input type="number" step="0.01" name="variante_precio[]" class="form-control form-control-sm" value="<?= $v['precio_venta'] !== null ? number_format((float)$v['precio_venta'], 2, '.', '') : '' ?>"></td>
                                        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-remove-row"><i class="fas fa-trash"></i></button></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Columna Derecha: Opciones y Multimedia -->
        <div class="col-lg-4">
            <!-- Imagen -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-image me-2 text-info"></i>Imagen del Producto</h6>
                </div>
                <div class="card-body p-4 text-center">
                    <div class="mb-3">
                        <?php if (!empty($producto['imagen']) && file_exists(UPLOAD_PATH . '/productos/' . $producto['imagen'])): ?>
                            <img id="previewImg" src="<?= APP_URL ?>/public/uploads/productos/<?= Helper::e($producto['imagen']) ?>"
                                 class="rounded border shadow-sm" style="width:150px;height:150px;object-fit:cover;">
                        <?php else: ?>
                            <img id="previewImg" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='150' height='150' viewBox='0 0 150 150'%3E%3Crect width='100%25' height='100%25' fill='%23f8f9fa'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' font-family='sans-serif' font-size='14' fill='%23adb5bd'%3ESin Imagen%3C/text%3E%3C/svg%3E"
                                 class="rounded border shadow-sm" style="width:150px;height:150px;object-fit:cover;">
                        <?php endif; ?>
                    </div>
                    <input type="file" name="imagen" id="imagenInput" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                    <div class="form-text small">Cambiar imagen (JPG, PNG, WEBP. Máx 2MB).</div>
                </div>
            </div>

            <!-- Modos especiales -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-cogs me-2 text-secondary"></i>Configuración Adicional</h6>
                </div>
                <div class="card-body p-4">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" name="tiene_lote" id="tiene_lote" value="1" <?= ((int)$producto['tiene_lote'] === 1) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="tiene_lote">
                            Controlar Lote y Vencimiento
                        </label>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" name="tiene_serie" id="tiene_serie" value="1" <?= ((int)$producto['tiene_serie'] === 1) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="tiene_serie">
                            Controlar Número de Serie
                        </label>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Estado</label>
                        <select name="estado" class="form-select">
                            <option value="1" <?= ((int)$producto['estado'] === 1) ? 'selected' : '' ?>>Activo</option>
                            <option value="0" <?= ((int)$producto['estado'] === 0) ? 'selected' : '' ?>>Inactivo</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg fw-semibold">
                    <i class="fas fa-save me-2"></i> Guardar Cambios
                </button>
                <a href="<?= APP_URL ?>/productos" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const costoInput = document.getElementById('costo');
    const precioInput = document.getElementById('precio_venta');
    const margenText = document.getElementById('margen_calc');

    function calcMargen() {
        const c = parseFloat(costoInput.value) || 0;
        const p = parseFloat(precioInput.value) || 0;
        if (p > 0) {
            const margen = ((p - c) / p) * 100;
            margenText.value = margen.toFixed(2) + '%';
            margenText.className = 'form-control bg-light fw-bold ' + (margen >= 0 ? 'text-success' : 'text-danger');
        } else {
            margenText.value = '0.00%';
        }
    }
    costoInput.addEventListener('input', calcMargen);
    precioInput.addEventListener('input', calcMargen);
    calcMargen();

    const imgInput = document.getElementById('imagenInput');
    const preview = document.getElementById('previewImg');
    imgInput.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
            }
            reader.readAsDataURL(this.files[0]);
        }
    });

    const checkVar = document.getElementById('checkVariantes');
    const contVar = document.getElementById('contenedorVariantes');
    const btnAddVar = document.getElementById('btnAddVariante');
    const tbodyVar = document.getElementById('tbodyVariantes');

    checkVar.addEventListener('change', function () {
        if (this.checked) {
            contVar.style.display = 'block';
            btnAddVar.style.display = 'inline-block';
            if (tbodyVar.children.length === 0) {
                addVarianteRow();
            }
        } else {
            contVar.style.display = 'none';
            btnAddVar.style.display = 'none';
        }
    });

    function addVarianteRow(nombre = '', sku = '', costo = '', precio = '') {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" name="variante_nombre[]" class="form-control form-control-sm" required placeholder="Ej: Talla M / 500g" value="${nombre}"></td>
            <td><input type="text" name="variante_sku[]" class="form-control form-control-sm" value="${sku}"></td>
            <td><input type="number" step="0.01" name="variante_costo[]" class="form-control form-control-sm" value="${costo}"></td>
            <td><input type="number" step="0.01" name="variante_precio[]" class="form-control form-control-sm" value="${precio}"></td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-remove-row"><i class="fas fa-trash"></i></button></td>
        `;
        tr.querySelector('.btn-remove-row').addEventListener('click', function () {
            tr.remove();
        });
        tbodyVar.appendChild(tr);
    }

    document.querySelectorAll('.btn-remove-row').forEach(btn => {
        btn.addEventListener('click', function () {
            this.closest('tr').remove();
        });
    });

    btnAddVar.addEventListener('click', () => addVarianteRow());
});
</script>

