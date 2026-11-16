# Backlog maestro de SGIEL

## Contrato de continuidad y alcance

Inventario canónico de resultados y trabajo futuro: **6 subsistemas, 56 CU únicos**. Este archivo sustituye como agenda vigente las listas de [plan de cierre](plan-de-cierre.md), [diferidos](../odd/deferred-backlog.md) y [ledger](implementation-ledger.md), sin borrar su historia ni alterar las decisiones de los trackers. No crear otra lista paralela: enlazar los IDs BM de este documento. El antiguo «100% / 43 CU» es una afirmación histórica superada, no aceptación global.

Corte vigente T20/S32–S35 (L76; evidencia L75): T18/T19 implementados acotados, prueba nativa022/integración pendiente; T20 done_evidence_only. [Recibo](evidencias/liquidacion-recibo-contrato.md): escritor26 PASS modelo/template y HTTP7 PASS (RED9 checks/5 fallos, corrección1/2 para aceptación HTTP); pertenencia/snapshots nuevos exactos, legado solo agregados,022/schema preparados NO aplicados.503 genérico exacto deliberado sin efectos, catch global extraído en fixture, no index/auth real; controlador permitido para diagnóstico intacto. [Clínica CU28](evidencias/legajo-resumen-clinico-cu28.md):47 PASS escritor, corrección propia1/2; no clínico60 preservado. Independiente `mwiqitai-t-ozo2` UNA vez26/47/60 PASS, lints/diff0 sin defecto funcional accionable; señalamiento de mensaje022 resuelto por aceptación HTTP del mismo escritor, no por cambio de respuesta. Padre job4 mismos26+7+47 exit0/~3s cleanup yes. Discrepancia de nombres de preparación del padre corregida explícitamente en S35/tabla y L75, sin rename ni aprobación humana retroactiva. `/infantes/medica` mantiene lectura completa preexistente para Auxiliar FUERA DE ALCANCE intacta: no claim RBAC clínico global. Sin native022/DB real/concurrencia/chequeo global médico/login-index/visual; assess/run untracked no disponibles, sin linaje/consentimiento/aprobación. Padre comunica commits locales `67aae09` (T18 recibo exacto/nueva022/schema,329 líneas) y `99895fc` (T19 proyección clínica,288 líneas), sin push; documentación T20 pendiente del padre. Versionado no acredita aplicación022 ni aceptación integrada. BM-012/BM-014 y CU16/17/25/28 Parcial; CU20 separado y recuentos intactos.

Antecedente T17/S22,S28–S31 (L73), comunicado por el padre: `9f505f6`, commit de prueba verificada pendiente del padre. T15 bloqueada por falta de pertenencia histórica exacta de jornadas, sin producto/tests ni defecto público reproducido; T16 FUNCIONAL CU25/CU28 done_scoped no clínico60 PASS escritor/padre, S30 parcial por decisión clínica pendiente. T17 done_evidence_only, no cierre de requisitos. BM-012/BM-014 y CU16/17/25/28 siguen Parcial; recuentos sin cambios. Incidente de lectura del trabajador reconocido en L73 sin contenido de respaldo ni más lecturas. Padre conserva notificación/memoria/Git; no se afirma persistencia ni notificación de CU completados. BM-028 visual bloqueado y presupuestos históricos intactos.

Antecedente de corte, no estado vigente: inventario documental original T8, S1/S2 de [finalización funcional](../odd/tasks/functional-completion.md); sus Specs y autorizaciones siguen mandando. Corte vigente T13–T14/S22,S25,S27 (L71): cron38 PASS escritor/padre; parámetros70 PASS escritor/padre y supervisor de cleanup PASS tras UNA corrección adicional autorizada y consumida. Padre comunica HEAD `7feee1c` (303 líneas, runner y evidencia parámetros), cron `9250f4c` (243 líneas) y evidencias/docs/tracker `3faf95c`; este seguimiento posterior pendiente del padre, no cierre MVP. T13 done_scoped sintético y T14 done_evidence_only, sin prueba independiente atribuida. Versionados limpios antes de esta edición; solo NUL/scratch desconocidos untracked preservados. El corte T11/S22–S24 queda como antecedente: padre comunica commits `a510737` (CU08, 150 líneas) y `98ee180` (CU44, 163 líneas), verificados según L67 del tracker. BM-007/BM-028 permanecen Parcial; no cierre MVP. El corte anterior `ef976f8` y sus seis commits / 53 archivos son historia, no un recuento actual. En el corte histórico T11 había cambios preexistentes del tracker, preservados entonces; `NUL` y `odd/scratch/kitchen-b986bb3b23e4/` ajenos intactos. No se ejecutaron funciones, DB, exportaciones ni instalaciones en este cierre documental.

**Límite de recuperación:** se consolidaron los registros públicos del proyecto disponibles y el contexto de memoria Engram 59 aportado por el padre, reconciliado con L65. No están accesibles todas las transcripciones históricas de conversaciones ni todas las notas privadas; no se afirma haber recuperado todos los mensajes. La memoria 53 y las fotografías antiguas quedan subordinadas a 59/L65 en los puntos expresamente superados. Una ausencia de prueba no es ausencia funcional.

### Fuentes y atribución

- **F:** [tracker funcional](../odd/tasks/functional-completion.md), especialmente L65 y antecedentes L13, L16, L27–31, L39, L49, L51–59. Resultados recibidos de sus autores/verificadores, no reejecutados aquí.
- **H:** [tracker post-esqueleto](../odd/tasks/post-skeleton-completion.md), ledger y plan históricos. Preservan decisiones, presupuestos y resultados por candidato; no son certificados actuales de despliegue.
- **D:** [diferidos](../odd/deferred-backlog.md), [diseño offline](../to%20do/device-offline-registration.md), [contingencia](contingencia-manual-kiosco.md), [bibliotecas reutilizables](reusable-libraries.md), [arranque Windows](windows-startup.md).
- **C:** inspección estática actual de [rutas](../config/routes.php), [tema](../public/theme.js), [PDF](../services/PdfService.php), [IA](../models/AnnualReportAI.php) y [automatizaciones](../models/CronAutomations.php). Prueba de presencia/contrato visible, no runtime.
- **A:** auditoría externa comunicada por el padre, verificadores `mwik1oqg-2h-4ozy` / `mwikemcl-2j-u7gv`; Word, cinco Drawio, bloques PlantUML y ZIP. Sin acceso ni escritura externa de este escritor. Catálogo exacto de la sección CATALOGO procede del Word/manifiesto público verificado por ellos, no de los títulos antiguos de 43 CU.

