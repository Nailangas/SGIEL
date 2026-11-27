# T12 — Roles, navegación y privacidad: evidencia acotada

S3; continuidad S4. Auditoría de fuente y un contrato aislado, no cierre funcional integral ni aprobación independiente. No se cargó bootstrap, configuración privada ni base real; no se ejecutaron login, migraciones ni despliegue. El árbol ya tenía cambios ajenos; esta evidencia describe la fuente actual, no una base limpia.

## Capas y lectura de la matriz

`config/routes.php` define métodos y roles; `index.php` resuelve ruta/método antes de bootstrap (desconocida 404, método no listado 405), redirige invitado de ruta protegida a `/login`, y pasa usuario autenticado a `middleware/AuthMiddleware.php`. Este comprueba usuario activo, rol y vínculo de contraseña; invalida sesión y redirige al login si no son válidos; cambio obligatorio redirige a `/cambiar-contrasena` salvo las excepciones. `middleware/RolePreview.php` valida preview contra DirectorPolicy activa y vínculo, aplica lista explícita por método **antes** del rol efectivo; las rutas fuera de ella responden 403 aunque estén ocultas en navegación. Después convierte SuperAdmin real en Personal Pedagogico efectivo. Esto es lectura de fuente, no observación HTTP integrada.

En la tabla A = SuperAdmin, P = Personal Pedagogico, V = preview Auxiliar efectiva válida; son elegibilidad de ruta, no garantía de éxito del controlador, CSRF, estado o asignación. Invitado: rutas con roles redirigen a login; rutas públicas se indican aparte. Director activo normalmente A; auxiliar normalmente P. Un SuperAdmin no es automáticamente Director activo: `models/DirectorPolicy.php` exige vínculo de personal activo con función Directora. P tampoco significa necesariamente Auxiliar activo. Las condiciones adicionales son esenciales.

| URLs directas y métodos registrados | A | P | V |
|---|---|---|---|
| GET `/`; POST `/vista-rol`; GET/POST `/cambiar-contrasena`; POST `/logout` | sí | sí | sí |
| GET/POST `/disponibilidad`, `/ausencias`; POST `/ausencias/anular` | no | sí | sí |
| GET `/asistencia`; POST `/asistencia/guardar` | sí | sí | sí |
| GET `/salud-preventiva` | no | sí* | sí* |
| GET/POST `/terminal` | sí | sí | no |
| GET `/infantes`, `/infantes/medica`, `/infantes/legajo`, `/infantes/espera`; GET/POST `/infantes/observaciones`, `/infantes/lote`, `/infantes/baja`; POST `/infantes/espera/aceptar`, `/infantes/espera/rechazar`, `/infantes/espera/encolar` | sí | sí | no |
| GET `/comedor`, `/comedor/pdf`; POST `/comedor/emitir` | sí | no | no |
| GET/POST `/configuracion`; GET `/auditoria`, `/auditoria/pdf`, `/admin` | sí | no | no |
| GET `/personal`, `/personal/exportar`, `/personal/exportar-pdf`, `/personal/ficha`; GET/POST `/personal/alta`, `/personal/baja`, `/personal/pin`, `/personal/editar` | sí | no | no |
| GET/POST `/personal/restablecer-cuenta` | sí | sí | no |
| GET `/asignaciones`; POST `/asignaciones/asignar`; GET `/jornadas/inconclusas`; POST `/jornadas/regularizar` | sí | no | no |
| GET `/ausencias/revision`; POST `/ausencias/revision/confirmar`; GET `/liquidacion`, `/liquidacion/recibo`; POST `/liquidacion/emitir` | sí | no | no |
| GET/POST `/salas`, `/salas/alta`, `/tutores/alta`, `/tutores/editar`, `/infantes/editar`, `/infantes/alta`, `/infantes/matricular`; GET `/infantes/custodia`; POST `/infantes/medica/basica`, `/infantes/medica/componente` | sí | no | no |
| GET `/memoria-anual`, `/memoria-anual/pdf`, `/memoria-anual/version/pdf`; POST `/memoria-anual/generar`, `/memoria-anual/aprobar`, `/memoria-anual/guardar`, `/memoria-anual/descartar`, `/memoria-anual/reabrir` | sí | no | no |
| GET `/alertas`, `/alertas/aptos-vencidos`, `/alertas/asistencia-incompleta`; POST `/alertas/resolver`; GET `/seguros`; POST `/seguros/guardar`; GET/POST `/seguros/editar` | sí | no | no |

