# CU-03 — evidencia acotada de modelo/persistencia SQLite y MySQL

> **Actualización:** los estados y flujos de este registro corresponden a su corte histórico. Para el PIN de terminal y correo actuales, consulte [evidencia vigente](kiosk-temporary-pin.md) y [configuración](../email-integration.md).

## T2 — autoverificación HTTP offline (no aceptación de navegador)

- Integración pública S1-S5 con rutas por método, CSRF y helpers existentes; páginas y redirecciones no-store. Transporte MailTransport con adaptador falso, SQLite sintético y servidor PHP local mediante dispatcher real `index.php`. Sin bootstrap de base viva, lectura de configuración privada, SMTP ni migración.
- RED: `php -d max_execution_time=30 tests/password-recovery-http.php`, foreground <=30 s, exit 255, `FAIL form /recuperar-contrasena` (ruta ausente). Se observó además deprecación del mecanismo de headers de PHP; el test final usa `http_get_last_response_headers()` (posteriormente se agregó compatibilidad PHP 8.2 mediante fallback local sin acceso directo deprecado).
- Primer GREEN intentado: mismo comando, exit 255, `FAIL no-store /login`; el limitador de caché de sesión reemplazaba la cabecera explícita. Una corrección funcional: desactivar ese limitador y conservar el no-store del dispatcher. Ejecución posterior exit 0, `PASS HTTP 60 checks`.
- Ampliación de preservación y seguridad: mismo comando final exit 0, `PASS HTTP 64 checks`, sin warnings; todas las ejecuciones dentro de 30 segundos, sin background de verificación. El test gestiona y termina su servidor local y elimina scratch de sistema en finally.
- Cobertura: métodos 405/Allow, POST sin CSRF y sin solicitud persistida, respuestas idénticas válida/desconocida/inactiva/fallo/límite, reenvío, errores exactos de contraseña/código, consumo único y vencido, no autologin, flash booleano de una lectura, escape, subdirectorio, REMOTE_ADDR frente a XFF, ausencia de código en sesión y log saneado. Cada respuesta HTTP comprobada exige no-store.
- Preservación acotada: login POST sin CSRF, redirecciones de visitante en logout/cambio obligatorio/PIN/reset administrativo; diferencial estático contra `940fe3b` de todas las rutas previas y fuentes AuthController/AuthMiddleware/controladores PIN y cuenta: PASS. No se ejecutó diferencial runtime autenticado previo/actual de los hermanos; permanece prueba pendiente del padre, no se atribuye al snapshot estático.
- `git diff --check` exit 0; `php -l index.php`, `php -l config/bootstrap.php`, `php -l controllers/PasswordRecoveryController.php`, `php -l tests/fixtures/password-recovery-router.php`: exit 0. Sin suites exhaustivas, aceptación visual ni cierre T3/módulo.
- Configuración: solo runtime carga `config/mail.local.php` opcional; ausente queda deshabilitado. La fábrica explícita permite inyectar PDO/MailTransport/reloj sin testmode global ni bypass de autorización. Entrada pública nunca selecciona dependencias. Código solo en correo falso y POST de consumo, nunca URL/sesión; formularios no repueblan código/contraseñas. Manual conservado íntegramente y ampliado al final.


## Continuación PRESERVE autenticada

Se preparó una copia mínima fuera del repositorio de archivos públicos seleccionados de `940fe3b` y del candidato actual: index, rutas, clases auth/PIN/reset, vistas y helpers. Sin vendor, configuración privada ni base real. El bootstrap aislado conserva literalmente desde `function escape` hasta el final; el router carga las clases reales explícitamente. Ambos index/routes/controladores se ejecutan sin reemplazar resultados. El test entregado no lee historia Git: recibe opcionalmente `RECOVERY_DIFFERENTIAL_DIR` con slices preparados por el caller.

Comando exacto, dos ejecuciones foreground con timeout externo 30 segundos:
`RECOVERY_DIFFERENTIAL_DIR='C:/Users/naila/AppData/Local/Temp/gpCDgHwN/gaznZsSR/sgiel-preserve-b5826cb40152' php -d max_execution_time=30 tests/password-recovery-http.php`.

