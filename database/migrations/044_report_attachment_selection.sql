-- PREPARED ONLY; no migration execution or backfill.
ALTER TABLE `report_attachment` ADD UNIQUE KEY `uq_report_attachment_identity` (`report_id`,`epoch`,`id`);
CREATE TABLE `report_attachment_selection` (
  `report_id` int NOT NULL,
  `epoch` bigint NOT NULL,
  `attachment_id` int NOT NULL,
  PRIMARY KEY (`report_id`,`epoch`,`attachment_id`),
  CONSTRAINT `fk_direct_selection_attachment` FOREIGN KEY (`report_id`,`epoch`,`attachment_id`)
    REFERENCES `report_attachment` (`report_id`,`epoch`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
