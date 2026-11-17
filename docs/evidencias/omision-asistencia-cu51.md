# CU51 — omisión de carga de asistencia

Implementación estática y prueba sintética de la alerta neutral `Carga de asistencia incompleta`. El cron evalúa únicamente infantes activos con matrícula `Vigente`, la sala/turno asignados en la fecha y el corte configurado; una asistencia parcial también genera alerta. No inserta ni modifica filas de `asistencia_infante`. La deduplicación pendiente es por sala, fecha y turno. Las consultas de Dirección no incluyen nombres ni información clínica.

Validación previa e independiente comunicada por el padre: `OK`, sin contador de aserciones y sin hallazgos severos tras la aclaración. No se atribuye a esa ejecución cobertura adicional.

Continuación de verificación T3/S3 (sin cambios de producto): se conservan las seis aserciones previas y se agregan controles con sala elegible asignada en la misma fecha real y fin configurado `NULL`, antes de crear cualquier alerta pendiente. Se verifica que `Ausente` y `Justificado` cuentan como carga registrada, conforme al enum exacto de `asistencia_infante` en `database/schema.sql` (`Presente`, `Ausente`, `Justificado`), sin una alerta pendiente que pueda ocultar el resultado por deduplicación. Los snapshots comparan todas las filas de las tablas sintéticas y `sqlite_sequence`: al crear la alerta únicamente cambian la fila esperada y su contador; ante fin ausente y carga completa no cambia nada.

Nueva ejecución del escritor, una sola vez con timeout de 30 s: `php -d max_execution_time=30 tests/room-attendance-omission-alert.php` — exit 0, stdout exacto `OK 14 assertions` seguido de salto de línea; sin stderr observado. No se ejecutaron otras suites, bootstrap, base privada ni red. Esta ampliación de pruebas sobre producto existente no requiere RED de cambio de comportamiento.

La concurrencia MySQL sigue sin verificarse; la prueba utiliza SQLite en memoria y no demuestra despliegue ni bloqueo concurrente.

La migración `database/migrations/025_alerta_omision_asistencia.sql` queda preparada y no aplicada.
