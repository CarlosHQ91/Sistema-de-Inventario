<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Acceso', ENT_QUOTES, 'UTF-8') ?> — <?= APP_NAME ?></title>

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- CSS propio -->
    <link href="<?= APP_URL ?>/public/assets/css/app.css" rel="stylesheet">
</head>
<body class="auth-body">

<div class="auth-wrapper d-flex align-items-center justify-content-center min-vh-100">
    <div class="auth-container">
        <!-- Logo / Cabecera -->
        <div class="auth-header text-center mb-4">
            <div class="auth-logo mb-3">
                <i class="fas fa-box-open fa-3x text-success"></i>
            </div>
            <h1 class="auth-title h4 fw-bold text-dark"><?= APP_NAME ?></h1>
            <p class="text-muted small">Sistema de control de inventario</p>
        </div>

        <!-- Contenido de la vista de autenticación -->
        <?php
        $viewFile = APP_PATH . '/views/' . (defined('AUTH_VIEW_FILE') ? AUTH_VIEW_FILE : 'auth/login.php');
        if (file_exists($viewFile)) {
            require $viewFile;
        }
        ?>
    </div>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= APP_URL ?>/public/assets/js/app.js"></script>
</body>
</html>
