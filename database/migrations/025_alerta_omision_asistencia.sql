-- CU51: preparar alerta neutral por omisión de carga; no aplicar automáticamente.
ALTER TABLE alerta_sistema
  MODIFY tipo_alerta enum('Sala Descubierta','Alergia Comedor','Vencimiento Seguro EBY','Inasistencia Reiterada Infante','Vacante FIFO Expirada','Jornada Inconclusa','Dosis Pendiente','Apto Fisico Vencido','Carga de asistencia incompleta') NOT NULL,
  ADD COLUMN id_espacio_alerta int DEFAULT NULL,
  ADD COLUMN fecha_alerta date DEFAULT NULL,
  ADD COLUMN turno_alerta enum('Manana','Tarde') DEFAULT NULL,
  ADD COLUMN alerta_omision_pendiente varchar(80) GENERATED ALWAYS AS (CASE WHEN tipo_alerta = 'Carga de asistencia incompleta' AND leida = 0 THEN CONCAT(id_espacio_alerta, '|', fecha_alerta, '|', turno_alerta) END) STORED,
  ADD UNIQUE KEY uk_alerta_omision_pendiente (alerta_omision_pendiente);
