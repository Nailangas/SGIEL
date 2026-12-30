# Correo para fichaje y recuperación

## Procedimiento vigente

1. El responsable prepara fuera del proyecto y del acceso público un archivo privado, por ejemplo `C:/laragon/etc/sgiel/mail.php`, con las claves de `config/mail.example.php`. No sobrescriba secretos existentes ni comparta credenciales; use valores propios autorizados, nunca ejemplos reales en Git o comandos.
2. Configure SMTP de producción habilitado, `local => false`, autenticación y STARTTLS en 587 o SMTPS en 465, según el proveedor. La plantilla pública no se carga automáticamente. Apache debe poder leer el archivo privado sin ampliar permisos indiscriminadamente.
3. Para localizarlo independientemente del perfil, el responsable prepara `config/mail-path.php` (ignorado por Git), que devuelve únicamente la ruta absoluta al archivo externo, por ejemplo `<?php return 'C:/laragon/etc/sgiel/mail.php';`. El puntero no contiene credenciales; no lo fuerce a Git. También puede establecer `SGIEL_MAIL_CONFIG_FILE` absoluto.
4. En la terminal autorizada se solicita por DNI un PIN temporal enviado al correo registrado y se ingresan DNI y PIN en esa misma terminal. El flujo nuevo no utiliza QR ni fichaje desde el móvil. Recuperación de contraseña comparte el resolvedor pero mantiene sus mensajes y transporte propios.
5. Los destinatarios cuyo dominio termina en `.local`, sin distinguir mayúsculas, usan exclusivamente el transporte local configurado en `config/mail.local.php`: `local => true`, `127.0.0.1:1025`, sin TLS ni credenciales. En HTTP exige cliente y servidor loopback y Host local; no confía en headers forwarded. Un túnel ngrok no cumple por sí mismo esta restricción y no debe suponerse que funcione para `.local`. No publicar este entorno tras un proxy que aparente loopback. Otros dominios requieren SMTP de producción y no recurren a Mailpit ni a fallback local.

La prioridad de producción es: variables SMTP si `SGIEL_MAIL_HOST` no está vacío o `SGIEL_MAIL_ENABLED` está definido; `SGIEL_MAIL_CONFIG_FILE`; puntero; `.sgiel/mail.php` bajo `USERPROFILE` o `HOME`; `config/mail.php` heredado. Solo recuperación añade `config/mail.local.php` como último recurso. Una ruta explícita o puntero inválido falla cerrado. Las ubicaciones heredadas no son la recomendación de despliegue. En recuperación, el fallback `.eml` privado corresponde únicamente al transporte local permitido, no a fallos de producción.

La persona usuaria confirmó que funciona tras corregir la visibilidad de Apache; una autoprueba anterior fue aceptada y recibida. No identificó una entrada o salida concreta y esto no sustituye la verificación independiente ni una revisión nativa con veredicto. Véase [evidencia](evidencias/kiosk-temporary-pin.md).

> **Nota operativa importante (`bin/test-mail.php` vs aplicación real):**  
> El script CLI `bin/test-mail.php` lee **únicamente** `config/mail.local.php` (pensado para Mailpit local en `127.0.0.1:1025`), por lo que puede imprimir `SUCCESS: Mail test submitted.` enviando a Mailpit sin salir a Internet. En cambio, la **aplicación web real** (`config/bootstrap.php`) resuelve el transporte mediante `MailConfiguration::production()` (que prioriza `config/mail-path.php` → archivo externo como `C:/laragon/etc/sgiel/mail.php`). Para probar un envío SMTP real desde CLI usando la configuración productiva vigente, se debe usar `MailConfiguration::production()` con `MailTransport`. Verificado el 2026-12-16 con envío real vía `smtp.gmail.com` confirmado en bandeja de destino.

## Registro histórico de preparación y pruebas

Lo siguiente conserva procedimientos y resultados de cortes anteriores, **no instrucciones operativas vigentes**. Los ejemplos antiguos de rutas dentro del proyecto, bootstrap desconectado, OTP pendiente o ausencia de entrega describen exclusivamente sus etapas.

