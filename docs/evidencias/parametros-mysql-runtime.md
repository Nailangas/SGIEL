# CU04 — prueba acotada de contrato MySQL real

## Alcance y ejecución

Comando inicial (foreground, límite externo 30 segundos):

```text
php tests/settings-mysql-runtime.php
```

Resultado observado: **exit 1, CHECKS: 21, FAILURES: 1**. Fue una prueba de comportamiento existente, no RED ni una repetición de `tests/settings-mvp-acceptance.php`. No se ejecutaron correcciones/reintentos, migraciones adicionales, seeder, cron, Ollama ni SMTP. No cierra M1 ni reconcilia el backlog canónico.

`NativeMysqlFactory` creó exclusivamente su árbol nuevo `storage/seed-native-<24hex>/`, retuvo el handle y validó identidad MySQL 8.4.3 antes del esquema canónico. No se inspeccionaron ni tocaron residuos históricos. El esquema lo carga la fábrica existente; este runner no aplica migraciones ni modifica fuentes productivas.

El router incorpora el `index.php` real y sus rutas, middleware y controladores. Inyecta explícitamente PDO en la propiedad privada existente de `Database` antes del dispatcher, evitando que `getConexion()` consulte configuración local. Un manejador de sesión en memoria suministra identidades sintéticas y CSRF exclusivamente dentro del fixture loopback. No hay modo global de prueba productivo.

## Evidencia observada

- POST `/configuracion`: **303**, cuerpo vacío, Location `/configuracion` (contrato real leído antes de ejecutar).
- Fila singleton exacta: versión 1 → 2, valores solicitados y una auditoría exacta con actor, IP, antes/después.
- Todas las tablas ajenas permanecieron iguales después del guardado, incluyendo vencimientos históricos reales.
- Versión obsoleta: **409**, `Los parámetros cambiaron. Recargá la página antes de guardar.`
- Rol auxiliar: **403**, `Acceso denegado.`
- CSRF incorrecto: **403**, `Solicitud inválida.`
- Cada rechazo preservó todas las filas y los contadores AUTO_INCREMENT; no-op preservó versión, auditoría y contadores.
- `VacancyReservations`: lee 120 horas y promueve una oferta con vencimiento real `2030-01-06 00:00:00`. La oferta histórica conserva `2030-01-04 00:00:00` y deja de estar activa exactamente en ese instante, sin recomputarse a 120 horas.
- `LogAuditoria::history`: nuevo límite 5; siete registros repartidos 5/2 sin intersección.
- `AttendanceController::kitchen`: antes de 14:30 selecciona Manana; exactamente 14:30 selecciona Tarde; snapshot completo sin cambios. Sólo el render se captura; controlador y consulta de reporte son reales.
- POST real `/terminal`: **503**, no pasó la aserción de creación de un token nuevo. **No hay prueba de consumo exitoso de 60 días ni de preservación del token histórico mediante ese flujo.**

## Fallo y límite

stderr del runner:

```text
FAIL real kiosk enable creates one token; observed HTTP503
```

stdout final:

```text
PASS owned HTTP process stopped
PASS HTTP no application diagnostics
OWNED_PROCESS_STOPPED yes
LOG init.stdout captured_redacted
LOG init.stderr captured_redacted
LOG server.stdout captured_redacted
LOG server.stderr captured_redacted
LOG server.log captured_redacted
OWNED_CLEANUP yes
CHECKS: 21
FAILURES: 1
```

`HTTP_STDOUT` fue `""`; `HTTP_STDERR` capturado contenía inicio/conexiones/cierre del servidor PHP, sin diagnósticos de aplicación. La captura no bloqueante al terminar no garantiza capturar una última línea tardía; no se afirma una causa SQL observada. Indicio estático para revisión: `KioskTerminal::enable()` pasa `null` como `ip_origen` de auditoría y el esquema canónico declara esa columna NOT NULL. No se cambió ese contrato ni se relajó la tabla para fabricar un pase.

Teardown observado: proceso HTTP detenido; proceso MySQL detenido; fábrica informa eliminación completa de su árbol propio. La fábrica deliberadamente no imprime su ruta aleatoria. Ningún scratch externo creado por este runner. No se autoriza limpiar residuos previos.

Cobertura inicial parcial de consumidores: tres familias verificadas (vacantes, paginación de auditoría, corte comedor), kiosco intentado/fallido; alerta de seguros y modelo/timeout IA no ejecutados. No se afirma cobertura de seis consumidores ni de todos los dueños de paginación. Esa unidad inicial no autorizó cambios productivos; la continuación explícita se documenta a continuación.

