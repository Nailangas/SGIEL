# CU44 — candidato aprobado sintético: aceptación visual acotada

## Alcance y procedencia

T3/S4/S5 de `odd/tasks/priority3-privacy-alerts-pdf.md`. **T3/S4 visualmente aceptados para este candidato aprobado sintético**, según evidencia posterior recibida del padre (log al final). La ejecución original preparó el candidato sin aceptación visual; se preserva abajo como historia. Esta actualización no ejecuta renders ni inspecciones nuevas. No acredita contenido real, IA, impresión física, despliegue, operación ni cierre integral.

`tests/annual-report-pdf.php` conserva, por opción explícita, los bytes exactos de la respuesta HTTP exitosa para 2026, después de todas las aserciones funcionales existentes. La fixture SQLite aislada contiene `Aprobado Oficial`, aprobación `2026-12-31 12:00:00`, contenido largo sintético con marcas CU44 INICIO/FIN; no proviene de DB viva ni de una aprobación nueva. Producción y semántica de aprobación intactas.

## Opción y seguridad

Uso: `php tests/annual-report-pdf.php [--retain-pdf=storage/annual-report-presentation-diagnostic/NAME.pdf]`.

Sin opción: limpieza temporal habitual, sin copia persistente. `--help` describe ese contrato. Solo acepta un nombre PDF directo, alfanumérico con guiones/guiones bajos, dentro del directorio indicado, relativo al repositorio (no al cwd). Rechaza rutas absolutas, traversal, subdirectorios, otras ubicaciones, extensiones y opciones desconocidas; también ancestros/enlace destino simbólicos y rutas existentes no canónicas. Entrada inválida: exit2, stdout vacío, stderr exacto `Invalid retention path.` con salto de línea, antes de fixture/salidas. La copia ocurre únicamente con cero fallos y respuesta 2026 capturada; no regenera ni transforma el PDF.

## Evidencia observada

- RED estructural antes de implementar: `php -r` sobre el runner verificó presencia de `--retain-pdf=`, `Invalid retention path.`, `realpath` y `symlink`: exit1, `FAIL: explicit retention option and confined-path guards absent`. Mismo chequeo tras implementar: exit0, PASS. No se ejecutó suite funcional en RED.
- `php -l tests/annual-report-pdf.php`: exit0, sin errores.
- Sonda CLI `php -r` con nueve entradas rechazadas (traversal, absoluta Unix/Windows, fuera del directorio, traversal interno, subdirectorio, extensión distinta, separadores Windows y opción desconocida): exit0; todas exit2/stdout vacío/stderr exacto. No inicia fixture ni servidor.
- Única ejecución funcional nueva: `php tests/annual-report-pdf.php --retain-pdf=storage/annual-report-presentation-diagnostic/synthetic-approved-2026.pdf`: exit0, **44 comprobaciones, 0 fallos**. Aserciones históricas intactas: autorización, borrador/inexistente, PDF y cabeceras, folios, contenido, UTF8, metadatos escapados, consumidores legacy y estado/contadores preservados. No reejecución de ciclos históricos agotados ni intentos de corrección.
- Candidato: `storage/annual-report-presentation-diagnostic/synthetic-approved-2026.pdf`.
- SHA-256: `d6020f822fed74746be3a6e889b349f25df7a76835e912d857af0cfcce3f7534`.
- Tamaño: **3997 bytes**; hash/tamaño reconfirmados con `php -r`/`hash_file`/`filesize` (exit0).
- Páginas: **4**, según separación de páginas de `pdftotext -layout` ya usada por las aserciones existentes; cada página tiene folio comprobado. Esto es evidencia textual funcional, no visual.
- `pdfinfo storage/annual-report-presentation-diagnostic/synthetic-approved-2026.pdf`: exit127, herramienta no disponible. No se dispone de dimensiones u otros metadatos de página independientes; no se instalaron herramientas.

## Limpieza y límites

El `finally` existente detiene el servidor y elimina fixture SQLite, PDF temporal, logs y directorio temporal del sistema. Solo se retiene el candidato autorizado; no se retienen otros años ni respuestas legacy. Sin cambios de producción, migraciones, secretos, DB viva, correo, suites amplias, staging, commit o push; trabajo ajeno preservado.

Conclusión original conservada: **S4/T3 pendiente** al retener el candidato, sin aceptación visual ni veredicto independiente entonces. Ese pendiente visual queda superado por el log posterior; no implica disposición independiente aprobada. S5 respetado en alcance acotado.

## Log — aceptación visual posterior recibida

Evidencia comunicada por el padre, no reejecutada aquí: Poppler portátil 24.08.0, `pdftoppm -png -r 144`, desde ZIP temporal descargado SHA-256 `58a6f9ae269756231d2f9aa6cba39d75fec6deacaf3c4a50683383b5f3d5a527`, sin instalación ni mutación del proyecto. Emitió `No display font for Symbol/ArialUnicode`, pero rasterizó todas las páginas correctamente; la indisponibilidad histórica de `pdfinfo` no impidió esta evidencia posterior.

Las **cuatro páginas verticales** del candidato identificado arriba renderizan: membrete, timestamp de aprobación, contenido y folios `Página 1 de 4`, `Página 2 de 4`, `Página 3 de 4`, `Página 4 de 4` legibles. El marcador literal escapado `<script>` y la firma final son legibles. Sin clipping, superposición, páginas en blanco ni cortes de página rotos observados. La repetición sintética es contenido de fixture, no defecto de layout.

**T3/S4 accepted_visual_scoped**: exportación/impresión limpia aceptada visualmente para este candidato aprobado sintético retenido, sin afirmar impresión física. Se mantienen límites de contenido real, despliegue, operación, IA y cierre/disposición paternos; no se extrapola a otros informes ni al PDF de liquidación. Actualización exclusivamente documental: sin reejecutar renders/tests, cambiar producción/artefactos/DB ni commit/push.
