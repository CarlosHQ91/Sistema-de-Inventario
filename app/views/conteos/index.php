<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-clipboard-check me-2 text-success"></i>Toma de Inventario Físico</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/existencias">Inventario</a></li>
                <li class="breadcrumb-item active">Conteos Físicos</li>
            </ol>
        </nav>
    </div>
    <?php if (Auth::hasPermission('inventario', 'crear')): ?>
    <a href="<?= APP_URL ?>/conteo-fisico/crear" class="btn btn-success fw-semibold">
        <i class="fas fa-plus me-1"></i> Iniciar Conteo Físico
    </a>
    <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable" id="tablaConteos">
                <thead class="table-light">
                    <tr>
                        <th>Número</th>
                        <th>Fecha Inicio</th>
                        <th>Almacén</th>
                        <th class="text-center">Progreso Items</th>
                        <th>Usuario</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end" style="width: 100px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($conteos as $c): ?>
                    <?php
                    $badgeEstado = [
                        'borrador'    => 'bg-secondary',
                        'en_progreso' => 'bg-primary',
                        'completado'  => 'bg-info text-dark',
                        'ajustado'    => 'bg-success',
                    ][$c['estado']] ?? 'bg-secondary';
                    $total = (int)$c['total_items'];
                    $contados = (int)$c['items_contados'];
                    $pct = $total > 0 ? round(($contados / $total) * 100) : 0;
                    ?>
                    <tr>
                        <td class="font-monospace fw-bold text-dark"><?= Helper::e($c['numero']) ?></td>
                        <td class="small text-muted"><?= Helper::formatDate($c['created_at'], 'd/m/Y H:i') ?></td>
                        <td>
                            <div class="fw-semibold text-dark small"><?= Helper::e($c['almacen_nombre']) ?></div>
                            <small class="text-muted"><?= Helper::e($c['sucursal_nombre']) ?></small>
                        </td>
                        <td class="text-center" style="min-width: 140px;">
                            <div class="small fw-semibold mb-1"><?= $contados ?> / <?= $total ?> (<?= $pct ?>%)</div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: <?= $pct ?>%"></div>
                            </div>
                        </td>
                        <td class="small"><?= Helper::e($c['creador_nombre'] ?? 'Sistema') ?></td>
                        <td class="text-center">
                            <span class="badge <?= $badgeEstado ?>"><?= ucfirst(Helper::e($c['estado'])) ?></span>
                        </td>
                        <td class="text-end">
                            <a href="<?= APP_URL ?>/conteo-fisico/ver?id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary" title="Abrir Conteo">
                                <i class="fas fa-clipboard-list"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

