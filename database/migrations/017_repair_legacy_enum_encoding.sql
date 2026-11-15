-- MySQL 8.4, verified backup and exclusive maintenance required. No automatic cleanup.
-- Repair ONLY the two exact persisted mojibake enums introduced by legacy 003.
-- Append canonical labels before mapping; never reinterpret numeric ENUM ordinals.
-- DDL commits implicitly: stop on first failure, retain procedure for inspection.
SET NAMES utf8mb4;
DELIMITER $$
CREATE PROCEDURE sgiel_migrate_017()
BEGIN
    DECLARE type_enum TEXT;
    DECLARE state_enum TEXT;
    DECLARE n INT;
    SELECT COUNT(*) INTO n FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='aviso_inasistencia' AND ENGINE='InnoDB' AND TABLE_TYPE='BASE TABLE';
    IF n <> 1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='017: expected InnoDB aviso_inasistencia'; END IF;
    SELECT COUNT(*) INTO n FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='aviso_inasistencia';
    IF n <> 13 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='017: unexpected column inventory'; END IF;
    SELECT COUNT(*) INTO n FROM INFORMATION_SCHEMA.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE='aviso_inasistencia';
    IF n <> 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='017: inspect notice triggers first'; END IF;
    SELECT COUNT(*) INTO n FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='aviso_inasistencia' AND (
      (COLUMN_NAME='tipo_novedad' AND IS_NULLABLE='YES' AND COLUMN_DEFAULT IS NULL AND EXTRA='' AND CHARACTER_SET_NAME='utf8mb4' AND COLLATION_NAME='utf8mb4_0900_ai_ci' AND COALESCE(GENERATION_EXPRESSION,'')='') OR
      (COLUMN_NAME='estado' AND IS_NULLABLE='NO' AND BINARY COLUMN_DEFAULT=BINARY 'Vigente' AND EXTRA='' AND CHARACTER_SET_NAME='utf8mb4' AND COLLATION_NAME='utf8mb4_0900_ai_ci' AND COALESCE(GENERATION_EXPRESSION,'')='') OR
      (COLUMN_NAME='actualizado_en' AND COLUMN_TYPE='datetime' AND IS_NULLABLE='NO' AND COLUMN_DEFAULT='CURRENT_TIMESTAMP' AND EXTRA='DEFAULT_GENERATED on update CURRENT_TIMESTAMP'));
    IF n <> 3 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='017: incompatible column attributes'; END IF;
    SELECT COLUMN_TYPE INTO type_enum FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='aviso_inasistencia' AND COLUMN_NAME='tipo_novedad';
    SELECT COLUMN_TYPE INTO state_enum FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='aviso_inasistencia' AND COLUMN_NAME='estado';
    IF NOT (
-- TESTABLE GUARD BEGIN
      (BINARY type_enum=BINARY 'enum(''Inasistencia Total'',''Llegada Tard├¡a'')' AND BINARY state_enum=BINARY 'enum(''Vigente'',''Cancelaci├│n Pendiente de Revisi├│n'',''Cancelado Confirmado'')')
      OR (BINARY type_enum=BINARY 'enum(''Inasistencia Total'',''Llegada Tardía'')' AND BINARY state_enum=BINARY 'enum(''Vigente'',''Cancelación Pendiente de Revisión'',''Cancelado Confirmado'')')
-- TESTABLE GUARD END
    ) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='017: incompatible enum metadata'; END IF;
    IF BINARY type_enum=BINARY 'enum(''Inasistencia Total'',''Llegada Tardía'')' THEN
        SELECT '017: already canonical; no DDL' AS result;
    ELSE
        SELECT COUNT(*) INTO n FROM aviso_inasistencia WHERE
          (tipo_novedad IS NOT NULL AND BINARY tipo_novedad NOT IN (BINARY 'Inasistencia Total',BINARY 'Llegada Tard├¡a'))
          OR BINARY estado NOT IN (BINARY 'Vigente',BINARY 'Cancelaci├│n Pendiente de Revisi├│n',BINARY 'Cancelado Confirmado');
        IF n <> 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='017: unknown stored enum value'; END IF;
        ALTER TABLE aviso_inasistencia
          MODIFY tipo_novedad ENUM('Inasistencia Total','Llegada Tard├¡a','Llegada Tardía') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NULL DEFAULT NULL,
          MODIFY estado ENUM('Vigente','Cancelaci├│n Pendiente de Revisi├│n','Cancelado Confirmado','Cancelación Pendiente de Revisión') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'Vigente';
        UPDATE aviso_inasistencia SET
          tipo_novedad=CASE BINARY tipo_novedad WHEN BINARY 'Llegada Tard├¡a' THEN 'Llegada Tardía' ELSE tipo_novedad END,
          estado=CASE BINARY estado WHEN BINARY 'Cancelaci├│n Pendiente de Revisi├│n' THEN 'Cancelación Pendiente de Revisión' ELSE estado END,
          actualizado_en = actualizado_en
        WHERE BINARY tipo_novedad=BINARY 'Llegada Tard├¡a' OR BINARY estado=BINARY 'Cancelaci├│n Pendiente de Revisi├│n';
        SELECT COUNT(*) INTO n FROM aviso_inasistencia WHERE BINARY tipo_novedad=BINARY 'Llegada Tard├¡a' OR BINARY estado=BINARY 'Cancelaci├│n Pendiente de Revisi├│n';
        IF n <> 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='017: mapping incomplete; stop'; END IF;
        ALTER TABLE aviso_inasistencia
          MODIFY tipo_novedad ENUM('Inasistencia Total','Llegada Tardía') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NULL DEFAULT NULL,
          MODIFY estado ENUM('Vigente','Cancelación Pendiente de Revisión','Cancelado Confirmado') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'Vigente';
    END IF;
END$$
DELIMITER ;
CALL sgiel_migrate_017();