## Continuación autorizada — corrección mínima de auditoría del kiosco

La autorización posterior habilitó una única corrección productiva de este defecto y un GREEN con timeout externo de 30 segundos. El fallo inicial anterior se conserva como evidencia RED del defecto (21 checks aprobados y una falla HTTP503); no se repitió para fabricar RED. Las nuevas aserciones reforzadas no tienen un RED independiente observado.

Contrato leído: `KioskController::manage()` redirige a `/fichaje`, `log_auditoria.ip_origen` es NOT NULL y `LogAuditoria::record()` usa `$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'`. `KioskTerminal::enable()` ahora usa esa misma semántica de IP, sin confiar en X-Forwarded-For. No se sustituyó la auditoría especializada por el helper de sesiones: actor, acción, entidad, ID y detalle siguen intactos; transacción y rollback no cambian. La fábrica NativeMysqlFactory (base e74d2d9, presupuesto de corrección 0) permanece sin cambios.

Única ejecución GREEN, foreground:

```text
php tests/settings-mysql-runtime.php
exit 0
CHECKS: 25
FAILURES: 0
```

El mismo POST público `/terminal`, enviando `X-Forwarded-For: 203.0.113.99`, comprobó:

- HTTP **303**, cuerpo exactamente vacío y Location exactamente `/fichaje`.
- Exactamente un dispositivo adicional del actor 1 y exactamente una auditoría adicional: actor 1, acción `Habilitar Terminal`, entidad `dispositivo_fichaje`, ID del dispositivo creado, detalle `Terminal habilitada.`, IP exactamente `127.0.0.1` (no el XFF falsificado).
- Cookie `SGIEL_KIOSK` emitida y vencimiento nuevo entre los límites de tiempo antes/después del POST más 60 días; fila histórica completa del dispositivo sin cambios.
- Los checks anteriores de configuración, rechazos sin mutación de filas/contadores, no-op, vacantes históricas/nuevas, paginación y corte de comedor siguieron pasando.

Teardown GREEN observado: `PASS owned HTTP process stopped`, `PASS HTTP no application diagnostics`, `HTTP_STDOUT ""`, `OWNED_PROCESS_STOPPED yes`, cinco logs `captured_redacted`, `OWNED_CLEANUP yes`. No quedó scratch creado por este runner; se preservaron procesos/residuos históricos. No hubo reintento, corrección del fixture ni ejecución de `tests/kiosk-terminal.php`.

S1-S3: evidencia acotada del consumidor kiosco y su auditoría; **no cierra M1 ni CU04 completo**. Cuatro familias consumidoras verificadas; seguros, modelo/timeout IA y todos los demás dueños de paginación siguen sin prueba. El fallback de IP ausente y el rollback ante fallo de auditoría no se ejercitaron de nuevo; rollback se preservó por inspección del diff. No hubo cambios de UI ni prueba manual, esquema, DB privada/live, SMTP, OTP, toggle backend o refactor compartido.

## Verificación independiente — mwkxp8d5-7o-cpr6

Evidencia comunicada por el padre, anexada sin ejecutar nuevos tests ni modificar fuentes:

```text
php tests/settings-mysql-runtime.php
exit 0
runner stderr: vacío
CHECKS: 25
FAILURES: 0
```

El verificador independiente confirmó configuración303, versión obsoleta409, rol/CSRF403 y snapshots/contadores sin cambios para esos rechazos; vacante nueva120h e histórica72h, paginación5, corte comedor14:30 y kiosco303 con IP del peer ignorando XFF, vencimiento60 días y dispositivo histórico sin cambios. Los logs de transporte HTTP sólo contienen actividad del servidor; proceso detenido y cleanup propio confirmados.

El primer intento de copia aislada falló al incluir storage protegido. La copia corregida excluyó storage y quedó probada; el fallo inicial de preparación no se oculta ni se atribuye al producto.

S3 permanece parcial: seguros e IA no probados. El fallback sin REMOTE_ADDR y el rollback ante fallo forzado de auditoría **no se ejecutaron en esta unidad**: sólo se preservaron estáticamente y siguen **sin verificar**, no son defectos confirmados. La observación de contadores intactos corresponde a los rechazos concretos probados; **no demuestra que MySQL revierta AUTO_INCREMENT en general ni ante un rollback de auditoría**. Este anexo documental no abre un nuevo ciclo de ejecución ni cierra M1/CU04 completo.
