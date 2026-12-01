<?php
// Vista: reportes/index.php - Hub de reportes
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fas fa-chart-pie me-2 text-primary"></i>Centro de Reportes y Analítica</h1>
</div>

<div class="row g-4">
    <!-- Ventas y Rentabilidad -->
    <div class="col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-0 hover-shadow transition">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-3 p-3 bg-primary bg-opacity-10 text-primary me-3">
                        <i class="fas fa-chart-line fa-2x"></i>
                    </div>
                    <div>
                        <h5 class="card-title mb-0">Ventas y Rentabilidad</h5>
                        <small class="text-muted">Utilidad bruta y facturación</small>
                    </div>
                </div>
                <p class="card-text text-muted small">
                    Análisis detallado de ventas por período, con cálculo automático de costo de mercadería vendida y utilidad bruta por producto, categoría y vendedor.
                </p>
            </div>
            <div class="card-footer bg-white border-0 pt-0">
                <a href="<?= APP_URL ?>/reportes/ventas" class="btn btn-outline-primary w-100">
                    <i class="fas fa-arrow-right me-1"></i> Abrir Reporte
                </a>
            </div>
        </div>
    </div>

    <!-- Inventario Valorizado -->
    <div class="col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-0 hover-shadow transition">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-3 p-3 bg-success bg-opacity-10 text-success me-3">
                        <i class="fas fa-warehouse fa-2x"></i>
                    </div>
                    <div>
                        <h5 class="card-title mb-0">Inventario Valorizado</h5>
                        <small class="text-muted">Costo vs Precio de Venta</small>
                    </div>
                </div>
                <p class="card-text text-muted small">
                    Valor total del stock físico evaluado al costo promedio ponderado y al precio de venta sugerido, mostrando el margen potencial por almacén y categoría.
                </p>
            </div>
            <div class="card-footer bg-white border-0 pt-0">
                <a href="<?= APP_URL ?>/reportes/valorizado" class="btn btn-outline-success w-100">
                    <i class="fas fa-arrow-right me-1"></i> Abrir Reporte
                </a>
            </div>
        </div>
    </div>

    <!-- Alertas de Stock Bajo -->
    <div class="col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-0 hover-shadow transition">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-3 p-3 bg-warning bg-opacity-10 text-warning me-3">
                        <i class="fas fa-exclamation-triangle fa-2x"></i>
                    </div>
                    <div>
                        <h5 class="card-title mb-0">Stock Bajo y Reorden</h5>
                        <small class="text-muted">Reposición y alertas críticas</small>
                    </div>
                </div>
                <p class="card-text text-muted small">
                    Productos que han alcanzado o cruzado su umbral de stock mínimo o punto de reorden, con datos de contacto directo de sus proveedores habituales.
                </p>
            </div>
            <div class="card-footer bg-white border-0 pt-0">
                <a href="<?= APP_URL ?>/reportes/stock-bajo" class="btn btn-outline-warning w-100">
                    <i class="fas fa-arrow-right me-1"></i> Abrir Reporte
                </a>
            </div>
        </div>
    </div>

    <!-- Alertas de Vencimiento -->
    <div class="col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-0 hover-shadow transition">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-3 p-3 bg-danger bg-opacity-10 text-danger me-3">
                        <i class="fas fa-calendar-times fa-2x"></i>
                    </div>
                    <div>
                        <h5 class="card-title mb-0">Vencimiento de Lotes</h5>
                        <small class="text-muted">Perecederos y caducidad</small>
                    </div>
                </div>
                <p class="card-text text-muted small">
                    Lotes con existencia que ya vencieron o que están próximos a vencer, con su valor en riesgo, ubicación, proveedor y acceso directo para registrar la merma.
                </p>
            </div>
            <div class="card-footer bg-white border-0 pt-0">
                <a href="<?= APP_URL ?>/reportes/vencimientos" class="btn btn-outline-danger w-100">
                    <i class="fas fa-arrow-right me-1"></i> Abrir Reporte
                </a>
            </div>
        </div>
    </div>

    <!-- Rotación e Inventario Muerto -->
    <div class="col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-0 hover-shadow transition">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-3 p-3 bg-danger bg-opacity-10 text-danger me-3">
                        <i class="fas fa-hourglass-end fa-2x"></i>
                    </div>
                    <div>
                        <h5 class="card-title mb-0">Rotación y Análisis ABC</h5>
                        <small class="text-muted">Inventario inactivo y pareto</small>
                    </div>
                </div>
                <p class="card-text text-muted small">
                    Detección de capital inmovilizado en artículos sin rotación reciente (30, 60 o 90 días) y clasificación ABC (Pareto) de los artículos más representativos.
                </p>
            </div>
            <div class="card-footer bg-white border-0 pt-0">
                <a href="<?= APP_URL ?>/reportes/rotacion" class="btn btn-outline-danger w-100">
                    <i class="fas fa-arrow-right me-1"></i> Abrir Reporte
                </a>
            </div>
        </div>
    </div>

    <!-- Compras por Proveedor -->
    <div class="col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-0 hover-shadow transition">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-3 p-3 bg-info bg-opacity-10 text-info me-3">
                        <i class="fas fa-truck-loading fa-2x"></i>
                    </div>
                    <div>
                        <h5 class="card-title mb-0">Compras por Proveedor</h5>
                        <small class="text-muted">Gastos de abastecimiento</small>
                    </div>
                </div>
                <p class="card-text text-muted small">
                    Historial consolidado de adquisiciones y órdenes de compra por proveedor, volumen de dinero invertido e historial de recepciones.
                </p>
            </div>
            <div class="card-footer bg-white border-0 pt-0">
                <a href="<?= APP_URL ?>/reportes/compras" class="btn btn-outline-info w-100">
                    <i class="fas fa-arrow-right me-1"></i> Abrir Reporte
                </a>
            </div>
        </div>
    </div>

    <!-- Kardex Integral -->
    <div class="col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-0 hover-shadow transition">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-3 p-3 bg-secondary bg-opacity-10 text-secondary me-3">
                        <i class="fas fa-clipboard-list fa-2x"></i>
                    </div>
                    <div>
                        <h5 class="card-title mb-0">Kardex de Movimientos</h5>
                        <small class="text-muted">Trazabilidad física y fiscal</small>
                    </div>
                </div>
                <p class="card-text text-muted small">
                    Auditoría cronológica y valorizada de entradas, salidas y traspasos entre bodegas con saldo inicial y final continuo según normativa contable.
                </p>
            </div>
            <div class="card-footer bg-white border-0 pt-0">
                <a href="<?= APP_URL ?>/kardex" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-arrow-right me-1"></i> Ir al Kardex
                </a>
            </div>
        </div>
    </div>
</div>

