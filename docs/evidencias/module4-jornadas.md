# T4 — MVP preservado y continuación integral acotada

> Evidencia histórica por unidad, no agenda. Alertas vinculadas y Anulada tienen implementación027 y prueba acotada posterior comunicadas en [BM-011](../backlog-maestro.md#bm-011); los pendientes inferiores no niegan ese avance. Turno histórico, concurrencia y operación permanecen en el maestro, único handoff vigente.

## Nueva aceptación nativa MySQL — T3, evidencia acotada

Comando seguro y único opt-in: `php tests/module4-mysql-acceptance.php --owned-mysql`. No recibe DSN, puerto, directorio ni credenciales. Solo Windows + PDO MySQL + curl + binario fijo MySQL8.4.3; entorno hijo limitado a SystemRoot/WINDIR. Reutiliza `NativeMysqlFactory::environment`, `command`, `serverCommand` e `identity` (incluye `--no-defaults`, `--no-monitor`, datadir/port/version/pid-file/server-id). Servidor y HTTP propios en temporal fresco del sistema, puerto efímero distinto de3306, propietario aleatorio y PID de handle cotejado con archivo antes de DDL. Teardown solo de handles propios y árbol validado sin symlinks; no servicios/PIDs ambientales. No se llama `NativeMysqlFactory::run`, que escribe en storage del repositorio.

- RED estructural previo a implementación: `php tests/module4-mysql-acceptance.php --owned-mysql`, exit1, `CHECKS 0 FAILURES 1`, stderr `FAIL owned native lifecycle implementation exists`. No proceso ni temporal creado. No se atribuye RED de producto.
- Primer intento implementado: mismo comando, exit1, 11 PASS, stderr `FAIL entry exact rows/counter no audit`. `OWNED_PROCESS_TREE_STOPPED yes`, `OWNED_STORAGE_REMOVED yes`. Causa: estadísticas cacheadas de information_schema, no defecto de fichaje. Corrección agrupada **1/1 consumida**: observer usa `information_schema_stats_expiry=0` y login afirma también incremento exacto de auditoría.
- GREEN final: mismo comando, exit0, **102 PASS**, `CHECKS 102 FAILURES 0`, sin stderr observado, `OWNED_PROCESS_TREE_STOPPED yes`, `OWNED_STORAGE_REMOVED yes`. Ambos temporales propios retirados; ninguno retenido.

Validación estática final: `php -l tests/module4-mysql-acceptance.php`, `php -l tests/fixtures/module4-mysql-router.php` y `php -l tests/fixtures/module4-mysql-native-worker.php`: los tres exit0, sin errores sintácticos. `git diff --check -- tests/module4-mysql-acceptance.php tests/fixtures/module4-mysql-router.php tests/fixtures/module4-mysql-native-worker.php docs/evidencias/module4-jornadas.md odd/tasks/module4-completion.md`: exit0/sin salida; límite: estas cinco superficies figuran untracked, por lo que Git no examina su contenido mediante ese comando. `git status --short` final no muestra scratch/cache nuevo de esta aceptación; los scratch ajenos preexistentes se preservan.

Seis tablas InnoDB creadas a partir del DDL canónico exacto en orden de dependencias, con FK/enum/decimal reales y fixtures sintéticas; no dump de datos ni migraciones aplicadas. HTTP real usa rutas públicas, login/CSRF/sesión/password binding/middleware/controladores/modelos reales; helpers públicos extraídos sin ejecutar bootstrap. El dispatcher fixture sigue la configuración de rutas y solo admite seis acciones M4/login; **no ejecuta index.php**. Presentación JSON, reloj y token terminal sembrados son seams explícitos. Aserciones de estado vía observer HTTP exclusivo de fixture, con todas las filas de sus seis tablas y contadores vivos; no lectura directa del almacenamiento por las aserciones.

Cobertura: entrada DNI+PIN, salida, duplicado al mismo instante, Cerrada/Regularizada completa/anulada sin reapertura; estado/auditoría/contadores inalterados en rechazos. Directora activa+SuperAdmin completa 4.50h y anula Regularizada/0.00 con PRG303/flash y auditoría detallada exacta. SuperAdmin con Directora inactiva, función distinta o sin vínculo rechaza completar/anular403; Directora sin rol web adecuado también403. Cuenta web inactiva login422, invitado303, CSRF403, PIN erróneo409 y terminal sin token403. Trigger sintético BEFORE INSERT rechaza auditoría y HTTP503 conserva filas y contadores observados; esto no implica garantía general de contadores sin huecos ante todo rollback InnoDB. Búsqueda literal !/%/_ con distractor, DNI, apellido y vacío, rechazo q[]400 exacto y GET sin efectos.

S1 satisfecho solo para unidad autorizada, no aceptación integral; S2 aporta aceptación terminal/autenticada sintética y reapertura independiente del runner SQLite, no independencia de revisión ni operación BM-033; S3 preservado (solo test/evidencia, una corrección, sin producción/config privada); S4 cubierto en comportamientos indicados, alertas/turno/Anulada siguen pendientes; S5 preservado sin browser/markup ni reapertura UI01. **T3 continúa parcial**, no despliegue ni módulo integral terminado.

Task Size Risk **item2** (seguridad observada: autorización/login), **item3** (contratos compartidos ejercitados, no modificados) y **item5** (riesgos operativos no demostrables con este harness) se mantienen para disposición paterna. No item4 local: no schema/migración productiva ni dependencia cambiada. Pendientes: concurrencia real entre solicitudes/actualización de actor, TLS/enrolamiento, scheduler/retención/acceso/topología/despliegue, alertas vinculadas, turno histórico y decisión Anulada, index/vistas reales y aceptación visual humana. No SMTP ni repetición automática de suites existentes. El worktree ya contenía cambios productivos ajenos; este resultado corresponde a sus bytes actuales, no a HEAD limpio ni a un clone independiente.


Elección humana `mvp_existing_contract`, «MVP actual — más rápido»: SuperAdmin activo y anulación Regularizada/0 preservados. S1–S5 de `odd/tasks/module4-completion.md`, T1/T2 en el commit MVP existente `5567c16`; T3 pendiente. El MVP no cambió producción; la continuación de búsqueda/detalle descrita abajo sí modifica el listado, no seguridad/schema/cron. Búsqueda conservada en `863b54a` con revisión cerrada solo de búsqueda. Unidad posterior de seguridad BLOCKED sin commit; sin cierre integral del módulo.

## Evidencia del escritor

- Excepción acceptance-only: ningún defecto productivo confirmado; no RED funcional inventado ni modificación gratuita del modelo/controlador.
- Primer `php tests/module4-jornadas-contract.php`: exit0, CHECKS53/FAILURES0, CLEANUP PASS; avisos Deprecated por curl_close en PHP8.5 visibles en salida. No primer pase limpio.
- Única corrección agrupada 1/1: liberar handle mediante unset (sin suprimir diagnósticos); reforzar comparación exacta del mensaje, comprobar diagnósticos del servidor y cierre del socket. Presupuesto agotado; no retries/fixes adicionales autorizados.
- Ejecución final del mismo comando: exit0, 54 PASS, `CLEANUP PASS`, `CHECKS 54 FAILURES 0`; stdout 56 líneas, sin diagnósticos stderr observados. Servidor sin PHP Warning/Fatal/Deprecated/Notice. Socket propio cerrado y directorio temporal con sesiones/DB/logs retirado por finally antes del exit.
- `php -l tests/module4-jornadas-contract.php`: exit0, sin errores sintácticos.
- `php -l tests/fixtures/module4-jornadas-router.php`: exit0, sin errores sintácticos.

## Cobertura y límites

HTTP real loopback, login/password binding/sesiones/middleware/roles/CSRF y controladores/modelos reales. Rutas CU15 leídas de configuración pública existente. Fixture reutiliza SQL sintético público existente; AUTOINCREMENT observa contadores. Snapshot JSON exclusivo de fixture expone todas sus tablas para comparación desde el runner vía HTTP, no acceso directo de las aserciones al almacenamiento. Helpers extraídos sin ejecutar bootstrap ni su configuración DB; clases públicas cargadas explícitamente, sin copiar el árbol. Presentación sustituida por JSON: no aceptación de vistas, index real ni navegador.

Completar salida y anular con auditoría exacta/horas/justificación; límite multibyte255 aceptado/256 rechazado, vacío, hora anterior/igual/malformada, ID inválido/inexistente/estado no Inconclusa; denegación invitado/auxiliar/CSRF/cuenta inactiva; fallo de auditoría con rollback. Rechazos comparan todas las tablas y contadores antes/después. Salidas de validación CU15 actuales son PRG303 + flash exacto (no afirmar422 final). En el MVP se aceptaba SuperAdmin sin exigir función operativa Directora; esa decisión histórica queda superada por la unidad de autorización descrita al final. La fixture original vinculaba user2 a una Directora inactiva (no era realmente un actor sin vínculo).

PRESERVE: entrada y salida ordinarias con estado completo/mensaje exacto; token terminal sintético válido y rechazo sin token, PIN erróneo/DNI inválido; Cerrada, Regularizada con salida y Regularizada/0 rechazan reapertura409 exacto sin efectos. Token sembrado: no se prueba enrolamiento real ni TLS. No cambios compartidos productivos: diferencial base/candidato no aplica.

Pendientes históricos del MVP (búsqueda actualizada abajo): alertas vinculadas, buscador CU06/detalle de turno, contrato Anulada no implementado por elección MVP; integración index/login/vistas del despliegue, concurrencia nativa MySQL, aceptación independiente y operación BM-030/033. Manejador503 de la fixture no prueba el catch de index real. UI01 y sus ciclos2/2 no ejecutados ni modificados. No base real, privados, instalaciones, scheduler, offline ni publicación. Padre conserva revisión, commits y entrega.

Risk: integridad de jornadas y auditoría/seguridad de acceso; prueba SQLite sintética del escritor no equivale a cierre integral ni prueba independiente. Temporales de ambas ejecuciones retirados, sin scratch retenido.

## Continuación autorizada sobre 5567c16 — búsqueda y detalle (commit 863b54a)

La autorización integral supera el límite MVP, no los presupuestos agotados. Cubre S1/S3/S4 (búsqueda CU15 y detalle), preserva S2/S5; T3 cuenta ahora con verificación independiente sintética comunicada por el padre; revisión nativa, aceptación del despliegue y operación siguen pendientes. Configuración del worker funcionó; sin retries de configuración ni correcciones de ciclos previos. Esta nueva conducta pasó en implementación inicial: corrección agrupada nueva 0/1 utilizada.

Interfaz GET `/jornadas/inconclusas?q=...`: coincidencia literal parcial por DNI, nombre o apellido, con espacios exteriores eliminados; vacío conserva listado/orden anteriores. Incluye colaboradores inactivos con jornada pendiente; nunca incluye Cerrada. `%`, `_`, `!` son literales, no comodines. `q[]` devuelve400 y cuerpo exacto `Búsqueda inválida.`. Invitado conserva303 vacío a `/login`. GET no altera filas, auditoría ni contadores. Vista real ofrece Buscar/Ver todas, conserva q escapado, diferencia búsqueda vacía sin resultados y mantiene formularios de regularización.

Detalle: fecha y hora de entrada registradas, identidad/función actuales; `turno_asignado=null` y texto exacto `Desconocido (sin registro histórico vinculado)`. `jornada` no vincula asignación histórica (schema267ss). Las asignaciones de sala por fecha y la disponibilidad actual no prueban el turno de esa jornada ni cubren todas las funciones. No se infiere por hora, día ni asignación actual. `PersonalVoluntario::search` además exige estado y enriquece con asignaciones de hoy; no se reutiliza para evitar excluir inactivos o presentar historia falsa. Se conserva su convención ESCAPE literal; no se crea estado compartido nuevo.

### Comandos observados (sin stderr salvo RED indicado)

- `php tests/module4-jornadas-search.php` RED: exit1; stdout `PASS guest search denied unchanged`, `PASS real authenticated login`, `CLEANUP PASS`, `CHECKS 2 FAILURES 1`; stderr `FAIL literal identity search "Ana"`.
- `php tests/module4-jornadas-search.php` GREEN: exit0, 30 PASS, `CLEANUP PASS`, `CHECKS 30 FAILURES 0`; stderr vacío. Incluye HTML real (sin navegador ni carga de recursos externos), login real y snapshots públicos completos antes/después.
- `php tests/module4-jornadas-contract.php`: exit0, 54 PASS, `CLEANUP PASS`, `CHECKS 54 FAILURES 0`; stderr vacío. Preserva regularización/completar/anular, roles, CSRF, auditoría/rollback y fichaje sin reabrir UI01 ni corregir harness agotado.
- `php -l tests/module4-jornadas-search.php; php -l tests/fixtures/module4-jornadas-search-router.php; php -l models/KioskAttendance.php; php -l controllers/JornadaController.php; php -l views/jornadas/inconclusas.php; git diff --check`: exit0; cinco `No syntax errors detected in ...`; diff-check sin salida ni stderr.

No cambios a parsers/helpers compartidos con comandos ajenos: `listInconclusive` solo se consume por el controlador CU15; diferencial base/candidato no aplica. El listado sin q queda cubierto por búsqueda vacía, y regularización/fichaje por los 54 checks anteriores. Temporales sintéticos del sistema retirados por teardown; ningún scratch retenido.

### Verificación independiente y estado de revisión (comunicados por el padre)

Se registra evidencia externa, sin ejecutar nuevos tests ni retries en este seguimiento documental:

- Primer setup aislado del verificador: exit1, `CHECKS 0 FAILURES 1`. El entorno Windows limpio no tenía TEMP/TMP; PHP resolvió el temporal a `C:/WINDOWS`. No fue un primer pase limpio; no se dispone aquí del stderr literal completo ni del comando envolvente exacto.
- Intento corregido del verificador con TEMP/TMP establecidos explícitamente al scratch: `php tests/module4-jornadas-search.php`, exit0, 30 PASS; `php tests/module4-jornadas-contract.php`, exit0, 54 PASS. Ambos con stderr vacío y `CLEANUP PASS`. Cinco lints PHP y diff-check PASS, según el padre. No se inventan rutas scratch ni comandos envolventes no suministrados.
- Spot-check del padre: búsqueda30 PASS y cleanup PASS; no se suministraron exit/stderr adicionales para ese spot-check.
- Task Size **Risk item3** corresponde al cambio del contrato compartido de listado; requería verificador independiente, ahora observado. Se retiran los identificadores Risk1–5 locales incorrectos: no representaban la clasificación Task Size. No hubo cambios productivos de seguridad, schema ni cron.
- Native ASSESS previo al commit no estuvo disponible por la declaración de archivos untracked, según el padre. La revisión nativa continúa pendiente; estos PASS no son aprobación ni disposición de revisión. Commit de búsqueda pendiente del padre; `5567c16` es el commit MVP existente.

### Brechas integrales registradas tras búsqueda (actualización de actor al final)

- Turno histórico: permanece desconocido de forma explícita; falta vínculo autoritativo, no se declara CU15 íntegramente satisfecho.
- Alertas: vínculo y resolución pendientes; `models/CronAutomations.php` y `database/schema.sql` permanecen reservados a CU51, sin edición.
- Estado/actor en ese punto: se conserva Regularizada/0 y SuperAdmin activo; discrepancia Anulada/Regularizada Manualmente pendiente. La exigencia de función Directora activa se implementa en la unidad posterior, sin política duplicada ni auth wiring.
- Operación: concurrencia MySQL, aceptación autenticada/terminal del despliegue, transporte y BM-030/033 pendientes. UI01 conserva presupuesto2/2 agotado y aceptación visual humana pendiente. Verificación independiente sintética no equivale a aceptación operativa ni cierre integral.

## Unidad Directora activa CU15 — sobre 863b54a — verified_pending_commit

Padre informa búsqueda committed `863b54a` y revisión `review-8ba50df8fde497ad` cerrada approved, acknowledged/burned, tres lentes satisfactorias. No se reabre esa autoridad; la nueva unidad requiere su propia disposición paterna. MVP existente `5567c16` preservado; commit nuevo de autorización pendiente.

Decisión canónica paterna supera exclusión MVP: completar/anular requiere Directora operativa activa además de cuenta activa/SuperAdmin de la ruta existente. `KioskAttendance` requiere el helper existente como otros modelos; no cambia DirectorPolicy, index, rutas ni auth. Dentro de transacción bloquea todas las filas del actor por id_usuario (`FOR UPDATE` en MySQL), luego llama `DirectorPolicy::isDirector` antes de leer/alterar jornada. No duplica predicado de política. Denegación lanza UnexpectedValueException, rollback por catch existente; controlador responde403, cuerpo exacto `Solo la Directora activa puede regularizar jornadas.`, sin redirect ni flash de éxito. Función/actividad quedan estabilizadas frente a UPDATE/DELETE concurrentes bajo MySQL; concurrencia nativa no ejecutada aquí.

Prueba nueva reutiliza el runner/router HTTP y sus snapshots públicos completos/teardown, sin copiar lógica de aserción. Para actores SuperAdmin con Directora inactiva, otra función o sin vínculo, completar y anular devuelven403 exacto y conservan todas las tablas/auditoría/contadores. Una Directora activa con rol web no SuperAdmin sigue403 `Acceso denegado.` por middleware. Directora activa/SuperAdmin completa y anula con PRG303/flash, auditoría y efectos exactos; fallo de auditoría conserva snapshot completo (rollback503 sintético). Rechazo de cuenta web inactiva sigue cubierto por login422 sin efectos.

Alineación legítima de fixture: el usuario SuperAdmin2 del MVP ya tenía vínculo a personal2 Directora **inactiva**, pese al comentario viejo que decía sin vínculo. Se activa solo esa fila sintética para los casos de éxito canónicos; se añaden actores separados para probar expresamente denegación de inactiva/otra función/sin vínculo. Ninguna aserción anterior de horas/auditoría/CSRF/validación se debilita; no se toca fixture SQL común. Runner específico agrega Directora operativa al actor auxiliar para demostrar que función sola no evita requisito web. No cambia seguridad de búsqueda, fichaje ni helper compartido.

### Evidencia observada de esta unidad

- `php tests/module4-director-authorization.php` RED antes de producción: exit1; 5 PASS, `CLEANUP PASS`, `CHECKS 5 FAILURES 1`; stderr exacto `FAIL rejection response Solo la Directora activa puede regularizar jornadas.`.
- Mismo comando GREEN: exit0; 72 PASS, `CLEANUP PASS`, `CHECKS 72 FAILURES 0`; stderr vacío.
- `php tests/module4-jornadas-search.php`: exit0; 30 PASS, `CLEANUP PASS`, `CHECKS 30 FAILURES 0`; stderr vacío.
- `php tests/module4-jornadas-contract.php`: exit0; 54 PASS, `CLEANUP PASS`, `CHECKS 54 FAILURES 0`; stderr vacío (actor sintético alineado como se explica arriba).
- `php -l models/KioskAttendance.php; php -l controllers/JornadaController.php; php -l tests/module4-director-authorization.php; php -l tests/fixtures/module4-director-router.php; php -l tests/module4-jornadas-contract.php; git diff --check`: exit0, cinco mensajes `No syntax errors detected in ...`; diff-check sin salida, stderr vacío.

Implementación inicial GREEN del writer; correcciones de implementación nuevas0/1. Esto no concede retries de verificación ni permite cierre sin prueba independiente. Sin nuevos retries de ciclos agotados. Task Size Risk item2 seguridad e item3 contrato compartido de regularize; verificación independiente de esta unidad queda al padre. Solo CU15 consume regularize en controladores; no se modifican helpers/parsers usados por comandos ajenos, diferencial no aplica. Tests con temporales del sistema retirados en teardown; sin scratch retenido.

S1–S5 satisfechos para la unidad acotada Directora: autorización canónica, efectos/rollback, búsqueda/regularización preservadas e independencia hash-equivalent observada. No reabre UI01 ni demuestra brechas integrales fuera de alcance. T3 sigue pendiente: alertas vinculadas y resolución, discrepancia estado Anulada/Regularizada, turno histórico autoritativo, MySQL concurrente, operación BM-030/033 y aceptación desplegada. CronAutomations/schema permanecen reservados a CU51, sin edición. No cierre integral, commit, aprobación nueva ni despliegue atribuidos al escritor.

### Cierre acotado: prueba independiente recuperada

Resultado comunicado por padre, sin ejecutar nuevas pruebas, implementación ni retries en este seguimiento:

- Spot-check paterno `php tests/module4-director-authorization.php`: exit0, director72 PASS, CLEANUP PASS. No reemplaza independencia requerida. Búsqueda30/MVP54 del writer permanecen evidencia previa válida.
- Verificador `mwklo4s1-g-x40o`: primera preparación del helper exit1, probesRun0, scratch no vacío. Preparación corregida exit1, probesRun0, mensaje exacto `unsupported repository: ordinary single-root Git directory required`: el helper no admite este linked worktree. No se suministraron comandos envolventes/rutas scratch exactos; no se inventan.
- Invocaciones accidentales posteriores sobre fuente: **INVALID como evidencia independiente**, no se cuentan como PASS ni pruebas ejecutadas válidamente por el verificador.
- Lints/diff-check estáticos PASS únicamente; no demuestran comportamiento independiente ni compensan probesRun0.

La recuperación humana posterior usó un clone ordinario hash-equivalent: preparer ready en base exacta `863b54a`; precheck semántico confirmó HEAD exacto y candidato de siete archivos previamente SHA-matched al source. Tres suites exit0: director72, búsqueda30 y MVP54, total **156 PASS / 0 failures**; `CLEANUP PASS` 3/3; stderr vacío. Cinco lints PASS y diffcheck PASS.

**T-security verified_pending_commit.** S1–S5 satisfechos para esta unidad acotada. Task Size Risk item2 (seguridad) e item3 (contrato compartido regularize) cuentan con prueba independiente válida. Continuación humana literal «excelente, continua» registrada como autorización; no crea cierre integral ni nuevo presupuesto.

Revisión nativa de esta unidad de seguridad y commit permanecen pendientes del padre. La revisión cerrada `review-8ba50df8fde497ad` approved/acknowledged/burned y commit `863b54a` corresponden exclusivamente a búsqueda; no se reabren ni se transfieren a seguridad. Fuente/tests existentes y commits previos preservados. Alertas/schema/cron, turno histórico, discrepancia de estado y operación real permanecen pendientes; no se modifica ninguna reserva CU51.
