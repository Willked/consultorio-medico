-- ==========================================================================
-- Sistema de Gestión de Citas Médicas
-- Script de inicialización de la base de datos
-- ==========================================================================

CREATE DATABASE IF NOT EXISTS `consultorio_medico`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `consultorio_medico`;

-- --------------------------------------------------------------------------
-- Módulo de pacientes
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pacientes` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tipo_documento`   VARCHAR(10)  NOT NULL DEFAULT 'CC',
    `documento`        VARCHAR(20)  NOT NULL,
    `nombres`          VARCHAR(100) NOT NULL,
    `apellidos`        VARCHAR(100) NOT NULL,
    `fecha_nacimiento` DATE         NOT NULL,
    `genero`           VARCHAR(20)  NOT NULL,
    `telefono`         VARCHAR(20)  NOT NULL,
    `email`            VARCHAR(120) DEFAULT NULL,
    `direccion`        VARCHAR(150) DEFAULT NULL,
    `alergias`         TEXT         DEFAULT NULL,
    `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_pacientes_documento` (`documento`),
    KEY `idx_pacientes_apellidos_nombres` (`apellidos`, `nombres`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Módulo de médicos
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medicos` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `documento`    VARCHAR(20)  NOT NULL,
    `nombres`      VARCHAR(100) NOT NULL,
    `apellidos`    VARCHAR(100) NOT NULL,
    `especialidad` VARCHAR(100) NOT NULL,
    `telefono`     VARCHAR(20)  NOT NULL,
    `email`        VARCHAR(120) NOT NULL,
    `direccion`    VARCHAR(150) DEFAULT NULL,
    `estado`       ENUM('Activo', 'Inactivo') NOT NULL DEFAULT 'Activo',
    `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_medicos_documento` (`documento`),
    KEY `idx_medicos_apellidos_nombres` (`apellidos`, `nombres`),
    KEY `idx_medicos_especialidad` (`especialidad`),
    KEY `idx_medicos_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Módulo de citas
-- --------------------------------------------------------------------------
-- La prevención de citas simultáneas para un mismo médico se valida en la
-- aplicación (una cita cancelada no debe bloquear la disponibilidad, algo que
-- un índice UNIQUE sobre medico_id + fecha + hora no permitiría).
CREATE TABLE IF NOT EXISTS `citas` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `paciente_id` INT UNSIGNED NOT NULL,
    `medico_id`   INT UNSIGNED NOT NULL,
    `fecha`       DATE         NOT NULL,
    `hora`        TIME         NOT NULL,
    `motivo`      VARCHAR(500) NOT NULL,
    `estado`      ENUM('Pendiente', 'Confirmada', 'Atendida', 'Cancelada')
                               NOT NULL DEFAULT 'Pendiente',
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_citas_paciente` (`paciente_id`),
    KEY `idx_citas_medico_fecha_hora` (`medico_id`, `fecha`, `hora`),
    KEY `idx_citas_fecha` (`fecha`),
    KEY `idx_citas_estado` (`estado`),
    CONSTRAINT `fk_citas_paciente`
        FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_citas_medico`
        FOREIGN KEY (`medico_id`) REFERENCES `medicos` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
