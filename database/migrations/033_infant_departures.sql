-- Prepared only; deployment requires separate authorization. No backfill.
CREATE TABLE `retiro_infante` (
  `id_retiro` int NOT NULL AUTO_INCREMENT,
  `id_asistencia` int NOT NULL,
  `id_asignacion` int NOT NULL,
  `id_usuario` int NOT NULL,
  `registrado_en` datetime NOT NULL,
  `activo` tinyint DEFAULT 1,
  PRIMARY KEY (`id_retiro`),
  UNIQUE KEY `uk_retiro_activo` (`id_asistencia`,`activo`),
  CONSTRAINT `chk_retiro_activo` CHECK (`activo` IS NULL OR `activo` = 1),
  CONSTRAINT `fk_retiro_asistencia` FOREIGN KEY (`id_asistencia`) REFERENCES `asistencia_infante` (`id_asistencia`),
  CONSTRAINT `fk_retiro_asignacion` FOREIGN KEY (`id_asignacion`) REFERENCES `asignacion_sala_turno` (`id_asignacion`),
  CONSTRAINT `fk_retiro_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `retiro_evento` (
  `id_evento` int NOT NULL AUTO_INCREMENT,
  `id_retiro` int NOT NULL,
  `id_usuario` int NOT NULL,
  `tipo` enum('Registro','Anulacion') NOT NULL,
  `registrado_en` datetime NOT NULL,
  `motivo` text DEFAULT NULL,
  PRIMARY KEY (`id_evento`),
  CONSTRAINT `fk_retiro_evento_retiro` FOREIGN KEY (`id_retiro`) REFERENCES `retiro_infante` (`id_retiro`),
  CONSTRAINT `fk_retiro_evento_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TRIGGER `retiro_evento_no_update` BEFORE UPDATE ON `retiro_evento`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Departure events are immutable';
CREATE TRIGGER `retiro_evento_no_delete` BEFORE DELETE ON `retiro_evento`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Departure events are immutable';
CREATE TRIGGER `retiro_no_delete` BEFORE DELETE ON `retiro_infante`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Departures cannot be deleted';
CREATE TRIGGER `retiro_no_rewrite` BEFORE UPDATE ON `retiro_infante`
FOR EACH ROW SET NEW.id_asistencia=OLD.id_asistencia, NEW.id_asignacion=OLD.id_asignacion, NEW.id_usuario=OLD.id_usuario, NEW.registrado_en=OLD.registrado_en;
