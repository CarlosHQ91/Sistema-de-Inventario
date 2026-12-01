<?php
// Vista: clientes/index.php
// Variables: $clientes (array), $pageTitle
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fas fa-users me-2 text-primary"></i><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
    <div>
        <a href="<?= APP_URL ?>/clientes/exportar" class="btn btn-outline-secondary me-2">
            <i class="fas fa-file-csv me-1"></i> Exportar CSV
        </a>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCliente" onclick="abrirModalCrear()">
            <i class="fas fa-plus me-1"></i> Nuevo Cliente
        </button>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaClientes" class="table table-hover table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>NIT / Documento</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th>Lím. Crédito</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clientes as $c): ?>
                    <tr>
                        <td><?= (int)$c['id'] ?></td>
                        <td>
                            <?= htmlspecialchars($c['nombre'] . ' ' . ($c['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            <?php if (!empty($c['razon_social'])): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($c['razon_social'], ENT_QUOTES, 'UTF-8') ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($c['documento'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($c['telefono'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($c['email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-end"><?= Helper::formatMoney($c['limite_credito']) ?></td>
                        <td>
                            <?php if ((int)$c['estado'] === 1): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if (empty($c['es_generico'])): ?>
                            <button class="btn btn-sm btn-outline-primary" title="Editar"
                                onclick="abrirModalEditar(<?= htmlspecialchars(json_encode($c), ENT_QUOTES, 'UTF-8') ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" title="Eliminar"
                                onclick="eliminarCliente(<?= (int)$c['id'] ?>, '<?= htmlspecialchars(addslashes($c['nombre']), ENT_QUOTES, 'UTF-8') ?>')">
                                <i class="fas fa-trash"></i>
                            </button>
                            <?php else: ?>
                            <span class="badge bg-info text-dark">Genérico</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Crear / Editar -->
<div class="modal fade" id="modalCliente" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="formCliente" method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">
            <input type="hidden" name="id" id="clienteId" value="">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalClienteTitulo">Nuevo Cliente</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nombre" id="cliNombre" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Apellido</label>
                            <input type="text" class="form-control" name="apellido" id="cliApellido">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Razón Social</label>
                            <input type="text" class="form-control" name="razon_social" id="cliRazonSocial">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">NIT / Documento</label>
                            <input type="text" class="form-control" name="documento" id="cliDocumento">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Teléfono</label>
                            <input type="text" class="form-control" name="telefono" id="cliTelefono">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" class="form-control" name="email" id="cliEmail">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Dirección</label>
                            <input type="text" class="form-control" name="direccion" id="cliDireccion">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Límite de Crédito</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" name="limite_credito" id="cliLimiteCredito" value="0" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Estado</label>
                            <select class="form-select" name="estado" id="cliEstado">
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Guardar</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Form eliminar (oculto) -->
<form id="formEliminar" method="POST" action="<?= APP_URL ?>/clientes/eliminar" style="display:none">
    <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">
    <input type="hidden" name="id" id="eliminarId">
</form>

<script>
function abrirModalCrear() {
    document.getElementById('modalClienteTitulo').textContent = 'Nuevo Cliente';
    document.getElementById('formCliente').action = '<?= APP_URL ?>/clientes/crear';
    document.getElementById('clienteId').value = '';
    ['Nombre','Apellido','RazonSocial','Documento','Telefono','Email','Direccion'].forEach(f => {
        document.getElementById('cli'+f).value = '';
    });
    document.getElementById('cliLimiteCredito').value = '0';
    document.getElementById('cliEstado').value = '1';
}

function abrirModalEditar(c) {
    document.getElementById('modalClienteTitulo').textContent = 'Editar Cliente';
    document.getElementById('formCliente').action = '<?= APP_URL ?>/clientes/editar';
    document.getElementById('clienteId').value      = c.id;
    document.getElementById('cliNombre').value       = c.nombre || '';
    document.getElementById('cliApellido').value     = c.apellido || '';
    document.getElementById('cliRazonSocial').value  = c.razon_social || '';
    document.getElementById('cliDocumento').value    = c.documento || '';
    document.getElementById('cliTelefono').value     = c.telefono || '';
    document.getElementById('cliEmail').value        = c.email || '';
    document.getElementById('cliDireccion').value    = c.direccion || '';
    document.getElementById('cliLimiteCredito').value = c.limite_credito || '0';
    document.getElementById('cliEstado').value        = c.estado;
    new bootstrap.Modal(document.getElementById('modalCliente')).show();
}

function eliminarCliente(id, nombre) {
    Swal.fire({
        title: '¿Eliminar cliente?',
        text: nombre + ' será eliminado del sistema.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then(r => {
        if (r.isConfirmed) {
            document.getElementById('eliminarId').value = id;
            document.getElementById('formEliminar').submit();
        }
    });
}

$(function() {
    $('#tablaClientes').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        pageLength: 25,
        order: [[1, 'asc']]
    });
});
</script>

