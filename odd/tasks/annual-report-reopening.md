# Reapertura auditada de memoria anual

Unidad nueva derivada de T11 de `odd/tasks/ux-findings-closure.md` (S3–S4, decisión S6).
Implementación parcial guardada en checkpoint `50bca78`, sin certificación ni entrega aprobada; migración real no aplicada. La evidencia y los límites figuran en `docs/evidencias/annual-report-reopening-contract.md`.

## Specs

S1. Decisión humana, opción y descripción exactas: 'Permitir reapertura auditada' — 'Definir una acción explícita de reapertura, con confirmación y motivo, preservando una copia del informe oficial anterior. Requiere una unidad adicional de diseño y persistencia.' Contexto de la opción: el informe oficial aprobado debe poder reabrirse explícitamente sin perder la copia oficial previa; no se presenta el diseño técnico como cita humana.

S2. Restricciones técnicas y criterios de aceptación derivados por el parent, no cita humana:

- Un informe aprobado no puede generarse ni aprobarse de nuevo antes de una reapertura auditada explícita. El rechazo de generación ocurre antes del transporte de IA. Si se aprueba durante una llamada de IA ya iniciada, la escritura posterior debe detectar la carrera y preservar el registro oficial, revirtiendo cambios; probar con stub, sin IA real.
- La reapertura conserva una instantánea utilizable para obtener el PDF oficial anterior, independiente del estado o contenido actual. Incluye JSON de la fila original completa únicamente con campos existentes del informe, sin secretos, metadatos originales de aprobación, motivo, actor que reabre y hora de reapertura. El historial es inmutable; PDF histórico conserva el texto anterior tras una nueva aprobación.
- Instantánea, cambio de estado y auditoría se realizan en una transacción atómica; ante fallo o tabla faltante se rechaza sin cambios parciales. Control optimista CAS impide duplicados por solicitud obsoleta o repetida. Tras nueva aprobación, una segunda reapertura conserva ambos oficiales, sin inventar timestamps originales.
- Solo Directora activa puede reabrir; interfaz HTTP con CSRF, confirmación y motivo. Solicitud obsoleta se rechaza sin duplicar; historial inexistente responde 404. Preservar guardado y descarte existentes del borrador.
- Inmutabilidad protegida mediante trigger SQL; demostrarla en SQLite sintético y comprobar estáticamente DDL MySQL, sin afirmar ejecución real de MySQL. No aplicar migraciones reales ni acceder a base real o configuración privada.
- Riesgo alto: (1) formato persistido, (2) autorización, (3) modelo compartido y (4) concurrencia. Requiere verifier independiente y revisión nativa aplicable; indisponibilidad actual de `odd` no constituye aprobación. El parent conserva autoridad de revisión y no hace commits de alto riesgo sin la prueba y autoridad nativa correspondientes.

## Tasks

| Unidad | Alcance y dependencia | Estado | Commit |
|---|---|---|---|
| T1core | Núcleo de dominio y persistencia: transacción, autorización, historial inmutable, CAS y guardias, con contrato SQLite sintético y evidencia. | verified_independent_native_unavailable — núcleo 31/31 y diferencial 3/3; verifier independiente MET | 50bca78, fuente sin certificar |
| T2public | Consumidor público: rutas, interfaz, CSRF y PDF histórico; depende de prueba GREEN de T1core. | partial_verifiedsubset_blocked_missingproof — HTTP 18/18 independiente, cuatro casos obligatorios sin prueba; corrección agotada | 50bca78, fuente sin certificar |

Si supera el presupuesto, T1 pasa a ser el núcleo de dominio y persistencia con pruebas y documentación; T2 es el consumidor público de ruta e interfaz, solo después de que T1 pase. Sin writers concurrentes sobre el modelo compartido. No son una agenda adicional para T11: son subunidades internas de esta implementación.