## Contrato histórico de producción y recuperación (T38 / S70)

El runtime carga exclusivamente el array privado `config/mail.local.php`; la plantilla pública `config/mail.example.php` no se carga automáticamente y permanece deshabilitada. El operador configura sus valores localmente, sin compartirlos ni incluirlos en comandos, logs, capturas o Git. No sobrescribir un archivo privado existente.

- Producción: `enabled => true`, `local => false`, host SMTP válido (por ejemplo `smtp.gmail.com`, u otro proveedor institucional), puerto **entero 587**, `encryption => 'starttls'`, usuario y remitente con direcciones válidas, contraseña no vacía y nombre de remitente sin saltos de línea. Gmail institucional requiere la contraseña de aplicación permitida por su administrador; nunca la contraseña habitual. Otros puertos y TLS implícito no están admitidos por este contrato.
- El transporte exige autenticación y STARTTLS, conserva la verificación de certificados predeterminada, desactiva debug y reemplaza fallos por excepciones fijas sin cadena del proveedor. Producción nunca escribe el fallback, incluso ante fallo SMTP. Ausencia, deshabilitación o configuración inválida fallan cerrado; la respuesta pública de solicitud permanece genérica.
- Una configuración de producción no usa Mailpit aunque esté abierto: el remitente institucional envía al correo registrado mediante el proveedor configurado. Un `from_address` inválido se rechaza antes del intento SMTP y sin fallback; el operador debe corregirlo privadamente, sin compartir valores ni cambiar la política de transporte.
- Desarrollo: solo opt-in `local => true` con destino exacto `127.0.0.1:1025`, sin credenciales ni TLS; aplica las restricciones loopback y el fallback privado descritos abajo. No desplegar esta configuración en producción ni publicar el entorno detrás de un proxy que aparente loopback.
- El usuario inicia por DNI de exactamente ocho dígitos ASCII, incluidos `00000000` y ceros iniciales, como único dato visible de identidad. La UI no pide ni persiste correo en sessionStorage. Para clientes API/pruebas se conserva correo explícito opcional: si se omite o está vacío, se resuelve internamente el correo registrado de la cuenta/personal activos vinculados; un correo explícito debe coincidir exactamente. La solicitud y el canje pueden continuar solo con DNI. Únicamente después de envío aceptado por el transporte y activación confirmada del código se muestra el correo parcialmente oculto (por ejemplo `fu***@example.test` o `f***@example.test`); nunca el correo resuelto completo. No se recortan espacios, rellenan números ni convierte el DNI a entero. La elegibilidad sigue exigiendo cuenta/personal activos y rol admitido; no existe búsqueda pública que confirme cuentas.
- Al solicitar, el formulario de restablecimiento conserva solo el DNI enviado como eco escapado del POST, también sin JavaScript; no hay persistencia en el navegador ni OTP/correo en URL. En acceso directo se completa el DNI. Ese eco no es una confirmación del registro. Solo el éxito de envío y activación muestra `Se envió un código al correo ` seguido de la máscara (hasta dos caracteres locales y dominio). Desconocido, inactivo, correo explícito distinto, cuota, fallo de transporte o pérdida de activación conservan exactamente `Si los datos coinciden con una cuenta activa, recibirá un código en su correo`, sin máscara ni dominio. La máscara no se guarda en sesión, logs ni URL. Aceptación SMTP no prueba recepción en bandeja. Ambos alias de restablecimiento siguen disponibles. No se devuelve ni almacena el OTP en sesión.
- Mensaje `large_code_only`: `MailTransport::sendRecoveryCode(recipient, code)` valida seis dígitos y reutiliza `send(recipient, subject, plainBody, ?htmlBody = null)`. Los consumidores de tres argumentos siguen enviando texto plano. Recuperación envía `multipart/alternative` con texto UTF-8 y HTML seguro: código grande seleccionable una vez por parte e instrucción de 15 minutos, sin botón, JavaScript, enlace, DNI ni datos de cuenta. PHPMailer construye MIME para SMTP; el fallback local `.eml` conserva ambas partes con quoted-printable y límite aleatorio. No depende de JavaScript bloqueado por clientes de correo.
- Evidencia viva suministrada por el humano en esta continuación: llegó el correo institucional y pudo restablecer la contraseña. No fue reenviada ni comprobada por el trabajador; no acredita la visualización del nuevo HTML en todos los clientes.
- El OTP contiene exactamente seis dígitos ASCII, incluidos ceros iniciales, generados sin sesgo con `random_int(0, 999999)`. Solo se persiste su verificador SHA-256: vence a los 15 minutos, se usa una vez y se invalida tras cinco códigos incorrectos. Se conservan las cuotas de tres solicitudes por cuenta y por IP cada 15 minutos; una entrega fallida conserva el código activo anterior. El OTP solo se entrega al transporte (correo/outbox privado), nunca a respuestas, logs ni sesiones.
- Una sesión autenticada puede abrir `/cambiar-contrasena` voluntariamente y guardar indicando su contraseña actual. El cambio conserva cuenta activa y comparación atómica del hash anterior, rota la sesión iniciadora e invalida otras sesiones en su siguiente solicitud. El cambio obligatorio sigue bloqueando las demás rutas; sin autenticación se redirige a login y los POST exigen CSRF.