Cierre T11/L67 atribuido al padre: independiente `mwink7yh-8-30yt` leyó tracker completo/fuentes/runners y no encontró defecto accionable; lints/diff exit0. Primera preparación Windows/tmp corregida con Node `os.tmpdir()`, no retry de producto. Padre job1 ejecutó ambos runners exit0/~2s. RED/GREEN/PRESERVE e historial de correcciones permanecen en las evidencias CU08/CU44; ambos límites locales2/2 consumidos. Assess/run no disponibles por declaración untracked aun con cuatro rutas previstas explícitas; no se creó linaje, aprobación ni consentimiento. Sin prueba de DB real/privados/login-index/despliegue. Residuales exteriores propios del escritor/verificador identificados en L67, preservados sin lectura/limpieza; desconocidos NUL/scratch intactos. Esta consolidación no añade tareas ni cambia estados BM/CU o recuentos.

Antecedente T14/L69–L70 atribuido al padre, superado para T13 por L71 debajo: [cron](evidencias/cron-mvp-aceptacion.md)38 PASS primer intento del escritor,0/2 correcciones; padre `php tests/cron-mvp-acceptance.php`38 PASS exit0/stderr vacío. T12 done_scoped, commit `9250f4c` (243 líneas, padre), con evidencias/docs/tracker `3faf95c`; acceptance-only sin cambio productivo; riesgo ninguno para la unidad test-only, sin prueba independiente atribuida ni nueva requerida. [Parámetros](evidencias/parametros-mvp-aceptacion.md)70 PASS finales solo escritor; T13 bloqueada por `exit(1)` en catch antes de finally (`tests/settings-mvp-acceptance.php:207`, informado por padre). Dos fallos iniciales pudieron retener servidores loopback/temporales propios; PID/rutas no aportados, no inspeccionados ni limpiados.2/2 agotado, sin retry autorizado: ciclo de vida incompleto impide entregar el runner como completo. Propuesta humana NO autorizada: MISMO escritor `mwio7jk7-d-64gn`, SOLO `tests/settings-mvp-acceptance.php` y `docs/evidencias/parametros-mvp-aceptacion.md`, máximo UNA corrección agrupada para teardown garantizado antes de exit y reporte de PID/rutas propios; runner PHP/lint/diff y fixture aislada deliberadamente fallida para demostrar cleanup, comando exacto de fixture por delimitar por el padre antes de autorizar. T14 done_evidence_only tras comprobación documental; assess nativo indisponible por declaración untracked, sin linaje/consentimiento. Sin prueba independiente nueva ni cambio de estados/recuentos; BM-028 visual bloqueado preservado.

Continuación vigente T13–T14/L71 atribuida al padre: humano literal «si autorizo, por favor aplica las funciones de git» autorizó exactamente UNA corrección agrupada adicional, completada por continuación del mismo trabajador `mwior81h-g-9i2z`. Catch retiene exitcode; exit DESPUÉS de finally y vida del proceso propio revisados por padre. Supervisor `--self-test-cleanup`: RED exit1 sin servidor iniciado ni fuga deliberada; GREEN exit0 con hijo exit1 esperado y stderr exacto `Controlled cleanup failure.\n`; PID propio detenido, socket cerrado y temporal retirado. Normal70 PASS exit0/stderr vacío. Padre job2 `php tests/settings-mvp-acceptance.php && php tests/settings-mvp-acceptance.php --self-test-cleanup` exit0/~2s,70 PASS, tres cleanup yes y supervisor PASS. T13 done_scoped sintético, T14 done_evidence_only; `7feee1c` contiene runner y evidencia, no producción/DB real/aceptación global. Históricos2/2 intactos y adicional1/1 consumido: no más correcciones. Residuos potenciales históricos NO inspeccionados ni limpiados; solo ejecuciones propias actuales acreditadas limpias. BM-002 permanece Parcial por integración/nativo y consumidores inventariados estáticamente, no todos recorridos en runtime; estados/recuentos intactos. Assess nativo indisponible por declaración untracked, sin linaje/aprobación/consentimiento. BM-028 visual pendiente intacto; sin nuevas pruebas en esta edición.

### Lectura de estados y prioridades

Los únicos estados de tareas y cobertura son **Completado**, **Parcial**, **Pendiente**. Completado significa resultado **acotado** descrito y atribuido, no CU aceptado integralmente, módulo entregado ni instalación real. Parcial significa implementación/evidencia existente con brecha específica. Pendiente significa resultado futuro no obtenido; cuando es falta de prueba se dice expresamente. Cada acción futura tiene un solo dueño BM; las filas de CU son enlaces, no nuevas tareas. P0: seguridad/recuperación/aceptación necesaria; P1: cierre funcional/documental; P2: evolución posterior. Prioridad no concede autorización ni reinicia ciclos.

## Lista única de resultados y trabajo futuro

Las columnas «restante / aceptación» y «depende» delimitan trabajo: para unidades Completado, no repetir implementación; la aceptación integrada se concentra en los BM enlazados.

### M1 — Seguridad

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-001"></a>BM-001 | Base web: login/logout, roles, CSRF y auditoría consultable (CU01/02/05) | Completado | P0 | H/ledger: `22a1043`, `05edee9`, `24b4398`, `fd7de4c`; C rutas presentes | Resultado histórico de implementación, no navegador autenticado actual; aceptación exclusivamente BM-030 | BM-030 para cierre |
| <a id="bm-002"></a>BM-002 | Parámetros versionados, auditoría y consumidores (CU04) | Parcial | P1 | H `b3f3864`, `5b53efd`; F L41/L71 y [aceptación parámetros](evidencias/parametros-mvp-aceptacion.md), `7feee1c` (303 líneas):70 PASS escritor/padre y supervisor cleanup PASS; T13 done_scoped sintético, sin independiente ni cambio productivo | Teardown ante fallo corregido: exit después de finally, PID propio detenido/socket cerrado/temporal retirado. Históricos2/2 intactos y adicional1/1 consumido, sin más correcciones. Distinguir inventario estático de consumidores de recorridos runtime:70 no acepta todos los consumidores; prueba nativa pendiente. Integración pendiente; aplicar solo con BM-032. No quitar required por inferencia | BM-030, BM-032 |
| <a id="bm-003"></a>BM-003 | Recuperación propia por correo de acceso web (CU03) | Pendiente | P0 | A catálogo: previsto; D mezclaba recuperación/PIN; C sin flujo dedicado de recuperación por correo en rutas | Decidir canal, proveedor, entrega y ciclo de token/credencial, privacidad y abuso; implementar y probar solo tras decisión. No enviar correos espontáneos ni aprovisionar secretos | Decisión humana de canal; BM-004 |
| <a id="bm-004"></a>BM-004 | Restablecimiento administrativo de cuenta web y revocación (CU56) | Parcial | P0 | [Evidencia web](evidencias/restablecimiento-cuenta-web.md), H T16: 31 autor + 37 kiosco; regresión falló en fixture, no defecto confirmado de aplicación | Validar actor activo en transacción, CAS/concurrencia, restablecimiento propio, cambio obligatorio, revocación real de sesiones y auditoría; independiente pendiente. No confundir con CU03 ni PIN | Nuevo ciclo acotado por padre; BM-032 (006), BM-030 |
| <a id="bm-005"></a>BM-005 | Restablecimiento de PIN de fichaje separado (CU45) | Completado | P0 | H/plan: `78a5d84`, alcance independiente acotado; C `/personal/pin` | No rehacer como recuperación web; sesión/terminal/legado en BM-030 y operación en BM-033 | BM-030, BM-033 para cierre |

