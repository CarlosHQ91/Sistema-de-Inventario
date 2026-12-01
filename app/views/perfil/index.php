<?php
// Vista: perfil/index.php
// Variables: $usuario, $sucursal
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fas fa-id-card me-2 text-primary"></i>Mi Perfil</h1>
    <a href="<?= APP_URL ?>/dashboard" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i> Volver al Panel
    </a>
</div>

<div class="card shadow-sm mx-auto" style="max-width: 750px;">
    <div class="card-body">
        <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center"
                 style="width:64px;height:64px;font-size:1.5rem;">
                <?= htmlspecialchars(strtoupper(substr($usuario['nombre'], 0, 1) . substr($usuario['apellido'], 0, 1)), ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div>
                <h5 class="mb-0"><?= htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido'], ENT_QUOTES, 'UTF-8') ?></h5>
                <small class="text-muted">
                    <?= htmlspecialchars($usuario['rol_nombre'] ?? 'Sin rol', ENT_QUOTES, 'UTF-8') ?>
                    <?= $sucursal ? ' — ' . htmlspecialchars($sucursal['nombre'], ENT_QUOTES, 'UTF-8') : '' ?>
                </small>
            </div>
        </div>

        <form method="POST" action="<?= APP_URL ?>/perfil">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="nombre"
                           value="<?= htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Apellido <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="apellido"
                           value="<?= htmlspecialchars($usuario['apellido'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nombre de Usuario <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="usuario"
                           value="<?= htmlspecialchars($usuario['usuario'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Correo Electrónico <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" name="email"
                           value="<?= htmlspecialchars($usuario['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        Nueva Contraseña <small class="text-muted">(dejar en blanco para no cambiar)</small>
                    </label>
                    <input type="password" class="form-control" name="password" minlength="6"
                           autocomplete="new-password" placeholder="Mínimo 6 caracteres">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="<?= APP_URL ?>/dashboard" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i> Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>
