# CU53 — Guardar edición anual sin aprobar

## Alcance observado

T4/S4–S5 de `odd/tasks/annual-discard-and-alerts.md`. Fuente canónica: `docs/project-specification.md:1107`, paso 2, guardado separado de aprobación. POST `/memoria-anual/guardar`, perfil SuperAdmin en rutas y Directora activa revalidada en modelo bajo los mismos bloqueos de usuario, personal y rol del descarte. El controlador verifica CSRF y presenta errores técnicos sanitizados.

`AnnualReportAI::saveDraft(id, year, text, snapshot, actor)` bloquea la fila por identidad/año, exige Borrador Preliminar y snapshot SHA-256 de la fila completa. Solo actualiza `texto_final_editado`; conserva espacios y saltos, original IA, estado y todos los metadatos. Texto vacío o UTF-8 inválido se rechaza. Snapshot obsoleto, aprobado, descartado y en cola se rechazan sin cambios. Guardar exactamente el texto ya almacenado confirma éxito sin UPDATE ni auditoría adicional. Cambio efectivo genera un único evento `Guardar Borrador Memoria Anual`, con identificador exacto y detalle fijo `Memoria anual 2026: edición de borrador guardada sin aprobación.` para el ejercicio sintético; no copia texto, prompt, motivos ni metadatos de aprobación. Fallo de actualización o auditoría revierte la transacción.

Formulario propio, sin casilla de declaración; aprobación conserva su formulario y requisito independientes. Después de guardar, ambos editores recargan el texto almacenado escapado. No hay autoaprobación ni exportación por guardar. No se modifican generación, transporte, tiempos, cola, esquema ni protección de historia CU54. Se extrajo el bloque de autorización del descarte a un helper privado común, preservando orden, consultas, políticas y mensaje de descarte.

## Verificación realmente ejecutada

Runner único, timeout externo 30 segundos en ambas ejecuciones:

- RED: `php -d max_execution_time=30 tests/annual-report-save-draft.php`, exit 1; stderr `Error: Call to undefined method AnnualReportController::saveDraft()` antes de cambiar producto.
- GREEN: mismo comando, exit 0; stdout `OK 51 assertions; isolated CU53 public interfaces.`; sin stderr observado. Sin reintentos.
- `git diff --check && git diff --numstat && git diff -- docs/manual-usuario.md && git status --short`, exit 0. Manual exclusivamente sección 12.2: 4 líneas añadidas y 4 retiradas, resto preservado por el diff. Conteos finales se informan en el handoff.

Pruebas públicas de controlador/modelo: respuesta exacta, CSRF, actores inexistentes/no autorizados/inactivos, texto inválido, identidad/año/snapshot obsoleto, estados no editables, éxito sin declaración, no-op, auditoría exacta y rollback con triggers sintéticos. Rechazos comparan todas las filas y contadores; vista real comprueba escape, formulario separado y ausencia de guardado para estados o permisos no elegibles. Preservación de aprobación, descarte y rechazo de actores mediante helper compartido. Ruta y despacho real comprobados estructuralmente.

## Corrección acotada posterior: fallback legado

El padre comunicó una regresión comprobada: sustituir `?:` por `??` dejaba ambos editores vacíos cuando un registro legado tenía `texto_final_editado = ''`. Se restauró `?:` en los dos textareas, sin cambios de helpers ni de otros flujos. Se añadieron cuatro aserciones renderizando la vista real: cada formulario muestra el original IA escapado con edición vacía y la edición escapada cuando contiene texto no vacío.

Única ejecución autorizada de esta corrección: `php -d max_execution_time=30 tests/annual-report-save-draft.php`, timeout externo 30 s, exit 0; stdout `OK 55 assertions; isolated CU53 public interfaces.`, sin stderr observado. No se ejecutó otro RED ni hubo reintentos: el padre autorizó una sola ejecución sobre la regresión ya comprobada. Esta prueba local no reemplaza evidencia independiente.

Según el informe del padre, el setup del verificador independiente falló dos veces con **0 probes**; no se reintentó el verificador ni se reparó su entorno. El intento diferencial PRESERVE posterior se registra abajo: falló en su aserción de estado esperado del baseline y no llegó a comparar el candidato. No se declara cerrada la unidad, la revisión ni la aceptación integrada.

## Utilidad preparadora independiente CU53 (sin nueva verificación funcional)

Se agrega `scripts/prepare-cu53-verification.cjs`, inerte al importarse, para evitar el incidente de quoting del shell. Exporta builders de manifiesto y argv nativo; no instala ni modifica el harness y no sustituye herramientas de revisión del proveedor. La revisión del padre y la autorización independiente de runtime siguen pendientes; esta utilidad no reinicia límites ni constituye PASS de CU53.

