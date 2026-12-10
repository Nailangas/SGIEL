# Preparación de aceptación humana post-corte

Estado: **pendiente**. La sonda automatizada y sus capturas sintéticas no son aceptación visual ni operativa humana. Tampoco prueban el micrófono físico. No usar datos reales, nombres, información sanitaria ni configuración privada.

## Dictado: resultado y próxima prueba

La aceptación humana previa **falló**: en Chrome no se visualizó transcripción ni explicación; en Brave se informó `No se pudo usar el micrófono (network).` y no se pudo reintentar. No se determinó una causa de seguridad ni el origen del fallo remoto de Brave.

La persona confirmó después que en Chrome «funciona genial»: **PASS humano con micrófono físico**, sin reconocimiento simulado. T4 queda **REABIERTO** para el navegador requerido: «uso Brave por defecto, asi que me serviria que funcione ahi. en chrome ya funciona». No implica aceptación visual integral.

**Compatibilidad observada:** en Brave con es-AR, permiso `granted` y contexto seguro, se registró `network` después de audio a +250 ms; el servicio de reconocimiento y la causa son desconocidos. Brave quedó no disponible en ese intento; no se afirma que esté reparado, que Internet estuviera caído, que los permisos estuvieran bloqueados ni que Chrome sea la única opción universal. El registro literal está en la tarea post-cut.

La prueba previa del diagnóstico registró 50 PASS sintéticos, sin audio ni palabras pronunciadas. No prueba el servicio remoto ni su tratamiento de privacidad o transcripciones. El diagnóstico quedó guardado localmente en `b909657`, aún fuera del remoto `9b9c943`. La revisión nativa `review-1f802bd11f52d03b` cerró ACK sin bloqueantes; su informativo R3-001 refiere al FAILED histórico, no contradice el PASS humano actual de Chrome ni la pendiente de Brave. No reabrirla. No push hasta terminar toda la funcionalidad y verificar Brave, conforme a la condición del usuario.

T4 sigue pendiente de prueba humana en Brave: la vista ofrece detección de capacidades locales `SpeechRecognition.available`/`install`/`processLocally` sin esperar conocer la versión. El soporte español depende de versión: https://github.com/brave/brave-browser/issues/61674 informa es-ES/es-US en beta 1.102 probada en Windows. La versión real es desconocida; no se garantiza soporte ni se declara incompatibilidad universal. Sin descargas automáticas, cambios de flags, proveedor cloud ni backend nuevo. Solo si el navegador lo ofrece, puede solicitarse el modelo propio del navegador mediante gesto y consentimiento explícito del usuario; actualmente no está instalado.

## Vista previa aislada para dictado

Desde la raíz, iniciar `node tests/post-cut-manual-preview.cjs` y abrir en Chromium la URL de bucle local que imprime. Detener el proceso con Ctrl+C al terminar. Es una vista PHP real con datos sintéticos, sin base de datos, sin IA y sin guardado: los POST reciben 405. No valida controladores ni permisos de usuarios. No introducir información personal. El reconocimiento puede enviar audio o transcripciones al proveedor del navegador: verificar su política y proceder solo con consentimiento. El navegador debe solicitar permiso real; no modificar preferencias automáticamente.

Para probar en Brave, abrir la URL local impresa por la vista previa activa, ir a Notas Crudas y elegir «Dictado local (en este equipo)»; pulsar «Comprobar español local». Anotar el idioma elegido o el mensaje de capacidades. Si requiere descarga, el botón separado solicita el modelo al navegador: solo la persona decide pulsarlo y aceptar o rechazar el diálogo del navegador; puede ser grande (aproximadamente 700 MB, variable). Tras terminar, volver a comprobar antes de iniciar. No hay cambio automático al servicio del navegador si falla el modo local. Si la comprobación no está disponible, registrar las capacidades y la versión de Brave desde su pantalla Acerca de; no deducirla del identificador Chromium. Sigue disponible la escritura manual. **Resultado real Brave: PENDIENTE.**

Con micrófono físico, registrar navegador y versión, sistema, fecha y resultado observado (sin grabar audio):

- Permitir micrófono, dictar «Prueba de dictado SGIEL», comprobar el texto y detener.
- Denegar permiso y registrar mensaje y recuperación; reactivar manualmente el permiso y repetir. Si no está disponible, anotar el motivo sin declarar aprobado.
- Provocar o registrar un error real disponible y comprobar la recuperación y edición manual; no simularlo para declarar aceptación.

## Recorrido pendiente

Inspeccionar escritorio y móvil y registrar dispositivo, tamaño, ruta, acciones, resultado, incidencias y persona/fecha. Revisar memoria, galería, asistencia y navegación de legajo, además de los demás módulos acordados. La vista previa cubre memoria, galería sintética y consulta de asistencia entre salas; no representa una aceptación integral. Abrir la URL impresa y usar el mismo origen con `/sgiel/memoria-anual/evidencias?id=1` y `/sgiel/asistencia?id_espacio=2&turno=Manana`. La galería usa PNG sintéticos sin metadatos; la asistencia muestra datos inventados y no permite guardar. La navegación a otros módulos no está implementada en esta vista. Para la aplicación completa hace falta un entorno controlado con datos sintéticos y autorización; no usar la base real. Según README, Laragon montado como subdirectorio usa `/SGIEL/login` y un host virtual raíz `/login`; no asumir que el entorno disponible es seguro.

Automatizado: la sonda `node tests/post-cut-viewport.cjs` comprueba rutas GET, rechazo POST, controles y ancho en escritorio y móvil; guarda capturas sintéticas temporales. No prueba permisos reales ni aceptación humana.

Resultado humano: **pendiente**. Evidencia e incidencias: pendientes de completar por quien efectúe el recorrido.
