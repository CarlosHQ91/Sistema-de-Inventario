<?php
class Router {
    private array $routes = [];

    public function __construct() {
        $this->registerRoutes();
    }

    private function registerRoutes(): void {
        // Auth
        $this->routes['GET']['/login']     = ['AuthController', 'login'];
        $this->routes['POST']['/login']    = ['AuthController', 'login'];
        $this->routes['POST']['/logout']   = ['AuthController', 'logout'];

        // Perfil del usuario autenticado
        $this->routes['GET']['/perfil']    = ['PerfilController', 'index'];
        $this->routes['POST']['/perfil']   = ['PerfilController', 'update'];

        // Dashboard
        $this->routes['GET']['/']          = ['DashboardController', 'index'];
        $this->routes['GET']['/dashboard'] = ['DashboardController', 'index'];

        // Categorías
        $this->routes['GET']['/categorias']          = ['CategoriaController', 'index'];
        $this->routes['POST']['/categorias/crear']   = ['CategoriaController', 'store'];
        $this->routes['POST']['/categorias/editar']  = ['CategoriaController', 'update'];
        $this->routes['POST']['/categorias/eliminar']= ['CategoriaController', 'delete'];

        // Marcas
        $this->routes['GET']['/marcas']          = ['MarcaController', 'index'];
        $this->routes['POST']['/marcas/crear']   = ['MarcaController', 'store'];
        $this->routes['POST']['/marcas/editar']  = ['MarcaController', 'update'];
        $this->routes['POST']['/marcas/eliminar']= ['MarcaController', 'delete'];

        // Proveedores
        $this->routes['GET']['/proveedores']          = ['ProveedorController', 'index'];
        $this->routes['GET']['/proveedores/crear']    = ['ProveedorController', 'create'];
        $this->routes['POST']['/proveedores/crear']   = ['ProveedorController', 'store'];
        $this->routes['GET']['/proveedores/editar']   = ['ProveedorController', 'edit'];
        $this->routes['POST']['/proveedores/editar']  = ['ProveedorController', 'update'];
        $this->routes['POST']['/proveedores/eliminar']= ['ProveedorController', 'delete'];
        $this->routes['GET']['/proveedores/exportar'] = ['ProveedorController', 'export'];

        // Productos
        $this->routes['GET']['/productos']              = ['ProductoController', 'index'];
        $this->routes['GET']['/productos/crear']        = ['ProductoController', 'create'];
        $this->routes['POST']['/productos/crear']       = ['ProductoController', 'store'];
        $this->routes['GET']['/productos/detalle']      = ['ProductoController', 'show'];
        $this->routes['GET']['/productos/editar']       = ['ProductoController', 'edit'];
        $this->routes['POST']['/productos/editar']      = ['ProductoController', 'update'];
        $this->routes['POST']['/productos/eliminar']    = ['ProductoController', 'delete'];
        $this->routes['GET']['/productos/etiquetas']    = ['ProductoController', 'barcode'];
        $this->routes['GET']['/productos/exportar']     = ['ProductoController', 'export'];
        $this->routes['GET']['/productos/importar']     = ['ProductoController', 'importView'];
        $this->routes['POST']['/productos/importar']    = ['ProductoController', 'importProcess'];
        $this->routes['GET']['/productos/plantilla-csv']= ['ProductoController', 'template'];

        // Inventario & Kardex
        $this->routes['GET']['/existencias']         = ['InventarioController', 'existencias'];
        $this->routes['GET']['/existencias/exportar']= ['InventarioController', 'exportarExistencias'];
        $this->routes['GET']['/kardex']              = ['InventarioController', 'kardex'];
        $this->routes['GET']['/kardex/exportar']     = ['InventarioController', 'exportarKardex'];

        // Ajustes de Inventario
        $this->routes['GET']['/ajustes-inventario']          = ['AjusteInventarioController', 'index'];
        $this->routes['GET']['/ajustes-inventario/crear']    = ['AjusteInventarioController', 'create'];
        $this->routes['POST']['/ajustes-inventario/crear']   = ['AjusteInventarioController', 'store'];
        $this->routes['GET']['/ajustes-inventario/ver']      = ['AjusteInventarioController', 'show'];
        $this->routes['POST']['/ajustes-inventario/aprobar'] = ['AjusteInventarioController', 'approve'];
        $this->routes['POST']['/ajustes-inventario/cancelar']= ['AjusteInventarioController', 'cancel'];

        // Transferencias
        $this->routes['GET']['/transferencias']          = ['TransferenciaController', 'index'];
        $this->routes['GET']['/transferencias/crear']    = ['TransferenciaController', 'create'];
        $this->routes['POST']['/transferencias/crear']   = ['TransferenciaController', 'store'];
        $this->routes['GET']['/transferencias/ver']      = ['TransferenciaController', 'show'];
        $this->routes['POST']['/transferencias/despachar']= ['TransferenciaController', 'dispatch'];
        $this->routes['POST']['/transferencias/recibir'] = ['TransferenciaController', 'receive'];
        $this->routes['POST']['/transferencias/cancelar']= ['TransferenciaController', 'cancel'];

        // Conteo Físico
        $this->routes['GET']['/conteo-fisico']         = ['ConteoFisicoController', 'index'];
        $this->routes['GET']['/conteo-fisico/crear']   = ['ConteoFisicoController', 'create'];
        $this->routes['POST']['/conteo-fisico/crear']  = ['ConteoFisicoController', 'store'];
        $this->routes['GET']['/conteo-fisico/ver']     = ['ConteoFisicoController', 'show'];
        $this->routes['POST']['/conteo-fisico/guardar']= ['ConteoFisicoController', 'saveCounts'];
        $this->routes['POST']['/conteo-fisico/ajustar']= ['ConteoFisicoController', 'applyAdjustment'];

        // Compras (Órdenes de Compra)
        $this->routes['GET']['/ordenes-compra']             = ['CompraController', 'index'];
        $this->routes['GET']['/ordenes-compra/crear']       = ['CompraController', 'create'];
        $this->routes['POST']['/ordenes-compra/crear']      = ['CompraController', 'store'];
        $this->routes['GET']['/ordenes-compra/ver']         = ['CompraController', 'show'];
        $this->routes['POST']['/ordenes-compra/enviar']     = ['CompraController', 'send'];
        $this->routes['POST']['/ordenes-compra/cancelar']   = ['CompraController', 'cancel'];
        $this->routes['GET']['/ordenes-compra/exportar']    = ['CompraController', 'export'];
        $this->routes['GET']['/compras/historial-precios']  = ['CompraController', 'priceHistory'];

        // Recepciones de Mercadería
        $this->routes['GET']['/recepciones']          = ['RecepcionController', 'index'];
        $this->routes['GET']['/recepciones/crear']    = ['RecepcionController', 'create'];
        $this->routes['POST']['/recepciones/crear']   = ['RecepcionController', 'store'];
        $this->routes['GET']['/recepciones/ver']      = ['RecepcionController', 'show'];
        $this->routes['GET']['/recepciones/exportar'] = ['RecepcionController', 'export'];

        // ── FASE 5: Clientes ──────────────────────────────────────────────────
        $this->routes['GET']['/clientes']              = ['ClienteController', 'index'];
        $this->routes['GET']['/clientes/crear']        = ['ClienteController', 'create'];
        $this->routes['POST']['/clientes/crear']       = ['ClienteController', 'store'];
        $this->routes['GET']['/clientes/editar']       = ['ClienteController', 'edit'];
        $this->routes['POST']['/clientes/editar']      = ['ClienteController', 'update'];
        $this->routes['POST']['/clientes/eliminar']    = ['ClienteController', 'delete'];
        $this->routes['GET']['/clientes/exportar']     = ['ClienteController', 'export'];

        // ── FASE 5: Cajas y Turnos ────────────────────────────────────────────
        $this->routes['GET']['/cajas']                 = ['CajaController', 'index'];
        $this->routes['GET']['/cajas/ver']             = ['CajaController', 'show'];
        $this->routes['GET']['/cajas/exportar']        = ['CajaController', 'export'];
        $this->routes['POST']['/cajas/abrir']          = ['CajaController', 'openProcess'];
        $this->routes['POST']['/cajas/cerrar']         = ['CajaController', 'closeProcess'];
        $this->routes['POST']['/cajas/movimiento']     = ['CajaController', 'movement'];
        $this->routes['POST']['/cajas/revisar']        = ['CajaController', 'review'];
        $this->routes['POST']['/cajas/reabrir']        = ['CajaController', 'reopen'];

        // ── FASE 5: POS ───────────────────────────────────────────────────────
        $this->routes['GET']['/pos']                   = ['PosController', 'index'];
        $this->routes['POST']['/pos/procesar']         = ['PosController', 'process'];
        $this->routes['GET']['/pos/buscar-producto']   = ['PosController', 'searchProduct'];

        // ── FASE 5: Ventas ────────────────────────────────────────────────────
        $this->routes['GET']['/ventas']                = ['VentaController', 'index'];
        $this->routes['GET']['/ventas/ver']            = ['VentaController', 'show'];
        $this->routes['GET']['/ventas/comprobante']    = ['VentaController', 'receipt'];
        $this->routes['POST']['/ventas/anular']        = ['VentaController', 'void'];
        $this->routes['GET']['/ventas/exportar']       = ['VentaController', 'export'];

        // ── FASE 5: Devoluciones ──────────────────────────────────────────────
        $this->routes['GET']['/devoluciones']          = ['DevolucionController', 'index'];
        $this->routes['GET']['/devoluciones/crear']    = ['DevolucionController', 'create'];
        $this->routes['POST']['/devoluciones/crear']   = ['DevolucionController', 'store'];
        $this->routes['GET']['/devoluciones/ver']      = ['DevolucionController', 'show'];

        // ── FASE 6: Reportes y Analítica ─────────────────────────────────────
        $this->routes['GET']['/reportes']                     = ['ReporteController', 'index'];
        $this->routes['GET']['/reportes/ventas']              = ['ReporteController', 'ventas'];
        $this->routes['GET']['/reportes/exportar-ventas']     = ['ReporteController', 'exportarVentas'];
        $this->routes['GET']['/reportes/valorizado']          = ['ReporteController', 'valorizado'];
        $this->routes['GET']['/reportes/exportar-valorizado'] = ['ReporteController', 'exportarValorizado'];
        $this->routes['GET']['/reportes/stock-bajo']          = ['ReporteController', 'stockBajo'];
        $this->routes['GET']['/reportes/vencimientos']        = ['ReporteController', 'vencimientos'];
        $this->routes['GET']['/reportes/exportar-vencimientos']= ['ReporteController', 'exportarVencimientos'];
        $this->routes['GET']['/reportes/rotacion']            = ['ReporteController', 'rotacion'];
        $this->routes['GET']['/reportes/compras']             = ['ReporteController', 'compras'];

        // ── FASE 7: Usuarios y Seguridad ──────────────────────────────────────
        $this->routes['GET']['/usuarios']                     = ['UsuarioController', 'index'];
        $this->routes['GET']['/usuarios/crear']               = ['UsuarioController', 'create'];
        $this->routes['POST']['/usuarios/crear']              = ['UsuarioController', 'store'];
        $this->routes['GET']['/usuarios/editar']              = ['UsuarioController', 'edit'];
        $this->routes['POST']['/usuarios/editar']             = ['UsuarioController', 'update'];
        $this->routes['POST']['/usuarios/eliminar']           = ['UsuarioController', 'delete'];

        // ── FASE 7: Roles y Permisos ──────────────────────────────────────────
        $this->routes['GET']['/roles']                        = ['RolController', 'index'];
        $this->routes['GET']['/roles/permisos']               = ['RolController', 'permisos'];
        $this->routes['POST']['/roles/guardar-permisos']      = ['RolController', 'updatePermisos'];

        // ── FASE 7: Configuración, Respaldo y Bitácora ────────────────────────
        $this->routes['GET']['/configuracion']                = ['ConfiguracionController', 'index'];
        $this->routes['POST']['/configuracion/guardar']       = ['ConfiguracionController', 'update'];
        $this->routes['GET']['/configuracion/respaldo']       = ['ConfiguracionController', 'backup'];
        $this->routes['GET']['/configuracion/bitacora']       = ['ConfiguracionController', 'bitacora'];
    }

