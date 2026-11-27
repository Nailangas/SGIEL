# Autocompletado de aspirantes y retiros anticipados

IMPLEMENTATIONAUTHORIZED para estas dos funciones reales; este corte es exclusivamente documental, sin implementación ni cierre.

## Specs

S1. «En el formulario de Lista de Espera FIFO, agregar un selector/buscador por DNI de infantes ya existentes en estado Aspirante para autocompletar sus datos y los de su tutor sin reescribirlos.»

S2. «Agregar en el listado de asistencia diaria un botón de "Registrar Retiro / Salida anticipada" con hora exacta para saber exactamente qué niños siguen físicamente presentes en la fundación en cada momento.»

S3. «Custodia activa y Directora — recomendado» / «Auxiliar solo en su sala asignada; Directora activa puede intervenir con actor registrado.»

S4. «Hora automática y corrección auditada — recomendado» / «Usar hora del servidor; doble envío no duplica. Solo Directora puede anular un registro erróneo con motivo, conservando el historial; sin reingreso automático.»

S5. «Solo presencia actual — recomendado» / «Conservar el presentismo diario y las órdenes de comedor; el retiro solo descuenta del indicador de presencia física.»

S6. «Preparar migración — recomendado» / «Implementar persistencia y pruebas sintéticas; la aplicación real queda pendiente de una operación separada autorizada.»

S7. «Permitir la salida posterior — recomendado» / «Conservar el retiro erróneo, su anulación y la salida posterior como registros auditados; solo una salida vigente a la vez.»

## Tasks

| Unidad | Specs | Trabajo | Estado | Commit |
|---|---|---|---|---|
| T1 | S1 | Una unidad de comportamiento: modelo, controlador, interfaz y prueba del buscador/autocompletado. | done_scoped | e4213f7 |
| T2a | S2–S6 | Registro, presencia y esquema/migración preparada, sin aplicación real. | done_scoped | d65b236 |
| T2b | S4, S7 | Anulación auditada y salida posterior con historial. | done_scoped | e4d3d20 |
| T3a | S2–S7 | Controlador, rutas, despacho y contrato público; S3–S7 MET acotado al controlador. | verified_scoped_controller | d2678d9 |
| T3b | S2–S7 | Interfaz de asistencia implementada; aceptación pendiente sobre T3a parcial. | implemented_verified_subset_PARTIAL | d2678d9 |
| T4 | S1–S7 | Verificación y cierre con evidencia, sujeto a resultados y revisión correspondientes; depende de T1–T3b. Subconjunto sintético guardado→formulario→retiro→formulario verificado; pendientes integración real, navegador, MySQL y concurrencia. | PARTIAL | pendiente |

### Restricciones técnicas

- Conservar la política de roles existente y CSRF; DNI como cadenas de 8 dígitos.
- Sin configuración privada, bootstrap completo, base de datos real, cron, IA, dependencias ni push; no aplicar migraciones ni tocar datos reales.
- Preservar todos los ciclos anteriores agotados sin reiniciarlos; unidades de trabajo de aproximadamente 400 líneas.
- La autorización real sustituye el alcance solo visual únicamente para estas dos funciones. Comedor permanece diferido al final y no constituye alcance nuevo.

## Log

L14. Continuación solicitada «continua»; antecedente «googlea. busca la causa las.soluciones pruebalas. y reportate a mi. cuandonya esté resuelto todas las T». Contrato observacional nuevo: `php -l tests/attendance-departure-integration-contract.php` exit 0, stdout `No syntax errors detected in tests/attendance-departure-integration-contract.php`, stderr vacío; una ejecución `php tests/attendance-departure-integration-contract.php` exit 0, stdout `OK: 8 checks; synthetic attendance-departure integration.`, stderr vacío. CGI sintético de un proceso, POST real para `filter_input`, controladores y modelos públicos reales, SQLite en memoria y helpers sintéticos: guardado Presente y auditoría, formulario, retiro, segundo formulario y preservación de asistencia, eventos y orden de comedor posteriores al guardado. Esquema sintético adaptado de fixtures existentes; inspección explícita de tablas para eventos, órdenes y auditorías sin API pública de lectura. Sin RED significativo por cobertura observacional sin cambio de producto; no se repitieron los contratos históricos. No prueba dispatcher, middleware, autenticación real, navegador, MySQL ni concurrencia; T4 sigue PARTIAL y UX T9 no cierra.

