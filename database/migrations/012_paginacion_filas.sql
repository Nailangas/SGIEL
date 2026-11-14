ALTER TABLE parametro_sistema
  ADD COLUMN paginacion_filas int NOT NULL DEFAULT 20,
  ADD CONSTRAINT chk_paginacion_filas CHECK (paginacion_filas BETWEEN 5 AND 100);
