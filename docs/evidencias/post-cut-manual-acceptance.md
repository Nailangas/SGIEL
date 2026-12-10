# Preparación de aceptación humana post-corte

Estado: **pendiente**. La sonda automatizada y sus capturas sintéticas no son aceptación visual ni operativa humana. Tampoco prueban el micrófono físico. No usar datos reales, nombres, información sanitaria ni configuración privada.

## Dictado: resultado y próxima prueba

La aceptación humana previa **falló**: en Chrome no se visualizó transcripción ni explicación; en Brave se informó `No se pudo usar el micrófono (network).` y no se pudo reintentar. No se determinó una causa de seguridad ni el origen del fallo remoto de Brave.

La prueba automatizada de la vista PHP real con eventos sintéticos pasa 43 comprobaciones, incluidas vista interina y recuperación ante errores; no utiliza micrófono ni prueba el servicio remoto. **NECESITA NUEVA PRUEBA HUMANA con micrófono físico** después del cambio; no declarar aceptación hasta observarla. Registrar mensajes y diagnóstico de origen/contexto seguro sin datos sensibles.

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
