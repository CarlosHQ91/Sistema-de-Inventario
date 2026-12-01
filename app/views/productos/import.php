<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-file-import me-2 text-primary"></i>Importación Masiva de Productos</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/productos">Productos</a></li>
                <li class="breadcrumb-item active">Importar</li>
            </ol>
        </nav>
    </div>
    <a href="<?= APP_URL ?>/productos" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver al Catálogo
    </a>
</div>

<?php if (!empty($_SESSION['import_errors'])): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <h6 class="fw-bold"><i class="fas fa-exclamation-triangle me-2"></i>Observaciones durante la importación:</h6>
        <ul class="mb-0 small">
            <?php foreach ($_SESSION['import_errors'] as $err): ?>
                <li><?= Helper::e($err) ?></li>
            <?php endforeach; unset($_SESSION['import_errors']); ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="card-title fw-bold mb-0 text-dark"><i class="fas fa-upload me-2 text-success"></i>Cargar Archivo CSV</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= APP_URL ?>/productos/importar" enctype="multipart/form-data">
                    <?= Csrf::field() ?>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Seleccionar archivo CSV <span class="text-danger">*</span></label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv,text/csv" required>
                        <div class="form-text small">Codificación recomendada: UTF-8. Separador: coma (<code>,</code>).</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="fas fa-file-upload me-2"></i> Procesar Importación
                        </button>
                        <a href="<?= APP_URL ?>/productos" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm bg-light">
            <div class="card-body p-4">
                <h6 class="fw-bold text-dark mb-3"><i class="fas fa-info-circle me-2 text-info"></i>Instrucciones de Importación</h6>
                <ol class="small text-muted ps-3 mb-3">
                    <li class="mb-2">Descargue la plantilla base para asegurar el orden de las columnas.</li>
                    <li class="mb-2"><strong>Campos obligatorios:</strong> Nombre del producto. Si el SKU se deja vacío, el sistema lo generará automáticamente.</li>
                    <li class="mb-2">Categoría y Unidad deben coincidir con las existentes en el sistema (ej. Abarrotes, kg, und).</li>
                    <li class="mb-2">Use punto decimal para precios y costos (ej. <code>12.50</code>).</li>
                </ol>

                <div class="d-grid">
                    <a href="<?= APP_URL ?>/productos/plantilla-csv" class="btn btn-outline-success">
                        <i class="fas fa-download me-2"></i> Descargar Plantilla CSV
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