L13. Ampliación persistente autorizada de aceptación GET sintético: lint `php -l tests/infant-departure-get-contract.php` salida 0, stdout `No syntax errors detected in tests/infant-departure-get-contract.php`, stderr vacío; una ejecución `php tests/infant-departure-get-contract.php` salida 0, stderr vacío, 10 PASS: auxiliar titular, Directora activa, auxiliar de otra custodia, actor inactivo, vista previa, hoy/pasado/futuro, matrícula inactiva, presencia física frente a asistencia diaria, datos sin cambios y tablas de retiro ausentes sin conteo falso. Helper `departureView` por reflexión con modelos públicos y SQLite en memoria, no HTTP completo; sin navegador, MySQL ni concurrencia. El fallo histórico de parseo ejecutó cero casos; el temporal ya no existe y no se afirma reparar sus bytes originales. Sin RED significativo por ampliación de pruebas sin producto; sin reiniciar correcciones T3a/T3b 1/1. T4 permanece PARTIAL: falta guardado exitoso previo e integración completa.

L12. La persona seleccionó «Autorizar un intento nuevo y acotado»: «Solo el contrato sintético de retiros; preparación mínima y una ejecución. Conserva el fallo anterior y todos los demás límites.» `mwxzq68w` ejecutó un único intento nuevo con allowlist pública de 10 archivos: `tests/infant-departure-http-contract.php`, `models/InfantAttendance.php`, `models/InfantDeparture.php`, `models/DirectorPolicy.php`, `models/LogAuditoria.php`, `models/AssignmentHistory.php`, `controllers/AttendanceController.php`, `middleware/RolePreview.php`, `config/routes.php` e `index.php` (los dos últimos solo estáticos). Marcadores `setup:start`, `dirs-done`, `copy-done`, `cd-done`, `test:finished`; salida 0, stdout `OK: 24 checks; synthetic controller contract.`, stderr vacío. T3a S3–S7 MET acotado al controlador: sustituye la falta histórica de PASS independiente sin borrar el timeout L11. Correcciones T3a/T3b permanecen agotadas 1/1; scratch retenido `/tmp/tmp.BddGL8qSWx`. Permanecen pruebas independientes de vista 4 y modelo 38, y ACK de integración de los mismos bytes `d2678d9` / procedencia documental `43cbead`. Aceptación y T4 PARTIAL: falta guardado exitoso previo, matriz GET de actores/fechas/migración ausente, navegador, MySQL nativo y concurrencia.

L11. Corrección de procedencia: el intento histórico `mwxzc75w` ejecutó como una sola llamada `set -o pipefail; s=$(mktemp -d); mkdir -p ...; tar --exclude=./.git -cf - . | tar -xf - -C "$s/work"; cd "$s/work"; export HOME=...TMPDIR=...; php tests/infant-departure-http-contract.php; php -l ...4files; printf SCRATCH`. La llamada compuesta completa agotó 30 s sin stdout, stderr, código de salida ni ruta capturada; sin marcadores se desconoce si terminó la copia o empezó PHP. No se atribuye el timeout al test HTTP, cuya ejecución independiente queda desconocida, sin PASS. Se retracta la hipótesis del explorador de tablas omitidas: las tablas existen; no se probó causa de producto. Sin reintento ni copia automática. T3a/T3b: commit parcial de integración `d2678d9`; revisión nativa `review-b31bea213aa6d91c` APPROVED ACK, autoridad consumida, target `1aa53efcdadcefb18bbb22f1d17901f2ba21e836fa87f7af6b5a01bf48216e38`. Aceptación parcial: 4 PASS independientes de vista; HTTP 24 PASS solo del escritor. Avisos nativos no bloqueantes `R2-director-registration-guard` (`controllers/AttendanceController.php:108`, guardia de custodia seleccionada para Directora) y `R4-db-failure-hidden` (`controllers/AttendanceController.php:109`, fallback PDO silencioso) comunicados a la persona; no se abrió corrección. Prueba previa de modelo 38 PASS sigue válida; T4 PARTIAL.

L10. T3b implementado, aceptación parcial: `mwxydrnm` observó `php tests/infant-departure-view-contract.php` 4 PASS/salida 0 y lints PASS, sin nuevo defecto severo; el padre observó el mismo runner 4 PASS y diff check PASS. Corrección T3b 1/1 agotada. Persisten brechas de actores, fechas, matrícula, GET real con migración ausente, preservación de conteos y navegador. T3a conserva timeout independiente de 30 s sin salida ni PASS, sin reintento. T3a+T3b suman aproximadamente 209 líneas de fuente/pruebas/documentación más estas actualizaciones, menos de 400; se planea un commit parcial de integración sujeto a revisión nativa, aún no realizado. T4 permanece PARTIAL; sin prueba MySQL nativo ni concurrencia y sin aplicar DDL. La evidencia previa T2b de L7 permanece válida.