### M2 — Personal y custodia

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-006"></a>BM-006 | Buscar, registrar y dar de baja personal (CU06/07/09) | Completado | P1 | H/ledger `a18c3fb`, `4a054da`, `09b1931`, `1a38855`: registro85 HTTP y baja109 HTTP, alcances históricos; hash/auditoría/archivo lógico | No repetir ABM; integración y permisos actuales en BM-030; historial de mutadores ya BM-010 | BM-030 para cierre |
| <a id="bm-007"></a>BM-007 | Edición de personal y continuidad de borrador inválido (CU08) | Parcial | P2 | H `79e4945`, 100 HTTP históricos; T9/L67 `a510737` (150 líneas), [evidencia draft](evidencias/personal-borrador-cu08.md): draft implementado/verificado; independiente `mwink7yh-8-30yt`57 PASS exit0, padre job1 exit0 | Subtarea draft completada en alcance sintético; edición válida y transiciones de rol preservadas. Snapshot obsoleto secuencial NO prueba carrera: concurrencia real y aceptación integrada pendientes. No reimplementar la base ni reiniciar presupuesto2/2 agotado | Delimitación acotada del padre; BM-030 |
| <a id="bm-008"></a>BM-008 | Disponibilidad de auxiliar y enlace externo (CU10) | Parcial | P1 | H/ledger: grilla autenticada/configuración implementadas; C `/disponibilidad`; A DeepLink JWT pendiente | Resolver/implementar enlace DeepLink JWT del contrato, expiración/uso/autorización y pruebas; preservar grilla y liberación de asignaciones. No sustituir sesiones globales por JWT | BM-002, decisión/delimitación del enlace, BM-030 |
| <a id="bm-009"></a>BM-009 | Aviso de ausencia y revisión de cancelación (CU11) | Completado | P1 | H/plan: 22 alta + 22 revisión independientes, regresión208 histórica; sala requiere suplente hasta decisión | Resultado sintético acotado; no sumar suites como funciones. Datos heredados/concurrencia/integración en BM-030 | BM-010, BM-030 para cierre |
| <a id="bm-010"></a>BM-010 | Historia de las cinco vías de mutación de asignación y consulta CU29 | Completado | P0 | F L54–59/L65: CU12:31 independiente, consumidores124 independiente, CU29:35 independiente; [historial](evidencias/historial-asignaciones.md), [custodia](evidencias/custodia-historica-cu29.md) | Cinco propietarios implementados: RoomShiftAssignment, ensureDirectoraCustody de InfantAttendance, AuxiliaryAvailability, NoticeOfAbsence (save/confirmCancellation), PersonnelDeactivation. No volver a pedir historia faltante; mutación efectiva en transacción, no-op sin evento, desconocido sin backfill. Concurrencia nativa de todos los propietarios solo BM-031 | BM-031, BM-030 para cierre |
| <a id="bm-011"></a>BM-011 | Entrada/salida, jornada inconclusa y rechazo de reapertura (CU13/14/15) | Parcial | P0 | H `6a57d2e`; F L38–39: escritor50 y spot padre50, parámetros16 autor; estática independiente sin hallazgos, runtime específico pendiente | Obtener prueba independiente del rechazo409 `Su jornada ya está cerrada.` sin efectos y preservación; terminal, TLS y sesión real en BM-030/033; no atribuir prueba específica independiente a la suite amplia239 | BM-030, BM-033; ciclos históricos intactos |
| <a id="bm-012"></a>BM-012 | Liquidación con tarifa histórica y recibo (CU16/17) | Parcial | P1 | H/ledger: bloqueo por inconclusa y recibo A4 no fiscal implementados;153 HTTP acumulativos históricos; F T18–T20/L75, S32; [recibo](evidencias/liquidacion-recibo-contrato.md): escritor26+7 HTTP PASS, independiente26 PASS, padre26+7 PASS; corrección1/2 | Implementados membresías/snapshots nuevos exactos, legado solo totales congelados y detalle histórico no disponible; sin backfill/rango inferido. Bloqueo/tarifa/rollback aceptados sintéticamente;022/schema preparados NO aplicados.503 genérico exacto deliberado sin efectos (HTTP7 del escritor/padre, no independiente). HTML/CSS A4 no fiscal imprimible, no PDF binario ni prueba por PdfService. Prueba nativa022, concurrencia, login/index, visual e integración pendientes; no repetir implementación por falta de despliegue | BM-011, BM-028, BM-030 |

