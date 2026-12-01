<?php
// Vista: usuarios/index.php
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fas fa-users-cog me-2 text-primary"></i>Gestión de Usuarios</h1>
    <a href="<?= APP_URL ?>/usuarios/crear" class="btn btn-primary">
        <i class="fas fa-user-plus me-1"></i> Nuevo Usuario
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaUsuarios" class="table table-hover table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Nombre Completo</th>
                        <th>Correo Electrónico</th>
                        <th>Rol</th>
                        <th>Sucursal</th>
                        <th>Estado</th>
                        <th>Último Acceso</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?= (int)$u['id'] ?></td>
                        <td><code><?= htmlspecialchars($u['usuario'], ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td><strong><?= htmlspecialchars($u['nombre'] . ' ' . $u['apellido'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge bg-primary"><?= htmlspecialchars($u['rol_nombre'] ?? 'Sin Rol', ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= htmlspecialchars($u['sucursal_nombre'] ?? 'Todas', ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php if ((int)$u['estado'] === 1): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td><?= !empty($u['ultimo_acceso']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($u['ultimo_acceso'])), ENT_QUOTES, 'UTF-8') : '<span class="text-muted small">Nunca</span>' ?></td>
                        <td class="text-center">
                            <a href="<?= APP_URL ?>/usuarios/editar?id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar">
                                <i class="fas fa-edit"></i>
                            </a>
                            <?php if ((int)$u['id'] !== 1 && (int)$u['id'] !== Auth::id()): ?>
                            <button class="btn btn-sm btn-outline-danger" title="Eliminar"
                                onclick="eliminarUsuario(<?= (int)$u['id'] ?>, '<?= htmlspecialchars(addslashes($u['usuario']), ENT_QUOTES, 'UTF-8') ?>')">
                                <i class="fas fa-trash"></i>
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

<!-- Form oculto de eliminación -->
<form id="formEliminarUsuario" method="POST" action="<?= APP_URL ?>/usuarios/eliminar" style="display:none;">
    <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">
    <input type="hidden" name="id" id="eliminarUsuarioId">
</form>

<script>
function eliminarUsuario(id, usuario) {
    Swal.fire({
        title: '¿Eliminar usuario?',
        text: 'Se dará de baja la cuenta de: ' + usuario,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then(r => {
        if (r.isConfirmed) {
            document.getElementById('eliminarUsuarioId').value = id;
            document.getElementById('formEliminarUsuario').submit();
        }
    });
}

$(function() {
    $('#tablaUsuarios').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        pageLength: 25,
        order: [[0, 'asc']]
    });
});
</script>

