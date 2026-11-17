# Preparar y comprobar manualmente el correo local

El responsable puede preparar los datos locales y, cuando decida autorizarlo, ejecutar **un diagnóstico CLI manual** con `scripts/test-mail.php`. PHPMailer 7.2.0 y el adaptador real están disponibles; **el agente no ha leído la configuración privada ni intentado SMTP**. El bootstrap sigue sin integrar correo y OTP no está implementado. Esta preparación no completa M1/T1 ni CU03.

## Envío manual opcional: solo lo ejecuta el responsable

1. Completar primero la preparación local indicada abajo. No compartir credenciales ni pedir al agente que lea `config/mail.local.php`.
2. Solo al decidir hacer un envío real, editar localmente `config/mail.local.php` y cambiar `enabled` a `true`. El comando no modifica ese archivo ni activa la opción por sí mismo.
3. Desde la raíz del proyecto, reemplazar `DESTINATARIO` por una dirección propia autorizada y ejecutar personalmente:

   ```powershell
   php scripts/test-mail.php --send --recipient="DESTINATARIO"
   ```

4. Verificar la bandeja de entrada y spam personalmente. `SUCCESS: Mail test submitted.` significa que el transporte aceptó el envío, **no prueba recepción ni ubicación en bandeja**. Al terminar, volver a `enabled => false` si no se desea permitir más diagnósticos manuales.

Para consultar ayuda sin leer configuración ni enviar:

```powershell
php scripts/test-mail.php --help
```

| Resultado | Salida / código |
| --- | --- |
| Ayuda explícita | Uso y opciones; código `0`. |
| Sin `--send`, destinatario ausente, opción desconocida o duplicada | Uso y opciones; código `2`. No lee configuración. |
| Destinatario inválido, incluso sin `--send` | `ERROR: Invalid recipient.`; código `2`, antes de cargar configuración. |
| Configuración ausente, inválida, deshabilitada, dependencia ausente o fallo de transporte | `ERROR: Mail test failed.`; código `1`. No expone la causa privada. |
| Transporte completado | `SUCCESS: Mail test submitted.`; código `0`. |
| Ejecución fuera de PHP CLI | Rechazo HTTP `403`, `ERROR: CLI only.` y terminación con código `1`; no carga configuración. |

La herramienta acepta únicamente `--send`, `--recipient=ADDRESS` y `--help` (este último solo). Exige tanto consentimiento explícito como `enabled === true`; no hay carga automática de entorno, fallback, bootstrap, registro de destinatario o credenciales ni activación de flujos de aplicación. Las salidas propias van solo a stdout y no imprimen excepciones ni trazas. El destinatario necesariamente figura en los argumentos del proceso y puede quedar en el historial local: usar solo una dirección autorizada; nunca poner contraseñas en comandos.

El mensaje es fijo, de texto plano: asunto `SGIEL mail delivery test` y cuerpo `This is a manual SGIEL mail delivery test. No action is required.` No contiene OTP, secretos ni datos personales en asunto/cuerpo; las direcciones necesarias siguen formando parte de la entrega SMTP. No hay opciones para introducir contenido sensible. Usa Composer y `MailTransport` reales, sin factory de prueba. Se mantienen los límites del transporte descritos abajo; no garantizan un plazo global.

`php tests/mail-smoke-command.php` es una comprobación **offline de argumentos**, no de entrega: subprocessos PHP CLI con acceso restringido a `scripts/`, sin acceso a configuración privada o dependencias. Ninguno recibe `--send`; comprueba salidas exactas, códigos y stderr vacío. No ejecuta un servidor web ni acredita el rechazo web por ejecución. Tampoco acredita configuración habilitada/deshabilitada en runtime, TLS, credenciales o recepción real.

## Pasos en Windows: solo los ejecuta el responsable

