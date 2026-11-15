-- PREPARED ONLY. MySQL 8; backup and exclusive maintenance required before use.
-- Run without --force. Stop at first error. DDL commits implicitly.
-- Intentionally no DROP/cleanup or blind rerun: procedure retained for inspection.
-- Expected baseline: canonical six-column InnoDB matricula; no backfill.
SET NAMES utf8mb4;
DELIMITER $$
CREATE PROCEDURE sgiel_migrate_018()
BEGIN
    DECLARE n INT;
    IF DATABASE() IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='018: select an explicitly authorized database'; END IF;
    SELECT COUNT(*) INTO n FROM information_schema.tables
      WHERE table_schema=DATABASE() AND table_name='matricula' AND table_type='BASE TABLE' AND engine='InnoDB';
    IF n<>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='018: expected InnoDB matricula'; END IF;
    SELECT COUNT(*) INTO n FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='matricula';
    IF n<>6 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='018: unknown or already migrated column inventory; inspect first'; END IF;
    SELECT COUNT(*) INTO n FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='matricula' AND (
      (column_name='id_matricula' AND column_type='int' AND column_key='PRI' AND extra='auto_increment' AND is_nullable='NO') OR
      (column_name IN ('id_infante','id_espacio') AND column_type='int' AND is_nullable='NO' AND extra='') OR
      (column_name='ciclo_lectivo' AND column_type='year' AND is_nullable='NO' AND extra='') OR
      (column_name='fecha_alta' AND column_type='date' AND is_nullable='NO' AND extra='') OR
      (column_name='estado_matricula' AND BINARY column_type=BINARY 'enum(''Vigente'',''Suspendida'',''Inactiva'')' AND is_nullable='NO' AND BINARY column_default=BINARY 'Vigente' AND extra='')
    );
    IF n<>6 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='018: incompatible baseline attributes'; END IF;
    ALTER TABLE matricula ADD COLUMN motivo_baja VARCHAR(255) NULL DEFAULT NULL;
END$$
DELIMITER ;
CALL sgiel_migrate_018();