Públicas sin roles de ruta: GET/POST `/fichaje`, `/login`, `/recuperar-contrasena`, `/recuperar-contrasena/restablecer`, `/restablecer-contrasena`. La forma GET de login no necesita DB sana; no se ejercitaron estas operaciones. `/infantes/medica/{entero positivo}` se normaliza a `/infantes/medica?id=...`. `/salud` y `/salud/preventiva` **no** son rutas registradas: 404 en dispatcher; la ruta real es `/salud-preventiva`. No confundir con `/infantes/medica`.

\* `controllers/PreventiveHealthController.php` requiere P y auxiliar de sala activo; en preview requiere Director activo real. A sin preview falla rol de ruta. Esa vista consulta nombres de infantes y, para detalle, grupo/factor sanguíneo, alergias activas, alertas pendientes y vencimiento de apto: no se presume que tenga idéntica proyección mínima a CU28 ni que exista una regla nueva de privacidad. No se probó acceso por asignación a todos los infantes; requiere evaluación independiente de política existente.

`/infantes/medica` tiene además autorización/proyección de modelo: contrato CU28 abajo. `AttendanceController` exige custodia para asistencia no admin. En el árbol actual comedor exige SuperAdmin en ruta y Directora activa en controlador; la evidencia específica y sus límites constan en `docs/evidencias/auxiliary-kitchen-access-contract.md`. La ruta de restablecimiento admite ambos roles en metadata; preview la bloquea y sus reglas de negocio requieren análisis separado. Esto no autoriza cambiar políticas. Preview bloquea comedor y ficha médica en servidor aunque P ordinario pase la capa de ruta.

## Navegación y preview

`views/layout/nav.php` muestra grupos de seguridad, personal, infantes, salud/comedor, seguros y alertas al rol admin; para P muestra salud preventiva, asistencia, contraseña, disponibilidad y ausencias. Ocultar estos enlaces no es control de acceso: rutas P adicionales siguen directamente accesibles salvo guardias; preview usa allowlist independiente. `/vista-rol` requiere CSRF, Director activo y rol solicitado válido; al regresar Directora elimina preview. Las pruebas existentes de preview 32/32 y 20/20 constan en T9 como resultado previo, no se repitieron ni prueban todos los flujos integrados. No se comprobó teclado de desplegables ni se repitió T3.

## Evidencia ejecutada

`php tests/medical-privacy-cu28.php`: exit 0, stdout 29 líneas PASS y `CHECKS=29 FAILURES=0`, stderr vacío. Fixture `tests/fixtures/medical-privacy-cu28-router.php` usa SQLite en memoria y controlador inyectado, consulta rutas pero no dispatcher HTTP ni middleware real. Acredita proyección preventiva y ausencia de lecturas clínicas prohibidas en el caso probado, denegaciones exactas para actores inactivos/no vinculados y preservación de filas, secuencias y flashes; también respuesta completa de Directora activa y errores 400/404. No acredita `/salud-preventiva` ni autorización integrada de sesión.

Se inspeccionó `tests/access-module-acceptance.php`: usa fábrica MySQL nativa, servidor y flujos de login/reset; no se ejecutó por exclusión de DB/login. No se inventó harness adicional. El parent confirmó el resultado aislado 29/29; no equivale a autorización integrada de todos los controladores.

