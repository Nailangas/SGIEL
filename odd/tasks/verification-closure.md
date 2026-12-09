# Verificación y cierre acotado

Seguimiento de la solicitud en el orden humano 2, 3, 1, 4, 5, 6; comenzar por T1 sin anticipar resultados.
Esta preparación documental no ejecuta verificaciones ni autoriza eludir guardas o modificar producto por la autorización diagnóstica.

## Specs

- **S1.** «okey, realiza de 2,3,1,4,5,6. y actualiza el archivo @docs/CONTINUAR-AQUI.md».
- **S2.** PDF-01: «Una ejecución diagnóstica aislada». «Conservar PDF, salida y errores; sin cambios productivos ni reintento automático. No repetir el diagnóstico anual 2024.»
- **S3.** Migraciones: «Preparar y probar una cadena descartable». «Recomendado: investigar la línea base, preparar la prueba y ejecutarla solo si puede hacerse sin omitir migraciones ni debilitar guardas; nunca sobre la base real.»
- **S4.** Limpieza: «Solo residuos confirmados». «Recomendado: inventariar y borrar únicamente temporales o archivos accidentales comprobados. Conservar código, documentación, PDF y logs de evidencia.»

### Contexto y límites de interpretación

La lista numerada anterior se informó con estos significados, no como cita textual de la lista: 2 verificar PDF; 3 cadena completa de migraciones descartable; 1 integración de seis módulos; 4 revisión nativa; 5 commits Git locales; 6 limpieza de residuos confirmados. Las aclaraciones S2–S4 delimitan esas acciones y no reinician presupuestos o autoridad existentes.

El diagnóstico anual 2024 ya consumió su ejecución: no repetirlo. Preservar autoridad clínica y de revisión, demás presupuestos y evidencia existentes. La preparación de una cadena descartable no autoriza omitir migraciones, debilitar guardas ni usar la base real. Aislamiento diagnóstico/de pruebas: riesgo ninguno salvo que se toquen contratos compartidos; la autorización diagnóstica no aprueba cambios productivos.

Pronóstico incierto: aproximadamente 300–600 líneas escritas, según la cadena de migraciones. Estrategia de entrega: consultar ante riesgo; commits locales autorizados, no push. Cada resultado requiere evidencia propia y no implica aceptación global.

## Tasks

- **T1** — S1, S2; diagnóstico acotado completado, sin repetir anual 2024; commit: `81259002ea9440dedebfbb9a1dfc2978c76a8105`.
- **T2** — S1, S3; ejecución de cadena descartable completada en alcance acotado; commit: `644ed97`.
- **T3** — S1; estado: partial, pendientes prueba end-to-end integrada y aceptación visual humana; commit acotado: `81259002ea9440dedebfbb9a1dfc2978c76a8105`.
- **T4** — S1; estado: blocked por error de runtime Windows DACL, actor desconocido; requiere diagnóstico del proveedor, sin reintento automático. Aprobación observada, consumo no confirmado.
- **T5** — S1; estado: done_local; commits selectivos `81259002ea9440dedebfbb9a1dfc2978c76a8105`, `644ed97` y seguimiento `8d4b518`. Sin push ni autorización de entrega inferida.
- **T6** — S1, S4; estado: blocked por prohibición de borrado del worker, sin eludirla; cero eliminados.

## Log

- **L15.** El responsable informa commit local de seguimiento `8d4b518`, dos documentos y 79 adiciones; assess pasivo, `reviewDue=false`. HEAD informado `8d4b518`, 13 commits adelante, sin push. Corrección de L14: el inventario no se completó; enlaces y tipos pendientes de verificar antes de cualquier borrado.

- **L12.** El responsable informa dos commits locales selectivos: `81259002ea9440dedebfbb9a1dfc2978c76a8105` (`test(acceptance): preserve PDF diagnostics validate fixture`, ocho archivos, 312 líneas de diff) y `644ed97` (`test(migrations): canonical 001048`, dos archivos, 144 adiciones), sin incluir seguros concurrentes ni documentación ajena. Seguimiento documental aún pendiente de commit. T3 sigue parcial, sin prueba end-to-end integrada ni aceptación visual de los seis módulos.
- **L13.** T4: revisión solicitada sobre commits propios desde `9a9c083102b97947437b55a917b2ff1dbde48696` hasta `644ed97`. El primer intento con base abreviada fue rechazado sin mutación; con SHA completo, el run devolvió `Windows DACL validation failed: ace-flags`. INSPECT posterior del rango exacto informó CURRENT TARGET aprobado: autoridad `review-626b4278f51072d3`, revisión `960669dbfe1c373c2ca1925abd32f5eb6d003dd125ecb06565d83b4c36ac9b3d`, target `2c7c84d63582790641a78fa627c5f093786bdaa5ade1ec3e483f966e3a7c768f`, tier high, 456 líneas, presupuesto de corrección 200; siguiente paso exacto `acknowledge-approved`. El único forecast parcial de INSPECT indicó paso 1 `execute`, descripción `approved acknowledgement required`, comunicado al humano. El responsable ejecutó una vez ese reconocimiento y recibió el mismo error DACL; no hay prueba de consumo exitoso. Estado aprobado observado, consumo no confirmado: no declarar revisión cerrada ni aprobación de entrega. STOP: sin retry automático, reset, recuperación ni cambio de ACL; actor desconocido, requiere diagnóstico del proveedor. El run fallido no devolvió pronósticos ni advisories.
- **L14.** T6: cero elementos eliminados; `.phpunit.cache` es caché configurada; pendiente de verificar enlaces y tipos antes de cualquier borrado. Prohibición de borrado del worker vigente, sin workaround ni bypass.

