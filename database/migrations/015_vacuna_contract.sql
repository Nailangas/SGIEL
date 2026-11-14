-- Prepared migration only; do NOT execute automatically without verified backup.
-- CU-32 / T36: Reconciliación del contrato canónico de vacuna_infante para MySQL 8.4.
-- Requisitos administrativos de despliegue:
-- 1. Respaldo previo completo de la base de datos (MySQL DDL es no transaccional).
-- 2. Ejecución previa de database/preflight/vaccine_contract.sql para validar metadatos.
-- 3. Cuenta administrativa con privilegios CREATE ROUTINE, ALTER y DROP en el esquema.
-- 4. No requiere privilegios DDL para la cuenta de la aplicación web.
-- 5. No incluye eliminación automática de rutina (sin DROP PROCEDURE en todo el script):
--    la rutina sgiel_migrate_015 se retiene intencionalmente tras su ejecución para auditoría
--    e inspección manual del DBA. Una re-ejecución sin limpieza manual previa provocará
--    colisión en CREATE PROCEDURE fallando de forma segura (fail-closed).
-- 6. Preservación histórica: las filas existentes en la base canónica que ya cuentan con
--    fecha_aplicacion real adquieren el estado predeterminado 'Aplicada' sin inventar fechas ni datos clínicos.
-- 7. Invariante de estado/fecha: chk_vacuna_estado_fecha exige que toda dosis 'Aplicada'
--    posea fecha_aplicacion NOT NULL y toda dosis 'Pendiente' posea fecha_aplicacion IS NULL.
-- 8. Fail-closed: todas las guardas estructurales de tipo de tabla, motor InnoDB,
--    columnas permitidas, atributos de columnas, clave primaria, clave única ordenada,
--    clave foránea e integridad referencial se validan estrictamente antes de cualquier DDL.

DELIMITER $$