## HTTP aislado de navegación y guardias

`php -l tests/navigation-role-session-contract.php`: exit 0, sin errores. `php tests/navigation-role-session-contract.php`: exit 0, 7/7 PASS, stderr vacío. Fixture HTTP local con SQLite temporal sintética, sesión y cookie, modelos `Usuario` y `DirectorPolicy`, middleware real, rutas reales y `views/layout/nav.php` real. Invitado y usuario inactivo redirigieron a `/login`; Directora, auxiliar real y preview verificaron enlaces y guardias de rutas seleccionadas. Preview denegó configuración, auditoría, personal, ficha médica y comedor; permitió las guardias de asistencia y salud preventiva. El retorno POST de preview rechazó CSRF incorrecto y mantuvo la restricción; con CSRF válido restauró la guardia de Directora. No se cambió política ni código de aplicación.

Los enlaces se analizaron como anchors HTML, sin navegador, JavaScript ni apertura de menús. Salvo el controlador real de preview, un terminal sintético responde después de las guardias: un 200 no demuestra autorización adicional ni funcionamiento de controladores de negocio, en particular salud preventiva y ficha médica. Esto complementa, no reemplaza, la matriz de fuente. El parent confirmó este alcance HTTP de navegación y guardias 7/7, CU28 29/29 y flujo integrado de preview/asistencia 3/3; no se repitieron en esta actualización documental.

## Cotejo de negocio y política: fuente actual

`docs/relevamiento-requisitos.md` S1 M1 identifica CU04 parámetros y CU05 auditoría y exige CAS y auditoría inmutable; S5 M10 identifica CU37/48/49 y versionado inmutable, sin cláusula explícita de exclusividad de rol para esas acciones. `docs/diagramas/src/M1-seguridad.puml` y `M5-seguros.puml` asocian esos CU a Directora; `docs/manual-usuario.md:12,37-38,62-63` describe Directora (SuperAdmin), parámetros, auditoría/PDF y seguros en su menú. Estas fuentes relacionan funciones con Directora, pero no resuelven por sí solas si todo SuperAdmin no directivo debe excluirse; no convertir esa ambigüedad en una nueva regla.

- Configuración: `config/routes.php` exige SuperAdmin para GET y POST; `controllers/SettingsController.php` exige además Directora activa para **guardar**, mientras `show()` no contiene esa guardia. La coincidencia de la guardia de guardado con el actor documentado es de fuente, no prueba HTTP nueva; GET requiere evaluación separada.
- S7 resuelve la política: también SuperAdmin activo sin vínculo operativo de Directora conserva acceso administrativo a auditoría, exportación de personal y seguros. Para URLs públicas sin preview, la fuente concuerda con esa política, sujeto a sesión válida, cambio de contraseña pendiente, validaciones y demás condiciones existentes; esto no acredita éxito funcional integral. `config/routes.php:27-28,61-63,76-77` exige SuperAdmin; `index.php:102-104,178-181,208-214` aplica middleware y despacha a controladores reales. `models/Usuario.php:9-22,31` obtiene usuario y rol mediante JOIN y mapea SuperAdmin; `middleware/AuthMiddleware.php:9-25` vuelve a consultar el usuario, rechaza inactivos y comprueba vínculo de contraseña, cambio obligatorio y preview antes del rol. No se altera la política de inactivos.
- `controllers/AuditController.php:8-30` no exige Directora en listado ni PDF; `controllers/PersonnelController.php:45-86` no la exige en exportaciones CSV/PDF; `controllers/InsuranceController.php:8-88` tampoco en listado, edición, actualización ni alta. `models/PersonalVoluntario.php:11-41` consulta personal para exportación sin comprobar vínculo del actor. Son observaciones de fuente y de la cadena pública, no una afirmación sobre llamadas directas a controladores. Preview tiene restricciones independientes. Comedor y reapertura de memoria conservan sus decisiones de Directora activa.
- Memoria histórica S6: `AnnualReportController::historicalPdf()` comprueba `isActiveDirector()` antes de obtener el historial; `reopen()` también lo hace. Mostrar historial se condiciona a `canDiscard`. Metadata SuperAdmin sola no describe esas guardias. El PDF oficial corriente `downloadPdf()` es distinto y no contiene esa comprobación propia. S6 permanece parcial y sin entrega; cuatro casos HTTP faltan según `docs/evidencias/annual-report-reopening-contract.md`.

