<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-sitemap me-2 text-success"></i>Categorías</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item active">Categorías</li>
            </ol>
        </nav>
    </div>
    <?php if (Auth::hasPermission('categorias', 'crear')): ?>
    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalCreateCategoria">
        <i class="fas fa-plus me-1"></i> Nueva Categoría
    </button>
    <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable" id="tablaCategorias">
                <thead class="table-light">
                    <tr>
                        <th style="width: 60px;">#</th>
                        <th>Nombre</th>
                        <th>Categoría Padre</th>
                        <th>Descripción</th>
                        <th class="text-center">Productos</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end" style="width: 120px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categorias as $cat): ?>
                    <tr>
                        <td class="text-muted fw-bold"><?= (int)$cat['id'] ?></td>
                        <td class="fw-semibold text-dark"><?= Helper::e($cat['nombre']) ?></td>
                        <td>
                            <?php if (!empty($cat['padre_nombre'])): ?>
                                <span class="badge bg-secondary"><i class="fas fa-level-up-alt me-1"></i><?= Helper::e($cat['padre_nombre']) ?></span>
                            <?php else: ?>
                                <span class="text-muted small">Principal</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted small"><?= Helper::e($cat['descripcion'] ?? '—') ?></td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border"><?= (int)$cat['total_productos'] ?></span>
                        </td>
                        <td class="text-center">
                            <?php if ((int)$cat['estado'] === 1): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <?php if (Auth::hasPermission('categorias', 'editar')): ?>
                                <button type="button" class="btn btn-outline-primary btn-edit-cat"
                                        data-id="<?= (int)$cat['id'] ?>"
                                        data-nombre="<?= Helper::e($cat['nombre']) ?>"
                                        data-descripcion="<?= Helper::e($cat['descripcion'] ?? '') ?>"
                                        data-padre="<?= (int)($cat['padre_id'] ?? 0) ?>"
                                        data-estado="<?= (int)$cat['estado'] ?>"
                                        title="Editar">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php endif; ?>
                                <?php if (Auth::hasPermission('categorias', 'eliminar')): ?>
                                <button type="button" class="btn btn-outline-danger btn-delete-cat"
                                        data-id="<?= (int)$cat['id'] ?>"
                                        data-nombre="<?= Helper::e($cat['nombre']) ?>"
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
<div class="modal fade" id="modalCreateCategoria" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= APP_URL ?>/categorias/crear" class="modal-content">
            <?= Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-folder-plus me-2 text-success"></i>Nueva Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" name="nombre" class="form-control" required placeholder="Ej: Abarrotes, Bebidas, Lácteos">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Categoría Padre (Opcional)</label>
                    <select name="padre_id" class="form-select">
                        <option value="">-- Ninguna (Categoría Principal) --</option>
                        <?php foreach ($activas as $act): ?>
                        <option value="<?= (int)$act['id'] ?>"><?= Helper::e($act['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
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
                <button type="submit" class="btn btn-success"><i class="fas fa-save me-1"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal fade" id="modalEditCategoria" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= APP_URL ?>/categorias/editar" class="modal-content">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" id="edit_cat_id">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2 text-primary"></i>Editar Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" name="nombre" id="edit_cat_nombre" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Categoría Padre</label>
                    <select name="padre_id" id="edit_cat_padre_id" class="form-select">
                        <option value="">-- Ninguna (Categoría Principal) --</option>
                        <?php foreach ($activas as $act): ?>
                        <option value="<?= (int)$act['id'] ?>"><?= Helper::e($act['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Descripción</label>
                    <textarea name="descripcion" id="edit_cat_descripcion" class="form-control" rows="2"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Estado</label>
                    <select name="estado" id="edit_cat_estado" class="form-select">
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
<form id="formDeleteCategoria" method="POST" action="<?= APP_URL ?>/categorias/eliminar" style="display:none;">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" id="delete_cat_id">
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Modal edición
    document.querySelectorAll('.btn-edit-cat').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('edit_cat_id').value = this.dataset.id;
            document.getElementById('edit_cat_nombre').value = this.dataset.nombre;
            document.getElementById('edit_cat_descripcion').value = this.dataset.descripcion;
            document.getElementById('edit_cat_padre_id').value = this.dataset.padre || '';
            document.getElementById('edit_cat_estado').value = this.dataset.estado;
            new bootstrap.Modal(document.getElementById('modalEditCategoria')).show();
        });
    });

    // Confirmación eliminación
    document.querySelectorAll('.btn-delete-cat').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            const nombre = this.dataset.nombre;
            Swal.fire({
                title: '¿Eliminar categoría?',
                text: `Se eliminará la categoría "${nombre}". Esta acción no se puede deshacer.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete_cat_id').value = id;
                    document.getElementById('formDeleteCategoria').submit();
                }
            });
        });
    });
});
</script>

