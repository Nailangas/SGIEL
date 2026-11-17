# Recuperación pública de contraseña — CU-03

Estado vigente2026-11-17: S1–S5 implementadas/verificadas independientemente offline: SQLite53, MySQL41 con026 y HTTP73 (nueve diferenciales incluidos). Commits reales: dominio `ef9c098`, factory `e74d2d9`, persistencia/026 `940fe3b`, web `c476c56`. T1/T1a/T2 implementadas; T3 funcional MET en esos alcances, no aceptación operativa. Sincronización de esquema reservada M4, SMTP real y despliegue pendientes;026 no aplicada live por estas unidades. [Handoff M1](../../docs/evidencias/cierre-tecnico-modulo-1.md): OPEN/parcial. Los pendientes históricos inferiores no revierten este estado.
Fuente canónica: `docs/project-specification.md:685-699` (CU-03). Alcance: recuperación propia de contraseña web; preservar la regeneración administrativa de PIN y el restablecimiento administrativo de cuenta existentes.
Riesgo: ítem 2 (credenciales, recuperación y controles de acceso). Cada tarea será una unidad con commit separado y revisable; el padre coordina ejecución, revisión y acciones Git terminales. Sin publicación, despliegue ni envío SMTP real; sin lectura de configuración privada, credenciales o datos personales reales.

## Specs

S1. Entrada e identidad — citas canónicas exactas:
> El usuario o voluntario debe encontrarse registrado y activo en la base de datos.  El servicio de generación de tokens debe estar operativo.
> El usuario selecciona la opción "Olvidé mi contraseña" en la pantalla de inicio de sesión.
> El sistema solicita ingresar el número de DNI y el correo electrónico registrado en la plataforma.
> El usuario ingresa su DNI y correo electrónico, y presiona el botón "Solicitar Código".

Aplicar a las cuentas web de Directora/Auxiliar de Sala descritas por CU-03, reutilizando el mapeo de roles vigente. No convertir el PIN de fichaje en credencial web ni crear cuentas por recuperar.

S2. Emisión, vigencia y consumo — citas canónicas exactas:
> El sistema valida la existencia de la cuenta activa, genera un token de seguridad con validez de 15 minutos, despacha el código por correo electrónico y despliega el formulario de cambio de clave.
> El usuario ingresa el código de verificación recibido e introduce la nueva contraseña junto con su confirmación.
> El sistema valida la coincidencia de ambas contraseñas y verifica que cumplan los requisitos de longitud y seguridad.
> El usuario presiona el botón "Actualizar Contraseña".
> El sistema comprueba la vigencia del token, actualiza el hash de la contraseña en la base de datos, invalida el token, registra el evento en LogAuditoria y redirige a la pantalla de "Iniciar sesión".
> Se registra la operación de forma inmutable en LogAuditoria.

Consumo de un solo uso: actualización, invalidación y auditoría en una transacción; un fallo de auditoría no puede dejar una contraseña cambiada sin registro. Revalidar elegibilidad al consumir; no iniciar sesión automáticamente. Preservar la revocación de sesiones por cambio del hash ya existente.

S3. Privacidad y errores — citas canónicas exactas:
> Si los datos coinciden con una cuenta activa, recibirá un código en su correo
> No se genera token ni se envía correo, retornando al inicio de sesión.
> El código ingresado es inválido o ha expirado
> Las contraseñas no coinciden
> Mínimo 8 caracteres

Reconciliación técnica explícita del padre con la política de privacidad aceptada (no es una nueva cita humana): la solicitud tendrá respuesta uniforme y el mismo formulario de cambio para cuenta válida, desconocida, inactiva, envío fallido o límite alcanzado; sin redirecciones dependientes de elegibilidad. En todos esos casos conservar exactamente el aviso "Si los datos coinciden con una cuenta activa, recibirá un código en su correo". Esta decisión prevalece sobre el retorno observable al login de la alternativa canónica; para cuenta desconocida/inactiva se conserva la ausencia de generación y envío. El código incorrecto o vencido ofrece solicitar otro. Confirmación distinta o longitud inferior a 8 muestran el motivo y permiten corregir sin invalidar el token. No revelar existencia, estado, correo registrado ni motivos internos de elegibilidad; no inventar textos de producto adicionales ni complejidad no especificada.

S4. Fallo de entrega — citas canónicas exactas:
> No se pudo enviar el correo de recuperación. Intente nuevamente más tarde
> Revierte la generación del token y finaliza el caso de uso.

