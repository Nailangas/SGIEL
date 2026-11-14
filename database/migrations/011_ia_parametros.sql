ALTER TABLE parametro_sistema
  ADD COLUMN ia_modelo varchar(100) NOT NULL DEFAULT 'llama3',
  ADD COLUMN ia_timeout_segundos int NOT NULL DEFAULT 45,
  ADD CONSTRAINT chk_ia_timeout_segundos CHECK (ia_timeout_segundos BETWEEN 1 AND 300);