1. **Revocar primero cualquier credencial expuesta anteriormente** desde la seguridad de la cuenta de Google. No reutilizarla ni volver a compartir sus valores.
2. En la cuenta institucional de Gmail que se usará para enviar, activar la verificación en dos pasos (2FA) y generar una **contraseña de aplicación**. Si Google o el administrador institucional no permite esta opción, detenerse y consultar al administrador; no sustituirla por la contraseña habitual.
3. Desde la raíz del proyecto, copiar la plantilla pública a la ruta privada **solo si esta última aún no existe**. En PowerShell, el responsable puede ejecutar:

   ```powershell
   if (Test-Path -LiteralPath .\config\mail.local.php) {
       Write-Host 'El archivo privado ya existe; no se sobrescribió.'
   } else {
       Copy-Item -LiteralPath .\config\mail.example.php -Destination .\config\mail.local.php
   }
   ```

   Este comando es una instrucción manual para el responsable: el agente no lo ejecuta. La plantilla pública es `config/mail.example.php`; el archivo privado exacto es **`config/mail.local.php`**.

4. Abrir `config/mail.local.php` en un editor local de confianza y completar los campos indicados abajo. **INTRODUCIR LAS CREDENCIALES SOLO LOCALMENTE, NUNCA EN EL CHAT.** No incluirlas en comandos, capturas, tickets, registros ni salidas de terminal. No pedir al agente que lea ese archivo. Mantener la sintaxis PHP válida al editar las cadenas.
5. Guardar el archivo privado conservando **`enabled => false`**. Preparar datos no habilita correo; cambiarlo solo si el responsable decide realizar el diagnóstico manual opcional descrito arriba.

## Campos y contrato futuro

La plantilla devuelve un array PHP. El diagnóstico manual consume estas claves; el bootstrap y los flujos de aplicación no las cargan.

| Campo | Valor o acción local |
| --- | --- |
| `enabled` | Mantener `false` salvo autorización manual local para el diagnóstico; solo el booleano `true` permite enviar. |
| `host` | `smtp.gmail.com`. |
| `port` | `587`. |
| `encryption` | `starttls`: SMTP con actualización explícita a TLS. El adaptador lo traduce a la opción STARTTLS de PHPMailer; no es TLS implícito. |
| `username` | La dirección institucional completa, verificada en Gmail, de la cuenta que enviará los mensajes. |
| `password` | La contraseña de aplicación generada para **esa misma cuenta institucional**; no la contraseña habitual ni la dirección de correo. |
| `from_address` | La misma dirección institucional verificada que se indicó en `username`. |
| `from_name` | `SGIEL`. |

Los campos `username`, `password` y `from_address` están vacíos en la plantilla pública deliberadamente. No copiar datos reales a ella.

## Protección del archivo privado

La raíz del repositorio contiene esta línea exacta en `.gitignore`:

```gitignore
/config/mail.local.php
```

La regla excluye ese archivo local de Git, pero no cifra su contenido ni revoca credenciales. No forzar su incorporación con Git ni compartirlo. Si una credencial se expone, revocarla en Google y reemplazarla únicamente en el editor local, sin repetir el valor expuesto.

## Comprobación manual sin revelar secretos

- [ ] La cuenta institucional tiene 2FA y una contraseña de aplicación permitida por su política.
- [ ] Solo el responsable completó `config/mail.local.php` en su equipo; no compartió su contenido.
- [ ] La plantilla pública sigue sin credenciales y el archivo privado no se incorpora a Git.
- [ ] `enabled` continúa en `false`; no se ha intentado enviar correo.

Esta lista es para el responsable; no acredita que el entorno, las credenciales o SMTP hayan sido verificados por el agente.

## Límites y siguiente paso

La carga privada queda limitada al diagnóstico manual explícito del responsable. La conexión del transporte al flujo de aplicación y cualquier prueba SMTP por el agente requieren otra autorización; no se ejecutan aquí. No se considera que `mail()` de PHP resuelva por sí solo esta integración. El flujo OTP también queda pendiente: esta herramienta no genera, envía ni valida códigos.

## Estado preparatorio: adaptador aislado, solo prueba offline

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

Volver a la [documentación del proyecto](documentacion-proyecto.md).