## Contratos HTTP sintéticos adicionales

Aclaración del parent: la restricción protege configuración privada, secretos y DB real, no el código público bootstrap. Inspección acotada: imports y función que accedería a configuración/DB preceden `function escape`; ambos tests leen texto y copian desde ese marcador, sin ejecutar dichos imports. Sus routers cargan helpers extraídos y controladores/middleware reales con SQLite y sesiones sintéticas; no se ejecuta bootstrap completo ni se leen archivos privados. No se repitieron 7/7 ni 29/29.

- `php tests/settings-mvp-acceptance.php`, una vez, timeout externo 25 s: exit 0; stdout 70 PASS, `CHECKS: 70`, `FAILURES: 0`, sin skips reportados; sin stderr observado (herramienta presenta salida combinada). Fixture loopback prueba POST real, autorización, CSRF, validación y conservación de estado. El propio test reportó `CLEANUP_PROCESS_GONE: yes`, `CLEANUP_SOCKET_CLOSED: yes`, `CLEANUP_TEMP_REMOVED: yes`. No acredita GET ni configuración real.
- `php tests/insurance-policy-http.php`, una vez, timeout externo 25 s: exit 0; 56 líneas PASS en stdout, sin skips ni stderr observados (salida combinada), resultado previo del parent, no repetido. El fixture `tests/insurance-policy-http.php:24-31` crea usuario activo con rol SQL SuperAdmin sin tabla ni vínculo de personal/Directora; `tests/fixtures/insurance-policy-router.php:12-32` usa `Usuario`, `AuthMiddleware`, rutas y controlador reales, pero instancia middleware sin preview y no usa dispatcher completo. Acredita en ese aislamiento acceso y operaciones probadas de seguros para dicho actor, no cadena pública completa ni navegador. El `finally` termina proceso y elimina su temporal; no imprime prueba independiente de cierre de socket o eliminación.

## Auditoría y CSV: prueba HTTP sintética nueva

`php -l tests/non-director-admin-access-contract.php`: exit 0; `php tests/non-director-admin-access-contract.php`: exit 0, 14/14, sin diagnósticos PHP reportados. Fixture con rutas, `Usuario`, `AuthMiddleware`, controladores y modelos reales, plantilla real aislada y autoload vendor; sin bootstrap privado ni dispatcher completo. SuperAdmin activo sin vínculo obtuvo evento y total sintéticos y CSV y headers exactos. Invitado e inactivo recibieron 303 a login y Pedagógico 403 en ambas rutas; filtros maliciosos dieron 400 y lecturas públicas posteriores conservaron evento, contador y CSV. Fuente de `index.php` cotejada estáticamente. Socket cerrado, temporal eliminado, stdout servidor 0 bytes; proceso terminado y esperado sin comprobación independiente de PID.

Limitación descubierta tras la única ejecución: el actor etiquetado Directora tiene vínculo `usuario.id_voluntario`, pero `DirectorPolicy` busca `personal_voluntario.id_usuario`, ausente en el fixture. Esos dos PASS prueban otro SuperAdmin activo, no preservación de Directora activa; no se corrigió ni repitió sin nueva autoridad. S7 está acreditado para auditoría GET y CSV en este aislamiento y seguros por contrato previo 56/56, pero la brecha impide declarar completo el contrato solicitado. No acredita PDF binario, preview, navegación interactiva ni despliegue.