### M3 — Infantes y FIFO

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-013"></a>BM-013 | Búsqueda, alta de tutor y sala (CU18/19/21) | Completado | P1 | H `656137f` tutor43 y `3455fec` sala75 acumulativas independientes; ledger búsqueda/paginación; C rutas | Mantener relaciones 3FN/identidad; pruebas globales de estos flujos únicamente BM-030 | BM-030 para cierre |
| <a id="bm-014"></a>BM-014 | Edición tutor/datos de infante y legajo (CU20/25/28) | Parcial | P0 | H CU20 contacto179 y DNI187 independientes históricos; `71dc538` CU25 parcial; F T16 FUNCIONAL/L73 y [evidencia no clínica](evidencias/infante-edicion-legajo-contrato.md):60 PASS finales `mwipmgrq-n-a50r`, padre job3 exit0/~2s60 PASS; prueba verificada pendiente de commit del padre | Slice no clínico aceptado sintéticamente, sin cambios productivos ni independiente: controladores/vistas/rutas reales, auth de fixture, no middleware real. Teardown normal/fallo procesos detenidos/socket cerrado/temporal retirado; deprecación inicial corregida1/2 propio, históricos intactos. S33 resuelve la política del legajo: T19/L75 [clínica CU28](evidencias/legajo-resumen-clinico-cu28.md) implementada47 PASS escritor/independiente/padre, corrección propia1/2; independiente también60 no clínico PASS. Directora operativa completo, Auxiliar preventivo sin diagnósticos/estudios, otros roles existentes sin clínica nueva; auditoría preservada. Integración pendiente; /infantes/medica conserva lectura completa preexistente para Auxiliar FUERA DE ALCANCE intacta, no afirmar RBAC clínico global. CU20/diferencial compartido pendiente sin repetir preparación agotada; no fabricar historia ni confundir T16 funcional con histórico CU56 | Ciclo específico CU20 por padre; BM-030 |
| <a id="bm-015"></a>BM-015 | Observaciones pedagógicas append-only (CU55) | Completado | P1 | H T17:220 acumulativas independientes, autor desde servidor; C `/infantes/observaciones` | No agregar edición/borrado por inferencia. Dependencia CU20 e integración actual solo BM-014/030 | BM-014, BM-030 para cierre |
| <a id="bm-016"></a>BM-016 | Encolado, confirmación manual, matrícula y baja individual (CU22/23/24/26) | Completado | P0 | F T1/L13:52 HTTP/27 regresión/diferencial independientes, nativo27/index8 inspeccionados, no reejecutados por independiente; CU26 L16:42 HTTP/diferencial42/27 independiente. Commits `647f356`, `3a16d02` | Guardas FIFO/reserva/cupo preservadas; CU23 confirma sin consumir cupo físico. `wa.me` manual: automatizar WhatsApp no es alcance sin nueva decisión. Rechazo por index real y snapshots completos siguen límite de BM-030 | BM-002, BM-030 para cierre |
| <a id="bm-017"></a>BM-017 | Traslado, baja y reactivación en lote (CU27/46/47) | Completado | P0 | F L27–31:63 HTTP/42 archivo/27 reservas/diferencial independientes; escritor nativo13, contraste MySQL solo lectura independiente; [lotes](evidencias/operaciones-infantiles-lote.md) | Traslado y reactivación crean matrícula nueva conservando origen/historia/capacidad atómica; no repetir como CU27 genérico antiguo. Nativo no independientemente reejecutado; despliegue018 y global en BM-032/030 | BM-016, BM-030, BM-032 para cierre |

### M4 — Salud 3FN y comedor

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-018"></a>BM-018 | Proveniencia inmutable por operación de asistencia (CU30) | Completado | P0 | F L51/L65: asistencia16, custodia13, comedor71 y raciones6 independientes limpios;019 nativo acotado en BM-031 | Cada operación conserva actor/asignación, rectificación no borra anterior, legado desconocido sin inferencia. Timeout/manifest anteriores resueltos, no bloqueos actuales. No duplicar con historia de asignación BM-010 | BM-010, BM-031, BM-030 para cierre |
| <a id="bm-019"></a>BM-019 | Componentes clínicos y contrato 3FN (CU31/32/33/34/35) | Completado | P0 | H/plan/ledger: ficha170 independiente, vacunas254 en dos intentos, alergia36+contrato21, apto28, cardio41 con alcances distintos; [vacunas](evidencias/vacunas.md), [alergias](evidencias/alergias.md) | Registro y transición conservados, severidades distintas sin coerción; inmunidad de historia/auditoría sin datos clínicos. No son sumas de cobertura ni prueba de todo MySQL actual. Aceptación médica/privacidad/despliegue solo BM-030/032 | BM-030, BM-032 para cierre |
| <a id="bm-020"></a>BM-020 | Alertas de vacuna pendiente por dosis (CU32, extensión vinculada) | Completado | P1 | Contexto padre Engram59/H: `a5178fcc`, 279 sintéticas PASS y revisión cerrada atribuida al tracker de [alertas por dosis](../odd/tasks/vaccine-pending-alerts.md) | Vínculo id de dosis y resolución de la misma dosis implementados; reemplaza el viejo «faltan alertas» del plan/ledger. No equivale a calendario clínico exhaustivo ni alertas CU50 | BM-019, BM-030/032 para cierre |
| <a id="bm-021"></a>BM-021 | Emisión explícita de comedor y tablero de consulta (CU36/52) | Completado | P0 | F L51/L65:71 emisión +6 raciones independientes; C rutas GET `/comedor`, POST `/comedor/emitir` | GET consulta sin emisión; POST auditado/CSRF/actor activo, sin información clínica en auditoría. Prueba visual/integrada y operación en BM-030, no volver al cruce automático histórico como contrato vigente | BM-018, BM-019, BM-030 para cierre |

### M5 — Seguros

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-022"></a>BM-022 | Alta, modificación y renovación versionada (CU37/48/49) | Completado | P0 | F L53/L65: independiente core31/HTTP56; nativo padre68 conjunto incluye dos transacciones InsurancePolicy bloqueadas, un éxito/un stale exacto, una versión/auditoría; [pólizas](evidencias/polizas-versionadas.md) | Número estable, snapshots inmutables y actor activo transaccional implementados.31 no sustituye32 histórico. No declarar falta de actualizar/renovar; aceptación visual/index/despliegue en BM-030/032 | BM-031, BM-030, BM-032 para cierre |

