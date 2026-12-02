-- 039: Agregar ajuste puntual opcional (bono / adelanto o préstamo) a liquidacion y actualizar trigger.
ALTER TABLE `liquidacion`
  ADD COLUMN `ajuste_monto` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `tarifa_hora_congelada`,
  ADD COLUMN `ajuste_concepto` varchar(120) DEFAULT NULL AFTER `ajuste_monto`;

DROP TRIGGER IF EXISTS `trg_validar_y_congelar_liquidacion`;

DELIMITER ;;
CREATE TRIGGER `trg_validar_y_congelar_liquidacion` BEFORE INSERT ON `liquidacion` FOR EACH ROW BEGIN
    DECLARE v_inconclusas INT DEFAULT 0;
    DECLARE v_valor_hora_actual DECIMAL(10,2);

    SELECT COUNT(*) INTO v_inconclusas
    FROM jornada
    WHERE id_voluntario = NEW.id_voluntario
      AND fecha BETWEEN NEW.fecha_desde AND NEW.fecha_hasta
      AND estado_jornada = 'Inconclusa';

    IF v_inconclusas > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Precondición CU-16 incumplida: El voluntario posee jornadas inconclusas sin resolver en el período (CU-15).';
    END IF;

    SELECT valor_hora INTO v_valor_hora_actual
    FROM personal_voluntario
    WHERE id_voluntario = NEW.id_voluntario;

    SET NEW.tarifa_hora_congelada = v_valor_hora_actual;
    SET NEW.monto_total = ROUND((NEW.total_horas_liquidadas * v_valor_hora_actual) + COALESCE(NEW.ajuste_monto, 0), 2);
END;;
DELIMITER ;