Un envío fallido no publica un token nuevo ni destruye el anterior todavía válido. Capturar fallos mediante el contrato saneado de `MailTransport`; no propagar mensajes del proveedor ni cuerpos de correo. El texto canónico de fallo se retiene arriba como evidencia, pero no se expone como respuesta pública distinta: por decisión técnica del padre se aplica la respuesta uniforme y el mismo formulario de S3, evitando enumeración por fallos de correo.

S5. Política adicional aceptada en la continuación humana — citas exactas de la propuesta inmediatamente precedente aceptada:
> 3 solicitudes cada 15 minutos por cuenta y por IP.
> 5 intentos por código; después se invalida.
> Un código nuevo reemplaza al anterior solo si el envío resulta exitoso.

No son citas de la especificación canónica. Ambos límites de solicitudes se aplican, no uno u otro; un cambio de sesión o proceso no los reinicia. Las validaciones de contraseña de S3 no deben confundirse con un intento fallido de código. El bloqueo conserva la privacidad, sin confirmar que exista una cuenta.

## Decisiones técnicas necesarias (no nuevas reglas de producto)

- Generación criptográfica con CSPRNG; guardar únicamente un hash/verificador del código, nunca el código recuperable. Comparación del verificador en tiempo constante. Longitud/formato y representación de ventanas se documentarán como decisiones técnicas, sin atribuirlas al usuario o al CU-03.
- Persistencia durable y actualización atómica de cuotas, intentos, vencimiento y consumo. Pruebas con reloj controlable y conexiones independientes para los límites y carreras. IP de origen confiable: reutilizar la procedencia del servidor, sin confiar libremente en cabeceras del cliente.
- Separar la preparación del envío de la activación del nuevo código; demostrar que un fallo preserva el anterior y que concurrencia/reenvíos no permiten doble consumo o reemplazo por un envío fallido. No prometer atomicidad distribuida con SMTP.
- Reutilizar `Dni`, el vínculo `personal_voluntario.id_usuario`/`usuario.email`, las convenciones PDO/transaccionales y `LogAuditoria::record`; verificar sus invariantes antes de extenderlos. No duplicar escritores de auditoría ni cambiar sus garantías compartidas.
- Reutilizar `MailTransport::send` y su configuración deshabilitada por defecto, sin otra biblioteca de correo ni mutación de dependencias. Las pruebas usan transporte falso y datos sintéticos.
- Reutilizar CSRF, escape y rutas por método; formularios públicos sin autorización de sesión, sin códigos en URL y sin cachear secretos. No registrar DNI, correo, códigos, contraseñas ni excepciones crudas del proveedor. Distinguir datos personales de entrada de los identificadores técnicos requeridos por la auditoría existente; no ampliar sus detalles con PII.
- El manejador global de `index.php` hoy registra mensajes de excepciones: la integración debe impedir que errores de recuperación filtren datos a ese camino, sin aprovechar esta tarea para refactorizar errores ajenos.

## Superficies propuestas para la implementación posterior

Estas rutas se derivan de la estructura inspeccionada; no son permiso de edición en esta tarea de planificación.

**T1 — dominio, persistencia y pruebas focalizadas (activa, dividida en unidades)**
- Primera unidad activa, únicamente nuevos: `models/PasswordRecovery.php`, `tests/password-recovery.php`, `tests/fixtures/password-recovery-schema.sql`. Dominio y persistencia mediante esquema SQLite sintético de fixture; sin editar migraciones ni esquema compartido.
- Reutilización de lectura/contratos, sin cambio previsto: `models/Dni.php`, `models/Usuario.php`, `models/LogAuditoria.php`, `services/MailTransport.php`.
- T1a dentro de T1: `database/migrations/026_password_recovery.sql` y `tests/password-recovery-mysql.php` implementados y verificados sobre MySQL descartable. Reserva 026 confirmada por el padre con el par; `database/schema.sql` sigue reservado a M4 para sincronización estructural pendiente.
- La propuesta inicial reservaba coordinación previa al activar T1a; esa coordinación y activación ya fueron comunicadas por el padre. No autoriza a este writer a modificar el esquema compartido ni a aplicar migraciones a una base viva.

