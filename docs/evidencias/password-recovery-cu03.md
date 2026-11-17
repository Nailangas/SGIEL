# CU-03 — evidencia acotada de modelo/persistencia SQLite y MySQL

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
