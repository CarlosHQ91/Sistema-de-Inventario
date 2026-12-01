-- =============================================================================
-- Migración de auditoría — Fase 2 (dinero y caja)
-- Ejecutar una sola vez sobre una base existente.
-- =============================================================================

-- 1. Foto financiera completa del cierre de caja
ALTER TABLE `cajas_turnos`
    ADD COLUMN IF NOT EXISTS `num_ventas` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `fondo_inicial`,
    ADD COLUMN IF NOT EXISTS `total_devoluciones_efectivo` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `total_devoluciones`;

-- 2. Impedir dos turnos abiertos sobre la misma caja física.
--    La columna generada solo tiene valor cuando el turno está abierto.
ALTER TABLE `cajas_turnos`
    ADD COLUMN IF NOT EXISTS `caja_abierta_key` SMALLINT UNSIGNED
        AS (CASE WHEN `estado` = 'abierto' THEN `caja_id` ELSE NULL END) STORED;

ALTER TABLE `cajas_turnos`
    ADD UNIQUE KEY `uq_turno_abierto_caja` (`caja_abierta_key`);

-- 3. Rellenar la foto histórica de los turnos ya cerrados que no la tengan.
UPDATE `cajas_turnos` ct
SET ct.`total_devoluciones_efectivo` = ct.`total_devoluciones`
WHERE ct.`estado` = 'cerrado'
  AND ct.`total_devoluciones_efectivo` = 0.00
  AND ct.`total_devoluciones` > 0.00;

UPDATE `cajas_turnos` ct
SET ct.`num_ventas` = (
        SELECT COUNT(*) FROM `ventas` v
        WHERE v.`turno_id` = ct.`id` AND v.`estado` = 'completada'
    )
WHERE ct.`estado` = 'cerrado' AND ct.`num_ventas` = 0;