Comprobaciones offline: `php tests/mail-transport-contract.php`, `php tests/password-recovery.php`, `php tests/password-recovery-http.php` y `php tests/account-self-reset-contract.php`. Estas pruebas no acreditan negociación TLS, credenciales privadas, recepción SMTP real ni aceptación visual. En T36a no se accedió a valores privados ni se envió correo real. La prueba de auto-restablecimiento detectó una duplicación preexistente de la credencial en la vista de personal; su corrección y la preservación posterior a ese punto quedan pendientes, fuera de este slice.

Las secciones de preparación posteriores conservan evidencia histórica; sus afirmaciones de bootstrap desconectado u OTP pendiente no describen el runtime vigente.

## CU-03 local en Laragon (T35, registro histórico)

El bootstrap ahora integra `PasswordRecovery` con `MailTransport`. Los pasos de este corte se conservan como historia; use el procedimiento vigente arriba.

- En `config/mail.local.php`, solo para desarrollo, usar un array con `enabled => true`, `local => true`, `host => '127.0.0.1'`, `port => 1025`, `encryption => 'none'`, `username => ''`, `password => ''`, `from_address => 'sgiel@localhost.test'`, `from_name => 'SGIEL local'`. No sobrescribir una configuración privada existente. La plantilla pública permanece inactiva y en modo producción.
- Abrir `http://localhost/SGIEL/recuperar-contrasena`, ingresar solo DNI de una cuenta de prueba activa autorizada y solicitar código. Mailpit/MailCatcher, cuando está activo, recibe el correo por SMTP local sin TLS ni autenticación. No se ha verificado aquí un servicio SMTP real.
- Ante ausencia de PHPMailer o fallo de conexión/envío, el mismo transporte escribe un `.eml` privado en `storage/mail_outbox/`, con destinatario, asunto y código. Abrirlo desde el explorador/editor local, **nunca por HTTP**. El nombre aleatorio no contiene identidad ni OTP. El archivo se finaliza por rename atómico, permisos 0700/0600 en POSIX; en Windows restringir las ACL al operador/servicio. El outbox está ignorado por la regla raíz `/storage/*`; no usar `git add -f`.
- Copiar el código al formulario `http://localhost/SGIEL/recuperar-contrasena/restablecer` y elegir una contraseña de al menos ocho caracteres. El alias `/restablecer-contrasena` sigue funcionando. El código dura 15 minutos, es de un solo uso y no inicia sesión automáticamente.
- El aviso local es constante: no depende de identidad, cuota, resultado SMTP ni escritura. La confirmación enmascarada solo aparece tras entrega al transporte/outbox y activación; los demás resultados mantienen el aviso genérico exacto indicado arriba. Ninguna respuesta revela el OTP; un archivo entregado puede quedar obsoleto si otra solicitud gana la activación, en cuyo caso no se muestra máscara.
- `local => true` exige host SMTP exacto y puerto1025; en HTTP exige peer loopback y Host localhost/127.0.0.1/[::1], además de dirección servidor loopback si existe. No se confía en headers forwarded. No publicar este entorno detrás de un proxy loopback que preserve un Host local. CLI local admite este opt-in explícito. Nunca desplegar `mail.local.php` local a producción: allí conservar STARTTLS587, autenticación y fallback deshabilitado. Sin configuración, el transporte falla cerrado.
- La carpeta no pertenece a `public/` y Apache debe conservar las denegaciones de `storage/.htaccess` y raíz. No servir el repositorio mediante un servidor estático que ignore esas protecciones. No registrar mensajes, OTP ni excepciones del proveedor. Un fallo de archivo sigue siendo fallo de entrega y no activa un código nuevo. No se escriben respaldos. El operador debe retirar mensajes caducados con su procedimiento privado de retención; no hay limpieza automática.

