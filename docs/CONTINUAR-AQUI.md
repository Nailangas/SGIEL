# Continuar SGIEL con otra IA

**Empezar por [backlog-maestro.md](backlog-maestro.md)**: única agenda vigente, con 6 subsistemas, 56 CU, resultados acotados y aceptación integrada pendiente. El plan de cierre anterior y las fotografías de abajo son historia, no estado actual; no usar sus antiguos conteos de 43 CU ni sus pendientes superados para rehacer trabajo.

## Estado actual de reanudación

- Corte comprobado: HEAD `ef976f8`, rama `feat/functional-completion`; versionados limpios antes de esta edición. `NUL` y `odd/scratch/kitchen-b986bb3b23e4/` ajenos intactos.
- Leer el backlog y después [Specs / L65 del tracker funcional](../odd/tasks/functional-completion.md). Historia de asignaciones en los cinco propietarios, consulta CU29, pólizas versionadas y alertas por dosis ya tienen implementación acotada; no tratarlas como ausentes. L65 supera los fallos históricos de preparación/comedor/nativo, sin acreditar despliegue global.
- El backlog distingue prueba sintética, nativa del padre, independiente y aceptación. Siguen sin acreditarse integración login/index/browser, inventario real completo, dump actual/restauración y operación de arranque/scheduler. No se consultó DB ni se creó respaldo en esta unidad.
- Word/cinco Drawio/PlantUML/ZIP tienen auditoría atribuida y límites en BM-035/036; actualización externa no realizada y guard de escritura fuera de SGIEL no eludido. Preservar ZIP y cambios ajenos; no repetir validadores fallidos ni presupuestos agotados por leer este handoff.
- La recuperación histórica cubre registros disponibles/contexto del padre, no todas las transcripciones. Padre conserva revisión y entrega Git; sin push/PR implícito.

## Fotografía histórica de reanudación anterior (no vigente)

- HEAD comprobado en esta preparación: `99b452991f59201748b8809da7e88efb0d252ee5`, rama `feat/sprint-1-security`; antes de editar documentación, archivos versionados e índice limpios. Único directorio sin seguimiento: `odd/scratch/kitchen-b986bb3b23e4/`, conservado.
- El padre informa consulta de solo lectura `Database::getConexion` exit 0: MySQL 8.4.3, base `sgiel`, 25 BASE TABLES; SGIELMySQL Running. No demuestra paridad de esquema ni cierre de módulos; la afirmación anterior de 28 tablas/paridad completa quedó contradicha. No se repitió la consulta ni se ejecutó DDL en esta unidad.
- Próxima unidad funcional: [alertas por dosis pendiente](../odd/tasks/vaccine-pending-alerts.md), S1–S4 pendientes como unidad. `MedicalRecord::addVaccine` no crea/resuelve alertas vinculadas y `alerta_sistema` carece de vínculo de dosis. Esta preparación no implementa esas reglas.
- [Seguimiento de orden y reanudación](../odd/tasks/cleanup-and-resume.md): solicitud original, evidencia y límites. Conservar `SGIEL-review-s45` (13 archivos indexados, cero commits exclusivos según el padre), scratch y candidates; propiedad de `.sgiel-verify.KwvNOd` y `.sgiel-verify.ZRrZai` no verificada. No se autoriza limpieza por nombre.
- Perfil/configuración corregidos según el humano; el escritor pudo trabajar. No se cambiaron ajustes ni se diagnosticó la causa del `invalid_request` histórico.

## Fotografía histórica: T35–T37 (no es el estado actual)