Interfaz documentada (placeholders, **no ejecutada en esta unidad**):

```text
node scripts/prepare-cu53-verification.cjs --check --helper ABSOLUTE_PUBLIC_HELPER --source CANONICAL_REPO_ROOT --baseline LOWERCASE_40_HEX
node scripts/prepare-cu53-verification.cjs --prepare --helper ABSOLUTE_PUBLIC_HELPER --source CANONICAL_REPO_ROOT --baseline LOWERCASE_40_HEX
```

Exige exactamente un modo y rechaza opciones desconocidas, repetidas, valores ausentes y fragmentos de shell. El helper es una ruta absoluta pública suministrada por el llamador, comprobada como archivo regular; no se fija una versión ni ruta de perfil. `--check` valida argumentos y metadatos de ruta (raíz canónica con marcador `.git`, baseline de 40 hexadecimales minúsculos); no lee contenidos, ejecuta helper, crea scratch ni ejecuta pruebas. No comprueba existencia del commit mediante Git ni compatibilidad del helper.

Solo una futura acción explícita `--prepare`, con autorización separada, crea `fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-v-'))` y llama una vez a `spawnSync(process.execPath, [helper, source, scratch, JSON.stringify(manifest)], {shell:false, stdio:'inherit'})`. No usa heredoc, shell ni ejecuta los checks por su cuenta. Informa estado del helper sin volcar argumentos ni excepciones; stdout/stderr del helper se heredan y requieren un helper público confiable. El scratch queda para inspección/gestión del padre; esta unidad no lo creó.

Manifiesto actual: `include` contiene `tests/annual-report-save-draft.php`, `tests/annual-report-discard-differential.php` y `odd/tasks/annual-discard-and-alerts.md`; `checks` contiene `php -d max_execution_time=30 tests/annual-report-save-draft.php` y `php -d max_execution_time=30 tests/annual-report-discard-differential.php`; `baseline` es el hash recibido. Sin claves adicionales, archivos privados ni vendor. Se reemplazó el check inexistente `diff-cu53-discard.php` por la prueba real; la expectativa de manifiesto en `tests/cu53-verifier-launcher.cjs` se adaptó solo en fuente, sin volver a ejecutar sus 18 checks.

Evidencia offline de esta utilidad, con fs/spawn inyectados y sin helper, scratch real, DB, PHP, red ni startup: un RED `node tests/cu53-verifier-launcher.cjs` (timeout 30 s), exit 1 por `MODULE_NOT_FOUND` del launcher antes de crearlo; un GREEN del mismo comando (timeout 30 s), exit 0, `OK 18 checks; offline CU53 launcher; no real scratch/helper/runtime.`. Verifica separación del temporal, JSON en un único argumento, rutas con espacios, argumentos inválidos sin efectos, metadatos de raíz, `--check` sin spawn ni scratch y propagación del estado del helper simulado. No se ejecutó el CLI real con `--prepare` ni se reintentó el verificador independiente. Esta evidencia solo cubre la utilidad preparadora, no certifica S4/S5 ni el diferencial pendiente.

## Intento diferencial PRESERVE posterior — parcial

Baseline confirmado mediante `git rev-parse a929961`: `a929961d21b350a96c0ee6993f11e1a26ea78392`. La lectura de sus archivos públicos mediante `git show` confirma que **sí existe descarte**; no corresponde comparar `saveDraft`, inexistente en ese baseline. La prueba nueva `tests/annual-report-discard-differential.php` prepara dos procesos PHP separados para comparar el controlador público `discard`, autorización revalidada, respuesta HTTP/cuerpo/redirect/flash, filas completas, auditoría, contadores y cierre de transacción. Copia mínima del fixture CU53, SQLite en memoria; ningún suite previo se incluye ni ejecuta. Los casos definidos son Directora activa, usuario inactivo, personal inactivo, usuario no vinculado, función no Directora, rol no autorizado, usuario inexistente, rollback de auditoría, CSRF, snapshot obsoleto y aprobado. Solo se normaliza el timestamp generado en éxito después de validar formato y rango temporal; no se eliminan campos.

Materialización limitada a los dos archivos públicos model/controller de Git en temporal OS con nonce y marcador de propiedad; limpieza exacta de sus propios archivos en `finally`, sin recorrido recursivo. La única ejecución autorizada fue `php -d max_execution_time=30 tests/annual-report-discard-differential.php`, timeout externo 30 s, **exit 1**, sin stdout; stderr:

