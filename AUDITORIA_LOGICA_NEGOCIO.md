# Auditoría de lógica de negocio — Inventario / POS

- **Fecha:** 2026-11-17 (Actualizado y corregido: 2026-11-23)
- **Alcance:** autenticación, permisos, ventas/POS, devoluciones, caja, compras/recepciones, inventario, reportes e importación.
- **Modo:** Correcciones implementadas y verificadas.
- **Base:** `C:\xampp\htdocs\inventario` (PHP 8.2 / 8.1, MySQL/MariaDB, XAMPP).

## Resumen

| Severidad | Cantidad | Estado |
|-----------|----------|--------|
| Crítico | 4 | Resueltos (4/4) |
| Alto | 7 | Resueltos (7/7) |
| Medio | 8 | Resueltos (8/8) |
| **Total** | **19** | **Resueltos (19/19)** |

---

## Críticos

### C-01 — Recursión infinita al expirar la sesión

- **Estado:** Resuelto
- **Archivos:** `app/helpers/Auth.php`
- **Descripción:** `Auth::check()` detectaba la expiración y llamaba a `Auth::logout()`. A su vez, `logout()` llamaba a `check()`, produciendo recursión infinita y error fatal.
- **Solución implementada:** Se desacopló la destrucción de sesión mediante `destroySession()`. `check()` destruye los datos de sesión directamente sin invocar `logout()`, y `logout()` invoca `destroySession()` directamente sin invocar `check()`.
- **Prueba de aceptación:** Con una sesión vencida, cualquier ruta protegida destruye la sesión y redirige a `/login` limpiamente sin error 500.

### C-02 — Escalada de privilegios y toma de la cuenta admin

- **Estado:** Resuelto
- **Archivos:** `app/controllers/UsuarioController.php`
- **Descripción:** `store()` y `update()` confiaban en el `rol_id` recibido por POST. El rol Gerente podía crear o editar usuarios asignando `rol_id=1` (Administrador) o secuestrar la cuenta de administrador principal.
- **Solución implementada:**
  - Validación de roles asignables en `UsuarioController`: solo un Administrador (`rol_id === 1`) puede ver o asignar el rol Administrador.
  - Se impide estrictamente que cualquier usuario que no sea el propio ID 1 edite o modifique la cuenta del Administrador principal (`id === 1`).
  - Se bloquea la modificación de la contraseña de otro administrador (`(int)$objetivo['rol_id'] === 1 && $id !== Auth::id() && $password !== ''`).
  - En `delete()`, se impide borrar al Administrador principal (`id === 1`) y usuarios que no sean Administradores no pueden eliminar cuentas de Administrador.
- **Prueba de aceptación:** Un Gerente recibe mensaje de error y redirección si intenta asignar el rol 1 o modificar/eliminar a un usuario administrador.

### C-03 — Recepciones pueden sobre-recibir o repetir una OC cancelada/recibida

- **Estado:** Resuelto
- **Archivos:** `app/controllers/RecepcionController.php`, `app/models/RecepcionModel.php`
- **Descripción:** El backend permitía recepcionar cualquier `orden_id` sin validar su estado o cantidades pendientes por línea, actualizando por `producto_id` en lugar de por línea de OC.
- **Solución implementada:**
  - `RecepcionController::create()` y `store()` validan que la OC exista y esté en estado `enviada` o `recibida_parcial`.
  - `RecepcionModel::procesarRecepcion()` bloquea la OC con `SELECT ... FOR UPDATE`.
  - La recepción valida por línea específica (`ordenes_compra_detalle.id`) con bloqueo pesimista y limita la cantidad a lo pendiente (`cantidad - cantidad_recibida`).
  - Al completar la transacción, se recalculan las líneas completas y se actualiza el estado de la OC a `recibida` o `recibida_parcial`, sincronizando el estado de la recepción a `completa` o `parcial`.
- **Prueba de aceptación:** No se puede recepcionar más de lo pedido ni procesar órdenes canceladas, borradores o ya recibidas.

### C-04 — Anular una venta no revierte pagos ni caja