Pruebas sintéticas enfocadas: `php tests/mail-transport-contract.php`, `php tests/password-recovery.php`, `php tests/password-recovery-http.php`. No acreditan SMTP activo, cuenta/base real, aceptación Laragon ni auditoría global.


El responsable puede preparar los datos locales y, cuando decida autorizarlo, ejecutar **un diagnóstico CLI manual** con `bin/test-mail.php`. PHPMailer 7.2.0 y el adaptador real están disponibles; **el agente no ha leído la configuración privada ni intentado SMTP**. El bootstrap sigue sin integrar correo y OTP no está implementado. Esta preparación no completa M1/T1 ni CU03.

## Diagnóstico manual y preparación anterior

La preparación anterior usaba el archivo privado heredado dentro del proyecto; queda sustituida por el procedimiento externo vigente. El diagnóstico CLI `bin/test-mail.php` requiere `--send` y destinatario autorizado; `SUCCESS: Mail test submitted.` acredita aceptación del transporte, no recepción. El destinatario puede quedar en historial o argumentos del proceso; nunca introducir secretos en comandos. `php tests/mail-smoke-command.php` comprobó argumentos offline, no entrega real.

## Estado preparatorio histórico: adaptador aislado, solo prueba offline

Se añadió `services/MailTransport.php`, sin conexión al bootstrap ni lectura de archivos de configuración. Recibe un array por constructor: `new MailTransport($config)`; la API `send($recipient, $subject, $body): void` prepara un mensaje de texto plano. Sin `enabled === true` rechaza el envío (también con configuración omitida). **La plantilla sigue deshabilitada; únicamente el responsable puede habilitar localmente el diagnóstico opcional.**

El adaptador valida host SMTP (no limitado a Gmail, sin URL ni CR/LF), puerto entero `587`, `encryption => 'starttls'`, usuario/remitente/destinatario con email válido, contraseña no vacía y nombres/asuntos sin CR/LF. Traduce STARTTLS a `ENCRYPTION_STARTTLS`, exige autenticación SMTP, fija `SMTPDebug = 0`, timeout de conexión de 15 segundos y límite SMTP de 30 segundos, sin desactivar validación de certificados. Estos límites no son una garantía de plazo global de entrega. Cada llamada crea una instancia nueva; no hay sockets propios ni fallback a `mail()`.

Los rechazos son excepciones sin salida ni registro del servicio: `Mail transport is disabled.`, `Invalid mail configuration.`, `Invalid mail message.`, `Mail transport is unavailable.` o `Mail delivery failed.`. Los fallos del adaptador se reemplazan sin conservar su mensaje ni cadena de excepción. No registrar configuración, credenciales, cuerpos ni OTP en el futuro consumidor.

