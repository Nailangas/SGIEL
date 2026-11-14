-- Prepared migration only; do NOT execute automatically without verified backup.
-- CU-33 / T35: Reconciliación del contrato canónico de alergia_infante para MySQL 8.4.
-- Requisitos administrativos de despliegue:
-- 1. Respaldo previo completo de la base de datos (MySQL DDL es no transaccional).
-- 2. Ejecución previa de database/preflight/medical_contract.sql para validar metadatos.
-- 3. Cuenta administrativa con privilegios CREATE ROUTINE, ALTER y DROP en el esquema.
-- 4. No requiere privilegios DDL para la cuenta de la aplicación web.
-- 5. No incluye eliminación automática de rutina (sin DROP PROCEDURE en todo el script):
--    la rutina sgiel_migrate_014 se retiene intencionalmente tras su ejecución para auditoría
--    e inspección manual del DBA. Una re-ejecución sin limpieza manual previa provocará
--    colisión en CREATE PROCEDURE fallando de forma segura (fail-closed).

DELIMITER $$

CREATE PROCEDURE sgiel_migrate_014()
BEGIN
    DECLARE v_active_db VARCHAR(255);
    DECLARE v_table_count INT DEFAULT 0;
    DECLARE v_variant_cols INT DEFAULT 0;
    DECLARE v_col_valid INT DEFAULT 0;
    DECLARE v_severidad_type VARCHAR(255);
    DECLARE v_severidad_nullable VARCHAR(10);
    DECLARE v_severidad_default VARCHAR(255);
    DECLARE v_activa_count INT DEFAULT 0;
    DECLARE v_activa_type VARCHAR(255);
    DECLARE v_activa_nullable VARCHAR(10);
    DECLARE v_activa_default VARCHAR(255);
    DECLARE v_activa_check_count INT DEFAULT 0;
    DECLARE v_activa_check_clause TEXT;
    DECLARE v_needs_enum_alter BOOLEAN DEFAULT FALSE;
    DECLARE v_needs_activa_add BOOLEAN DEFAULT FALSE;

    -- 1. Validar que exista una base de datos activa seleccionada
    SET v_active_db = DATABASE();
    IF v_active_db IS NULL OR v_active_db = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 014: No hay base de datos activa seleccionada (DATABASE() IS NULL).';
    END IF;

    -- 2. Validar que la tabla alergia_infante exista en el esquema activo
    SELECT COUNT(*) INTO v_table_count
    FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'alergia_infante';

    IF v_table_count = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 014: La tabla alergia_infante no existe en la base de datos activa.';
    END IF;

    -- 3. Guard: abortar si existen columnas variantes de la aplicación (entorno desconocido)
    SELECT COUNT(*) INTO v_variant_cols
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'alergia_infante'
      AND COLUMN_NAME IN ('alergeno_prohibido', 'dieta_sustituta', 'nivel_gravedad');

    IF v_variant_cols > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 014: Columnas variantes de aplicacion detectadas en alergia_infante. Requiere intervencion manual.';
    END IF;

    -- 4. Validar tipos, nulabilidad y ausencia de DEFAULT inesperado en columnas canónicas base antes de DDL
    SELECT COUNT(*) INTO v_col_valid
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'alergia_infante'
      AND COLUMN_NAME = 'id_alergia'
      AND DATA_TYPE = 'int'
      AND IS_NULLABLE = 'NO'
      AND COLUMN_DEFAULT IS NULL;
    IF v_col_valid = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 014: Columna id_alergia no cumple definicion int NOT NULL sin DEFAULT.';
    END IF;

    SELECT COUNT(*) INTO v_col_valid
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'alergia_infante'
      AND COLUMN_NAME = 'id_ficha'
      AND DATA_TYPE = 'int'
      AND IS_NULLABLE = 'NO'
      AND COLUMN_DEFAULT IS NULL;
    IF v_col_valid = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 014: Columna id_ficha no cumple definicion int NOT NULL sin DEFAULT.';
    END IF;

    SELECT COUNT(*) INTO v_col_valid
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'alergia_infante'
      AND COLUMN_NAME = 'alergeno'
      AND DATA_TYPE = 'varchar'
      AND CHARACTER_MAXIMUM_LENGTH = 100
      AND IS_NULLABLE = 'NO'
      AND COLUMN_DEFAULT IS NULL;
    IF v_col_valid = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 014: Columna alergeno no cumple definicion varchar(100) NOT NULL sin DEFAULT.';
    END IF;

    SELECT COUNT(*) INTO v_col_valid
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'alergia_infante'
      AND COLUMN_NAME = 'menu_sustituto_indicado'
      AND DATA_TYPE = 'varchar'
      AND CHARACTER_MAXIMUM_LENGTH = 255
      AND IS_NULLABLE = 'NO'
      AND COLUMN_DEFAULT IS NULL;
    IF v_col_valid = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 014: Columna menu_sustituto_indicado no cumple definicion varchar(255) NOT NULL sin DEFAULT.';
    END IF;

    -- 5. Validar definición exacta de columna severidad (NOT NULL, sin DEFAULT silencioso, comparación BINARY)
    SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
    INTO v_severidad_type, v_severidad_nullable, v_severidad_default
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'alergia_infante'
      AND COLUMN_NAME = 'severidad'
    LIMIT 1;

    IF v_severidad_nullable <> 'NO' OR v_severidad_default IS NOT NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 014: severidad debe ser NOT NULL y sin DEFAULT previo.';
    END IF;

    IF BINARY v_severidad_type = BINARY 'enum(\'Leve\',\'Moderada\',\'Severa Anafilaxia\')' THEN
        SET v_needs_enum_alter = TRUE;
    ELSEIF BINARY v_severidad_type = BINARY 'enum(\'Leve\',\'Moderada\',\'Severa Anafilaxia\',\'Severa\')' THEN
        SET v_needs_enum_alter = FALSE;
    ELSE
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 014: Tipo de columna severidad desconocido o incompatible.';
    END IF;

    -- 6. Validar estado, tipo exacto y restricción CHECK de columna activa
    SELECT COUNT(*) INTO v_activa_count
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'alergia_infante'
      AND COLUMN_NAME = 'activa';

    IF v_activa_count = 0 THEN
        SET v_needs_activa_add = TRUE;
    ELSE
        SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
        INTO v_activa_type, v_activa_nullable, v_activa_default
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = v_active_db
          AND TABLE_NAME = 'alergia_infante'
          AND COLUMN_NAME = 'activa'
        LIMIT 1;

        IF BINARY v_activa_type <> BINARY 'tinyint(1)'
           OR v_activa_nullable <> 'NO'
           OR COALESCE(v_activa_default, '') NOT IN ('1', '\'1\'') THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Error migración 014: Columna activa existente incompatible (requiere tinyint(1) NOT NULL DEFAULT 1).';
        END IF;

        -- Validar que la restricción CHECK chk_alergia_activa exista, esté enforzada y tenga forma semántica exacta
        SELECT COUNT(*), MAX(cc.CHECK_CLAUSE)
        INTO v_activa_check_count, v_activa_check_clause
        FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS tc
        JOIN INFORMATION_SCHEMA.CHECK_CONSTRAINTS cc
          ON tc.CONSTRAINT_SCHEMA = cc.CONSTRAINT_SCHEMA
         AND tc.CONSTRAINT_NAME = cc.CONSTRAINT_NAME
        WHERE tc.TABLE_SCHEMA = v_active_db
          AND tc.TABLE_NAME = 'alergia_infante'
          AND tc.CONSTRAINT_NAME = 'chk_alergia_activa'
          AND tc.CONSTRAINT_TYPE = 'CHECK'
          AND tc.ENFORCED = 'YES';

        IF v_activa_check_count <> 1 OR v_activa_check_clause IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Error migración 014: Falta restriccion CHECK chk_alergia_activa unica y enforzada en activa.';
        END IF;

        IF BINARY REGEXP_REPLACE(LOWER(v_activa_check_clause), '[[:space:]`()]', '') <> BINARY 'activain0,1'
           OR v_activa_check_clause LIKE '%OR%'
           OR v_activa_check_clause LIKE '%AND%'
           OR v_activa_check_clause LIKE '%2%' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Error migración 014: Clausula CHECK chk_alergia_activa no coincide con forma semantica activa in (0,1).';
        END IF;
        SET v_needs_activa_add = FALSE;
    END IF;

    -- Prevalidación completa finalizada. Ejecutar DDL aditivo únicamente si todo es válido.

    -- 7. Modificar severidad para añadir 4.º valor ENUM ('Severa')
    IF v_needs_enum_alter THEN
        ALTER TABLE `alergia_infante`
            MODIFY COLUMN `severidad` enum('Leve','Moderada','Severa Anafilaxia','Severa') NOT NULL;
    END IF;

    -- 8. Incorporar columna activa con valor predeterminado 1 y CHECK
    IF v_needs_activa_add THEN
        ALTER TABLE `alergia_infante`
            ADD COLUMN `activa` tinyint(1) NOT NULL DEFAULT '1' AFTER `menu_sustituto_indicado`,
            ADD CONSTRAINT `chk_alergia_activa` CHECK (`activa` in (0,1));
    END IF;

    -- Mensaje de confirmación en caso de que ambas modificaciones fueran no-op
    IF NOT v_needs_enum_alter AND NOT v_needs_activa_add THEN
        SELECT 'Migración 014 no-op: el esquema ya se encuentra en el estado canónico objetivo.' AS resultado;
    ELSE
        SELECT 'Migración 014 ejecutada exitosamente: esquema alergia_infante reconciliado.' AS resultado;
    END IF;

END$$

DELIMITER ;

CALL sgiel_migrate_014();

-- La rutina sgiel_migrate_014 se retiene intencionalmente tras la ejecución
-- para permitir la inspección manual del DBA y su eliminación explícita tras verificar el éxito.
-- Una re-ejecución sin limpieza manual previa provocará colisión en CREATE PROCEDURE,
-- fallando de forma segura (fail-closed).
