-- =============================================================================
-- Sistema de Inventario - Abarrotes / Minisuper
-- seed.sql — Datos iniciales Fase 1
-- Generado: 2026-11-13
-- =============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

USE inventario;

-- =============================================================================
-- 1. ROLES
-- =============================================================================
INSERT INTO `roles` (`id`, `nombre`, `descripcion`, `estado`) VALUES
(1, 'Administrador', 'Acceso total al sistema',              1),
(2, 'Gerente',       'Gestión general sin borrado crítico',  1),
(3, 'Vendedor',      'Punto de venta y atención al cliente', 1),
(4, 'Almacenista',   'Gestión de inventario y recepciones',  1);

-- =============================================================================
-- 2. PERMISOS
--    Módulos: dashboard, productos, categorias, marcas, proveedores, compras,
--             ventas, inventario, clientes, reportes, configuracion, usuarios
--    Acciones: ver, crear, editar, eliminar, exportar
--    Excepciones:
--      dashboard → solo 'ver'
--      usuarios  → sin 'exportar'
-- =============================================================================
INSERT IGNORE INTO `permisos` (`modulo`, `accion`, `descripcion`) VALUES
-- dashboard
('dashboard',     'ver',      'Ver panel principal'),
-- productos
('productos',     'ver',      'Ver productos'),
('productos',     'crear',    'Crear productos'),
('productos',     'editar',   'Editar productos'),
('productos',     'eliminar', 'Eliminar productos'),
('productos',     'exportar', 'Exportar productos'),
-- categorias
('categorias',    'ver',      'Ver categorías'),
('categorias',    'crear',    'Crear categorías'),
('categorias',    'editar',   'Editar categorías'),
('categorias',    'eliminar', 'Eliminar categorías'),
('categorias',    'exportar', 'Exportar categorías'),
-- marcas
('marcas',        'ver',      'Ver marcas'),
('marcas',        'crear',    'Crear marcas'),
('marcas',        'editar',   'Editar marcas'),
('marcas',        'eliminar', 'Eliminar marcas'),
('marcas',        'exportar', 'Exportar marcas'),
-- proveedores
('proveedores',   'ver',      'Ver proveedores'),
('proveedores',   'crear',    'Crear proveedores'),
('proveedores',   'editar',   'Editar proveedores'),
('proveedores',   'eliminar', 'Eliminar proveedores'),
('proveedores',   'exportar', 'Exportar proveedores'),
-- compras
('compras',       'ver',      'Ver compras y órdenes'),
('compras',       'crear',    'Crear órdenes y recepciones'),
('compras',       'editar',   'Editar compras'),
('compras',       'eliminar', 'Eliminar compras'),
('compras',       'exportar', 'Exportar compras'),
-- ventas
('ventas',        'ver',      'Ver ventas'),
('ventas',        'crear',    'Crear ventas'),
('ventas',        'editar',   'Editar ventas'),
('ventas',        'eliminar', 'Anular ventas'),
('ventas',        'exportar', 'Exportar ventas'),
-- cajas
('cajas',         'ver',        'Ver cajas y turnos'),
('cajas',         'crear',      'Abrir turnos de caja'),
('cajas',         'cerrar',     'Cerrar y arquear turnos'),
('cajas',         'movimiento', 'Registrar ingresos, retiros y gastos de caja'),
('cajas',         'autorizar',  'Aprobar, rechazar o reabrir cierres de caja'),
('cajas',         'exportar',   'Exportar historial de cajas'),
-- inventario
('inventario',    'ver',      'Ver inventario y existencias'),
('inventario',    'crear',    'Crear movimientos/ajustes'),
('inventario',    'editar',   'Editar ajustes'),
('inventario',    'eliminar', 'Eliminar ajustes'),
('inventario',    'exportar', 'Exportar inventario'),
-- clientes
('clientes',      'ver',      'Ver clientes'),
('clientes',      'crear',    'Crear clientes'),
('clientes',      'editar',   'Editar clientes'),
('clientes',      'eliminar', 'Eliminar clientes'),
('clientes',      'exportar', 'Exportar clientes'),
-- reportes
('reportes',      'ver',      'Ver reportes'),
('reportes',      'crear',    'Crear reportes personalizados'),
('reportes',      'editar',   'Editar reportes'),
('reportes',      'eliminar', 'Eliminar reportes'),
('reportes',      'exportar', 'Exportar reportes'),
-- configuracion
('configuracion', 'ver',      'Ver configuración'),
('configuracion', 'crear',    'Crear configuraciones'),
('configuracion', 'editar',   'Editar configuración'),
('configuracion', 'eliminar', 'Eliminar configuraciones'),
('configuracion', 'exportar', 'Exportar configuración'),
-- usuarios (sin exportar)
('usuarios',      'ver',      'Ver usuarios'),
('usuarios',      'crear',    'Crear usuarios'),
('usuarios',      'editar',   'Editar usuarios'),
('usuarios',      'eliminar', 'Eliminar usuarios');

