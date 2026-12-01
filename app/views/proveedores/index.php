<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-truck me-2 text-warning"></i>Proveedores</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item active">Proveedores</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <?php if (Auth::hasPermission('proveedores', 'exportar')): ?>
        <a href="<?= APP_URL ?>/proveedores/exportar" class="btn btn-outline-secondary">
            <i class="fas fa-file-csv me-1"></i> Exportar CSV
        </a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('proveedores', 'crear')): ?>
        <a href="<?= APP_URL ?>/proveedores/crear" class="btn btn-warning text-dark fw-semibold">
            <i class="fas fa-plus me-1"></i> Nuevo Proveedor
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable" id="tablaProveedores">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Nombre Comercial</th>
                        <th>NIT / RIF</th>
                        <th>Contacto</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th class="text-center">Días Crédito</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end" style="width: 120px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($proveedores as $p): ?>
                    <tr>
                        <td class="text-muted fw-bold"><?= (int)$p['id'] ?></td>
                        <td>
                            <div class="fw-semibold text-dark"><?= Helper::e($p['nombre']) ?></div>
                            <?php if (!empty($p['razon_social'])): ?>
                                <small class="text-muted"><?= Helper::e($p['razon_social']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-light text-secondary border font-monospace"><?= Helper::e($p['rif_nit'] ?? '—') ?></span></td>
                        <td><?= Helper::e($p['contacto_nombre'] ?? '—') ?></td>
                        <td>
                            <?php if (!empty($p['telefono'])): ?>
                                <a href="tel:<?= Helper::e($p['telefono']) ?>" class="text-decoration-none text-dark">
                                    <i class="fas fa-phone-alt me-1 text-muted small"></i><?= Helper::e($p['telefono']) ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($p['email'])): ?>
                                <a href="mailto:<?= Helper::e($p['email']) ?>" class="text-decoration-none text-primary">
                                    <i class="fas fa-envelope me-1 text-muted small"></i><?= Helper::e($p['email']) ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ((int)$p['dias_credito'] > 0): ?>
                                <span class="badge bg-info text-dark"><?= (int)$p['dias_credito'] ?> días</span>
                            <?php else: ?>
                                <span class="badge bg-light text-muted border">Contado</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ((int)$p['estado'] === 1): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <?php if (Auth::hasPermission('proveedores', 'editar')): ?>
                                <a href="<?= APP_URL ?>/proveedores/editar?id=<?= (int)$p['id'] ?>" class="btn btn-outline-primary" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php endif; ?>
                                <?php if (Auth::hasPermission('proveedores', 'eliminar')): ?>
                                <button type="button" class="btn btn-outline-danger btn-delete-prov"
                                        data-id="<?= (int)$p['id'] ?>"
                                        data-nombre="<?= Helper::e($p['nombre']) ?>"
                                        title="Eliminar">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Form oculto para eliminar -->
<form id="formDeleteProveedor" method="POST" action="<?= APP_URL ?>/proveedores/eliminar" style="display:none;">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" id="delete_prov_id">
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-delete-prov').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            const nombre = this.dataset.nombre;
            Swal.fire({
                title: '¿Eliminar proveedor?',
                text: `Se eliminará el proveedor "${nombre}".`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete_prov_id').value = id;
                    document.getElementById('formDeleteProveedor').submit();
                }
            });
        });
    });
});
</script>