- HEAD entonces comprobado: `1aad9bf`; índice principal vacío antes de T37. Las referencias anteriores a `fb17ec1` describen el último cambio funcional de alergias, no el HEAD actual.
- **Alergias reconciliadas en archivos, no desplegadas:** columnas físicas canónicas con alias públicos y cuatro severidades distintas (`Leve`, `Moderada`, `Severa Anafilaxia`, `Severa`). Migración 014 preparada, sin ejecución MySQL. Verificación independiente final: 36 alergias, 28 apto, 41 cardiogramas, 21 contrato y seis lints; incluye comprobaciones estructurales. La descripción de tres niveles más abajo es histórica y quedó superada por este candidato todavía sin commit.
- **Revisión nativa aprobada y cerrada:** candidato de alergias en `C:/laragon/www/SGIEL-review-s45`, rama `review/allergy-schema-s45`, lineage `review-bf79031b3a8d7898`. Las cuatro lentes terminaron; acknowledgement exitoso, autoridad `burned`, revisión consumida `sha256:e3b85a29b6839c7f1035fa795d8cacc039c4ee140c6eeff84e05ff665184c1d8`. No consultar STATUS después del cierre ni repetir acknowledgement/START. La aprobación no se transfiere a otro candidato y no prueba despliegue MySQL. [Evidencia terminal](evidencias/revision-alergias-diferida.md).
- **Vacunas T36 (actualización posterior):** el desfase de archivos descrito en esta fotografía fue tratado por T36: registro/transición, CHECK y migración 015/preflight preparados. L103–L104 del canónico registran 254 controles independientes en dos intentos; L110 registra sugerencias locales editables T44, no calendario exhaustivo. Esto no prueba despliegue MySQL ni alertas por dosis.
- El rechazo del registro visual del worktree no impidió inspección y START con raíz explícita. No pedir al humano abrir otra conversación ni cambiar carpetas como requisito.
- [Evidencia S45](evidencias/reconciliacion-base-datos-s45.md) y [checklist de despliegue](evidencias/despliegue-base-datos.md). No son autorización de ejecución ni aprobación de producción.

## Primeros pasos seguros

1. Leer primero el [backlog maestro vigente](backlog-maestro.md) y Specs/Log de finalización funcional; usar el plan anterior y [post-skeleton completion](../odd/tasks/post-skeleton-completion.md) para decisiones y evidencia históricas. La [especificación](project-specification.md) es una fuente falible, no prueba de implementación.
2. Inspeccionar `git status --short`, HEAD e índice. Fotografía histórica, sustituida por el estado actual de arriba: rama `feat/sprint-1-security`, commit conocido HEAD `fb17ec1` (que incorpora el registro y validación de alergias alimentarias infantiles CU-33, 5 archivos, 413+, 22-, precedido por `0e77453`, `5a7034b` de CU-35, `dbe6b75`, `9c45b3b` de CU-34, y la consolidación de continuidad en `24d2981`), índice vacío y árbol de trabajo con cambios preexistentes preservados intactos; puede haber cambiado.
3. Preservar todos los archivos y seleccionar un paquete desbloqueado del plan; derivar su superficie exacta. No hacer stage-all, reset, limpieza ni aplicar parches indiscriminadamente.
4. No reintentar automáticamente T16, diferencial CU20, T26, T27 o el ciclo agotado de CU26. Cada ciclo agotado necesita autorización humana específica y acotada. Continuar otras tareas normales sin una aprobación general por cada paso.
5. No ejecutar migraciones, pruebas amplias antiguas, Ollama ni operaciones sobre la base real al leer este handoff. No leer `.env`, `config/local.php`, `nul`, credenciales ni datos personales.

## Hechos históricos que evitan errores (reconciliar con el backlog vigente)

Las descripciones de CU-33 en `fb17ec1` conservan su alcance histórico de tres severidades; T35 y la evidencia S45 posterior incorporan cuatro valores y alias canónicos. No usar la discrepancia antigua como diagnóstico actual de archivos ni inferir aplicación de la migración 014.

