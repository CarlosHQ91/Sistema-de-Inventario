<?php
$isEdit = !empty($proveedor);
$action = $isEdit ? APP_URL . '/proveedores/editar' : APP_URL . '/proveedores/crear';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">
            <i class="fas fa-truck me-2 text-warning"></i><?= $isEdit ? 'Editar Proveedor' : 'Nuevo Proveedor' ?>
        </h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/proveedores">Proveedores</a></li>
                <li class="breadcrumb-item active"><?= $isEdit ? 'Editar' : 'Nuevo' ?></li>
            </ol>
        </nav>
    </div>
    <a href="<?= APP_URL ?>/proveedores" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver a Proveedores
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="POST" action="<?= $action ?>" novalidate>
            <?= Csrf::field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= (int)$proveedor['id'] ?>">
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nombre Comercial <span class="text-danger">*</span></label>
                    <input type="text" name="nombre" class="form-control" required
                           value="<?= Helper::e($proveedor['nombre'] ?? '') ?>" placeholder="Ej: Distribuidora Central S.A.">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Razón Social</label>
                    <input type="text" name="razon_social" class="form-control"
                           value="<?= Helper::e($proveedor['razon_social'] ?? '') ?>" placeholder="Nombre legal de la empresa">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">NIT / RIF / RUC</label>
                    <input type="text" name="rif_nit" class="form-control"
                           value="<?= Helper::e($proveedor['rif_nit'] ?? '') ?>" placeholder="Identificación tributaria">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Teléfono</label>
                    <input type="text" name="telefono" class="form-control"
                           value="<?= Helper::e($proveedor['telefono'] ?? '') ?>" placeholder="Ej: +502 5555-5555">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Correo Electrónico</label>
                    <input type="email" name="email" class="form-control"
                           value="<?= Helper::e($proveedor['email'] ?? '') ?>" placeholder="contacto@proveedor.com">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nombre de Contacto / Vendedor</label>
                    <input type="text" name="contacto_nombre" class="form-control"
                           value="<?= Helper::e($proveedor['contacto_nombre'] ?? '') ?>" placeholder="Persona de enlace">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Días de Crédito</label>
                    <input type="number" name="dias_credito" class="form-control" min="0" step="1"
                           value="<?= (int)($proveedor['dias_credito'] ?? 0) ?>" placeholder="0 = Contado">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="1" <?= ((int)($proveedor['estado'] ?? 1) === 1) ? 'selected' : '' ?>>Activo</option>
                        <option value="0" <?= (isset($proveedor['estado']) && (int)$proveedor['estado'] === 0) ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Dirección</label>
                    <textarea name="direccion" class="form-control" rows="2" placeholder="Dirección fiscal o bodega"><?= Helper::e($proveedor['direccion'] ?? '') ?></textarea>
                </div>

                <div class="col-12 pt-3 border-top d-flex justify-content-end gap-2">
                    <a href="<?= APP_URL ?>/proveedores" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-warning text-dark fw-semibold">
                        <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Guardar Cambios' : 'Registrar Proveedor' ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

