# CU36: una ración especial por infante y emisión formal de orden de comedor

## Corrección acotada T40

`InfantAttendance::computeKitchenOrder()` contaba advertencias de alergias como raciones. Un infante con dos alergias activas producía dos raciones especiales, aunque necesitaba una sola. La corrección cuenta identificadores de infantes con dieta especial y conserva todas las advertencias individuales, con sus alérgenos y dietas sustitutas.

No se cambian horarios configurables, selección de turno, consultas de asistencia, permisos ni esquema SQL. Una ración por infante es una unidad de conteo, no un valor predeterminado configurable. No se agrega un interruptor que permita violar esa igualdad.

## Emisión formal y auditoría atómica T43 (CU-36 / Contrato 19)

Se implementó el flujo completo de emisión formal de la orden diaria de cocina desacoplando la previsualización y la persistencia transaccional:
1. **Previsualización de solo lectura (`GET /comedor`):** `AttendanceController::kitchen()` invoca el método puro `InfantAttendance::previewKitchenOrder()`. La consulta de pantalla es estrictamente no mutativa: no inserta ni actualiza registros en `orden_comedor`, no actualiza marcas de tiempo `generado_en` y no asienta registros en `log_auditoria`.
2. **Emisión explícita (`POST /comedor/emitir`):** Endpoint autenticado protegido con CSRF (`validCsrf()`) y autorización basada en el personal voluntario activo (`personal_voluntario.activo = 1` y `funcion_operativa IN ('Directora', 'Auxiliar de Sala')`). Se rechaza con HTTP 403 a usuarios inactivos, administradores sin rol operativo habilitado o peticiones con CSRF inválido, garantizando que ninguna tabla ni secuencia autoincremental sea alterada ante accesos no autorizados. Sin restricción restrictiva de custodia de aula particular para el reporte consolidado de turno.
3. **Validación de parámetros:** Fechas estrictas `Y-m-d` validadas con `DateTimeImmutable::createFromFormat('!Y-m-d')` y turnos en `['Manana', 'Tarde']`. Rechazo con HTTP 400 ante parámetros ausentes, vacíos, arreglos no escalares o fechas inválidas en calendario. No se imponen restricciones inventadas sobre fechas futuras ni sobre resultados con cero presentes.
4. **Transacción atómica y privacidad estricta (Ley N° 25.326):** `InfantAttendance::emitKitchenOrder()` ejecuta en transacción PDO la inserción o actualización en `orden_comedor` y exactamente un registro en `log_auditoria` (`accion = 'Emitir Orden Comedor'`, `tabla_afectada = 'orden_comedor'`, `id_registro_afectado = $idOrden`). El detalle JSON (`detalle_cambio`) incluye exclusivamente `id_orden`, `fecha`, `turno`, `total_presentes`, `raciones_estandar` y `raciones_especiales`. Se omiten de forma absoluta nombres de infantes, salitas, alérgenos, dietas sustitutas y severidades clínicas. Fallos en la auditoría provocan rollback transaccional completo y respuesta HTTP 500 genérica sin revelar excepciones internas.
5. **Corrección de privacidad en `saveAttendance` (CU-30):** Se reemplazó el volcado anidado de la orden completa y alertas clínicas nominales que se embebía en la auditoría de asistencia por un resumen cuantitativo con conteos agregados, fecha, turno e identificador de orden. La emisión y auditoría de la orden se ejecutan dentro de la transacción externa única de `saveAttendance` sin transacciones anidadas ni commits duplicados, asegurando que ambos registros de auditoría y los datos de asistencia retrocedan conjuntamente ante fallos.
6. **Compatibilidad legada:** Se preserva la firma pública de `InfantAttendance::computeKitchenOrder($date, $turno)` con dos argumentos para llamadores existentes, separando internamente el cálculo y la persistencia sin exigir usuario obligatorio ni generar auditorías ficticias.
7. **Interfaz:** Se incorporó el botón de emisión en `views/kitchen/index.php` con formulario POST, token CSRF, campos ocultos de fecha/turno y paneles de mensajes informativos sin alterar el diseño base.

## Corrección agrupada 1 (T43 consumida): guarda de actor a nivel de modelo

