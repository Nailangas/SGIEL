-- Prepared only; verify backup and MySQL compatibility before deployment.
ALTER TABLE parametro_sistema ADD COLUMN kiosco_token_dias INT NOT NULL DEFAULT 30 CHECK (kiosco_token_dias BETWEEN 1 AND 365);