**T2 — interfaz pública, integración de correo y documentación**
- Nuevos: `controllers/PasswordRecoveryController.php`, `views/auth/password_recovery.php`, `views/auth/password_recovery_reset.php`, `tests/password-recovery-http.php`, `tests/fixtures/password-recovery-router.php`.
- Existentes: `config/routes.php`, `config/bootstrap.php`, `index.php`, `views/auth/login.php`, `config/mail.example.php`, `README.md`, `docs/manual-usuario.md`, `docs/implementation-ledger.md`, `docs/testing/inventario.md`.
- Rutas públicas propuestas: GET/POST `/recuperar-contrasena` y GET/POST `/restablecer-contrasena`. Son nombres técnicos propuestos, no citas de la fuente. Vincular la opción de login con el texto canónico de S1; conservar raíz y montaje en subdirectorio.
- Integrar el contrato público de configuración de correo con desactivación por defecto y precedencia documentada; no abrir ni modificar archivos privados, activar SMTP, instalar dependencias o enviar correo real.

**T3 — verificación independiente y evidencia**
- Evidencia y trazabilidad: `odd/tasks/password-recovery-cu03.md`, `docs/implementation-ledger.md`.
- Lectura de los cambios T1/T2 y contratos previos; cualquier corrección de fuentes exige una delegación acotada del padre, no amplía automáticamente esta superficie.

## Tasks

T1 | S1-S5 | writer | modelo/persistencia y026 verificados en `ef9c098`/`940fe3b`; sincronización M4 pendiente | Evidencia independiente SQLite 53 y MySQL 8.4.3 con migración real 026, 41 checks; S1-S5 MET únicamente en modelo/persistencia. RED SQLite observado; RED conductual MySQL no establecido, según historia conservada. Cubrir identidad activa, vencimiento de 15 minutos y sus bordes, consumo único, mínimo 8/confirmación sin invalidación, cuotas cuenta/IP y reinicio de proceso, quinto fallo e invalidación, reemplazo solo con entrega exitosa, fallo de envío conservando el código anterior, rollback por auditoría y carreras de consumo/reenvío/cuota. Comprobar efectos públicos y ausencia de mutación indebida, además de contador permitido por la regla. No tocar usuarios reales. Primera unidad y T1a en commits separados y revisables; la verificación actual de modelo y migración no cierra T1 mientras falten sincronización de esquema y disposición del padre, ni acredita T2/HTTP.

T2 | S1-S5 | writer | implementado en `c476c56`; independiente HTTP offline73, incluido diferencial autenticado de hermanos; operación pendiente | Conectar rutas, formularios, configuración pública y transporte existente; pruebas HTTP primero de mensajes exactos, métodos, CSRF, escape, redirecciones, no-store, ausencia de enumeración/secretos y recorrido solicitud→correo falso→cambio→login. Probar que válida/desconocida/inactiva/envío fallido/límite alcanzado producen la misma respuesta de solicitud, el aviso genérico exacto y el mismo formulario de cambio, sin redirecciones dependientes de cuenta ni fallo público distinto de correo. Actualizar ayuda/documentación e inventario. Preservar con pruebas login/logout, cambio forzado, regeneración de PIN y reset administrativo; si cambia código compartido, comprobar diferencialmente comandos/rutas hermanos tocados. Commit T2 separado y revisable.

T3 | S1-S5 | verificador independiente + padre | funcional MET offline53/41/73 según evidencia posterior; disposición/operación pendientes, sin sumar cobertura | Verificación independiente funcional y de seguridad: repetir pruebas focalizadas/HTTP y MySQL aislado, examinar carreras, cuotas durables, privacidad, hash y comparación, auditoría/rollback y regresiones de credenciales existentes. El padre fija los comandos exactos y herramientas disponibles antes de delegar; este plan no inventa resultados ni autoriza suites generales. El padre gestiona revisión nativa si corresponde, disposición de hallazgos y cierre. Evidencia en commit T3 separado y revisable; no declarar terminado el módulo 1 solo por completar este CU-03.

## Límites y puntos de integración

- No despliegue ni migración en la base real; SQL y pruebas sobre estado sintético aislado. No lectura de archivos privados ni configuración de SMTP real.
- Reconciliación de navegación resuelta por el padre: prevalece la política de privacidad aceptada mediante respuesta uniforme y mismo formulario para válida/desconocida/inactiva/envío fallido/límite alcanzado. Se conservan las citas canónicas como evidencia, pero no sus diferencias públicas de navegación o fallo de correo que enumeran cuentas. La decisión está explicitada en S3-S4; su cumplimiento sigue pendiente de pruebas, no se presume por actualizar el plan.
- El mínimo documentado es 8 caracteres; no hay alfabeto, longitud de código ni reglas adicionales de complejidad aprobadas. Elegir mecanismos técnicos compatibles con hashing seguro no habilita nuevas restricciones de producto sin evidencia.
- La primera unidad T1 ahora tiene evidencia SQLite abajo; no acredita MySQL, integración HTTP/correo ni cierre de T1. No se ejecutan suites genéricas ni se modifica código compartido.