### M6 — Alertas automáticas, memoria e IA

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-023"></a>BM-023 | Alertas de seguro, cierre de jornadas y expiración FIFO (CU38/40/41) | Parcial | P1 | C CronAutomations y H parámetros seguro16 independiente histórico; F reservas27/diferencial; T12/L69–70 `9250f4c` (243 líneas), docs/tracker `3faf95c`, [cron MVP](evidencias/cron-mvp-aceptacion.md):38 PASS primer escritor0/2 y padre38 PASS exit0/stderr vacío, sin cambios productivos ni prueba independiente nueva | Aceptación sintética acotada de repetición/idempotencia, transiciones y calendario cumplida; integración y prueba nativa pendientes, scheduler instalado no demostrado, solo BM-033. CU38 no incluye CU50 por nombre de helper; CU39/BM-024 sin cambio semántico | BM-002, BM-016, BM-022, BM-033 |
| <a id="bm-024"></a>BM-024 | Semántica de inasistencias reiteradas (CU39) | Parcial | P1 | C checkRepeatedAbsences cuenta ausencias acumuladas; comentario dice consecutivas; H/plan exige contraste | Leer contrato canónico y decidir si acumuladas o racha/ventana/justificación; no afirmar bug solo por comentario. Después pruebas de límites/deduplicación y corrección solo si procede | Contraste canónico por padre; BM-002, BM-030 |
| <a id="bm-025"></a>BM-025 | Alertas previstas de apto vencido y omisión de asistencia (CU50/51) | Pendiente | P1 | A catálogo previsto; C cron ejecuta CU38/39/40/41, no estos flujos específicos | Delimitar umbrales, destinatarios, ausencia de registro vs ausencia física, repetición/resolución y privacidad; implementar con pruebas después del contrato. No confundir CU50 con registro CU34 ni dosis BM-020 | Decisión/contrato, BM-018/019, BM-033 |
| <a id="bm-026"></a>BM-026 | Generación IA y guardado autónomo de borrador (CU42/53) | Parcial | P1 | C AnnualReportAI: métricas agregadas, transporte inyectable, generación/UPSERT; no ruta de guardado autónomo/cola en C rutas. F L49 escritor239/30 PASS sin warnings, no independiente global | CU53 permite edición al aprobar pero falta guardar revisión sin aprobar; cola/asíncrono pendiente. Resolver política15s del contrato vs default45s configurable; preservar métricas anónimas y aprobación humana. Transporte real T27 recepción desconocida: no llamar Ollama sin aislamiento/autorización | Decisión timeout/cola; BM-002, BM-030 |
| <a id="bm-027"></a>BM-027 | Declaración humana de aprobación (CU43) | Completado | P0 | H `39f101e`:208 HTTP independientes para RN09; F L40/L49:30 autor/spot, redirect never refuta caída; C approve exige declaración | No rehacer declaración ni convertir revisión histórica en aprobación global. Contrato integral y exportación en BM-026/028/030 | BM-026, BM-028, BM-030 para cierre |
| <a id="bm-028"></a>BM-028 | Motor PDF y descarga de memoria aprobada (CU44) | Parcial | P1 | T10/L67 `98ee180` (163 líneas), [evidencia PDF](evidencias/memoria-pdf-cu44.md): independiente `mwink7yh-8-30yt`44 checks/0 FAIL exit0, padre job1 exit0; `/memoria-anual/pdf`, motor Dompdf existente preservado | Binario, autorización/estado aprobado, contenido/foliado y caché verificados sintéticamente. Falta aceptación visual: solo pdftotext, sin rasterizador ni evidencia de clipping/superposición; no sustituirla por extracción textual. Integración pendiente; motor no reinstalar, recibo CU17 solo BM-012. Presupuesto2/2 agotado | BM-027, BM-030 |
| <a id="bm-029"></a>BM-029 | Descartar borrador anual (CU54) | Pendiente | P1 | A previsto; C no ruta/operación dedicada en fuentes inspeccionadas | Definir descarte de borrador vs documento aprobado, autorización/auditoría/concurrencia; implementar flujo público y prueba de rechazo sin efectos | Decisión/contrato, BM-026 |

### Transversales — aceptación, operación, documentación y evolución

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-030"></a>BM-030 | Aceptación integrada de los seis subsistemas | Pendiente | P0 | F L65: login/index/browser, privacidad runtime e integración global no acreditados; F L49 suite239/30 solo autor | Único dueño del cierre global: journeys autenticados sintéticos por roles, permisos/CSRF/sesiones, auditoría y rollback; datos clínicos sin divulgación, flujos cruzados y revisión aplicable del candidato exacto. Trazar56 CU con excepciones explícitamente aceptadas; no convertir BM Completado en entrega institucional | Unidades aplicables, BM-031/032/033/035; decisiones abiertas |
| <a id="bm-031"></a>BM-031 | Esquema021 reconstruible y prueba nativa acotada de historiales | Completado | P0 | F L65 padre job7:68 PASS/0, MySQL8.4.3 desechable, schema completo021+2 triggers; bytes019/020/021 originales y subconjunto constraints. Independiente `mwigklmc-28-5nu7`:10 estructurales, NO full native | Concurrencia InsurancePolicy pública y helper AssignmentHistory con llamador sintético, NO cinco propietarios nativos; rollback filas/historia/auditoría, AUTO_INCREMENT admite huecos. No repetir harness como si siguiera roto. Prueba restante de propietarios/constraints exhaustivos se incorpora a BM-030, no instalación real | BM-030 para cierre |
| <a id="bm-032"></a>BM-032 | Inventario real, exportación única y restauración actual verificable | Pendiente | P0 | F L65: schema rebuild válido, dump único posible pero ningún dump actual creado; H despliegue016/017 restaurado en `ff7996d`/`7ee9222`/`38b2259` = unidad histórica completada | Operador autorizado inventaría migraciones/esquema/grants reales sin exponer privados; nuevo respaldo y restauración íntegra aislada con estructura/datos/triggers/rutinas/eventos pertinentes; comparar e inventariar antes de aplicar pendientes (incluida018). Nunca ejecutar001–021 a ciegas ni suponer todas aplicadas por rebuild | Operador/ventana/permisos/respaldo; padre coordina |
| <a id="bm-033"></a>BM-033 | Operación real: arranque, scheduler, TLS y retención | Pendiente | P0 | D windows-startup: Engram/MySQL configurados y Running entonces; Apache registrado Stopped entonces con standalone activo. Estado presente no comprobado en esta unidad | Inspección autorizada actual antes de asumir continuidad; transición sin procesos duplicados, ensayo real pre-login tras autorización de reinicio, scheduler con horario efectivo/log/idempotencia, TLS/topología y monitoreo. Decidir retención/cifrado/acceso/responsable de respaldos e historia conforme normativa, no inventar plazo legal | Responsable operativo; BM-032; autorización específica |
| <a id="bm-034"></a>BM-034 | Contingencia manual del kiosco documentada | Completado | P0 | F L39 y D manual: timeout = resultado desconocido, no reenvío ciego, papel mínimo sin credenciales y revisión directiva | Documento completado, no sincroniza papel ni inventa jornadas pasadas. Aceptación operacional y rechazo seguro con fallos reales controlados en BM-030/033 | BM-030/033 para cierre |
| <a id="bm-035"></a>BM-035 | Validación y actualización final Word + cinco Drawio/PlantUML | Parcial | P1 | A:56 IDs, seis módulos, nativos editables y conteos abajo; check2725 PASS, unit3 PASS, routes60/56 sin omitidos; full validate exit2 timeout; granularidad exit1 | Resolver contrato de validadores y preservación con pruebas; completar validador nativo y render visual/TOC sin rerun ciego. Actualización externa pendiente, BLOQUEADA por guard de raíz SGIEL; no bypass ni afirmación de edición. Padre obtiene delegación con superficies efectivas o entrega aquí instrucciones editables | Decisión de contrato/preservación, permiso externo efectivo; BM-030 para cierre |
| <a id="bm-036"></a>BM-036 | Respaldo documental ZIP anterior preservado | Completado | P1 | A: `actualizacion-up-originales.zip`,7 entradas (6 originales + manifiesto), lectura/extracción y SHA verificados | Seis hashes difieren de actuales: snapshot previo esperado, no inválido. CRC32 no calculado independientemente; comprobación adicional y política de retención solo BM-033/035. NO reescribir archivo ni confundir con backup DB | BM-035/033 para cierre |
| <a id="bm-037"></a>BM-037 | Tema claro/oscuro implementado y aceptación visual | Parcial | P2 | C public/theme.js confirma toggle, prefers-color-scheme, localStorage y aria-label; D «diferido» quedó superado en implementación | Código implementado: no reprogramar toggle. Falta contraste de contraste/accesibilidad, persistencia y pantallas/PDF en navegador; aceptación visual en este BM, no nueva tarea por CU | BM-030 (fixture visual segura) |
| <a id="bm-038"></a>BM-038 | Diseño offline del dispositivo, posterior al sistema funcional | Pendiente | P2 | D solicitud literal S4/T7 y to do; sin cola offline implementada | Distinguir Internet vs LAN vs servidor, identidad/protección local, idempotencia, reloj/conflictos/reconciliación/auditoría antes de implementar. Sin PIN/hash/credenciales en caché. Contingencia ya BM-034; diseñar después de programar el sistema, no requisito implícito para cada CU actual | BM-030, decisión de diseño específico |
| <a id="bm-039"></a>BM-039 | Evolución deliberada de UX, análisis y herramientas reutilizadas | Pendiente | P2 | D: horarios avanzados, importación CSV, PHPStan incremental, R2-duplicate-sql-error-handling; H/ledger bibliotecas ya adoptadas | Valorar necesidad real antes de ampliar horarios/reglas por temporada o CSV import; limpieza de legibilidad en scope separado y cobertura estática incremental al tocar módulos. Composer/phone-lite/PHPStan/Playwright/Dompdf ya adoptados: no reinstalar. Hardening/rate limiting antes de exposición pública con alcance propio | Prioridad/decisión producto; BM-030 y BM-033 según exposición |
| <a id="bm-040"></a>BM-040 | Continuidad Git, autoría y limpieza con propiedad demostrada | Parcial | P1 | Corte Git arriba; D/H: worktree S45, candidatos y scratch de propiedad pendiente; revisiones consumidas | Preservar NUL/scratch/worktrees desconocidos y candidatos hasta identificar propietario y autorización; nunca borrar por nombre. Padre decide commits de estos docs y futura entrega; seis commits locales previos ya hechos, push/PR es elección humana, NO requisito MVP. Confirmar normas universitarias/licencia antes de publicar | Padre/propietarios; no stage/push por escritor |

