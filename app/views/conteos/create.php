<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-clipboard-check me-2 text-success"></i>Iniciar Conteo Físico</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/conteo-fisico">Conteos</a></li>
                <li class="breadcrumb-item active">Nuevo</li>
            </ol>
        </nav>
    </div>
    <a href="<?= APP_URL ?>/conteo-fisico" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="POST" action="<?= APP_URL ?>/conteo-fisico/crear">
            <?= Csrf::field() ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Almacén a Contar <span class="text-danger">*</span></label>
                    <select name="almacen_id" class="form-select" required>
                        <option value="">-- Seleccionar Almacén --</option>
                        <?php foreach ($almacenes as $a): ?>
                        <option value="<?= (int)$a['id'] ?>"><?= Helper::e($a['sucursal_nombre']) ?> — <?= Helper::e($a['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text small">Se congelará una fotografía del stock del sistema de todos los productos de este almacén para comparar con el conteo físico.</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Observaciones / Notas</label>
                    <input type="text" name="notas" class="form-control" placeholder="Ej: Conteo de fin de mes, auditoría semestral">
                </div>

                <div class="col-12 pt-3 border-top d-flex justify-content-end gap-2">
                    <a href="<?= APP_URL ?>/conteo-fisico" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-success fw-semibold">
                        <i class="fas fa-play me-1"></i> Iniciar Conteo Físico
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