## Evidencia de la primera unidad T1 (S1-S5)

- Implementados `models/PasswordRecovery.php`, `tests/password-recovery.php` y `tests/fixtures/password-recovery-schema.sql`; T1 permanece activa y T1a/MySQL pendiente, sin reservar migración ni tocar esquema compartido.
- Decisiones técnicas: código CSPRNG de 32 bytes en hexadecimal (256 bits), verificador SHA-256 y comparación constante; columnas existentes `usuario.token_recuperacion`/`expiracion_token` como único estado activo. Tablas auxiliares de revisión/intentos/snapshot y solicitudes durables; ventana deslizante `(ahora-900, ahora]`, tres admisiones por DNI normalizado e IP independientemente, incluso solicitudes inválidas. Sin limpieza automática del historial en esta unidad.
- Se reutilizan `Dni::valid/validate` (no se encontró `normalizeDni` en modelos/controladores/configuración), `Usuario::byId` para mapeo vigente y `LogAuditoria::record` dentro de la transacción. Credencial idéntica permite nuevo hash con sal y conserva revocación por binding del hash. Sin fuentes compartidas modificadas.
- API: `request(dni,email,ip): string`; `consume(['dni'=>dni,'email'=>email],code,password,confirmation): string`, éxito de consumo `''`. Constructor `(PDO, clock|null, send)`, callback `send(recipient,code): void` que lanza excepción ante fallo, compatible con adaptar posteriormente `MailTransport::send`; ningún SMTP real. El integrador debe suministrar IP confiable del servidor. Solo SQLite aceptado hasta T1a.
- Envío fuera de transacción; candidato en memoria y activación condicionada a revisión monotónica, cuenta elegible y snapshot de hash. Un correo puede entregarse sin activarse si pierde la revisión: no hay promesa de atomicidad distribuida. Un envío fallido mantiene el código activo anterior.
- RED observado: `php -d max_execution_time=30 tests/password-recovery.php`, salida 255 por modelo todavía inexistente (`Failed opening required .../models/PasswordRecovery.php`). Pruebas escritas antes del modelo. La primera ejecución tras implementar falló 255 en `FAIL attempt effects 1`; se corrigió captura del reloj de prueba por referencia y teardown de referencias PDO. Luego GREEN: salida 0, `PASS 45 checks`.
- Ampliación de evidencia de carreras con procesos independientes: ejecución falló 255 en `FAIL concurrent account quota atomic` por índice posicional supuesto de fila auxiliar (warnings de índice 6 inexistente); se corrigió la aserción seleccionando el usuario 7. Ejecución posterior: salida 0, `PASS 53 checks`, sin warnings. Se usaron dos correcciones acotadas en total; ninguna suite genérica.
- Las 53 comprobaciones incluyen mensajes exactos, snapshots públicos SQL de fixture, efectos de auditoría y rollback, límites con nuevas conexiones/procesos, límite de expiración, cinco fallos, validación de contraseña sin consumo, reset administrativo, rol vigente, mismo password/sesiones, envío fallido y revisión de reenvío; procesos concurrentes para consumo único y cuotas de cuenta/IP. Preservación de contratos existentes mediante lectura estática, sin pruebas genéricas ni diferencial porque no se cambió código compartido.
- Limitaciones: falta probar MySQL/locking real y esquema productivo (T1a), wiring MailTransport y HTTP/UI (T2), revisión independiente (T3). Las pruebas no acreditan inmutabilidad del esquema productivo de auditoría. Un primer teardown fallido dejó scratch `C:/Users/naila/AppData/Local/Temp/gpCDgHwN/gawTFCAi/sgiel-recovery-939c7d0680b8`; el padre debe retirarlo; los siguientes teardown finalizaron sin warnings.

## Evidencia independiente posterior — slice SQLite

