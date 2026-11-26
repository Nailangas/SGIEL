# T10 — evidencia binaria PDF acotada

Cinco familias, sin añadir una sexta exportación de liquidaciones. Las pruebas usan únicamente datos sintéticos; no prueban impresión física, presentación visual ni comportamiento de navegador nativo. El servicio y las vistas no se modificaron.

| Familia | Estado observado |
|---|---|
| Personal | `php tests/pdf-personnel-kitchen-contract.php`: los cinco controles de cada modo inline/descarga pasaron para estado 0, estado 1 y vacío: cabeceras, caché, firma/EOF, cajas A4 y texto extraído. Entrada y nombre de archivo sintéticos; no se ejercitó el controlador. |
| Comedor | Mismo comando: controles binarios, cabeceras, caché y cajas A4 pasaron para poblado y vacío, ambos modos; **fallaron los cuatro controles compuestos de texto**. No se establece qué término faltó ni se acredita contenido alimentario. |
| Auditoría | Contrato aislado nuevo `php tests/audit-pdf-isolated-contract.php`: 8/8, controlador/modelo/servicio reales con SQLite sintético y helpers copiados desde fuente sin ejecutar bootstrap. No ejercita dispatcher ni middleware. |
| Recibo de liquidación | Parent job 7 ejecutó `php tests/pdf01-receipt.php` en background: PASS 10, sin fallos. El worker anterior no disponía de herramienta de background; resultado comunicado por parent, no repetido aquí. |
| Memoria anual | Parent job 8 ejecutó `php tests/annual-report-pdf.php` en background: PASS 44, sin fallos. SQLite sintético y descarga sin generación IA; el worker anterior no disponía de herramienta de background. Resultado comunicado por parent, no repetido aquí. |

Preflight: `vendor/autoload.php` existe; PHP dispone de pdo_sqlite, curl y dom; `command -v pdftotext` → `/ucrt64/bin/pdftotext`; fallback Windows de las pruebas existentes `C:/laragon/bin/git/mingw64/bin/pdftotext.exe` existe. `command -v pdfinfo` no encontró ejecutable. Se extrajo texto con pdftotext y se comprobaron MediaBox como en el contrato existente, no impresión visual.

`php -l tests/pdf-personnel-kitchen-contract.php` → exit 0, `No syntax errors detected in tests/pdf-personnel-kitchen-contract.php`.

`php tests/pdf-personnel-kitchen-contract.php` → exit 1, `CHECKS: 51`, `FAILURES: 4`. Los cuatro fallos fueron `kitchen inline extracted synthetic content`, `kitchen download extracted synthetic content`, `kitchen-empty inline extracted synthetic content`, `kitchen-empty download extracted synthetic content`; los otros 47 controles pasaron. Stdout incluyó diez avisos `Deprecated: Function curl_close() is deprecated since 8.5, as it has no effect since PHP 8.0` en la línea 50; stderr vacío. El chequeo compuesto no identifica qué expectativa concreta falló: diagnóstico pendiente, sin corrección ni repetición por límite explícito de una ejecución. Sin PDF conservado.

Auditoría aislada: `php -l tests/audit-pdf-isolated-contract.php` → exit 0, stdout `No syntax errors detected in tests/audit-pdf-isolated-contract.php`, stderr vacío. Una única ejecución `php tests/audit-pdf-isolated-contract.php` → exit 0, stderr vacío; stdout: `PASS filtered binary signature and EOF`, `PASS attachment and cache headers`, `PASS A4 portrait`, `PASS filtered full export independent of page`, `PASS empty filtered PDF`, `PASS inline PDF headers`, `PASS template escapes synthetic values`, `PASS cap rejection and unchanged count`, `CHECKS=8 FAILURES=0`. El stdout también identificó artefactos conservados en `C:\Users\naila\AppData\Local\Temp\gpk1KZjv\ganz8Wec/sgiel-audit-pdf-e998fdbe622d457f`: PDFs sintéticos, SQLite y logs. El escape se comprobó en HTML de plantilla, no mediante texto extraído del PDF; el límite se comprobó por rechazo en 1001 y cuenta inalterada, no por frontera 1000. El servidor invoca directamente el controlador; no demuestra autorización, dispatcher, middleware, navegador ni MySQL. La comparación de contenido usa streams PDF descomprimidos, no inspección visual.

Pendientes: corregir el harness de comedor bajo nueva autoridad y reproducir, y contrastar visual/impresión nativas. No se afirma cierre de T10 ni cobertura clínica o de controladores de personal/comedor.
