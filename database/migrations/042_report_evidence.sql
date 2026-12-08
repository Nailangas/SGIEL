-- PREPARED ONLY; no migration execution or backfill.
-- epoch 0 denotes the original report; later epochs are immutable reopening IDs.
CREATE TABLE `report_evidence` (
  `report_id` int NOT NULL,
  `epoch` bigint NOT NULL DEFAULT 0,
  `attachment_id` int NOT NULL,
  PRIMARY KEY (`report_id`,`epoch`,`attachment_id`),
  KEY `idx_report_evidence_attachment` (`attachment_id`),
  CONSTRAINT `fk_report_evidence_report` FOREIGN KEY (`report_id`) REFERENCES `memoria_anual_ia` (`id_memoria`),
  CONSTRAINT `fk_report_evidence_attachment` FOREIGN KEY (`attachment_id`) REFERENCES `insurance_policy_attachment` (`id`),
  CONSTRAINT `chk_report_evidence_epoch` CHECK (`epoch` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
