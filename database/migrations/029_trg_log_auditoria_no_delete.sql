-- ==============================================================================
-- SGIEL - Migración 029: Inmutabilidad estricta contra eliminación en LogAuditoria
-- Cumplimiento RF-08 / Ley N° 25.326
-- ==============================================================================

DELIMITER $$

DROP TRIGGER IF EXISTS `trg_log_auditoria_no_delete`$$

CREATE TRIGGER `trg_log_auditoria_no_delete`
BEFORE DELETE ON `log_auditoria`
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Violación RF-08 (Ley 25.326): Prohibido eliminar registros de auditoría.';
END$$

DELIMITER ;