Primera: exit 255, `FAIL authenticated differential login form`, y warnings de cleanup SQLite bloqueado. Causa de fixture: bootstrap de helpers precargado y vuelto a cargar por el index anterior (`require`); además la closure retenía PDO durante teardown. Única corrección restante utilizada: dejar que cada index cargue sus helpers y liberar la closure antes del teardown; estado nuevo para no tocar residuos. Recheck: exit 0, `PASS HTTP 73 checks`, sin warnings. Presupuesto funcional total agotado: dos correcciones incluyendo la de caché de la entrega anterior.

| Recorrido diferencial | Status anterior/actual | Filas de auditoría acumuladas |
| --- | --- | --- |
| login form | 200 / 200 | 0 |
| login POST válido | 303 / 303 | 1 |
| cambio obligatorio GET | 200 / 200 | 1 |
| cambio obligatorio POST válido | 303 / 303 | 1 |
| PIN GET | 200 / 200 | 1 |
| PIN POST válido | 200 / 200 | 2 |
| reset administrativo GET | 200 / 200 | 2 |
| reset administrativo POST válido | 200 / 200 | 3 |
| logout POST válido | 303 / 303 | 4 |

Cada una de las nueve comparaciones incluye cabeceras/status, cuerpo, sesión almacenada, filas usuario/personal y auditoría con sus contadores. Normalización explícita solo de entropía CSRF/session IDs/hash/credencial temporal, headers temporales/host y cambios solicitados de enlace de recuperación y caché. Los hashes cambiados se verifican con password_verify para contraseña/PIN conocidos y credencial temporal realmente renderizada. Se conservan flags, bindings normalizados y todos los campos restantes. No es comparación byte a byte de entropía ni prueba de navegador. Las 64 comprobaciones HTTP previas siguen pasando y nueve comparaciones nuevas dan 73.

Compatibilidad del helper de cabeceras: usa function_exists y fallback local get_defined_vars para PHP 8.2; runtime 8.2 no ejecutado. Manual intacto en esta continuación. Scratch de slices y residuos de la primera ejecución permanecen en `C:/Users/naila/AppData/Local/Temp/gpCDgHwN/gaznZsSR/sgiel-preserve-b5826cb40152` para limpieza por el padre; el recheck eliminó su estado sintético. Preparación inicial con Python no disponible (exit 49); se preparó con PHP sin instalar herramientas. No nuevas correcciones ni ejecución de suites generales. Revisión independiente y T3/módulo siguen pendientes.

## Procedencia y resultados comunicados por el padre

Esta entrega solo documenta evidencia recibida; no vuelve a ejecutar pruebas ni modifica fuentes o fixtures. No existe vinculación Git inmutable de estos resultados a un commit/candidato.

| Ejecución | Preparación | Prueba | Resultado |
| --- | --- | --- | --- |
| Verificación independiente `mwkoclzv-6z-xefv`, slice mínimo de seis archivos | 283 ms, exit 0 | 2316 ms, exit 0 | stdout `PASS 53 checks`; stderr vacío |
| Confirmación del padre | No informado | No informado | 53 PASS, según el padre |

Comando focalizado de la unidad: `php -d max_execution_time=30 tests/password-recovery.php`. Las duraciones y resultados de la tabla son los comunicados por el padre, no observaciones nuevas de esta edición documental.

El slice mínimo comprende `models/Dni.php`, `models/Usuario.php`, `models/LogAuditoria.php`, `models/PasswordRecovery.php`, `tests/password-recovery.php` y `tests/fixtures/password-recovery-schema.sql`. El dictamen comunicado es **S1–S5 MET únicamente para el alcance de dominio SQLite**; no equivale a satisfacer el recorrido web completo de esas specs.

## Alcance concreto de las 53 comprobaciones

