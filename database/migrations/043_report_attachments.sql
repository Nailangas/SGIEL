-- PREPARED ONLY; no migration execution or backfill. Direct uploads start unselected.
CREATE TABLE `report_attachment` (
  `id` int NOT NULL AUTO_INCREMENT,
  `report_id` int NOT NULL,
  `epoch` bigint NOT NULL DEFAULT 0,
  `actor_id` int NOT NULL,
  `filename` varchar(255) NOT NULL,
  `mime` varchar(32) NOT NULL,
  `payload` mediumblob NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_report_attachment_epoch` (`report_id`,`epoch`),
  CONSTRAINT `fk_report_attachment_report` FOREIGN KEY (`report_id`) REFERENCES `memoria_anual_ia` (`id_memoria`),
  CONSTRAINT `fk_report_attachment_actor` FOREIGN KEY (`actor_id`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `chk_report_attachment_epoch` CHECK (`epoch` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TRIGGER `report_attachment_no_update` BEFORE UPDATE ON `report_attachment`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attachments are immutable';
CREATE TRIGGER `report_attachment_no_delete` BEFORE DELETE ON `report_attachment`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attachments are immutable';