- **L11.** T3/S1 parcial: responsable confirma PHPUnit job 6, 20 tests/138 assertions PASS; teléfono 8 PASS y Salas 51 PASS con única corrección autorizada consumida. `IntegrityAndPdoIsolationTest` quedó excluido por dependencia de DB real; no hay prueba de navegador ni DB real en esos resultados. Faltan integración end-to-end de seis módulos y aceptación visual humana. T4: inspección nativa de workspace informó `ready`, target `sha256:8c2c9c2fdf2e0739489c3c9d8b1166ea33e3ae96abc5c3727ce86601983965bc`, pero incluye cuatro archivos concurrentes ajenos: `controllers/InsuranceIncidentController.php`, `models/InsuranceIncident.php`, `views/insurance/incidents.php`, `views/reports/incidents.php`. El responsable no inició revisión, no se creó autoridad ni se pidió consentimiento; espera candidato aislado. T5: commits locales selectivos de unidad antes del selector de revisión solo de commits, dependencia técnica y no autorización de entrega; sin push. T6: limpieza desconocida pendiente, prohibición de borrado del worker preservada.

- **L10.** T3/S1: Autorización humana: «Corregir fixture y comprobar una vez»: «Solo tests/space-capacity.php: aportar el actor y DB sintéticos que exige el permiso actual, conservar las aserciones y ejecutar una vez. Sin cambiar permisos ni producto.» RED informado por el responsable (job 5): exit 1, CHECKS 51 FAILURES 1, FAIL navigation SuperAdmin; los otros 50 PASS. Tras corregir únicamente el fixture con SQLite en memoria y actor activo validado por AdminAccessPolicy real, `php -l tests/space-capacity.php` pasó y la única ejecución autorizada `php tests/space-capacity.php` terminó exit 0, CHECKS 51 FAILURES 0; los 51 controles PASS, incluidas ambas navegaciones. La herramienta presenta stdout/stderr combinados; no mostró diagnósticos, sin separación independiente de stderr. PHPUnit job 6 informado por el responsable: 20 tests, 138 assertions PASS; teléfono 8 PASS informado, no reejecutados. Alcance sintético aislado, sin cambios de permisos/producto ni PASS integrado global.

- **L9.** T2/S1, S3: responsable informa job 4 exit 0 (~12 s); log registra creación, baseline y 001–048 con exit 0, sin omisiones, y cierre del handle del servidor. PASS de ejecución descartable acotado, sin acreditar equivalencia final, restauración ni despliegue; artefactos y límites en `docs/evidencias/mysql-migration-chain-diagnostic.md`. T2 done_scoped; T3 en curso.
- **L8.** T2/S1, S3: probe de una ejecución preparado con baseline histórico y manifiesto 001–048; ejecución y resultado PENDIENTES del responsable. Sin SQL, servidor ni prueba acreditada; detalles en `docs/evidencias/mysql-migration-chain-diagnostic.md`.
- **L7.** T2/S1, S3: inventario estático 001–048, línea base histórica candidata y conflicto del ledger previo en 047 documentados en `docs/evidencias/mysql-migration-chain-diagnostic.md`. No se preparó ni ejecutó probe: confinamiento y cadena completa no demostrados, guardas intactas; sin SQL ni base real. T2 parcial, no acreditada la prueba requerida.
- **L6.** T1/S1–S2: el responsable informa job 3 exit 0 en aproximadamente 2 s; original y mutado HTTP 200, A4 y contenido PASS, extracción exit 0 y comparación normalizada PASS. Autorización consumida, sin reintento ni aceptación visual/global; artefactos y límites en `docs/evidencias/pdf01-receipt-diagnostic.md`. T2 pasa a investigación en curso.
- **L5.** T1/S1–S2: fuente de diagnóstico PDF-01 preparada; ejecución y resultado pendientes del responsable. Conservar PDF, stdout, stderr y exit; sin reintento ni repetición anual 2024. Véase `docs/evidencias/pdf01-receipt-diagnostic.md`.
- **L1.** Solicitud humana: «okey, realiza de 2,3,1,4,5,6. y actualiza el archivo @docs/CONTINUAR-AQUI.md».
- **L2.** Respuesta posterior PDF-01: «Una ejecución diagnóstica aislada»; «Conservar PDF, salida y errores; sin cambios productivos ni reintento automático. No repetir el diagnóstico anual 2024.»
- **L3.** Respuesta posterior migraciones: «Preparar y probar una cadena descartable»; «Recomendado: investigar la línea base, preparar la prueba y ejecutarla solo si puede hacerse sin omitir migraciones ni debilitar guardas; nunca sobre la base real.»
- **L4.** Respuesta posterior limpieza: «Solo residuos confirmados»; «Recomendado: inventariar y borrar únicamente temporales o archivos accidentales comprobados. Conservar código, documentación, PDF y logs de evidencia.»
