-- Migración 034: Nivel 1 Secretario Administrativo Institucional Asistido por IA Local (M12)
-- Idempotente para MySQL 8.4 sin alterar registros existentes de memoria_anual_ia.

SET @db := DATABASE();

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'memoria_anual_ia' AND COLUMN_NAME = 'tipo_plantilla') = 0,
    "ALTER TABLE `memoria_anual_ia` ADD COLUMN `tipo_plantilla` VARCHAR(64) NOT NULL DEFAULT 'memoria_anual_dgpjrp' AFTER `anio_ejercicio`",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'memoria_anual_ia' AND COLUMN_NAME = 'periodo_mes') = 0,
    "ALTER TABLE `memoria_anual_ia` ADD COLUMN `periodo_mes` TINYINT NOT NULL DEFAULT 0 AFTER `tipo_plantilla`",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'memoria_anual_ia' AND COLUMN_NAME = 'periodo_etiqueta') = 0,
    "ALTER TABLE `memoria_anual_ia` ADD COLUMN `periodo_etiqueta` VARCHAR(80) DEFAULT NULL AFTER `periodo_mes`",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'memoria_anual_ia' AND COLUMN_NAME = 'notas_crudas') = 0,
    "ALTER TABLE `memoria_anual_ia` ADD COLUMN `notas_crudas` MEDIUMTEXT DEFAULT NULL AFTER `prompt_metricas_anonimas`",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'memoria_anual_ia' AND COLUMN_NAME = 'incluir_ddjj_polizas') = 0,
    "ALTER TABLE `memoria_anual_ia` ADD COLUMN `incluir_ddjj_polizas` TINYINT(1) NOT NULL DEFAULT 1 AFTER `notas_crudas`",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'memoria_anual_ia' AND COLUMN_NAME = 'incluir_cuadros_estadisticos') = 0,
    "ALTER TABLE `memoria_anual_ia` ADD COLUMN `incluir_cuadros_estadisticos` TINYINT(1) NOT NULL DEFAULT 0 AFTER `incluir_ddjj_polizas`",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'memoria_anual_ia' AND COLUMN_NAME = 'datos_complementarios_json') = 0,
    "ALTER TABLE `memoria_anual_ia` ADD COLUMN `datos_complementarios_json` JSON DEFAULT NULL AFTER `incluir_cuadros_estadisticos`",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'memoria_anual_ia' AND COLUMN_NAME = 'generado_fallback') = 0,
    "ALTER TABLE `memoria_anual_ia` ADD COLUMN `generado_fallback` TINYINT(1) NOT NULL DEFAULT 0 AFTER `datos_complementarios_json`",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'memoria_anual_ia' AND INDEX_NAME = 'idx_memoria_plantilla_periodo') = 0,
    "ALTER TABLE `memoria_anual_ia` ADD KEY `idx_memoria_plantilla_periodo` (`anio_ejercicio`, `tipo_plantilla`, `periodo_mes`)",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = @db AND TABLE_NAME = 'memoria_anual_ia' AND CONSTRAINT_NAME = 'chk_memoria_periodo_mes') = 0,
    "ALTER TABLE `memoria_anual_ia` ADD CONSTRAINT `chk_memoria_periodo_mes` CHECK (`periodo_mes` BETWEEN 0 AND 12)",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = @db AND TABLE_NAME = 'memoria_anual_ia' AND CONSTRAINT_NAME = 'chk_memoria_ddjj_flag') = 0,
    "ALTER TABLE `memoria_anual_ia` ADD CONSTRAINT `chk_memoria_ddjj_flag` CHECK (`incluir_ddjj_polizas` IN (0,1))",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = @db AND TABLE_NAME = 'memoria_anual_ia' AND CONSTRAINT_NAME = 'chk_memoria_cuadros_flag') = 0,
    "ALTER TABLE `memoria_anual_ia` ADD CONSTRAINT `chk_memoria_cuadros_flag` CHECK (`incluir_cuadros_estadisticos` IN (0,1))",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = @db AND TABLE_NAME = 'memoria_anual_ia' AND CONSTRAINT_NAME = 'chk_memoria_fallback_flag') = 0,
    "ALTER TABLE `memoria_anual_ia` ADD CONSTRAINT `chk_memoria_fallback_flag` CHECK (`generado_fallback` IN (0,1))",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
