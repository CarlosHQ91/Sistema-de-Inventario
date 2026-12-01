-- =============================================================================
-- Migración de correcciones (bases ya creadas con schema.sql anterior)
-- Ejecutar una sola vez sobre la base de datos `inventario`.
-- =============================================================================

-- 1. Eliminar trigger que duplicaba la actualización de existencias
DROP TRIGGER IF EXISTS `trg_actualizar_existencias`;

-- 2. Consolidar filas duplicadas de existencias (variante_id NULL no era
--    único en MySQL/MariaDB, por lo que el trigger insertaba filas extra)
CREATE TEMPORARY TABLE `tmp_existencias_consolidado` AS
SELECT `producto_id`,
       COALESCE(`variante_id`, 0) AS `variante_key`,
       `almacen_id`,
       SUM(`cantidad`) AS `cantidad`,
       CASE
           WHEN SUM(`cantidad`) > 0
               THEN SUM(`cantidad` * `costo_promedio`) / SUM(`cantidad`)
           ELSE MAX(`costo_promedio`)
       END AS `costo_promedio`
FROM `existencias`
GROUP BY `producto_id`, COALESCE(`variante_id`, 0), `almacen_id`;

DELETE FROM `existencias`;

-- El índice único actual respalda la FK de producto_id, por eso se crea
-- primero un índice equivalente antes de eliminarlo.
ALTER TABLE `existencias` ADD KEY `idx_exist_producto` (`producto_id`);
ALTER TABLE `existencias` DROP INDEX `uq_existencia`;
ALTER TABLE `existencias`
    ADD COLUMN `variante_key` INT UNSIGNED AS (COALESCE(`variante_id`, 0)) STORED AFTER `variante_id`,
    ADD UNIQUE KEY `uq_existencia` (`producto_id`, `variante_key`, `almacen_id`);

INSERT INTO `existencias`
    (`producto_id`, `variante_id`, `almacen_id`, `cantidad`, `costo_promedio`)
SELECT `producto_id`, NULLIF(`variante_key`, 0), `almacen_id`, `cantidad`, `costo_promedio`
FROM `tmp_existencias_consolidado`;

DROP TEMPORARY TABLE `tmp_existencias_consolidado`;

-- 3. Numerador de recepciones
INSERT IGNORE INTO `numeradores` (`tipo`, `prefijo`, `siguiente`, `longitud_numero`) VALUES
('recepciones', 'REC-', 1, 6);

-- 4. Permisos del módulo marcas y asignación a roles existentes
INSERT IGNORE INTO `permisos` (`modulo`, `accion`, `descripcion`) VALUES
('marcas', 'ver',      'Ver marcas'),
('marcas', 'crear',    'Crear marcas'),
('marcas', 'editar',   'Editar marcas'),
('marcas', 'eliminar', 'Eliminar marcas'),
('marcas', 'exportar', 'Exportar marcas');

INSERT IGNORE INTO `rol_permiso` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `modulo` = 'marcas';

INSERT IGNORE INTO `rol_permiso` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos`
WHERE `modulo` = 'marcas' AND `accion` IN ('ver','crear','editar','exportar');

INSERT IGNORE INTO `rol_permiso` (`rol_id`, `permiso_id`)
SELECT 3, id FROM `permisos`
WHERE `modulo` = 'marcas' AND `accion` = 'ver';

INSERT IGNORE INTO `rol_permiso` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos`
WHERE `modulo` = 'marcas' AND `accion` IN ('ver','crear','editar');

-- 5. Efectivo recibido y cambio en pagos (POS)
ALTER TABLE `pagos`
    ADD COLUMN IF NOT EXISTS `recibido` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `monto`,
    ADD COLUMN IF NOT EXISTS `cambio`   DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `recibido`;

UPDATE `pagos` SET `recibido` = `monto` WHERE `recibido` = 0.00 AND `monto` > 0.00;
