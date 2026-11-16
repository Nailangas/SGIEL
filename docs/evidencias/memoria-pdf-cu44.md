# CU44 — aceptación sintética de memoria PDF

Unidad T10, S22/S24 de `odd/tasks/functional-completion.md`; agenda única: [BM-028](../backlog-maestro.md#bm-028), dependencias BM-027 y BM-030. No cierra MVP ni aceptación integrada; S23 pertenece a CU08 y no se modifica aquí.

## Cambio y contrato

Motor Dompdf existente conservado, sin instalación. PdfService agrega parámetro final opcional `pageNumbers=false` a `renderHtml` y `render`; únicamente AnnualReportController activa `Página N de TOTAL`. Los consumidores anteriores conservan orientación, contenido y disposición sin foliado. Todas las respuestas del servicio endurecen caché a `private, no-store, no-cache, must-revalidate, max-age=0` y `Pragma: no-cache`. Fecha de aprobación escapada igual que contenido; metadatos no se interpretan como HTML.

No se introduce una nueva política de reparación de datos: memoria inexistente/borrador devuelve404 exacto `Memoria aprobada no encontrada.`; un registro aprobado vacío ya existente produce el documento institucional vacío. UTF-8 inválido en texto se omite por el htmlspecialchars existente, sin diagnóstico PHP; aprobación normal de texto vacío no forma parte de este cambio. No afirmar recuperación del contenido malformado.

## Prueba pública aislada

`php tests/annual-report-pdf.php` usa middleware AuthMiddleware y Usuario reales, roles de ruta reales, controlador/modelo/servicio reales y vendor instalado. No carga bootstrap, Database, local.php, index ni invoca generación IA. SQLite nueva en temporal OS, usuarios/binding sintéticos, servidor loopback propio y teardown propio. Autenticación de sesión inyectada: no acredita login/index real ni concurrencia nativa. Compara todas las filas de todas las tablas sintéticas y sqlite_sequence después de rechazos y descargas; no modifica aprobación ni auditoría.

Comprueba anónimo303/login, pedagógico403 exacto, inactivo303/login; borrador/inexistente404; descarga200 con firma PDF/EOF, tipo, disposición/nombre exactos, Content-Length, caché, contenido escapado, fecha escapada, lectura sin efectos y numeración en todas las páginas extraídas del PDF real (fixture larga: cuatro páginas). `pdftotext -enc UTF-8 -layout` exige salida sin stderr. Preserva descarga e inline/landscape sin foliado mediante interfaz pública del servicio.

## Evidencia del escritor

- Preparación inicial: exit1,0 checks; serialización JSON rechazó bytes UTF-8 intencionalmente inválidos. Teardown conservó PDOStatement y dejó residual indicado abajo. Corrección agrupada1: snapshot binario seguro con serialize y liberación del statement.
- RED antes de fuente: `php tests/annual-report-pdf.php` exit1,44 checks/13 FAIL. Fallaron cuatro cachés no-store, cuatro folios, fecha literal y cuatro verificaciones de contenido por encoding del extractor (estas últimas no eran defecto de producto). Resto31 PASS; sin stderr de comando observado.
- Primera implementación: mismo comando exit1,44 checks/8 FAIL; caché/fecha correctas, extractor ambiental no UTF-8. Corrección agrupada2: fijar `-enc UTF-8`, no relajar contenido/acentos.
- GREEN/PRESERVE con diferencial temporal: mismo comando exit0,46 checks/0 FAIL, stderr vacío. En esa ejecución el runner extrajo exclusivamente `HEAD:services/PdfService.php` a su temporal propio; comparó PDF real del servicio anterior/nuevo para download e inline: status, texto, MediaBox, Content-Type y Content-Disposition idénticos. Caché es diferencia intencional; bytes completos no se comparan por IDs/metadatos PDF. No ejecuta controladores consumidores completos (CU17 excluido). Luego se retiró del runner la lectura Git: las pruebas permanentes no dependen del historial.
- Candidato final sin dependencia Git: `php tests/annual-report-pdf.php` exit0,44 checks/0 FAIL,44 líneas PASS, stderr vacío. `php -l tests/annual-report-pdf.php`, `php -l services/PdfService.php`, `php -l controllers/AnnualReportController.php`: exit0, stdout `No syntax errors detected in <archivo>`, stderr vacío. `git diff --check -- services/PdfService.php controllers/AnnualReportController.php tests/annual-report-pdf.php docs/evidencias/memoria-pdf-cu44.md`: exit0, stdout/stderr vacíos.
- Presupuesto propio conservador2/2 correcciones agrupadas consumidas, sin reiniciar históricos.

## Límites y visual

No hay rasterizador disponible: búsqueda `command -v pdftotext; command -v pdftoppm; command -v mutool` encontró solo `/ucrt64/bin/pdftotext` y terminó exit1 por herramientas restantes ausentes. No se acredita inspección visual, clipping, superposición ni navegador. Extracción textual/paginación no sustituyen aceptación visual S24; queda pendiente con BM-028/BM-030, no otro backlog.

Risk: cambio de encabezados compartido afecta deliberadamente caché de todos los consumidores; foliado es opt-in. Validación sintética no demuestra autorización dentro del controlador invocado sin middleware ni despliegue real. No DB real, privados, IA, correo, red externa, rutas/index/schema ni fixtures globales modificados.

Residual de primera preparación (no limpiado después): `C:/Users/naila/AppData/Local/Temp/gp303rMn/gag2bltA/sgiel-cu44-8a85cbcb7de93092/fixture.sqlite`. Solo datos sintéticos; padre decide retirada. Ejecuciones posteriores retiraron sus temporales propios.
