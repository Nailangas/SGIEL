# Ordenar y retomar SGIEL con evidencia

> Seguimiento histórico cerrado en alcance acotado; no agenda vigente. Usar el [maestro](../../docs/backlog-maestro.md). Las rutas de documentos retirados dentro de L1 son cita literal de la solicitud de aquel corte, no enlaces de navegación ni instrucciones actuales.
Objetivo: preservar el trabajo y reconciliar la continuidad antes de retomar la unidad pendiente con pruebas.
Rama: `feat/sprint-1-security`. Esta preparación documental no implementa comportamiento ni acredita cierre funcional.

## Specs
- **S1.** “Ordenar el repositorio usando Git, preservando trabajo y evidencia.”
- **S2.** “Clasificar y limpiar revisiones abandonadas y carpetas temporales
 de verificación, sin borrar nada por su nombre.”
- **S3.** “Verificar el estado real de MySQL.”
- **S4.** “Reconciliar y actualizar el plan de trabajo y la documentación.”
- **S5.** “Retomar la codificación de la siguiente unidad realmente pendiente,
 con pruebas.”
- **S6.** “No confundas propuestas con trabajo ejecutado.”

## Tasks
- **T1** — S1, S6; ruta: padre, inspección Git de solo lectura; estado: done acotado (Git organizado y entregas selectivas del padre, sin push); commits: documentación `ef4ed376e7c12ed133288bde1d8a3f13c4aabb6e`, funcionalidad `a5178fcc35d4953d8afc1a949c0ca45c01c3a685`.
- **T2** — S2, S6; ruta: padre, inventario de propiedad/cambios/referencias antes de propuesta exacta; estado: done acotado (clasificación y conservación L9); limpieza física no ejecutada, propiedad/procedencia y eventual eliminación diferidas; commit: `ef4ed376e7c12ed133288bde1d8a3f13c4aabb6e`.
- **T3** — S3, S6; ruta: padre, evidencia de consulta previa de solo lectura; estado: done acotado (lectura real: motor/base/25 tablas comprobados, no paridad); DDL/concurrencia/despliegue diferidos; commit: `ef4ed376e7c12ed133288bde1d8a3f13c4aabb6e`.
- **T4** — S4, S6; ruta: escritor documental acotado, preparación de T3 de [alertas](vaccine-pending-alerts.md); estado: done (preparación/reconciliación documental y comprobaciones estructurales entregadas); commit: `ef4ed376e7c12ed133288bde1d8a3f13c4aabb6e`.
- **T5** — S5, S6; ruta: escritor de implementación y verificación independiente en unidad posterior acotada; estado: done acotado, S1–S4 de [alertas](vaccine-pending-alerts.md) verificadas en sintético (279 PASS), revisión nativa cerrada y entrega Git del padre; sin cierre MySQL; commit: `a5178fcc35d4953d8afc1a949c0ca45c01c3a685`.

## Log
- **L1.** Solicitud original exacta de `C:/laragon/www/NAILA/Promp.txt` (fuente leída antes de preparar esta unidad):

