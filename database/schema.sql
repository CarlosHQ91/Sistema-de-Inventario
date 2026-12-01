-- =============================================================================
-- Sistema de Inventario - Abarrotes / Minisuper
-- schema.sql — Fase 1
-- Generado: 2026-11-13
-- Motor: MySQL 8 / MariaDB 10.4+  |  InnoDB  |  utf8mb4_unicode_ci
-- =============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

-- =============================================================================
-- BASE DE DATOS
-- =============================================================================
CREATE DATABASE IF NOT EXISTS inventario
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE inventario;

-- =============================================================================
-- SEGURIDAD
-- =============================================================================

-- roles
CREATE TABLE IF NOT EXISTS `roles` (
  `id`          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(50)      NOT NULL,
  `descripcion` VARCHAR(255)     NULL,
  `estado`      TINYINT(1)       NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- permisos
CREATE TABLE IF NOT EXISTS `permisos` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `modulo`      VARCHAR(50)       NOT NULL,
  `accion`      VARCHAR(50)       NOT NULL,
  `descripcion` VARCHAR(255)      NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permisos_modulo_accion` (`modulo`, `accion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- configuracion (antes que sucursales, no tiene FK)
CREATE TABLE IF NOT EXISTS `configuracion` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `clave`       VARCHAR(100)      NOT NULL,
  `valor`       TEXT              NULL,
  `descripcion` VARCHAR(255)      NULL,
  `created_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_configuracion_clave` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- numeradores
CREATE TABLE IF NOT EXISTS `numeradores` (
  `id`              SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tipo`            VARCHAR(50)       NOT NULL,
  `prefijo`         VARCHAR(20)       NOT NULL DEFAULT '',
  `siguiente`       INT UNSIGNED      NOT NULL DEFAULT 1,
  `longitud_numero` INT UNSIGNED      NOT NULL DEFAULT 6,
  `created_at`      TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_numeradores_tipo` (`tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- sucursales
CREATE TABLE IF NOT EXISTS `sucursales` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(100)      NOT NULL,
  `direccion`   VARCHAR(255)      NULL,
  `telefono`    VARCHAR(30)       NULL,
  `email`       VARCHAR(100)      NULL,
  `estado`      TINYINT(1)        NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`  INT UNSIGNED      NULL,
  `deleted_at`  TIMESTAMP         NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- usuarios  (referencia sucursales y roles — creada después de ambas)
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `nombre`           VARCHAR(80)   NOT NULL,
  `apellido`         VARCHAR(80)   NOT NULL,
  `email`            VARCHAR(100)  NOT NULL,
  `usuario`          VARCHAR(50)   NOT NULL,
  `password`         VARCHAR(255)  NOT NULL,
  `rol_id`           TINYINT UNSIGNED NOT NULL,
  `sucursal_id`      SMALLINT UNSIGNED NULL,
  `estado`           TINYINT(1)    NOT NULL DEFAULT 1,
  `intentos_fallidos` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `bloqueado_hasta`  TIMESTAMP     NULL,
  `ultimo_acceso`    TIMESTAMP     NULL,
  `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`       INT UNSIGNED  NULL,
  `deleted_at`       TIMESTAMP     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_email`   (`email`),
  UNIQUE KEY `uq_usuarios_usuario` (`usuario`),
  KEY `fk_usuarios_rol`      (`rol_id`),
  KEY `fk_usuarios_sucursal` (`sucursal_id`),
  CONSTRAINT `fk_usuarios_rol`      FOREIGN KEY (`rol_id`)      REFERENCES `roles`     (`id`),
  CONSTRAINT `fk_usuarios_sucursal` FOREIGN KEY (`sucursal_id`) REFERENCES `sucursales`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- rol_permiso
CREATE TABLE IF NOT EXISTS `rol_permiso` (
  `rol_id`     TINYINT UNSIGNED  NOT NULL,
  `permiso_id` SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (`rol_id`, `permiso_id`),
  KEY `fk_rp_permiso` (`permiso_id`),
  CONSTRAINT `fk_rp_rol`     FOREIGN KEY (`rol_id`)     REFERENCES `roles`   (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- bitacora
CREATE TABLE IF NOT EXISTS `bitacora` (
  `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id`       INT UNSIGNED    NULL,
  `accion`           VARCHAR(50)     NOT NULL,
  `modulo`           VARCHAR(50)     NOT NULL,
  `descripcion`      TEXT            NULL,
  `datos_anteriores` JSON            NULL,
  `datos_nuevos`     JSON            NULL,
  `ip`               VARCHAR(45)     NULL,
  `user_agent`       TEXT            NULL,
  `created_at`       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_bitacora_usuario` (`usuario_id`),
  KEY `idx_bitacora_modulo`  (`modulo`),
  KEY `idx_bitacora_created` (`created_at`),
  CONSTRAINT `fk_bitacora_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- intentos_login
CREATE TABLE IF NOT EXISTS `intentos_login` (
  `id`        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario`   VARCHAR(100)    NOT NULL,
  `ip`        VARCHAR(45)     NULL,
  `exitoso`   TINYINT(1)      NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_intentos_usuario`  (`usuario`),
  KEY `idx_intentos_ip`       (`ip`),
  KEY `idx_intentos_created`  (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- CATÁLOGO
-- =============================================================================

-- almacenes
CREATE TABLE IF NOT EXISTS `almacenes` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(100)      NOT NULL,
  `sucursal_id` SMALLINT UNSIGNED NOT NULL,
  `descripcion` VARCHAR(255)      NULL,
  `estado`      TINYINT(1)        NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`  INT UNSIGNED      NULL,
  `deleted_at`  TIMESTAMP         NULL,
  PRIMARY KEY (`id`),
  KEY `fk_almacenes_sucursal` (`sucursal_id`),
  CONSTRAINT `fk_almacenes_sucursal` FOREIGN KEY (`sucursal_id`) REFERENCES `sucursales`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- impuestos
CREATE TABLE IF NOT EXISTS `impuestos` (
  `id`          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(50)      NOT NULL,
  `porcentaje`  DECIMAL(5,2)     NOT NULL,
  `estado`      TINYINT(1)       NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- categorias (autoreferencial)
CREATE TABLE IF NOT EXISTS `categorias` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(100)      NOT NULL,
  `descripcion` VARCHAR(255)      NULL,
  `padre_id`    SMALLINT UNSIGNED NULL,
  `estado`      TINYINT(1)        NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`  INT UNSIGNED      NULL,
  `deleted_at`  TIMESTAMP         NULL,
  PRIMARY KEY (`id`),
  KEY `fk_categorias_padre` (`padre_id`),
  CONSTRAINT `fk_categorias_padre` FOREIGN KEY (`padre_id`) REFERENCES `categorias`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- marcas
CREATE TABLE IF NOT EXISTS `marcas` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(100)      NOT NULL,
  `descripcion` VARCHAR(255)      NULL,
  `estado`      TINYINT(1)        NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`  INT UNSIGNED      NULL,
  `deleted_at`  TIMESTAMP         NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- unidades_medida
CREATE TABLE IF NOT EXISTS `unidades_medida` (
  `id`          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(50)      NOT NULL,
  `abreviatura` VARCHAR(10)      NOT NULL,
  `estado`      TINYINT(1)       NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_um_abreviatura` (`abreviatura`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- proveedores
CREATE TABLE IF NOT EXISTS `proveedores` (
  `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `nombre`          VARCHAR(100)  NOT NULL,
  `razon_social`    VARCHAR(150)  NULL,
  `rif_nit`         VARCHAR(30)   NULL,
  `direccion`       VARCHAR(255)  NULL,
  `telefono`        VARCHAR(30)   NULL,
  `email`           VARCHAR(100)  NULL,
  `contacto_nombre` VARCHAR(100)  NULL,
  `dias_credito`    INT UNSIGNED  NOT NULL DEFAULT 0,
  `estado`          TINYINT(1)    NOT NULL DEFAULT 1,
  `created_at`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`      INT UNSIGNED  NULL,
  `deleted_at`      TIMESTAMP     NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- productos
CREATE TABLE IF NOT EXISTS `productos` (
  `id`                   INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `sku`                  VARCHAR(50)       NOT NULL,
  `codigo_barras`        VARCHAR(100)      NULL,
  `nombre`               VARCHAR(150)      NOT NULL,
  `descripcion`          TEXT              NULL,
  `categoria_id`         SMALLINT UNSIGNED NOT NULL,
  `marca_id`             SMALLINT UNSIGNED NULL,
  `unidad_medida_id`     TINYINT UNSIGNED  NOT NULL,
  `proveedor_principal_id` INT UNSIGNED    NULL,
  `impuesto_id`          TINYINT UNSIGNED  NULL,
  `costo`                DECIMAL(12,2)     NOT NULL DEFAULT 0.00,
  `precio_venta`         DECIMAL(12,2)     NOT NULL DEFAULT 0.00,
  `stock_minimo`         DECIMAL(12,3)     NOT NULL DEFAULT 0.000,
  `stock_maximo`         DECIMAL(12,3)     NULL,
  `punto_reorden`        DECIMAL(12,3)     NOT NULL DEFAULT 0.000,
  `tiene_variantes`      TINYINT(1)        NOT NULL DEFAULT 0,
  `tiene_lote`           TINYINT(1)        NOT NULL DEFAULT 1,
  `tiene_serie`          TINYINT(1)        NOT NULL DEFAULT 0,
  `imagen`               VARCHAR(255)      NULL,
  `estado`               TINYINT(1)        NOT NULL DEFAULT 1,
  `created_at`           TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`           TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`           INT UNSIGNED      NULL,
  `deleted_at`           TIMESTAMP         NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_productos_sku` (`sku`),
  KEY `idx_productos_codigo_barras` (`codigo_barras`),
  KEY `fk_productos_categoria`   (`categoria_id`),
  KEY `fk_productos_marca`       (`marca_id`),
  KEY `fk_productos_um`          (`unidad_medida_id`),
  KEY `fk_productos_proveedor`   (`proveedor_principal_id`),
  KEY `fk_productos_impuesto`    (`impuesto_id`),
  CONSTRAINT `fk_productos_categoria`  FOREIGN KEY (`categoria_id`)          REFERENCES `categorias`    (`id`),
  CONSTRAINT `fk_productos_marca`      FOREIGN KEY (`marca_id`)              REFERENCES `marcas`        (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_productos_um`         FOREIGN KEY (`unidad_medida_id`)      REFERENCES `unidades_medida`(`id`),
  CONSTRAINT `fk_productos_proveedor`  FOREIGN KEY (`proveedor_principal_id`) REFERENCES `proveedores`  (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_productos_impuesto`   FOREIGN KEY (`impuesto_id`)           REFERENCES `impuestos`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- producto_variantes
CREATE TABLE IF NOT EXISTS `producto_variantes` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `producto_id`  INT UNSIGNED  NOT NULL,
  `sku`          VARCHAR(50)   NOT NULL,
  `nombre`       VARCHAR(100)  NOT NULL,
  `atributos`    JSON          NOT NULL,
  `costo`        DECIMAL(12,2) NULL,
  `precio_venta` DECIMAL(12,2) NULL,
  `estado`       TINYINT(1)    NOT NULL DEFAULT 1,
  `created_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_variantes_sku` (`sku`),
  KEY `fk_variantes_producto` (`producto_id`),
  CONSTRAINT `fk_variantes_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- producto_lotes
CREATE TABLE IF NOT EXISTS `producto_lotes` (
  `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `producto_id`     INT UNSIGNED  NOT NULL,
  `variante_id`     INT UNSIGNED  NULL,
  `proveedor_id`    INT UNSIGNED  NULL,
  `numero_lote`     VARCHAR(100)  NOT NULL,
  `fecha_vencimiento` DATE        NULL,
  `fecha_fabricacion` DATE        NULL,
  `costo_unitario`  DECIMAL(12,2) NULL,
  `cantidad_inicial` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `created_at`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`      INT UNSIGNED  NULL,
  PRIMARY KEY (`id`),
  KEY `fk_lotes_producto`  (`producto_id`),
  KEY `fk_lotes_variante`  (`variante_id`),
  KEY `fk_lotes_proveedor` (`proveedor_id`),
  KEY `idx_lotes_numero`   (`numero_lote`),
  KEY `idx_lotes_vencimiento` (`fecha_vencimiento`),
  CONSTRAINT `fk_lotes_producto`  FOREIGN KEY (`producto_id`)  REFERENCES `productos`         (`id`),
  CONSTRAINT `fk_lotes_variante`  FOREIGN KEY (`variante_id`)  REFERENCES `producto_variantes`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_lotes_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores`       (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- INVENTARIO
-- =============================================================================

-- existencias
CREATE TABLE IF NOT EXISTS `existencias` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `producto_id`    INT UNSIGNED  NOT NULL,
  `variante_id`    INT UNSIGNED  NULL,
  `variante_key`   INT UNSIGNED  AS (COALESCE(`variante_id`, 0)) STORED,
  `almacen_id`     SMALLINT UNSIGNED NOT NULL,
  `cantidad`       DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `costo_promedio` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `updated_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_existencia` (`producto_id`, `variante_key`, `almacen_id`),
  KEY `fk_exist_variante` (`variante_id`),
  KEY `fk_exist_almacen`  (`almacen_id`),
  CONSTRAINT `fk_exist_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos`         (`id`),
  CONSTRAINT `fk_exist_variante` FOREIGN KEY (`variante_id`) REFERENCES `producto_variantes`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_exist_almacen`  FOREIGN KEY (`almacen_id`)  REFERENCES `almacenes`         (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- movimientos_inventario
CREATE TABLE IF NOT EXISTS `movimientos_inventario` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tipo`            ENUM('entrada_compra','salida_venta','devolucion_cliente',
                         'devolucion_proveedor','ajuste_entrada','ajuste_salida',
                         'transferencia_entrada','transferencia_salida',
                         'consumo_interno','apertura') NOT NULL,
  `producto_id`     INT UNSIGNED    NOT NULL,
  `variante_id`     INT UNSIGNED    NULL,
  `almacen_id`      SMALLINT UNSIGNED NOT NULL,
  `lote_id`         INT UNSIGNED    NULL,
  `cantidad`        DECIMAL(12,3)   NOT NULL,
  `costo_unitario`  DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
  `saldo_anterior`  DECIMAL(12,3)   NOT NULL DEFAULT 0.000,
  `saldo_posterior` DECIMAL(12,3)   NOT NULL DEFAULT 0.000,
  `referencia_tipo` VARCHAR(50)     NULL,
  `referencia_id`   INT UNSIGNED    NULL,
  `notas`           TEXT            NULL,
  `created_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by`      INT UNSIGNED    NULL,
  PRIMARY KEY (`id`),
  KEY `fk_mov_producto`  (`producto_id`),
  KEY `fk_mov_variante`  (`variante_id`),
  KEY `fk_mov_almacen`   (`almacen_id`),
  KEY `fk_mov_lote`      (`lote_id`),
  KEY `fk_mov_usuario`   (`created_by`),
  KEY `idx_mov_tipo`     (`tipo`),
  KEY `idx_mov_created`  (`created_at`),
  CONSTRAINT `fk_mov_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos`         (`id`),
  CONSTRAINT `fk_mov_variante` FOREIGN KEY (`variante_id`) REFERENCES `producto_variantes`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_mov_almacen`  FOREIGN KEY (`almacen_id`)  REFERENCES `almacenes`         (`id`),
  CONSTRAINT `fk_mov_lote`     FOREIGN KEY (`lote_id`)     REFERENCES `producto_lotes`    (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_mov_usuario`  FOREIGN KEY (`created_by`)  REFERENCES `usuarios`          (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ajustes_inventario
CREATE TABLE IF NOT EXISTS `ajustes_inventario` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `numero`       VARCHAR(30)   NOT NULL,
  `motivo`       ENUM('merma','dano','robo','error_conteo','otro') NOT NULL,
  `descripcion`  TEXT          NULL,
  `estado`       ENUM('borrador','aprobado','cancelado') NOT NULL DEFAULT 'borrador',
  `aprobado_por` INT UNSIGNED  NULL,
  `aprobado_at`  TIMESTAMP     NULL,
  `created_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`   INT UNSIGNED  NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ajustes_numero` (`numero`),
  KEY `fk_ajustes_aprobado` (`aprobado_por`),
  KEY `fk_ajustes_creado`   (`created_by`),
  CONSTRAINT `fk_ajustes_aprobado` FOREIGN KEY (`aprobado_por`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ajustes_creado`   FOREIGN KEY (`created_by`)   REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ajustes_detalle
CREATE TABLE IF NOT EXISTS `ajustes_detalle` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `ajuste_id`        INT UNSIGNED  NOT NULL,
  `producto_id`      INT UNSIGNED  NOT NULL,
  `variante_id`      INT UNSIGNED  NULL,
  `lote_id`          INT UNSIGNED  NULL,
  `almacen_id`       SMALLINT UNSIGNED NOT NULL,
  `cantidad_sistema` DECIMAL(12,3) NOT NULL,
  `cantidad_real`    DECIMAL(12,3) NOT NULL,
  `diferencia`       DECIMAL(12,3) GENERATED ALWAYS AS (`cantidad_real` - `cantidad_sistema`) STORED,
  `costo_unitario`   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `fk_ajd_ajuste`   (`ajuste_id`),
  KEY `fk_ajd_producto` (`producto_id`),
  KEY `fk_ajd_variante` (`variante_id`),
  KEY `fk_ajd_lote`     (`lote_id`),
  KEY `fk_ajd_almacen`  (`almacen_id`),
  CONSTRAINT `fk_ajd_ajuste`   FOREIGN KEY (`ajuste_id`)   REFERENCES `ajustes_inventario`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ajd_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos`           (`id`),
  CONSTRAINT `fk_ajd_variante` FOREIGN KEY (`variante_id`) REFERENCES `producto_variantes`  (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ajd_lote`     FOREIGN KEY (`lote_id`)     REFERENCES `producto_lotes`      (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ajd_almacen`  FOREIGN KEY (`almacen_id`)  REFERENCES `almacenes`           (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- transferencias
CREATE TABLE IF NOT EXISTS `transferencias` (
  `id`                  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `numero`              VARCHAR(30)   NOT NULL,
  `almacen_origen_id`   SMALLINT UNSIGNED NOT NULL,
  `almacen_destino_id`  SMALLINT UNSIGNED NOT NULL,
  `estado`              ENUM('borrador','en_transito','recibida','cancelada') NOT NULL DEFAULT 'borrador',
  `notas`               TEXT          NULL,
  `created_at`          TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`          INT UNSIGNED  NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transferencias_numero` (`numero`),
  KEY `fk_trf_origen`   (`almacen_origen_id`),
  KEY `fk_trf_destino`  (`almacen_destino_id`),
  KEY `fk_trf_usuario`  (`created_by`),
  CONSTRAINT `fk_trf_origen`  FOREIGN KEY (`almacen_origen_id`)  REFERENCES `almacenes`(`id`),
  CONSTRAINT `fk_trf_destino` FOREIGN KEY (`almacen_destino_id`) REFERENCES `almacenes`(`id`),
  CONSTRAINT `fk_trf_usuario` FOREIGN KEY (`created_by`)         REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- transferencias_detalle
CREATE TABLE IF NOT EXISTS `transferencias_detalle` (
  `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `transferencia_id` INT UNSIGNED  NOT NULL,
  `producto_id`     INT UNSIGNED  NOT NULL,
  `variante_id`     INT UNSIGNED  NULL,
  `lote_id`         INT UNSIGNED  NULL,
  `cantidad`        DECIMAL(12,3) NOT NULL,
  `costo_unitario`  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `fk_trfd_trf`      (`transferencia_id`),
  KEY `fk_trfd_producto` (`producto_id`),
  KEY `fk_trfd_variante` (`variante_id`),
  KEY `fk_trfd_lote`     (`lote_id`),
  CONSTRAINT `fk_trfd_trf`      FOREIGN KEY (`transferencia_id`) REFERENCES `transferencias`     (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trfd_producto` FOREIGN KEY (`producto_id`)      REFERENCES `productos`          (`id`),
  CONSTRAINT `fk_trfd_variante` FOREIGN KEY (`variante_id`)      REFERENCES `producto_variantes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_trfd_lote`     FOREIGN KEY (`lote_id`)          REFERENCES `producto_lotes`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- conteos_fisicos
CREATE TABLE IF NOT EXISTS `conteos_fisicos` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `numero`      VARCHAR(30)   NOT NULL,
  `almacen_id`  SMALLINT UNSIGNED NOT NULL,
  `estado`      ENUM('borrador','en_progreso','completado','ajustado') NOT NULL DEFAULT 'borrador',
  `notas`       TEXT          NULL,
  `created_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`  INT UNSIGNED  NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_conteos_numero` (`numero`),
  KEY `fk_cnt_almacen` (`almacen_id`),
  KEY `fk_cnt_usuario` (`created_by`),
  CONSTRAINT `fk_cnt_almacen` FOREIGN KEY (`almacen_id`) REFERENCES `almacenes`(`id`),
  CONSTRAINT `fk_cnt_usuario` FOREIGN KEY (`created_by`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- conteos_detalle
CREATE TABLE IF NOT EXISTS `conteos_detalle` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `conteo_id`        INT UNSIGNED  NOT NULL,
  `producto_id`      INT UNSIGNED  NOT NULL,
  `variante_id`      INT UNSIGNED  NULL,
  `lote_id`          INT UNSIGNED  NULL,
  `cantidad_sistema` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `cantidad_contada` DECIMAL(12,3) NULL,
  `diferencia`       DECIMAL(12,3) GENERATED ALWAYS AS (COALESCE(`cantidad_contada`, 0) - `cantidad_sistema`) STORED,
  PRIMARY KEY (`id`),
  KEY `fk_cntd_conteo`   (`conteo_id`),
  KEY `fk_cntd_producto` (`producto_id`),
  KEY `fk_cntd_variante` (`variante_id`),
  KEY `fk_cntd_lote`     (`lote_id`),
  CONSTRAINT `fk_cntd_conteo`   FOREIGN KEY (`conteo_id`)   REFERENCES `conteos_fisicos`    (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cntd_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos`          (`id`),
  CONSTRAINT `fk_cntd_variante` FOREIGN KEY (`variante_id`) REFERENCES `producto_variantes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cntd_lote`     FOREIGN KEY (`lote_id`)     REFERENCES `producto_lotes`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- COMPRAS
-- =============================================================================

-- ordenes_compra
CREATE TABLE IF NOT EXISTS `ordenes_compra` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `numero`         VARCHAR(30)   NOT NULL,
  `proveedor_id`   INT UNSIGNED  NOT NULL,
  `estado`         ENUM('borrador','enviada','recibida_parcial','recibida','cancelada') NOT NULL DEFAULT 'borrador',
  `subtotal`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `impuesto`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total`          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `notas`          TEXT          NULL,
  `fecha_esperada` DATE          NULL,
  `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`     INT UNSIGNED  NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_oc_numero` (`numero`),
  KEY `fk_oc_proveedor` (`proveedor_id`),
  KEY `fk_oc_usuario`   (`created_by`),
  CONSTRAINT `fk_oc_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores`(`id`),
  CONSTRAINT `fk_oc_usuario`   FOREIGN KEY (`created_by`)   REFERENCES `usuarios`   (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ordenes_compra_detalle
CREATE TABLE IF NOT EXISTS `ordenes_compra_detalle` (
  `id`                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `orden_id`          INT UNSIGNED  NOT NULL,
  `producto_id`       INT UNSIGNED  NOT NULL,
  `variante_id`       INT UNSIGNED  NULL,
  `cantidad`          DECIMAL(12,3) NOT NULL,
  `precio_unitario`   DECIMAL(12,2) NOT NULL,
  `cantidad_recibida` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `subtotal`          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `fk_ocd_orden`     (`orden_id`),
  KEY `fk_ocd_producto`  (`producto_id`),
  KEY `fk_ocd_variante`  (`variante_id`),
  CONSTRAINT `fk_ocd_orden`    FOREIGN KEY (`orden_id`)    REFERENCES `ordenes_compra`     (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ocd_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos`          (`id`),
  CONSTRAINT `fk_ocd_variante` FOREIGN KEY (`variante_id`) REFERENCES `producto_variantes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- recepciones
CREATE TABLE IF NOT EXISTS `recepciones` (
  `id`           INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `numero`       VARCHAR(30)       NOT NULL,
  `orden_id`     INT UNSIGNED      NULL,
  `proveedor_id` INT UNSIGNED      NOT NULL,
  `almacen_id`   SMALLINT UNSIGNED NOT NULL,
  `estado`       ENUM('completa','parcial') NOT NULL DEFAULT 'completa',
  `subtotal`     DECIMAL(12,2)     NOT NULL DEFAULT 0.00,
  `notas`        TEXT              NULL,
  `created_at`   TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`   INT UNSIGNED      NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_recepciones_numero` (`numero`),
  KEY `fk_rec_orden`     (`orden_id`),
  KEY `fk_rec_proveedor` (`proveedor_id`),
  KEY `fk_rec_almacen`   (`almacen_id`),
  KEY `fk_rec_usuario`   (`created_by`),
  CONSTRAINT `fk_rec_orden`     FOREIGN KEY (`orden_id`)    REFERENCES `ordenes_compra`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rec_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores`  (`id`),
  CONSTRAINT `fk_rec_almacen`   FOREIGN KEY (`almacen_id`)  REFERENCES `almacenes`     (`id`),
  CONSTRAINT `fk_rec_usuario`   FOREIGN KEY (`created_by`)  REFERENCES `usuarios`      (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- recepciones_detalle
CREATE TABLE IF NOT EXISTS `recepciones_detalle` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `recepcion_id`   INT UNSIGNED  NOT NULL,
  `producto_id`    INT UNSIGNED  NOT NULL,
  `variante_id`    INT UNSIGNED  NULL,
  `lote_id`        INT UNSIGNED  NULL,
  `cantidad`       DECIMAL(12,3) NOT NULL,
  `costo_unitario` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `subtotal`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `fk_recd_recepcion` (`recepcion_id`),
  KEY `fk_recd_producto`  (`producto_id`),
  KEY `fk_recd_variante`  (`variante_id`),
  KEY `fk_recd_lote`      (`lote_id`),
  CONSTRAINT `fk_recd_recepcion` FOREIGN KEY (`recepcion_id`) REFERENCES `recepciones`       (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_recd_producto`  FOREIGN KEY (`producto_id`)  REFERENCES `productos`          (`id`),
  CONSTRAINT `fk_recd_variante`  FOREIGN KEY (`variante_id`)  REFERENCES `producto_variantes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_recd_lote`      FOREIGN KEY (`lote_id`)      REFERENCES `producto_lotes`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- VENTAS
-- =============================================================================

-- clientes
CREATE TABLE IF NOT EXISTS `clientes` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `nombre`         VARCHAR(80)   NOT NULL,
  `apellido`       VARCHAR(80)   NOT NULL DEFAULT '',
  `razon_social`   VARCHAR(150)  NULL,
  `documento`      VARCHAR(50)   NULL,
  `telefono`       VARCHAR(30)   NULL,
  `email`          VARCHAR(100)  NULL,
  `direccion`      TEXT          NULL,
  `limite_credito` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `es_generico`    TINYINT(1)    NOT NULL DEFAULT 0,
  `estado`         TINYINT(1)    NOT NULL DEFAULT 1,
  `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`     INT UNSIGNED  NULL,
  `deleted_at`     TIMESTAMP     NULL,
  PRIMARY KEY (`id`),
  KEY `idx_clientes_documento` (`documento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- cajas
CREATE TABLE IF NOT EXISTS `cajas` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(50)       NOT NULL,
  `sucursal_id` SMALLINT UNSIGNED NOT NULL,
  `estado`      TINYINT(1)        NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_cajas_sucursal` (`sucursal_id`),
  CONSTRAINT `fk_cajas_sucursal` FOREIGN KEY (`sucursal_id`) REFERENCES `sucursales`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- formas_pago
CREATE TABLE IF NOT EXISTS `formas_pago` (
  `id`     TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(50)      NOT NULL,
  `tipo`   ENUM('efectivo','tarjeta','transferencia','credito','otro') NOT NULL DEFAULT 'efectivo',
  `estado` TINYINT(1)       NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- cajas_turnos
CREATE TABLE IF NOT EXISTS `cajas_turnos` (
  `id`                   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `caja_id`              SMALLINT UNSIGNED NOT NULL,
  `usuario_id`           INT UNSIGNED  NOT NULL,
  `fondo_inicial`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `num_ventas`           INT UNSIGNED  NOT NULL DEFAULT 0,
  `total_ventas`         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_devoluciones`   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_devoluciones_efectivo` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_efectivo_ventas` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_ingresos`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_retiros`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_gastos`         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_efectivo_contado` DECIMAL(12,2) NULL,
  `diferencia`           DECIMAL(12,2) NULL,
  `efectivo_esperado`    DECIMAL(12,2) NULL,
  `estado`               ENUM('abierto','cerrado') NOT NULL DEFAULT 'abierto',
  `apertura_at`          TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cierre_at`            TIMESTAMP     NULL,
  `notas_cierre`         TEXT          NULL,
  `detalle_arqueo`       TEXT          NULL,
  `created_by`           INT UNSIGNED  NULL,
  `cerrado_por`          INT UNSIGNED  NULL,
  `estado_revision`      ENUM('no_aplica','pendiente','aprobado','rechazado') NOT NULL DEFAULT 'no_aplica',
  `revisado_por`         INT UNSIGNED  NULL,
  `revisado_at`          TIMESTAMP     NULL,
  `observaciones_revision` TEXT        NULL,
  `caja_abierta_key`     SMALLINT UNSIGNED AS (CASE WHEN `estado` = 'abierto' THEN `caja_id` ELSE NULL END) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_turno_abierto_caja` (`caja_abierta_key`),
  KEY `fk_turno_caja`    (`caja_id`),
  KEY `fk_turno_usuario` (`usuario_id`),
  KEY `fk_turno_creado`  (`created_by`),
  KEY `fk_turno_cerrado_por`  (`cerrado_por`),
  KEY `fk_turno_revisado_por` (`revisado_por`),
  CONSTRAINT `fk_turno_caja`    FOREIGN KEY (`caja_id`)    REFERENCES `cajas`   (`id`),
  CONSTRAINT `fk_turno_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`),
  CONSTRAINT `fk_turno_creado`  FOREIGN KEY (`created_by`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_turno_cerrado_por`  FOREIGN KEY (`cerrado_por`)  REFERENCES `usuarios`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_turno_revisado_por` FOREIGN KEY (`revisado_por`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- caja_movimientos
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

-- ventas
CREATE TABLE IF NOT EXISTS `ventas` (
  `id`               INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `numero`           VARCHAR(30)       NOT NULL,
  `turno_id`         INT UNSIGNED      NOT NULL,
  `cliente_id`       INT UNSIGNED      NOT NULL,
  `vendedor_id`      INT UNSIGNED      NOT NULL,
  `almacen_id`       SMALLINT UNSIGNED NOT NULL,
  `subtotal`         DECIMAL(12,2)     NOT NULL DEFAULT 0.00,
  `descuento`        DECIMAL(12,2)     NOT NULL DEFAULT 0.00,
  `impuesto`         DECIMAL(12,2)     NOT NULL DEFAULT 0.00,
  `total`            DECIMAL(12,2)     NOT NULL DEFAULT 0.00,
  `estado`           ENUM('completada','anulada') NOT NULL DEFAULT 'completada',
  `motivo_anulacion` TEXT              NULL,
  `anulada_por`      INT UNSIGNED      NULL,
  `anulada_at`       TIMESTAMP         NULL,
  `created_at`       TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`       INT UNSIGNED      NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ventas_numero` (`numero`),
  KEY `fk_vta_turno`     (`turno_id`),
  KEY `fk_vta_cliente`   (`cliente_id`),
  KEY `fk_vta_vendedor`  (`vendedor_id`),
  KEY `fk_vta_almacen`   (`almacen_id`),
  KEY `fk_vta_anulada`   (`anulada_por`),
  KEY `fk_vta_creado`    (`created_by`),
  CONSTRAINT `fk_vta_turno`    FOREIGN KEY (`turno_id`)    REFERENCES `cajas_turnos`(`id`),
  CONSTRAINT `fk_vta_cliente`  FOREIGN KEY (`cliente_id`)  REFERENCES `clientes`    (`id`),
  CONSTRAINT `fk_vta_vendedor` FOREIGN KEY (`vendedor_id`) REFERENCES `usuarios`    (`id`),
  CONSTRAINT `fk_vta_almacen`  FOREIGN KEY (`almacen_id`)  REFERENCES `almacenes`   (`id`),
  CONSTRAINT `fk_vta_anulada`  FOREIGN KEY (`anulada_por`) REFERENCES `usuarios`    (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_vta_creado`   FOREIGN KEY (`created_by`)  REFERENCES `usuarios`    (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ventas_detalle
CREATE TABLE IF NOT EXISTS `ventas_detalle` (
  `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `venta_id`        INT UNSIGNED  NOT NULL,
  `producto_id`     INT UNSIGNED  NOT NULL,
  `variante_id`     INT UNSIGNED  NULL,
  `lote_id`         INT UNSIGNED  NULL,
  `cantidad`        DECIMAL(12,3) NOT NULL,
  `precio_unitario` DECIMAL(12,2) NOT NULL,
  `descuento`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `impuesto`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `subtotal`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `fk_vtad_venta`    (`venta_id`),
  KEY `fk_vtad_producto` (`producto_id`),
  KEY `fk_vtad_variante` (`variante_id`),
  KEY `fk_vtad_lote`     (`lote_id`),
  CONSTRAINT `fk_vtad_venta`    FOREIGN KEY (`venta_id`)    REFERENCES `ventas`             (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vtad_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos`          (`id`),
  CONSTRAINT `fk_vtad_variante` FOREIGN KEY (`variante_id`) REFERENCES `producto_variantes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_vtad_lote`     FOREIGN KEY (`lote_id`)     REFERENCES `producto_lotes`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- pagos
CREATE TABLE IF NOT EXISTS `pagos` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `venta_id`     INT UNSIGNED  NOT NULL,
  `forma_pago_id` TINYINT UNSIGNED NOT NULL,
  `monto`        DECIMAL(12,2) NOT NULL,
  `recibido`     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `cambio`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `referencia`   VARCHAR(100)  NULL,
  `created_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by`   INT UNSIGNED  NULL,
  PRIMARY KEY (`id`),
  KEY `fk_pago_venta`      (`venta_id`),
  KEY `fk_pago_forma`      (`forma_pago_id`),
  KEY `fk_pago_usuario`    (`created_by`),
  CONSTRAINT `fk_pago_venta`   FOREIGN KEY (`venta_id`)     REFERENCES `ventas`     (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pago_forma`   FOREIGN KEY (`forma_pago_id`) REFERENCES `formas_pago`(`id`),
  CONSTRAINT `fk_pago_usuario` FOREIGN KEY (`created_by`)   REFERENCES `usuarios`   (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- devoluciones
CREATE TABLE IF NOT EXISTS `devoluciones` (
  `id`          INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `numero`      VARCHAR(30)       NOT NULL,
  `venta_id`    INT UNSIGNED      NOT NULL,
  `cliente_id`  INT UNSIGNED      NOT NULL,
  `almacen_id`  SMALLINT UNSIGNED NOT NULL,
  `motivo`      TEXT              NULL,
  `forma_pago_id` TINYINT UNSIGNED NULL,
  `turno_id`    INT UNSIGNED      NULL,
  `total`       DECIMAL(12,2)     NOT NULL DEFAULT 0.00,
  `estado`      ENUM('completada','anulada') NOT NULL DEFAULT 'completada',
  `created_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`  INT UNSIGNED      NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_devoluciones_numero` (`numero`),
  KEY `fk_dev_venta`    (`venta_id`),
  KEY `fk_dev_cliente`  (`cliente_id`),
  KEY `fk_dev_almacen`  (`almacen_id`),
  KEY `fk_dev_forma_pago` (`forma_pago_id`),
  KEY `fk_dev_turno`    (`turno_id`),
  KEY `fk_dev_usuario`  (`created_by`),
  CONSTRAINT `fk_dev_venta`   FOREIGN KEY (`venta_id`)   REFERENCES `ventas`   (`id`),
  CONSTRAINT `fk_dev_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `fk_dev_almacen` FOREIGN KEY (`almacen_id`) REFERENCES `almacenes`(`id`),
  CONSTRAINT `fk_dev_forma_pago` FOREIGN KEY (`forma_pago_id`) REFERENCES `formas_pago` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_dev_turno`   FOREIGN KEY (`turno_id`)   REFERENCES `cajas_turnos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_dev_usuario` FOREIGN KEY (`created_by`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- devoluciones_detalle
CREATE TABLE IF NOT EXISTS `devoluciones_detalle` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `devolucion_id`    INT UNSIGNED  NOT NULL,
  `venta_detalle_id` INT UNSIGNED  NULL,
  `producto_id`      INT UNSIGNED  NOT NULL,
  `variante_id`      INT UNSIGNED  NULL,
  `lote_id`          INT UNSIGNED  NULL,
  `cantidad`         DECIMAL(12,3) NOT NULL,
  `precio_unitario`  DECIMAL(12,2) NOT NULL,
  `subtotal`         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `fk_devd_devolucion`     (`devolucion_id`),
  KEY `fk_devd_venta_detalle`  (`venta_detalle_id`),
  KEY `fk_devd_producto`       (`producto_id`),
  KEY `fk_devd_variante`       (`variante_id`),
  KEY `fk_devd_lote`           (`lote_id`),
  CONSTRAINT `fk_devd_devolucion`    FOREIGN KEY (`devolucion_id`)    REFERENCES `devoluciones`       (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_devd_venta_detalle` FOREIGN KEY (`venta_detalle_id`) REFERENCES `ventas_detalle`     (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_devd_producto`      FOREIGN KEY (`producto_id`)      REFERENCES `productos`          (`id`),
  CONSTRAINT `fk_devd_variante`      FOREIGN KEY (`variante_id`)      REFERENCES `producto_variantes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_devd_lote`          FOREIGN KEY (`lote_id`)          REFERENCES `producto_lotes`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- cuentas_por_cobrar
CREATE TABLE IF NOT EXISTS `cuentas_por_cobrar` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `venta_id`         INT UNSIGNED  NOT NULL,
  `cliente_id`       INT UNSIGNED  NOT NULL,
  `monto_total`      DECIMAL(12,2) NOT NULL,
  `monto_pagado`     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `saldo`            DECIMAL(12,2) NOT NULL,
  `fecha_vencimiento` DATE         NULL,
  `estado`           ENUM('pendiente','parcial','pagada','vencida') NOT NULL DEFAULT 'pendiente',
  `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by`       INT UNSIGNED  NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cxc_venta` (`venta_id`),
  KEY `fk_cxc_cliente`  (`cliente_id`),
  KEY `fk_cxc_usuario`  (`created_by`),
  KEY `idx_cxc_estado`  (`estado`),
  CONSTRAINT `fk_cxc_venta`   FOREIGN KEY (`venta_id`)   REFERENCES `ventas`  (`id`),
  CONSTRAINT `fk_cxc_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes`(`id`),
  CONSTRAINT `fk_cxc_usuario` FOREIGN KEY (`created_by`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- abonos_cxc
CREATE TABLE IF NOT EXISTS `abonos_cxc` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `cxc_id`       INT UNSIGNED  NOT NULL,
  `forma_pago_id` TINYINT UNSIGNED NOT NULL,
  `monto`        DECIMAL(12,2) NOT NULL,
  `referencia`   VARCHAR(100)  NULL,
  `notas`        TEXT          NULL,
  `created_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by`   INT UNSIGNED  NULL,
  PRIMARY KEY (`id`),
  KEY `fk_abo_cxc`     (`cxc_id`),
  KEY `fk_abo_forma`   (`forma_pago_id`),
  KEY `fk_abo_usuario` (`created_by`),
  CONSTRAINT `fk_abo_cxc`     FOREIGN KEY (`cxc_id`)      REFERENCES `cuentas_por_cobrar`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_abo_forma`   FOREIGN KEY (`forma_pago_id`) REFERENCES `formas_pago`      (`id`),
  CONSTRAINT `fk_abo_usuario` FOREIGN KEY (`created_by`)   REFERENCES `usuarios`          (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- VISTAS
-- =============================================================================

CREATE OR REPLACE VIEW `v_existencias_valorizadas` AS
SELECT
  p.id,
  p.sku,
  p.nombre,
  p.codigo_barras,
  c.nombre           AS categoria,
  a.nombre           AS almacen,
  s.nombre           AS sucursal,
  e.cantidad,
  e.costo_promedio,
  (e.cantidad * e.costo_promedio)                        AS valor_total,
  p.stock_minimo,
  p.punto_reorden,
  p.precio_venta,
  ((p.precio_venta - e.costo_promedio) * e.cantidad)    AS ganancia_potencial
FROM `existencias` e
JOIN `productos`  p ON e.producto_id  = p.id
JOIN `almacenes`  a ON e.almacen_id   = a.id
JOIN `sucursales` s ON a.sucursal_id  = s.id
LEFT JOIN `categorias` c ON p.categoria_id = c.id
WHERE p.deleted_at IS NULL;

CREATE OR REPLACE VIEW `v_alertas_stock_bajo` AS
SELECT
  p.id,
  p.sku,
  p.nombre,
  a.id   AS almacen_id,
  a.nombre AS almacen,
  e.cantidad,
  p.stock_minimo,
  p.punto_reorden,
  CASE
    WHEN e.cantidad <= 0                                           THEN 'sin_existencias'
    WHEN e.cantidad <= p.stock_minimo                             THEN 'stock_bajo'
    WHEN p.punto_reorden > 0 AND e.cantidad <= p.punto_reorden   THEN 'punto_reorden'
    ELSE 'normal'
  END AS estado_stock
FROM `existencias` e
JOIN `productos` p ON e.producto_id = p.id
JOIN `almacenes` a ON e.almacen_id  = a.id
WHERE p.deleted_at IS NULL
  AND (e.cantidad <= p.stock_minimo
    OR (p.punto_reorden > 0 AND e.cantidad <= p.punto_reorden));

-- =============================================================================
-- NOTA: las existencias se actualizan exclusivamente desde StockService.
-- No crear triggers sobre movimientos_inventario (provocaría doble aplicación
-- de cantidades y corrompería el costo promedio ponderado).
-- =============================================================================

-- =============================================================================
SET foreign_key_checks = 1;
-- FIN schema.sql
-- =============================================================================
