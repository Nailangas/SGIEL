-- PREPARED ONLY: deploy separately before enabling new liquidation emission.
-- No backfill: absence of membership means historical detail is unavailable.
CREATE TABLE `liquidacion_jornada` (
  `id_liquidacion` int NOT NULL,
  `id_jornada` int NOT NULL,
  `fecha` date NOT NULL,
  `hora_entrada` time NOT NULL,
  `hora_salida` time DEFAULT NULL,
  `horas_trabajadas` decimal(5,2) NOT NULL,
  `estado_jornada` enum('Cerrada','Regularizada') NOT NULL,
  PRIMARY KEY (`id_liquidacion`,`id_jornada`),
  UNIQUE KEY `uq_liquidacion_jornada` (`id_jornada`),
  CONSTRAINT `fk_lj_liquidacion` FOREIGN KEY (`id_liquidacion`) REFERENCES `liquidacion` (`id_liquidacion`),
  CONSTRAINT `fk_lj_jornada` FOREIGN KEY (`id_jornada`) REFERENCES `jornada` (`id_jornada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TRIGGER `liquidacion_jornada_no_update` BEFORE UPDATE ON `liquidacion_jornada`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Liquidation journey snapshots are immutable';
CREATE TRIGGER `liquidacion_jornada_no_delete` BEFORE DELETE ON `liquidacion_jornada`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Liquidation journey snapshots are immutable';