```text
Retomá el proyecto SGIEL. Primero recuperá la memoria del proyecto
 sgiel y contrastala con Git y los documentos actuales; no tomes las
 memorias ni los planes como verdades sin verificar.

   Objetivo autorizado:
   1. Ordenar el repositorio usando Git, preservando trabajo y evidencia.
   2. Clasificar y limpiar revisiones abandonadas y carpetas temporales
 de verificación, sin borrar nada por su nombre.
   3. Verificar el estado real de MySQL.
   4. Reconciliar y actualizar el plan de trabajo y la documentación.
   5. Retomar la codificación de la siguiente unidad realmente pendiente,
 con pruebas.

   Estado observado en la sesión anterior — volver a comprobar:
   - Repositorio: C:\laragon\www\SGIEL
- Rama: feat/sprint-1-security
   - HEAD: 99b452991f59201748b8809da7e88efb0d252ee5
   - Sin cambios en archivos versionados ni en el índice.
   - Único archivo sin seguimiento detectado:
     odd/scratch/kitchen-b986bb3b23e4/fixture.sqlite
   - Servicio SGIELMySQL activo.
   - Consulta real de solo lectura mediante Database::getConexion:
     MySQL 8.4.3, base sgiel, 25 tablas.
   - La memoria anterior afirmaba 28 tablas y paridad completa: esa
 afirmación quedó contradicha y se corrigió. No hay prueba actual de
 paridad completa ni de cierre integral de los módulos.                      - No se ejecutaron migraciones ni se modificaron datos durante esa
 comprobación.

   Documentos para reconciliar:
   - docs/CONTINUAR-AQUI.md — contiene referencias atrasadas a HEAD
 1aad9bf.
   - docs/plan-de-cierre.md
   - docs/implementation-ledger.md
   - odd/tasks/post-skeleton-completion.md
   - odd/tasks/vaccine-pending-alerts.md
   - odd/deferred-backlog.md
   - Documento original, falible:
     C:\laragon\www\Documentacion en Proceso S.I.G.E.L. .md                                                                                            Memoria:                                                                  - Resumen de handoff: observación 50.                                     - Especificación de alertas de vacunas: observación 46.
   - Reconciliación de base de datos y contradicción actual: observación   48.                                                                         Leé las observaciones completas antes de usarlas o actualizarlas.

   Bloqueo técnico del escritor:
   - gentle-ai-worker falló con invalid_request antes de usar
 herramientas: cero ediciones y cero pruebas.
   - Se repitió una vez después de que actualicé los perfiles y volvió a
 fallar.
   - La definición inspeccionada asignaba:
     worker: cliproxyapi/claude-sonnet-4.6, thinking medium.
     explorer: cliproxyapi/codex-auto-review, que sí funcionaba.
   - Tengo cuota en CLIProxyAPI. La causa exacta del error no está
 establecida.
   - El harness sanitiza el error y no conserva el mensaje original en el
 resultado del subagente.
   - Revisá la configuración efectiva actual; puede haber cambiado.
   - Diagnosticá con código HTTP y error.type/code/message sanitizados.
 No expongas claves, auth.json, cabeceras, prompts ni cuerpos completos
 de solicitudes.
   - No atribuyas el error a cuota ni cambies parámetros de
 compatibilidad sin evidencia.
   - Respetá el perfil activo y su política de delegación; no uses otro
 ejecutor para saltarte una restricción.

   Limpieza:
   - Quedaron sin tocar:
     C:\laragon\www\.sgiel-verify.KwvNOd
     C:\laragon\www\.sgiel-verify.ZRrZai
     C:\laragon\www\SGIEL-review-s45
     SGIEL/odd/scratch y SGIEL/odd/candidates
   - Comprobá propiedad, cambios exclusivos, referencias y necesidad de
 conservación antes de proponer archivo o eliminación.
   - No uses git clean, reset, restore indiscriminado ni stage-all.
   - No elimines manualmente almacenamiento del proveedor en
 .git/gentle-ai.
   - La revisión nativa de alergias review-bf79031b3a8d7898 terminó
 aprobada, consumida y con autoridad burned. No consultar STATUS ni
 repetir START o acknowledgement para esa revisión.
   - No reinicies presupuestos de corrección ni verificaciones antiguas
 agotadas.
   - Presentá el alcance exacto antes de cualquier eliminación
 irreversible; preferí conservación reversible cuando corresponda.

   Siguiente unidad de código identificada como ausente:
   odd/tasks/vaccine-pending-alerts.md, Specs S1–S4.                         Confirmá primero que siga ausente en el código actual.                                                                                              Comportamiento aceptado:
   - Crear una alerta interna por cada dosis nueva registrada como
 Pendiente.
   - Vincularla por identificador persistido, nunca por coincidencia de    texto.
   - Resolverla al registrar esa misma dosis como Aplicada.
   - Mantener atomicidad, autorización, auditoría y privacidad.
   - Sin mensajes externos, inferencia de atrasos, calendario clínico
 nuevo ni backfill histórico.
   - No desplegar DDL en la base real como parte de esta unidad.
   - Usar pruebas primero cuando sean aplicables y verificación
 independiente por privacidad y atomicidad.

   En la sesión anterior no se creó odd/tasks/cleanup-and-resume.md, no
 se actualizaron documentos, no se limpió ningún archivo y no se escribió
 código. No confundas propuestas con trabajo ejecutado.

   Empezá comprobando Git, hijos activos y configuración efectiva del
 escritor. Luego reconciliá el plan y seguí con las acciones seguras
 autorizadas, sin pedirme permiso para cada transición. Si aparece un
 bloqueo real, explicá la evidencia y la decisión concreta necesaria.
```

