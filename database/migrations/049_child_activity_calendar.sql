-- PREPARED ONLY: no backfill or live execution.
CREATE TABLE IF NOT EXISTS `child_activity_calendar` (
  `id` int NOT NULL AUTO_INCREMENT,
  `activity_date` date NOT NULL,
  `activity` enum('school','daycare','workshop') NOT NULL,
  `status` enum('open','closed','pending') NOT NULL,
  `label` varchar(150) NOT NULL,
  `source` varchar(150) NOT NULL,
  `provisional` tinyint(1) NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `revision` int NOT NULL DEFAULT 1,
  `created_by` int NOT NULL,
  `updated_by` int NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_child_activity_date` (`activity_date`,`activity`),
  CONSTRAINT `fk_child_calendar_creator` FOREIGN KEY (`created_by`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `fk_child_calendar_updater` FOREIGN KEY (`updated_by`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `chk_child_calendar_revision` CHECK (`revision` > 0),
  CONSTRAINT `chk_child_calendar_provisional` CHECK (`provisional` IN (0,1)),
  CONSTRAINT `chk_child_calendar_hours` CHECK ((`start_time` IS NULL AND `end_time` IS NULL AND `status` <> 'open') OR (`start_time` IS NOT NULL AND `end_time` IS NOT NULL AND `start_time` < `end_time`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