- **Estado:** Resuelto
- **Archivos:** `app/models/VentaModel.php`
- **Descripción:** `anularVenta()` solo reingresaba stock y marcaba la venta como anulada sin registrar movimiento de caja, permitiendo anular ventas con turnos cerrados y distorsionando costos.
- **Solución implementada:**
  - Se valida y bloquea con `FOR UPDATE` el turno asociado a la venta, impidiendo anular si el turno de caja ya fue cerrado.
  - Se impide anular ventas que tengan devoluciones registradas.
  - El reingreso a inventario se valora al costo unitario histórico original de la salida en el Kardex (`tipo = 'salida_venta'`), no al costo promedio actual.
  - Si hubo pagos en efectivo, se genera automáticamente un movimiento de egreso (`gasto`) en `caja_movimientos` asignado al turno de caja abierto, ajustando el efectivo esperado.
  - La actualización del estado de la venta se realiza con condición concurrente `WHERE id = ? AND estado = 'completada'`.
- **Prueba de aceptación:** Tras anular una venta en efectivo, el efectivo esperado del turno disminuye por el total reembolsado y queda registrado el movimiento de caja con trazabilidad.

---

## Altos

### A-01 — Devoluciones reembolsan el bruto sin descuento y sin lote/variante

- **Estado:** Resuelto
- **Archivos:** `app/models/DevolucionModel.php`, `app/models/VentaModel.php`
- **Descripción:** El reembolso usaba precio bruto ignorando descuentos de cabecera y devolvía ítems sin asociar su lote o variante.
- **Solución implementada:**
  - Prorrateo del descuento de cabecera en cada línea vendida para calcular el precio unitario neto devuelto.
  - Validación con bloqueo concurrente en `DevolucionModel::crearDevolucion()` de que la suma acumulada de devoluciones no exceda el importe neto cobrado (`ventas.total`).
  - Asociación estricta de `variante_id` y `lote_id` tanto en la cabecera/detalle de la devolución como en los movimientos del Kardex.
  - Reingreso de stock valorado al costo original de salida en el Kardex para mantener intacta la valoración del costo promedio.
  - Si el reembolso es en efectivo, se exige turno de caja abierto.
- **Prueba de aceptación:** La suma total devuelta nunca supera `ventas.total`, y el stock reingresado conserva el lote y la variante de la venta original.

### A-02 — Condiciones de carrera en inventario

- **Estado:** Resuelto
- **Archivos:** `app/models/AjusteInventarioModel.php`, `app/models/TransferenciaModel.php`, `app/models/ConteoFisicoModel.php`
- **Descripción:** Las validaciones de estado se hacían fuera de la transacción y los `UPDATE` no condicionaban el estado previo, permitiendo aprobaciones o despachos duplicados concurrentes.
- **Solución implementada:**
  - Uso de transacciones con `SELECT ... FOR UPDATE` al consultar el estado de ajustes, transferencias y conteos físicos.
  - Actualización atómica condicionada: `UPDATE ... WHERE id = ? AND estado = 'borrador'` (o `'en_transito'`), verificando `rowCount() === 1`.
  - Verificación de stock disponible por lote y almacén antes de aplicar salidas.
- **Prueba de aceptación:** Solicitudes simultáneas solo permiten una ejecución válida; las concurrentes son rechazadas por cambio de estado.

### A-03 — Permisos cacheados y usuarios desactivados siguen operando

- **Estado:** Resuelto
- **Archivos:** `app/helpers/Auth.php`
- **Descripción:** Los permisos y estado se almacenaban en la sesión al iniciar y no se revalidaban en cada petición.
- **Solución implementada:**
  - `Auth::check()` consulta en cada petición `UsuarioModel::findActivoById($id)`.
  - Si el usuario fue desactivado (`estado != 1`) o eliminado, la sesión se destruye de inmediato forzando redirección al login.
  - Los permisos y rol vigentes se sincronizan en caliente desde la base de datos en la variable de sesión.
- **Prueba de aceptación:** Al desactivar a un usuario en el panel, su petición subsiguiente es inmediatamente denegada y la sesión cerrada.

### A-04 — Cierre de caja sin segregación de funciones ni bloqueo