Tras el hallazgo causal independiente `mwfbbm8w-6g-ixid` donde `InfantAttendance::emitKitchenOrder()` aceptaba actores arbitrarios (ej. 999999) si se invocaba directamente, se implementó la guarda de autorización a nivel de modelo:
- **Validación dentro de transacción:** Antes de ejecutar cualquier inserción o actualización en `orden_comedor`, se consulta `personal_voluntario` con bloqueo `FOR UPDATE` en MySQL (`activo = 1` y `funcion_operativa IN ('Directora', 'Auxiliar de Sala')`).
- **Fallo seguro:** Si el actor es 0, nulo, inexistente, inactivo o posee otra función operativa (ej. 'Mantenimiento y Limpieza'), se lanza `DomainException` sin escribir orden ni auditoría.
- **Ruta controlada en controlador:** `AttendanceController::emit()` captura `DomainException` y retorna HTTP 403.
- **Comportamiento transaccional:** Si `emitKitchenOrder` posee la transacción (`$ownsTransaction`), ejecuta rollback automático. Si es invocada dentro de una transacción externa preexistente (como en `saveAttendance`), la transacción externa permanece abierta y bajo control del llamador para que este ejecute el rollback integral, sin provocar commits o rollbacks no deseados.
- **Pruebas directas:** Se agregaron pruebas unitarias directas sobre el modelo para actor 999999, actor 0, inactivos, roles erróneos, llamadas válidas para Directora/Auxiliar y comportamiento en transacción externa.

## Evidencia observada

- RED inicial T43: `php tests/kitchen-emission.php` finalizó con código 255 al constatar que `GET /comedor` escribía en `orden_comedor`.
- RED corrección agrupada T43: `php tests/kitchen-emission.php` finalizó con código 255 al rechazar `DomainException` esperada para actor inexistente 999999 en llamada directa a `emitKitchenOrder()`.
- GREEN final T43: `tests/kitchen-emission.php` completó 71 comprobaciones PASS (exit code 0): previsualización GET de solo lectura sin escrituras, rechazo CSRF 403, denegación por rol inactivo o genérico 403, validación de fecha/turno 400, emisión por Directora 303, emisión por Auxiliar 303, consistencia de `orden_comedor`, auditoría única y atómica identificada con `id_orden` y usuario, exclusión estricta de datos clínicos en auditoría, emisión en fecha futura, emisión con 0 presentes, rollback HTTP 500 ante fallo de auditoría, auditoría atómica dual en `saveAttendance` sin fuga clínica, preservación de `computeKitchenOrder`, rechazo a nivel modelo de actor 999999 / 0 / inactivo / rol erróneo con `DomainException`, y preservación de transacción externa.
- Regresiones verificadas:
  - `php tests/kitchen-rations.php`: 6 checks PASS.
  - `php tests/dining-cutoff-parameters.php`: 19 checks PASS (tras alinear el fixture a las columnas canónicas `alergeno`, `menu_sustituto_indicado`, `severidad`, `activa`).
  - `php tests/vaccine.php`: 84 checks PASS.
  - `php tests/medical-basic.php`: 28 checks PASS.
  - `php tests/medical-basic-http.php`: 10 checks PASS.
  - `php tests/allergy.php`: 36 checks PASS.
  - `php tests/medical-clearance.php`: 28 checks PASS.
  - `php tests/cardiogram.php`: 41 checks PASS.
  - `php tests/database-contract.php`: 21 checks PASS.
  - Total: 344 comprobaciones PASS en 10 suites de prueba independientes, exit code 0.

## Límites

Pruebas ejecutadas sobre entornos sintéticos SQLite en memoria y disco local temporal. Integración en MySQL 8.4 productivo, pruebas de concurrencia real y revisión RDD nativa pendientes bajo T4. Sin commits, push ni operaciones en bases de datos reales.


## Cierre independiente T43

Nuevo intento explícitamente autorizado S50: mwfcl7ta-6j-8h2c pasó71 controles de emisión y273 de regresión (344 total), diez comandos exit0/stderr vacío y ocho lints. Preparación mínima337383bytes, capacidad por disk_free_space y prueba de escritura, sin exigir inodos no soportados en Windows. Hashes fuente y estado Git sin cambios. Quedaron acreditadas las guardas del modelo, GET sin escritura, POST/CSRF, privacidad y atomicidad dentro del alcance SQLite/HTTP local. Los intentos fallidos previos se conservan como historia. No acredita MySQL/TLS/concurrencia ni revisión nativa o entrega.
