-- PREPARED ONLY: MySQL 8.4; apply after 015, with backup and exclusive maintenance.
-- No backfill. Reject any pre-existing/partial 016 layout. DDL is not transactional.
-- Retain procedure for DBA inspection; never automatically drop it on replay.
DELIMITER $$
CREATE PROCEDURE sgiel_migrate_016()
BEGIN
    DECLARE v_db VARCHAR(64);
    DECLARE v_count INT DEFAULT 0;
    SET v_db = DATABASE();
    IF v_db IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '016: select database first';
    END IF;
    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME IN ('vacuna_infante','alerta_sistema')
      AND TABLE_TYPE = 'BASE TABLE' AND ENGINE = 'InnoDB';
    IF v_count <> 2 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '016: expected two InnoDB base tables';
    END IF;
    -- Exact baseline column inventory; unknown variants must be inspected, not converted.
    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME IN ('vacuna_infante','alerta_sistema');
    IF v_count <> 15 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '016: unexpected or already migrated column inventory';
    END IF;
    -- DEFAULT_GENERATED is a default, not a generated column; keep exact per-column EXTRA below.
    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = v_db AND EXTRA NOT LIKE '%VIRTUAL GENERATED%' AND EXTRA NOT LIKE '%STORED GENERATED%'
      AND COALESCE(GENERATION_EXPRESSION, '') = '' AND (
      (TABLE_NAME = 'vacuna_infante' AND (
        (COLUMN_NAME = 'id_vacuna' AND COLUMN_TYPE = 'int' AND IS_NULLABLE = 'NO' AND EXTRA = 'auto_increment' AND COLUMN_DEFAULT IS NULL) OR
        (COLUMN_NAME = 'id_ficha' AND COLUMN_TYPE = 'int' AND IS_NULLABLE = 'NO' AND EXTRA = '' AND COLUMN_DEFAULT IS NULL) OR
        (COLUMN_NAME = 'nombre_vacuna' AND COLUMN_TYPE = 'varchar(100)' AND IS_NULLABLE = 'NO' AND EXTRA = '' AND COLUMN_DEFAULT IS NULL) OR
        (COLUMN_NAME = 'dosis' AND COLUMN_TYPE = 'varchar(50)' AND IS_NULLABLE = 'NO' AND EXTRA = '' AND COLUMN_DEFAULT IS NULL) OR
        (COLUMN_NAME = 'estado_vacunacion' AND BINARY COLUMN_TYPE = BINARY 'enum(''Aplicada'',''Pendiente'')' AND IS_NULLABLE = 'NO' AND COLUMN_DEFAULT = 'Aplicada' AND EXTRA = '') OR
        (COLUMN_NAME = 'fecha_aplicacion' AND COLUMN_TYPE = 'date' AND IS_NULLABLE = 'YES' AND COLUMN_DEFAULT IS NULL AND EXTRA = '') OR
        (COLUMN_NAME = 'lote' AND COLUMN_TYPE = 'varchar(40)' AND IS_NULLABLE = 'YES' AND COLUMN_DEFAULT IS NULL AND EXTRA = '') OR
        (COLUMN_NAME = 'centro_salud_efector' AND COLUMN_TYPE = 'varchar(100)' AND IS_NULLABLE = 'YES' AND COLUMN_DEFAULT IS NULL AND EXTRA = '')))
      OR (TABLE_NAME = 'alerta_sistema' AND (
        (COLUMN_NAME = 'id_alerta' AND COLUMN_TYPE = 'int' AND IS_NULLABLE = 'NO' AND EXTRA = 'auto_increment' AND COLUMN_DEFAULT IS NULL) OR
        (COLUMN_NAME = 'tipo_alerta' AND BINARY COLUMN_TYPE = BINARY 'enum(''Sala Descubierta'',''Alergia Comedor'',''Vencimiento Seguro EBY'',''Inasistencia Reiterada Infante'',''Vacante FIFO Expirada'',''Jornada Inconclusa'')' AND IS_NULLABLE = 'NO' AND COLUMN_DEFAULT IS NULL AND EXTRA = '') OR
        (COLUMN_NAME = 'prioridad' AND BINARY COLUMN_TYPE = BINARY 'enum(''Baja'',''Media'',''Critica'')' AND IS_NULLABLE = 'NO' AND COLUMN_DEFAULT IS NULL AND EXTRA = '') OR
        (COLUMN_NAME = 'mensaje' AND COLUMN_TYPE = 'varchar(255)' AND IS_NULLABLE = 'NO' AND COLUMN_DEFAULT IS NULL AND EXTRA = '') OR
        (COLUMN_NAME = 'enlace_whatsapp_uri' AND COLUMN_TYPE = 'varchar(500)' AND IS_NULLABLE = 'YES' AND COLUMN_DEFAULT IS NULL AND EXTRA = '') OR
        (COLUMN_NAME = 'leida' AND COLUMN_TYPE = 'tinyint(1)' AND IS_NULLABLE = 'NO' AND COLUMN_DEFAULT = '0' AND EXTRA = '') OR
        (COLUMN_NAME = 'fecha_creacion' AND COLUMN_TYPE = 'datetime' AND IS_NULLABLE = 'NO' AND UPPER(COLUMN_DEFAULT) = 'CURRENT_TIMESTAMP' AND EXTRA = 'DEFAULT_GENERATED'))));
    -- vacuna has 8 and alerta has 7 baseline columns (15 total).
    IF v_count <> 15 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '016: incompatible column metadata';
    END IF;
    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME IN ('vacuna_infante','alerta_sistema');
    IF v_count <> 5 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '016: unexpected index inventory';
    END IF;
    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = v_db AND NON_UNIQUE = 0 AND SUB_PART IS NULL AND EXPRESSION IS NULL AND INDEX_TYPE = 'BTREE' AND (
      (TABLE_NAME = 'alerta_sistema' AND INDEX_NAME = 'PRIMARY' AND SEQ_IN_INDEX = 1 AND COLUMN_NAME = 'id_alerta') OR
      (TABLE_NAME = 'vacuna_infante' AND INDEX_NAME = 'PRIMARY' AND SEQ_IN_INDEX = 1 AND COLUMN_NAME = 'id_vacuna') OR
      (TABLE_NAME = 'vacuna_infante' AND INDEX_NAME = 'uk_ficha_vacuna_dosis' AND (
        (SEQ_IN_INDEX = 1 AND COLUMN_NAME = 'id_ficha') OR (SEQ_IN_INDEX = 2 AND COLUMN_NAME = 'nombre_vacuna') OR (SEQ_IN_INDEX = 3 AND COLUMN_NAME = 'dosis'))));
    IF v_count <> 5 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '016: incompatible primary or unique keys';
    END IF;
    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME IN ('vacuna_infante','alerta_sistema') AND REFERENCED_TABLE_NAME IS NOT NULL;
    IF v_count <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '016: unexpected foreign keys';
    END IF;
    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE k
    JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.TABLE_NAME = k.TABLE_NAME AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
    WHERE k.TABLE_SCHEMA = v_db AND k.TABLE_NAME = 'vacuna_infante' AND k.CONSTRAINT_NAME = 'fk_vacuna_ficha'
      AND k.COLUMN_NAME = 'id_ficha' AND k.ORDINAL_POSITION = 1 AND k.REFERENCED_TABLE_SCHEMA = v_db
      AND k.REFERENCED_TABLE_NAME = 'ficha_medica' AND k.REFERENCED_COLUMN_NAME = 'id_ficha'
      AND r.UPDATE_RULE = 'NO ACTION' AND r.DELETE_RULE = 'NO ACTION';
    IF v_count <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '016: incompatible ficha foreign key';
    END IF;
    SELECT COUNT(*) INTO v_count FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS t
    JOIN INFORMATION_SCHEMA.CHECK_CONSTRAINTS c ON c.CONSTRAINT_SCHEMA = t.CONSTRAINT_SCHEMA AND c.CONSTRAINT_NAME = t.CONSTRAINT_NAME
    WHERE t.TABLE_SCHEMA = v_db AND t.TABLE_NAME = 'vacuna_infante' AND t.CONSTRAINT_NAME = 'chk_vacuna_estado_fecha' AND t.ENFORCED = 'YES'
      -- Whole-expression allowlist: preserve parentheses, case, operators and literals.
      -- Only the observed MySQL serializers are accepted, never arbitrary introducers.
      AND REPLACE(REPLACE(c.CHECK_CLAUSE, '`', ''), ' ', '') IN (
        -- Binary comparison is explicit on each allowlisted whole expression.
        BINARY '(((estado_vacunacion=''Aplicada'')and(fecha_aplicacionisnotnull))or((estado_vacunacion=''Pendiente'')and(fecha_aplicacionisnull)))',
        BINARY '(((estado_vacunacion=_utf8mb4''Aplicada'')and(fecha_aplicacionisnotnull))or((estado_vacunacion=_utf8mb4''Pendiente'')and(fecha_aplicacionisnull)))',
        BINARY '(((estado_vacunacion=_cp850''Aplicada'')and(fecha_aplicacionisnotnull))or((estado_vacunacion=_cp850''Pendiente'')and(fecha_aplicacionisnull)))',
        BINARY CONCAT('(((estado_vacunacion=_cp850',CHAR(92),CHAR(39),'Aplicada',CHAR(92),CHAR(39),')and(fecha_aplicacionisnotnull))or((estado_vacunacion=_cp850',CHAR(92),CHAR(39),'Pendiente',CHAR(92),CHAR(39),')and(fecha_aplicacionisnull)))'),
        BINARY CONCAT('(((estado_vacunacion=_utf8mb4',CHAR(92),CHAR(39),'Aplicada',CHAR(92),CHAR(39),')and(fecha_aplicacionisnotnull))or((estado_vacunacion=_utf8mb4',CHAR(92),CHAR(39),'Pendiente',CHAR(92),CHAR(39),')and(fecha_aplicacionisnull)))'));
    IF v_count <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '016: apply and verify vaccine contract 015 first';
    END IF;
    SELECT COUNT(*) INTO v_count FROM vacuna_infante
    WHERE estado_vacunacion NOT IN ('Aplicada','Pendiente')
       OR (estado_vacunacion = 'Aplicada' AND fecha_aplicacion IS NULL)
       OR (estado_vacunacion = 'Pendiente' AND fecha_aplicacion IS NOT NULL);
    IF v_count <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '016: incompatible historical dose rows';
    END IF;
    -- All validation precedes DDL. Stop on error; never auto-repair a partial application.
    ALTER TABLE alerta_sistema MODIFY COLUMN tipo_alerta enum('Sala Descubierta','Alergia Comedor','Vencimiento Seguro EBY','Inasistencia Reiterada Infante','Vacante FIFO Expirada','Jornada Inconclusa','Dosis Pendiente') NOT NULL;
    ALTER TABLE vacuna_infante
      ADD COLUMN id_alerta_pendiente int DEFAULT NULL,
      ADD UNIQUE KEY uk_vacuna_alerta_pendiente (id_alerta_pendiente),
      ADD CONSTRAINT fk_vacuna_alerta_pendiente FOREIGN KEY (id_alerta_pendiente) REFERENCES alerta_sistema(id_alerta);
END$$
DELIMITER ;
CALL sgiel_migrate_016();
