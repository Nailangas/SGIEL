# Corte de turno de comedor

La hora de inicio del turno tarde se configura en Parámetros con formato HH:MM;
por defecto es 13:00. Antes de esa hora se selecciona Mañana y desde esa hora,
Tarde. Una selección explícita de turno tiene prioridad.

En una instalación nueva se aplica la migración 001 y luego la 009 en orden
numérico. En una instalación existente con 001 aplicada, la migración 009 agrega
la columna. Verificar respaldo y compatibilidad MySQL antes de migrar. Sin la columna, la lectura usa 13:00 y el guardado falla sin cambios.
La configuración conserva versión y auditoría mediante el modelo existente.

La prueba aislada usa SQLite en memoria; no demuestra HTTP, MySQL ni despliegue.
