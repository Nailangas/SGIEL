-- PREPARED ONLY; no execution or backfill.
CREATE TABLE `report_incident_selection` (
  `report_id` int NOT NULL,
  `epoch` bigint NOT NULL,
  `incident_id` int NOT NULL,
  `selection_order` int NOT NULL,
  `institutional_summary` text NOT NULL,
  PRIMARY KEY (`report_id`,`epoch`,`incident_id`),
  UNIQUE KEY `uq_report_incident_order` (`report_id`,`epoch`,`selection_order`),
  CONSTRAINT `fk_report_incident_report` FOREIGN KEY (`report_id`) REFERENCES `memoria_anual_ia` (`id_memoria`),
  CONSTRAINT `fk_report_incident_source` FOREIGN KEY (`incident_id`) REFERENCES `insurance_incident` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
