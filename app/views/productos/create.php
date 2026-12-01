<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-plus-circle me-2 text-success"></i>Nuevo Producto</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/productos">Productos</a></li>
                <li class="breadcrumb-item active">Nuevo</li>
            </ol>
        </nav>
    </div>
    <a href="<?= APP_URL ?>/productos" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver al Catálogo
    </a>
</div>

<form method="POST" action="<?= APP_URL ?>/productos/crear" enctype="multipart/form-data" novalidate id="formProducto">
    <?= Csrf::field() ?>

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
                            <input type="text" name="nombre" class="form-control" required placeholder="Ej: Arroz Blanco 1kg, Leche Entera 1L">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Categoría <span class="text-danger">*</span></label>
                            <select name="categoria_id" class="form-select" required>
                                <option value="">-- Seleccionar --</option>
                                <?php foreach ($categorias as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>"><?= Helper::e($cat['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">SKU (Código interno)</label>
                            <div class="input-group">
                                <input type="text" name="sku" id="sku_input" class="form-control" placeholder="Dejar vacío para autogenerar">
                                <button type="button" class="btn btn-outline-secondary" id="btnGenSku" title="Autogenerar SKU">
                                    <i class="fas fa-magic"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Código de Barras</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                                <input type="text" name="codigo_barras" class="form-control" placeholder="Escanee con lector o escriba">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Marca</label>
                            <select name="marca_id" class="form-select">
                                <option value="">-- Sin Marca / Genérica --</option>
                                <?php foreach ($marcas as $m): ?>
                                <option value="<?= (int)$m['id'] ?>"><?= Helper::e($m['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Unidad de Medida <span class="text-danger">*</span></label>
                            <select name="unidad_medida_id" class="form-select" required>
                                <?php foreach ($unidades as $u): ?>
                                <option value="<?= (int)$u['id'] ?>"><?= Helper::e($u['nombre']) ?> (<?= Helper::e($u['abreviatura']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Proveedor Principal</label>
                            <select name="proveedor_principal_id" class="form-select">
                                <option value="">-- Ninguno --</option>
                                <?php foreach ($proveedores as $prov): ?>
                                <option value="<?= (int)$prov['id'] ?>"><?= Helper::e($prov['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Impuesto</label>
                            <select name="impuesto_id" class="form-select">
                                <option value="">-- Sin Impuesto (Exento) --</option>
                                <?php foreach ($impuestos as $imp): ?>
                                <option value="<?= (int)$imp['id'] ?>"><?= Helper::e($imp['nombre']) ?> (<?= number_format((float)$imp['porcentaje'], 2) ?>%)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Descripción detallada</label>
                            <textarea name="descripcion" class="form-control" rows="2" placeholder="Especificaciones, notas o detalles"></textarea>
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
                                <input type="number" step="0.01" min="0" name="costo" id="costo" class="form-control" value="0.00">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Precio de Venta (PVP)</label>
                            <div class="input-group">
                                <span class="input-group-text"><?= CURRENCY_SYMBOL ?></span>
                                <input type="number" step="0.01" min="0" name="precio_venta" id="precio_venta" class="form-control" value="0.00">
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
                            <input type="number" step="0.001" min="0" name="stock_minimo" class="form-control" value="5.000">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Punto de Reorden</label>
                            <input type="number" step="0.001" min="0" name="punto_reorden" class="form-control" value="10.000">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Stock Máximo</label>
                            <input type="number" step="0.001" min="0" name="stock_maximo" class="form-control" placeholder="Opcional">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Variantes -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" name="tiene_variantes" id="checkVariantes">
                        <label class="form-check-label fw-bold text-dark ms-2" for="checkVariantes">
                            <i class="fas fa-layer-group me-1 text-primary"></i> Este producto tiene variantes (Tallas, Colores, Presentaciones)
                        </label>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddVariante" style="display:none;">
                        <i class="fas fa-plus me-1"></i> Agregar Variante
                    </button>
                </div>
                <div class="card-body p-4" id="contenedorVariantes" style="display:none;">
                    <p class="text-muted small mb-3">Define los atributos o presentaciones del producto con sus propios SKUs y precios opcionales.</p>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle" id="tablaVariantes">
                            <thead class="table-light">
                                <tr>
                                    <th>Nombre Variante (Ej: Talla M, 500g, Rojo)</th>
                                    <th>SKU Específico</th>
                                    <th style="width:130px;">Costo</th>
                                    <th style="width:130px;">Precio Venta</th>
                                    <th style="width:50px;"></th>
                                </tr>
                            </thead>
                            <tbody id="tbodyVariantes">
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
                        <img id="previewImg" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='150' height='150' viewBox='0 0 150 150'%3E%3Crect width='100%25' height='100%25' fill='%23f8f9fa'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' font-family='sans-serif' font-size='14' fill='%23adb5bd'%3ESin Imagen%3C/text%3E%3C/svg%3E"
                             class="rounded border shadow-sm" style="width:150px;height:150px;object-fit:cover;">
                    </div>
                    <input type="file" name="imagen" id="imagenInput" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                    <div class="form-text small">JPG, PNG o WEBP. Máx 2MB.</div>
                </div>
            </div>

            <!-- Modos especiales -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-cogs me-2 text-secondary"></i>Configuración Adicional</h6>
                </div>
                <div class="card-body p-4">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" name="tiene_lote" id="tiene_lote" value="1" checked>
                        <label class="form-check-label fw-semibold" for="tiene_lote">
                            Controlar Lote y Vencimiento
                        </label>
                        <div class="form-text small">Indispensable para perecederos y alimentos.</div>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" name="tiene_serie" id="tiene_serie" value="1">
                        <label class="form-check-label fw-semibold" for="tiene_serie">
                            Controlar Número de Serie
                        </label>
                        <div class="form-text small">Útil para electrónica y garantías individuales.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Estado</label>
                        <select name="estado" class="form-select">
                            <option value="1">Activo (Visible en ventas y compras)</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success btn-lg fw-semibold">
                    <i class="fas fa-save me-2"></i> Guardar Producto
                </button>
                <a href="<?= APP_URL ?>/productos" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Cálculo dinámico de margen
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

    // Generador de SKU
    document.getElementById('btnGenSku').addEventListener('click', function () {
        const rand = Math.floor(100000 + Math.random() * 900000);
        document.getElementById('sku_input').value = 'PROD-' + rand;
    });

    // Preview de imagen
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

    // Switch variantes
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
            <td><input type="text" name="variante_nombre[]" class="form-control form-control-sm" required placeholder="Ej: Rojo / 1L / M" value="${nombre}"></td>
            <td><input type="text" name="variante_sku[]" class="form-control form-control-sm" placeholder="Opcional" value="${sku}"></td>
            <td><input type="number" step="0.01" name="variante_costo[]" class="form-control form-control-sm" placeholder="${costoInput.value}" value="${costo}"></td>
            <td><input type="number" step="0.01" name="variante_precio[]" class="form-control form-control-sm" placeholder="${precioInput.value}" value="${precio}"></td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-remove-row"><i class="fas fa-trash"></i></button></td>
        `;
        tr.querySelector('.btn-remove-row').addEventListener('click', function () {
            tr.remove();
        });
        tbodyVar.appendChild(tr);
    }

    btnAddVar.addEventListener('click', () => addVarianteRow());
});
</script>

