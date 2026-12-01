-- =============================================================================
-- Migración: cierre de caja profesional
-- Ejecutar una sola vez sobre la base de datos `inventario`.
-- =============================================================================

-- 1. Columnas nuevas en cajas_turnos
ALTER TABLE `cajas_turnos`
    ADD COLUMN IF NOT EXISTS `total_efectivo_ventas` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `total_devoluciones`,
    ADD COLUMN IF NOT EXISTS `total_ingresos`        DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `total_efectivo_ventas`,
    ADD COLUMN IF NOT EXISTS `total_retiros`         DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `total_ingresos`,
    ADD COLUMN IF NOT EXISTS `total_gastos`          DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `total_retiros`,
    ADD COLUMN IF NOT EXISTS `efectivo_esperado`     DECIMAL(12,2) NULL AFTER `diferencia`,
    ADD COLUMN IF NOT EXISTS `detalle_arqueo`        TEXT          NULL AFTER `notas_cierre`,
    ADD COLUMN IF NOT EXISTS `cerrado_por`           INT UNSIGNED  NULL AFTER `created_by`,
    ADD COLUMN IF NOT EXISTS `estado_revision`       ENUM('no_aplica','pendiente','aprobado','rechazado')
                                                     NOT NULL DEFAULT 'no_aplica' AFTER `cerrado_por`,
    ADD COLUMN IF NOT EXISTS `revisado_por`          INT UNSIGNED  NULL AFTER `estado_revision`,
    ADD COLUMN IF NOT EXISTS `revisado_at`           TIMESTAMP     NULL AFTER `revisado_por`,
    ADD COLUMN IF NOT EXISTS `observaciones_revision` TEXT         NULL AFTER `revisado_at`;

-- 2. Movimientos de efectivo del turno
CREATE TABLE IF NOT EXISTS `caja_movimientos` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `turno_id`   INT UNSIGNED  NOT NULL,
  `tipo`       ENUM('ingreso','retiro','gasto') NOT NULL,
  `concepto`   VARCHAR(200)  NOT NULL,
  `monto`      DECIMAL(12,2) NOT NULL,
  `referencia` VARCHAR(100)  NULL,
  `created_by` INT UNSIGNED  NULL,
  `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_cajamov_turno`   (`turno_id`),
  KEY `fk_cajamov_usuario` (`created_by`),
  CONSTRAINT `fk_cajamov_turno`   FOREIGN KEY (`turno_id`)   REFERENCES `cajas_turnos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cajamov_usuario` FOREIGN KEY (`created_by`) REFERENCES `usuarios`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Forma de pago de la devolución (para restar solo devoluciones en efectivo)
ALTER TABLE `devoluciones`
    ADD COLUMN IF NOT EXISTS `forma_pago_id` TINYINT UNSIGNED NULL AFTER `motivo`,
    ADD COLUMN IF NOT EXISTS `turno_id` INT UNSIGNED NULL AFTER `forma_pago_id`;

SET @tiene_fk_dev_turno := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'devoluciones'
      AND CONSTRAINT_NAME = 'fk_dev_turno'
);
SET @sql := IF(@tiene_fk_dev_turno = 0,
    'ALTER TABLE `devoluciones` ADD CONSTRAINT `fk_dev_turno` FOREIGN KEY (`turno_id`) REFERENCES `cajas_turnos` (`id`) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @tiene_fk_dev_fp := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'devoluciones'
      AND CONSTRAINT_NAME = 'fk_dev_forma_pago'
);
SET @sql := IF(@tiene_fk_dev_fp = 0,
    'ALTER TABLE `devoluciones` ADD CONSTRAINT `fk_dev_forma_pago` FOREIGN KEY (`forma_pago_id`) REFERENCES `formas_pago` (`id`) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. Llaves foráneas de auditoría del cierre
SET @tiene_fk_cerrado_por := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'cajas_turnos'
      AND CONSTRAINT_NAME = 'fk_turno_cerrado_por'
);
SET @sql := IF(@tiene_fk_cerrado_por = 0,
    'ALTER TABLE `cajas_turnos` ADD CONSTRAINT `fk_turno_cerrado_por` FOREIGN KEY (`cerrado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @tiene_fk_revisado_por := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'cajas_turnos'
      AND CONSTRAINT_NAME = 'fk_turno_revisado_por'
);
SET @sql := IF(@tiene_fk_revisado_por = 0,
    'ALTER TABLE `cajas_turnos` ADD CONSTRAINT `fk_turno_revisado_por` FOREIGN KEY (`revisado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 5. Configuración del cierre
INSERT IGNORE INTO `configuracion` (`clave`, `valor`, `descripcion`) VALUES
('caja_diferencia_tolerada', '1.00', 'Diferencia máxima permitida en caja antes de requerir revisión'),
('caja_requiere_supervisor', '1',    '1=requerir supervisor cuando la diferencia supere la tolerancia, 0=no');

-- 6. Permisos del módulo cajas
INSERT IGNORE INTO `permisos` (`modulo`, `accion`, `descripcion`) VALUES
('cajas', 'ver',        'Ver cajas y turnos'),
('cajas', 'crear',      'Abrir turnos de caja'),
('cajas', 'cerrar',     'Cerrar y arquear turnos'),
('cajas', 'movimiento', 'Registrar ingresos, retiros y gastos de caja'),
('cajas', 'autorizar',  'Aprobar, rechazar o reabrir cierres de caja'),
('cajas', 'exportar',   'Exportar historial de cajas');

-- Administrador: todos los permisos de cajas
INSERT IGNORE INTO `rol_permiso` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `modulo` = 'cajas';

-- Gerente: todos los permisos de cajas
INSERT IGNORE INTO `rol_permiso` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos` WHERE `modulo` = 'cajas';

-- Vendedor: operar su turno, sin autorizar ni exportar
INSERT IGNORE INTO `rol_permiso` (`rol_id`, `permiso_id`)
SELECT 3, id FROM `permisos`
WHERE `modulo` = 'cajas' AND `accion` IN ('ver','crear','cerrar','movimiento');
