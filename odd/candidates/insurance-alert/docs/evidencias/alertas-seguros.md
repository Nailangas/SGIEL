# Anticipación de alerta por vencimiento de seguros

La anticipación para emitir alertas de pólizas de seguro próximas a vencer se
configura en Parámetros del sistema en días (rango 1–365, valor inicial 7 días).
El proceso de automatización evalúa las pólizas vigentes con fecha de vencimiento
dentro de la ventana configurada respecto a la fecha actual y genera alertas críticas
nominales, deduplicando avisos no leídos para evitar repeticiones en el mismo día.

En una instalación nueva se aplica la migración 001 y posteriormente la 008 en orden
numérico. En una instalación existente con 001 aplicada, la migración 008 añade
exclusivamente la columna `alerta_seguro_dias`. Verificar respaldo y compatibilidad
con MySQL 8.4 antes de migrar. Ante esquemas heredados sin la columna, la lectura
utiliza el valor por defecto de 7 días y la operación de guardado falla de forma
segura (fail-closed) sin modificar el registro ni registrar auditoría espuria.

La configuración conserva versión y auditoría (`log_auditoria`) mediante el modelo
`ParametroSistema`. No modifica la vigencia de vacantes (120hs en esquema histórico y
72hs por defecto configurable) ni altera el corte de turno de comedor (13:00).

La verificación se ejecuta en SQLite en memoria aislado; no demuestra integración
HTTP completa, concurrencia en MySQL 8.4 ni programador de tareas en producción.
