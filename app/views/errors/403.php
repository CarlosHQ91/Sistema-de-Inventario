<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Acceso denegado | <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/public/assets/css/app.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
<div class="text-center px-3">
    <div class="mb-4">
        <i class="fas fa-ban fa-5x text-danger"></i>
    </div>
    <h1 class="display-1 fw-bold text-danger">403</h1>
    <h2 class="h4 fw-semibold mb-3">Acceso denegado</h2>
    <p class="text-muted mb-4">
        No tienes permiso para acceder a esta sección.<br>
        Contacta al administrador si crees que esto es un error.
    </p>
    <a href="<?= APP_URL ?>/dashboard" class="btn btn-success btn-lg me-2">
        <i class="fas fa-home me-2"></i>Ir al inicio
    </a>
    <a href="javascript:history.back()" class="btn btn-outline-secondary btn-lg">
        <i class="fas fa-arrow-left me-2"></i>Volver
    </a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