## Preservación Directora: fixture corregido, una ejecución acotada

Autorización humana `authorize_director_fixture_fix_one_verification`: se añadió el vínculo sintético `personal_voluntario.id_usuario=4` y el selector `--director-only` al runner existente. Uso: `php tests/non-director-admin-access-contract.php --director-only`; solo ejecuta los dos casos existentes de Directora, sin repetir SuperAdmin ni seguros. Antes de cada petición comprueba `DirectorPolicy::isDirector(4)`; verifica estado 200, tipo de contenido y evento/total de auditoría o headers y CSV exactos, y snapshot de tablas y secuencia sintéticas sin cambios. Fixture y logs conservados; sin cambio de producto.

`php -l tests/non-director-admin-access-contract.php`: exit 0, `No syntax errors detected in tests/non-director-admin-access-contract.php`. `php tests/non-director-admin-access-contract.php --director-only`: exit 0, cuatro PASS (política y respuesta/estado para cada ruta), `CHECKS=4 FAILURES=0`; socket cerrado, stdout servidor 0 bytes y diagnósticos PHP no detectados. Herramienta con salida combinada, stderr separado no observado. Fixture conservado en `C:\Users\naila\AppData\Local\Temp\gpk1KZjv\gaKlauN3/sgiel-admin-access-52d57b72091a80a8`. Acredita solo el fixture HTTP aislado, no autenticación integrada ni dispatcher. Los 14/14 y 56/56 anteriores no se repitieron; los dos PASS históricos etiquetados Directora siguen siendo del fixture incorrecto.

## Interacción aislada de navegación

T12/S3, vinculado a S7 solo en presentación: búsqueda acotada `initNavDropdowns|dropdown|navigation` en `tests` y `docs/evidencias`, y lectura de esta evidencia y referencias de navegador; no se encontró intento previo de estos casos exactos. La búsqueda documental general se truncó; historial fuera de ese alcance desconocido, no prueba runtime nueva. Los límites de modal T3 no se trasladan a navegación.

Preflight Node: Playwright 1.65.0 en `node_modules/playwright/index.js`; Chromium presente en `storage/playwright-browsers/chromium-1254/chrome-win64/chrome.exe`. `node --check tests/navigation-interaction-contract.cjs` exit 0 sin salida; `php -l tests/fixtures/navigation-interaction.php` exit 0, sin errores. Una sola ejecución `node tests/navigation-interaction-contract.cjs` exit 0, seis PASS: apertura y cierre con ARIA, exclusividad, clic exterior, Escape y activación nativa de enlace interceptada; `CHECKS 6 FAILURES 0`, Chromium 158.0.8127.18. La herramienta combinó canales; stderr separado no observado.

Render PHP real de navegación con rol sintético SuperAdmin sin cuenta, script real y contexto nuevo; servidor local solo sirve fixture y JS, destino interceptado, otras solicitudes abortadas. Sin bootstrap, configuración privada, DB real, autenticación ni rutas reales; no prueba permisos S7, integración ni responsive. Sin cambios de producto ni prueba modal. T12 sigue parcial.

## Pendiente

SKIP `php tests/audit-pdf.php`: el contrato existente ejecuta `config/bootstrap.php` completo y genera PDF real (`tests/audit-pdf.php`, rama CLI), fuera del límite autorizado; no se ejecutó. El contrato descrito arriba cubre auditoría GET y CSV; la ejecución acotada posterior verifica la Directora sintética vinculada con los límites indicados.

T12 permanece parcial Risk 2: faltan controles de negocio y flujos por rol no ejercitados, interacción de navegación en navegador/JavaScript y revisión que corresponda al alcance restante. La matriz de fuente y el fixture no prueban todos los controladores, privacidad integral ni interacción visual. T4 depende de todas las unidades y no está cerrado.
