<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-trademark me-2 text-primary"></i>Marcas</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item active">Marcas</li>
            </ol>
        </nav>
    </div>
    <?php if (Auth::hasPermission('marcas', 'crear')): ?>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCreateMarca">
        <i class="fas fa-plus me-1"></i> Nueva Marca
    </button>
    <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable" id="tablaMarcas">
                <thead class="table-light">
                    <tr>
                        <th style="width: 60px;">#</th>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th class="text-center">Productos</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end" style="width: 120px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($marcas as $m): ?>
                    <tr>
                        <td class="text-muted fw-bold"><?= (int)$m['id'] ?></td>
                        <td class="fw-semibold text-dark"><?= Helper::e($m['nombre']) ?></td>
                        <td class="text-muted small"><?= Helper::e($m['descripcion'] ?? '—') ?></td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border"><?= (int)$m['total_productos'] ?></span>
                        </td>
                        <td class="text-center">
                            <?php if ((int)$m['estado'] === 1): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <?php if (Auth::hasPermission('marcas', 'editar')): ?>
                                <button type="button" class="btn btn-outline-primary btn-edit-marca"
                                        data-id="<?= (int)$m['id'] ?>"
                                        data-nombre="<?= Helper::e($m['nombre']) ?>"
                                        data-descripcion="<?= Helper::e($m['descripcion'] ?? '') ?>"
                                        data-estado="<?= (int)$m['estado'] ?>"
                                        title="Editar">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php endif; ?>
                                <?php if (Auth::hasPermission('marcas', 'eliminar')): ?>
                                <button type="button" class="btn btn-outline-danger btn-delete-marca"
                                        data-id="<?= (int)$m['id'] ?>"
                                        data-nombre="<?= Helper::e($m['nombre']) ?>"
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

<!-- Modal Crear -->
<div class="modal fade" id="modalCreateMarca" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= APP_URL ?>/marcas/crear" class="modal-content">
            <?= Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-tag me-2 text-primary"></i>Nueva Marca</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" name="nombre" class="form-control" required placeholder="Ej: Nestlé, Coca-Cola, Bimbo">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Descripción</label>
                    <textarea name="descripcion" class="form-control" rows="2" placeholder="Detalles opcionales"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal fade" id="modalEditMarca" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= APP_URL ?>/marcas/editar" class="modal-content">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" id="edit_marca_id">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2 text-primary"></i>Editar Marca</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" name="nombre" id="edit_marca_nombre" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Descripción</label>
                    <textarea name="descripcion" id="edit_marca_descripcion" class="form-control" rows="2"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Estado</label>
                    <select name="estado" id="edit_marca_estado" class="form-select">
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Actualizar</button>
            </div>
        </form>
    </div>
</div>

<!-- Form oculto para eliminar -->
<form id="formDeleteMarca" method="POST" action="<?= APP_URL ?>/marcas/eliminar" style="display:none;">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" id="delete_marca_id">
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-edit-marca').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('edit_marca_id').value = this.dataset.id;
            document.getElementById('edit_marca_nombre').value = this.dataset.nombre;
            document.getElementById('edit_marca_descripcion').value = this.dataset.descripcion;
            document.getElementById('edit_marca_estado').value = this.dataset.estado;
            new bootstrap.Modal(document.getElementById('modalEditMarca')).show();
        });
    });

    document.querySelectorAll('.btn-delete-marca').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            const nombre = this.dataset.nombre;
            Swal.fire({
                title: '¿Eliminar marca?',
                text: `Se eliminará la marca "${nombre}". Esta acción no se puede deshacer.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete_marca_id').value = id;
                    document.getElementById('formDeleteMarca').submit();
                }
            });
        });
    });
});
</script>

