# Inventario de Suites de Prueba y Métricas de Cobertura — S.G.I.E.L.

**Estado vigente S71/T39c — alcance acotado:** incidencias conocidas de T39c resueltas en el alcance observado. El escritor `mx6d25i4-17-5ujz` comunicó una corrección exclusiva de separación de registros CRLF del fixture y una única ejecución `php tests/liquidation-receipt-contract.php --public-http`: exit 0, `CHECKS: 14`, `FAILURES: 0`, stderr vacío. El oráculo puro equipara LF/CRLF y rechaza mensaje, archivo, línea adicional o espacio alterados; raíz temporal propia y socket limpiados. Sin cambio productivo. PHPStan exit 0 y modo predeterminado 27/27 son evidencia histórica válida, no reejecutada. Commit de esta continuación pendiente del padre, sin hash atribuido. La verificación más amplia sigue parcial: MySQL nativo, SMTP, rendimiento y accesibilidad global requieren evidencia adicional; no hay certificación integral ni afirmación de base real.


**Cierre histórico S71/T39c (2026-12-02, anterior a la continuación CRLF):** fixture y evidencia en `a0c19c0`; revisión cerrada y aprobada con un advisory informativo no bloqueante. HTTP permanece 13/14, FAIL; ejecuciones concedidas consumidas. [Revisión, claim y límites](../evidencias/reproduccion.md#cierre-final-nativo-s71--t39c).

## Resultado histórico comunicado (2026-12-02) S71 / T39c

S71/T39c permanece **parcial**: la última ejecución HTTP `php tests/liquidation-receipt-contract.php --public-http` terminó exit 1, 14 checks, 13 PASS/1 FAIL. Las respuestas públicas HTML/JSON/texto, estado de sesión y redirect pasaron, pero el resultado HTTP global falla por el oráculo de logs. El modo predeterminado anterior conserva 27/27; PHPStan anterior exit 0, `[OK] No errors`, no se repitió en esta consolidación.

El fixture ya extrae `redirectTo` real del bootstrap y comprueba 303 y `Content-Length: 0`; compara HTML completo estricto, sin normalización PDF, y captura diagnóstico antes de limpiar. La allowlist exige exactamente dos errores conocidos con mensaje, archivo y raíz esperados, normalizando separadores de ruta; sus oráculos negativos pasaron. En la última ejecución: `errors count=2, knownErrors=0, knownTransport=1, stdoutEmpty=1`. El diagnóstico observado contiene CR terminal al dividir por LF; la incompatibilidad de separadores de ruta y ese CR son los hechos observados, no una teoría de sufijo extra ni un defecto productivo demostrado. Detalle y línea saneada en la evidencia de liquidación.

Continuaciones y ejecución única autorizadas consumidas; no se cambia fuente ni se ejecuta otra prueba aquí. Propuesta mínima futura, sujeta a nueva delimitación: dividir CRLF o retirar solo el CR terminal, sin recortar otros espacios y manteniendo rechazo estricto de errores desconocidos. No se implementa ni implica compromiso de ejecución. Sin aceptación integral.


**Cierre S71 / T39c:** verificación independiente comunicada: 8 combinaciones de salas y 3 equivalencias estáticas MET; PHPStan sigue con 2 errores y recibo HTTP con 6/7, sin diagnóstico del fallo. Alcance aprobado, no aceptación global; límites de corrección y ejecución consumidos. [Commit, revisión y límites](../evidencias/reproduccion.md#cierre-de-revisión-s71--t39c).

## S71 / T39c — resultado posterior acotado

Decisión humana `fix_static_and_rooms_bounded`: una corrección agrupada por cada alcance (estático y salas), un PHPStan posterior y un browser posterior; sin reabrir PDF ni reiniciar límites. Salas: el oráculo estaba desactualizado desde `2acc9d4`: el menú Accesos contiene tres enlaces, no fue eliminado. Ahora comprueba apertura por teclado, menú, destinos exactos y visibilidad/foco de las cuatro acciones. Una ejecución `node tests/room-custody-ui-browser.cjs`: exit 0, 8 combinaciones viewport/tema PASS, roles y tablero preservados; lints, node check y diff check comunicados exit 0. Estático: una corrección agrupada elimina solo tres redundancias: `is_string` sobre `gethostbyname` en Kiosk y `isset` junto a null en AnnualReportAI y SpaceRegistry. `LiquidationController` permanece intacto para preservar JSON 409/422; no se probó código inalcanzable. Verificación independiente de equivalencia de las tres: MET; `space-schedules` escritor 8/8 PASS y verificador independiente aislado 8/8 PASS tras una corrección propia de preparación (referencia corta a OID completo; intento inicial 0 probes). PHPStan posterior único del padre, job 3: exit 1, 4 s, de 5 a 2 errores `if.alwaysFalse` restantes en `controllers/LiquidationController.php:131` y `:152`; sin baseline ni supresiones, no análisis limpio. Prueba enfocada adicional `php tests/liquidation-receipt-contract.php --public-http`: exit 1, 7 checks/1 fallo en GET recibo HTTP 200, cuerpo exacto y ausencia de efectos; seis PASS incluyen 503, 403 y cleanup. Causa no diagnosticada, sin retry; no prueba JSON 409/422. T39c sigue parcial por ambos errores estáticos y el fallo HTTP. Resultados previos conservados: cuentas `2a71a1b` 24 PASS y PDF `a720979` 10 PASS. Riesgo de unidad de fuente item 3 por consumidores compartidos y comportamiento preservado; verificación independiente realizada, sin cambio real del contrato de seguridad. Assess nativo posterior al commit de fuentes pendiente, sin aprobación; verificación de fuentes no equivale a aceptación global. No hay más correcciones ni ejecuciones bajo los límites actuales.

## S71 / T39c — tanda acotada posterior

Decisión `authorize_bounded_current_blockers`, «Autorizar la tanda acotada — recomendado»: una corrección fixture + un browser, un PHPStan y un diagnóstico PDF + hasta una corrección de oráculo solo ante timestamp como única diferencia; sin reset global. Personal previo `2a71a1b`: repetición paterna 24 checks PASS. Custodia: fixture RED exit 255, 0 checks; corregida dependencia, lint exit 0; browser único exit 1, esperaba 4 acciones y encontró 1, 0 líneas PASS: aceptación visual FAIL, causa productiva no confirmada. PDF diagnóstico 10/1 exit 1, diferencia exclusiva de timestamp; corrección de oráculo y regresión única 10/0 exit 0. PHPStan único job 2 del padre: análisis real FAIL exit 1, 24 s, 5 errores; no bloqueo de preparación. No repetir PDF, browser ni análisis bajo esta tanda; regresión de una eventual corrección requiere nueva autorización acotada, sin cancelar el alcance previo más amplio. Aceptación integral pendiente. [Conteos y límites](../evidencias/reproduccion.md#tanda-acotada-autorizada-s71--t39c--resultados-comunicados). Los cortes inferiores son históricos.

## S71 / T39c — cuenta aislada resuelta

El escritor corrigió solo el oráculo en `tests/personnel-account-lifecycle-acceptance.php:86`, manteniendo exactamente ocho dígitos ASCII y reconociendo el `id` actual. RED 17 PASS exit 255; GREEN 24 checks/0 fallos exit 0; padre repitió `php tests/personnel-account-lifecycle-acceptance.php --isolated-only` con exit 0 y 24 checks/0 fallos. Sin cambios productivos ni salida de credenciales; resultado limitado a esa aceptación aislada. [Historia y límites](../evidencias/reproduccion.md#cuenta-aislada-s71--t39c--resultado-posterior). Sin nuevas ejecuciones PHPStan, PDF-01 ni preparación browser; límites intactos y T39c parcial.

## Actualización documental S71 / T39c

«procede. es probable q la documentacion no se actualizo.» Diagnóstico estático posterior, sin ejecución funcional: el oráculo de `tests/personnel-account-lifecycle-acceptance.php:86` no admite el atributo de `views/personnel/reset_web.php:58`; la fixture `tests/room-custody-ui-contract.php:9` omite `SpaceRegistry` requerido por `views/spaces/create.php:140`. No son fallos productivos probados ni aceptación. Browser actual: `tests/room-custody-ui-browser.cjs`. PHPStan 2.3.5 disponible, nivel 5 y `storage/phpstan`; comando `php vendor/bin/phpstan analyse --no-progress --memory-limit=256M`, sin nuevo análisis. PDF: fecha de emisión variable es solo candidato de no determinismo, no causa confirmada. Once lints PHP acotados PASS comunicados por verificador, no repetidos. Límites y salidas originales en [reproducción](../evidencias/reproduccion.md#diagnóstico-estático-posterior-s71--t39c); no se acredita agotamiento general de aceptación de personal. Sin retries en esta unidad ni certificación integral.

## Estado posterior S71

[Contraste y diagnóstico](../evidencias/reproduccion.md#actualización-de-diagnóstico-s71): navegación 6/6, selección 29/29 y lote 1/1; custodia UI falló en preparación con hijo 255, sin checks responsive; ciclo de cuenta aislado exit 255 tras 17 PASS, sin total. HTTP 404 en `/healthz` no confirma Mailpit ni SMTP. Diagnóstico parcial bloqueado: trabajador agotó 30 minutos esperando acceso fuera del worktree, destino exacto no disponible; sin causa productiva probada ni corrección. T39c permanece bloqueada y no hay aceptación integral. Assess pasivo `ca62e09` no debido; `22f66f1` medium `under_budget`, tampoco debido: ninguno es aprobación.

## Referencia del corte S71

El padre versionó seis rutas en `22f66f1`, sobre base `c8714028b6de5a11237a8d2263bf3e3024baef62`. Assess nativo solo del rango committed: medium, changedPaths 6, changedLines 101, reviewDue false (`under_budget`); no se inició ni aprobó revisión nativa. T39c sigue parcial: PDF-01 falló y PHPStan quedó bloqueado sin análisis. Sin certificación integral. El artefacto propio `docs/CONTINUAR-AQUI.md` se creó accidentalmente contra la instrucción de reutilizar documentación existente; permanece untracked, excluido de commits y entrega, no es continuidad canónica. Continuidad en maestro y tracker.

## Cierre documental S71 — alcance limitado

El inventario y las verificaciones se entregan en alcance acotado, no como certificación integral. La evidencia completa, correcciones de fixture/test y resultados posteriores se reconcilian en [reproducción](../evidencias/reproduccion.md#consolidación-final-s71--alcance-acotado). DNI terminó 273/0 tras corregir fixture y rerun paterno; AnnualReport enfocado 1 test/20 assertions PASS tras corregir únicamente el test y rerun paterno. Unit completa no se repitió; PHPStan quedó bloqueado sin análisis. PDF-01 falló 1 de 10 checks y se ejecutó indebidamente con límite histórico 1/1 agotado, descubierto después: requiere autorización humana acotada, sin nuevo rerun o fix. Los recuentos y métricas históricas inferiores no son estado global actual.

## Corte acotado S71 — 2026-12-02

Revisión al inicio y final de pruebas: `741da07b347ff2104547aa0c736ea0951e6019cc`; `nul` ya estaba sin seguimiento. No se asume estabilidad concurrente entre esas observaciones. Resultados y límites por comando en [reproducción](../evidencias/reproduccion.md#corte-s71--2026-12-02). No se concluye aceptación integral.

- Ejecutables previamente observados: PHP 8.5.12, Node 22.20.0, PHPUnit 11.5.58, PHPStan 2.3.5, Playwright 1.65.0; no son evidencia de herramienta recién instalada. `where mysqld` no encontró ejecutable en PATH; no se inspeccionaron rutas externas. Chromium del proyecto fue utilizado por `tests/operational-overview.cjs` sin descarga.
- Comandos individuales seguros inspeccionados: `php tests/phone.php` (sin DB/red), `php tests/dni-contract.php` (SQLite memoria), `php tests/rbac-infants-clinical-http.php` (SQLite y loopback propios) y `node tests/operational-overview.cjs` (fixture PHP y navegador local, red HTTP bloqueada). DNI terminó inicialmente en error de fixture (resuelto en el cierre anterior); no ejecutar nivel unit completo por inclusión de suites excluidas y seguridad no revisada.
- `tests/run-all.php` contiene 20 unit, 10 HTTP, 16 browser y 3 MySQL; `fast`, `all` y niveles completos no se ejecutaron. `tests/browser.cjs` usa Apache real; `tests/http.php` tiene advertencia histórica de copia y `nul`. MySQL descartable, Mailpit, recuperación, UI01 y kiosk browser no se ejecutaron en este corte; no inferir ausencia de herramientas ni autorización de reintentos agotados.

> **Reconciliación en curso, no certificación vigente.** El corredor actual `tests/run-all.php` enumera 20 suites unit, 10 HTTP, 16 browser y 3 MySQL (49, no 48). Las cifras y resultados inferiores son históricos, no una ejecución de esta unidad. No ejecutar `fast`, `all` ni niveles completos hasta inspeccionar cada suite y sus límites agotados: la etiqueta del corredor no demuestra aislamiento. `tests/browser.cjs` apunta al Apache local real; `phpunit.xml` configura caché y cobertura dentro del árbol y `phpstan.neon` configura `storage/phpstan`.
>
> **Versiones observadas:** `php --version`: 8.5.12, Xdebug 3.5.3; `node --version`: 22.20.0; `npm --version`: 10.9.3; `php vendor/bin/phpstan --version`: 2.3.5; `php vendor/bin/phpunit --version`: 11.5.58; `node node_modules/@playwright/test/cli.js --version`: 1.65.0. Los seis comandos terminaron con código 0; `php -m` también terminó con 0 y muestra PDO SQLite, PDO MySQL, mysqli, Xdebug, DOM y mbstring. Son ejecutables instalados observados, no prueba de incorporación reciente: no hay línea base anterior conocida. Manifiestos: `composer.json` declara PHP ^8.2, PHPStan ^2.1 y PHPUnit ^11.5; `package.json` declara Playwright 1.65.0. Composer y MySQL no encontrados en PATH según el contexto recibido no demuestra ausencia en disco. Ninguna suite funcional fue ejecutada en esta unidad.

**Última actualización:** Diciembre 2026  
**Entorno verificado:** PHP 8.5.12 (NTS VS17 x64) + Xdebug 3.5.3 + PHPUnit 11.5.58  

---

## 1. Saneamiento y Consolidación del Directorio `tests/`

Como parte del ordenamiento técnico de la Fase de Transición, se depuraron **37 archivos redundantes** en `tests/` y se unificaron los contratos de manifiesto de semilla sintética en [`tests/ghibli-manifest-contract.php`](../../tests/ghibli-manifest-contract.php).

- **Scripts PHP totales en `tests/`:** 152 archivos raíz + 11 clases formales en `tests/phpunit/` (7 en `Unit/` y 4 en `Integration/`).
- **Suites orquestadas en [`tests/run-all.php`](../../tests/run-all.php):** **48 suites** distribuidas en 4 niveles aislados:
  - `unit`: **19 suites** (contratos puros PHP/SQLite).
  - `http`: **10 suites** (loopback HTTP, RBAC, E2E autónomo, Dompdf, superficie Apache).
  - `browser`: **16 suites** (Playwright `.cjs` de UI, modales, navegación y responsive).
  - `mysql`: **3 suites** (concurrencia CAS y restauración en `mysqld` desechable).

---

## 2. Suites Formales en `PHPUnit` (`tests/phpunit/`)

Configuradas en [`phpunit.xml`](../../phpunit.xml) con cobertura sobre `controllers/`, `models/`, `services/` y `middleware/`:

| Suite | Archivo | Alcance Verificado |
| :--- | :--- | :--- |
| **Unit** | [`LiquidationCalculationTest.php`](../../tests/phpunit/Unit/LiquidationCalculationTest.php) | Cálculo de horas liquidables, congelamiento de `tarifa_hora_congelada` y bloqueo por jornadas inconclusas. |
| **Unit** | [`IdentityAndSecurityValidationTest.php`](../../tests/phpunit/Unit/IdentityAndSecurityValidationTest.php) | Validación estricta de DNI de 8 dígitos (ceros iniciales), hash `bcrypt` de PIN de fichaje y rechazo temprano en Kiosco. |
| **Unit** | [`VacancyFifo120HoursTest.php`](../../tests/phpunit/Unit/VacancyFifo120HoursTest.php) | Ventana FIFO de 120 horas (`parametro_sistema.vacante_horas`), retención previa al vencimiento y promoción tras expiración. |
| **Unit** | [`EbyInsuranceExpiry15DaysTest.php`](../../tests/phpunit/Unit/EbyInsuranceExpiry15DaysTest.php) | Alerta anticipada a 15 días de pólizas EBY (`Vencimiento Seguro EBY`), transición de estado e idempotencia. |
| **Unit** | [`AnnualReportAnonymizationTest.php`](../../tests/phpunit/Unit/AnnualReportAnonymizationTest.php) | Agregación sin PII en `AnnualReportAI::getMetrics()` y sanitización de DNI/teléfonos en prompts para Ollama. |
| **Unit** | [`ServicesTest.php`](../../tests/phpunit/Unit/ServicesTest.php) | `MailTransport` (OTP recuperación/kiosco, validación SMTP/cabeceras) y `PdfService` (HTML institucional y binario PDF Dompdf). |
| **Unit** | [`DomainDeepCoverageTest.php`](../../tests/phpunit/Unit/DomainDeepCoverageTest.php) | Ciclo completo `ENTRADA`/`SALIDA` en `KioskAttendance`, plantillas, fallback offline de `AnnualReportAI` y ciclo `saveDraft`/`approve`. |
| **Integration** | [`RbacAccessControlTest.php`](../../tests/phpunit/Integration/RbacAccessControlTest.php) | Política `DirectorPolicy`, resolución de roles en `Usuario` y bloqueo de mutaciones no autorizadas en Memoria Anual. |
| **Integration** | [`AuthMiddlewareAndRolePreviewTest.php`](../../tests/phpunit/Integration/AuthMiddlewareAndRolePreviewTest.php) | `AuthMiddleware::requireUser()` y `RolePreview` (binding SHA-256, degradación de rol efectivo y lista blanca de rutas). |
| **Integration** | [`ClinicalDissociationLey25326Test.php`](../../tests/phpunit/Integration/ClinicalDissociationLey25326Test.php) | Disociación clínica en Comedor (Ley N° 25.326): exposición exclusiva de alérgenos y dietas sustitutas sin diagnósticos. |
| **Integration** | [`IntegrityAndPdoIsolationTest.php`](../../tests/phpunit/Integration/IntegrityAndPdoIsolationTest.php) | Bloqueo optimista (revisión SHA-256) en `InsurancePolicy` y lectura PDO aislada sin mutar `log_auditoria`. |

---

## 3. Métricas Reales de Ejecución y Cobertura

### A. Ejecución `vendor/bin/phpunit` (con Xdebug 3.5.3)

```text
PHPUnit 11.5.58 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.5.12 with Xdebug 3.5.3
Configuration: C:\laragon\www\SGIEL\phpunit.xml

OK (22 tests, 131 assertions)
Time: 00:02.302, Memory: 22.00 MB
```

**Resumen Global de Cobertura (`controllers/`, `models/`, `services/`, `middleware/`):**
- **Clases cubiertas:** `3.49%` (`3 / 86`)
- **Métodos cubiertos:** `10.67%` (`51 / 478`)
- **Líneas cubiertas:** `13.74%` (`1032 / 7512`)

**Desglose de cobertura por clase ejercitada:**

| Clase | Cobertura de Métodos | Cobertura de Líneas |
| :--- | :---: | :---: |
| `DirectorPolicy` | `100.00% (2/2)` | `100.00% (4/4)` |
| `Dni` | `100.00% (2/2)` | `100.00% (3/3)` |
| `RolePreview` | `100.00% (5/5)` | `100.00% (26/26)` |
| `MailTransport` | `50.00% (5/10)` | `77.02% (124/161)` |
| `Usuario` | `60.00% (3/5)` | `76.47% (13/17)` |
| `AuthMiddleware` | `50.00% (1/2)` | `76.19% (16/21)` |
| `PdfService` | `40.00% (2/5)` | `75.64% (59/78)` |
| `PersonnelRegistration` | `66.67% (2/3)` | `73.68% (28/38)` |
| `WeeklyLiquidation` | `9.09% (1/11)` | `62.65% (104/166)` |
| `WhatsAppContact` | `0.00% (0/1)` | `55.56% (5/9)` |
| `AnnualReportAI` | `18.42% (7/38)` | `48.54% (381/785)` |
| `KioskAttendance` | `18.18% (2/11)` | `45.20% (113/250)` |
| `InsurancePolicy` | `30.77% (4/13)` | `34.69% (34/98)` |
| `VacancyReservations` | `58.33% (7/12)` | `25.16% (40/159)` |
| `CronAutomations` | `16.67% (2/12)` | `14.06% (27/192)` |
| `InfantAttendance` | `23.08% (3/13)` | `11.50% (43/374)` |
| `ParametroSistema` | `25.00% (2/8)` | `6.51% (11/169)` |
| `PersonnelWebCredentials` | `33.33% (1/3)` | `2.78% (1/36)` |

*Nota: El reporte HTML completo se genera en `storage/coverage-report/` (excluido del control de versiones en `.gitignore`).*

### B. Ejecución `php tests/run-all.php --level=fast`

Tras la alineación de los 4 contratos pendientes (`tests/dni-contract.php`, `tests/ghibli-local-import.php`, `tests/password-minimum-contract.php` y `tests/annual-report-save-draft.php`), el nivel `unit` (**19/19 PASS**) y el nivel `http` (**9–10/10 PASS** con loopback habilitado y `XDEBUG_MODE=off` en subprocesos PDF) conforman la batería rápida de **29 suites** del corredor maestro.

---

## T39b / S71 — contraste aislado adicional

Detalle, comandos y resultados: [reproducción T39b](../evidencias/reproduccion.md#t39b--s71--contratos-aislados-adicionales). once scripts individuales: diez exit 0 y uno exit 1. Clínica básica 28, asistencia 16, asignaciones 31, cupos 51, kiosco 53, migración 027 estructural 11, correo simulado 64 y cron 40 checks sin fallos; personas sintéticas y baja de infante informan PASS sin contador global. PDF01 falló 1 de 10 checks: igualdad de texto tras mutar datos; los checks individuales de contenido y A4 pasaron. No se afirma causa ni cierre funcional.

Pendientes: MySQL nativo (binario no observado en PATH; sin búsqueda externa), aplicación y rollback de migraciones; scheduler instalado; entrega SMTP/Mailpit y disponibilidad de este último; PDF auditoría (fixture deja artefactos), aceptación integrada y visual. No inferir concurrencia MySQL del protocolo simulado. Los ámbitos históricos agotados siguen excluidos, sin reiniciar presupuestos. Sin correcciones de aplicación o tests en esta unidad.

## T39b / S71 — último contraste seguro

[Detalle y límites por comando](../evidencias/reproduccion.md#t39b--s71--último-contraste-seguro-independiente): navegación browser 6/6, selección 29/29 y navegación de lote 1/1; browser salas falló en preparación antes de responsive, y cuenta de personal falló tras 17 PASS al emitir credencial temporal. Health loopback respondió HTTP 404, sin confirmación Mailpit ni entrega SMTP. No se midió rendimiento; foco modal y responsive histórico mantienen sus límites específicos, sin prohibición general de UI. No hay aceptación integrada.

## 4. Transparencia de Cobertura y Recomendaciones para Defensa

Los porcentajes informados por `PHPUnit` + `Xdebug` corresponden **exclusivamente** a las 11 suites formales en `tests/phpunit/` sobre el universo de `controllers/`, `models/`, `services/` y `middleware/` (`86` clases, `478` métodos, `7512` líneas):

- **Qué quedó cubierto:** Las reglas de negocio críticas de dominio (`Dni` 100%, `DirectorPolicy` 100%, `RolePreview` 100%, `MailTransport` 77.02%, `Usuario` 76.47%, `AuthMiddleware` 76.19%, `PdfService` 75.64%, `PersonnelRegistration` 73.68%, `WeeklyLiquidation` 62.65%, `AnnualReportAI` 48.54%, `KioskAttendance` 45.20%, `InsurancePolicy` 34.69%, `VacancyReservations` 25.16%, `CronAutomations` 14.06%, `InfantAttendance` 11.50%).
- **Por qué la cobertura global es de 13.74% de líneas:** Los flujos de `controllers/` y las 48 suites heredadas de `tests/run-all.php` + `Playwright` se verifican mediante contratos CLI/HTTP/E2E fuera de `PHPUnit`, por lo que sus líneas no suman al reporte de Xdebug.
- **Recomendación para iteraciones posteriores:** Incorporar pruebas `PHPUnit` específicas para `controllers/` y ampliar ramas en `CronAutomations` e `InfantAttendance` para elevar la cobertura de líneas y ramas en el núcleo MVC.
