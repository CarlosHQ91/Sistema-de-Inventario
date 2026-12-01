<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-exchange-alt me-2 text-primary"></i>Transferencias entre Almacenes</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/existencias">Inventario</a></li>
                <li class="breadcrumb-item active">Transferencias</li>
            </ol>
        </nav>
    </div>
    <?php if (Auth::hasPermission('inventario', 'crear')): ?>
    <a href="<?= APP_URL ?>/transferencias/crear" class="btn btn-primary fw-semibold">
        <i class="fas fa-plus me-1"></i> Nueva Transferencia
    </a>
    <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable" id="tablaTransferencias">
                <thead class="table-light">
                    <tr>
                        <th>Número</th>
                        <th>Fecha</th>
                        <th>Almacén Origen</th>
                        <th>Almacén Destino</th>
                        <th class="text-center">Items</th>
                        <th class="text-center">Total Unidades</th>
                        <th>Usuario</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end" style="width: 100px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transferencias as $t): ?>
                    <?php
                    $badgeEstado = [
                        'borrador'    => 'bg-secondary',
                        'en_transito' => 'bg-warning text-dark',
                        'recibida'    => 'bg-success',
                        'cancelada'   => 'bg-danger',
                    ][$t['estado']] ?? 'bg-secondary';
                    ?>
                    <tr>
                        <td class="font-monospace fw-bold text-dark"><?= Helper::e($t['numero']) ?></td>
                        <td class="small text-muted"><?= Helper::formatDate($t['created_at'], 'd/m/Y H:i') ?></td>
                        <td>
                            <div class="fw-semibold text-dark small"><?= Helper::e($t['almacen_origen_nombre']) ?></div>
                            <small class="text-muted"><?= Helper::e($t['sucursal_origen_nombre']) ?></small>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark small"><?= Helper::e($t['almacen_destino_nombre']) ?></div>
                            <small class="text-muted"><?= Helper::e($t['sucursal_destino_nombre']) ?></small>
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark border"><?= (int)$t['total_items'] ?></span></td>
                        <td class="text-center font-monospace fw-bold"><?= number_format((float)$t['total_unidades'], 2) ?></td>
                        <td class="small"><?= Helper::e($t['creador_nombre'] ?? 'Sistema') ?></td>
                        <td class="text-center">
                            <span class="badge <?= $badgeEstado ?>"><?= str_replace('_', ' ', ucfirst(Helper::e($t['estado']))) ?></span>
                        </td>
                        <td class="text-end">
                            <a href="<?= APP_URL ?>/transferencias/ver?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-primary" title="Ver Detalle">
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

