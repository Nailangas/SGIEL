# Recuperación pública de contraseña — CU-03

Estado: implementación activada por el padre para la primera unidad de T1 (modelo y pruebas SQLite solamente); T1 sigue activa, no terminada. Esta actualización solo modifica el plan, no fuentes, ni acredita el cierre del módulo 1.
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
- T1a, unidad posterior dentro de T1, no activada: `database/migrations/026_password_recovery.sql`, `tests/password-recovery-mysql.php` y `database/schema.sql` (sincronización estructural). El número 026 queda propuesto para reserva, aún no confirmado por el par.
- Antes de activar T1a, el padre coordina con el par dueño del esquema la reserva de migración y la propiedad de `database/schema.sql`. La serie inspeccionada termina en 025; no presume ausencia de trabajo concurrente. Si hay colisión, el padre resuelve y actualiza estas rutas antes de autorizar edición, sin sobrescribir el trabajo del par. Esta dependencia no bloquea la primera unidad SQLite ni autoriza por sí sola T1a.

**T2 — interfaz pública, integración de correo y documentación**
- Nuevos: `controllers/PasswordRecoveryController.php`, `views/auth/password_recovery.php`, `views/auth/password_recovery_reset.php`, `tests/password-recovery-http.php`, `tests/fixtures/password-recovery-router.php`.
- Existentes: `config/routes.php`, `config/bootstrap.php`, `index.php`, `views/auth/login.php`, `config/mail.example.php`, `README.md`, `docs/manual-usuario.md`, `docs/implementation-ledger.md`, `docs/testing/inventario.md`.
- Rutas públicas propuestas: GET/POST `/recuperar-contrasena` y GET/POST `/restablecer-contrasena`. Son nombres técnicos propuestos, no citas de la fuente. Vincular la opción de login con el texto canónico de S1; conservar raíz y montaje en subdirectorio.
- Integrar el contrato público de configuración de correo con desactivación por defecto y precedencia documentada; no abrir ni modificar archivos privados, activar SMTP, instalar dependencias o enviar correo real.

**T3 — verificación independiente y evidencia**
- Evidencia y trazabilidad: `odd/tasks/password-recovery-cu03.md`, `docs/implementation-ledger.md`.
- Lectura de los cambios T1/T2 y contratos previos; cualquier corrección de fuentes exige una delegación acotada del padre, no amplía automáticamente esta superficie.

## Tasks

T1 | S1-S5 | writer | activa, no terminada | Primera unidad: solo modelo, esquema de fixture SQLite y pruebas focalizadas de dominio/persistencia; pruebas deterministas primero (RED observado y GREEN). T1a queda pendiente dentro de T1 para migración/esquema compartido y pruebas MySQL, exclusivamente tras coordinación y confirmación del padre con el par; 026 aún no confirmado. Cubrir identidad activa, vencimiento de 15 minutos y sus bordes, consumo único, mínimo 8/confirmación sin invalidación, cuotas cuenta/IP y reinicio de proceso, quinto fallo e invalidación, reemplazo solo con entrega exitosa, fallo de envío conservando el código anterior, rollback por auditoría y carreras de consumo/reenvío/cuota. Comprobar efectos públicos y ausencia de mutación indebida, además de contador permitido por la regla. No tocar usuarios reales. Primera unidad y T1a en commits separados y revisables; completar la unidad SQLite no marca T1 terminada ni acredita persistencia MySQL.

T2 | S1-S5 | writer | pendiente, depende de T1 incluida T1a | Conectar rutas, formularios, configuración pública y transporte existente; pruebas HTTP primero de mensajes exactos, métodos, CSRF, escape, redirecciones, no-store, ausencia de enumeración/secretos y recorrido solicitud→correo falso→cambio→login. Probar que válida/desconocida/inactiva/envío fallido/límite alcanzado producen la misma respuesta de solicitud, el aviso genérico exacto y el mismo formulario de cambio, sin redirecciones dependientes de cuenta ni fallo público distinto de correo. Actualizar ayuda/documentación e inventario. Preservar con pruebas login/logout, cambio forzado, regeneración de PIN y reset administrativo; si cambia código compartido, comprobar diferencialmente comandos/rutas hermanos tocados. Commit T2 separado y revisable.

T3 | S1-S5 | verificador independiente + padre | pendiente, depende de T1-T2 | Verificación independiente funcional y de seguridad: repetir pruebas focalizadas/HTTP y MySQL aislado, examinar carreras, cuotas durables, privacidad, hash y comparación, auditoría/rollback y regresiones de credenciales existentes. El padre fija los comandos exactos y herramientas disponibles antes de delegar; este plan no inventa resultados ni autoriza suites generales. El padre gestiona revisión nativa si corresponde, disposición de hallazgos y cierre. Evidencia en commit T3 separado y revisable; no declarar terminado el módulo 1 solo por completar este CU-03.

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

## Log

L1. Solicitud humana original, verbatim: "podes meterle nitro y terminar con el modulo 1?"
L2. Continuación humana previa, verbatim: "continua trabajando". Acepta la propuesta inmediatamente precedente según el contexto delegado; las tres frases de política recuperadas literalmente están en S5. No se fabrica una transcripción adicional de respuestas de privacidad: S3 conserva los textos exactos disponibles de la fuente.
L3. Preparación del plan: lectura de CU-03 canónico (líneas 685-699), estructura MVC, esquema con `token_recuperacion`/`expiracion_token` ya presentes, migraciones hasta 025, transporte de correo existente y pruebas de reset administrativo. La persistencia nueva debe aprovechar o migrar conscientemente esos campos, no crear un segundo estado activo incompatible. Sin implementación, pruebas, acceso a configuración privada ni SMTP. Archivos no relacionados preexistentes se preservan.
L4. Continuaciones humanas posteriores, verbatim y en orden: "continua trabajando todo lo q puedas"; "continua".
L5. Activación y decisión del padre: T1 activa únicamente para modelo + pruebas/fixture SQLite, sin migración ni esquema compartido. T1a es continuación posterior de T1, no tarea superior nueva ni trabajo terminado; reserva 026 pendiente de confirmación con el par. El padre reconcilia técnicamente la privacidad aceptada con CU-03: respuesta uniforme y mismo formulario de cambio para válida, desconocida, inactiva, fallo de envío y límite alcanzado; aviso genérico exacto, sin redirecciones según cuenta ni texto público distinto de fallo de correo. Esta es una decisión explícita del padre, no una nueva cita humana. En esta actualización solo se edita el plan; no se ejecutan tests ni se escriben fuentes.