**T1 núcleo, si se divide:** transacción, snapshot, auditoría, inmutabilidad, CAS y guardias de generación/aprobación y carrera. Probar mediante frontera pública del modelo de dominio con inyección de dependencias autorizada y base sintética; sin assertions mediante APIs privadas ni acceso directo al historial como prueba de comportamiento público. Cubrir rollback y ausencia de tabla, dos ciclos oficiales, preservación de borrador, stub IA y prueba SQLite del trigger; DDL MySQL solo estático. Documentar resultado y límites.

**T2 consumidor, si se divide:** tras GREEN T1, conectar ruta y UI y verificar HTTP público real con Directora activa, CSRF, confirmación y motivo, solicitud obsoleta, 404 histórico y PDF histórico con texto anterior tras nueva aprobación. Sin IA real; preservar permisos y comportamiento existentes. Documentar y verificar independientemente.

Superficies candidatas para delegación futura, no autorización de edición en esta unidad documental: T1 `models/AnnualReportAI.php`, migración nueva `database/migrations/032_*.sql` (031 es el mayor número observado en inventario; writer debe volver a confirmar el próximo libre y elegir nombre exacto), pruebas nuevas `tests/annual-report-reopening-core-contract.php` y documentación de evidencia nueva `docs/evidencias/annual-report-reopening-contract.md`. T2 `controllers/AnnualReportController.php`, `views/reports/annual.php`, `config/routes.php`, `index.php`, pruebas nuevas `tests/annual-report-reopening-http-contract.php` y fixture nuevo `tests/fixtures/annual-report-reopening-router.php`, además de la evidencia anterior. El parent debe autorizar rutas exactas y comandos antes de cada delegación; adaptar la lista solo con su aprobación. T1 no edita rutas. `config/routes.php` comparte cambios T9 y memoria anual guardados en `50bca78`, sin certificar: preservarlos, sin checkout ni sobrescritura indiscriminada. El diseño exacto de tabla, JSON, plantilla y SQL corresponde al writer dentro del contrato, no queda congelado aquí.

## Log

L4. Metadata Git de solo lectura confirma `odd/tasks` rastreado y `odd/scratch` mixto rastreado/no rastreado; causa exacta del guard nativo no demostrada. Sin eliminar, mover, ignorar ni sortearlo. `config/routes.php` comparte cambios T9 y memoria anual sin commit; conservar ambos. T2 usó una corrección y agotó su límite; no reintentar ni fabricar cobertura. La migración 032 está preparada, no aplicada en MySQL real; sin datos reales ni push.

L3. Corte actual comunicado por el parent: verifier independiente `mwwze6qs` MET S1 y subconjunto ejercitado de S2, no S2 completo. HTTP 18, núcleo 31, guardado 55, descarte 46 y PDF anual 44: todos PASS, stderr vacío; diferencial previo 3 PASS. Faltan cuatro pruebas HTTP: escape de motivo/actor, Directora inactiva, tabla de historial ausente y guardado/descarte tras reapertura más segunda aprobación. Son pruebas no verificadas, no cuatro fallos ni defectos reproducidos. Presupuesto de corrección T2 agotado; no reiniciar ni repetir. Revisión nativa ítem 1 alto no evaluable por `odd` preexistente: UNKNOWN, sin aprobación ni candidato. Migración 032 preparada, no aplicada; sin ejecución MySQL real. Fuente local sin commit ni entrega.

L1. Decisión humana original: 'Permitir reapertura auditada' — 'Definir una acción explícita de reapertura, con confirmación y motivo, preservando una copia del informe oficial anterior. Requiere una unidad adicional de diseño y persistencia.'

L2. Restricciones del parent, no citas humanas: primero documentar la decisión y esta unidad antes de cualquier escritura de fuente; mantener T1–T12 y ubicar las subunidades dentro de T11. Sin implementación, migración aplicada, pruebas ejecutadas ni GREEN en este corte. Sin despliegue, importación, backup, base real, configuración privada, instalaciones, mutaciones de revisión o commits. La autorización de documentar no autoriza rollback ni ejecución de esta implementación.
