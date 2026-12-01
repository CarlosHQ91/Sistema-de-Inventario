<?php
// Vista: roles/index.php
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fas fa-user-shield me-2 text-primary"></i>Roles y Permisos</h1>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nombre del Rol</th>
                        <th>Descripción</th>
                        <th class="text-center">Usuarios Asignados</th>
                        <th class="text-center">Permisos Asignados</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($roles as $r): ?>
                    <tr>
                        <td><?= (int)$r['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($r['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if ((int)$r['id'] === 1): ?>
                                <span class="badge bg-danger ms-1">Super Admin</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($r['descripcion'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center">
                            <span class="badge bg-secondary rounded-pill px-3"><?= (int)$r['total_usuarios'] ?> usuarios</span>
                        </td>
                        <td class="text-center">
                            <?php if ((int)$r['id'] === 1): ?>
                                <span class="badge bg-success rounded-pill px-3">Todos (Super)</span>
                            <?php else: ?>
                                <span class="badge bg-info text-dark rounded-pill px-3"><?= (int)$r['total_permisos'] ?> permisos</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ((int)$r['id'] !== 1): ?>
                            <a href="<?= APP_URL ?>/roles/permisos?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary" title="Configurar Permisos">
                                <i class="fas fa-key me-1"></i> Permisos
                            </a>
                            <?php else: ?>
                            <button class="btn btn-sm btn-outline-secondary" disabled title="Acceso total irrestricto">
                                <i class="fas fa-lock me-1"></i> Fijo
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