- **Estado:** Resuelto
- **Archivos:** `app/models/CajaModel.php`, `app/controllers/CajaController.php`, `database/migracion_auditoria_fase2.sql`
- **Descripción:** El mismo usuario podía cerrar y autorizar su propio turno; se permitían turnos superpuestos en la misma caja física y no había bloqueo contra ventas simultáneas.
- **Solución implementada:**
  - Segregación de funciones en `CajaModel::revisarTurno()`: se rechaza la revisión si el usuario que revisa es el mismo que cerró el turno (`cerrado_por === usuarioId`).
  - Bloqueo pesimista con transacciones (`FOR UPDATE`) en apertura y cierre de caja.
  - Restricción única en base de datos: columna generada `caja_abierta_key` con índice único `uq_turno_abierto_caja` que impide a nivel motor dos turnos abiertos sobre la misma caja física.
  - `VentaModel::crearVenta()` bloquea el turno con `FOR UPDATE` y valida que siga abierto, impidiendo ventas durante el cierre o sobre turnos ya cerrados.
- **Prueba de aceptación:** No es posible abrir un segundo turno en la misma caja física, ni un cajero puede revisar/aprobar el cierre de su propio turno.

### A-05 — Reportes no cuadran con las ventas reales

- **Estado:** Resuelto
- **Archivos:** `app/controllers/ReporteController.php`, `app/controllers/DashboardController.php`
- **Descripción:** El reporte de ventas sumaba el subtotal bruto de líneas, no restaba descuentos ni devoluciones y usaba el costo promedio actual en lugar del costo real del Kardex al momento de la venta.
- **Solución implementada:**
  - El reporte de ventas y el Dashboard toman `ventas.total` como fuente autoritativa de ingresos.
  - Prorrateo del descuento por línea y sustracción de devoluciones completadas (`devoluciones_detalle`).
  - Cálculo de la utilidad bruta cruzando con el costo unitario histórico de la salida en Kardex (`movimientos_inventario.costo_unitario` para `tipo = 'salida_venta'`).
- **Prueba de aceptación:** La suma de ingresos en el reporte de ventas coincide exactamente con la suma de `ventas.total` menos devoluciones en el período.

### A-06 — POS con almacén fijo, sin variantes y sin validar pagos

- **Estado:** Resuelto
- **Archivos:** `app/controllers/PosController.php`, `app/models/VentaModel.php`, `app/views/pos/index.php`
- **Descripción:** El POS operaba fijado al almacén 1, no soportaba selección de variantes y no validaba estados de formas de pago ni montos pagados.
- **Solución implementada:**
  - El POS determina el almacén a partir de la sucursal asignada a la caja del turno abierto (`getBySucursal`).
  - Soporte completo de variantes en el catálogo POS y en la persistencia de la venta (`variante_id`).
  - Validación de formas de pago activas en la base de datos (`formas_pago.estado = 1`).
  - Validación de cobros: el pago total recibido debe ser mayor o igual al total de la venta; el cambio se calcula contra el total real y el monto aplicado a formas de pago no puede superar el total neto de la venta.
- **Prueba de aceptación:** Una venta realizada desde una caja de otra sucursal afecta el almacén de esa sucursal, permite elegir variantes y rechaza formas de pago inactivas.

### A-07 — Reporte de compras incluye OC canceladas y borradores

- **Estado:** Resuelto
- **Archivos:** `app/controllers/ReporteController.php`
- **Descripción:** El reporte de compras sumaba totales de órdenes en borrador o canceladas.
- **Solución implementada:** Se aplicó el filtro estricto `WHERE oc.estado IN ('recibida', 'recibida_parcial')`.
- **Prueba de aceptación:** Las órdenes en estado borrador o canceladas no aparecen ni suman en el total del reporte de compras.

---

## Medios

### M-01 — Costo promedio con stock negativo

- **Estado:** Resuelto
- **Archivos:** `app/services/StockService.php`
- **Descripción:** Si el saldo anterior era negativo, el cálculo inflaba el nuevo costo promedio y no validaba costos negativos.
- **Solución implementada:**
  - Validación de entrada: `costoUnitario >= 0` (lanza `InvalidArgumentException`).
  - Si el saldo anterior es menor o igual a cero (`$saldoAnterior <= 0`), la entrada cubre el faltante y el nuevo costo promedio ponderado adopta directamente el costo unitario de la nueva entrada (`$nuevoCosto = $costoUnitario`).
