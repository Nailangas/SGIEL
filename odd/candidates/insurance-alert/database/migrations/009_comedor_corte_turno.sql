-- Prepared only; verify backup and MySQL 8.4 compatibility before deployment.
ALTER TABLE parametro_sistema ADD COLUMN comedor_corte_turno_hora VARCHAR(5) NOT NULL DEFAULT '13:00' CHECK (REGEXP_LIKE(comedor_corte_turno_hora, '^(0[0-9]|1[0-9]|2[0-3]):[0-5][0-9]$', 'c'));
