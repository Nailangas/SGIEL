# M1: integración HTTP de acceso y auditoría sobre MySQL propio

## Checkpoint paterno sobre `9a9c083`

El padre comprobó en Windows PDO_MYSQL, binario `file` y storage válido no symlink; ejecutó una sola vez, sin cambios, `php -d max_execution_time=30 tests/access-module-acceptance.php` (background job 1, 12 s): **exit 0, CHECKS=135, FAILURES=0**. El log fuente es `C:/Users/naila/AppData/Local/Temp/gpmOIcYp/gentle-jobs-tY2zva/job-1.log`.

```text
OWNED_ROOT_CREATED yes
OWNED_IDENTITY yes
HTTP_SERVER_CHANNELS stdout_bytes=0 stderr_bytes=3623
HTTP_OWNED_STOPPED yes
OWNED_PROCESS_STOPPED yes
LOG init.stdout captured_redacted
LOG init.stderr captured_redacted
LOG server.stdout captured_redacted
LOG server.stderr captured_redacted
LOG server.log captured_redacted
OWNED_CLEANUP yes
PASS access_module CHECKS=135 FAILURES=0
```

Prueba pública HTTP acotada contra el dispatcher real: las aserciones existentes cubren rechazo CSRF inválido con preservación de sesión y datos, y logout válido con destrucción de sesión y auditoría. No es nueva verificación independiente ni cierre universal de S2, autenticación o aceptación global. Las correcciones históricas de fixture **2/2 siguen consumidas**, sin modificación ni rerun de fixture; el caso distinto de SQLite malformado en temporal del SO **10/12, sin retry** no es esta factory. PDF 2024 conserva causa de extracción desconocida y sin rerun; PDF-01 es histórico separado con presupuesto agotado. El preflight nativo detenido por contexto de lens sin autoridad sigue sin resolver. Sin DB real, migraciones, secretos, red externa, publicación ni commit en esta actualización documental.

## Resultado y atribución

Autor/escritor: **135 comprobaciones PASS, 0 fallos**, mediante HTTP loopback al dispatcher `index.php` real, `AuthController`, `AuthMiddleware`, `Usuario` y `LogAuditoria`, sobre MySQL Community **8.4.3** nuevo, aislado y propiedad de `NativeMysqlFactory`. Evidencia de autoverificación, no ejecución independiente ni aceptación visual/navegador. T1/S1,S3,S4 parcialmente cubiertas; no cierre completo M1 ni cambio del maestro. S2 conserva las decisiones/canales existentes; S5 histórico no se amplía: esta unidad tiene autorización delimitada posterior del padre.

Se preservan CU03 `c476c56` y CU04 runtime `8d514d8` como referencias de evidencia recibidas del padre, sin reejecutarlas. No se repitieron las suites agotadas de 73 HTTP, 43 actor ni 96 self-reset.

## Método y frontera

- Runner nuevo: `tests/access-module-acceptance.php`; fixture: `tests/fixtures/access-module-router.php`.
- Factory intacta, presupuesto de fuente **0**. Crea únicamente un nuevo `storage/seed-native-<24hex>/` por intento, aplica su esquema canónico fijo a la base descartable, verifica identidad SQL/proceso y limpia exclusivamente su propiedad. No se aplicaron migraciones ni se usó base viva.
- Fixture verifica datadir/puerto/versión/pid-file/server-id contra la identidad recibida del padre por entorno mínimo. Inyección explícita del PDO antes del dispatcher impide lectura de `config/local.php`; no se invoca recuperación/correo ni se leen `.env`, `mail.local.php` o credenciales privadas.
- Sesiones reales creadas desde GET/login y POST/login con CSRF real; almacenamiento sintético persistente en tabla propia, sin archivos temporales ni sesiones autenticadas prefabricadas. Ningún endpoint de inspección ni login bypass.
- Servidor HTTP hijo retenido por handle, limitado a loopback; stdout/stderr se capturan en memoria. No navegador que descargue recursos CDN, SMTP, servicios externos, instalaciones ni red no loopback.
- Snapshots privados comparan **todas las filas de todas las tablas canónicas y AUTO_INCREMENT**, excluyendo solo la tabla de sesiones propia. Metadata con `information_schema_stats_expiry=0`, exclusivamente sesión coordinadora. Igualdad de counters se exige en rechazos/lecturas sin INSERT, no se presume rollback general sin huecos de InnoDB.

