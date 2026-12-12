# Diagnóstico acotado de aceptación real

## Resultado real acotado (job7)

El responsable ejecutó el smoke con la aplicación y servicios reales: salida 0 en 19 segundos, `smoke_ok`. Login HTTP 303, redirección y sesión confirmadas. Las 12 visitas (dashboard, asistencia, infantes, memoria anual, seguros y auditoría, cada una en escritorio y móvil) devolvieron HTTP 200, sesión conservada y sin desbordamiento horizontal; cero errores de página y cero solicitudes bloqueadas. Consultor visible.

| Consulta | HTTP | Estado | Fuentes presentes (`grounded`) | UI recibió respuesta | Tipo | Bytes | JSON |
|---|---:|---|---|---|---|---:|---|
| Guía | 200 | `answer` | sí | sí | `application/json` | 818 | válido |
| Personas únicas | 200 | `answer` | sí | sí | `application/json` | 409 | válido |

`grounded` solo indica fuentes presentes: no verifica su pertinencia ni exactitud. El conteo no se comparó independientemente con la base de datos. Este smoke no cubre todas las vistas ni operaciones CRUD y no sustituye la aceptación humana visual y operativa integral ni establece aceptación global.

## Corrección del límite global

La prueba offline `node tests/system-live-acceptance-deadline.cjs` reprodujo originalmente dos informes JSON cuando el cierre terminaba después del límite global y antes del temporizador de emergencia. Ahora comprueba un solo informe y salida no cero ante el límite, cierres iniciados una sola vez, rechazo o espera indefinida de cierre, cierre tardío y finalización normal con limpieza. Usa un proceso y navegador sintéticos sin credenciales reales ni servicios; no prueba el comportamiento del navegador real ni sustituye un smoke autenticado. El temporizador de emergencia conserva el límite adicional de cinco segundos.

## Antecedentes y uso

Ejecución autenticada inicial del responsable (job2): login 303 con redirección y sesión correctas; 12/12 visitas escritorio/móvil HTTP 200, sesión conservada y sin desbordamiento horizontal; cero errores de página y solicitudes bloqueadas. El consultor quedó pendiente, sin consultas; no hay aceptación humana ni global. El responsable ejecuta desde la raíz con la aplicación y servicios disponibles, Playwright ya instalado y Chromium disponible. `tests/helpers/browser-launch.cjs` usa `SGIEL_BROWSER_EXECUTABLE` si se configura, el Chromium local conocido si existe, o el navegador instalado de Playwright. No instalar dependencias para este diagnóstico.

En PowerShell, suministrar `SGIEL_E2E_USER` y `SGIEL_E2E_PASSWORD` como variables de entorno de la sesión mediante un mecanismo privado; no poner valores en comandos, archivos ni registros. Después ejecutar en segundo plano con el gestor habitual, capturando solamente su salida JSON sanitizada:

```powershell
node tests/system-live-acceptance.cjs
```

La base predeterminada es `http://localhost/SGIEL/`; `SGIEL_E2E_BASE` permite otra base explícita, por ejemplo `http://localhost/SGIEL/`. No se reutiliza ngrok. Falta de cualquiera de las dos credenciales termina antes de importar Playwright, iniciar navegador o acceder a la red. El proceso tiene límite de 300 segundos, con intento de cierre del navegador y hasta 5 segundos adicionales de emergencia; cada consulta espera como máximo 110 segundos para los encabezados, 10 segundos para el cuerpo y 5 segundos para la interfaz.

Diagnóstico del consultor: `views/layout/nav.php:138` y `views/layout/consultant.php:2` declaran dos elementos `[data-consultant-open]`. El locator original era ambiguo y su `isVisible()` absorbía el error como `false`; no demuestra ocultamiento por rol. Ahora se selecciona específicamente `.consultant__launcher[data-consultant-open]`. `public/consultant.js` confirma los selectores del borrador, envío y estado y los campos `status`, `answer`, `rows`, `sources` y `consulted_at`. En job3 el consultor fue visible y las 12 rutas nuevamente pasaron, pero la consulta de guía recibió HTTP 503 y el runner esperó el cuerpo hasta el límite global. La comprobación separada del responsable a `/api/tags` obtuvo ECONNREFUSED: Ollama no estaba disponible entonces; esto explica la indisponibilidad del servicio, sin demostrar la causa de la espera del cuerpo. El responsable inició el servicio existente y la comprobación posterior de `/api/tags` devolvió HTTP 200. El runner ahora limita la lectura del cuerpo, registra metadatos sanitizados y conserva 503 como fallo; el job7 posterior recibió y parseó ambos cuerpos en la aplicación real.

El recorrido usa formulario real y CSRF, un único POST de login, comprueba redirección y sesión, y visita por GET dashboard, asistencia, infantes, memoria anual, seguros y auditoría en 1280×800 y 390×844. Registra códigos de respuesta, continuidad de sesión, desbordamiento horizontal y errores JavaScript atribuidos a la etapa. Si el consultor es visible, envía por su interfaz una pregunta de guía y otra sobre infantes distintos hoy; registra HTTP, tipo de contenido clasificado, bytes del cuerpo cuando se reciben, resultado de parseo JSON, estado, existencia de fuentes y recepción en UI, sin registrar respuesta, personas ni conteos. Ante HTTP no 200 o cuerpo inaccesible se detiene después del intento acotado de comprobar la UI; la segunda consulta puede quedar pendiente. Fuentes presentes no demuestran exactitud ni fundamentación semántica; las consultas dependen de disponibilidad, permisos y configuración real.

El filtro de red solo permite GET/HEAD a rutas enumeradas y recursos públicos del mismo origen, un POST de login y hasta dos POST de consulta de solo lectura. Se bloquean navegación a otras rutas, descargas y POST adicionales; sesión y auditorías normales pueden escribir. No se ejecuta cron, PDF, gestión de cuentas ni logout. Los errores de página se sustituyen por un mensaje fijo por privacidad, por lo que no identifica el texto o línea del error histórico. No se almacenan cookies, trazas, capturas, DOM ni texto de respuestas. Un bloqueo de recursos externos puede limitar lo observado. El resultado `smoke_ok` no equivale a aceptación visual/operativa humana integral, exactitud de datos, micrófono real, ni aprobación global; cualquier interrupción o disponibilidad insuficiente queda pendiente de investigación.
