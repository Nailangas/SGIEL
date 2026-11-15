-- Prepared only; no production execution or inferred historical backfill.
-- Each event captures the current row before and after one authorized change.
CREATE TABLE `poliza_seguro_version` (
  `id_version` int NOT NULL AUTO_INCREMENT,
  `id_poliza` int NOT NULL,
  `version` int NOT NULL,
  `id_usuario` int NOT NULL,
  `operacion` enum('Actualizar','Renovar') NOT NULL,
  `origen_anterior` enum('Baseline','Observado') NOT NULL,
  `anterior` json NOT NULL,
  `posterior` json NOT NULL,
  `capturado_en` datetime NOT NULL,
  PRIMARY KEY (`id_version`),
  UNIQUE KEY `uq_poliza_version` (`id_poliza`,`version`),
  CONSTRAINT `fk_poliza_version_poliza` FOREIGN KEY (`id_poliza`) REFERENCES `poliza_seguro` (`id_poliza`),
  CONSTRAINT `fk_poliza_version_actor` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `chk_poliza_version_positiva` CHECK (`version` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TRIGGER `poliza_version_no_update` BEFORE UPDATE ON `poliza_seguro_version`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insurance versions are immutable';
CREATE TRIGGER `poliza_version_no_delete` BEFORE DELETE ON `poliza_seguro_version`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insurance versions are immutable';
