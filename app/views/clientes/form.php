<?php
// Vista: clientes/form.php
// Variables: $cliente (array|null), $pageTitle
$esEdicion = !empty($cliente);
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">
        <i class="fas fa-user-<?= $esEdicion ? 'edit' : 'plus' ?> me-2 text-primary"></i>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
    </h1>
    <a href="<?= APP_URL ?>/clientes" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </a>
</div>

<div class="card shadow-sm mx-auto" style="max-width: 700px;">
    <div class="card-body">
        <form method="POST" action="<?= APP_URL ?>/clientes/<?= $esEdicion ? 'editar' : 'crear' ?>">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">
            <?php if ($esEdicion): ?>
            <input type="hidden" name="id" value="<?= (int)$cliente['id'] ?>">
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="nombre" value="<?= htmlspecialchars($cliente['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Apellido</label>
                    <input type="text" class="form-control" name="apellido" value="<?= htmlspecialchars($cliente['apellido'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Razón Social</label>
                    <input type="text" class="form-control" name="razon_social" value="<?= htmlspecialchars($cliente['razon_social'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">NIT / Documento</label>
                    <input type="text" class="form-control" name="documento" value="<?= htmlspecialchars($cliente['documento'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Teléfono</label>
                    <input type="tel" class="form-control" name="telefono" value="<?= htmlspecialchars($cliente['telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Email</label>
                    <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($cliente['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Dirección</label>
                    <input type="text" class="form-control" name="direccion" value="<?= htmlspecialchars($cliente['direccion'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Límite de Crédito</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" class="form-control" name="limite_credito" value="<?= htmlspecialchars($cliente['limite_credito'] ?? '0', ENT_QUOTES, 'UTF-8') ?>" min="0" step="0.01">
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Estado</label>
                    <select class="form-select" name="estado">
                        <option value="1" <?= !isset($cliente['estado']) || (int)$cliente['estado'] === 1 ? 'selected' : '' ?>>Activo</option>
                        <option value="0" <?= isset($cliente['estado']) && (int)$cliente['estado'] === 0 ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="<?= APP_URL ?>/clientes" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i> <?= $esEdicion ? 'Actualizar' : 'Registrar' ?>
                </button>
            </div>
        </form>
    </div>
</div>

