-- CU15: prepared association and formal annulment state.
-- No application in this file and no reconstruction/backfill of legacy alert-jornada links.
-- Existing alerts remain unlinked; only alerts created after deployment receive id_jornada.
ALTER TABLE jornada
  MODIFY estado_jornada enum('Abierta','Cerrada','Inconclusa','Regularizada','Anulada') NOT NULL DEFAULT 'Abierta';

ALTER TABLE alerta_sistema
  ADD COLUMN id_jornada int DEFAULT NULL,
  ADD UNIQUE KEY uk_alerta_jornada (id_jornada),
  ADD CONSTRAINT fk_alerta_jornada FOREIGN KEY (id_jornada) REFERENCES jornada (id_jornada);
