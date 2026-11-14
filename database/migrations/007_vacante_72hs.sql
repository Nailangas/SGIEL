-- MySQL 8.4 only. Operator: verify backup and run the preflight in
-- docs/evidencias/vacantes-72-horas.md before executing in maintenance mode.
-- DDL commits implicitly; this migration is NOT atomic and cannot be rolled back
-- as a transaction. Stop on any error and restore/reconcile from the backup.
DELIMITER //
CREATE PROCEDURE sgiel_migrate_vacante_72hs()
BEGIN
    IF (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'lista_espera' AND column_name = 'fecha_hora_vencimiento_120hs' AND data_type = 'datetime' AND is_nullable = 'YES' AND column_default IS NULL) <> 1
       OR (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'lista_espera' AND column_name = 'fecha_hora_vencimiento') <> 0
       OR (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'lista_espera' AND column_name = 'estado_espera' AND column_type = 'enum(''En Cola FIFO'',''Vacante Notificada'',''Confirmada'',''Expirada 120hs'',''Rechazada'')' AND is_nullable = 'NO' AND column_default = 'En Cola FIFO') <> 1
       OR (SELECT COUNT(*) FROM parametro_sistema WHERE id = 1) <> 1
       OR (SELECT COUNT(*) FROM lista_espera WHERE estado_espera NOT IN ('En Cola FIFO','Vacante Notificada','Confirmada','Expirada 120hs','Rechazada') OR estado_espera IS NULL) <> 0
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Estado inesperado: detener migracion y revisar respaldo'; END IF;
    IF (SELECT COUNT(*) FROM lista_espera WHERE estado_espera = 'Vacante Notificada' AND fecha_hora_vencimiento_120hs IS NULL) <> 0
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Resolver vencimientos NULL antes de migrar'; END IF;
    ALTER TABLE lista_espera MODIFY estado_espera ENUM('En Cola FIFO','Vacante Notificada','Confirmada','Expirada 120hs','Expirada 72hs','Expirada','Rechazada') NOT NULL DEFAULT 'En Cola FIFO';
    UPDATE lista_espera SET estado_espera = 'Expirada' WHERE estado_espera IN ('Expirada 120hs','Expirada 72hs');
    ALTER TABLE lista_espera MODIFY estado_espera ENUM('En Cola FIFO','Vacante Notificada','Confirmada','Expirada','Rechazada') NOT NULL DEFAULT 'En Cola FIFO';
    ALTER TABLE lista_espera CHANGE fecha_hora_vencimiento_120hs fecha_hora_vencimiento DATETIME NULL DEFAULT NULL;
END//
DELIMITER ;
CALL sgiel_migrate_vacante_72hs();
DROP PROCEDURE sgiel_migrate_vacante_72hs;
