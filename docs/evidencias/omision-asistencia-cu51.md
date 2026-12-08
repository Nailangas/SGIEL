# CU51 — omisión de carga de asistencia

Implementación estática y prueba sintética de la alerta neutral `Carga de asistencia incompleta`. El cron evalúa únicamente infantes activos con matrícula `Vigente`, la sala/turno asignados en la fecha y el corte configurado; una asistencia parcial también genera alerta. No inserta ni modifica filas de `asistencia_infante`. La deduplicación pendiente es por sala, fecha y turno. Las consultas de Dirección no incluyen nombres ni información clínica.

Validación previa e independiente comunicada por el padre: `OK`, sin contador de aserciones y sin hallazgos severos tras la aclaración. No se atribuye a esa ejecución cobertura adicional.

Continuación de verificación T3/S3 (sin cambios de producto): se conservan las seis aserciones previas y se agregan controles con sala elegible asignada en la misma fecha real y fin configurado `NULL`, antes de crear cualquier alerta pendiente. Se verifica que `Ausente` y `Justificado` cuentan como carga registrada, conforme al enum exacto de `asistencia_infante` en `database/schema.sql` (`Presente`, `Ausente`, `Justificado`), sin una alerta pendiente que pueda ocultar el resultado por deduplicación. Los snapshots comparan todas las filas de las tablas sintéticas y `sqlite_sequence`: al crear la alerta únicamente cambian la fila esperada y su contador; ante fin ausente y carga completa no cambia nada.

Nueva ejecución del escritor, una sola vez con timeout de 30 s: `php -d max_execution_time=30 tests/room-attendance-omission-alert.php` — exit 0, stdout exacto `OK 14 assertions` seguido de salto de línea; sin stderr observado. No se ejecutaron otras suites, bootstrap, base privada ni red. Esta ampliación de pruebas sobre producto existente no requiere RED de cambio de comportamiento.

## Cierre acotado T3/S3

El padre revisó `models/RoomAttendanceOmissionAlert.php` y comunica que el explorador `mxevdoj4` comprobó la implementación `fc6f1c7`, la evidencia y el criterio S3. En el checkpoint de pruebas `c945d1b`, la ejecución actual observada por el padre de `php -d max_execution_time=30 tests/room-attendance-omission-alert.php` terminó con exit 0, stdout exacto `OK 19 assertions\n` y stderr vacío. Las 14 aserciones anteriores son evidencia histórica, no el contador actual.

La prueba actual cubre antes y al corte, corte ausente, carga parcial y deduplicación; compara filas y contadores ante la creación y varios casos sin cambios, incluyendo cargas `Ausente` y `Justificado`. Comprueba mensaje neutral, lectura idéntica por SuperAdmin sin personal y rechazo exacto sin mutación para cuatro actores no autorizados. La política compartida `AdminAccessPolicy` utilizada no se modificó; esta constatación no elimina riesgos de los límites de autorización de la funcionalidad original.

S3 queda satisfecho exclusivamente en el alcance de revisión de código del padre y prueba sintética. Esta actualización es documental y no repitió pruebas. La concurrencia MySQL sigue sin verificarse; SQLite en memoria no demuestra despliegue, bloqueo concurrente ni ejecución del scheduler.

La migración `database/migrations/025_alerta_omision_asistencia.sql` queda preparada y no aplicada.