## Contrato probado

Referencia original: `docs/project-specification.md` CU-01/02/05 (líneas 526–530), consulta paginada (580), perfiles activos/RBAC (1550–1558), privacidad de detalle (1722); catálogo vigente y dueño integrado en BM-001/BM-030. Los códigos/textos concretos se fijan como preservación del comportamiento público actual, no como nuevos requisitos deducidos del catálogo.

- GET formulario real, atributos de cookie HttpOnly/SameSite=Lax; headers no-store, DENY, nosniff y presencia CSP en cada respuesta. POST/login sin CSRF válido: 403 y cuerpo exacto `Solicitud inválida.`.
- Credenciales incorrectas, usuario inexistente, cuenta inactiva y rol desconocido: 422, mensaje genérico exacto dentro del HTML, CSRF conservado, sin Location; filas/counters íntegros y acceso protegido redirige a login. No se compara el HTML entero dinámico byte por byte.
- Directora y Auxiliar de Sala reales: login 303 a `/`, ID regenerado comparando hashes SHA-256 sin imprimir cookie/ID/hash; sesión previa eliminada y exactamente una auditoría. RBAC demuestra mapeo Directora → SuperAdmin y Auxiliar → Personal Pedagogico por rutas públicas.
- Auxiliar: GET `/auditoria` y `/configuracion` devuelven 403/cuerpo exacto `Acceso denegado.`, sin cambios de filas/counters.
- Directora: auditoría 200, filtros combinados usuario/acción/desde/hasta y dos páginas (5 + 2 de siete registros creados por `LogAuditoria::record`), valores reales visibles y UI sin escritura de auditoría. Filtro inválido 400 con cuerpo exacto; POST `/auditoria` 405/cuerpo exacto y `Allow: GET`. Lecturas/rechazos no modifican snapshots. No se inventan rutas de edición.
- Logout CSRF inválido: 403/cuerpo exacto, sesión aún permite auditoría, sin cambios DB. POST válido: 303/login/cuerpo vacío, cookie expirada, sesión almacenada destruida y una auditoría exacta; solicitud protegida posterior redirige a login.
- CU56 público contra otra cuenta sintética: formulario real y POST confirmado, hash nuevo válido, cambio obligatorio, exactamente una auditoría `Restablecer cuenta web`; la sesión previa del destino es destruida/rechazada en la siguiente solicitud por middleware. No se repiten pruebas propias de actor/rollback/self-reset.
- Cuenta adicional desactivada directamente en DB **solo como simulación externa**, no como prueba de una función pública de baja: sesión ya autenticada se rechaza/destruye en siguiente solicitud sin escrituras canónicas.
- Auditorías de login/logout/reset: actor, acción, tabla `usuario`, registro destino, detalle exacto, IP loopback y formato de fecha/hora. Contraseña/hash ausentes de salida/auditoría; temporal CU56 aparece únicamente en su respuesta prevista y no se imprime ni persiste en evidencia. Páginas y logs comprobados sin diagnósticos PHP/SQL.

No se fuerza fallo de INSERT de auditoría en login: el catálogo no exige una garantía transaccional de rollback de login; no se impone una política nueva. Tampoco se acredita JWT/persistencia 7–14 días, Deep Link, HTTPS/Secure, despliegue, privilegios SQL de cuenta web productiva, concurrencia/CAS, entrega SMTP real o aceptación visual. SMTP/manual institucional sigue pendiente del padre. Los estados históricos del plan no equivalen a cierre actual.

## Ejecuciones foreground y presupuesto

Comando idéntico en los tres intentos, timeout externo **30 s**:

`php -d max_execution_time=30 tests/access-module-acceptance.php`