- Según la evidencia comunicada por el padre, la verificación independiente `mwkoclzv-6z-xefv` preparó un slice mínimo de seis archivos en 283 ms (exit 0) y ejecutó la prueba en 2316 ms (exit 0), stdout `PASS 53 checks`, stderr vacío. El padre confirmó asimismo 53 PASS. Esta actualización documental no vuelve a ejecutar runtime ni cambia fuentes/pruebas.
- Dictamen comunicado: S1-S5 MET **solo en el alcance de dominio SQLite**. Las 53 comprobaciones cubren identidad/roles/actividad, aviso uniforme y mensajes exactos, verificador sin código persistido, validación sin consumo, expiración de 15 minutos y bordes, cinco fallos, cuotas deslizantes cuenta/IP entre procesos, consumo único y carreras, auditoría/rollback, snapshot ante reset administrativo, semántica de misma credencial y envío/reenvío con revisión. Detalle y procedencia: `docs/evidencias/password-recovery-cu03.md`.
- No hay vinculación Git inmutable de la evidencia a un commit/candidato. El intento anterior con tar del proyecto completo y `env -i`, timeout de 30 segundos sin resultado de prueba, se conserva como historia; su mecanismo raíz sigue desconocido. El éxito del slice no lo borra ni diagnostica.
- T1 sigue activa; T1a/MySQL y T2/web permanecen pendientes. Esta evidencia acotada no cierra T3 ni el módulo 1; tampoco acredita inmutabilidad productiva de auditoría, SMTP real o locking MySQL.

## T1a acotada — modelo y fixture MySQL (sin cierre)

- S1-S5: se añade soporte de modelo MySQL/SQLite, sin migración ni edición de esquema canónico. MySQL usa transacciones READ COMMITTED, mutex durables de cuotas con claves hash y orden cuenta→IP→usuario→personal→estado; consumo/activación no adquieren mutex de cuotas. Se reutilizan Usuario y LogAuditoria. DATETIME se escribe y analiza explícitamente en UTC; lectura admite también epoch INTEGER SQLite.
- Nuevos `tests/password-recovery-mysql.php` y fixture estructural `tests/fixtures/password-recovery-mysql.sql`; FK auxiliar `INT` idéntico a usuario. Pruebas escritas antes del modelo: interfaz pública con transporte falso, expiración 899/900, fallo de envío, rollback de auditoría y procesos independientes para consumo, intentos y cuotas de cuenta/IP desconocida. No acreditadas todavía en MySQL.
- Excepción humana aprobada: exclusivamente runtime creado/limpiado por NativeMysqlFactory bajo `storage/seed-native-<24 hex>/`; no configuración privada ni base viva. Sin herramienta background disponible, se usó fallback foreground de 30 segundos.
- RED intentado una vez: `php -d max_execution_time=30 tests/password-recovery-mysql.php` (timeout externo 30), exit 255: `native_process_identity` en `lib/Seed/NativeMysqlFactory.php:21`, llamado desde línea 61. Falló antes de la callback/modelo: no es RED conductual por rechazo del driver. No hubo retry ni GREEN MySQL, ni correcciones del factory fuera de alcance.
- Runtime informó `OWNED_PROCESS_STOPPED yes`, `SHUTDOWN_SQL unavailable` y `OWNED_CLEANUP yes`, pero emitió warnings de archivos bloqueados y directorios no vacíos. Residuo potencial: `storage/seed-native-a7a4755c6154e0fb1fa678e6/`; el padre debe verificar proceso y limpieza usando la autoridad del factory, sin inferir limpieza del mensaje final.
- Preservación después del cambio de modelo: `php -d max_execution_time=30 tests/password-recovery.php` (timeout externo 30), exit 0, `PASS 53 checks`. Sin suite genérica ni SMTP real. SQLite fixture no necesitó mutex por reserva global del escritor.
- T1/T1a continúan pendientes: no prueba nativa GREEN ni revisión independiente de este candidato, migración/esquema aún sujetos al par. No cierre de módulo. Continuación propuesta al padre: diagnóstico acotado del factory por su dueño, luego autorización explícita de ejecución MySQL RED/GREEN con límite temporal compatible; la evidencia actual no sustituye esa ejecución.

## Diagnóstico acotado posterior del factory (parcial)

