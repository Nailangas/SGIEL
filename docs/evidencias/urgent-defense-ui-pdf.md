# Evidencia parcial de interfaz y PDF — cierre urgente

La evidencia corresponde a los archivos actuales del árbol de trabajo, con T1 en `2e8bbc2`. No se ejecutó `tests/http.php` ni se usó la base productiva.

- `node tests/modal-focus-contract.cjs`: 14 comprobaciones, 0 fallos; fixture sintético, no confirma los dos roles en sesión real.
- `php tests/pdf01-receipt.php`: 10 comprobaciones, 0 fallos; recibo PDF real, dos páginas A4, sin diagnósticos en stderr.
- `php tests/pdf-personnel-kitchen-contract.php`: 51 comprobaciones, 0 fallos; nómina y cocina en PDF, firmas, contenido extraído y cajas A4; no comprueba foliado explícito.
- `php tests/annual-report-pdf.php`: 44 comprobaciones, 0 fallos; memoria anual PDF, texto extraído y foliado en cada página; sin diagnósticos PHP del servidor.
- `php tests/audit-pdf-isolated-contract.php`: 9 comprobaciones, 0 fallos; PDF de auditoría y caja A4, sin prueba explícita de todas las páginas ni revisión de diagnósticos del servidor. El contrato conserva artefactos temporales fuera del repositorio.

- `node tests/urgent-defense-ui.cjs`: antes del ajuste, 36 comprobaciones aprobadas y 2 fallidas en contraste del selector oscuro; después, 38 aprobadas y 0 fallidas. Incluye escritorio autenticado de ambos roles y recorrido móvil Auxiliar con POST y confirmación visible. La transición del color de fondo dejaba temporalmente texto claro sobre fondo claro; se eliminó esa transición del selector de tema.

- `php -l tests/urgent-defense-pdfs.php`: sin errores de sintaxis.
- `php tests/urgent-defense-pdfs.php`: 20 comprobaciones, 0 fallos. Contexto sintético directo sobre las cuatro plantillas oficiales y la ruta institucional de `PdfService` utilizada por la memoria anual; cada PDF comienza con `%PDF-`, termina en `%%EOF`, conserva las marcas inicial y final del contenido extenso y no produjo diagnósticos PHP capturados. Conteo individual de objetos `/Type /Page`: recibo 4, cocina 4, personal 4, auditoría 3 y memoria anual 3 páginas (cada uno ≥2). No se ejercitan aquí controladores ni HTTP; las verificaciones anteriores se reportan como evidencia previa, no se reejecutaron en esta unidad.

## Cierre acotado y verificación independiente

La verificación independiente confirmó UI 38/38, modal 14/14 y PDF 20/20 sobre el candidato `2e8bbc2` más cambios. La preparación mediante copia Git aislada falló; las pruebas se ejecutaron directamente en el espacio de trabajo con entorno limpio y SQLite seguro. Esto no demuestra preservación del baseline.

El contraste cubre controles muestreados mediante colores sólidos computados, no una inspección exhaustiva. En móvil se comprobaron controles clave, no todos los controles ni todos los recorridos. El nuevo contrato PDF prueba plantillas y servicio directamente, sin cobertura HTTP de controladores; el conteo de páginas no sustituye la revisión manual de saltos, que permanece sin verificar. Por ello T2 se cierra con alcance acotado, no como aceptación manual integral de S3.

La revisión nativa `review-cc181b2cd259ff48` fue APPROVED; ACK consumido para target `7ea70db34c5c0defd326a4496c112c03210de6ad9ede4337b7ede912e03d9457` y revisión `b4a21ca75ed842bdcf37cda1bab1922bee31a25640f9111109af8ce7e2000467`. Señaló como advertencias no bloqueantes la ruta fija de Chromium y la limpieza cuando el servidor ya terminó; no se corrigieron en esta revisión. El commit de T2 queda pendiente del padre.