- Código escrito, verificado, confirmado en Git y desplegado son estados distintos. Las pruebas históricas SQLite no acreditan MySQL ni concurrencia.
- MySQL observado era 8.4.3; aplicación de 001/002 es desconocida, 003 no establecida. Inspeccionar ledger y respaldo antes de planificar instalación nueva y actualización; nunca ejecutar 001–012 a ciegas.
- FIFO usa 72 horas por defecto **configurables**, no plazo fijo; preservar vencimientos explícitos. La migración 007 debe detenerse ante vencimientos NULL ambiguos.
- CU-33 (alergias alimentarias infantiles) cuenta con código confirmado en `fb17ec1` y 31 comprobaciones independientes PASS (`mwe80lkd-5m-xayn`: bounded SQLite + loopback HTTP, stderr 0, 4 lints; preserva 41 cardio y 28 apto). Se apoya en el dataset clínico explícito `MedicalRecord::NIVELES_ALERGIA` (`'Leve'`, `'Moderada'`, `'Severa'`), rechazando `'Severa Anafilaxia'` del DDL canónico sin coerción automática. No implementa persistencia automática de pedidos en comedor (CU-36 permanece pendiente y segregado). Discrepancia estructural conocida entre columnas de aplicación (`alergeno_prohibido`, `dieta_sustituta`, `nivel_gravedad`, `activa`) y `database/schema.sql` (`alergeno`, `menu_sustituto_indicado`, `severidad`, sin `activa`) como bloqueo para despliegue en MySQL 8.4 (segregado en T4). T34 concluida en implementación acotada; T4 pendiente, no entrega integral de CU-33 ni del Módulo 4.
- CU-35 (cardiograma infantil) cuenta con código confirmado en `5a7034b` y 41 comprobaciones independientes PASS (`mwe6xtrt-5h-ts55`: 39 comprobaciones previas (incluyen controles estructurales) + 2 estáticas de migración, stderr 0, 4 lints; no son 41 HTTP todas ni sumas acumulativas), resolviendo la duplicación de migración 013 con guardas dinámicas `INFORMATION_SCHEMA.COLUMNS` tras consumir la corrección agrupada 1 (`mwe6q9io-5g-2url`). Preserva las 28 comprobaciones de CU-34. No constituye entrega íntegra del CU-35 ni del Módulo 4: integración en MySQL 8.4, despliegue y revisión RDD nativa pendientes (segregados en T4). T33 completada en implementación acotada; T4 pendiente, no bloqueada permanentemente.
- CU-34 (apto físico infantil) cuenta con código confirmado en `9c45b3b` y 28 comprobaciones independientes PASS (`mwe5bkpa-5b-ds4y`), evitando el antiguo estado LB de partida; no obstante, no constituye entrega completa de CU ni cierre del Módulo 4: la integración en MySQL 8.4, el despliegue TLS y la revisión RDD nativa siguen pendientes (segregados en T4).
- CU26 es candidata, no terminada; CU27 no tiene ruta dedicada ni flujo integral confirmado en el alcance inspeccionado. CU29 necesita evidencia histórica, no reconstrucción inventada.
- El kiosco opera en equipo institucional; caída de internet no equivale a caída del servidor local. Cola offline futura no implementada, sin PIN en caché.
- T27 intentó una llamada local real en RED; recepción desconocida. Aislar grafo de llamadas antes de solicitar otra prueba; no quitar cURL productivo legítimo.
- La revisión nativa de CU43 fue solo para su unidad histórica. Este archivo no concede autoridad ni reinicia presupuestos.

## Durabilidad histórica (no sustituye el corte vigente)

La fotografía limpia de HEAD `99b4529` sustituye las selecciones documentales pendientes y los cambios ambientales descritos abajo. Esta nueva unidad prepara siete documentos; el padre decide revisión, selección y commit. No se efectuó stage ni entrega Git desde el escritor.

Los tres documentos de continuidad y planificación (`docs/CONTINUAR-AQUI.md`, `docs/plan-de-cierre.md` y `docs/evidencias/README.md`) fueron confirmados y preservados durablemente en el commit `24d2981`. Las actualizaciones documentales posteriores (`docs/plan-de-cierre.md`, `docs/CONTINUAR-AQUI.md` y `docs/evidencias/alergias.md`) están planificadas para commit documental selectivo del responsable (3 documentos únicamente) sin incluir cambios ambientales ajenos. Esta unidad solo documenta y no revoca autorizaciones previas de trabajo ordinario ni cambia los permisos generales del repositorio. El canónico (`odd/tasks/post-skeleton-completion.md`) contiene cambios mezclados preexistentes: excluirlo de commits documentales salvo aislamiento preciso de los hunks correspondientes. Verificar el estado antes de cambiar de máquina o IA; no publicar ni hacer push sin decisión explícita.
