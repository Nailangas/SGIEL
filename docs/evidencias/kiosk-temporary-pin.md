# Terminal · PIN temporal

El flujo solicita DNI y envía un PIN temporal de seis dígitos para ingresarlo en la terminal habilitada. Se descartaron QR, cámara y fichaje móvil en este flujo. Cada entrada y salida requiere un PIN nuevo.

## Entrega pendiente y migración (T5)

El código de enrutamiento SMTP actual no agrega esquema ni migraciones. Para una base nueva, la tabla de tokens de fichaje requiere la migración existente `database/migrations/037_fichaje_temporal_y_asignacion_habitual.sql`, junto con sus prerrequisitos habituales. Una consulta local de metadatos mediante `SELECT ... LIMIT 0` confirmó la tabla y las columnas requeridas; no verifica producción ni ejecutó DDL o leyó registros. `database/migrations/040_espacio_horarios.sql` pertenece a espacios, queda fuera de este alcance y no fue evaluada ni ejecutada.

El coordinador observó push con exit 0 a `origin` (`https://github.com/Nailangas/SGIEL.git`): `feat/functional-completion` avanzó de `2cf2a01` a `17e746c`, publicando el código `17e746c` y el commit documental anterior `e6e4b06`. T5 queda `done` para la entrega propia solicitada y la evidencia local de migración; este registro final aún debe ser committed y publicado por el coordinador. Los cambios modificados y no rastreados de otros módulos y el artefacto `nul` no se incluyeron en ese commit ni push. El cierre no acredita toda la funcionalidad ni sustituye la verificación independiente pendiente; no implica PR ni merge.

Para reproducir el despliegue con la configuración basada en archivo deben aprovisionarse por separado el archivo privado externo y el puntero no secreto ignorado `config/mail-path.php`; las variables de entorno SMTP son una alternativa. La instalación local usa `C:/laragon/etc/sgiel/mail.php`; `config/mail.php` fue retirado. Las credenciales externas quedan fuera de Git. No se realizó un nuevo envío: la autoprueba autorizada ya se consumió y la persona usuaria confirmó funcionamiento, sin demostrar por sí sola una marcación completa.

Comprobaciones focalizadas recientes: configuración 5/5, enrutamiento 7/7, PIN 41/41, verificación de correo 13/13, contrato de transporte 64/64, recuperación 145/145, marcado 50/50 e interacción 24/24; los seis lints PHP de los archivos de código y pruebas del enrutamiento terminaron sin errores. El coordinador también observó enrutamiento 7/7. No sustituyen la verificación independiente pendiente.

La revisión nativa `review-500207bdd0c05054` cerró aprobada para el candidato de código contra la base `e6e4b06`; su autoridad fue reconocida y consumida. El coordinador informó que el pronóstico y las ejecuciones de cuatro lentes concluyeron. Quedan dos observaciones del revisor no bloqueantes y sin ruta de corrección, no hechos establecidos: una ruta de configuración local dentro del proyecto podría exponer secretos si se usa indebidamente (la configuración local prevista no tiene autenticación); un puntero PHP malformado podría lanzar una excepción en `require` y las pruebas no cubren PHP inválido. Se registran para seguimiento sin cambios de código. La aprobación nativa no sustituye el veredicto independiente ausente tras agotar la preparación con cero probes.

## Evidencia observada

- Antes de adaptar los contratos, `php tests/ui01-markup.php` terminó con 20 fallos de 46; `node tests/ui01-interaction.cjs` falló al buscar el antiguo campo `pin`.
- La prueba PHP informó 50 comprobaciones sin fallos. Antes de la corrección, la geometría del navegador identificó `#theme-toggle-btn` visible con 119.875 × 38 px y `min-height: 38px`; los botones del formulario oculto tenían cero rectángulos. Se elevó únicamente el mínimo del botón de tema a 44 px, sin cambiar la aserción.
- El navegador informó 24 comprobaciones sin fallos: foco y limpieza del modal a los tres segundos, cambio de vista, alternativa sin cámara, teclado, un solo POST, tamaños táctiles y ausencia de desbordamiento a 360 y 1280 px. Sin JavaScript verificó formularios nativos válidos de solicitud y PIN; no realizó POST sin JavaScript.

## Evidencia funcional y estado de T1 (S1–S3)

Según las comprobaciones observadas por el coordinador, las cinco órdenes terminaron con código 0: `php tests/kiosk-temporary-pin.php` (40 comprobaciones), `php tests/kiosk-email-verification.php` (13), `php tests/kiosk-terminal.php` (53), `php tests/ui01-markup.php` (50) y `node tests/ui01-interaction.cjs` (24): 180 en total. Estas aserciones no equivalen a todas las pruebas requeridas. El lint PHP de los archivos modificados había pasado previamente.

La verificación independiente no produjo un veredicto funcional: el primer intento realizó cero probes porque los cambios no estaban staged; tras la reparación staged y el relanzamiento, el preparador falló dos veces al validar el `os.tmpdir` efectivo y realizó cero probes. Se agotó la allowance de preparación y no hay reintento automático. El usuario puede solicitar explícitamente una nueva verificación independiente después de reparar la infraestructura.

