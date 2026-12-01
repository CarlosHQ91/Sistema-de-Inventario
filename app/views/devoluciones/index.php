<?php
// Vista: devoluciones/index.php
// Variables: $devoluciones (array), $filters (array)
$fechaDesde = $filters['fecha_desde'] ?? date('Y-m-01');
$fechaHasta = $filters['fecha_hasta'] ?? date('Y-m-d');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fas fa-undo me-2 text-warning"></i>Devoluciones de Clientes</h1>
</div>

<!-- Filtros -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" action="<?= APP_URL ?>/devoluciones" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Desde</label>
                <input type="date" class="form-control form-control-sm" name="fecha_desde" value="<?= htmlspecialchars($fechaDesde, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Hasta</label>
                <input type="date" class="form-control form-control-sm" name="fecha_hasta" value="<?= htmlspecialchars($fechaHasta, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-2 d-flex gap-1 align-items-end">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search me-1"></i>Filtrar</button>
                <a href="<?= APP_URL ?>/devoluciones" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaDevoluciones" class="table table-hover table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Número</th>
                        <th>Fecha</th>
                        <th>Venta Origen</th>
                        <th>Cliente</th>
                        <th>Artículos</th>
                        <th class="text-end">Total Dev.</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($devoluciones as $d): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($d['numero'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($d['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <a href="<?= APP_URL ?>/ventas/ver?id=<?= (int)$d['venta_id'] ?>">
                                <?= htmlspecialchars($d['venta_numero'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </td>
                        <td><?= htmlspecialchars($d['cliente_nombre'] . ' ' . ($d['cliente_apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center"><?= (int)$d['total_items'] ?></td>
                        <td class="text-end fw-semibold"><?= Helper::formatMoney($d['total']) ?></td>
                        <td class="text-center">
                            <?php if ($d['estado'] === 'completada'): ?>
                                <span class="badge bg-success">Completada</span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><?= htmlspecialchars($d['estado'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <a href="<?= APP_URL ?>/devoluciones/ver?id=<?= (int)$d['id'] ?>" class="btn btn-sm btn-outline-primary">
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
    $('#tablaDevoluciones').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        pageLength: 25,
        order: [[0, 'desc']]
    });
});
</script>

