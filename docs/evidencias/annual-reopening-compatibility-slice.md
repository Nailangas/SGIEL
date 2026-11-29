# S1 — corte de compatibilidad de reapertura

## Intención y alcance

Este corte reúne `controllers/AnnualReportController.php`, `models/AnnualReportAI.php` y `tests/annual-report-reopening-compatibility.php`. Para motivo vacío el controlador usa `Reapertura solicitada por Dirección`; el motivo queda en el historial y la auditoría. Si falta `annual_report_reopenings`, se informa a administración que revise la migración 032; se rechaza la reapertura y se conserva el rollback, sin omitir historial ni auditoría. Otros fallos mantienen el mensaje genérico.

La actualización ya era compatible con la ausencia de la columna opcional `motivo_reapertura`: no se cambió el modelo por esa hipótesis. El estado utilizado por la implementación es `Borrador Preliminar`.

## Comprobaciones observadas previamente

- `php tests/annual-report-reopening-compatibility.php`: GREEN reportado, exit 0, 9 comprobaciones SQLite en memoria; cubre motivo explícito y por defecto, ID, historial, auditoría, diagnóstico y rollback. RED previo: exit 1, `actionable missing history diagnostic`.
- Las métricas 44 infantes, 61.0 horas, 4 raciones y 3 dietas son datos sintéticos del fixture, no prueba de datos productivos ni de regeneración.
- Se reportaron núcleo 31/31, guardado 55/55 y descarte 46/46; el padre los volverá a ejecutar antes del commit. El verificador independiente del núcleo anterior informó 31/31 y otras suites aprobadas, sin prueba extremo a extremo de este corte.

## Límites y revisión

Se desconoce la excepción y causa del incidente productivo; historial ausente es una posibilidad sintética, no diagnóstico confirmado. No hubo acceso MySQL ni aplicación de migraciones. Quedan sin demostrar navegación real, regeneración con métricas reales y reaprobación; S1 sigue parcial. No se reintentaron los casos HTTP anteriores agotados.

La revisión anterior corresponde a otro linaje y no implica aprobación nativa de este nuevo corte: requiere revisión propia antes de su commit. Esta evidencia documenta intención existente, no completitud de la funcionalidad.