CREATE PROCEDURE sgiel_migrate_015()
BEGIN
    DECLARE v_active_db VARCHAR(255);
    DECLARE v_table_count INT DEFAULT 0;
    DECLARE v_table_type VARCHAR(64);
    DECLARE v_table_engine VARCHAR(64);
    DECLARE v_generated_cols INT DEFAULT 0;
    DECLARE v_unexpected_cols INT DEFAULT 0;
    DECLARE v_col_valid INT DEFAULT 0;
    DECLARE v_pk_col_count INT DEFAULT 0;
    DECLARE v_pk_exact_col VARCHAR(64);
    DECLARE v_unique_constraint_count INT DEFAULT 0;
    DECLARE v_unique_name VARCHAR(64);
    DECLARE v_unique_col_count INT DEFAULT 0;
    DECLARE v_uk_col1 VARCHAR(64);
    DECLARE v_uk_col2 VARCHAR(64);
    DECLARE v_uk_col3 VARCHAR(64);
    DECLARE v_stat_count INT DEFAULT 0;
    DECLARE v_stat_subpart INT DEFAULT 0;
    DECLARE v_stat_expr INT DEFAULT 0;
    DECLARE v_fk_constraint_count INT DEFAULT 0;
    DECLARE v_fk_name VARCHAR(64);
    DECLARE v_fk_col_count INT DEFAULT 0;
    DECLARE v_fk_col VARCHAR(64);
    DECLARE v_fk_ref_schema VARCHAR(64);
    DECLARE v_fk_ref_table VARCHAR(64);
    DECLARE v_fk_ref_col VARCHAR(64);
    DECLARE v_ref_count INT DEFAULT 0;
    DECLARE v_fecha_data_type VARCHAR(64);
    DECLARE v_fecha_col_type VARCHAR(64);
    DECLARE v_fecha_nullable VARCHAR(10);
    DECLARE v_fecha_default VARCHAR(255);
    DECLARE v_estado_count INT DEFAULT 0;
    DECLARE v_estado_data_type VARCHAR(64);
    DECLARE v_estado_type VARCHAR(255);
    DECLARE v_estado_nullable VARCHAR(10);
    DECLARE v_estado_default VARCHAR(255);
    DECLARE v_lote_count INT DEFAULT 0;
    DECLARE v_lote_data_type VARCHAR(64);
    DECLARE v_lote_type VARCHAR(255);
    DECLARE v_lote_nullable VARCHAR(10);
    DECLARE v_lote_default VARCHAR(255);
    DECLARE v_centro_count INT DEFAULT 0;
    DECLARE v_centro_data_type VARCHAR(64);
    DECLARE v_centro_type VARCHAR(255);
    DECLARE v_centro_nullable VARCHAR(10);
    DECLARE v_centro_default VARCHAR(255);
    DECLARE v_inconsistent_rows INT DEFAULT 0;
    DECLARE v_check_count INT DEFAULT 0;
    DECLARE v_check_clause TEXT;
    DECLARE v_needs_fecha_alter BOOLEAN DEFAULT FALSE;
    DECLARE v_needs_estado_add BOOLEAN DEFAULT FALSE;
    DECLARE v_needs_lote_add BOOLEAN DEFAULT FALSE;
    DECLARE v_needs_centro_add BOOLEAN DEFAULT FALSE;
    DECLARE v_needs_check_add BOOLEAN DEFAULT FALSE;

    -- 1. Validar que exista una base de datos activa seleccionada
    SET v_active_db = DATABASE();
    IF v_active_db IS NULL OR v_active_db = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: No hay base de datos activa seleccionada (DATABASE() IS NULL).';
    END IF;

    -- 2. Validar que la tabla vacuna_infante exista en el esquema activo
    SELECT COUNT(*) INTO v_table_count
    FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante';

    IF v_table_count = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: La tabla vacuna_infante no existe en la base de datos activa.';
    END IF;

    -- 3. Validar tipo de tabla (BASE TABLE) y motor de almacenamiento InnoDB
    SELECT TABLE_TYPE, ENGINE
    INTO v_table_type, v_table_engine
    FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
    LIMIT 1;

    IF v_table_type <> 'BASE TABLE' OR BINARY LOWER(v_table_engine) <> 'innodb' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: vacuna_infante debe ser una tabla base con motor InnoDB.';
    END IF;

    -- 4. Guard: rechazar columnas generadas (virtuales o almacenadas)
    SELECT COUNT(*) INTO v_generated_cols
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND (EXTRA LIKE '%GENERATED%' OR (GENERATION_EXPRESSION IS NOT NULL AND GENERATION_EXPRESSION <> ''));

    IF v_generated_cols > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: vacuna_infante no admite columnas generadas virtuales o almacenadas.';
    END IF;

    -- 5. Guard allowlist canónica: rechazar cualquier columna ajena a la lista canónica (5 base + 3 opcionales = 8 columnas)
    SELECT COUNT(*) INTO v_unexpected_cols
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND COLUMN_NAME NOT IN ('id_vacuna', 'id_ficha', 'nombre_vacuna', 'dosis', 'fecha_aplicacion', 'estado_vacunacion', 'lote', 'centro_salud_efector');

    IF v_unexpected_cols > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: Se detectaron columnas inesperadas ajenas al contrato canónico en vacuna_infante.';
    END IF;

    -- 6. Validar columnas canónicas base id_vacuna, id_ficha, nombre_vacuna, dosis
    SELECT COUNT(*) INTO v_col_valid
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND COLUMN_NAME = 'id_vacuna'
      AND DATA_TYPE = 'int'
      AND COLUMN_TYPE = 'int'
      AND IS_NULLABLE = 'NO'
      AND EXTRA LIKE '%auto_increment%'
      AND COLUMN_DEFAULT IS NULL;
    IF v_col_valid = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: Columna id_vacuna no cumple definicion int NOT NULL AUTO_INCREMENT sin DEFAULT.';
    END IF;

    SELECT COUNT(*) INTO v_col_valid
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND COLUMN_NAME = 'id_ficha'
      AND DATA_TYPE = 'int'
      AND COLUMN_TYPE = 'int'
      AND IS_NULLABLE = 'NO'
      AND EXTRA NOT LIKE '%auto_increment%'
      AND COLUMN_DEFAULT IS NULL;
    IF v_col_valid = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: Columna id_ficha no cumple definicion int NOT NULL sin DEFAULT.';
    END IF;

    SELECT COUNT(*) INTO v_col_valid
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND COLUMN_NAME = 'nombre_vacuna'
      AND DATA_TYPE = 'varchar'
      AND CHARACTER_MAXIMUM_LENGTH = 100
      AND IS_NULLABLE = 'NO'
      AND COLUMN_DEFAULT IS NULL;
    IF v_col_valid = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: Columna nombre_vacuna no cumple definicion varchar(100) NOT NULL sin DEFAULT.';
    END IF;

    SELECT COUNT(*) INTO v_col_valid
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND COLUMN_NAME = 'dosis'
      AND DATA_TYPE = 'varchar'
      AND CHARACTER_MAXIMUM_LENGTH = 50
      AND IS_NULLABLE = 'NO'
      AND COLUMN_DEFAULT IS NULL;
    IF v_col_valid = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: Columna dosis no cumple definicion varchar(50) NOT NULL sin DEFAULT.';
    END IF;

    -- 7. Validar exact PRIMARY KEY on (id_vacuna)
    SELECT COUNT(*), MAX(COLUMN_NAME)
    INTO v_pk_col_count, v_pk_exact_col
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND CONSTRAINT_NAME = 'PRIMARY';

    IF v_pk_col_count <> 1 OR v_pk_exact_col <> 'id_vacuna' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: La clave primaria de vacuna_infante debe ser exactamente (id_vacuna).';
    END IF;

    -- 8. Validar forma ordenada exacta de UNIQUE KEY (id_ficha, nombre_vacuna, dosis) sin componentes extra, prefijos ni expresiones
    SELECT COUNT(*) INTO v_unique_constraint_count
    FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND CONSTRAINT_TYPE = 'UNIQUE';

    IF v_unique_constraint_count <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: vacuna_infante debe poseer exactamente una restriccion UNIQUE.';
    END IF;

    SELECT CONSTRAINT_NAME INTO v_unique_name
    FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND CONSTRAINT_TYPE = 'UNIQUE'
    LIMIT 1;

    SELECT COUNT(*) INTO v_unique_col_count
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND CONSTRAINT_NAME = v_unique_name;

    SELECT
        MAX(CASE WHEN ORDINAL_POSITION = 1 THEN COLUMN_NAME END),
        MAX(CASE WHEN ORDINAL_POSITION = 2 THEN COLUMN_NAME END),
        MAX(CASE WHEN ORDINAL_POSITION = 3 THEN COLUMN_NAME END)
    INTO v_uk_col1, v_uk_col2, v_uk_col3
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND CONSTRAINT_NAME = v_unique_name;

    IF v_unique_col_count <> 3
       OR v_uk_col1 <> 'id_ficha'
       OR v_uk_col2 <> 'nombre_vacuna'
       OR v_uk_col3 <> 'dosis' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: Clave unica de vacuna_infante debe tener la forma ordenada exacta (id_ficha, nombre_vacuna, dosis).';
    END IF;

    SELECT COUNT(*), COUNT(SUB_PART), COUNT(EXPRESSION)
    INTO v_stat_count, v_stat_subpart, v_stat_expr
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND INDEX_NAME = v_unique_name;

    IF v_stat_count <> 3 OR v_stat_subpart > 0 OR v_stat_expr > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: Clave unica no admite prefijos parciales ni expresiones funcionales.';
    END IF;

    -- 9. Validar foreign key única (id_ficha) referenciando a ficha_medica(id_ficha) en la base de datos activa
    SELECT COUNT(*) INTO v_fk_constraint_count
    FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND CONSTRAINT_TYPE = 'FOREIGN KEY';

    IF v_fk_constraint_count <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: vacuna_infante debe poseer exactamente una clave foranea.';
    END IF;

    SELECT CONSTRAINT_NAME INTO v_fk_name
    FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    LIMIT 1;

    SELECT COUNT(*) INTO v_fk_col_count
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND CONSTRAINT_NAME = v_fk_name;

    SELECT COLUMN_NAME, REFERENCED_TABLE_SCHEMA, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
    INTO v_fk_col, v_fk_ref_schema, v_fk_ref_table, v_fk_ref_col
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND CONSTRAINT_NAME = v_fk_name
      AND ORDINAL_POSITION = 1;

    IF v_fk_col_count <> 1
       OR v_fk_col <> 'id_ficha'
       OR v_fk_ref_schema <> v_active_db
       OR v_fk_ref_table <> 'ficha_medica'
       OR v_fk_ref_col <> 'id_ficha' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: Clave foranea de vacuna_infante debe ser (id_ficha) referenciando a ficha_medica(id_ficha) en la base activa.';
    END IF;

    SELECT COUNT(*) INTO v_ref_count
    FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND CONSTRAINT_NAME = v_fk_name
      AND REFERENCED_TABLE_NAME = 'ficha_medica';

    IF v_ref_count <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: Definicion referencial incompatible para fk_vacuna_ficha.';
    END IF;

    -- 10. Validar exhaustivamente columna fecha_aplicacion (DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT)
    SELECT DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
    INTO v_fecha_data_type, v_fecha_col_type, v_fecha_nullable, v_fecha_default
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND COLUMN_NAME = 'fecha_aplicacion'
    LIMIT 1;

    IF v_fecha_data_type IS NULL
       OR BINARY v_fecha_data_type <> BINARY 'date'
       OR BINARY v_fecha_col_type <> BINARY 'date'
       OR v_fecha_default IS NOT NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: Columna fecha_aplicacion debe ser de tipo date sin DEFAULT.';
    END IF;

    IF v_fecha_nullable = 'NO' THEN
        SET v_needs_fecha_alter = TRUE;
    ELSEIF v_fecha_nullable = 'YES' THEN
        SET v_needs_fecha_alter = FALSE;
    ELSE
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error migración 015: Nulabilidad de fecha_aplicacion incompatible o desconocida.';
    END IF;

    -- 11. Validar exhaustivamente columna estado_vacunacion (si existe, verificar tipo exacto, nullability y default)
    SELECT COUNT(*) INTO v_estado_count
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND COLUMN_NAME = 'estado_vacunacion';

    IF v_estado_count = 0 THEN
        SET v_needs_estado_add = TRUE;
    ELSE
        SELECT DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
        INTO v_estado_data_type, v_estado_type, v_estado_nullable, v_estado_default
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = v_active_db
          AND TABLE_NAME = 'vacuna_infante'
          AND COLUMN_NAME = 'estado_vacunacion'
        LIMIT 1;

        IF BINARY v_estado_data_type <> BINARY 'enum'
           OR BINARY v_estado_type <> BINARY 'enum(\'Aplicada\',\'Pendiente\')'
           OR v_estado_nullable <> 'NO'
           OR COALESCE(v_estado_default, '') NOT IN ('Aplicada', '\'Aplicada\'') THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Error migración 015: Columna estado_vacunacion existente incompatible (requiere enum(\'Aplicada\',\'Pendiente\') NOT NULL DEFAULT \'Aplicada\').';
        END IF;
        SET v_needs_estado_add = FALSE;
    END IF;

    -- 12. Validar exhaustivamente columna lote (si existe, tipo exacto varchar(40), NULLABLE=YES, DEFAULT NULL)
    SELECT COUNT(*) INTO v_lote_count
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND COLUMN_NAME = 'lote';

    IF v_lote_count = 0 THEN
        SET v_needs_lote_add = TRUE;
    ELSE
        SELECT DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
        INTO v_lote_data_type, v_lote_type, v_lote_nullable, v_lote_default
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = v_active_db
          AND TABLE_NAME = 'vacuna_infante'
          AND COLUMN_NAME = 'lote'
        LIMIT 1;

        IF BINARY v_lote_data_type <> BINARY 'varchar'
           OR BINARY v_lote_type <> BINARY 'varchar(40)'
           OR v_lote_nullable <> 'YES'
           OR v_lote_default IS NOT NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Error migración 015: Columna lote existente incompatible (requiere varchar(40) NULL DEFAULT NULL).';
        END IF;
        SET v_needs_lote_add = FALSE;
    END IF;

    -- 13. Validar exhaustivamente columna centro_salud_efector (si existe, tipo exacto varchar(100), NULLABLE=YES, DEFAULT NULL)
    SELECT COUNT(*) INTO v_centro_count
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_active_db
      AND TABLE_NAME = 'vacuna_infante'
      AND COLUMN_NAME = 'centro_salud_efector';

    IF v_centro_count = 0 THEN
        SET v_needs_centro_add = TRUE;
    ELSE
        SELECT DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
        INTO v_centro_data_type, v_centro_type, v_centro_nullable, v_centro_default
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = v_active_db
          AND TABLE_NAME = 'vacuna_infante'
          AND COLUMN_NAME = 'centro_salud_efector'
        LIMIT 1;

        IF BINARY v_centro_data_type <> BINARY 'varchar'
           OR BINARY v_centro_type <> BINARY 'varchar(100)'
           OR v_centro_nullable <> 'YES'
           OR v_centro_default IS NOT NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Error migración 015: Columna centro_salud_efector existente incompatible (requiere varchar(100) NULL DEFAULT NULL).';
        END IF;
        SET v_needs_centro_add = FALSE;
    END IF;

    -- 14. Prevalidación de datos históricos existentes antes de DDL y antes de la restricción CHECK
    IF v_estado_count > 0 THEN
        SELECT COUNT(*) INTO v_inconsistent_rows
        FROM `vacuna_infante`
        WHERE NOT ((`estado_vacunacion` = 'Aplicada' AND `fecha_aplicacion` IS NOT NULL)
               OR  (`estado_vacunacion` = 'Pendiente' AND `fecha_aplicacion` IS NULL));
        IF v_inconsistent_rows > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Error migración 015: Existen filas históricas inconsistentes con la restricción chk_vacuna_estado_fecha.';
        END IF;
    ELSE
        -- Si estado_vacunacion aún no existe, todas las filas existentes adquirirán 'Aplicada';
        -- por ende, no puede haber filas con fecha_aplicacion NULL en la base histórica.
        SELECT COUNT(*) INTO v_inconsistent_rows
        FROM `vacuna_infante`
        WHERE `fecha_aplicacion` IS NULL;
        IF v_inconsistent_rows > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Error migración 015: Filas con fecha_aplicacion NULL detectadas antes de incorporar estado_vacunacion.';
        END IF;
    END IF;

    -- 15. Validar restricción CHECK chk_vacuna_estado_fecha
    SELECT COUNT(*), MAX(cc.CHECK_CLAUSE)
    INTO v_check_count, v_check_clause
    FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS tc
    JOIN INFORMATION_SCHEMA.CHECK_CONSTRAINTS cc
      ON tc.CONSTRAINT_SCHEMA = cc.CONSTRAINT_SCHEMA
     AND tc.CONSTRAINT_NAME = cc.CONSTRAINT_NAME
    WHERE tc.TABLE_SCHEMA = v_active_db
      AND tc.TABLE_NAME = 'vacuna_infante'
      AND tc.CONSTRAINT_NAME = 'chk_vacuna_estado_fecha'
      AND tc.CONSTRAINT_TYPE = 'CHECK'
      AND tc.ENFORCED = 'YES';

    IF v_check_count = 0 THEN
        SET v_needs_check_add = TRUE;
    ELSE
        IF BINARY REGEXP_REPLACE(LOWER(v_check_clause), '[[:space:]`()]', '') <> BINARY 'estado_vacunacion=aplicadaandfecha_aplicacionisnotnullorestado_vacunacion=pendienteandfecha_aplicacionisnull' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Error migración 015: Clausula CHECK chk_vacuna_estado_fecha no coincide con forma semantica esperada.';
        END IF;
        SET v_needs_check_add = FALSE;
    END IF;

    -- Prevalidación total completada con éxito. Ejecutar DDL aditivo únicamente si todo es válido.

    -- 16. Ejecutar DDL aditivo
    IF v_needs_estado_add THEN
        ALTER TABLE `vacuna_infante`
            ADD COLUMN `estado_vacunacion` enum('Aplicada','Pendiente') NOT NULL DEFAULT 'Aplicada' AFTER `dosis`;
    END IF;

    IF v_needs_fecha_alter THEN
        ALTER TABLE `vacuna_infante`
            MODIFY COLUMN `fecha_aplicacion` date DEFAULT NULL;
    END IF;

    IF v_needs_lote_add THEN
        ALTER TABLE `vacuna_infante`
            ADD COLUMN `lote` varchar(40) DEFAULT NULL AFTER `fecha_aplicacion`;
    END IF;

    IF v_needs_centro_add THEN
        ALTER TABLE `vacuna_infante`
            ADD COLUMN `centro_salud_efector` varchar(100) DEFAULT NULL AFTER `lote`;
    END IF;

    IF v_needs_check_add THEN
        ALTER TABLE `vacuna_infante`
            ADD CONSTRAINT `chk_vacuna_estado_fecha` CHECK (((`estado_vacunacion` = 'Aplicada' AND `fecha_aplicacion` IS NOT NULL) OR (`estado_vacunacion` = 'Pendiente' AND `fecha_aplicacion` IS NULL)));
    END IF;

    IF NOT v_needs_estado_add AND NOT v_needs_fecha_alter AND NOT v_needs_lote_add AND NOT v_needs_centro_add AND NOT v_needs_check_add THEN
        SELECT 'Migración 015 no-op: el esquema vacuna_infante ya se encuentra en el estado canónico objetivo.' AS resultado;
    ELSE
        SELECT 'Migración 015 ejecutada exitosamente: esquema vacuna_infante reconciliado.' AS resultado;
    END IF;

END$$

DELIMITER ;

CALL sgiel_migrate_015();

-- La rutina sgiel_migrate_015 se retiene intencionalmente tras la ejecución
-- para permitir la inspección manual del DBA y su eliminación explícita tras verificar el éxito.
-- Una re-ejecución sin limpieza manual previa provocará colisión en CREATE PROCEDURE,
-- fallando de forma segura (fail-closed).
