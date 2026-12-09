# PDF-01 — diagnóstico aislado observado

El responsable informa una única ejecución en segundo plano de `php tests/pdf01-receipt-diagnostic.php`: job 3, exit 0, aproximadamente 2 segundos. La autorización de una ejecución está consumida; no reintentar ni repetir el diagnóstico anual 2024. No se acredita aceptación visual ni cierre global PDF.

## Resultado y evidencia

- Original y mutado: HTTP 200, transporte OK, A4 PASS con 2 páginas, extractor exit 0 y contenido PASS.
- Texto crudo distinto: `Emisión: 09/12/2026 20:05:09` frente a `20:05:10`. Una fecha de emisión etiquetada por texto; la comparación normalizada PASS excluye únicamente ese timestamp, sin normalización arbitraria de espacios.
- El log indica servidor detenido; no se verificó independientemente la identidad del proceso. La captura basada en archivos difiere del método histórico, por lo que no establece necesariamente la causa del fallo anterior.
- Log del trabajo: `C:/Users/naila/AppData/Local/Temp/gpmOIcYp/gentle-jobs-tY2zva/job-3.log`. Artefactos conservados, incluidos PDF, textos, cabeceras y logs: `C:/Users/naila/AppData/Local/Temp/gpmOIcYp/sgiel-pdf01-diagnostic-9f0a4a9e0e88ec8e1319ee7e`. El exit y duración provienen del informe del responsable; el log leído contiene la salida del diagnóstico.

## Uso y artefactos

- Sin argumentos: una ejecución diagnóstica; `--help` solo describe el uso. No hay opciones de ruta ni reintento.
- Crea un directorio aleatorio `sgiel-pdf01-diagnostic-*` bajo el temporal del SO y anuncia `ARTIFACTS`. Conserva ambos PDF, cabeceras, texto extraído y stdout/stderr del servidor y extractor incluso ante fallos. El responsable captura por separado stdout/stderr/exit completos del trabajo. No se borran artefactos.
- Requiere PHP CLI con PDO SQLite, cURL y `proc_open`, Composer/Dompdf instalados y `pdftotext` en PATH (en Windows también busca en `C:\laragon\bin\git\mingw64\bin`). La ejecución observada alcanzó la extracción; no se instalaron dependencias ni se utilizó configuración privada en esta actualización documental.
- Cada solicitud HTTP y extracción tiene límite de 30 s; servidor propio en `127.0.0.1`, detenido en `finally`. La reserva de puerto se libera antes de arrancar el servidor, con pequeña ventana de competencia. SQLite es en memoria; no se carga bootstrap, configuración ni DB real.

## Qué prueba y qué no

El router sintético instancia el controlador real y el modelo real, con los mismos datos sintéticos del runner histórico; un adaptador de fixture reproduce el puente de renderizado del bootstrap sin cargarlo y utiliza la plantilla y PdfService reales. Genera recibos original y mutado, conserva binarios, comprueba A4 y contenido extraído, y compara texto crudo y normalizado solo en el timestamp de emisión. Dos solicitudes son partes de una sola ejecución, no reintentos.

No ejecuta `index.php`, login, autorización real, CSRF, MySQL ni navegador; tampoco demuestra aceptación visual. No reproduce los checks del modelo y rollback ni el check histórico de borrado de temporales: la política nueva exige conservarlos. El adaptador no prueba el helper productivo directamente. Los logs y PDF son sintéticos pero deben tratarse como evidencia y preservarse.

El registro posterior en `reproduccion.md` documenta 10 checks/1 fallo histórico de igualdad textual, diferencia única de timestamp observada y stderr vacío; también registra corrección condicional y regresión posterior 10/0 con diferencias crudas cero. Ese resultado histórico es distinto del observado aquí y no prueba causa exclusiva del fallo anterior no diagnosticado en todos los entornos.
