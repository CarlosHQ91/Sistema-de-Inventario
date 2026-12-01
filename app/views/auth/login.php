<?php
// Recoger mensajes flash para SweetAlert2
$flashMessages = Helper::getFlashMessages();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Iniciar Sesión', ENT_QUOTES, 'UTF-8') ?> — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/public/assets/css/app.css" rel="stylesheet">
</head>
<body class="auth-body">

<div class="auth-wrapper d-flex align-items-center justify-content-center min-vh-100">
    <div class="auth-container card shadow-sm border-0 p-4" style="width:100%;max-width:420px">

        <!-- Logo -->
        <div class="text-center mb-4">
            <div class="mb-3">
                <i class="fas fa-box-open fa-3x text-success"></i>
            </div>
            <h1 class="h5 fw-bold text-dark mb-1"><?= APP_NAME ?></h1>
            <p class="text-muted small mb-0">Sistema de control de inventario</p>
        </div>

        <!-- Formulario de login -->
        <form method="POST" action="<?= APP_URL ?>/login" novalidate>
            <?= Csrf::field() ?>

            <div class="mb-3">
                <label for="usuario" class="form-label fw-semibold">
                    <i class="fas fa-user me-1 text-muted"></i> Usuario o Email
                </label>
                <input
                    type="text"
                    class="form-control"
                    id="usuario"
                    name="usuario"
                    autocomplete="username"
                    placeholder="Ingrese su usuario o email"
                    required
                    autofocus
                    value="<?= htmlspecialchars($_POST['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                >
                <div class="invalid-feedback">Por favor ingrese su usuario o email.</div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label fw-semibold">
                    <i class="fas fa-lock me-1 text-muted"></i> Contraseña
                </label>
                <div class="input-group">
                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        placeholder="Ingrese su contraseña"
                        required
                    >
                    <button class="btn btn-outline-secondary" type="button" id="togglePassword" tabindex="-1" title="Mostrar/ocultar contraseña">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
                <div class="invalid-feedback">Por favor ingrese su contraseña.</div>
            </div>

            <div class="d-grid">
                <button type="submit" class="btn btn-success btn-lg fw-semibold">
                    <i class="fas fa-sign-in-alt me-2"></i>Iniciar sesión
                </button>
            </div>
        </form>

        <hr class="my-4">
        <p class="text-center text-muted small mb-0">
            &copy; <?= date('Y') ?> <?= APP_NAME ?> v<?= APP_VERSION ?>
        </p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Validación HTML5 nativa con Bootstrap
(function () {
    'use strict';
    var forms = document.querySelectorAll('form[novalidate]');
    Array.from(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();

// Toggle password visibility
document.getElementById('togglePassword').addEventListener('click', function () {
    var input = document.getElementById('password');
    var icon  = document.getElementById('toggleIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
});

<?php if (!empty($flashMessages)): ?>
// Mostrar mensajes flash con SweetAlert2
(function () {
    var messages = <?= json_encode($flashMessages, JSON_UNESCAPED_UNICODE) ?>;
    messages.forEach(function (msg) {
        var iconMap = { error: 'error', success: 'success', warning: 'warning', info: 'info' };
        Swal.fire({
            icon:              iconMap[msg.type] || 'info',
            title:             msg.type === 'error' ? 'Error' : (msg.type === 'success' ? '¡Éxito!' : 'Aviso'),
            text:              msg.message,
            confirmButtonText: 'Aceptar',
            confirmButtonColor:'#198754',
            timer:             msg.type === 'success' ? 2000 : undefined,
        });
    });
})();
<?php endif; ?>
</script>
</body>
</html>