`tests/mail-transport-contract.php` usa únicamente valores sintéticos y un factory `Closure(array $config): object` que devuelve un espía compatible con los métodos/propiedades utilizados de PHPMailer. Ese factory es una costura de prueba offline, no otra biblioteca SMTP ni una integración PHPMailer demostrada. El servicio comprueba la disponibilidad de la clase PHPMailer al enviar; no carga autoload ni instala dependencias. PHPMailer está declarado en Composer como `^7.2`, con `v7.2.0` fijada en el lock; el autoload público se comprobó offline. **Conexión privada y entrega real siguen pendientes de una unidad autorizada separada**. No se ha ejecutado SMTP ni probado credenciales, y OTP no se implementó.

Esta preparación acotada no completa M1/T1 ni sustituye su evidencia independiente o integrada pendiente. No reinicia presupuestos ni desbloquea la prueba independiente M1 previamente bloqueada.

### Evidencia histórica: preparación aislada bloqueada para aceptación

El autor obtuvo 35 PASS y el padre confirmó 35 PASS de `php tests/mail-transport-contract.php`; son comprobaciones offline, no evidencia independiente. El intento independiente `gentle-ai-verify` **`mwjy55ch-4b-cutb`** terminó por timeout de preparación de 30 segundos mientras copiaba el workspace: **0 probes; el comando offline NO se ejecutó**. Esto no es un fallo del contrato probado ni una aprobación independiente. La preparación aislada queda bloqueada para aceptación; no hay aprobación ni cierre completo de M1/T1.

**En esa etapa histórica PHPMailer no estaba instalado; el bootstrap no estaba conectado y la entrega SMTP real no fue probada.** El agente nunca leyó el archivo privado de credenciales `config/mail.local.php`. Esta continuación es exclusivamente documental: no reejecuta pruebas, lint, red ni instalaciones, no modifica fuentes y no reinicia presupuestos. El scratch del verificador fue reportado fuera del proyecto; se preserva sin inspección ni limpieza, que no están autorizadas.

### Dictamen actual: contrato offline MET

La evidencia independiente posterior comunicada por el padre, **`mwjy9sca-4d-9ras`**, supera el bloqueo de preparación anterior **solo para este contrato offline**. El preparador usó baseline Git `4d0484f` y un candidato mínimo de tres archivos; preparación exit0. En una única ejecución de `php tests/mail-transport-contract.php`, el verificador obtuvo **35 PASS, FAILURES 0, exit0 y stderr vacío**. Autor35, padre35 e independiente35 son atribuciones separadas del mismo alcance: no se suman como cobertura. Ver [evidencia durable y límites](evidencias/mail-transport-offline.md).

Se conserva arriba el intento histórico de 0 probes; el dictamen vigente es **offline MET**, no aprobación de integración ni cierre de M1/T1. En ese dictamen anterior PHPMailer real seguía sin instalarse y el bootstrap sin conectarse: no se verificaron dependencia real, SMTP/TLS, entrega, credenciales ni OTP. El archivo privado nunca fue leído por el agente. Esta actualización solo documenta evidencia recibida: no ejecuta pruebas ni modifica el plan M1 u otras unidades.

## Dependencia real y MIME offline: evidencia actual acotada

Composer 2.10.3 sobre PHP 8.5.12 instaló **PHPMailer v7.2.0** (`^7.2`): una incorporación, cero actualizaciones o eliminaciones de paquetes ajenos. Se utilizó `require phpmailer/phpmailer --no-interaction --no-plugins --no-scripts`, con HOME/cache temporales propios y entorno limpio sin autenticación global heredada. `vendor/` permanece ignorado, no se versiona. Composer no informó avisos de vulnerabilidad; esto no sustituye revisión independiente de dependencia o seguridad.

`tests/phpmailer-integration.php` carga el autoload público real de Composer y usa una subclase real de PHPMailer cuyo `send()` solo construye MIME mediante `preSend()`: nunca llama a entrega ni conecta a SMTP. Comprueba texto plano UTF-8, asunto codificado, destinatarios e instancias independientes, configuración STARTTLS y errores silenciosos/saneados. El límite de 30 segundos se fija en `getSMTPInstance()->Timelimit`; no es una propiedad de PHPMailer. Se mantienen Timeout15 y opciones de certificados predeterminadas. Esto verifica configuración, **no certificados, negociación TLS ni plazo global de entrega**.

