<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Sistema de Inventario', ENT_QUOTES, 'UTF-8') ?> — <?= APP_NAME ?></title>

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- CSS propio -->
    <link href="<?= APP_URL ?>/public/assets/css/app.css" rel="stylesheet">
</head>
<body>

<!-- Sidebar -->
<nav id="sidebar" class="sidebar">
    <div class="sidebar-header">
        <a href="<?= APP_URL ?>/dashboard" class="sidebar-brand">
            <i class="fas fa-box-open me-2"></i>
            <span><?= APP_NAME ?></span>
        </a>
    </div>

    <ul class="sidebar-menu list-unstyled">
        <!-- Dashboard -->
        <?php if (Auth::hasPermission('dashboard', 'ver')): ?>
        <li>
            <a href="<?= APP_URL ?>/dashboard" class="sidebar-link <?= (strpos($_SERVER['REQUEST_URI'] ?? '', '/dashboard') !== false) ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <?php endif; ?>

        <!-- Catálogo -->
        <?php if (Auth::hasPermission('productos', 'ver') || Auth::hasPermission('categorias', 'ver') || Auth::hasPermission('proveedores', 'ver')): ?>
        <li class="sidebar-section">Catálogo</li>
        <?php endif; ?>

        <?php if (Auth::hasPermission('productos', 'ver')): ?>
        <li>
            <a href="<?= APP_URL ?>/productos" class="sidebar-link">
                <i class="fas fa-tags"></i>
                <span>Productos</span>
            </a>
        </li>
        <?php endif; ?>
        <?php if (Auth::hasPermission('categorias', 'ver')): ?>
        <li>
            <a href="<?= APP_URL ?>/categorias" class="sidebar-link">
                <i class="fas fa-sitemap"></i>
                <span>Categorías</span>
            </a>
        </li>
        <li>
            <a href="<?= APP_URL ?>/marcas" class="sidebar-link">
                <i class="fas fa-trademark"></i>
                <span>Marcas</span>
            </a>
        </li>
        <?php endif; ?>
        <?php if (Auth::hasPermission('proveedores', 'ver')): ?>
        <li>
            <a href="<?= APP_URL ?>/proveedores" class="sidebar-link">
                <i class="fas fa-truck"></i>
                <span>Proveedores</span>
            </a>
        </li>
        <?php endif; ?>

        <!-- Inventario -->
        <?php if (Auth::hasPermission('inventario', 'ver')): ?>
        <li class="sidebar-section">Inventario</li>
        <li>
            <a href="<?= APP_URL ?>/existencias" class="sidebar-link">
                <i class="fas fa-warehouse"></i>
                <span>Existencias</span>
            </a>
        </li>
        <li>
            <a href="<?= APP_URL ?>/kardex" class="sidebar-link">
                <i class="fas fa-history"></i>
                <span>Kardex</span>
            </a>
        </li>
        <li>
            <a href="<?= APP_URL ?>/ajustes-inventario" class="sidebar-link">
                <i class="fas fa-sliders-h"></i>
                <span>Ajustes</span>
            </a>
        </li>
        <li>
            <a href="<?= APP_URL ?>/transferencias" class="sidebar-link">
                <i class="fas fa-exchange-alt"></i>
                <span>Transferencias</span>
            </a>
        </li>
        <li>
            <a href="<?= APP_URL ?>/conteo-fisico" class="sidebar-link">
                <i class="fas fa-clipboard-check"></i>
                <span>Conteo Físico</span>
            </a>
        </li>
        <?php endif; ?>

        <!-- Compras -->
        <?php if (Auth::hasPermission('compras', 'ver')): ?>
        <li class="sidebar-section">Compras</li>
        <li>
            <a href="<?= APP_URL ?>/ordenes-compra" class="sidebar-link">
                <i class="fas fa-shopping-cart"></i>
                <span>Órdenes de Compra</span>
            </a>
        </li>
        <li>
            <a href="<?= APP_URL ?>/recepciones" class="sidebar-link">
                <i class="fas fa-dolly"></i>
                <span>Recepción</span>
            </a>
        </li>
        <?php endif; ?>

        <!-- Ventas -->
        <?php if (Auth::hasPermission('ventas', 'ver')): ?>
        <li class="sidebar-section">Ventas</li>
        <li>
            <a href="<?= APP_URL ?>/pos" class="sidebar-link">
                <i class="fas fa-cash-register"></i>
                <span>Punto de Venta</span>
            </a>
        </li>
        <li>
            <a href="<?= APP_URL ?>/ventas" class="sidebar-link">
                <i class="fas fa-receipt"></i>
                <span>Historial de Ventas</span>
            </a>
        </li>
        <li>
            <a href="<?= APP_URL ?>/devoluciones" class="sidebar-link">
                <i class="fas fa-undo-alt"></i>
                <span>Devoluciones</span>
            </a>
        </li>
        <li>
            <a href="<?= APP_URL ?>/cajas" class="sidebar-link">
                <i class="fas fa-cash-register"></i>
                <span>Cajas</span>
            </a>
        </li>
        <?php endif; ?>

        <!-- Clientes -->
        <?php if (Auth::hasPermission('clientes', 'ver')): ?>
        <li class="sidebar-section">Clientes</li>
        <li>
            <a href="<?= APP_URL ?>/clientes" class="sidebar-link">
                <i class="fas fa-users"></i>
                <span>Clientes</span>
            </a>
        </li>
        <?php endif; ?>

        <!-- Reportes -->
        <?php if (Auth::hasPermission('reportes', 'ver')): ?>
        <li class="sidebar-section">Reportes</li>
        <li>
            <a href="<?= APP_URL ?>/reportes" class="sidebar-link">
                <i class="fas fa-chart-bar"></i>
                <span>Reportes</span>
            </a>
        </li>
        <li>
            <a href="<?= APP_URL ?>/reportes/vencimientos" class="sidebar-link">
                <i class="fas fa-calendar-times"></i>
                <span>Vencimientos</span>
            </a>
        </li>
        <?php endif; ?>

        <!-- Configuración -->
        <?php if (Auth::hasPermission('configuracion', 'ver')): ?>
        <li class="sidebar-section">Sistema</li>
        <li>
            <a href="<?= APP_URL ?>/configuracion" class="sidebar-link">
                <i class="fas fa-cog"></i>
                <span>Configuración</span>
            </a>
        </li>
        <?php endif; ?>
        <?php if (Auth::hasPermission('usuarios', 'ver')): ?>
        <li>
            <a href="<?= APP_URL ?>/usuarios" class="sidebar-link">
                <i class="fas fa-user-cog"></i>
                <span>Usuarios</span>
            </a>
        </li>
        <li>
            <a href="<?= APP_URL ?>/roles" class="sidebar-link">
                <i class="fas fa-user-shield"></i>
                <span>Roles y Permisos</span>
            </a>
        </li>
        <?php endif; ?>
    </ul>
