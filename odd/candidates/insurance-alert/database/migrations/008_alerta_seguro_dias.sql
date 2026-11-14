-- Prepared only; verify backup and MySQL 8.4 compatibility before deployment.
ALTER TABLE parametro_sistema ADD COLUMN alerta_seguro_dias INT NOT NULL DEFAULT 7 CHECK (alerta_seguro_dias BETWEEN 1 AND 365);
