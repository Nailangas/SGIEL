# Reproducción y límites

**Estado vigente S71/T39c — alcance acotado:** incidencias conocidas de T39c resueltas en el alcance observado. El escritor `mx6d25i4-17-5ujz` comunicó una corrección exclusiva de separación de registros CRLF del fixture y una única ejecución `php tests/liquidation-receipt-contract.php --public-http`: exit 0, `CHECKS: 14`, `FAILURES: 0`, stderr vacío. El oráculo puro equipara LF/CRLF y rechaza mensaje, archivo, línea adicional o espacio alterados; raíz temporal propia y socket limpiados. Sin cambio productivo. PHPStan exit 0 y modo predeterminado 27/27 son evidencia histórica válida, no reejecutada. Commit de esta continuación pendiente del padre, sin hash atribuido. La verificación más amplia sigue parcial: MySQL nativo, SMTP, rendimiento y accesibilidad global requieren evidencia adicional; no hay certificación integral ni afirmación de base real.


## Cierre final nativo S71 / T39c

**Corte histórico 2026-12-02, anterior a la continuación CRLF; el estado vigente figura arriba.**

Fixture de prueba y evidencia guardados en commit `a0c19c0`; revisión nativa `review-74e10aa298bcd2c9` CLOSED, aprobada, acknowledgement registrado y autoridad consumida, sobre base `ce3f1f00b7fb00af3362d3d057c9891ea6327092`. Dos forecasts por `pi_host_relay`: review-risk y review-reliability. Un único advisory NONBLOCKING, R3-crlf-diagnostic-oracle, `tests/liquidation-receipt-contract.php:159–160`, WARNING informativo; claim literal:

«El oráculo de errores sigue rechazando diagnósticos válidos terminados en CRLF: las líneas se separan únicamente por LF y el patrón exige el final inmediatamente después del número de línea, por lo que un CR terminal queda sin consumir y convierte la regresión HTTP en fallo aunque el diagnóstico productivo esperado coincida.»

Sin transición de corrección, reapertura ni reinicio de límites. HTTP sigue exit 1, 14 checks, 13 PASS/1 FAIL por el CR del diagnóstico conocido; no es PASS global. Todas las ejecuciones concedidas están consumidas. Solo se propone para futura autorización explícita separar CRLF preservando diagnósticos estrictos, sin recortar otros espacios; no se implementa ni ejecuta ahora. Se conserva el historial de fallos anterior.

## Resultado histórico comunicado (2026-12-02) S71 / T39c

S71/T39c permanece **parcial**: la última ejecución HTTP `php tests/liquidation-receipt-contract.php --public-http` terminó exit 1, 14 checks, 13 PASS/1 FAIL. Las respuestas públicas HTML/JSON/texto, estado de sesión y redirect pasaron, pero el resultado HTTP global falla por el oráculo de logs. El modo predeterminado anterior conserva 27/27; PHPStan anterior exit 0, `[OK] No errors`, no se repitió en esta consolidación.

El fixture ya extrae `redirectTo` real del bootstrap y comprueba 303 y `Content-Length: 0`; compara HTML completo estricto, sin normalización PDF, y captura diagnóstico antes de limpiar. La allowlist exige exactamente dos errores conocidos con mensaje, archivo y raíz esperados, normalizando separadores de ruta; sus oráculos negativos pasaron. En la última ejecución: `errors count=2, knownErrors=0, knownTransport=1, stdoutEmpty=1`. El diagnóstico observado contiene CR terminal al dividir por LF; la incompatibilidad de separadores de ruta y ese CR son los hechos observados, no una teoría de sufijo extra ni un defecto productivo demostrado. Detalle y línea saneada en la evidencia de liquidación.

Continuaciones y ejecución única autorizadas consumidas; no se cambia fuente ni se ejecuta otra prueba aquí. Propuesta mínima futura, sujeta a nueva delimitación: dividir CRLF o retirar solo el CR terminal, sin recortar otros espacios y manteniendo rechazo estricto de errores desconocidos. No se implementa ni implica compromiso de ejecución. Sin aceptación integral.


## Cierre nativo histórico S71 / T39c

