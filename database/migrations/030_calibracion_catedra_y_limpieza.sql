-- ==============================================================================
-- SGIEL - Migración 030: Calibración de Parámetros de Cátedra y Limpieza de Columna Fantasma
-- ==============================================================================

-- 1. Calibración oficial de parámetros
UPDATE parametro_sistema
SET vacante_horas = 120,
    alerta_seguro_dias = 15,
    ia_timeout_segundos = 15
WHERE id = 1;

-- 2. Eliminación segura de la columna huérfana pin_hash en personal_voluntario
DELIMITER $$

DROP PROCEDURE IF EXISTS drop_col_if_exists$$
CREATE PROCEDURE drop_col_if_exists(
    IN p_table VARCHAR(64),
    IN p_column VARCHAR(64)
)
BEGIN
    IF EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND COLUMN_NAME = p_column
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` DROP COLUMN `', p_column, '`');
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

CALL drop_col_if_exists('personal_voluntario', 'pin_hash')$$

DROP PROCEDURE IF EXISTS drop_col_if_exists$$

DELIMITER ;