- Evidencia en `docs/evidencias/native-mysql-factory-cu03.md`. Guardas públicas antes/después: exit 0, `PASS 25 checks`. Prueba nueva por API pública del factory: exit 1 antes de callback; PID retenido 30824 frente a archivo PID válido 6176, owner/raíz correctos. No fue un archivo vacío; launcher/subproceso sigue siendo inferencia, no causa demostrada.
- Diagnóstico saneado y una corrección conservadora: identidad no demostrada impide afirmar parada/limpiar; owner se conserva hasta remover los demás archivos y se comprueba cada operación. No se acepta PID distinto ni se mata fuera del handle retenido. Sin GREEN nativo; no se vuelve a arrancar por riesgo de otro proceso no retenido. S1-S5 siguen pendientes de MySQL; no se ejecutaron pruebas CU-03.
- El diagnóstico original dejó nuevo residuo `storage/seed-native-54b17e2cb6d5962e513995f3/` y posible proceso 6176 no verificado; el cleanup previo borró owner prematuramente. No se tocó nuevamente ni se borró el histórico `storage/seed-native-a7a4755c6154e0fb1fa678e6/`. Continuación requiere autorización del padre; no constituye permiso para matar procesos o borrar residuos.

## Continuación estática del diagnóstico del factory

- Original y actual ya usan argv array directamente en `proc_open` con `bypass_shell=true`; no hay string/cmd wrapper ni flags daemon/service en la construcción inspeccionada. No se aplicó corrección de lanzamiento: la hipótesis autorizada no quedó demostrada y no se consumió la corrección adicional.
- Consulta PowerShell de solo PID/nombre/padre, exit 0: `PID 6176 exists=1 name=mysqld.exe parent_pid=30824`; `PID 30824 exists=0`. No demuestra identidad completa, pero impide considerar segura otra instancia. Sin CommandLine, logs, datos, kills ni limpieza de residuos.
- Guardas públicas una vez en esta continuación: exit 0, `PASS 25 checks`, stderr vacío. Prueba nativa no disponible bajo las condiciones autorizadas; no se inició factory/probe ni CU-03. Evidencia/comandos exactos en `docs/evidencias/native-mysql-factory-cu03.md`. Se requiere decisión del padre para cerrar parcial o autorizar investigación documental pública del contrato de supervisión Windows antes de cualquier nuevo arranque; sin permisos ni presupuesto adicionales implícitos.

## Corrección final del factory autorizada — GREEN acotado

- El padre aportó manual MySQL 8.4 `restart.html` y fuente exacta `mysql-8.4.3/sql/restart_monitor_win.cc`: monitor Windows crea proceso servidor; `--no-monitor` suprime fork y RESTART. Se añadió exclusivamente al argv de servidor Windows disposable mediante helper que reutiliza `command()`; init/no Windows preservados, sin aceptar PID hijo ni debilitar guards. Una corrección lógica final; presupuesto restante **0**.
- RED de construcción pública: guardas exit 1, stderr `FAIL native_guards after 14 checks`. Tras implementación: exit 0, stdout `PASS 28 checks`, stderr vacío (25 previas + tres aserciones argv Windows/no Windows/default OS).
- Una sola ejecución de `php -d max_execution_time=30 tests/native-mysql-factory-identity.php`, foreground externo <=30 s: exit 0, stderr vacío; `OWNED_IDENTITY yes`, `CALLBACK_IDENTITY yes`, `OWNED_PROCESS_STOPPED yes`, `OWNED_CLEANUP yes`, `PASS native_factory_identity`. Sin warnings/retry/background. Limpieza nueva comprueba remociones antes de afirmar éxito. Salida completa y referencias en `docs/evidencias/native-mysql-factory-cu03.md`.
- Procesos/residuos anteriores intactos, sin kills ni limpieza histórica; adaptación CU-03 preservada. No se ejecutaron pruebas CU-03: S1-S5 MySQL requieren prueba fresca separada, y esta corrección no cierra T1/T1a/T3 ni módulo 1. Revisión y acciones Git siguen siendo del padre.

## T1a — continuación autorizada con migración 026