```text
RuntimeException: baseline child exit=1 stderr=RuntimeException: baseline active complete rows/audit/counters and transaction
```

La respuesta exacta del caso activo del baseline pasó antes de fallar la comparación de filas/auditoría/contadores/transacción. No se obtuvo diagnóstico por campo, no se ejecutó el proceso candidato ni se demostró equivalencia. Se detuvo sin corrección ni reintento conforme al presupuesto. No hay RED/GREEN: es prueba de preservación de comportamiento existente, no cambio de producto. Pendiente autorización nueva del padre para diagnosticar y corregir exclusivamente el fixture/expectativa diferencial y una nueva ejecución acotada; después, verificación independiente y disposición. No se llamó al helper real ni se reintentó el verificador.

## Corrección autorizada del orden esperado — diferencial PASS local

Tras diagnóstico exclusivamente estático, se autorizó una corrección y una ejecución: `stored()` consulta `sqlite_sequence` con `ORDER BY 1` (nombre), mientras la expectativa anexaba `log_auditoria` después de `memoria_anual_ia`. Se ordenó **solo** `$expected['sqlite_sequence']` por `name` después de añadir el contador de auditoría. No cambian filas, valores, contadores, comparación estricta ni validación/normalización temporal; tampoco producto o baseline.

Única ejecución de esta continuación: `php -d max_execution_time=30 tests/annual-report-discard-differential.php`, timeout externo 30 s, exit 0; stdout exacto:

```text
OK 63 assertions; 11 discard cases; baseline a929961d21b350a96c0ee6993f11e1a26ea78392 equals candidate; isolated PHP processes.
```

Sin stderr observado ni reintentos. Es evidencia local PRESERVE para el helper compartido de T4/S4–S5, no un nuevo RED/GREEN de producto ni prueba independiente. Se conserva arriba el fallo histórico; la equivalencia local queda ahora comprobada para los 11 casos sintéticos. No se ejecutaron suites anteriores, helper real, red ni bootstrap privado. La unidad continúa parcial respecto de verificación independiente, revisión/disposición y aceptación integrada, a cargo del padre.

## Resultado independiente vigente — T4/S4/S5

Actualización documental comunicada por el padre: verificador independiente `mwkly8np-6a-puj5`, preparador vinculado a Git válido mediante launcher Node nativo, **primera invocación exit 0**, con scratch baseline `a929961` (`a929961d21b350a96c0ee6993f11e1a26ea78392`).

- `php -d max_execution_time=30 tests/annual-report-save-draft.php`: independiente exit 0, 55 aserciones, stderr vacío.
- `php -d max_execution_time=30 tests/annual-report-discard-differential.php`: independiente exit 0, 63 aserciones y 11 casos; igualdad exacta baseline/candidato, stderr vacío.
- Disposición comunicada: **S4/S5 MET**, sin hallazgos severos. Implementación, pruebas y documentación de T4 completadas en su alcance acotado; **commit pendiente del padre**.

Este resultado supera los estados históricos de setup bloqueado/0 probes, diferencial fallido y prueba independiente pendiente conservados arriba y abajo. No elimina su historia ni suma aserciones de autor e independiente como cobertura adicional. Esta actualización no ejecutó runtime ni pruebas: transcribe con atribución el resultado independiente recibido. El alcance sigue siendo SQLite sintético: no acredita concurrencia MySQL, runtime integrado ni producción, ni cierre de M12/BM-026 o implementación de cola asíncrona.

## Límites y revisión pendiente (corte histórico anterior al resultado vigente)

SQLite en memoria, sin bootstrap privado, DB real, red, migraciones, instalación, suites anuales previas, stage ni commit. El diferencial local pasó tras la corrección autorizada del orden esperado; no reemplaza prueba independiente. Tampoco se certifican bloqueos concurrentes MySQL, navegación integrada ni producción. Dos editores independientes: primero guardar, luego revisar el contenido recargado antes de aprobar; no se sincronizan correcciones no enviadas entre formularios.

Manual conserva fuera de 12.2 las observaciones históricas de su redacción; esta unidad no reemplaza secciones ajenas. Archivos y scratch preexistentes no se tocaron; el intento diferencial creó únicamente su temporal OS propio, con limpieza protegida en `finally`. Revisión independiente posterior, disposición y aceptación integrada a cargo del padre, con atención a riesgos 2 autorización, 3 contratos anuales y 4 atomicidad. No se declara cierre de módulo, BM-026 ni cola asíncrona.
