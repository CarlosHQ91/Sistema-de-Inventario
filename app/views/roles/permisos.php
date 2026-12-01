<?php
// Vista: roles/permisos.php
// Variables: $rol, $permisosAgrupados, $permisosAsignados
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="<?= APP_URL ?>/roles" class="btn btn-outline-secondary btn-sm me-2">
            <i class="fas fa-arrow-left me-1"></i> Volver a Roles
        </a>
        <h1 class="h3 d-inline-block mb-0"><i class="fas fa-key me-2 text-primary"></i>Permisos: <?= htmlspecialchars($rol['nombre'], ENT_QUOTES, 'UTF-8') ?></h1>
    </div>
</div>

<form method="POST" action="<?= APP_URL ?>/roles/guardar-permisos">
    <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">
    <input type="hidden" name="rol_id" value="<?= (int)$rol['id'] ?>">

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Matriz de Acceso por Módulo</span>
            <div>
                <button type="button" class="btn btn-sm btn-outline-secondary me-1" onclick="toggleTodos(true)">Marcar Todos</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleTodos(false)">Desmarcar Todos</button>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <?php foreach ($permisosAgrupados as $modulo => $listaPermisos): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="border rounded p-3 h-100 bg-light bg-opacity-25">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                            <strong class="text-uppercase text-primary small">
                                <i class="fas fa-folder me-1"></i> <?= htmlspecialchars($modulo, ENT_QUOTES, 'UTF-8') ?>
                            </strong>
                            <button type="button" class="btn btn-link p-0 text-decoration-none small text-muted" onclick="toggleModulo('mod_<?= htmlspecialchars($modulo, ENT_QUOTES, 'UTF-8') ?>')">
                                Invertir
                            </button>
                        </div>
                        <?php foreach ($listaPermisos as $p): ?>
                        <?php $asignado = in_array((int)$p['id'], $permisosAsignados, true); ?>
                        <div class="form-check mb-1">
                            <input class="form-check-input perm-check mod_<?= htmlspecialchars($modulo, ENT_QUOTES, 'UTF-8') ?>"
                                   type="checkbox"
                                   name="permisos[]"
                                   value="<?= (int)$p['id'] ?>"
                                   id="p_<?= (int)$p['id'] ?>"
                                   <?= $asignado ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="p_<?= (int)$p['id'] ?>" title="<?= htmlspecialchars($p['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                <strong><?= htmlspecialchars($p['accion'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if (!empty($p['descripcion'])): ?>
                                    <span class="text-muted d-block" style="font-size: 0.72rem;"><?= htmlspecialchars($p['descripcion'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card-footer bg-white border-top text-end py-3">
            <a href="<?= APP_URL ?>/roles" class="btn btn-secondary me-2">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-1"></i> Guardar Permisos
            </button>
        </div>
    </div>
</form>

<script>
function toggleTodos(estado) {
    document.querySelectorAll('.perm-check').forEach(cb => cb.checked = estado);
}
function toggleModulo(className) {
    document.querySelectorAll('.' + className).forEach(cb => cb.checked = !cb.checked);
}
</script>

