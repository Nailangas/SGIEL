-- CU50 / S2. Prepared only; never applied by this task.
-- Prerequisite: canonical alerta_sistema including 016's Dosis Pendiente.
-- Deployment owner must verify layout/version, backup and locking before applying.
-- Nullable infant reference keeps historical/other alert rows unchanged.
-- No backfill, clinical text, recipient lists or automatic resolution.
ALTER TABLE alerta_sistema
    MODIFY COLUMN tipo_alerta enum('Sala Descubierta','Alergia Comedor','Vencimiento Seguro EBY','Inasistencia Reiterada Infante','Vacante FIFO Expirada','Jornada Inconclusa','Dosis Pendiente','Apto Fisico Vencido') NOT NULL,
    ADD COLUMN id_infante_apto int DEFAULT NULL,
    ADD COLUMN apto_pendiente int GENERATED ALWAYS AS (CASE WHEN tipo_alerta = 'Apto Fisico Vencido' AND leida = 0 THEN id_infante_apto ELSE NULL END) STORED,
    ADD UNIQUE KEY uk_alerta_apto_pendiente (apto_pendiente);
-- No FK to infante here: alerta_sistema precedes infante in the canonical schema.
-- This is a typed nullable reference populated only by CU50, not a generic clinical feed.
