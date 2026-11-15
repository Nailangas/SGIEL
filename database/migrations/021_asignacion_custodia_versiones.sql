-- PREPARED ONLY. Never apply without a separately authorized deployment window.
-- No backfill: first observed before-state has unknown historical provenance.
CREATE TABLE `asignacion_custodia_version` (
  `id_version` int NOT NULL AUTO_INCREMENT,
  `id_asignacion` int NOT NULL,
  `version` int NOT NULL,
  `id_usuario` int NOT NULL,
  `origen_anterior` enum('Inexistente','Desconocido','Observado') NOT NULL,
  `anterior` json DEFAULT NULL,
  `posterior` json NOT NULL,
  `capturado_en` datetime NOT NULL,
  PRIMARY KEY (`id_version`),
  UNIQUE KEY `uq_asignacion_version` (`id_asignacion`,`version`),
  CONSTRAINT `fk_version_asignacion` FOREIGN KEY (`id_asignacion`) REFERENCES `asignacion_sala_turno` (`id_asignacion`),
  CONSTRAINT `fk_version_actor` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `chk_version_positiva` CHECK (`version` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TRIGGER `asignacion_version_no_update` BEFORE UPDATE ON `asignacion_custodia_version`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Assignment versions are immutable';
CREATE TRIGGER `asignacion_version_no_delete` BEFORE DELETE ON `asignacion_custodia_version`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Assignment versions are immutable';
