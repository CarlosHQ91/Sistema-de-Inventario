<?php
// Vista: reportes/compras.php
$fechaDesde  = $_GET['fecha_desde']  ?? date('Y-m-01');
$fechaHasta  = $_GET['fecha_hasta']  ?? date('Y-m-d');
$proveedorId = (int)($_GET['proveedor_id'] ?? 0);
?>
<div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
    <div>
        <a href="<?= APP_URL ?>/reportes" class="btn btn-outline-secondary btn-sm me-2">
            <i class="fas fa-arrow-left me-1"></i> Reportes
        </a>
        <h1 class="h3 d-inline-block mb-0"><i class="fas fa-truck-loading me-2 text-info"></i>Compras por Proveedor</h1>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-print me-1"></i> Imprimir / PDF
        </button>
        <a href="<?= APP_URL ?>/ordenes-compra/crear" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i> Nueva Compra
        </a>
    </div>
</div>

<!-- Filtros -->
<div class="card shadow-sm mb-4 d-print-none">
    <div class="card-body py-2">
        <form method="GET" action="<?= APP_URL ?>/reportes/compras" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Fecha Desde</label>
                <input type="date" class="form-control form-control-sm" name="fecha_desde" value="<?= htmlspecialchars($fechaDesde, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Fecha Hasta</label>
                <input type="date" class="form-control form-control-sm" name="fecha_hasta" value="<?= htmlspecialchars($fechaHasta, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">Proveedor</label>
                <select class="form-select form-select-sm" name="proveedor_id">
                    <option value="">Todos los Proveedores</option>
                    <?php foreach ($proveedores as $pr): ?>
                    <option value="<?= (int)$pr['id'] ?>" <?= $proveedorId === (int)$pr['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($pr['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-filter me-1"></i>Filtrar</button>
                <a href="<?= APP_URL ?>/reportes/compras" class="btn btn-outline-secondary btn-sm"><i class="fas fa-undo"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Resumen Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body py-2">
                <small class="text-muted d-block">Total de Órdenes Registradas</small>
                <span class="fs-4 fw-bold text-dark"><?= count($compras) ?> órdenes</span>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body py-2">
                <small class="text-muted d-block">Monto Total Invertido en Compras</small>
                <span class="fs-4 fw-bold text-info"><?= Helper::formatMoney($totales['compras']) ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Tabla Detallada -->
<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaReporteCompras" class="table table-hover table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>N° Orden</th>
                        <th>Fecha</th>
                        <th>Proveedor</th>
                        <th>NIT / Documento</th>
                        <th class="text-center">Ítems</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">Impuesto</th>
                        <th class="text-end">Total</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center d-print-none">Ver</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($compras as $oc): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($oc['numero'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars(date('d/m/Y', strtotime($oc['fecha'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><strong><?= htmlspecialchars($oc['proveedor_nombre'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($oc['proveedor_documento'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center"><?= (int)$oc['total_items'] ?></td>
                        <td class="text-end"><?= Helper::formatMoney($oc['subtotal']) ?></td>
                        <td class="text-end"><?= Helper::formatMoney($oc['impuesto']) ?></td>
                        <td class="text-end fw-bold text-info"><?= Helper::formatMoney($oc['total']) ?></td>
                        <td class="text-center">
                            <?php 
                                $badge = match($oc['estado']) {
                                    'borrador'         => 'bg-secondary',
                                    'enviada'          => 'bg-primary',
                                    'recibida_parcial' => 'bg-warning text-dark',
                                    'recibida'         => 'bg-success',
                                    'cancelada'        => 'bg-danger',
                                    default            => 'bg-info'
                                };
                            ?>
                            <span class="badge <?= $badge ?>"><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $oc['estado'])), ENT_QUOTES, 'UTF-8') ?></span>
                        </td>
                        <td class="text-center d-print-none">
                            <a href="<?= APP_URL ?>/ordenes-compra/ver?id=<?= (int)$oc['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(function() {
    $('#tablaReporteCompras').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        pageLength: 25,
        order: [[1, 'desc']]
    });
});
</script>

