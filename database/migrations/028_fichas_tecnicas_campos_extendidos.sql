-- ==============================================================================
-- SGIEL - Migracion 028: Extension aditiva idempotente para Fichas Tecnicas
-- Personal Voluntario, Tutores Responsables, Infantes y Tablas Clinicas 3FN
-- ==============================================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS add_col_if_missing$$
CREATE PROCEDURE add_col_if_missing(
    IN p_table VARCHAR(64),
    IN p_column VARCHAR(64),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND COLUMN_NAME = p_column
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

DROP PROCEDURE IF EXISTS sgiel_migrate_028$$
CREATE PROCEDURE sgiel_migrate_028()
BEGIN
    -- 1. personal_voluntario
    CALL add_col_if_missing('personal_voluntario', 'fecha_nacimiento', 'DATE NULL');
    CALL add_col_if_missing('personal_voluntario', 'fecha_ingreso', 'DATE NULL');
    CALL add_col_if_missing('personal_voluntario', 'fecha_baja', 'DATE NULL');
    CALL add_col_if_missing('personal_voluntario', 'estado', 'VARCHAR(20) NULL DEFAULT \'Activo\'');
    CALL add_col_if_missing('personal_voluntario', 'pin_hash', 'VARCHAR(255) NULL');

    -- 2. tutor_responsable
    CALL add_col_if_missing('tutor_responsable', 'domicilio', 'VARCHAR(150) NULL');
    CALL add_col_if_missing('tutor_responsable', 'email', 'VARCHAR(120) NULL');
    CALL add_col_if_missing('tutor_responsable', 'observaciones', 'TEXT NULL');

    -- 3. infante
    CALL add_col_if_missing('infante', 'fecha_alta', 'DATE NULL');
    CALL add_col_if_missing('infante', 'fecha_baja', 'DATE NULL');
    CALL add_col_if_missing('infante', 'motivo_baja', 'VARCHAR(255) NULL');
    CALL add_col_if_missing('infante', 'autorizados_retiro', 'TEXT NULL');
    CALL add_col_if_missing('infante', 'observaciones_pedagogicas', 'TEXT NULL');
    CALL add_col_if_missing('infante', 'estado', 'VARCHAR(50) NULL DEFAULT \'Matriculado\'');

    -- 4. Tablas clinicas 3FN
    CALL add_col_if_missing('ficha_medica', 'obs_psicopedagogica_confidencial', 'TEXT NULL');
    CALL add_col_if_missing('ficha_medica', 'derivacion', 'VARCHAR(100) NULL');

    CALL add_col_if_missing('alergia_infante', 'protocolo_emergencia', 'TEXT NULL');
    CALL add_col_if_missing('alergia_infante', 'menu_sustituto_obligatorio', 'VARCHAR(255) NULL');
    CALL add_col_if_missing('alergia_infante', 'gravedad', 'VARCHAR(50) NULL');

    CALL add_col_if_missing('vacuna_infante', 'vacuna', 'VARCHAR(100) NULL');
    CALL add_col_if_missing('vacuna_infante', 'efector', 'VARCHAR(100) NULL');
    CALL add_col_if_missing('vacuna_infante', 'estado', 'VARCHAR(50) NULL');

    CALL add_col_if_missing('apto_fisico', 'resultado', 'VARCHAR(100) NULL');
    CALL add_col_if_missing('apto_fisico', 'medico_firmante', 'VARCHAR(100) NULL');

    CALL add_col_if_missing('estudio_cardiograma', 'resultado', 'VARCHAR(50) NULL');
    CALL add_col_if_missing('estudio_cardiograma', 'medico_cardiologo', 'VARCHAR(100) NULL');
END$$

DELIMITER ;

CALL sgiel_migrate_028();
DROP PROCEDURE IF EXISTS sgiel_migrate_028;
DROP PROCEDURE IF EXISTS add_col_if_missing;

CREATE OR REPLACE VIEW certificado_apto_fisico AS
SELECT 
    id_apto AS id_certificado,
    id_ficha,
    fecha_emision,
    fecha_vencimiento,
    COALESCE(resultado, observaciones) AS resultado,
    COALESCE(medico_firmante, CONCAT(profesional_firmante, ' (', matricula_profesional, ')')) AS medico_firmante
FROM apto_fisico;