La revisión nativa solo de commits, contra la base `e4d66b154e3bbf3d0df773bd26c445167be4a13b`, cerró aprobada; se reconoció y consumió la autoridad del linaje `review-f94208e3ea525831`. Las advertencias no bloqueantes no tienen ruta de corrección: `R2-001` es una observación del revisor sobre el propósito y la legibilidad del UPDATE ficticio de bloqueo SQLite en `models/KioskAttendance.php:286`; `R3-qr-race-test-input` afirma que el hexadecimal del worker QR en `tests/kiosk-temporary-pin.php:17` carece del prefijo requerido, por lo que la afirmación de concurrencia es cuestionable. Son afirmaciones del revisor, no hechos establecidos; no se afirma con certeza la corrección de la carrera QR hasta trabajo posterior.

## Preparación de correo para PIN (histórica)

Los párrafos de preparación siguientes conservan el estado anterior; la comprobación Apache y la confirmación humana posteriores figuran más abajo.

El PIN de la terminal selecciona el transporte por dominio del destinatario: los dominios terminados en `.local` utilizan `config/mail.local.php` bajo la restricción loopback existente; los demás utilizan SMTP de producción mediante el resolvedor compartido, sin recurrir a Mailpit ni al buzón local. Si falta SMTP de salida se informa el problema antes de emitir el PIN. La recuperación de contraseña conserva su selección anterior.

La configuración de producción puede ubicarse fuera del proyecto. Las variables SMTP tienen prioridad, seguidas de la ruta absoluta `SGIEL_MAIL_CONFIG_FILE`, el puntero ignorado `config/mail-path.php` (solo una ruta absoluta), `.sgiel/mail.php` bajo el perfil y finalmente la configuración anterior. Una ruta explícita o puntero inválido falla cerrado. La selección mediante puntero se probó con ambos perfiles desactivados y un archivo anterior sintético distinto; no depende de `HOME` ni `USERPROFILE`. Los permisos efectivos de lectura de Apache siguen sin verificarse. Se conserva compatibilidad con `config/mail.php` y, para recuperación, `config/mail.local.php`.

El coordinador verificó que el archivo externo era legible y coincidía con la copia anterior, retiró la copia privada del proyecto y confirmó que la configuración cargada seguía siendo idéntica. Una comparación offline adicional de HEAD y la versión actual, cada una en un proceso aislado con adaptador SMTP simulado y datos sintéticos, produjo bytes idénticos para configuración, llamadas, destinatario, asunto y cuerpos HTML y texto. No se envió correo. El intento previo de selección explícita de archivos no rastreados no produjo un veredicto de revisión nativa; no se relanzó el verificador independiente cuya preparación se agotó. T2 tiene implementada la selección y su prueba de carga; T3 continúa bloqueada hasta acreditar entrega real.

Para la configuración privada usar las claves de `config/mail.example.php`: `enabled`, `local`, `host`, `port`, `encryption`, `username`, `password`, `from_address` y `from_name`. Mantener credenciales fuera de Git y del acceso HTTP; usar STARTTLS en 587 o SMTPS en 465. Esta preparación por sí sola no acredita entrega real; la autoprueba y confirmación posteriores se distinguen abajo.

## Verificación Apache de configuración externa

El archivo externo anterior cargaba en CLI, pero Apache CGI no veía ni el archivo ni su directorio padre; no se observó una advertencia de `open_basedir` ni de permiso denegado, por lo que no se atribuye una causa más específica. Se copió a la nueva ubicación externa autorizada y se confirmó igualdad de contenido sin mostrarlo. Con el puntero ignorado actualizado, una petición local protegida a Apache confirmó lectura de la nueva ubicación, configuración de producción habilitada y no local, y selección idéntica por recuperación y por la fábrica del terminal. No se envió correo ni se accedió a datos reales durante esta comprobación. El usuario confirmó la recepción de una autoprueba anterior; eso no demuestra una nueva entrega completa desde la terminal. La eliminación del archivo privado anterior corresponde al coordinador.

## Límites y evidencia histórica

La ausencia de confirmación Apache y SMTP mencionada en los párrafos históricos siguientes fue superada parcialmente por la comprobación Apache descrita arriba y por una autoprueba SMTP autorizada anterior aceptada y recibida según la persona usuaria. Tras la corrección, la persona usuaria confirmó «que alegria, si funciona», sin identificar una entrada o salida concreta. No hubo nuevo envío en la comprobación Apache. T3 cuenta con esa confirmación funcional, pero no equivale a prueba independiente de extremo a extremo; el resultado posterior de la revisión nativa figura en T5 arriba. Los conteos anteriores no se reejecutaron en esta actualización documental.


La configuración local seleccionada en CLI era válida; su validación rechaza clientes o hosts no loopback con `Invalid mail configuration.`. No se cambió esa validación y el contexto Apache y la entrega SMTP real no están confirmados. T1 permanece incompleta hasta acreditar la entrega real.

La prueba aislada contra el controlador frontal real obtuvo HTTP 404 para POST QR y conservó el estado sintético de jornada, token y auditoría; `php tests/kiosk-temporary-pin.php` pasó 41/41. `php tests/mail-transport-contract.php` pasó 64/64, incluido el enlace clásico. Una comparación offline con `e9141e7` confirmó bytes idénticos para configuración, llamadas SMTP, destinatario, asunto, HTML y texto de recuperación. No se modificó recuperación.

No se verificaron bloqueos específicos de MySQL, cámara física ni entrega SMTP real; tampoco se acredita aceptación visual humana ni base de producción. La suite completa se omitió deliberadamente: `tests/concurrency.php` usa MySQL administrativo y crea/elimina una base de datos, y `tests/browser.cjs` usa Apache local. No se observó ningún fallo de producto.

El commit de implementación `33a2c32` es un punto de control, no la finalización. T1 sigue `in_progress`, bloqueado e incompleto porque no se dispone de la prueba independiente.