Fuente, pruebas y evidencia guardadas en commit `717c8b6`; [tracker S71/T39c](../../odd/tasks/functional-completion.md#resultado-comunicado-s71--t39c--unidad-actual). Revisión nativa `review-e282d250fb08c9b9` cerrada y aprobada, acknowledgement registrado y autoridad consumida; base `64d597036b1e06a9c4ad766410a993e23d8fdf7f`. Tres lentes (risk, resilience, reliability), tres ejecuciones de forecasts por `pi_host_relay`. Dos advisories **NONBLOCKING**, sin transición de corrección ni reapertura:

- Claim R3-diagnostic-regex: The revised HTTP contract test can fail on valid production diagnostics because its regular expression requires the expected message to be the end of the line, while the global diagnostic format appends an `in file:line` suffix. This makes the final diagnostic check reject the behavior it is intended to validate. (`tests/liquidation-receipt-contract.php:165`)
- Claim R3-redirect-fixture-contract: The HTML redirect cases use a fixture redirect helper that only emits a bare Location header, so they exercise a 302 response rather than the production redirect transport contract. Consequently, the HTTP assertions can pass without proving production's 303 status and Content-Length behavior. (`tests/liquidation-receipt-contract.php:52`)

No se corrigen automáticamente: la aprobación nativa no reinicia el límite **2/2 consumido**. PHPStan exit 0 del escritor y modo predeterminado 27/27 del escritor e independiente se mantienen; HTTP 12/13 permanece FAILED y no hay aprobación global.

## Cierre de revisión S71 / T39c

Fuente y test de salas: commit `b0d2bfc54ba925915c0c074cdbb6c2121f5e75e8`, base `a720979606371925e6401d187872122363552c7b`. Revisión nativa `a5cd94eaa8cecbff`: CLOSED, `native-approved-acknowledgement-completed`, autoridad consumida; lentes riesgo y confiabilidad sin hallazgos. La primera inspección con referencia corta fue inválida y no otorgó autoridad; la selección posterior con OID completo excluyó legítimamente `docs/CONTINUAR-AQUI.md` accidental y `nul`, ambos untracked preservados, sin reset.

Verificación independiente comunicada: 8 combinaciones de salas y 3 equivalencias estáticas MET. Esto aprueba solo el alcance revisado, no la aceptación global. PHPStan conserva 2 errores en `LiquidationController.php:131` y `:152`; recibo HTTP 6/7, fallo no diagnosticado. Últimas correcciones y ejecuciones acotadas consumidas; no se reinician.

## S71 / T39c — resultado posterior acotado

Decisión humana `fix_static_and_rooms_bounded`: una corrección agrupada por cada alcance (estático y salas), un PHPStan posterior y un browser posterior; sin reabrir PDF ni reiniciar límites. Salas: el oráculo estaba desactualizado desde `2acc9d4`: el menú Accesos contiene tres enlaces, no fue eliminado. Ahora comprueba apertura por teclado, menú, destinos exactos y visibilidad/foco de las cuatro acciones. Una ejecución `node tests/room-custody-ui-browser.cjs`: exit 0, 8 combinaciones viewport/tema PASS, roles y tablero preservados; lints, node check y diff check comunicados exit 0. Estático: una corrección agrupada elimina solo tres redundancias: `is_string` sobre `gethostbyname` en Kiosk y `isset` junto a null en AnnualReportAI y SpaceRegistry. `LiquidationController` permanece intacto para preservar JSON 409/422; no se probó código inalcanzable. Verificación independiente de equivalencia de las tres: MET; `space-schedules` escritor 8/8 PASS y verificador independiente aislado 8/8 PASS tras una corrección propia de preparación (referencia corta a OID completo; intento inicial 0 probes). PHPStan posterior único del padre, job 3: exit 1, 4 s, de 5 a 2 errores `if.alwaysFalse` restantes en `controllers/LiquidationController.php:131` y `:152`; sin baseline ni supresiones, no análisis limpio. Prueba enfocada adicional `php tests/liquidation-receipt-contract.php --public-http`: exit 1, 7 checks/1 fallo en GET recibo HTTP 200, cuerpo exacto y ausencia de efectos; seis PASS incluyen 503, 403 y cleanup. Causa no diagnosticada, sin retry; no prueba JSON 409/422. T39c sigue parcial por ambos errores estáticos y el fallo HTTP. Resultados previos conservados: cuentas `2a71a1b` 24 PASS y PDF `a720979` 10 PASS. Riesgo de unidad de fuente item 3 por consumidores compartidos y comportamiento preservado; verificación independiente realizada, sin cambio real del contrato de seguridad. Assess nativo posterior al commit de fuentes pendiente, sin aprobación; verificación de fuentes no equivale a aceptación global. No hay más correcciones ni ejecuciones bajo los límites actuales.

## Tanda acotada autorizada S71 / T39c — resultados comunicados

Decisión humana `authorize_bounded_current_blockers`: «Autorizar la tanda acotada — recomendado». Exclusivamente una corrección de fixture y una ejecución browser; un análisis PHPStan; un diagnóstico PDF y hasta una corrección del oráculo solo si la diferencia única real es el timestamp. No es reset global ni reinicia otros límites.

- Personal: resultado previo sobre `2a71a1b`, repetición paterna 24 checks PASS.
- Custodia: RED `php` de fixture de salas exit 255, `Class "SpaceRegistry" not found`, 0 checks. Una corrección: `require_once` del modelo; `php -l` exit 0. Única ejecución `tests/room-custody-ui-browser.cjs`: exit 1, línea 43, esperaba 4 acciones y encontró 1, 0 líneas PASS. Dependencia de fixture resuelta; aceptación visual FAIL, sin causa productiva confirmada y sin rerun autorizado.
- PDF-01: único diagnóstico exit 1, 10 checks/1 fallo, stderr vacío; textos extraídos de 2418 bytes cada uno con única diferencia en línea 2: `Emisión 02/12/2026 14:03:42` frente a `Emisión 02/12/2026 14:03:43`. Una corrección condicional del test normaliza exactamente un timestamp etiquetado y preserva comparación de texto completo y checks financieros. Una regresión exit 0, 10 checks/0 fallos, stderr vacío; diferencia cruda 0 por ocurrir en el mismo segundo. La causa exclusiva se estableció en el diagnóstico, no en la regresión. Sin más ejecuciones PDF autorizadas.
- PHPStan: análisis único real del padre, job 2, `php vendor/bin/phpstan analyse --no-progress --memory-limit=256M`: 24 s, exit 1, **FAIL, 5 errores**. No es bloqueo de preparación: aquel pertenece al corte histórico. `phpstan.neon` no tiene supresión. Hallazgos comunicados:
  - `controllers/KioskController.php:483`: `is_string()` con string siempre true, `function.alreadyNarrowedType`.
  - `controllers/LiquidationController.php:131` y `:152`: condición `if` siempre false, `if.alwaysFalse` (2 errores).
  - `models/AnnualReportAI.php:282` y `models/SpaceRegistry.php:282`: `!== null` siempre true, `notIdentical.alwaysTrue` (2 errores).

Assess nativo previo de cuenta `2a71a1b`: medium, 43 líneas, `under_budget`, `reviewDue false`; no implica aprobación de revisión.

No repetir browser, PDF ni análisis PHPStan bajo la tanda actual, tampoco por el padre: sus límites están consumidos. El alcance previo más amplio de corrección de código no queda cancelado, pero su regresión requiere una nueva autorización acotada. T39c sigue parcial; aceptación integral pendiente. Los cortes inferiores son históricos.

## Cuenta aislada S71 / T39c — resultado posterior

Sin evidencia de agotamiento general de aceptación de personal, el escritor acotado modificó solo `tests/personnel-account-lifecycle-acceptance.php:86`: el regex reconoce `strong` con `id="temp-web-password"` y conserva exactamente ocho dígitos ASCII. RED observado: 17 PASS, exit 255; GREEN: 24 checks, 0 fallos, exit 0. El padre repitió `php tests/personnel-account-lifecycle-acceptance.php --isolated-only`: exit 0, 24 checks, 0 fallos. Resolución acotada de esta aceptación aislada, sin cambios productivos ni salida de credenciales. El fallo original abajo permanece como historia.

Sin nuevas ejecuciones de PHPStan, PDF-01 ni preparación browser de custodia; sus límites explícitos permanecen intactos. PDF-01 1/1 y preparación PHPStan no se reinician. La aceptación integral sigue pendiente.

## Diagnóstico estático posterior S71 / T39c

Última instrucción humana literal: «procede. es probable q la documentacion no se actualizo.». Esta actualización es documental: sin ejecución funcional, corrección ni nuevo veredicto; conserva las salidas originales inferiores. El verificador comunicó once lint PHP acotados aprobados, sin repetirlos aquí.

- Cuenta: el fallo original fue `tests/personnel-account-lifecycle-acceptance.php:86`, exit 255 tras 17 PASS, sin total. Su regex `<strong>([0-9]{8})</strong>` no admite el atributo presente en `views/personnel/reset_web.php:58` (`<strong id="temp-web-password">`). El oráculo del test está desactualizado, no se demuestra fallo productivo: `controllers/PersonnelWebAccountResetController.php:32` sigue generando ocho dígitos aleatorios y usando hash; la auditoría conserva su contrato, no verificado nuevamente. No se acreditan las etapas posteriores.
- Custodia: `tests/room-custody-ui-contract.php:9` incluye la vista sin cargar `SpaceRegistry`, requerido por `views/spaces/create.php:140` para `defaultProfile`. Es dependencia faltante de preparación de fixture, no defecto UI productivo probado. El archivo browser actual es `tests/room-custody-ui-browser.cjs`, sin `-contract`; persiste el hijo 255 original, sin checks responsive.
- PHPStan 2.3.5 disponible; `phpstan.neon` configura nivel 5 y `tmpDir: storage/phpstan`. Comando real: `php vendor/bin/phpstan analyse --no-progress --memory-limit=256M`. Los fallos previos de preparación no prueban errores de análisis; no hay resultado nuevo de análisis y la preparación previamente agotada no se reinicia.
- PDF-01: la comparación textual usa procesos separados; `views/liquidation/receipt.php:2` genera fecha de emisión `d/m/Y H:i:s`. Es candidato de no determinismo demostrado por fuente, no delta observado ni causa única confirmada del fallo 1/10. El presupuesto PDF-01 1/1 estaba agotado antes de la ejecución indebida; no retry ni fix en esta unidad.

Los límites específicos de modal, responsive histórico, seguros, PDF-01, CU44, borrador CU08, preparación PHPStan/kiosco, UI01, teardown settings y recuperación constan en el corte inferior; no convertirlos en agotamiento general de aceptación de personal. El registro disponible no acredita tal agotamiento para `tests/personnel-account-lifecycle-acceptance.php`. No se reintenta ninguno en esta unidad, independientemente de su presupuesto. El timeout anterior esperando acceso externo queda como antecedente, no impide esta lectura interna; destino externo desconocido y sin acceso.

## Actualización de diagnóstico S71

El trabajador diagnóstico `mx5q8n7o-d-q7mf` terminó por timeout tras 30 minutos esperando acceso fuera del worktree; el resultado de herramienta no identifica el destino exacto. Diagnóstico parcial y bloqueado por ese acceso faltante: no se probó causa productiva ni se aplicó corrección. No repetir el diagnóstico ni inferir acceso autorizado. T39c sigue bloqueada; PDF-01 y PHPStan conservan los límites indicados abajo.

El contraste posterior ya registrado abajo acredita navegación 6/6, selección de personas 29/29 y navegación de lote 1/1; preparación UI de custodia terminó con hijo 255 sin checks responsive, y ciclo de cuenta aislado terminó 255 tras 17 PASS por credencial temporal, sin total. `/healthz` respondió HTTP 404: no confirma salud de Mailpit ni SMTP. Ningún resultado implica aceptación integral.

El padre comunicó assess pasivo del commit `ca62e09`: `reviewDue false`; el anterior `22f66f1` fue medium, `under_budget`, no debido. Ninguno constituye aprobación de revisión. `docs/CONTINUAR-AQUI.md` sigue excluido y `nul` preexistente intacto.

## Referencia posterior S71

Padre: commit `22f66f1` de seis rutas, base `c8714028b6de5a11237a8d2263bf3e3024baef62`. Assess nativo committed-only exitoso: medium, changedPaths 6, changedLines 101, reviewDue false, reviewDueReason `under_budget`; no se inició ni aprobó revisión nativa. El assess fallido del workspace descrito abajo es antecedente distinto. Este pie documental requiere commit separado del padre.

`docs/CONTINUAR-AQUI.md` no existía: lo creamos accidentalmente pese a la instrucción de reutilizar documentación existente. Queda untracked, excluido de commits y entrega, no es continuidad canónica; maestro y tracker proveen continuidad. No se modifica ni elimina aquí.

## Consolidación final S71 — alcance acotado

Este resultado posterior actualiza, sin borrar, los registros de ejecución inferiores. El padre confirmó independientemente `phone.php` 8 PASS; DNI, tras agregar solo `m2.ciclo_lectivo` al fixture, 273 checks/0 fallos y rerun paterno exit 0 (antes 235 PASS y fatal). En `AnnualReportAnonymizationTest` se corrigió solo el test: esquema completo de métricas y canarios sintéticos; enfoque 1 test/20 assertions PASS y rerun paterno exit 0. No hubo cambios productivos ni rerun de toda la suite Unit: su resultado inicial sigue siendo 14 tests/80 assertions/1 fallo. Integración: 8 tests/45 assertions PASS; lint PHP: 433 PASS. PHPStan: `--tmp-dir` no soportado, luego configuración corregida falló al crear tempfile de stdout; preparación agotada, BLOCKED, sin análisis.

**Desviación de proceso PDF-01:** el trabajador de cobertura ejecutó `php tests/pdf01-receipt.php` pese a que `docs/evidencias/pdf01-recibo.md` y tracker 296 ya registraban presupuesto agotado 1/1, advertido después. Resultado exit 1, 10 checks/1 fallo: igualdad textual tras mutación de fuente, aunque contenido congelado individual y A4 pasaron. Defecto sin diagnóstico; no hubo rerun ni fix tras descubrir el límite. Para investigar o corregir se requiere autorización humana explícita y acotada; esto no reinicia otros presupuestos.

MySQL nativo bloqueado por binario no hallado en PATH, sin permiso para buscar en filesystem externo. No se ejecutaron health Mailpit, correo real ni scheduler; sin flujos vivos completos, aceptación global de accesibilidad/contraste/responsive/rendimiento ni cobertura integral. Assess nativo del workspace falló por declaración explícita de untracked (`nul` preexistente): sin linaje ni aprobación. HEAD `741da07` pertenece a otro agente activo, que hizo el primer commit de inventario/seguimiento; no se atribuye a esta unidad. El commit selectivo posterior es `22f66f1`; ver referencia posterior arriba.

## Corte S71 — 2026-12-02

Snapshot Git observado antes y después: `741da07b347ff2104547aa0c736ea0951e6019cc`; `?? nul` preexistente, conservado. No garantiza ausencia de cambios concurrentes entre observaciones. Los resultados son de este corte, no certificación de las suites completas. El output completo quedó en la salida del harness; no se creó archivo de log propio. Las salidas abajo son extractos sin datos privados; stderr vacío donde se indica.

| Comando | Estado / salida |
| --- | --- |
| `php tests/phone.php` | PASS, exit 0; stdout `PASS: 8 phone cases; no network or database access.`; stderr vacío. |
| `php tests/dni-contract.php` | BLOCKED por fixture, exit 255; numerosos PASS anteriores, sin total final; `no such column: m2.ciclo_lectivo`, `tests/dni-contract.php:16,88`, consulta `models/InfantRegistry.php:79`. La tabla sintética `matricula` del fixture carece de esa columna; no demuestra defecto productivo ni se reintentó. |
| `php tests/rbac-infants-clinical-http.php` | PASS, exit 0; stdout `CHECKS 33 FAILURES 0`; stderr vacío. SQLite sintético, loopback efímero, roles/CSRF y privacidad clínica; no DB real. |
| `node tests/operational-overview.cjs` | PASS, exit 0; stdout `CHECKS 80 FAILURES 0; PHP fixture only, no real auth/DB acceptance`; stderr vacío. Tres anchuras, navegación y foco; no autenticación real ni accesibilidad completa. |
| `git status --short; git rev-parse HEAD; date -Iseconds; where mysqld` | exit 1 por `where mysqld` sin resultados en PATH; fecha `2026-12-02T02:24:37-03:00`. No prueba inexistencia en disco. |

El verificador anterior comunicó PHP lint 433 PASS, PHPUnit integración 8 tests/45 assertions PASS y unit 14 tests/80 assertions con una discrepancia de array exacto de métricas AnnualReport; son evidencia comunicada, sin logs ni snapshot atribuidos aquí, no nueva ejecución. Esa discrepancia requiere diagnóstico independiente, no se clasifica como defecto de producción sin reproducción y análisis. PHPStan BLOCKED: preparación agotada (opción `--tmp-dir` no soportada y configuración corregida sin tempfile stdout); no reintentado. Kiosco browser, UI01 y recuperación permanecen excluidos por sus límites previos. Sin correcciones de código en esta unidad.

**NOT RUN:** otras suites de contratos, integración, E2E, migraciones/idempotencia, MySQL descartable, correo/Mailpit, reportes/PDF, scheduler, cupos/asignaciones/bajas/reactivaciones, filtros/modales/contraste, rendimiento y errores generales. No se verificó disponibilidad Mailpit. No se ejecutaron `run-all` ni niveles completos: hijos no todos inspeccionados, exclusiones agotadas y Apache real; tampoco `tests/http.php` por riesgo previamente documentado. El alcance de DNI y clínico no certifica todos los flujos de personas, asistencia o seguridad. No se conectó DB de trabajo ni se enviaron mensajes. Un escritor separado debe revisar el fixture DNI y la discrepancia PHPUnit sin debilitar pruebas.

Esta guía no registra una nueva ejecución. Desde la raíz del proyecto, inspeccionar primero el estado y la revisión; las órdenes Git siguientes son de lectura y no cambian el árbol:

```text
git status --short
git log --oneline -6
git show --stat 78a5d84265fcf29daf2682e769f5be3485efa63c
git show 78a5d84265fcf29daf2682e769f5be3485efa63c:tests/tutor-registration.php
```

El `HEAD` histórico `78a5d84` corresponde al informe acumulativo de 138 aserciones. El árbol de trabajo incluye cambios CU20 sin commit y el informe de 179 corresponde a ese candidato, no al HEAD limpio. Registrar commit, estado y revisión exacta de prueba y archivos de código; un hash de commit por sí solo no identifica cambios sin commit. No sobrescribir salidas previas ni presentar una repetición como prueba histórica original.

## Solo con autorización humana para una ejecución nueva

La prueba enfocada usa archivos explícitos, fixture SQLite sintético en el directorio temporal del sistema, servidor local y limpieza propia. Requiere PHP 8.2 o superior, extensiones PDO SQLite, cURL y mbstring, procesos habilitados y dependencias `vendor` ya disponibles; el entorno histórico informado usó PHP 8.5.12. No instalar dependencias ni usar MySQL de ejecución para esta guía. Revisar previamente el [fixture](../../tests/tutor-registration.php), las dependencias explícitas y sus archivos opcionales del árbol; no incluir configuración local ni credenciales. Una ejecución puede fallar por diferencias de entorno o archivos pendientes.

Elegir el intérprete disponible en el entorno del proyecto. El siguiente comando funcional se muestra únicamente para una futura ejecución autorizada, no se ejecutó al escribir este documento:

```text
php tests/tutor-registration.php
```

Capturar stdout y stderr por separado en archivos **nuevos**, fuera del repositorio y en ubicación privada, verificando que no existan antes; registrar el código de salida inmediatamente. Ejemplo de captura del código tras el comando, sin redirección prescrita:

```powershell
$codigo = $LASTEXITCODE
```

```bash
codigo=$?
```

En PowerShell nativo usar `1> ruta-nueva-stdout 2> ruta-nueva-stderr`; en Bash `> ruta-nueva-stdout 2> ruta-nueva-stderr`, sustituyendo por rutas privadas nuevas y verificadas. Redactar antes de compartir: no incluir secretos, PIN reales, datos personales, identidad de base real ni configuración. Registrar los campos de la [plantilla](plantilla-resultado.md), con desconocidos como «no disponible».

No ejecutar aquí la suite amplia `tests/http.php`: el registro L26–L27 advierte copia recursiva y `nul`. No archivar recursivamente el árbol ni incluir `.env`, `config/local.php` u otros archivos sensibles. No usar comandos destructivos Git ni cambiar de revisión sobre trabajo pendiente. Una reproducción independiente de un commit requiere una copia aislada preparada y autorizada, sin modificar el árbol actual ni incorporar configuración privada; no equivale a recuperar logs históricos. Los bloqueos diferenciales y de revisión requieren su propia resolución, no un rerun automático.

## T39b / S71 — contratos aislados adicionales

Una sola ejecución por comando; resultados de este árbol, sin extrapolar a aceptación integrada. Los procesos usaron SQLite en memoria o archivos sintéticos temporales, y donde corresponde servidor PHP de loopback propio. Se inspeccionó `bin/complete-synthetic-person-data.php`: escritura/restauración exige fixture SQLite marcado en temp del sistema, confirmación y digest; no se invocó su modo por defecto directamente. No se usaron DB de trabajo ni destinatarios reales. Salvo la primera fila, stderr estuvo vacío; stdout se resume por su resultado final y cantidad observada, no se guarda contenido privado.

| Comando exacto | Resultado observado y alcance |
| --- | --- |
| `php tests/synthetic-person-completion.php` | exit 0; stdout `PASS synthetic planner and apply CLI` (sin contador de checks); stderr `post-apply patch keys: []`. Plan, apply, idempotencia y restauración en fixture sintético. |
| `php tests/medical-basic.php` | exit 0; stdout `ALL 28 CHECKS PASSED`; clínica básica y rollback de auditoría. |
| `php tests/infant-attendance.php` | exit 0; stdout `CHECKS: 16`, 16 PASS; asistencia y versiones sintéticas. |
| `php tests/assignment-history.php` | exit 0; stdout `CHECKS: 31`, 31 PASS; asignaciones, historia y rollback. |
| `php tests/space-capacity.php` | exit 0; stdout `CHECKS 51 FAILURES 0`; cupos y baja/activación de sala; protocolo MySQL simulado, no concurrencia nativa. |
| `php tests/infant-archival.php` | exit 0; cuatro líneas PASS, sin contador; baja, FIFO y rollback sintéticos. |
| `php tests/kiosk-terminal.php` | exit 0; stdout `CHECKS 53`, 53 PASS; terminal HTTP propia y SQLite, no browser histórico ni Apache real. |
| `php tests/migration-027-contract.php` | exit 0; stdout `CHECKS 11 FAILURES 0`; inspección estructural DDL, no aplicación ni rollback nativos. |
| `php tests/mail-transport-contract.php` | exit 0; stdout `CHECKS 64 FAILURES 0`; adaptador simulado y outbox temporal, sin SMTP real. |
| `php tests/cron-mvp-acceptance.php` | exit 0; stdout `CHECKS: 40` y `FAILURES: 0`; modelo sintético, no scheduler instalado. |
| `php tests/pdf01-receipt.php` | **FAIL**, exit 1; stdout `CHECKS: 10`, `FAILURES: 1`; stderr vacío. Falló `actual PDF content unchanged after live rate/hour/state mutations`; los nueve checks restantes pasan, incluido PDF A4 y contenido congelado esperado individualmente. No se diagnosticó causa ni corrigió; no afirmar regresión de producción sin análisis. |

No se ejecutó `audit-pdf-isolated-contract.php`: deja artefactos temporales sin limpieza; no se autorizó su eliminación manual. No se ejecutaron migraciones/rollback MySQL nativos: observación previa comunicada `where mysqld` sin PATH, no se buscó fuera del proyecto. Mailpit no consultado; disponibilidad y entrega reales no probadas. Excluidos los ámbitos agotados indicados para esta unidad, incluida preparación browser de kiosco, UI01, recuperación, settings teardown, borrador de personal y PDF anual; no se ejecutó `run-all` por incluir hijos no seguros/excluidos. No se modificaron pruebas ni aplicación. Resultado PDF sujeto a la autorización humana acotada indicada arriba; rollback sintético de personas/asignación/asistencia no demuestra rollback DDL MySQL.

## T39b / S71 — último contraste seguro independiente

Una ejecución por comando, sin repetición tras fallo. Se inspeccionaron fixtures y guardas: navegador local, plantillas sintéticas, SQLite temporal y loopback propio según corresponda; no DB real, Apache, configuración personal ni mensajes. No se registraron duraciones por comando: no hay medición de rendimiento ni prueba de carga.

| Comando exacto | Resultado observado |
| --- | --- |
| `node tests/navigation-interaction-contract.cjs` | exit 0; stdout `CHECKS 6 FAILURES 0`, Chromium 158.0.8127.18; stderr vacío. Navegación sintética, ARIA, Escape y enlace interceptado; sin sesión real. |
| `node tests/person-selection-contract.cjs` | exit 0; stdout `CHECKS 29 FAILURES 0; synthetic rerender only; modal not tested` y limpieza propia; stderr vacío. Selección y teclado de personal/infantes, sin modal ni DB. |
| `node tests/infant-batch-navigation.cjs` | exit 0; stdout `CHECKS 1 FAILURES 0`; stderr vacío. POST sintético único, filtros y flash en SQLite temporal; no reactivación. |
| `node tests/room-custody-ui-browser.cjs` | exit 1; stdout vacío; stderr `Command failed` al renderizar `tests/room-custody-ui-contract.php spaces`, hijo exit 255 y stderr hijo vacío; HTML parcial sintético en error. Sin contador final ni PASS impresos; las tres aserciones de enlaces por rol preceden al fallo pero no emiten contador. No se alcanzaron las combinaciones responsive; causa no diagnosticada, sin retry. |
| `php tests/personnel-account-lifecycle-acceptance.php --isolated-only` | exit 255; 17 líneas PASS antes de fatal `FAIL reset issues temporary credential`, `tests/personnel-account-lifecycle-acceptance.php:86`; sin contador final. La herramienta mostró el fatal pero no separó flujos stdout/stderr. Alta, login, cambio, edición y rechazo CSRF sintéticos alcanzados; reset válido y etapas posteriores no acreditados. Sin diagnóstico ni retry. |
| `curl --connect-timeout 2 --max-time 5 -sS -i http://127.0.0.1:8025/healthz` | exit 0; stdout HTTP `404 Not Found`, cuerpo `404 page not found`; stderr vacío. Un servicio respondió en loopback, pero health Mailpit no confirmado; no prueba SMTP ni entrega. |

Límites estáticos específicos: `tests/modal-focus-contract.cjs` queda excluido por ciclo T3 de foco/modal agotado y PRESERVE pendiente (véase `ux-current-checkpoint.md`), no por prohibición general de UI. `tests/responsive-view-contract.cjs` corresponde al smoke responsive histórico agotado; `tests/insurance-history-keyboard-contract.cjs` al ciclo browser de seguros agotado. `tests/pdf01-receipt.php` 1/1 agotado (incluida ejecución indebida anterior), `tests/annual-report-pdf.php` CU44, borrador CU08, PHPStan setup, preparación browser kiosco, correcciones UI01, teardown settings y recuperación de contraseña permanecen excluidos sin reinicio. `tests/aspirant-lookup-browser-contract.cjs` escribe artefactos en `odd/scratch/verification-artifacts/`, fuera de superficies autorizadas; `tests/tutor-state-isolated-contract.php` deja logs y SQLite en temp sin teardown, por lo que no se ejecutaron. No se ejecutó contrato adicional de reactivación ni transacciones: no se estableció fixture independiente seguro dentro de esta pasada. El fallo de cuenta y la preparación responsive no acreditan defecto productivo ni aceptación global.
