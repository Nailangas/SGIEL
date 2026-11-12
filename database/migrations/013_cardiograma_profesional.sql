-- Prepared only; verify backup and MySQL compatibility before deployment.
-- CU-35 / T33: Incorpora cardiólogo firmante y matrícula profesional al estudio cardiológico de forma idempotente en MySQL 8.4.
-- Requiere validación previa de tipos por el administrador; no modifica silenciosamente longitudes existentes.

-- 1. Columna cardiologo_firmante (VARCHAR(100) NULL)
SET @sql_cardiologo = (
    SELECT IF(
        EXISTS (
            SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'estudio_cardiograma'
              AND COLUMN_NAME = 'cardiologo_firmante'
        ),
        'SELECT \'Column cardiologo_firmante already exists in estudio_cardiograma; no-op\' AS noop',
        'ALTER TABLE `estudio_cardiograma` ADD COLUMN `cardiologo_firmante` VARCHAR(100) NULL AFTER `fecha_estudio`'
    )
);
PREPARE stmt FROM @sql_cardiologo;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Columna matricula_profesional (VARCHAR(40) NULL)
SET @sql_matricula = (
    SELECT IF(
        EXISTS (
            SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'estudio_cardiograma'
              AND COLUMN_NAME = 'matricula_profesional'
        ),
        'SELECT \'Column matricula_profesional already exists in estudio_cardiograma; no-op\' AS noop',
        'ALTER TABLE `estudio_cardiograma` ADD COLUMN `matricula_profesional` VARCHAR(40) NULL AFTER `cardiologo_firmante`'
    )
);
PREPARE stmt FROM @sql_matricula;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