- **L2.** Preparación actual: el humano informa perfil/configuración corregidos y autoriza continuar. Este escritor pudo leer y editar documentación; no inspeccionó ni cambió proveedor, modelo o thinking, ni establece causa del fallo histórico. Git comprobado: HEAD `99b452991f59201748b8809da7e88efb0d252ee5`, rama `feat/sprint-1-security`, índice/archivos versionados limpios antes de editar; único directorio sin seguimiento informado por status: `odd/scratch/kitchen-b986bb3b23e4/`.
- **L3.** Evidencia aportada por el padre, no repetida por el escritor: consulta `Database::getConexion` exit 0, MySQL 8.4.3, base `sgiel`, 25 BASE TABLES; servicio SGIELMySQL Running. Contradice 28 tablas/paridad completa, pero no acredita esquema compatible ni módulos terminados. Memorias 46/48/50 referidas por la solicitud no fueron releídas ni actualizadas por este escritor; no se presentan como verificación propia.
- **L4.** Conservación: el padre comprobó 13 archivos indexados y cero commits exclusivos en `SGIEL-review-s45`; no es descartable por ese conteo. Propiedad de las dos carpetas hermanas `.sgiel-verify.*` no verificada. Se conservan revisión, scratch y candidates; ninguna limpieza, movimiento, archivo o eliminación ejecutados. Autoridad de alergias consumida/burned, sin consulta ni reinicio; presupuestos históricos intactos.
- **L5.** Lectura de `MedicalRecord::addVaccine` y `database/schema.sql`: hay registro/transición de dosis y auditoría, pero no creación/resolución de alerta vinculada; `alerta_sistema` no tiene vínculo persistido de dosis. Próxima unidad: S1–S4 de alertas, no implementada aquí. Se reconciliaron las seis rutas solicitadas conservando logs históricos. Solo verificación estructural documental; sin pruebas funcionales, DB real, DDL, revisión nativa ni entrega Git. Hijos activos y configuración efectiva quedan bajo control del padre, no comprobados por esta unidad.
- **L6.** Decisión humana: «Aprobar el aislamiento del runner y continuar». Ampliación exacta `tests/database-contract.php` limitada a retirar conexión/consultas reales automáticas y conservar comprobaciones estructurales/SQLite; MySQL explícitamente no ejecutado. Specs previas intactas.
- **L7.** T5: implementación acotada de alertas por ID persistido; mensaje genérico sin datos médicos/identidad, nueva Pendiente crea una, aplicar misma dosis resuelve solo la enlazada, legado sin vínculo no se reporta resuelto. RED exit 255 y GREEN 28 controles; siete regresiones exit 0 (84/5/28/36/28/41/29). Migración/preflight 016 preparados, nunca ejecutados. Sin consultas reales, limpieza, stage, commit, revisión nativa ni reset de presupuestos; T2/T3 de alertas siguen pendientes.
- **L8.** Última instrucción humana: «ya lo modifique, continua trabajando ;Reparar Claude es probable que la indentación en el archivo YAML no haya quedado exacta, o que Antigravity no esté enviando el parámetro thinking de forma compatible con la versión de API que traduce el proxy». Padre informa YAML con indentación válida y éxito actual del escritor: ejecutor funcional, no causa histórica establecida. Agentes no cambiaron configuración/thinking. Verificador `mwgzjw1h-5-jjkx`: S1–S4 de alertas cumplidas en sintético, 279 PASS, cuatro lints/diffcheck exit 0; seis regresiones médicas baseline coincidieron en stdout/exit; spot del padre 28 PASS. T2 de alertas done, T3 pendiente; sin ejecución SQL/MySQL ni prueba de concurrencia. Preparación/reconciliación documental completadas, entrega Git pendiente.
- **L9.** Clasificación del explorador `mwgztzbd-6-xwm8`, aportada por el padre: `.sgiel-verify.KwvNOd` y `.sgiel-verify.ZRrZai` contienen estructura work/cache/tmp/home y copia de aplicación, pero procedencia y evidencia exclusiva desconocidas: conservar. `SGIEL-review-s45`: worktree enlazado, 13 archivos indexados y cero commits exclusivos; conservar pendiente comparación del índice. `odd/scratch`: fixtures versionados mezclados con fixture kitchen sin seguimiento; `kitchen-emission` referencia scratch, conservar. `odd/candidates`: parches/manifiestos/fuentes versionados con referencias durables, conservación intencional. T2 clasificación completada con esta disposición; ninguna eliminación/movimiento/limpieza física ejecutados, propiedad/procedencia sin resolver. Metadatos reales solo acreditan 25 tablas, no paridad. Presupuestos y autoridad burned intactos.
- **L10.** Entrega del padre: documentación `ef4ed376e7c12ed133288bde1d8a3f13c4aabb6e`, funcionalidad `a5178fcc35d4953d8afc1a949c0ca45c01c3a685`, sin push. Revisión nativa exacta de funcionalidad con base `ef4ed376e7c12ed133288bde1d8a3f13c4aabb6e`, `committedOnly`; cuatro revisores risk/resilience/readability/reliability, sin hallazgos devueltos. Operación `acknowledge-approved`, status `closed`, outcome `native-approved-acknowledgement-completed`; lineage `review-3d0242362bca6dbb`; target `sha256:f65e6facb2680c51877bb04eea3d2b9e862ecd2459757d6bb0648f20e49b6803`; consumed_revision `sha256:deb30b335f79d233a53641b3e83b10731a5d9df0a9175c20b4c5f4c47ad67858`; authority `burned`; burn_evidence `gentle-ai.review-acknowledged/v1`. Nunca consultar STATUS ni repetir START/acknowledgement de la revisión consumida; no transfiere aprobación a otro candidato. Objetivos T1–T5 cerrados en alcance autorizado: organización Git, clasificación con conservación sin limpieza física, lectura de 25 tablas sin paridad, documentación y unidad sintética entregadas. Propiedad/eliminación de artefactos y DDL/MySQL real/concurrencia/despliegue siguen diferidos, no realizados ni cierre global de SGIEL/módulo. No quedan tareas nuevas dentro de este ciclo acotado; evidencia final documental pendiente únicamente de commit del padre.