- **Prueba de aceptación:** Movimientos con costo negativo son rechazados y las entradas tras un saldo negativo fijan el costo al precio real de la nueva mercadería sin inflarse.

### M-02 — Caja asume efectivo cuando no hay forma de pago en la devolución

- **Estado:** Resuelto
- **Archivos:** `app/models/CajaModel.php`, `app/models/DevolucionModel.php`
- **Descripción:** Una devolución sin `forma_pago_id` se sumaba como egreso de efectivo al calcular el esperado de caja.
- **Solución implementada:**
  - `CajaModel::getResumenTurno()` filtra exclusivamente devoluciones en efectivo mediante `INNER JOIN formas_pago fp ON fp.id = d.forma_pago_id WHERE fp.tipo = 'efectivo'`.
  - Devoluciones sin método o con métodos no monetarios no afectan el efectivo esperado.
  - `DevolucionModel::crearDevolucion()` exige turno de caja abierto si la devolución se emite en efectivo.
- **Prueba de aceptación:** Devoluciones sin forma de pago o con formas distintas a efectivo no alteran el efectivo esperado del turno.

### M-03 — Snapshot de cierre incompleto

- **Estado:** Resuelto
- **Archivos:** `app/models/CajaModel.php`, `database/migracion_auditoria_fase2.sql`
- **Descripción:** Al cerrar el turno no se congelaba el número de ventas ni las devoluciones totales, consultando valores en vivo de tablas operativas.
- **Solución implementada:**
  - Se agregaron las columnas `num_ventas` y `total_devoluciones_efectivo` a la tabla `cajas_turnos`.
  - Al ejecutar `cerrarTurno()`, se persisten en el registro del turno: `num_ventas`, `total_ventas`, `total_devoluciones`, `total_devoluciones_efectivo`, `total_efectivo_ventas`, `total_ingresos`, `total_retiros`, `total_gastos`, `efectivo_esperado`, `total_efectivo_contado` y `diferencia`.
  - `getResumenTurno()` utiliza estos datos congelados cuando el turno está cerrado.
- **Prueba de aceptación:** Los totales de un turno cerrado permanecen inalterables ante cualquier operación posterior.

### M-04 — Estados de OC sin validación

- **Estado:** Resuelto
- **Archivos:** `app/controllers/CompraController.php`, `app/models/OrdenCompraModel.php`
- **Descripción:** Se podía cambiar a `enviada` una orden de compra cancelada o recibida.
- **Solución implementada:**
  - `CompraController::send()` solo permite transición hacia `enviada` si el estado actual es `borrador`.
  - `CompraController::cancel()` solo permite cancelar órdenes en estado `borrador` o `enviada`.
  - `OrdenCompraModel::cambiarEstado()` ejecuta la actualización con cláusula `WHERE id = ? AND estado IN (...)` verificando filas afectadas.
- **Prueba de aceptación:** Intentar enviar una orden cancelada o ya recibida produce error y no cambia el estado.

### M-05 — Importación CSV con datos silenciosamente incorrectos

- **Estado:** Resuelto
- **Archivos:** `app/controllers/ProductoController.php`
- **Descripción:** Categorías o unidades inexistentes caían por defecto en ID 1, se forzaba lote=1 y se admitían valores numéricos negativos o vacíos.
- **Solución implementada:**
  - Validación de números: costo, precio de venta y stock mínimo deben ser numéricos y `>= 0`.
  - Validación de referencias: si la categoría o la unidad de medida no existe o está inactiva, la fila se rechaza con error descriptivo.
  - Respeto del flag `tiene_lote` conforme al valor del CSV (`(int)$row[8] === 1 ? 1 : 0`).
  - Ejecución en transacción por cada producto con commit/rollback individual.
- **Prueba de aceptación:** Filas con categorías o unidades inválidas no se insertan y se reportan en la lista de errores al usuario.

### M-06 — Dashboard y reporte de stock bajo usan criterios distintos

