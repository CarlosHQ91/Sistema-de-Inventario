<?php
// Vista: ventas/index.php
// Variables: $ventas (array), $clientes (array), $filters (array)
$fechaDesde = $filters['fecha_desde'] ?? date('Y-m-01');
$fechaHasta = $filters['fecha_hasta'] ?? date('Y-m-d');
$clienteId  = $filters['cliente_id']  ?? '';
$estado     = $filters['estado']      ?? '';
$search     = $filters['search']      ?? '';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fas fa-receipt me-2 text-primary"></i>Historial de Ventas</h1>
    <a href="<?= APP_URL ?>/ventas/exportar?<?= http_build_query($filters) ?>" class="btn btn-outline-secondary">
        <i class="fas fa-file-csv me-1"></i> Exportar CSV
    </a>
</div>

<!-- Filtros -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" action="<?= APP_URL ?>/ventas" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small mb-1">Desde</label>
                <input type="date" class="form-control form-control-sm" name="fecha_desde" value="<?= htmlspecialchars($fechaDesde, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Hasta</label>
                <input type="date" class="form-control form-control-sm" name="fecha_hasta" value="<?= htmlspecialchars($fechaHasta, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Cliente</label>
                <select class="form-select form-select-sm" name="cliente_id">
                    <option value="">Todos</option>
                    <?php foreach ($clientes as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (string)$clienteId === (string)$c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nombre'] . ' ' . ($c['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Estado</label>
                <select class="form-select form-select-sm" name="estado">
                    <option value="">Todos</option>
                    <option value="completada" <?= $estado === 'completada' ? 'selected' : '' ?>>Completada</option>
                    <option value="anulada"    <?= $estado === 'anulada'    ? 'selected' : '' ?>>Anulada</option>
                    <option value="pendiente"  <?= $estado === 'pendiente'  ? 'selected' : '' ?>>Pendiente</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Buscar</label>
                <input type="text" class="form-control form-control-sm" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="N° venta, cliente...">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-search"></i></button>
                <a href="<?= APP_URL ?>/ventas" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Tabla -->
<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaVentas" class="table table-hover table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Número</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">Descuento</th>
                        <th class="text-end">IVA incl.</th>
                        <th class="text-end">Total</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ventas as $v): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($v['numero'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($v['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($v['cliente_nombre'] . ' ' . ($v['cliente_apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-end"><?= Helper::formatMoney((float)$v['total'] + (float)$v['descuento']) ?></td>
                        <td class="text-end text-danger"><?= Helper::formatMoney($v['descuento']) ?></td>
                        <td class="text-end"><?= Helper::formatMoney($v['impuesto']) ?></td>
                        <td class="text-end fw-bold"><?= Helper::formatMoney($v['total']) ?></td>
                        <td class="text-center">
                            <?php if ($v['estado'] === 'completada'): ?>
                                <span class="badge bg-success">Completada</span>
                            <?php elseif ($v['estado'] === 'anulada'): ?>
                                <span class="badge bg-danger">Anulada</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Pendiente</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <a href="<?= APP_URL ?>/ventas/ver?id=<?= (int)$v['id'] ?>" class="btn btn-sm btn-outline-primary" title="Ver detalle">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="<?= APP_URL ?>/ventas/comprobante?id=<?= (int)$v['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Imprimir comprobante">
                                <i class="fas fa-print"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-secondary fw-bold">
                        <td colspan="6" class="text-end">Total del período:</td>
                        <td class="text-end"><?= Helper::formatMoney(array_sum(array_column(array_filter($ventas, fn($v) => $v['estado'] === 'completada'), 'total'))) ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
$(function() {
    $('#tablaVentas').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        pageLength: 25,
        order: [[0, 'desc']],
        searching: false // ya tenemos filtros en el server
    });
});
</script>