- Identidad por DNI/correo registrado, mapeo vigente de roles y exclusión de cuentas/personas inactivas o identidades desconocidas; respuesta pública uniforme.
- Código de 256 bits, solo verificador persistido, mensajes exactos y ausencia de secretos en snapshots del fixture.
- Confirmación distinta y contraseña inferior a ocho caracteres sin consumir código ni modificar datos; caducidad en el borde de 900 segundos y validez inmediatamente anterior.
- Consumo único con actualización de contraseña, invalidación y auditoría; rollback completo ante fallo de auditoría. Revalidación de actividad y snapshot de hash frente a reset administrativo; nuevo hash incluso con la misma credencial para preservar la semántica de revocación por binding.
- Quinto intento incorrecto invalida; cuotas deslizantes de tres solicitudes por cuenta e IP, incluidas entradas inválidas, persistentes entre conexiones y procesos, con bordes temporales explícitos.
- Fallo de envío conserva el token anterior; revisión de reenvío impide que la entrega anterior sobrescriba la posterior, sin prometer atomicidad SMTP/base de datos.
- Procesos independientes contendiendo por consumo y cuotas: un único consumo/auditoría y máximo de tres admisiones por dimensión; comprobación de resultados públicos y filas/counters de fixture.

## Historia y límites conservados

Antes del slice mínimo hubo un intento con tar del proyecto completo y `env -i`, timeout de 30 segundos, sin resultado de prueba. Se conserva como antecedente, no como PASS ni como evidencia borrada por el éxito posterior. El mecanismo raíz de ese timeout sigue desconocido.

Al cierre de aquella evidencia SQLite, T1 permanecía activa y T1a/MySQL, reserva de migración y esquema compartido estaban pendientes. Esa evidencia por sí sola no acredita HTTP/UI, SMTP real, locking MySQL, inmutabilidad productiva de auditoría, revisión completa T3 ni cierre del módulo 1.

## Autoverificación T1a — MySQL y migración 026

Observaciones directas del writer, no dictamen independiente ni evidencia vinculada a commit:

| Ejecución | Comando exacto (foreground, límite externo 30 segundos) | Resultado |
| --- | --- | --- |
| Intento histórico previo a reparar factory | `php -d max_execution_time=30 tests/password-recovery-mysql.php` | exit 255, `native_process_identity` antes de llegar al modelo; no RED conductual |
| Inicial autorizado tras reparación del factory | `php -d max_execution_time=30 tests/password-recovery-mysql.php` | exit 0, `PASS MYSQL 41 checks`; aplicaba copia de fixture |
| Artefacto de migración autorizado | `php -d max_execution_time=30 tests/password-recovery-mysql.php` | exit 0, `MYSQL_VERSION 8.4.3`, `PASS MYSQL 41 checks`; aplica `database/migrations/026_password_recovery.sql` |
| Preservación final | `php -d max_execution_time=30 tests/password-recovery.php` | exit 0, `PASS 53 checks` |

Ambas ejecuciones MySQL exitosas observaron `OWNED_IDENTITY yes`, `OWNED_PROCESS_STOPPED yes`, `OWNED_CLEANUP yes`, sin warnings. La versión se imprimió explícitamente en la ejecución del artefacto. Los 41 checks incluyen una aserción por fila de mutex hash; no representan 41 escenarios independientes. No hubo timeout ni correcciones por fallo conductual en esta continuación. El primer intento histórico no estableció el RED esperado por rechazo del driver; no se fabrica esa prueba después de implementar.

La migración aditiva crea solo mutex de cuotas, estado auxiliar y solicitudes; FK `INT` a usuario, sin semillas ni segundo código activo. El test ejecuta la migración real en el servidor descartable que crea NativeMysqlFactory, nunca en una base viva. Transporte falso exclusivamente. Modelos públicos request/consume prueban aviso y errores exactos, verificador hash sin código almacenado, validación sin mutación, expiración 899/900 con zonas PHP/MySQL diferentes, entrega fallida preservando código, rollback por fallo de auditoría, consumo concurrente con un único ganador/auditoría, intentos concurrentes limitados a cinco y cuotas durables concurrentes por cuenta e IP desconocida. El fixture MySQL previo permanece como referencia estructural, no como SQL ejecutado por el test.

