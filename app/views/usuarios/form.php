<?php
// Vista: usuarios/form.php
$esEdicion = !empty($usuario);
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">
        <i class="fas fa-user-<?= $esEdicion ? 'edit' : 'plus' ?> me-2 text-primary"></i>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
    </h1>
    <a href="<?= APP_URL ?>/usuarios" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i> Volver a Usuarios
    </a>
</div>

<div class="card shadow-sm mx-auto" style="max-width: 750px;">
    <div class="card-body">
        <form method="POST" action="<?= APP_URL ?>/usuarios/<?= $esEdicion ? 'editar' : 'crear' ?>">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">
            <?php if ($esEdicion): ?>
            <input type="hidden" name="id" value="<?= (int)$usuario['id'] ?>">
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="nombre" value="<?= htmlspecialchars($usuario['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Apellido <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="apellido" value="<?= htmlspecialchars($usuario['apellido'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nombre de Usuario <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="usuario" value="<?= htmlspecialchars($usuario['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required <?= ($esEdicion && (int)$usuario['id'] === 1) ? 'readonly' : '' ?>>
                    <small class="text-muted">Utilizado para iniciar sesión.</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Correo Electrónico <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($usuario['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Contraseña <?= $esEdicion ? '<small class="text-muted font-normal">(dejar en blanco para no cambiar)</small>' : '<span class="text-danger">*</span>' ?></label>
                    <input type="password" class="form-control" name="password" <?= $esEdicion ? '' : 'required' ?> minlength="6" placeholder="Mínimo 6 caracteres">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Rol del Sistema <span class="text-danger">*</span></label>
                    <select class="form-select" name="rol_id" required <?= ($esEdicion && (int)$usuario['id'] === 1) ? 'disabled' : '' ?>>
                        <?php foreach ($roles as $r): ?>
                        <option value="<?= (int)$r['id'] ?>" <?= (isset($usuario['rol_id']) && (int)$usuario['rol_id'] === (int)$r['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($r['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Sucursal Asignada</label>
                    <select class="form-select" name="sucursal_id">
                        <option value="">Acceso Global / Todas</option>
                        <?php foreach ($sucursales as $s): ?>
                        <option value="<?= (int)$s['id'] ?>" <?= (isset($usuario['sucursal_id']) && (int)$usuario['sucursal_id'] === (int)$s['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Estado</label>
                    <select class="form-select" name="estado" <?= ($esEdicion && (int)$usuario['id'] === 1) ? 'disabled' : '' ?>>
                        <option value="1" <?= (!isset($usuario['estado']) || (int)$usuario['estado'] === 1) ? 'selected' : '' ?>>Activo</option>
                        <option value="0" <?= (isset($usuario['estado']) && (int)$usuario['estado'] === 0) ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="<?= APP_URL ?>/usuarios" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i> <?= $esEdicion ? 'Actualizar Usuario' : 'Registrar Usuario' ?>
                </button>
            </div>
        </form>
    </div>
</div>