L9. El padre dispuso T3a PARTIAL: verificación detenida sin reintento; se conserva el timeout independiente sin salida y las 24 comprobaciones del escritor, sin PASS funcional independiente. Autoriza continuar T3b sobre el candidato existente; la funcionalidad completa permanece PARTIAL y no se reabren correcciones T3a.

L8. T3a: candidato sin commit, revisión nativa aún pendiente; corrección 1/1 agotada. Verificador independiente `mwxxkyvk` informa análisis estático y lints PASS acotados a S3/S4/S5/S7; el intento compuesto que incluía `php tests/infant-departure-http-contract.php` agotó 30 segundos sin salida capturada (ver corrección de procedencia L11; no se sabe si PHP comenzó), por lo que no hay PASS funcional independiente. Las 24 comprobaciones PASS son evidencia del escritor únicamente. Falta prueba de preservación del guardado exitoso de asistencia; `submit` no cambió y no se demostró regresión. T3b sigue pendiente y depende de T3a. Sin reintento; conservar `/tmp/tmp.p9HkSo95pX`.

L7. T2b: commit acotado `e4d3d20`; revisión nativa `review-67b9f6ecd07ca4d7` APPROVED ACK, autoridad consumida, target SHA-256 `8076bd5628b2f9abf3255b868fce89ec15d93255f621e111bcb1da901b397aba`. Verificador `mwxxb89y` informó S4/S7 MET acotado, 38 PASS, stderr vacío y salida 0; el padre confirmó 38 PASS y diff check. Sin certificación MySQL o concurrencia ni aplicación de migración; no implica cierre global.

L6. T2a: commit acotado `d65b236`, revisión nativa `review-6115eace4007a607` APPROVED ACK, autoridad consumida. El verificador `mwxx5a9r` aclaró S3 MET/FIXED por unión canónica estática y GREEN 24 observado; el RED adicional no solicitado falló al preparar por Python ausente (255), preservado en L5 pero sin brecha S3 restante. Sin rerun para esta conciliación; corrección T2a 1/1 agotada. No implica cierre global.

L5. T2a: seguimiento independiente observó GREEN 24 PASS, stderr vacío y salida 0, y verificó estáticamente la unión de custodia canónica; no pudo certificar S3 porque la preparación de su RED adicional falló por Python ausente (salida 255). El padre observó el runner 24 PASS/salida 0 y diff check satisfactorio. Corrección agrupada agotada 1/1; revisión pendiente, sin nuevo intento. T2b y T3 pendientes. DDL nativo y concurrencia sin probar; evidencia y límites en `docs/evidencias/infant-departure-contract.md`.

L4. Decisión humana: «Permitir la salida posterior — recomendado» / «Conservar el retiro erróneo, su anulación y la salida posterior como registros auditados; solo una salida vigente a la vez.» La anulación corrige un error y no representa un reingreso físico.

L3. T1/S1: commit acotado `e4213f7`; revisión nativa `review-440b5e375928156a` APPROVED ACK CLOSED (autoridad consumida). Verificación independiente y del padre: 15 PASS. Se mantienen los límites de L2; no implica cierre global.

L2. T1/S1: verificación independiente `mwxteo5o` informa S1 cumplida, runner 15 PASS con stderr vacío, lints y prueba compuesta aislada de capacidad, FIFO y duplicado sin cambios; el padre confirma runner 15 PASS/OK/salida 0 y diff check satisfactorio. Evidencia y límites en `docs/evidencias/aspirant-lookup-contract.md`. Revisión nativa y commit pendientes; siguiente unidad T2 pendiente. Sin prueba de navegador, sustitución directa de ID oculto, autenticación/index reales ni MySQL. Temporal del verificador retenido: `/tmp/tmp.jUf2N5fR1a`.

L1. Solicitud humana exacta: «resuelve todos los pendientes». Selección: «Sí: autocompletado y retiro reales» / «Autoriza backend, interfaz y pruebas aisladas para ambas funciones; sin aplicar migraciones ni tocar datos reales. Si aparece una política de retiro sin definir, la resolveremos antes de implementarla.» Decisiones: «Custodia activa y Directora — recomendado» / «Auxiliar solo en su sala asignada; Directora activa puede intervenir con actor registrado.»; «Hora automática y corrección auditada — recomendado» / «Usar hora del servidor; doble envío no duplica. Solo Directora puede anular un registro erróneo con motivo, conservando el historial; sin reingreso automático.»; «Solo presencia actual — recomendado» / «Conservar el presentismo diario y las órdenes de comedor; el retiro solo descuenta del indicador de presencia física.»; «Preparar migración — recomendado» / «Implementar persistencia y pruebas sintéticas; la aplicación real queda pendiente de una operación separada autorizada.»
