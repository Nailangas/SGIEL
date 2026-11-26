# T7 — disponibilidad de auxiliar, contrato aislado

Alcance S3; T7 continúa parcial. `tests/availability.php` prueba parseo y umbral del modelo, y `tests/assignment-history-consumers.php` cubre persistencia de modelo; no se repitieron. `tests/http.php` contiene cobertura histórica de disponibilidad, pero no se ejecutó; esta ejecución acota estados del controlador y vista con fixture sintético.

`php -l tests/availability-state-isolated-contract.php`: exit 0, sin errores de sintaxis.

`php tests/availability-state-isolated-contract.php`: una ejecución, exit 0, 10/10, stderr vacío:

```text
FIXTURE C:\Users\naila\AppData\Local\Temp\gpk1KZjv\ga4XYl7c/sgiel-availability-state-d63ec48de7c6fbee
PASS GET empty grid and assignments, ten slots, no writes
PASS POST invalid slot alert and all rows/counters unchanged
PASS POST duplicate slots alert and all rows/counters unchanged
PASS POST stale alert and all rows/counters unchanged
PASS POST CSRF exact rejection and all rows/counters unchanged
PASS POST save exact redirect
PASS GET persisted selection without writes
PASS save synthetic grid and audit counters
PASS GET assigned room escaped and read-only
PASS POST locked assignment alert and all rows/counters unchanged
CHECKS 10 FAILURES 0
```

CGI invoca directamente controlador y modelo reales con reloj fijo, SQLite sintético y helpers públicos extraídos como texto del bootstrap, sin ejecutarlo ni cargar index o configuración privada. Las respuestas GET acreditan render y persistencia visible; las comparaciones de todas las tablas del fixture y `sqlite_sequence` son SQL directo, no cobertura pública. La base y logs de cada solicitud permanecen en el directorio temporal indicado. Sin dispatcher, middleware, autenticación real, navegador, MySQL, concurrencia ni prueba de liberación positiva con historial; no se concluyen defectos ni políticas de autorización. RED no aplica: contrato de verificación de comportamiento existente, sin cambio de producción.
