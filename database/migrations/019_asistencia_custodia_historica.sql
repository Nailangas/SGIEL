-- Prepared only: apply under a separately authorized deployment window.
-- No backfill: absence of an event means recorder/snapshot provenance is unknown.
CREATE TABLE `asistencia_evento` (
  `id_evento` int NOT NULL AUTO_INCREMENT,
  `id_asistencia` int NOT NULL,
  `id_usuario` int NOT NULL,
  `fecha` date NOT NULL,
  `hora_registro` time NOT NULL,
  `estado_presentismo` enum('Presente','Ausente','Justificado') NOT NULL,
  `id_asignacion` int NOT NULL,
  `id_auxiliar` int NOT NULL,
  `id_espacio` int NOT NULL,
  `fecha_asignacion` date NOT NULL,
  `turno` enum('Manana','Tarde') NOT NULL,
  `estado_cobertura` enum('Activa','Requiere Suplente','Finalizada') NOT NULL,
  PRIMARY KEY (`id_evento`),
  KEY `idx_evento_asistencia` (`id_asistencia`,`id_evento`),
  CONSTRAINT `fk_evento_asistencia` FOREIGN KEY (`id_asistencia`) REFERENCES `asistencia_infante` (`id_asistencia`),
  CONSTRAINT `fk_evento_actor` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `fk_evento_asignacion` FOREIGN KEY (`id_asignacion`) REFERENCES `asignacion_sala_turno` (`id_asignacion`),
  CONSTRAINT `fk_evento_auxiliar` FOREIGN KEY (`id_auxiliar`) REFERENCES `auxiliar_sala` (`id_auxiliar`),
  CONSTRAINT `fk_evento_espacio` FOREIGN KEY (`id_espacio`) REFERENCES `espacio_formativo` (`id_espacio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Reject mutation even through future application writers. Single-statement triggers
-- need no client-specific DELIMITER handling. No cascading deletes are permitted.
CREATE TRIGGER `asistencia_evento_no_update` BEFORE UPDATE ON `asistencia_evento`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance events are immutable';
CREATE TRIGGER `asistencia_evento_no_delete` BEFORE DELETE ON `asistencia_evento`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance events are immutable';