- **Estado:** Resuelto
- **Archivos:** `app/controllers/DashboardController.php`, `app/controllers/ReporteController.php`
- **Descripción:** El dashboard no evaluaba `punto_reorden`, generando discrepancia con el reporte de stock bajo.
- **Solución implementada:** Se unificó la condición SQL en ambos controladores:
  `(COALESCE(e.total, 0) <= p.stock_minimo OR COALESCE(e.total, 0) <= p.punto_reorden) AND (p.stock_minimo > 0 OR p.punto_reorden > 0)`.
- **Prueba de aceptación:** El contador del widget del dashboard y el número de filas en el reporte de stock bajo coinciden exactamente.

### M-07 — Logout por GET sin CSRF

- **Estado:** Resuelto
- **Archivos:** `app/helpers/Router.php`, `app/controllers/AuthController.php`, `app/views/layouts/main.php`
- **Descripción:** La ruta `/logout` estaba disponible por GET sin verificación CSRF, permitiendo forzar el cierre de sesión mediante peticiones cruzadas.
- **Solución implementada:**
  - La ruta se registró únicamente bajo método `POST`: `$this->routes['POST']['/logout']`.
  - `AuthController::logout()` ejecuta `Csrf::checkRequest()`.
  - La barra de navegación en `main.php` utiliza un formulario POST con token CSRF embebido.
  - Peticiones GET a `/logout` devuelven HTTP 404 y no cierran la sesión.
- **Prueba de aceptación:** Un GET a `/logout` no cierra la sesión del usuario.

### M-08 — Arqueo puede sobrescribir el total manual

- **Estado:** Resuelto
- **Archivos:** `app/controllers/CajaController.php`
- **Descripción:** Si se enviaba la clave `arqueo` vacía, el valor contado manual se sobreescribía con 0.
- **Solución implementada:**
  - `CajaController::closeProcess()` verifica `$hayDenominaciones` (si al menos una denominación capturada tiene cantidad > 0).
  - Solo si hay denominaciones se calcula el total por arqueo detallado; en caso contrario, se respeta el campo manual `total_efectivo_contado`.
  - Si ninguno de los dos métodos es válido, se detiene el proceso con mensaje de validación.
- **Prueba de aceptación:** Al ingresar únicamente el total contado manual sin arqueo detallado, el turno se cierra con el monto manual ingresado.

---

## Falsos positivos descartados

- **IVA restado dos veces:** Descartado. `ventas_detalle.subtotal` es bruto y `vd.impuesto` es la porción incluida; el cálculo del impuesto es correcto. El problema real era el descuento de cabecera no distribuido y el uso del costo actual en reportes, los cuales quedaron corregidos en A-01 y A-05.

---

## Checklist de corrección

### Fase 1 — Seguridad y autenticación
- [x] C-01 Recursión al expirar sesión
- [x] C-02 Escalada de privilegios / cuenta admin
- [x] A-03 Revalidar permisos y usuarios desactivados
- [x] M-07 Logout por POST con CSRF

### Fase 2 — Dinero y caja
- [x] C-04 Anulación de venta revierte pagos/caja
- [x] A-01 Devoluciones netas de descuento y con lote/variante
- [x] A-04 Segregación y bloqueo de caja
- [x] M-02 Devolución sin forma de pago
- [x] M-03 Snapshot completo de cierre
- [x] M-08 Arqueo no sobrescribe el total manual

### Fase 3 — Compras e inventario
- [x] C-03 Recepciones contra OC
- [x] A-02 Bloqueos en ajustes, transferencias y conteos
- [x] M-01 Costo promedio con stock negativo
- [x] M-04 Transiciones de estado de OC
- [x] M-05 Validación de importación CSV

### Fase 4 — Ventas, POS y reportes
- [x] A-05 Reportes cuadrados con ventas y devoluciones
- [x] A-06 POS: almacén, variantes y pagos
- [x] A-07 Reporte de compras sin OC canceladas
- [x] M-06 Unificar criterio de stock bajo

---

## Validación global

Todos los archivos PHP fueron verificados con linter (`php -l`) y la base de datos cuenta con las migraciones requeridas aplicadas.
