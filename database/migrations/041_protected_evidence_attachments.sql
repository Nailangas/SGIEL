-- PREPARED ONLY; no migration execution or backfill.
CREATE TABLE `insurance_policy_attachment` (
  `id` int NOT NULL AUTO_INCREMENT,
  `policy_id` int NOT NULL,
  `actor_id` int NOT NULL,
  `filename` varchar(255) NOT NULL,
  `mime` varchar(32) NOT NULL,
  `payload` mediumblob NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_attachment_policy` (`policy_id`),
  CONSTRAINT `fk_attachment_policy` FOREIGN KEY (`policy_id`) REFERENCES `poliza_seguro` (`id_poliza`),
  CONSTRAINT `fk_attachment_actor` FOREIGN KEY (`actor_id`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TRIGGER `attachment_no_update` BEFORE UPDATE ON `insurance_policy_attachment`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attachments are immutable';
CREATE TRIGGER `attachment_no_delete` BEFORE DELETE ON `insurance_policy_attachment`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attachments are immutable';
