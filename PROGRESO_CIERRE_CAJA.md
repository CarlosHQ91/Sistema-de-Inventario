# Progreso: Cierre de Caja Profesional

Actualizado: 2026-11-16
Proyecto: `C:\xampp\htdocs\inventario` (PHP 8.1, MySQL/MariaDB, Bootstrap 5, XAMPP)

## Estado general

**Implementación completada y probada.** El cierre de caja ahora calcula el
efectivo esperado, registra movimientos, hace arqueo por denominación, exige
revisión cuando la diferencia supera la tolerancia, permite aprobar/rechazar y
guardar auditoría de reaperturas. El turno cerrado ya no permite ventas en el
POS.

## Qué se implementó

### Base de datos

- Migración: `database/migracion_cierre_caja.sql` (ya aplicada a `inventario`).
- Columnas nuevas en `cajas_turnos`:
  `total_efectivo_ventas`, `total_ingresos`, `total_retiros`, `total_gastos`,
  `efectivo_esperado`, `detalle_arqueo`, `cerrado_por`, `estado_revision`,
  `revisado_por`, `revisado_at`, `observaciones_revision`.
- Tabla nueva `caja_movimientos` para ingresos, retiros y gastos.
- Columna nueva `devoluciones.forma_pago_id` para identificar reembolsos en efectivo.
- Columna nueva `devoluciones.turno_id` para atribuir el reembolso al turno en que
  se paga (si no existe, se usa el turno de la venta original para datos históricos).
- Los reembolsos en efectivo requieren un turno de caja abierto.
- Configuración nueva:
  - `caja_diferencia_tolerada` = `1.00`
  - `caja_requiere_supervisor` = `1`
- Permisos nuevos del módulo `cajas`:
  `ver`, `crear`, `cerrar`, `movimiento`, `autorizar`, `exportar`.
  - Administrador y Gerente: todos.
  - Vendedor: ver, crear, cerrar, movimiento.
- `schema.sql` y `seed.sql` actualizados para instalaciones nuevas.

### Lógica de cierre

Fórmula aplicada:

`efectivo_esperado = fondo_inicial + ventas_efectivo + ingresos - devoluciones_efectivo - retiros - gastos`

- Solo las devoluciones pagadas en efectivo restan del esperado.
- Las devoluciones históricas sin forma de pago registrada se consideran efectivo.
- Si `|diferencia| > tolerancia` y el control está activo, el turno queda
  `estado = cerrado` y `estado_revision = pendiente`.
- El supervisor puede aprobar o rechazar con observaciones.
- Un usuario con `cajas.autorizar` puede reabrir un turno cerrado indicando motivo;
  la reapertura se guarda en bitácora y exige nuevo arqueo.
- Turno cerrado no aparece como abierto para el POS (bloqueo efectivo).

### Interfaz

- `app/views/cajas/index.php`:
  - Resumen del turno: ventas, efectivo, devoluciones, ingresos, retiros/gastos y esperado.
  - Modal de movimientos de caja.
  - Modal de cierre con conteo de billetes y monedas, total automático,
    diferencia en vivo, alerta por tolerancia y notas.
  - Historial con esperado, contado, diferencia, estado y revisión.
- `app/views/cajas/cierre.php`:
  - Reporte imprimible con empresa, turno, resumen, arqueo, movimientos,
    observaciones y firmas.
  - Formulario de aprobación/rechazo y reapertura.
- `app/views/configuracion/index.php`:
  - Tolerancia de diferencia y switch para requerir supervisor.
- `app/views/devoluciones/create.php`:
  - Selector de forma de reembolso; solo efectivo afecta caja.
- `app/views/devoluciones/show.php`:
  - Muestra la forma de reembolso.

### Rutas nuevas

- `GET  /cajas/ver?id=...` → reporte de cierre.
- `POST /cajas/movimiento` → ingreso/retiro/gasto.
- `POST /cajas/revisar` → aprobar/rechazar.
- `POST /cajas/reabrir` → reabrir con motivo.
- `GET  /cajas/exportar` → CSV del historial.

## Validaciones realizadas

- `php -l` sobre 115 archivos PHP: **0 errores**.
- `/cajas`, `/cajas/ver`, `/devoluciones/crear`, `/configuracion`: HTTP 200 sin
  errores PHP visibles.
- Prueba transaccional del modelo (sin dejar datos):
  - Ingreso +10, retiro -5, gasto -2 → esperado correcto.
  - Cierre con diferencia -3 → pendiente de revisión.
  - Aprobación → `aprobado`.
  - Reapertura → `abierto` con nota auditada.
- Prueba HTTP de movimiento y cierre sin diferencia: esperado y contado correctos.
- Prueba HTTP de cierre con diferencia -5: quedó pendiente, se mostró el formulario
  de revisión y la aprobación se guardó.
- Se eliminaron turnos, movimientos, venta de prueba y bitácora generados durante
  las verificaciones. No quedan turnos abiertos.
- Instalación limpia validada: `schema.sql` + `seed.sql` importados en una base
  temporal, con 6 permisos de cajas, 2 claves de configuración y asignaciones
  correctas por rol.
- Se protegió la reapertura para evitar dos turnos abiertos del mismo usuario.
- Se guarda una foto financiera del cierre para que anulaciones posteriores no
  alteren el reporte histórico.

## Uso recomendado

1. El cajero abre turno desde **Cajas**.
2. Durante el turno registra retiros, gastos o ingresos con **Movimiento**.
3. Antes de cerrar, cuenta billetes y monedas en el modal de cierre.
4. Si la diferencia supera la tolerancia, el cierre queda pendiente.
5. Un usuario con permiso de autorización entra al cierre y aprueba o rechaza.
6. Si debe corregir, reabre el turno con motivo y vuelve a cerrar.
7. El reporte se imprime desde **Ver cierre**.

## Notas

- Si un usuario no administrador estaba conectado antes de aplicar la migración,
  debe cerrar y volver a iniciar sesión para refrescar permisos en sesión.
- El umbral y el requerimiento de supervisor se editan en **Configuración**.
- Los permisos del módulo `cajas` ya están asignados a Administrador, Gerente y
  Vendedor.