El servicio marca los parámetros sensibles con `SensitiveParameter`. La prueba inspecciona `getTrace()` sin llamar a `getValue()`: si el frame de `send()` contiene argumentos, exige tres `SensitiveParameterValue`; también admite argumentos omitidos por PHP. Verifica mensaje exacto, ausencia de excepción previa y ausencia de marcadores sintéticos en el texto de diagnóstico. No serializa excepciones sensibles ni imprime sus trazas, cuerpos o configuración. No registrar excepciones/configuración en futuros consumidores.

Ejecución única de la corrección final: `php tests/phpmailer-integration.php`, límite30s, **exit0, CHECKS20/FAILURES0**, sin stderr mostrado por el runner. Es autoverificación del escritor, no ejecución independiente. Se conservan los intentos anteriores: 14 comprobaciones/4 fallos y, tras corregir el límite SMTP y añadir parámetros sensibles, 12/1 por el oráculo de serialización incompatible; el resultado actual los supera sin borrar su historia. El contrato anterior35 no se reejecutó; su espía fue adaptado a la API SMTP real, sin relajar el límite comprobado.

### Evidencia independiente recibida: MIME offline20/0

El padre comunica verificador **`mwjyure4-4p-jiex`**, preparación válida vinculada a Git con baseline **`f634307`** y exactamente una ejecución de `php tests/phpmailer-integration.php`: **exit0, CHECKS20/FAILURES0, stderr vacío**. Usó PHPMailer real7.2 y construcción MIME mediante `preSend()`, sin SMTP. Escritor20 e independiente20 son atribuciones separadas del mismo alcance: **no se suman como cobertura40**. El contrato anterior35 conserva evidencia histórica propia; su espía adaptado no se reejecutó. Ver [evidencia durable y límites](evidencias/phpmailer-integracion-offline.md).

Esta actualización recibe el resultado independiente; no ejecuta runtime ni modifica fuentes o dependencias. No se leyeron credenciales ni configuración privada, no se ejecutó bootstrap ni se intentó entrega SMTP. La prueba solo usa valores sintéticos. Siguen pendientes conexión privada autorizada, SMTP/TLS real, certificados, entrega, OTP y revisión/disposición paterna del candidato, incluida seguridad/dependencia fuera de este comando. **Esto no completa M1/T1 ni CU03.**

## Resumen posterior de configuración institucional

Consulte el [procedimiento vigente](#procedimiento-vigente) y la [evidencia de terminal](evidencias/kiosk-temporary-pin.md).

## Antecedente histórico: configuración institucional por SMTP/TLS

La lista siguiente conserva ejemplos de una etapa anterior; para el orden completo y recomendado rige el [procedimiento vigente](#procedimiento-vigente):

1. **Variables de entorno (`SGIEL_MAIL_*`)** (tienen prioridad si `SGIEL_MAIL_HOST` o `SGIEL_MAIL_ENABLED` están definidas):
   - `SGIEL_MAIL_ENABLED=true`
   - `SGIEL_MAIL_LOCAL=false`
   - `SGIEL_MAIL_HOST=smtp.institucion.org.ar`
   - `SGIEL_MAIL_PORT=587` (para `starttls`) o `465` (para `smtps`/`tls`)
   - `SGIEL_MAIL_ENCRYPTION=starttls` (o `smtps`)
   - `SGIEL_MAIL_USERNAME=<usuario_smtp>`
   - `SGIEL_MAIL_PASSWORD=<contraseña_de_aplicación>`
   - `SGIEL_MAIL_FROM_ADDRESS=<remitente_verificado>`
   - `SGIEL_MAIL_FROM_NAME="SGIEL — Fundación Esperanza de Luz"`
2. **Archivo privado institucional heredado (`config/mail.php`):** compatibilidad solamente; no es la ubicación recomendada.
3. **Fallback local de desarrollo (`config/mail.local.php`):** reservado exclusivamente a Mailpit (`127.0.0.1:1025`, `local => true`).

Volver a la [documentación del proyecto](documentacion-proyecto.md).
