-- Migración 035: Modelo IA Ollama predeterminado compatible con modelos etiquetados actuales
-- Actualiza DEFAULT de parametro_sistema.ia_modelo a llama3.1:8b y migra instalaciones con valor legado 'llama3'.

ALTER TABLE `parametro_sistema`
  MODIFY COLUMN `ia_modelo` varchar(100) NOT NULL DEFAULT 'llama3.1:8b';

UPDATE `parametro_sistema`
SET `ia_modelo` = 'llama3.1:8b',
    `version` = `version` + 1
WHERE `id` = 1
  AND (`ia_modelo` = 'llama3' OR TRIM(`ia_modelo`) = '');
