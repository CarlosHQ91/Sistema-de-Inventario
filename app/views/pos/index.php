<?php
// Vista: pos/index.php
// Variables: $turno, $productos, $clientes, $formasPago
$formaPagoEfectivo = 0;
$formasPagoTarjeta = [];
foreach ($formasPago as $fp) {
    if ($fp['tipo'] === 'efectivo' && $formaPagoEfectivo === 0) {
        $formaPagoEfectivo = (int)$fp['id'];
    }
    if ($fp['tipo'] === 'tarjeta') {
        $formasPagoTarjeta[] = $fp;
    }
}
$formaPagoTarjeta = (int)($formasPagoTarjeta[0]['id'] ?? 0);
?>
<style>
#pos-wrapper { display: flex; gap: 0; height: calc(100vh - 130px); overflow: hidden; }
#panel-izq   { flex: 1 1 55%; display: flex; flex-direction: column; overflow: hidden; padding: 8px; }
#panel-der   { width: 380px; min-width: 320px; display: flex; flex-direction: column; background: #f8f9fa; border-left: 2px solid #dee2e6; overflow: hidden; }
#prod-grid   { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 6px; overflow-y: auto; padding: 4px; }
.prod-card   { cursor: pointer; border-radius: 8px; border: 1px solid #dee2e6; background: #fff; padding: 8px; text-align: center; transition: .15s; user-select: none; }
.prod-card:hover { border-color: #0d6efd; background: #e8f0fe; transform: translateY(-1px); }
.prod-card.agotado { opacity: .4; cursor: not-allowed; }
.prod-card .precio { font-size: 1.1rem; font-weight: 700; color: #198754; }
.prod-card .stock  { font-size: .7rem; color: #6c757d; }
#carrito-body { flex: 1 1 auto; overflow-y: auto; }
#carrito-body .item-row td { vertical-align: middle; }
#panel-pago  { background: #fff; padding: 12px; border-top: 2px solid #dee2e6; overflow-y: auto; }
.total-box   { background: #198754; color: #fff; border-radius: 8px; padding: 10px 14px; }
.prod-card:focus-visible,
.btn:focus-visible,
input:focus-visible,
select:focus-visible { outline: 3px solid #0d6efd; outline-offset: 2px; }
.prod-card:focus { border-color: #0d6efd; box-shadow: 0 0 0 3px rgba(13,110,253,.25); }
@media (max-width: 991.98px) {
    #pos-wrapper { flex-direction: column; height: auto; overflow: visible; }
    #panel-izq   { flex: none; padding: 4px; }
    #panel-der   { width: 100%; min-width: 0; border-left: 0; border-top: 2px solid #dee2e6; }
    #prod-grid   { max-height: 50vh; }
    #carrito-body { max-height: 40vh; }
}
</style>

<div id="pos-wrapper">
    <!-- ===== PANEL IZQUIERDO: Búsqueda y catálogo ===== -->
    <div id="panel-izq">
        <!-- Barra de búsqueda -->
        <div class="mb-2">
            <label for="buscarProducto" class="visually-hidden">Buscar producto por nombre, SKU o código de barras</label>
            <div class="d-flex gap-2">
                <input type="text" id="buscarProducto" class="form-control" placeholder="Buscar por nombre, SKU o código de barras..." aria-describedby="ayudaBusqueda" autofocus>
                <label for="filtroCategoria" class="visually-hidden">Filtrar por categoría</label>
                <select id="filtroCategoria" class="form-select" style="max-width:170px;">
                    <option value="">Todas las categorías</option>
                </select>
            </div>
            <div id="ayudaBusqueda" class="form-text">Escanee un código de barras o presione <kbd>F2</kbd> para buscar. <kbd>Enter</kbd> agrega el artículo.</div>
        </div>
        <!-- Grid de productos -->
        <div id="prod-grid">
            <?php foreach ($productos as $p): ?>
            <?php
                $variantes = $p['variantes'] ?? [];
                $stockMostrar = !empty($variantes)
                    ? array_sum(array_map(fn($v) => (float)$v['stock'], $variantes))
                    : (float)$p['stock'];
                $agotado   = $stockMostrar <= 0;
                $impuestoP = (float)($p['impuesto_porcentaje'] ?? 0);
                $ariaLabel = $p['nombre'] . ' - ' . Helper::formatMoney($p['precio_venta']) . ' - ' . Helper::formatNumber($stockMostrar) . ' disponibles';
                $variantesJson = !empty($variantes)
                    ? json_encode(array_map(fn($v) => [
                        'id'     => (int)$v['id'],
                        'nombre' => $v['nombre'] ?: ($v['sku'] ?? ''),
                        'sku'    => $v['sku'] ?? '',
                        'precio' => (float)($v['precio_venta'] ?? $p['precio_venta']),
                        'stock'  => (float)$v['stock'],
                    ], $variantes), JSON_UNESCAPED_UNICODE)
                    : '[]';
            ?>
            <div class="prod-card <?= $agotado ? 'agotado' : '' ?>"
                role="button"
                tabindex="<?= $agotado ? '-1' : '0' ?>"
                aria-label="<?= htmlspecialchars($ariaLabel, ENT_QUOTES, 'UTF-8') ?>"
                aria-disabled="<?= $agotado ? 'true' : 'false' ?>"
                data-id="<?= (int)$p['id'] ?>"
                data-nombre="<?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                data-sku="<?= htmlspecialchars($p['sku'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                data-codigo="<?= htmlspecialchars($p['codigo_barras'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                data-precio="<?= (float)$p['precio_venta'] ?>"
                data-impuesto="<?= $impuestoP ?>"
                data-stock="<?= $stockMostrar ?>"
                data-variantes="<?= htmlspecialchars($variantesJson, ENT_QUOTES, 'UTF-8') ?>"
                data-categoria="<?= htmlspecialchars($p['categoria_nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                onclick="agregarAlCarrito(this)"
                title="<?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="fw-semibold text-truncate" style="font-size:.8rem;"><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="precio"><?= Helper::formatMoney($p['precio_venta']) ?></div>
                <div class="stock"><i class="fas fa-boxes" aria-hidden="true"></i> <?= Helper::formatNumber($stockMostrar) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <div id="posStatus" class="visually-hidden" role="status" aria-live="polite"></div>
    </div>

    <!-- ===== PANEL DERECHO: Carrito y pago ===== -->
    <div id="panel-der">
        <!-- Encabezado -->
        <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
            <strong><i class="fas fa-shopping-cart me-1 text-primary"></i> Carrito</strong>
            <div class="d-flex gap-1 align-items-center">
                <label for="clienteSelect" class="visually-hidden">Cliente</label>
                <select id="clienteSelect" class="form-select form-select-sm" style="max-width:160px;" title="Cliente">
                    <?php foreach ($clientes as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)$c['es_generico'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nombre'] . ' ' . ($c['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline-danger btn-sm" onclick="limpiarCarrito()" title="Limpiar carrito" aria-label="Limpiar carrito">
                    <i class="fas fa-trash" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <!-- Tabla del carrito -->
        <div id="carrito-body">
            <table class="table table-sm mb-0" id="tablaCarrito">
                <thead class="table-light sticky-top">
                    <tr>
                        <th>Artículo</th>
                        <th class="text-center" style="width:80px;">Cant.</th>
                        <th class="text-end" style="width:80px;">Precio</th>
                        <th style="width:30px;"></th>
                    </tr>
                </thead>
                <tbody id="carritoRows">
                    <tr id="filaVacia"><td colspan="4" class="text-center text-muted py-4"><i class="fas fa-shopping-basket fa-2x mb-2 d-block"></i>Carrito vacío</td></tr>
                </tbody>
            </table>
        </div>

        <!-- Panel de totales y pago -->
        <div id="panel-pago" class="mt-auto">
            <!-- Descuento -->
            <div class="d-flex align-items-center gap-2 mb-2">
                <label class="small text-muted mb-0 text-nowrap">Descuento:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">$</span>
                    <input type="number" id="descuentoInput" class="form-control text-end" value="0" min="0" step="0.01" oninput="recalcTotales()">
                </div>
            </div>

            <!-- Totales -->
            <div class="mb-2">
                <div class="d-flex justify-content-between small text-muted"><span>Subtotal:</span><span id="txtSubtotal">$ 0.00</span></div>
                <div class="d-flex justify-content-between small text-muted"><span>IVA incluido:</span><span id="txtImpuesto">$ 0.00</span></div>
                <div class="d-flex justify-content-between small text-danger"><span>Descuento:</span><span id="txtDescuento">— $ 0.00</span></div>
                <div class="small text-muted mt-1"><i class="fas fa-info-circle me-1" aria-hidden="true"></i>Los precios de venta ya incluyen impuestos.</div>
            </div>
            <div class="total-box mb-2">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fs-5">TOTAL</span>
                    <span class="fs-3 fw-bold" id="txtTotal" aria-live="polite">$ 0.00</span>
                </div>
            </div>

            <!-- Forma de pago -->
            <div class="mb-2">
                <label class="form-label small fw-semibold mb-1">Forma de pago</label>
                <div class="btn-group w-100 mb-2" role="group" aria-label="Forma de pago">
                    <input type="radio" class="btn-check" name="tipoPago" id="tipoEfectivo" value="efectivo" checked onchange="actualizarFormaPago()">
                    <label class="btn btn-outline-success" for="tipoEfectivo">
                        <i class="fas fa-money-bill-wave me-1"></i>Efectivo
                    </label>
                    <?php if ($formaPagoTarjeta > 0): ?>
                    <input type="radio" class="btn-check" name="tipoPago" id="tipoTarjeta" value="tarjeta" onchange="actualizarFormaPago()">
                    <label class="btn btn-outline-primary" for="tipoTarjeta">
                        <i class="fas fa-credit-card me-1"></i>Tarjeta
                    </label>
                    <?php endif; ?>
                </div>

                <div id="bloqueEfectivo">
                    <label for="efectivoRecibido" class="form-label small fw-semibold mb-1">Efectivo recibido</label>
                    <div class="input-group input-group-lg mb-2">
                        <span class="input-group-text">$</span>
                        <input type="number" id="efectivoRecibido" class="form-control text-end fw-bold"
                            min="0" step="0.01" inputmode="decimal" placeholder="0.00" oninput="recalcCambio()"
                            aria-describedby="txtCambio">
                    </div>
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setEfectivoExacto()" aria-label="Usar el total exacto">Exacto</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setEfectivo(5)">$5</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setEfectivo(10)">$10</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setEfectivo(20)">$20</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setEfectivo(50)">$50</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setEfectivo(100)">$100</button>
                    </div>
                    <div class="d-flex justify-content-between align-items-end">
                        <div>
                            <span class="small text-muted">Cambio:</span>
                            <div id="avisoFalta" class="small text-danger d-none" role="alert"></div>
                        </div>
                        <span id="txtCambio" class="text-success fw-bold fs-3" aria-live="polite">$ 0.00</span>
                    </div>
                </div>

                <?php if ($formaPagoTarjeta > 0): ?>
                <div id="bloqueTarjeta" class="d-none">
                    <?php if (count($formasPagoTarjeta) > 1): ?>
                    <label for="tarjetaFormaPago" class="form-label small fw-semibold mb-1">Tipo de tarjeta</label>
                    <select id="tarjetaFormaPago" class="form-select form-select-sm mb-2">
                        <?php foreach ($formasPagoTarjeta as $ft): ?>
                        <option value="<?= (int)$ft['id'] ?>"><?= htmlspecialchars($ft['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php else: ?>
                    <input type="hidden" id="tarjetaFormaPago" value="<?= $formaPagoTarjeta ?>">
                    <?php endif; ?>
                    <div class="alert alert-info py-2 small mb-0">
                        <i class="fas fa-info-circle me-1"></i>Se cobrará el total con tarjeta. No aplica cambio.
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <button id="btnCobrar" class="btn btn-success btn-lg w-100" onclick="procesarVenta()" disabled>
                <i class="fas fa-check-circle me-2"></i> COBRAR
            </button>
        </div>
    </div>
</div>

<!-- Modal ticket -->
<div class="modal fade" id="modalTicket" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i>Venta Exitosa</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center">
                <div class="display-6 fw-bold text-success mb-1" id="ticketNumero"></div>
                <p class="mb-1">Total: <strong id="ticketTotal"></strong></p>
                <p class="mb-3">Cambio: <strong class="text-success" id="ticketCambio"></strong></p>
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-success" onclick="abrirComprobante(true)">
                        <i class="fas fa-print me-1"></i> Imprimir Comprobante
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="verDetalleVenta()">
                        <i class="fas fa-eye me-1"></i> Ver detalle de la venta
                    </button>
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button class="btn btn-primary" onclick="nuevaVenta()">
                    <i class="fas fa-plus me-1"></i> Nueva Venta
                </button>
            </div>
        </div>
    </div>
</div>

<script>
const APP_URL_POS = '<?= APP_URL ?>';
const FORMA_PAGO_EFECTIVO = <?= (int)$formaPagoEfectivo ?>;
const FORMA_PAGO_TARJETA  = <?= (int)$formaPagoTarjeta ?>;
let carrito = []; // [{id, nombre, precio, cantidad, stock}]
let ventaIdActual = 0;

// ── FILTRO Y BÚSQUEDA ────────────────────────────────────────────────────────
const categorias = new Set();
document.querySelectorAll('.prod-card').forEach(el => {
    const cat = el.dataset.categoria;
    if (cat) categorias.add(cat);
});
const sel = document.getElementById('filtroCategoria');
categorias.forEach(c => { const o = document.createElement('option'); o.value = c; o.textContent = c; sel.appendChild(o); });

function filtrarProductos() {
    const q   = document.getElementById('buscarProducto').value.toLowerCase().trim();
    const cat = document.getElementById('filtroCategoria').value;
    document.querySelectorAll('.prod-card').forEach(el => {
        const nombre = el.dataset.nombre.toLowerCase();
        const sku    = el.dataset.sku.toLowerCase();
        const codigo = (el.dataset.codigo || '').toLowerCase();
        const matchQ = !q || nombre.includes(q) || sku.includes(q) || codigo.includes(q);
        const matchC = !cat || el.dataset.categoria === cat;
        el.style.display = (matchQ && matchC) ? '' : 'none';
    });
}

document.getElementById('buscarProducto').addEventListener('input', filtrarProductos);
document.getElementById('filtroCategoria').addEventListener('change', filtrarProductos);

// ── CARRITO ──────────────────────────────────────────────────────────────────
function agregarAlCarrito(el) {
    if (el.classList.contains('agotado')) return;

    let variantes = [];
    try {
        variantes = JSON.parse(el.dataset.variantes || '[]');
    } catch (e) {
        variantes = [];
    }

    if (variantes.length > 0) {
        const options = variantes.map(v =>
            `<option value="${v.id}" data-precio="${v.precio}" data-stock="${v.stock}">${v.nombre} (stock: ${v.stock})</option>`
        ).join('');

        Swal.fire({
            title: 'Seleccione variante',
            html: `<label class="form-label">${el.dataset.nombre}</label>
                   <select id="swalVariante" class="form-select">${options}</select>`,
            showCancelButton: true,
            confirmButtonText: 'Agregar',
            cancelButtonText: 'Cancelar',
            preConfirm: () => {
                const s = document.getElementById('swalVariante');
                const o = s.options[s.selectedIndex];
                return {
                    id:     parseInt(s.value, 10),
                    nombre: o.textContent,
                    precio: parseFloat(o.dataset.precio),
                    stock:  parseFloat(o.dataset.stock),
                };
            }
        }).then(r => {
            if (r.isConfirmed && r.value) {
                addItemAlCarrito(el, r.value);
            }
        });
        return;
    }

    addItemAlCarrito(el, null);
}

function addItemAlCarrito(el, variante) {
    const key       = el.dataset.id + '-' + (variante ? variante.id : '0');
    const existente = carrito.find(i => i.key === key);

    if (existente) {
        if (existente.cantidad >= existente.stock) {
            Swal.fire({ icon: 'warning', title: 'Sin stock suficiente', text: 'No hay más unidades disponibles.', timer: 1500, showConfirmButton: false });
            return;
        }
        existente.cantidad++;
    } else {
        carrito.push({
            key:         key,
            id:          el.dataset.id,
            producto_id: parseInt(el.dataset.id, 10),
            variante_id: variante ? variante.id : null,
            nombre:      el.dataset.nombre + (variante ? ' - ' + variante.nombre : ''),
            precio:      variante ? variante.precio : parseFloat(el.dataset.precio),
            stock:       variante ? variante.stock : parseFloat(el.dataset.stock),
            impuestoPct: parseFloat(el.dataset.impuesto) || 0,
            cantidad:    1,
        });
    }
    anunciar('Se agregó ' + el.dataset.nombre + (variante ? ' (' + variante.nombre + ')' : '') + ' al carrito.');
    renderCarrito();
}

function anunciar(mensaje) {
    const status = document.getElementById('posStatus');
    if (status) status.textContent = mensaje;
}

function renderCarrito() {
    const tbody = document.getElementById('carritoRows');
    if (carrito.length === 0) {
        tbody.innerHTML = '<tr id="filaVacia"><td colspan="4" class="text-center text-muted py-4"><i class="fas fa-shopping-basket fa-2x mb-2 d-block"></i>Carrito vacío</td></tr>';
        document.getElementById('btnCobrar').disabled = true;
        recalcTotales();
        return;
    }
    tbody.innerHTML = '';
    carrito.forEach((item, idx) => {
        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.innerHTML = `
            <td><span class="d-block text-truncate" style="max-width:120px;" title="${item.nombre}">${item.nombre}</span>
                <small class="text-muted">@ ${Helper_formatMoney(item.precio)}</small></td>
            <td class="text-center">
                <div class="input-group input-group-sm" style="width:72px;">
                    <button class="btn btn-outline-secondary px-1" onclick="cambiarCantidad(${idx}, -1)" aria-label="Quitar una unidad de ${item.nombre}">−</button>
                    <input type="number" class="form-control text-center px-1" value="${item.cantidad}" min="1" max="${item.stock}"
                        onchange="setCantidad(${idx}, this.value)" style="width:30px;" aria-label="Cantidad de ${item.nombre}">
                    <button class="btn btn-outline-secondary px-1" onclick="cambiarCantidad(${idx}, 1)" aria-label="Agregar una unidad de ${item.nombre}">+</button>
                </div>
            </td>
            <td class="text-end fw-semibold">${Helper_formatMoney(item.precio * item.cantidad)}</td>
            <td><button class="btn btn-sm text-danger p-0" onclick="eliminarItem(${idx})" aria-label="Eliminar ${item.nombre} del carrito"><i class="fas fa-times" aria-hidden="true"></i></button></td>`;
        tbody.appendChild(tr);
    });
    document.getElementById('btnCobrar').disabled = false;
    recalcTotales();
}

function cambiarCantidad(idx, delta) {
    carrito[idx].cantidad = Math.min(carrito[idx].stock, Math.max(1, carrito[idx].cantidad + delta));
    renderCarrito();
}
function setCantidad(idx, val) {
    carrito[idx].cantidad = Math.min(carrito[idx].stock, Math.max(1, parseInt(val) || 1));
    renderCarrito();
}
function eliminarItem(idx) {
    carrito.splice(idx, 1);
    renderCarrito();
}
function limpiarCarrito() {
    if (carrito.length === 0) return;
    Swal.fire({ title: '¿Limpiar carrito?', icon: 'question', showCancelButton: true,
        confirmButtonText: 'Sí', cancelButtonText: 'No' }).then(r => {
        if (r.isConfirmed) { carrito = []; renderCarrito(); }
    });
}

function Helper_formatMoney(n) {
    return '$ ' + parseFloat(n).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

// ── PAGO Y TOTALES ───────────────────────────────────────────────────────────
function getTipoPago() {
    const el = document.querySelector('input[name="tipoPago"]:checked');
    return el ? el.value : 'efectivo';
}

function round2(n) {
    return Math.round((parseFloat(n) || 0) * 100) / 100;
}

function calcularTotales() {
    let subtotal = 0;
    let impuesto = 0;
    carrito.forEach(i => {
        const bruto = i.precio * i.cantidad;
        const tasa  = i.impuestoPct || 0;
        subtotal += bruto;
        // El precio ya incluye impuesto: se calcula la porción contenida.
        if (tasa > 0) impuesto += round2(bruto * tasa / (100 + tasa));
    });
    subtotal = round2(subtotal);
    impuesto = round2(impuesto);
    const descuento = Math.min(Math.max(0, round2(document.getElementById('descuentoInput').value)), subtotal);
    const total     = round2(Math.max(0, subtotal - descuento));
    return { subtotal, impuesto, descuento, total };
}

function getTotal() {
    return calcularTotales().total;
}

function getEfectivoRecibido() {
    return parseFloat(document.getElementById('efectivoRecibido').value) || 0;
}

function actualizarBotonCobrar() {
    const btn = document.getElementById('btnCobrar');
    if (!btn) return;
    const total    = getTotal();
    const tipo     = getTipoPago();
    const recibido = getEfectivoRecibido();
    btn.disabled = carrito.length === 0
        || (tipo === 'efectivo' && recibido + 0.001 < total);
}

function actualizarFormaPago() {
    const tipo = getTipoPago();
    const bloqueEfectivo = document.getElementById('bloqueEfectivo');
    const bloqueTarjeta  = document.getElementById('bloqueTarjeta');
    if (bloqueEfectivo) bloqueEfectivo.classList.toggle('d-none', tipo !== 'efectivo');
    if (bloqueTarjeta)  bloqueTarjeta.classList.toggle('d-none', tipo !== 'tarjeta');
    recalcCambio();
}

function setEfectivo(valor) {
    document.getElementById('efectivoRecibido').value = Number(valor).toFixed(2);
    recalcCambio();
}

function setEfectivoExacto() {
    setEfectivo(getTotal());
}

function recalcTotales() {
    const t = calcularTotales();
    document.getElementById('txtSubtotal').textContent  = Helper_formatMoney(t.subtotal);
    document.getElementById('txtImpuesto').textContent  = Helper_formatMoney(t.impuesto);
    document.getElementById('txtDescuento').textContent = '— ' + Helper_formatMoney(t.descuento);
    document.getElementById('txtTotal').textContent     = Helper_formatMoney(t.total);
    recalcCambio();
}

function recalcCambio() {
    const total    = getTotal();
    const tipo     = getTipoPago();
    const cambioEl = document.getElementById('txtCambio');
    const aviso    = document.getElementById('avisoFalta');

    if (tipo === 'efectivo') {
        const recibido = getEfectivoRecibido();
        const falta    = Math.max(0, total - recibido);
        cambioEl.textContent = Helper_formatMoney(Math.max(0, recibido - total));

        if (falta > 0.001 && carrito.length > 0) {
            aviso.textContent = 'Faltan ' + Helper_formatMoney(falta);
            aviso.classList.remove('d-none');
        } else {
            aviso.textContent = '';
            aviso.classList.add('d-none');
        }
    } else {
        cambioEl.textContent = Helper_formatMoney(0);
        aviso.classList.add('d-none');
    }

    actualizarBotonCobrar();
}

// ── PROCESAR VENTA ───────────────────────────────────────────────────────────
function procesarVenta() {
    if (carrito.length === 0) return;

    const total = getTotal();
    const tipo  = getTipoPago();
    let formaPagoId;
    let recibido;

    if (tipo === 'efectivo') {
        formaPagoId = FORMA_PAGO_EFECTIVO;
        recibido    = getEfectivoRecibido();
        if (recibido + 0.001 < total) {
            Swal.fire({ icon: 'warning', title: 'Pago insuficiente', text: `Faltan ${Helper_formatMoney(total - recibido)} por cubrir.` });
            return;
        }
    } else {
        formaPagoId = parseInt(document.getElementById('tarjetaFormaPago').value, 10) || FORMA_PAGO_TARJETA;
        recibido    = total;
    }

    if (!formaPagoId) {
        Swal.fire({ icon: 'error', title: 'Forma de pago no disponible', text: 'No hay una forma de pago configurada para esta operación.' });
        return;
    }

    const pagos = [{
        forma_pago_id: formaPagoId,
        monto:         total,
        recibido:      recibido,
        referencia:    '',
    }];

    const detalles = carrito.map(i => {
        const bruto = round2(i.precio * i.cantidad);
        const tasa  = i.impuestoPct || 0;
        return {
            producto_id:     i.producto_id || i.id,
            variante_id:     i.variante_id || null,
            cantidad:        i.cantidad,
            precio_unitario: i.precio,
            descuento:       0,
            impuesto:        tasa > 0 ? round2(bruto * tasa / (100 + tasa)) : 0,
            subtotal:        bruto,
        };
    });

    document.getElementById('btnCobrar').disabled = true;
    document.getElementById('btnCobrar').innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Procesando...';

    fetch(APP_URL_POS + '/pos/procesar', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
        body: JSON.stringify({
            cliente_id: parseInt(document.getElementById('clienteSelect').value),
            detalles:   detalles,
            pagos:      pagos,
            descuento:  parseFloat(document.getElementById('descuentoInput').value) || 0,
        })
    })
    .then(r => r.json())
    .then(data => {
        document.getElementById('btnCobrar').disabled = false;
        document.getElementById('btnCobrar').innerHTML = '<i class="fas fa-check-circle me-2"></i> COBRAR';
        if (data.success) {
            ventaIdActual = data.venta_id;
            document.getElementById('ticketNumero').textContent = '#' + data.numero;
            document.getElementById('ticketTotal').textContent  = Helper_formatMoney(data.total);
            document.getElementById('ticketCambio').textContent = Helper_formatMoney(data.cambio);
            new bootstrap.Modal(document.getElementById('modalTicket')).show();
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message });
        }
    })
    .catch(() => {
        document.getElementById('btnCobrar').disabled = false;
        document.getElementById('btnCobrar').innerHTML = '<i class="fas fa-check-circle me-2"></i> COBRAR';
        Swal.fire({ icon: 'error', title: 'Error de conexión', text: 'No se pudo conectar al servidor.' });
    });
}

function nuevaVenta() {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTicket')).hide();
    carrito = [];
    ventaIdActual = 0;
    document.getElementById('descuentoInput').value = '0';
    document.getElementById('efectivoRecibido').value = '';
    const tipoEfectivo = document.getElementById('tipoEfectivo');
    if (tipoEfectivo) tipoEfectivo.checked = true;
    actualizarFormaPago();
    renderCarrito();
    document.getElementById('buscarProducto').focus();
}

function abrirComprobante(autoPrint) {
    if (!ventaIdActual) return;
    const url = APP_URL_POS + '/ventas/comprobante?id=' + ventaIdActual + (autoPrint ? '&auto=1' : '');
    window.open(url, '_blank');
}

function verDetalleVenta() {
    if (!ventaIdActual) return;
    window.open(APP_URL_POS + '/ventas/ver?id=' + ventaIdActual, '_blank');
}

// ── INICIALIZACIÓN ───────────────────────────────────────────────────────────
const inputBusqueda = document.getElementById('buscarProducto');

function enfocarBusqueda() {
    inputBusqueda.focus();
    inputBusqueda.select();
}

function agregarPrimerResultado() {
    const q = inputBusqueda.value.trim().toLowerCase();
    if (!q) return;

    const visibles = Array.from(document.querySelectorAll('.prod-card'))
        .filter(el => el.style.display !== 'none' && !el.classList.contains('agotado'));
    if (visibles.length === 0) {
        anunciar('No se encontraron productos para ' + q);
        return;
    }

    const exacto = visibles.find(el =>
        (el.dataset.codigo || '').toLowerCase() === q ||
        (el.dataset.sku || '').toLowerCase() === q
    );
    const objetivo = exacto || (visibles.length === 1 ? visibles[0] : null);

    if (!objetivo) {
        anunciar('Hay varios resultados. Escriba un código de barras exacto o seleccione un producto.');
        return;
    }

    agregarAlCarrito(objetivo);
    inputBusqueda.value = '';
    filtrarProductos();
    inputBusqueda.focus();
}

inputBusqueda.addEventListener('keydown', e => {
    if (e.key === 'Enter') {
        e.preventDefault();
        agregarPrimerResultado();
    }
});

document.addEventListener('keydown', e => {
    if (e.key === 'F2') {
        e.preventDefault();
        enfocarBusqueda();
    } else if (e.key === 'F4') {
        e.preventDefault();
        const efectivo = document.getElementById('efectivoRecibido');
        if (efectivo && !document.getElementById('bloqueEfectivo').classList.contains('d-none')) {
            efectivo.focus();
            efectivo.select();
        }
    }
});

document.querySelectorAll('.prod-card').forEach(card => {
    card.addEventListener('keydown', e => {
        if ((e.key === 'Enter' || e.key === ' ') && !card.classList.contains('agotado')) {
            e.preventDefault();
            agregarAlCarrito(card);
        }
    });
});

actualizarFormaPago();
</script>

