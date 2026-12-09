# Diagnóstico sintético PDF 2024 — resultado acotado

El responsable ejecutó una sola vez `php tests/annual-report-pdf-2024-diagnostic.php` en segundo plano: job 2 finalizado en 3 segundos, **exit 0**. El PDF 2024 generado y su extracción con captura por archivos funcionaron en esta ejecución. La causa histórica del fallo con pipes sigue desconocida; no se autorizó rerun.

## Resultado observado

| Indicador | Resultado informado por el responsable |
| --- | --- |
| Transporte HTTP | `TRANSPORT_FALSE: no`, `CURL_CODE: 0`, `HTTP_STATUS: 200` |
| Cabeceras | `Content-Type: application/pdf`; `Content-Disposition: attachment; filename="memoria_anual_2024.pdf"`; `Content-Length: 4372`; `Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0`; `Pragma: no-cache` |
| Respuesta | Magic PDF presente; 4372 bytes |
| `pdftotext` | exit 0; stdout 1367 bytes; stderr 0 bytes; 1 página; `EXTRACTED_2024: yes` |
| Texto extraído | Encabezado institucional, `EJERCICIO 2024`, aprobación `2024-12-31` y `Página 1 de 1` |

El job registró la advertencia de PHP 8.5 de que `curl_close()` está deprecada y no tiene efecto desde PHP 8.0 (`tests/annual-report-pdf-2024-diagnostic.php:45`). El stderr del servidor contiene únicamente líneas operativas del servidor PHP 8.5.12 y de la solicitud loopback, sin diagnósticos PHP, según la lectura del responsable.

## Evidencia conservada y límites

- Directorio temporal: `C:/Users/naila/AppData/Local/Temp/gpmOIcYp/sgiel-pdf-2024-d00939fa227c73a4`; incluye `document.pdf`, `server.stdout`, `server.stderr`, `curl.stderr`, `pdftotext.exit`, `pdftotext.stdout` y `pdftotext.stderr`.
- Log del job: `C:/Users/naila/AppData/Local/Temp/gpmOIcYp/gentle-jobs-tY2zva/job-2.log`.
- SQLite sintético y router `cli-server` de la prueba existente, con sesión sintética preseleccionada y controlador y plantilla reales; no acredita el index de producción ni la autenticación completa. Sin MySQL ni configuración privada.
- La extracción conserva argumentos, PDF de entrada y directorio de trabajo originales, pero captura stdout y stderr mediante **archivos**, no los pipes originales. No demuestra ni descarta una causa histórica específica de pipes. El contenido almacenado vacío es parte del fixture, no un defecto presumido.
- El `finally` solicita terminar y cerrar los procesos propios; después, el responsable comprobó que la conexión a 127.0.0.1:57556 fue rechazada y el puerto estaba cerrado. Esta observación no prueba por sí sola la identidad del proceso. Se conserva la evidencia.
- Sin rerun, suite original, aceptación visual, conclusión de corrección universal, cambios productivos ni reapertura de PDF-01 o revisión nativa.
