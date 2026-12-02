-- 040: Agregar días de cursado, horario de inicio/fin y duración en horas a espacio_formativo.
ALTER TABLE `espacio_formativo`
  ADD COLUMN `dias_semana` varchar(80) NULL DEFAULT NULL AFTER `turno`,
  ADD COLUMN `horario_inicio` time NULL DEFAULT NULL AFTER `dias_semana`,
  ADD COLUMN `horario_fin` time NULL DEFAULT NULL AFTER `horario_inicio`,
  ADD COLUMN `duracion_horas` decimal(4,2) NULL DEFAULT NULL AFTER `horario_fin`;