-- =============================================================================
-- 3. ROL_PERMISO
-- =============================================================================

-- ---- Administrador (id=1): TODOS los permisos ----
INSERT IGNORE INTO `rol_permiso` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos`;

-- ---- Gerente (id=2):
--      ver+crear+editar+exportar en casi todos los módulos
--      SIN eliminar usuarios, SIN nada en configuracion excepto ver ----
INSERT IGNORE INTO `rol_permiso` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos`
WHERE (`modulo` IN ('dashboard','productos','categorias','marcas','proveedores',
                    'compras','ventas','cajas','inventario','clientes','reportes')
       AND `accion` IN ('ver','crear','editar','exportar'))
   OR (`modulo` = 'usuarios'    AND `accion` IN ('ver','crear','editar'))
   OR (`modulo` = 'cajas')
   OR (`modulo` = 'configuracion' AND `accion` = 'ver');

-- ---- Vendedor (id=3):
--      ver+crear en ventas y clientes
--      ver en productos, inventario, dashboard ----
INSERT IGNORE INTO `rol_permiso` (`rol_id`, `permiso_id`)
SELECT 3, id FROM `permisos`
WHERE (`modulo` IN ('ventas','clientes') AND `accion` IN ('ver','crear'))
   OR (`modulo` = 'cajas' AND `accion` IN ('ver','crear','cerrar','movimiento'))
   OR (`modulo` IN ('productos','inventario','dashboard','marcas') AND `accion` = 'ver');

