-- MySQL 8+: additive CU11 provenance. Run once after a verified private backup.
-- Existing notices remain Vigente; their unspecified type/reason provenance is deliberately NULL.
ALTER TABLE aviso_inasistencia
  ADD COLUMN tipo_novedad ENUM('Inasistencia Total','Llegada Tardía') NULL,
  ADD COLUMN observacion VARCHAR(255) NULL,
  ADD COLUMN estado ENUM('Vigente','Cancelación Pendiente de Revisión','Cancelado Confirmado') NOT NULL DEFAULT 'Vigente',
  ADD COLUMN id_asignacion_original INT NULL,
  ADD COLUMN id_auxiliar_original INT NULL,
  ADD COLUMN id_alerta_cobertura INT NULL,
  ADD COLUMN actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
-- No unique key is added: legacy duplicate notices are preserved. Runtime locks the auxiliary
-- identity and candidate notice before update/insert. Apply with an administrator, never via web runtime.