- El padre comunicó reparación del factory en `e74d2d9` y reserva de 026 confirmada con el par. Nueva ejecución inicial autorizada: `php -d max_execution_time=30 tests/password-recovery-mysql.php`, foreground timeout 30, exit 0, `PASS MYSQL 41 checks`, `OWNED_IDENTITY yes`, `OWNED_PROCESS_STOPPED yes`, `OWNED_CLEANUP yes`, sin warnings. Ese éxito usaba aún la copia del fixture; no se repitió solo por el handoff.
- Tras autorización explícita de superficie se creó `database/migrations/026_password_recovery.sql`: únicamente tres tablas auxiliares aditivas, sin semillas, FK INT a usuario. La prueba ahora aplica ese artefacto directamente en el servidor descartable del factory. `database/schema.sql` permanece sin cambios por propiedad del par M4. El fixture estructural previo se conserva, pero ya no es la fuente SQL ejecutada por la prueba.
- Prueba del artefacto: `php -d max_execution_time=30 tests/password-recovery-mysql.php`, foreground timeout 30, exit 0; `MYSQL_VERSION 8.4.3`, `PASS MYSQL 41 checks`, identidad/stop/cleanup `yes`, sin warnings. Preservación final: `php -d max_execution_time=30 tests/password-recovery.php`, foreground timeout 30, exit 0, `PASS 53 checks`.
- Conteo MySQL 41 incluye aserciones por fila de mutex hash; no son 41 escenarios independientes. Cubre S1-S5 en esta unidad de modelo/persistencia con pruebas públicas, entrega falsa, DATETIME UTC con zonas PHP/MySQL distintas, bordes 899/900, rollback, consumo único, cinco intentos y cuotas concurrentes. La ejecución inicial histórica no estableció RED conductual; se reconoce esa falta y no se atribuye al éxito posterior. Cero correcciones modelo/test por fallo conductual en esta continuación; cero ediciones del factory.
- Sin migración aplicada a base viva, SMTP, configuración privada, stage ni commit. Residuos históricos permanecieron intactos. La unidad implementada tiene autoverificación, no revisión nativa independiente de este candidato ni commit; T1/T1a y cierre del módulo siguen pendientes de disposición del padre, sincronización del esquema por su dueño y revisión independiente. T2/HTTP pendiente. El presupuesto de la unidad permanece por debajo de 400 líneas añadidas; no se omiten comprobaciones para reducirlo.

## Verificación independiente T1/T1a — evidencia comunicada

- Verificador `mwkw7lwg-7e-c71z`: preparación sobre base `e74d2d9` **más archivos explícitos del candidato actual**. No se afirma que HEAD/base por sí solo contenga los cambios aún sin commit ni se inventa vinculación Git inmutable del candidato.
- Resultado comunicado por el padre: `php -d max_execution_time=30 tests/password-recovery-mysql.php`, exit 0, MySQL 8.4.3, `PASS MYSQL 41 checks`, aplicando la migración real `database/migrations/026_password_recovery.sql`; `OWNED_IDENTITY yes`, `OWNED_PROCESS_STOPPED yes`, `OWNED_CLEANUP yes`, stderr vacío. SQLite: `php -d max_execution_time=30 tests/password-recovery.php`, exit 0, `PASS 53 checks`.
- Dictamen comunicado: **S1-S5 MET solo para modelo/persistencia**. T1/T1a tienen modelo y migración verificados; sincronización de `database/schema.sql` pendiente de M4 y disposición/commit pendientes del padre. T2/HTTP sigue pendiente; no cierre completo de T3 ni módulo 1. Esta edición documental no ejecuta pruebas, crea runtime ni limpia residuos; conserva la historia de fallos y la falta de RED conductual MySQL.

## T2 — integración pública acotada

Implementados controlador/formularios, enlace canónico de login, rutas públicas GET/POST, fábrica explícita PDO/MailTransport/reloj y configuración privada solo cargada por runtime con envío deshabilitado por defecto. S1-S5 cubiertos por 64 checks HTTP offline mediante dispatcher real, MailTransport falso y SQLite sintético. RED observado por ruta ausente; un fallo posterior no-store de login motivó desactivar el limitador de caché de sesión, sin cambiar política auth. GREEN final `php -d max_execution_time=30 tests/password-recovery-http.php`, exit 0, `PASS HTTP 64 checks`, foreground <=30 segundos. Evidencia detallada y límites en `docs/evidencias/password-recovery-cu03.md`.

Manual ampliado sin reemplazar su prefijo. Fuentes auth/PIN/reset y rutas hermanas preservadas por snapshot estático contra 940fe3b; continuación autenticada ejecutó nueve comparaciones HTTP anterior/actual (login GET/POST, cambio obligatorio GET/POST, PIN GET/POST, reset administrativo GET/POST y logout POST), incluyendo cabeceras/cuerpo/sesión/filas/auditoría normalizados únicamente por entropía y cambios solicitados. Recheck exit 0, PASS HTTP 73 checks, sin warnings, <=30 segundos. Una corrección final de fixture solucionó bootstrap duplicado y retención de PDO; presupuesto total de correcciones agotado. Evidencia y scratch pendiente de limpieza documentados en el archivo de evidencia. No se acredita aceptación en navegador, SMTP, revisión T3 ni cierre del módulo. Sin esquema M4, configuración privada, base real ni acciones Git terminales. Slice por debajo de ~400 líneas authored. Helper HTTP con fallback local compatible con PHP 8.2 sin referencia directa deprecada; ejecución en PHP 8.2 no acreditada.