-- ---- Almacenista (id=4):
--      ver+crear+editar en inventario y productos
--      ver en compras, dashboard ----
INSERT IGNORE INTO `rol_permiso` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos`
WHERE (`modulo` IN ('inventario','productos','marcas') AND `accion` IN ('ver','crear','editar'))
   OR (`modulo` IN ('compras','dashboard')    AND `accion` = 'ver');

-- =============================================================================
-- 4. SUCURSAL
-- =============================================================================
INSERT INTO `sucursales` (`id`, `nombre`, `direccion`, `telefono`, `email`, `estado`) VALUES
(1, 'Sucursal Principal', 'Av. Central #100, San José', '2200-0001', 'sucursal@mitienda.com', 1);

-- =============================================================================
-- 5. ALMACÉN
-- =============================================================================
INSERT INTO `almacenes` (`id`, `nombre`, `sucursal_id`, `descripcion`, `estado`) VALUES
(1, 'Almacén Principal', 1, 'Bodega general de la sucursal principal', 1);

-- =============================================================================
-- 6. USUARIO ADMINISTRADOR
--    password: 'admin' (bcrypt $2y$10$...)
-- =============================================================================
INSERT INTO `usuarios`
  (`nombre`, `apellido`, `email`, `usuario`, `password`, `rol_id`, `sucursal_id`, `estado`)
VALUES
  ('Administrador', 'Sistema', 'admin@mitienda.com', 'admin',
   '$2y$10$g4W32Z0vMR1abvZ7To03euoTlpPTX/HXnZHY/yWD.kapVfsFRMQcC',
   1, 1, 1);

-- =============================================================================
-- 7. CONFIGURACIÓN DEL SISTEMA
-- =============================================================================
INSERT INTO `configuracion` (`clave`, `valor`, `descripcion`) VALUES
('empresa_nombre',       'Mi Tienda',                     'Nombre de la empresa'),
('empresa_direccion',    'Dirección de la tienda',         'Dirección física'),
('moneda',               'USD',                            'Código ISO de moneda'),
('moneda_simbolo',       '$',                              'Símbolo de moneda'),
('impuesto_porcentaje',  '13',                             'Porcentaje de IVA'),
('formato_ticket',       '80mm',                           'Ancho de impresora térmica'),
('stock_negativo',       '0',                              '1=permitir stock negativo, 0=no permitir'),
('metodo_valoracion',    'promedio_ponderado',             'Método de valoración de inventario'),
('correo_alertas',       '',                               'Correo para alertas del sistema'),
('caja_diferencia_tolerada', '1.00',                        'Diferencia máxima permitida en caja antes de requerir revisión'),
('caja_requiere_supervisor', '1',                           '1=requerir supervisor cuando la diferencia supere la tolerancia, 0=no'),
('version_sistema',      '1.0.0',                          'Versión actual del sistema');

-- =============================================================================
-- 8. NUMERADORES
-- =============================================================================
INSERT IGNORE INTO `numeradores` (`tipo`, `prefijo`, `siguiente`, `longitud_numero`) VALUES
('ventas',         'VTA-',  1, 6),
('compras',        'OC-',   1, 6),
('ajustes',        'AJT-',  1, 6),
('devoluciones',   'DEV-',  1, 6),
('transferencias', 'TRF-',  1, 6),
('conteos',        'CNT-',  1, 6),
('recepciones',    'REC-',  1, 6);

-- =============================================================================
-- 9. IMPUESTO
-- =============================================================================
INSERT INTO `impuestos` (`id`, `nombre`, `porcentaje`, `estado`) VALUES
(1, 'IVA 13%', 13.00, 1);

-- =============================================================================
-- 10. CATEGORÍAS
-- =============================================================================
INSERT INTO `categorias` (`id`, `nombre`, `descripcion`, `padre_id`, `estado`) VALUES
(1, 'Lácteos',             'Productos lácteos y derivados',           NULL, 1),
(2, 'Bebidas',             'Bebidas en general',                      NULL, 1),
(3, 'Granos y Legumbres',  'Arroz, frijoles, azúcar y similares',    NULL, 1),
(4, 'Limpieza',            'Artículos de limpieza del hogar',         NULL, 1),
(5, 'Snacks y Dulces',     'Golosinas, frituras y panificación',      NULL, 1);

-- =============================================================================
-- 11. MARCAS
-- =============================================================================
INSERT INTO `marcas` (`id`, `nombre`, `descripcion`, `estado`) VALUES
(1, 'Genérica',    'Marca blanca o sin marca específica', 1),
(2, 'La Selecta',  'Productos La Selecta',                1),
(3, 'Nestlé',      'Productos Nestlé',                    1);

-- =============================================================================
-- 12. UNIDADES DE MEDIDA
-- =============================================================================
INSERT INTO `unidades_medida` (`id`, `nombre`, `abreviatura`, `estado`) VALUES
(1, 'Pieza',      'PZA', 1),
(2, 'Caja',       'CJA', 1),
(3, 'Litro',      'LT',  1),
(4, 'Kilogramo',  'KG',  1),
(5, 'Bolsa',      'BLS', 1);

-- =============================================================================
-- 13. PROVEEDORES
-- =============================================================================
INSERT INTO `proveedores`
  (`id`, `nombre`, `razon_social`, `rif_nit`, `direccion`, `telefono`,
   `email`, `contacto_nombre`, `dias_credito`, `estado`) VALUES
(1, 'Distribuidora El Volcán',
   'Distribuidora El Volcán S.A. de C.V.',
   '0614-220415-1012',
   'Blvd. Industrial km 5, Zona Franca, San Salvador',
   '2550-1200',
   'ventas@elvolcan.com.sv',
   'Mario Hernández',
   30, 1),
(2, 'Lácteos San Marcos',
   'Cooperativa Lácteos San Marcos R.L.',
   '0614-180901-5567',
   'Carretera a Santa Ana km 22, Chalchuapa',
   '2444-8800',
   'pedidos@lacteossanmarcos.com',
   'Ana Rodríguez',
   15, 1),
(3, 'Comercial Alimentos del Norte',
   'Alimentos del Norte S.A.',
   '0614-200310-3340',
   'Col. Escalón, Calle La Mascota #22, San Salvador',
   '2263-4500',
   'compras@alimentosnorte.com',
   'Roberto Flores',
   30, 1);

-- =============================================================================
-- 14. FORMAS DE PAGO
-- =============================================================================
INSERT INTO `formas_pago` (`id`, `nombre`, `tipo`, `estado`) VALUES
(1, 'Efectivo',         'efectivo',      1),
(2, 'Tarjeta Débito',   'tarjeta',       1),
(3, 'Tarjeta Crédito',  'tarjeta',       1),
(4, 'Transferencia',    'transferencia', 1),
(5, 'Crédito',          'credito',       1);

-- =============================================================================
-- 15. CLIENTES
-- =============================================================================
INSERT INTO `clientes`
  (`id`, `nombre`, `apellido`, `razon_social`, `documento`, `telefono`,
   `email`, `direccion`, `limite_credito`, `es_generico`, `estado`) VALUES
(1, 'Consumidor', 'Final',     NULL,                   NULL,          NULL,          NULL,                       NULL,                               0.00,   1, 1),
(2, 'María',      'López',     NULL,                   '0801-900101-1234', '7700-1122', 'mlopez@gmail.com',     'Colonia Las Flores, casa 10',      200.00, 0, 1),
(3, 'Carlos',     'Martínez',  NULL,                   '0801-850620-5678', '7800-3344', NULL,                   'Barrio El Centro, bloque B',       150.00, 0, 1),
(4, 'Rosa',       'Gutiérrez', NULL,                   '0801-920315-9012', '7900-5566', 'rgutierrez@gmail.com', 'Urb. Jardines, calle 3 casa 7',    300.00, 0, 1),
(5, 'Juan',       'Pérez',     'Pulpería Don Juan',    '0801-780910-3456', '7600-7788', NULL,                   'Av. Independencia km 2, Local 4',  500.00, 0, 1);

-- =============================================================================
-- 16. PRODUCTOS (20 productos de abarrotes)
--     Categorías: 1=Lácteos, 2=Bebidas, 3=Granos/Legumbres, 4=Limpieza, 5=Snacks
--     Marcas:     1=Genérica, 2=La Selecta, 3=Nestlé
--     UM:         1=PZA, 2=CJA, 3=LT, 4=KG, 5=BLS
--     tiene_lote: 1 para lácteos(cat1) y bebidas(cat2), 0 para limpieza(cat4)
-- =============================================================================
INSERT INTO `productos`
  (`id`, `sku`, `codigo_barras`, `nombre`, `descripcion`,
   `categoria_id`, `marca_id`, `unidad_medida_id`, `proveedor_principal_id`, `impuesto_id`,
   `costo`, `precio_venta`, `stock_minimo`, `stock_maximo`, `punto_reorden`,
   `tiene_variantes`, `tiene_lote`, `tiene_serie`, `estado`) VALUES

-- LÁCTEOS (categoria_id=1, tiene_lote=1)
(1,  'LAC-001', '7441234500010', 'Leche entera 1L',
     'Leche entera pasteurizada en envase de cartón 1 litro',
     1, 2, 3, 2, 1,  0.80, 1.25, 10.000, 200.000, 20.000, 0, 1, 0, 1),

(2,  'LAC-002', '7441234500027', 'Crema ácida 450g',
     'Crema ácida en recipiente plástico 450 gramos',
     1, 2, 1, 2, 1,  0.70, 1.10, 8.000, 100.000, 15.000, 0, 1, 0, 1),

(3,  'LAC-003', '7441234500034', 'Queso fresco 400g',
     'Queso fresco artesanal en bolsa de 400 gramos',
     1, 1, 1, 2, 1,  1.50, 2.25, 5.000,  80.000, 10.000, 0, 1, 0, 1),

-- BEBIDAS (categoria_id=2, tiene_lote=1)
(4,  'BEB-001', '7441234500041', 'Refresco cola 355ml',
     'Refresco sabor cola en lata 355ml',
     2, 1, 1, 1, 1,  0.45, 0.75, 24.000, 500.000, 48.000, 0, 1, 0, 1),

(5,  'BEB-002', '7441234500058', 'Agua purificada 500ml',
     'Agua purificada embotellada 500 mililitros',
     2, 1, 1, 1, 1,  0.20, 0.50, 24.000, 500.000, 48.000, 0, 1, 0, 1),

(6,  'BEB-003', '7441234500065', 'Jugo naranja 1L',
     'Jugo de naranja natural procesado en envase de 1 litro',
     2, 2, 3, 1, 1,  0.90, 1.50, 10.000, 150.000, 20.000, 0, 1, 0, 1),

-- GRANOS Y LEGUMBRES (categoria_id=3, tiene_lote=1 — tienen vencimiento)
(7,  'GRN-001', '7441234500072', 'Arroz blanco 1lb',
     'Arroz blanco extra largo en bolsa de 1 libra',
     3, 2, 5, 3, 1,  0.55, 0.85, 20.000, 400.000, 40.000, 0, 1, 0, 1),

(8,  'GRN-002', '7441234500089', 'Frijoles negros 1lb',
     'Frijoles negros secos en bolsa de 1 libra',
     3, 2, 5, 3, 1,  0.60, 0.95, 20.000, 400.000, 40.000, 0, 1, 0, 1),

(9,  'GRN-003', '7441234500096', 'Azúcar blanca 1lb',
     'Azúcar blanca refinada en bolsa de 1 libra',
     3, 1, 5, 3, 1,  0.45, 0.75, 20.000, 500.000, 40.000, 0, 1, 0, 1),

(10, 'GRN-004', '7441234500102', 'Sal 500g',
     'Sal de mesa yodada en bolsa de 500 gramos',
     3, 1, 5, 3, 1,  0.20, 0.45, 15.000, 300.000, 30.000, 0, 1, 0, 1),

-- LIMPIEZA (categoria_id=4, tiene_lote=0)
(11, 'LIM-001', '7441234500119', 'Detergente en polvo 500g',
     'Detergente multiusos en polvo, bolsa 500 gramos',
     4, 1, 5, 1, 1,  0.80, 1.35, 10.000, 200.000, 20.000, 0, 0, 0, 1),

(12, 'LIM-002', '7441234500126', 'Jabón de trastes 500g',
     'Jabón líquido para trastes antibacterial 500ml',
     4, 1, 1, 1, 1,  0.65, 1.10, 8.000, 150.000, 15.000, 0, 0, 0, 1),

(13, 'LIM-003', '7441234500133', 'Cloro 1L',
     'Blanqueador cloro multiusos 1 litro',
     4, 1, 3, 1, 1,  0.55, 0.95, 8.000, 150.000, 15.000, 0, 0, 0, 1),

-- SNACKS Y DULCES (categoria_id=5, tiene_lote=1)
(14, 'SNK-001', '7441234500140', 'Galletas soda',
     'Galletas de soda saladas en empaque individual 300g',
     5, 2, 1, 3, 1,  0.60, 1.00, 12.000, 200.000, 24.000, 0, 1, 0, 1),

(15, 'SNK-002', '7441234500157', 'Chips de maíz 40g',
     'Frituras de maíz sabor original 40 gramos',
     5, 1, 1, 3, 1,  0.30, 0.55, 24.000, 400.000, 48.000, 0, 1, 0, 1),

(16, 'SNK-003', '7441234500164', 'Chocolate en barra 40g',
     'Chocolate con leche en barra de 40 gramos',
     5, 3, 1, 3, 1,  0.40, 0.75, 12.000, 200.000, 24.000, 0, 1, 0, 1),

(17, 'SNK-004', '7441234500171', 'Pan dulce surtido',
     'Paquete de pan dulce surtido 6 piezas',
     5, 1, 1, 3, 1,  0.80, 1.25, 10.000, 100.000, 20.000, 0, 1, 0, 1),

-- OTROS (mantienen categoria de acuerdo al producto)
(18, 'OTR-001', '7441234500188', 'Papel higiénico 4 rollos',
     'Papel higiénico doble hoja, paquete de 4 rollos',
     4, 1, 1, 1, 1,  1.10, 1.75, 10.000, 200.000, 20.000, 0, 0, 0, 1),

(19, 'OTR-002', '7441234500195', 'Aceite vegetal 1L',
     'Aceite vegetal puro para cocinar, botella 1 litro',
     3, 2, 3, 3, 1,  1.20, 1.85, 10.000, 150.000, 20.000, 0, 1, 0, 1),

(20, 'OTR-003', '7441234500201', 'Harina de trigo 1lb',
     'Harina de trigo todo uso en bolsa de 1 libra',
     3, 2, 5, 3, 1,  0.40, 0.70, 15.000, 300.000, 30.000, 0, 1, 0, 1);

-- =============================================================================
-- 17. CAJA
-- =============================================================================
INSERT INTO `cajas` (`id`, `nombre`, `sucursal_id`, `estado`) VALUES
(1, 'Caja Principal', 1, 1);

-- =============================================================================
-- 18. EXISTENCIAS INICIALES (almacen_id=1)
--     Los saldos se insertan directamente; StockService es el único
--     responsable de actualizar existencias al registrar movimientos.
--     Los movimientos de apertura (sección 19) son solo el kardex histórico.
-- =============================================================================
INSERT INTO `existencias`
  (`producto_id`, `variante_id`, `almacen_id`, `cantidad`, `costo_promedio`) VALUES
( 1, NULL, 1,  60.000, 0.80),
( 2, NULL, 1,  50.000, 0.70),
( 3, NULL, 1,  30.000, 1.50),
( 4, NULL, 1,  80.000, 0.45),
( 5, NULL, 1, 100.000, 0.20),
( 6, NULL, 1,  45.000, 0.90),
( 7, NULL, 1,  90.000, 0.55),
( 8, NULL, 1,  85.000, 0.60),
( 9, NULL, 1,  90.000, 0.45),
(10, NULL, 1,  70.000, 0.20),
(11, NULL, 1,  40.000, 0.80),
(12, NULL, 1,  35.000, 0.65),
(13, NULL, 1,  40.000, 0.55),
(14, NULL, 1,  50.000, 0.60),
(15, NULL, 1,  80.000, 0.30),
(16, NULL, 1,  60.000, 0.40),
(17, NULL, 1,  30.000, 0.80),
(18, NULL, 1,  40.000, 1.10),
(19, NULL, 1,  50.000, 1.20),
(20, NULL, 1,  65.000, 0.40);

-- =============================================================================
-- 19. MOVIMIENTOS DE INVENTARIO — APERTURA
--     tipo='apertura'  |  created_by=1 (admin)
--     saldo_anterior=0, saldo_posterior=cantidad inicial
--     Las existencias ya fueron insertadas directamente en la sección 18.
--
--     Cantidades asignadas (entre 20 y 100 unidades):
--       1-Leche 1L:60  2-Crema:50  3-Queso:30  4-Refresco:80
--       5-Agua:100  6-Jugo:45  7-Arroz:90  8-Frijoles:85
--       9-Azúcar:90  10-Sal:70  11-Detergente:40  12-Jabón:35
--       13-Cloro:40  14-Galletas:50  15-Chips:80  16-Chocolate:60
--       17-Pan dulce:30  18-Papel:40  19-Aceite:50  20-Harina:65
-- =============================================================================
INSERT INTO `movimientos_inventario`
  (`tipo`, `producto_id`, `variante_id`, `almacen_id`, `lote_id`,
   `cantidad`, `costo_unitario`, `saldo_anterior`, `saldo_posterior`,
   `referencia_tipo`, `referencia_id`, `notas`, `created_by`) VALUES
('apertura',  1, NULL, 1, NULL,  60.000, 0.80,  0.000,  60.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura',  2, NULL, 1, NULL,  50.000, 0.70,  0.000,  50.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura',  3, NULL, 1, NULL,  30.000, 1.50,  0.000,  30.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura',  4, NULL, 1, NULL,  80.000, 0.45,  0.000,  80.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura',  5, NULL, 1, NULL, 100.000, 0.20,  0.000, 100.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura',  6, NULL, 1, NULL,  45.000, 0.90,  0.000,  45.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura',  7, NULL, 1, NULL,  90.000, 0.55,  0.000,  90.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura',  8, NULL, 1, NULL,  85.000, 0.60,  0.000,  85.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura',  9, NULL, 1, NULL,  90.000, 0.45,  0.000,  90.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura', 10, NULL, 1, NULL,  70.000, 0.20,  0.000,  70.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura', 11, NULL, 1, NULL,  40.000, 0.80,  0.000,  40.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura', 12, NULL, 1, NULL,  35.000, 0.65,  0.000,  35.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura', 13, NULL, 1, NULL,  40.000, 0.55,  0.000,  40.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura', 14, NULL, 1, NULL,  50.000, 0.60,  0.000,  50.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura', 15, NULL, 1, NULL,  80.000, 0.30,  0.000,  80.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura', 16, NULL, 1, NULL,  60.000, 0.40,  0.000,  60.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura', 17, NULL, 1, NULL,  30.000, 0.80,  0.000,  30.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura', 18, NULL, 1, NULL,  40.000, 1.10,  0.000,  40.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura', 19, NULL, 1, NULL,  50.000, 1.20,  0.000,  50.000, NULL, NULL, 'Inventario inicial de apertura', 1),
('apertura', 20, NULL, 1, NULL,  65.000, 0.40,  0.000,  65.000, NULL, NULL, 'Inventario inicial de apertura', 1);

-- =============================================================================
SET foreign_key_checks = 1;
-- FIN seed.sql
-- =============================================================================
