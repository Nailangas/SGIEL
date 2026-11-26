# T10 — evidencia binaria PDF acotada

Cinco familias, sin añadir una sexta exportación de liquidaciones. Las pruebas usan únicamente datos sintéticos; no prueban impresión física, presentación visual ni comportamiento de navegador nativo. El servicio y las vistas no se modificaron.

| Familia | Estado observado |
|---|---|
| Personal | `php tests/pdf-personnel-kitchen-contract.php`: los cinco controles de cada modo inline/descarga pasaron para estado 0, estado 1 y vacío: cabeceras, caché, firma/EOF, cajas A4 y texto extraído. Entrada y nombre de archivo sintéticos; no se ejercitó el controlador. |
| Comedor | Mismo comando: controles binarios, cabeceras, caché y cajas A4 pasaron para poblado y vacío, ambos modos; **fallaron los cuatro controles compuestos de texto**. No se establece qué término faltó ni se acredita contenido alimentario. |
| Auditoría | OMITIDA: `tests/audit-pdf.php` carga `index.php` y `config/bootstrap.php`; contradice la restricción de no bootstrap completo. No se ejecutó. |
| Recibo de liquidación | Parent job 7 ejecutó `php tests/pdf01-receipt.php` en background: PASS 10, sin fallos. El worker anterior no disponía de herramienta de background; resultado comunicado por parent, no repetido aquí. |
| Memoria anual | Parent job 8 ejecutó `php tests/annual-report-pdf.php` en background: PASS 44, sin fallos. SQLite sintético y descarga sin generación IA; el worker anterior no disponía de herramienta de background. Resultado comunicado por parent, no repetido aquí. |

Preflight: `vendor/autoload.php` existe; PHP dispone de pdo_sqlite, curl y dom; `command -v pdftotext` → `/ucrt64/bin/pdftotext`; fallback Windows de las pruebas existentes `C:/laragon/bin/git/mingw64/bin/pdftotext.exe` existe. `command -v pdfinfo` no encontró ejecutable. Se extrajo texto con pdftotext y se comprobaron MediaBox como en el contrato existente, no impresión visual.

`php -l tests/pdf-personnel-kitchen-contract.php` → exit 0, `No syntax errors detected in tests/pdf-personnel-kitchen-contract.php`.

`php tests/pdf-personnel-kitchen-contract.php` → exit 1, `CHECKS: 51`, `FAILURES: 4`. Los cuatro fallos fueron `kitchen inline extracted synthetic content`, `kitchen download extracted synthetic content`, `kitchen-empty inline extracted synthetic content`, `kitchen-empty download extracted synthetic content`; los otros 47 controles pasaron. Stdout incluyó diez avisos `Deprecated: Function curl_close() is deprecated since 8.5, as it has no effect since PHP 8.0` en la línea 50; stderr vacío. El chequeo compuesto no identifica qué expectativa concreta falló: diagnóstico pendiente, sin corrección ni repetición por límite explícito de una ejecución. Sin PDF conservado.

Pendientes: corregir el harness de comedor bajo nueva autoridad y reproducir, revisar auditoría sin bootstrap si se autoriza una alternativa, y contrastar visual/impresión nativas. No se afirma cierre de T10 ni cobertura clínica o de controladores de personal/comedor.