## Verificación independiente HTTP y estado actualizado

Evidencia comunicada por el padre del verificador `mwkwx25x-7i-sexp`: exit 0, stderr vacío, **PASS HTTP 73 checks** en **PHP 8.5.12**, desglosados en 64 HTTP + nueve diferenciales autenticados contra baseline `940fe3b`. Inspección estática sin defectos bloqueantes comunicados. La primera preparación omitió vistas; la segunda copia incluyó las vistas requeridas y permitió la verificación. Se conserva ese intento como historia de preparación, sin imputarlo a un defecto funcional ni omitirlo por el resultado exitoso. No se acredita ejecución en PHP 8.2.

Estado vigente, que actualiza los pendientes históricos anteriores: **T2 verificado offline para S1-S5**; **T3 funcional MET en los alcances de modelo/persistencia SQLite/MySQL + HTTP offline**, combinando esta verificación con la evidencia independiente de T1/T1a ya registrada. No acredita SMTP real, configuración privada, base/despliegue vivo ni aceptación en navegador. M1 **no cerrado**: otros casos, incluido CU-04, y aceptación de despliegue siguen pendientes; disposición/revisión y acciones Git corresponden al padre. El presupuesto de correcciones del autor permanece en **0**. Esta continuación solo añade documentación: sin fuentes, tests, runtime, limpieza ni stage/commit. Detalle en `docs/evidencias/password-recovery-cu03.md`.

## Log

L7. Corte documental2026-11-17: hashes comprobados en Git; CU03 Parcial implementado/verificado offline, no Pendiente ni Completado desplegado. CU04 `8d514d8` independiente25 y acceso `49c3ceb` independiente135 preservados; actor CU56 independiente43 resuelto, sin concurrencia completa. SMTP, esquema M4 y operación siguen pendientes; no tests/runtime/revisión nueva ni edición del manual. Historia y residuos conservados.

L1. Solicitud humana original, verbatim: "podes meterle nitro y terminar con el modulo 1?"
L2. Continuación humana previa, verbatim: "continua trabajando". Acepta la propuesta inmediatamente precedente según el contexto delegado; las tres frases de política recuperadas literalmente están en S5. No se fabrica una transcripción adicional de respuestas de privacidad: S3 conserva los textos exactos disponibles de la fuente.
L3. Preparación del plan: lectura de CU-03 canónico (líneas 685-699), estructura MVC, esquema con `token_recuperacion`/`expiracion_token` ya presentes, migraciones hasta 025, transporte de correo existente y pruebas de reset administrativo. La persistencia nueva debe aprovechar o migrar conscientemente esos campos, no crear un segundo estado activo incompatible. Sin implementación, pruebas, acceso a configuración privada ni SMTP. Archivos no relacionados preexistentes se preservan.
L4. Continuaciones humanas posteriores, verbatim y en orden: "continua trabajando todo lo q puedas"; "continua".
L5. Activación y decisión del padre: T1 activa únicamente para modelo + pruebas/fixture SQLite, sin migración ni esquema compartido. T1a es continuación posterior de T1, no tarea superior nueva ni trabajo terminado; reserva 026 pendiente de confirmación con el par. El padre reconcilia técnicamente la privacidad aceptada con CU-03: respuesta uniforme y mismo formulario de cambio para válida, desconocida, inactiva, fallo de envío y límite alcanzado; aviso genérico exacto, sin redirecciones según cuenta ni texto público distinto de fallo de correo. Esta es una decisión explícita del padre, no una nueva cita humana. En esta actualización solo se edita el plan; no se ejecutan tests ni se escriben fuentes.
L6. Continuación humana actual, verbatim: "continua hasta terminar con el Modulo, tienes mi autorizacion para lo que necesites, ya que te estoy leyendo". Se registra como autorización de continuidad del trabajo, no como permiso inferido para acceder a credenciales, configuración privada, SMTP real o desplegar sobre datos vivos; tampoco declara cerrado M1.
