-- SOURCE ONLY: do not execute without separate authorization. No money is transferred.
CREATE TABLE `liquidation_payment` (
  `id` int NOT NULL AUTO_INCREMENT,
  `liquidation_id` int NOT NULL,
  `actor_id` int NOT NULL,
  `amount_cents` bigint NOT NULL,
  `effective_date` date NOT NULL,
  `reference` varchar(128) COLLATE utf8mb4_bin DEFAULT NULL,
  `note` varchar(1000) DEFAULT NULL,
  `idempotency_key` varchar(128) COLLATE utf8mb4_bin NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payment_reference` (`liquidation_id`,`reference`),
  UNIQUE KEY `uq_payment_key` (`liquidation_id`,`idempotency_key`),
  CONSTRAINT `fk_payment_liquidation` FOREIGN KEY (`liquidation_id`) REFERENCES `liquidacion` (`id_liquidacion`),
  CONSTRAINT `fk_payment_actor` FOREIGN KEY (`actor_id`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `chk_payment_positive` CHECK (`amount_cents` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `liquidation_payment_cancellation` (
  `id` int NOT NULL AUTO_INCREMENT,
  `payment_id` int NOT NULL,
  `actor_id` int NOT NULL,
  `reason` varchar(1000) NOT NULL,
  `recorded_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payment_cancellation` (`payment_id`),
  CONSTRAINT `fk_cancellation_payment` FOREIGN KEY (`payment_id`) REFERENCES `liquidation_payment` (`id`),
  CONSTRAINT `fk_cancellation_actor` FOREIGN KEY (`actor_id`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
