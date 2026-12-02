# Terminal · PIN temporal

El flujo solicita DNI y envía un PIN temporal de seis dígitos para ingresarlo en la terminal habilitada. Se descartaron QR, cámara y fichaje móvil en este flujo. Cada entrada y salida requiere un PIN nuevo.

## Evidencia observada

- Antes de adaptar los contratos, `php tests/ui01-markup.php` terminó con 20 fallos de 46; `node tests/ui01-interaction.cjs` falló al buscar el antiguo campo `pin`.
- La prueba PHP informó 50 comprobaciones sin fallos. Antes de la corrección, la geometría del navegador identificó `#theme-toggle-btn` visible con 119.875 × 38 px y `min-height: 38px`; los botones del formulario oculto tenían cero rectángulos. Se elevó únicamente el mínimo del botón de tema a 44 px, sin cambiar la aserción.
- El navegador informó 24 comprobaciones sin fallos: foco y limpieza del modal a los tres segundos, cambio de vista, alternativa sin cámara, teclado, un solo POST, tamaños táctiles y ausencia de desbordamiento a 360 y 1280 px. Sin JavaScript verificó formularios nativos válidos de solicitud y PIN; no realizó POST sin JavaScript.

## Evidencia funcional y estado de T1 (S1–S3)

Según las comprobaciones observadas por el coordinador, las cinco órdenes terminaron con código 0: `php tests/kiosk-temporary-pin.php` (40 comprobaciones), `php tests/kiosk-email-verification.php` (13), `php tests/kiosk-terminal.php` (53), `php tests/ui01-markup.php` (50) y `node tests/ui01-interaction.cjs` (24): 180 en total. Estas aserciones no equivalen a todas las pruebas requeridas. El lint PHP de los archivos modificados había pasado previamente.

La verificación independiente no produjo un veredicto funcional: el primer intento realizó cero probes porque los cambios no estaban staged; tras la reparación staged y el relanzamiento, el preparador falló dos veces al validar el `os.tmpdir` efectivo y realizó cero probes. Se agotó la allowance de preparación y no hay reintento automático. El usuario puede solicitar explícitamente una nueva verificación independiente después de reparar la infraestructura.

La revisión nativa solo de commits, contra la base `e4d66b154e3bbf3d0df773bd26c445167be4a13b`, cerró aprobada; se reconoció y consumió la autoridad del linaje `review-f94208e3ea525831`. Las advertencias no bloqueantes no tienen ruta de corrección: `R2-001` es una observación del revisor sobre el propósito y la legibilidad del UPDATE ficticio de bloqueo SQLite en `models/KioskAttendance.php:286`; `R3-qr-race-test-input` afirma que el hexadecimal del worker QR en `tests/kiosk-temporary-pin.php:17` carece del prefijo requerido, por lo que la afirmación de concurrencia es cuestionable. Son afirmaciones del revisor, no hechos establecidos; no se afirma con certeza la corrección de la carrera QR hasta trabajo posterior.

## Límites

La configuración local seleccionada en CLI era válida; su validación rechaza clientes o hosts no loopback con `Invalid mail configuration.`. No se cambió esa validación y el contexto Apache y la entrega SMTP real no están confirmados. T1 permanece incompleta hasta acreditar la entrega real.

La prueba aislada contra el controlador frontal real obtuvo HTTP 404 para POST QR y conservó el estado sintético de jornada, token y auditoría; `php tests/kiosk-temporary-pin.php` pasó 41/41. `php tests/mail-transport-contract.php` pasó 64/64, incluido el enlace clásico. Una comparación offline con `e9141e7` confirmó bytes idénticos para configuración, llamadas SMTP, destinatario, asunto, HTML y texto de recuperación. No se modificó recuperación.

No se verificaron bloqueos específicos de MySQL, cámara física ni entrega SMTP real; tampoco se acredita aceptación visual humana ni base de producción. La suite completa se omitió deliberadamente: `tests/concurrency.php` usa MySQL administrativo y crea/elimina una base de datos, y `tests/browser.cjs` usa Apache local. No se observó ningún fallo de producto.

El commit de implementación `33a2c32` es un punto de control, no la finalización. T1 sigue `in_progress`, bloqueado e incompleto porque no se dispone de la prueba independiente.
