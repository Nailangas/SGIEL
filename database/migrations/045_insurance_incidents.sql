-- PREPARED ONLY; no execution or backfill.
CREATE TABLE `insurance_incident` (
  `id` int NOT NULL AUTO_INCREMENT,
  `policy_id` int NOT NULL,
  `actor_id` int NOT NULL,
  `event_date` date NOT NULL,
  `known_date` date DEFAULT NULL,
  `kind` enum('incidente','reclamo','administrativo') NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` varchar(4000) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Registrada',
  `claim_reference` varchar(100) DEFAULT NULL,
  `notification_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_incident_policy_date` (`policy_id`,`event_date`,`id`),
  CONSTRAINT `fk_incident_policy` FOREIGN KEY (`policy_id`) REFERENCES `poliza_seguro` (`id_poliza`),
  CONSTRAINT `fk_incident_actor` FOREIGN KEY (`actor_id`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