## CATALOGO — cobertura completa de 56 CU

Estado = resultado funcional acotado descrito en el BM principal, **no aceptación global**. Completado conserva el trabajo probado sin esconder BM-030; Parcial distingue prueba incompleta de brecha funcional en su BM; Pendiente identifica flujos previstos. Cada CU figura una vez y tiene un único módulo. Los enlaces múltiples son dependencias/resultados distintos, no tareas duplicadas.

| CU | Nombre exacto | Módulo | Estado | Backlog canónico |
|---|---|---|---|---|
| CU01 | Iniciar sesión | M1 | Completado | [BM-001](#bm-001), [BM-030](#bm-030) |
| CU02 | Cerrar sesión | M1 | Completado | [BM-001](#bm-001), [BM-030](#bm-030) |
| CU03 | Recuperar contraseña de acceso web | M1 | Pendiente | [BM-003](#bm-003) |
| CU04 | Configurar parámetros del sistema | M1 | Parcial | [BM-002](#bm-002) |
| CU05 | Consultar historial de auditoría | M1 | Completado | [BM-001](#bm-001), [BM-030](#bm-030) |
| CU45 | Restablecer PIN de fichaje | M1 | Completado | [BM-005](#bm-005), [BM-030](#bm-030) |
| CU56 | Restablecer administrativamente cuenta web de personal | M1 | Parcial | [BM-004](#bm-004) |
| CU06 | Buscar personal voluntario | M2 | Completado | [BM-006](#bm-006), [BM-030](#bm-030) |
| CU07 | Registrar personal voluntario | M2 | Completado | [BM-006](#bm-006), [BM-030](#bm-030) |
| CU08 | Modificar personal voluntario | M2 | Parcial | [BM-007](#bm-007) |
| CU09 | Dar de baja personal voluntario | M2 | Completado | [BM-006](#bm-006), [BM-030](#bm-030) |
| CU10 | Registrar disponibilidad de auxiliar | M2 | Parcial | [BM-008](#bm-008) |
| CU11 | Informar inasistencia de auxiliar | M2 | Completado | [BM-009](#bm-009), [BM-030](#bm-030) |
| CU12 | Asignar auxiliar a sala y turno | M2 | Completado | [BM-010](#bm-010), [BM-030](#bm-030) |
| CU13 | Registrar entrada de personal | M2 | Parcial | [BM-011](#bm-011) |
| CU14 | Registrar salida de personal | M2 | Parcial | [BM-011](#bm-011) |
| CU15 | Resolver jornada laboral inconclusa | M2 | Parcial | [BM-011](#bm-011) |
| CU16 | Liquidar honorarios semanales | M2 | Parcial | [BM-012](#bm-012) |
| CU17 | Generar recibo de liquidación | M2 | Parcial | [BM-012](#bm-012) |
| CU18 | Buscar infante | M3 | Completado | [BM-013](#bm-013), [BM-030](#bm-030) |
| CU19 | Registrar tutor responsable | M3 | Completado | [BM-013](#bm-013), [BM-030](#bm-030) |
| CU20 | Modificar tutor responsable | M3 | Parcial | [BM-014](#bm-014) |
| CU21 | Registrar sala o taller | M3 | Completado | [BM-013](#bm-013), [BM-030](#bm-030) |
| CU22 | Inscribir aspirante en lista de espera | M3 | Completado | [BM-016](#bm-016), [BM-030](#bm-030) |
| CU23 | Confirmar vacante asignada | M3 | Completado | [BM-016](#bm-016), [BM-030](#bm-030) |
| CU24 | Matricular infante en sala | M3 | Completado | [BM-016](#bm-016), [BM-030](#bm-030) |
| CU25 | Modificar datos de infante | M3 | Parcial | [BM-014](#bm-014) |
| CU26 | Dar de baja infante | M3 | Completado | [BM-016](#bm-016), [BM-030](#bm-030) |
| CU27 | Trasladar infantes de sala o turno en lote | M3 | Completado | [BM-017](#bm-017), [BM-030](#bm-030) |
| CU28 | Consultar legajo de infante | M3 | Parcial | [BM-014](#bm-014) |
| CU29 | Consultar responsable a cargo de infante | M3 | Completado | [BM-010](#bm-010), [BM-030](#bm-030) |
| CU46 | Dar de baja infantes en lote | M3 | Completado | [BM-017](#bm-017), [BM-030](#bm-030) |
| CU47 | Reactivar matrículas en lote | M3 | Completado | [BM-017](#bm-017), [BM-030](#bm-030) |
| CU55 | Registrar observaciones pedagógicas de infante | M3 | Completado | [BM-015](#bm-015), [BM-030](#bm-030) |
| CU30 | Tomar asistencia de infantes | M4 | Completado | [BM-018](#bm-018), [BM-030](#bm-030) |
| CU31 | Registrar datos básicos de ficha médica | M4 | Completado | [BM-019](#bm-019), [BM-030](#bm-030) |
| CU32 | Registrar vacuna de infante | M4 | Completado | [BM-019](#bm-019), [BM-020](#bm-020), [BM-030](#bm-030) |
| CU33 | Registrar alergia alimentaria | M4 | Completado | [BM-019](#bm-019), [BM-030](#bm-030) |
| CU34 | Registrar apto físico | M4 | Completado | [BM-019](#bm-019), [BM-030](#bm-030) |
| CU35 | Registrar estudio de cardiograma | M4 | Completado | [BM-019](#bm-019), [BM-030](#bm-030) |
| CU36 | Emitir orden de comedor con alertas alimentarias | M4 | Completado | [BM-021](#bm-021), [BM-030](#bm-030) |
| CU52 | Consultar tablero de comedor | M4 | Completado | [BM-021](#bm-021), [BM-030](#bm-030) |
| CU37 | Registrar póliza de seguro | M5 | Completado | [BM-022](#bm-022), [BM-030](#bm-030) |
| CU48 | Modificar póliza de seguro | M5 | Completado | [BM-022](#bm-022), [BM-030](#bm-030) |
| CU49 | Renovar póliza de seguro | M5 | Completado | [BM-022](#bm-022), [BM-030](#bm-030) |
| CU38 | Emitir alerta por vencimiento de seguros | M6 | Parcial | [BM-023](#bm-023) |
| CU39 | Emitir alerta por inasistencias reiteradas | M6 | Parcial | [BM-024](#bm-024) |
| CU40 | Cerrar entradas de personal sin salida | M6 | Parcial | [BM-023](#bm-023) |
| CU41 | Vencer vacante no confirmada | M6 | Parcial | [BM-023](#bm-023) |
| CU42 | Generar borrador de memoria anual con IA | M6 | Parcial | [BM-026](#bm-026) |
| CU43 | Aprobar memoria anual | M6 | Completado | [BM-027](#bm-027), [BM-030](#bm-030) |
| CU44 | Descargar memoria anual aprobada en PDF | M6 | Parcial | [BM-028](#bm-028) |
| CU50 | Emitir alerta por vencimiento de apto físico | M6 | Pendiente | [BM-025](#bm-025) |
| CU51 | Emitir alerta por omisión de asistencia de sala | M6 | Pendiente | [BM-025](#bm-025) |
| CU53 | Revisar y editar borrador de memoria anual | M6 | Parcial | [BM-026](#bm-026) |
| CU54 | Descartar borrador de memoria anual | M6 | Pendiente | [BM-029](#bm-029) |

## Auditoría documental y trabajo externo exacto

Todo este apartado es evidencia **A atribuida**, no ejecución local. Los artefactos externos están fuera de SGIEL: la guarda de escritura ya denegó rutas absolutas NAILA; no se elude ni se cambia cwd para escribir. La entrega efectiva aquí son los dos Markdown autorizados. BM-035 queda Parcial: pendiente resolver y, solo con autoridad efectiva, actualizar los originales externos si realmente hace falta.

| Artefacto auditado | Resultado observado | Acción pendiente única: BM-035 |
|---|---|---|
| Word original | 56 filas CU únicas; sin conteos fijos43; cinco encabezados, último agrupa M5+M6 y representa seis subsistemas | Revisar render/TOC y referencias. Mayoría ya actualizada: no presumir que requiere reescritura |
| Drawio requisitos | Nativo mxGraph editable:7 páginas General + M1–M6; General contiene56 | Mantener páginas y catálogo exacto; validar visualmente sin exigir un diagrama por cada CU |
| Drawio conceptual | Nativo editable:1 página | Mantener contrato conceptual y referencias |
| Drawio diseño | Nativo editable:3 páginas arquitectura/clases/DER | Verificar alineación de esquema/contratos y preservación antes de editar |
| Drawio DSS | Nativo editable:18 seleccionados | Selección intencional:01,03,10,11,12,13,14,15,16,23,24,30,32,33,35,36,43,53 |
| Drawio DSD | Nativo editable:24 seleccionados | Selección intencional:12,13,14,16,17,22,23,24,26,27,29,30,36,38,39,41,42,46,47,48,49,50,51,56 |
| PlantUML de los cinco Drawio | Bloques balanceados7/1/3/18/24, sin elipsis `...` | Conservar fuentes editables y correspondencia; cobertura seleccionada no exige56 DSS/DSD |
| ZIP de originales | BM-036:7 entradas,6 originales+manifiesto, SHA extraídos verificados; CRC32 no independientemente computado | Preservar snapshot previo; no regenerar para hacerlo coincidir con archivos actuales |

Resultados comunicados, **no volver a ejecutar desde esta unidad**:

- `tools/up-diagrams/check.mjs`: 2725 PASS/0, incluye621 Word; unidad de documentation-validator:3 PASS; routes-check:60 rutas/56 IDs, ninguno omitido. No extrapolar a validación nativa/render completos.
- Full validate `--json`: exit2 por timeout de parse XML PowerShell a20s. Sin resultado completo; no se autoriza rerun ciego. Las rutas absolutas de herramientas se ejecutaron desde `C:/laragon/www` según auditor, no desde este escritor.
- `granularidad/run.mjs check`: exit1,23 fallos/1266 comprobaciones.16 locators de fichas antiguas: CU27,37,38,39,44–52,54–56; cuatro frases exactas legadas: `Diagramas conservados`, `matriz única`, `CU52consulta sinemision`, `bajamasivaCU46`; tres diferencias reales de preservación: `settings.xml`, `styles.xml` y XML de diagrama embebido. Word actual usa referencias externas, no diagramas embebidos.
- Adjudicar contrato nuevo aprobado frente a cambio accidental **antes** de cambiar tests o documento. No debilitar preservación de estilos/media sin prueba. Documentar motivo, evidencia y autorización de cualquier excepción.
- Nombre Diseño: `ñ` U+00F1 NFC coincidente; mojibake solo de consola, no defecto de nombre. No renombrar por apariencia.

## Cruce histórico → dueño único

Esta tabla es índice de procedencia, no otro backlog ni tareas nuevas. Los estados antiguos se conservan en sus fuentes; aquí se indica qué resultado actual los reemplaza.

| Tema recuperado | Fuente anterior | Dueño canónico / reconciliación |
|---|---|---|
| «43 CU /100%», plan P00/P11/P14 y cierre de módulos | H, plan/ledger | CATALOGO56 + BM-030; ningún porcentaje de entrega inferido |
| Credenciales mezcladas CU03, PIN y cuenta administrativa | D/H T16/P01 | BM-003 correo previsto; BM-004 cuenta web parcial; BM-005 PIN acotado |
| Tutor, observaciones y padrón; P03 | H | BM-013/014/015; no rehacer alta válida ni observaciones append-only |
| FIFO, parámetros y P02/P04/P05/P06 | H/F | BM-002/016/017; CU27/46/47 separados por catálogo, núcleo ya implementado |
| Custodia P07, «faltan propietarios/historia» | H/F hasta L65 | BM-010/018/031; cinco propietarios implementados; BM-030 solo prueba integrada/nativa restante |
| Timeout comedor, manifest exterior, arranque nativo fallido | F L33–64 | L65 los supera:16/13/71/6 independientes y68 padre nativo. No conservarlos como bloqueos actuales |
| Vacunas sin alertas | plan/ledger/D anteriores | BM-020 `a5178fcc` implementado; catálogo clínico exhaustivo no demostrado |
| Seguros «solo alta» | H anterior a S20 | BM-022 implementa alta/cambio/renovación versionada; no duplicar futuros ABM |
| Dompdf diferido y tema diferido | D, después H/C | BM-028 motor existente y BM-037 toggle existente; faltan aceptación de formato/visual, no instalación |
| IA/P09:15 vs45, transporte, anonimización, cola | H/D/F/C | BM-026/027/028/029; no llamada real ni aprobación automática |
| Ausencias consecutivas/acumuladas | plan/C | BM-024: contraste de canon antes de diagnosticar |
| Cron/P10/arranque/P13; Engram y MySQL configurados | D/H | BM-023/033: registro/configuración histórica no prueba de arranque real ni scheduler instalado |
| DDL016/017, nueva018,019–021 y exportar un archivo/P12 | F/H | Resultado histórico016/017 preservado en BM-032; rebuild completo021 BM-031; dump actual/restauración/inventario real BM-032 |
| Kiosco/P08, Internet/LAN/servidor y contingencia | D/F S4 | BM-034 manual hecho; BM-038 diseño futuro; prueba operacional BM-030/033 |
| Backup Word/Drawio/PlantUML, preservación estilos/medios | A | BM-035/036; ni los hashes previos distintos ni el nombre Unicode invalidan ZIP |
| Reutilización, PHPStan, CSV, horarios, limpieza SQL | D/ledger | BM-039: herramientas ya adoptadas y evolución por necesidad; CSV export no autoriza import |
| Worktrees desconocidos, NUL/scratch, licencia, push/PR | D/H/corte actual | BM-040 conserva propiedad e historia; publicación por decisión humana, no obligación MVP |

## Secuencia de continuación sin pisarse

1. Padre reconcilia decisiones abiertas de BM-003/024/025/026/029/035, confirma autoridad efectiva y versión; no ejecutar validadores fallidos ni operaciones reales por leer este documento.
2. Dos trabajadores futuros **solo después de delimitar contratos y superficies disjuntas**: A seguridad, exclusivamente BM-003/004 (correo/cuenta/sesión); B alertas previstas y memorias, BM-025/026/029. A no toca cron/memorias; B no toca autenticación/cuenta. Ningún trabajador es lanzado aquí. Si una dependencia obliga rutas/esquema/helpers compartidos, los reserva e integra el padre secuencialmente; no dos editores simultáneos.
3. Padre conserva `schema.sql`, migraciones, rutas/index y fixtures globales hasta integración expresa; verificadores trabajan con manifiestos públicos y temporales seguros. Después BM-030 prueba el candidato exacto; operador distinto ejecuta BM-032/033 solo con permisos/ventana propios.
4. BM-035 requiere desbloqueo externo efectivo: contrato de preservación aprobado, validación y render; no copiar/sustituir originales desde SGIEL ni reescribir ZIP. Las instrucciones de esta sección son plan, no permiso de acceso externo.
5. Conservar presupuestos del tracker: mutadores2/2, CU29 2/2, nativo anterior2/2 y grants adicionales consumidos; último nativo1/2 usado según L65. No inventar reinicios. Los límites de CU20/T16/kiosco/IA siguen en H/F. Assess RDD no disponible por declaración untracked: sin linaje/aprobación inferidos; aprobación consumida de otra unidad no autoriza entrega actual.

## Recuentos derivados

Las unidades de la lista y los CU no son la misma métrica; un BM puede servir varios CU. Ningún recuento representa porcentaje de aceptación global.

- Lista única: **40 unidades** (BM-001–BM-040): **18 Completado, 14 Parcial, 8 Pendiente**.
- CATALOGO: **56 CU**: **33 Completado, 19 Parcial, 4 Pendiente** en alcance acotado; aceptación global BM-030 Pendiente.

| Subsistema | CU | Completado | Parcial | Pendiente |
|---|---:|---:|---:|---:|
| M1 Seguridad | 7 | 4 | 2 | 1 |
| M2 Personal y custodia | 12 | 5 | 7 | 0 |
| M3 Infantes y FIFO | 15 | 12 | 3 | 0 |
| M4 Salud 3FN y comedor | 8 | 8 | 0 | 0 |
| M5 Seguros | 3 | 3 | 0 | 0 |
| M6 Alertas automáticas, memoria e IA | 11 | 1 | 7 | 3 |
| Total | 56 | 33 | 19 | 4 |

Verificación de esta entrega: readback estructural de56 IDs únicos, dominio de estados, suma7+12+15+8+3+11=56, referencias relativas/anchors y diff check. No prueba funcional/DB ni auditoría externa nueva. Las evidencias recibidas permanecen atribuidas arriba.