    public function dispatch(): void {
        $method  = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri     = $_SERVER['REQUEST_URI'] ?? '/';

        // Quitar query string
        $uri = strtok($uri, '?');

        // Quitar el base path del APP_URL
        $basePath = parse_url(APP_URL, PHP_URL_PATH);
        if ($basePath && strpos($uri, $basePath) === 0) {
            $uri = substr($uri, strlen($basePath));
        }

        // Quitar /public si fue accedido directamente en la URL
        if (strpos($uri, '/public') === 0) {
            $uri = substr($uri, 7);
        }

        // Normalizar: asegurar que empiece con /
        $uri = '/' . ltrim($uri, '/');
        // Quitar trailing slash excepto en la raíz
        if ($uri !== '/') {
            $uri = rtrim($uri, '/');
        }

        // Buscar ruta exacta
        if (isset($this->routes[$method][$uri])) {
            [$controllerName, $action] = $this->routes[$method][$uri];
            $controller = new $controllerName();
            $controller->$action();
            return;
        }

        // Buscar ruta con parámetros dinámicos (ej. /productos/42)
        foreach ($this->routes[$method] ?? [] as $pattern => $handler) {
            $regex = preg_replace('/\{[a-z_]+\}/', '([^/]+)', $pattern);
            $regex = '#^' . $regex . '$#';
            if (preg_match($regex, $uri, $matches)) {
                array_shift($matches);
                [$controllerName, $action] = $handler;
                $controller = new $controllerName();
                call_user_func_array([$controller, $action], $matches);
                return;
            }
        }

        // 404
        http_response_code(404);
        $controller = new ErrorController();
        $controller->notFound();
    }

    /**
     * Registra una ruta GET.
     */
    public function get(string $path, array $handler): void {
        $this->routes['GET'][$path] = $handler;
    }

    /**
     * Registra una ruta POST.
     */
    public function post(string $path, array $handler): void {
        $this->routes['POST'][$path] = $handler;
    }
}