Factory sin cambios; runtime nuevo administrado exclusivamente por su API pública. No se tocaron residuos históricos: el intento anterior había informado archivos bloqueados bajo `storage/seed-native-a7a4755c6154e0fb1fa678e6/`, cuya limpieza no se presume. No se realizaron stage, commit, instalación, envío SMTP ni lectura de configuración privada.

Al cierre de esa autoverificación estaban pendientes la revisión independiente del candidato MySQL, disposición/commit por el padre y sincronización de `database/schema.sql` por su dueño M4. Reserva 026 confirmada por el padre; esquema compartido intacto.

## Verificación independiente comunicada — `mwkw7lwg-7e-c71z`

Evidencia recibida del padre, no ejecución nueva de esta edición documental. El verificador preparó base `e74d2d9` **más archivos explícitos del candidato actual**; HEAD/base por sí solo no representa los cambios sin commit. No se declara una vinculación Git inmutable del candidato completo.

| Comando informado | Resultado comunicado |
| --- | --- |
| `php -d max_execution_time=30 tests/password-recovery-mysql.php` | exit 0; MySQL 8.4.3; `PASS MYSQL 41 checks`; migración real `database/migrations/026_password_recovery.sql`; `OWNED_IDENTITY yes`, `OWNED_PROCESS_STOPPED yes`, `OWNED_CLEANUP yes`; stderr vacío |
| `php -d max_execution_time=30 tests/password-recovery.php` | exit 0; `PASS 53 checks` |

Dictamen del verificador comunicado por el padre: **S1-S5 MET únicamente en modelo/persistencia**. Modelo y migración T1/T1a verificados; no equivale a verificar el recorrido HTTP ni entrega SMTP real. Se conserva el límite de conteo de 41 checks y la ausencia histórica de RED conductual MySQL.

Pendientes actuales: sincronización de `database/schema.sql` por M4, disposición/commit por el padre y T2/HTTP con integración MailTransport. No se acredita cierre de T3 completo ni módulo 1. Esta actualización solo modifica documentación: sin runtime, limpieza de residuos, fuentes ni acciones Git terminales.

## Verificación independiente HTTP comunicada — `mwkwx25x-7i-sexp`

Actualización documental con evidencia recibida del padre, no ejecución nueva del writer. La primera preparación del verificador omitió vistas requeridas; se conserva como intento histórico de preparación incompleta, no como defecto funcional ni PASS. Una segunda copia corrigió la preparación incluyendo las vistas. No se atribuye a esta preparación una corrección de fuentes ni se renueva el presupuesto del autor, que permanece en **0**.

Resultado independiente comunicado: **exit 0**, **stderr vacío**, **PASS HTTP 73 checks**, en **PHP 8.5.12**: 64 comprobaciones HTTP más nueve diferenciales autenticados contra baseline `940fe3b`. Los diferenciales cubren login GET/POST, cambio obligatorio GET/POST, PIN GET/POST, restablecimiento administrativo GET/POST y logout POST. La inspección estática comunicada no encontró defectos bloqueantes. No se proporcionó aquí una nueva línea de comando exacta del verificador ni se inventa una; el comando focalizado y las invocaciones anteriores permanecen documentados arriba. No se afirma ejecución ni compatibilidad verificada en PHP 8.2.

Estado actualizado: **T2 verificado offline para S1-S5**. Junto con la evidencia independiente previa de modelo/persistencia SQLite y MySQL, **T3 funcional MET en los alcances modelo + HTTP offline**. Esta conclusión sustituye los pendientes históricos de HTTP/revisión funcional anteriores sin borrar sus fallos ni limitaciones. No acredita SMTP real, configuración privada, despliegue vivo, aceptación en navegador ni cierre del módulo M1: siguen pendientes otros casos, incluido CU-04, y aceptación de despliegue. La disposición/revisión y acciones Git permanecen a cargo del padre.

Esta edición solo añade evidencia y estado: no modifica fuentes, pruebas ni manual, no ejecuta runtime ni limpia residuos. La autorización humana de continuación no se interpreta como permiso para acceder a credenciales, configuración privada o SMTP real.