1. Inicial: **exit 1**, CHECKS=96/FAILURES=1. stdout: `OWNED_ROOT_CREATED yes`, `OWNED_IDENTITY yes`, `HTTP_OWNED_STOPPED yes`, `OWNED_PROCESS_STOPPED yes`, cinco líneas LOG captured_redacted y `OWNED_CLEANUP yes`. stderr explícito: `FAIL access_module phase=http_server_no_php_diagnostics CHECKS=96 FAILURES=1 class=RuntimeException`. La aserción de teardown ocultó la fase previa.
2. Corrección fixture **1/2**, diagnóstico sanitizado: **exit 1**, CHECKS=96/FAILURES=1. Mismo stdout anterior, más `PROBE_FAILURE phase=logout_session_destroyed class=RuntimeException`; stderr explícito idéntico al inicial. No diagnóstico PHP categorizado. Cleanup propio PASS de nuevo.
3. Corrección fixture **2/2**, reconocer cookie expirada PHP (Max-Age=0) y distinguir logs operativos del servidor de diagnósticos PHP: **exit 0**, stdout completo:

```text
OWNED_ROOT_CREATED yes
OWNED_IDENTITY yes
HTTP_SERVER_CHANNELS stdout_bytes=0 stderr_bytes=3623
HTTP_OWNED_STOPPED yes
OWNED_PROCESS_STOPPED yes
LOG init.stdout captured_redacted
LOG init.stderr captured_redacted
LOG server.stdout captured_redacted
LOG server.stderr captured_redacted
LOG server.log captured_redacted
OWNED_CLEANUP yes
PASS access_module CHECKS=135 FAILURES=0
```

Sin stderr explícito del runner ni warnings observados en el transporte combinado. Los **3623 bytes son stderr del servidor HTTP hijo**, logs operativos capturados/no publicados; no se afirma stderr global del hijo vacío. Los fallos anteriores son del harness, no RED de producto ni defectos productivos demostrados. Excepción TDD: sondeo del comportamiento existente, sin cambio productivo ni RED ficticio. Presupuesto de correcciones fixture consumido **2/2**; sin timeout ni retry adicional. Factory fuente **0**, intacta.

Los tres intentos confirmaron parada del HTTP propio, parada MySQL propia y limpieza de su nueva raíz. Sin scratch externo ni caché de herramientas creado. Residuos/procesos históricos y archivos ajenos quedaron intactos. Toda revisión/disposición independiente y Git terminal corresponden al padre.

## Verificación independiente y spot-check paterno posteriores

Evidencia comunicada por el padre, no reejecutada por este escritor documental: verificador **`mwky76uh-7s-h082`**, en copia mínima aislada, ejecutó `php -d max_execution_time=30 tests/access-module-acceptance.php`: **exit0**, stdout final `PASS access_module CHECKS=135 FAILURES=0`, **stderr del runner 0 bytes**. El servidor HTTP hijo informó **stderr3623 bytes de logs de transporte**, sin diagnósticos PHP; parada HTTP propia, parada MySQL propia y `OWNED_CLEANUP yes` confirmadas. El padre comunicó además su spot-check de **135 PASS**. Son ejecuciones distintas de la del autor; sus conteos no se suman.

Esta evidencia supera únicamente la ausencia de ejecución independiente acotada indicada en el resultado inicial. No aporta vinculación inmutable a commit/candidato ni aprobación global: cubre login/logout, auditoría, RBAC y CU56 público que revoca la sesión anterior en su siguiente solicitud. La desactivación externa sigue siendo una simulación de fixture, no una función pública de baja probada. No demuestra SMTP real, HTTPS, despliegue ni aceptación visual. **T1/M1 continúa OPEN/parcial, con aceptación operativa humana pendiente**. CU03 ya cuenta con implementación referenciada en `c476c56`; los textos históricos sobre ausencia de código no son un diagnóstico vigente ni autorizan reimplementarlo. Se conserva CU04 `8d514d8` sin repetirlo.

Actualización exclusivamente documental: sin runtime, tests ni cambios de fuentes de prueba/producto; correcciones restantes **0**, sin reabrir presupuesto. Commit y disposición del candidato **pendientes del padre**; sin stage ni commit en esta unidad.
