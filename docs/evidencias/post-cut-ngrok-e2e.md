# E2E autenticado ngrok — evidencia y pendientes

## Resultado posterior y diagnóstico local

El responsable informó un único login corregido exitoso con `andrea.motte`: dashboard, asistencia e infantes de escritorio PASS; memoria anual FAIL `ROUTE_MEMORIA JAVASCRIPT_ERROR`. No se repitió login ni se inspeccionaron datos reales en este diagnóstico. El contador de errores de la prueba autenticada es acumulativo, por lo que la ruta donde se detectó el fallo no identifica necesariamente dónde se originó la excepción.

`node tests/post-cut-annual-js-diagnostic.cjs`: vista anual real con datos sintéticos, servidor propio de loopback y navegador headless con las mismas opciones, escritorio 1280×800: HTTP 200, título y ancho correctos, **0 pageerror**. No se reprodujo la excepción, por lo tanto no hay mensaje ni línea identificados. Esta vista sin autenticación y sin las navegaciones previas no equivale a la sesión real; no descarta errores dependientes de datos, sesión o rutas anteriores. No se afirma PASS autenticado de memoria ni de móvil; T5 y la aceptación humana siguen pendientes. Sin cambios de código de aplicación.

## Cobertura sintética posterior y siguiente diagnóstico

El responsable observó en el job 37 `node tests/post-cut-annual-layout-js.cjs`: exit 0; en escritorio y móvil, HTTP 200, heading true, page_errors 0, blocked_requests 0 y http_failures 0; **NOT_REPRODUCED**. Usa datos anuales sintéticos con header, navegación, footer y assets reales. La prueba anterior solo de vista carecía de layout; esta cobertura cierra únicamente esa brecha. No prueba controlador de producción, autenticación, DB real, navegación precedente ni micrófono físico; el origen del error JavaScript acumulativo real sigue desconocido. No se afirma corrección de bug ni T5 completo. Los tres PASS de escritorio con `andrea.motte` pertenecen a la ejecución anterior, no a una ejecución nueva.

En calendario real se observó MySQL `42000`, driver `1142`; el usuario eligió que un administrador lo resuelva humanamente. No hubo reintento SQL ni cambio de permisos en este diagnóstico.

Siguiente paso: en la sesión humana, revisar manualmente la consola del navegador para identificar el primer error y la ruta donde se origina, sin iniciar sesión automáticamente de nuevo. Registrar solo el diagnóstico mínimo, sin credenciales, secretos, transcripciones, audio ni DOM personal. Siguen pendientes la investigación del error real y el recorrido visual y operativo humano integral en escritorio y móvil; no hay aceptación global oficial.

## Preparación histórica

No se ejecutó login remoto ni hay PASS autenticado. `tests/ngrok-authenticated-e2e.cjs` usa un contexto nuevo aislado, una sola solicitud POST de login y la cuenta fija `andrea.motte`. El responsable confirmó que el usuario exacto mostrado en la cápsula de sesión y el control de salida son la prueba de identidad disponible. Nunca se guarda contraseña, cookie, traza, respuesta ni captura.

Ejecución únicamente por el responsable, tras inyectar efímeramente `SGIEL_E2E_PASSWORD` en el entorno: `node tests/ngrok-authenticated-e2e.cjs`. La variable es obligatoria antes de iniciar el navegador. Ante rechazo, redirección no permitida, cambio obligatorio de contraseña o petición fuera de alcance, detenerse; no reintentar ni cambiar credenciales.

Alcance: lectura por interfaz pública en escritorio y móvil: dashboard, asistencia, infantes, memoria anual, seguros y auditoría. La ruta de evidencias se omite sin identificador autorizado. Se valida un campo sin enviar formulario; no hay micrófono físico, audio, IA ni PDF. Sesión y consultas pueden registrar auditoría: no se afirma ausencia global de escrituras. Sin gestión de cuentas, cambios de contraseña, cron ni modificaciones de registros. Se protege el usuario canónico `naila.lesiw` y la grafía histórica `nailalesiw`. La comprobación automatizada no reemplaza aceptación humana.
