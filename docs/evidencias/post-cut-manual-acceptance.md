# Preparación de aceptación humana post-corte

Estado: **pendiente**. La sonda automatizada y sus capturas sintéticas no son aceptación visual ni operativa humana. Tampoco prueban el micrófono físico. No usar datos reales, nombres, información sanitaria ni configuración privada.

## Dictado: resultado y próxima prueba

La aceptación humana previa **falló**: en Chrome no se visualizó transcripción ni explicación; en Brave se informó `No se pudo usar el micrófono (network).` y no se pudo reintentar. No se determinó una causa de seguridad ni el origen del fallo remoto de Brave.

La persona confirmó después que en Chrome «funciona genial»: **PASS humano con micrófono físico**, sin reconocimiento simulado. T4 queda **REABIERTO** para el navegador requerido: «uso Brave por defecto, asi que me serviria que funcione ahi. en chrome ya funciona». No implica aceptación visual integral.

**Compatibilidad observada:** en Brave con es-AR, permiso `granted` y contexto seguro, se registró `network` después de audio a +250 ms; el servicio de reconocimiento y la causa son desconocidos. Brave quedó no disponible en ese intento; no se afirma que esté reparado, que Internet estuviera caído, que los permisos estuvieran bloqueados ni que Chrome sea la única opción universal. El registro literal está en la tarea post-cut.

La prueba previa del diagnóstico registró 50 PASS sintéticos, sin audio ni palabras pronunciadas. No prueba el servicio remoto ni su tratamiento de privacidad o transcripciones. Los cambios nuevos del diagnóstico están sin commit y aún no están en el remoto `9b9c943`. El responsable guardará un commit local ahora; no push hasta verificar toda la funcionalidad, incluido Brave.

Próxima investigación: capacidades locales `SpeechRecognition.available`/`install`/`processLocally` y problema multilingüe es-ES/es-US dependiente de versión https://github.com/brave/brave-browser/issues/61674. La versión real de Brave es desconocida; no se promete soporte ni se autoriza descarga automática del modelo de 700 MB, cambio de flags o instalación de proveedor.

## Vista previa aislada para dictado

Desde la raíz, iniciar `node tests/post-cut-manual-preview.cjs` y abrir en Chromium la URL de bucle local que imprime. Detener el proceso con Ctrl+C al terminar. Es una vista PHP real con datos sintéticos, sin base de datos, sin IA y sin guardado: los POST reciben 405. No valida controladores ni permisos de usuarios. No introducir información personal. El reconocimiento puede enviar audio o transcripciones al proveedor del navegador: verificar su política y proceder solo con consentimiento. El navegador debe solicitar permiso real; no modificar preferencias automáticamente.

Con micrófono físico, registrar navegador y versión, sistema, fecha y resultado observado (sin grabar audio):

- Permitir micrófono, dictar «Prueba de dictado SGIEL», comprobar el texto y detener.
- Denegar permiso y registrar mensaje y recuperación; reactivar manualmente el permiso y repetir. Si no está disponible, anotar el motivo sin declarar aprobado.
- Provocar o registrar un error real disponible y comprobar la recuperación y edición manual; no simularlo para declarar aceptación.

## Recorrido pendiente

Inspeccionar escritorio y móvil y registrar dispositivo, tamaño, ruta, acciones, resultado, incidencias y persona/fecha. Revisar memoria, galería, asistencia y navegación de legajo, además de los demás módulos acordados. La vista previa cubre memoria, galería sintética y consulta de asistencia entre salas; no representa una aceptación integral. Abrir la URL impresa y usar el mismo origen con `/sgiel/memoria-anual/evidencias?id=1` y `/sgiel/asistencia?id_espacio=2&turno=Manana`. La galería usa PNG sintéticos sin metadatos; la asistencia muestra datos inventados y no permite guardar. La navegación a otros módulos no está implementada en esta vista. Para la aplicación completa hace falta un entorno controlado con datos sintéticos y autorización; no usar la base real. Según README, Laragon montado como subdirectorio usa `/SGIEL/login` y un host virtual raíz `/login`; no asumir que el entorno disponible es seguro.

Automatizado: la sonda `node tests/post-cut-viewport.cjs` comprueba rutas GET, rechazo POST, controles y ancho en escritorio y móvil; guarda capturas sintéticas temporales. No prueba permisos reales ni aceptación humana.

Resultado humano: **pendiente**. Evidencia e incidencias: pendientes de completar por quien efectúe el recorrido.
