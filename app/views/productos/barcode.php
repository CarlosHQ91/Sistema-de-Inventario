<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-barcode me-2 text-dark"></i>Generador de Etiquetas</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/productos">Productos</a></li>
                <li class="breadcrumb-item active">Etiquetas</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-success" onclick="window.print();">
            <i class="fas fa-print me-1"></i> Imprimir Etiquetas
        </button>
        <a href="<?= APP_URL ?>/productos" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Volver
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4 no-print">
    <div class="card-body p-3">
        <div class="row g-3 align-items-center">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Cantidad de etiquetas:</label>
                <input type="number" id="labelCount" class="form-control form-control-sm" value="12" min="1" max="100">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Mostrar precio:</label>
                <select id="showPrice" class="form-select form-select-sm">
                    <option value="1">Sí, mostrar precio</option>
                    <option value="0">No, solo código y nombre</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Nombre empresa:</label>
                <input type="text" id="companyName" class="form-control form-control-sm" value="<?= APP_NAME ?>">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="button" class="btn btn-primary btn-sm w-100" id="btnUpdateLabels">
                    <i class="fas fa-sync-alt me-1"></i> Actualizar Vista Previa
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Contenedor imprimible de etiquetas -->
<div id="labelsContainer" class="d-flex flex-wrap gap-3 justify-content-start p-3 bg-light rounded border">
</div>

<!-- JsBarcode CDN -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>

<style>
@media print {
    body {
        background: #fff !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .no-print, .sidebar, .navbar, .breadcrumb, footer {
        display: none !important;
    }
    .main-content {
        margin: 0 !important;
        padding: 0 !important;
    }
    #labelsContainer {
        border: none !important;
        background: transparent !important;
        padding: 0 !important;
        gap: 8px !important;
    }
    .barcode-label {
        page-break-inside: avoid;
        border: 1px dashed #ccc !important;
    }
}

.barcode-label {
    width: 200px;
    padding: 10px;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    text-align: center;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.barcode-company {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    color: #6c757d;
    margin-bottom: 2px;
}
.barcode-title {
    font-size: 12px;
    font-weight: 600;
    color: #212529;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 4px;
}
.barcode-price {
    font-size: 14px;
    font-weight: 800;
    color: #198754;
    margin-top: 2px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const codeValue = <?= json_encode($producto['codigo_barras'] ?: $producto['sku']) ?>;
    const prodName  = <?= json_encode($producto['nombre']) ?>;
    const prodPrice = <?= json_encode(Helper::formatMoney((float)$producto['precio_venta'])) ?>;

    function renderLabels() {
        const count = parseInt(document.getElementById('labelCount').value) || 1;
        const showPrice = document.getElementById('showPrice').value === '1';
        const company = document.getElementById('companyName').value;
        const container = document.getElementById('labelsContainer');
        container.innerHTML = '';

        for (let i = 0; i < count; i++) {
            const label = document.createElement('div');
            label.className = 'barcode-label';

            const compDiv = document.createElement('div');
            compDiv.className = 'barcode-company';
            compDiv.textContent = company;

            const titleDiv = document.createElement('div');
            titleDiv.className = 'barcode-title';
            titleDiv.textContent = prodName;

            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svg.id = 'barcode_' + i;

            label.appendChild(compDiv);
            label.appendChild(titleDiv);
            label.appendChild(svg);

            if (showPrice) {
                const priceDiv = document.createElement('div');
                priceDiv.className = 'barcode-price';
                priceDiv.textContent = prodPrice;
                label.appendChild(priceDiv);
            }

            container.appendChild(label);

            JsBarcode(svg, codeValue, {
                format: "CODE128",
                width: 1.5,
                height: 38,
                displayValue: true,
                fontSize: 10,
                margin: 0
            });
        }
    }

    document.getElementById('btnUpdateLabels').addEventListener('click', renderLabels);
    renderLabels();
});
</script>