</nav>
<!-- /Sidebar -->

<!-- Contenido principal -->
<div class="main-content" id="mainContent">

    <!-- Navbar superior -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm px-3">
        <button class="btn btn-sm btn-outline-secondary me-3" id="sidebarToggle" type="button">
            <i class="fas fa-bars"></i>
        </button>

        <span class="navbar-text fw-semibold text-muted me-auto">
            <?= htmlspecialchars($pageTitle ?? '', ENT_QUOTES, 'UTF-8') ?>
        </span>

        <div class="d-flex align-items-center gap-3">
            <div class="dropdown">
                <button class="btn btn-sm btn-light dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-user-circle fa-lg text-secondary"></i>
                    <span class="d-none d-md-inline">
                        <?= htmlspecialchars((Auth::user()['nombre'] ?? '') . ' ' . (Auth::user()['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <small class="badge bg-success"><?= htmlspecialchars(Auth::user()['rol_nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><span class="dropdown-item-text text-muted small"><?= htmlspecialchars(Auth::user()['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= APP_URL ?>/perfil"><i class="fas fa-id-card me-2"></i>Mi perfil</a></li>
                    <li>
                        <form method="POST" action="<?= APP_URL ?>/logout" class="m-0">
                            <?= Csrf::field() ?>
                            <button type="submit" class="dropdown-item text-danger"><i class="fas fa-sign-out-alt me-2"></i>Cerrar sesión</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <!-- /Navbar -->

    <!-- Flash messages -->
    <div class="container-fluid px-4 mt-3" id="flashContainer">
        <?php foreach (Helper::getFlashMessages() as $flash): ?>
            <?php
                $bsClass = match($flash['type']) {
                    'success' => 'success',
                    'error'   => 'danger',
                    'warning' => 'warning',
                    default   => 'info',
                };
            ?>
            <div class="alert alert-<?= $bsClass ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Contenido de la vista -->
    <div class="container-fluid px-4 py-3">
        <?php
        // Incluir la vista específica del controlador
        // El controlador debe definir $view antes de incluir este layout
        if (!empty($view) && file_exists(APP_PATH . '/views/' . $view)) {
            require APP_PATH . '/views/' . $view;
        }
        ?>
    </div>

    <!-- Footer -->
    <footer class="main-footer text-muted text-center py-3 mt-auto border-top">
        <small><?= APP_NAME ?> v<?= APP_VERSION ?> &copy; <?= date('Y') ?></small>
    </footer>
</div>
<!-- /Contenido principal -->

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= APP_URL ?>/public/assets/js/app.js"></script>
<script>
    const APP_URL         = <?= json_encode(APP_URL) ?>;
    const CSRF_TOKEN      = <?= json_encode(Csrf::generateToken()) ?>;
    const CURRENCY_SYMBOL = <?= json_encode(CURRENCY_SYMBOL) ?>;
</script>
</body>
</html>
