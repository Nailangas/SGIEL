-- 038: Agregar campo opcional de descripción/perfil del espacio formativo para gestión y reportes IA.
ALTER TABLE `espacio_formativo`
  ADD COLUMN `descripcion` varchar(255) NULL DEFAULT NULL AFTER `nombre_espacio`;
