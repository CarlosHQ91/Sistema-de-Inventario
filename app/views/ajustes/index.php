<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-sliders-h me-2 text-warning"></i>Ajustes de Inventario</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/existencias">Inventario</a></li>
                <li class="breadcrumb-item active">Ajustes</li>
            </ol>
        </nav>
    </div>
    <?php if (Auth::hasPermission('inventario', 'crear')): ?>
    <a href="<?= APP_URL ?>/ajustes-inventario/crear" class="btn btn-warning text-dark fw-semibold">
        <i class="fas fa-plus me-1"></i> Nuevo Ajuste
    </a>
    <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable" id="tablaAjustes">
                <thead class="table-light">
                    <tr>
                        <th>Número</th>
                        <th>Fecha</th>
                        <th>Motivo</th>
                        <th class="text-center">Items</th>
                        <th class="text-center">Total Unidades</th>
                        <th>Usuario Creador</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end" style="width: 100px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ajustes as $aj): ?>
                    <?php
                    $badgeEstado = [
                        'borrador'  => 'bg-secondary',
                        'aprobado'  => 'bg-success',
                        'cancelado' => 'bg-danger',
                    ][$aj['estado']] ?? 'bg-secondary';
                    ?>
                    <tr>
                        <td class="font-monospace fw-bold text-dark"><?= Helper::e($aj['numero']) ?></td>
                        <td class="small text-muted"><?= Helper::formatDate($aj['created_at'], 'd/m/Y H:i') ?></td>
                        <td>
                            <span class="badge bg-light text-dark border text-uppercase small">
                                <?= str_replace('_', ' ', Helper::e($aj['motivo'])) ?>
                            </span>
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark border"><?= (int)$aj['total_items'] ?></span></td>
                        <td class="text-center font-monospace fw-bold"><?= number_format((float)$aj['total_unidades_ajustadas'], 2) ?></td>
                        <td class="small"><?= Helper::e($aj['creador_nombre'] ?? 'Sistema') ?></td>
                        <td class="text-center">
                            <span class="badge <?= $badgeEstado ?>"><?= ucfirst(Helper::e($aj['estado'])) ?></span>
                        </td>
                        <td class="text-end">
                            <a href="<?= APP_URL ?>/ajustes-inventario/ver?id=<?= (int)$aj['id'] ?>" class="btn btn-sm btn-outline-primary" title="Ver Detalle">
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

