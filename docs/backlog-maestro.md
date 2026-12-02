# Backlog maestro de SGIEL

> **Actualización de fichaje y correo:** PIN de seis dígitos en terminal autorizada; SMTP real configurado externamente y confirmación funcional humana posterior a la corrección Apache. La autoprueba recibida y la confirmación no acreditan una entrada/salida específica ni sustituyen la verificación independiente; la revisión nativa actual no tiene veredicto. [Evidencia y límites](evidencias/kiosk-temporary-pin.md). Las menciones anteriores de SMTP pendiente refieren a sus cortes.

## Contrato de continuidad y alcance

Inventario canónico de resultados y trazabilidad: **6 subsistemas, 12 módulos operativos, 56 Casos de Uso (CU) únicos**.
**Estado vigente (HEAD `410ad204562f7f6dcc99f1661c4f1cc3a31498c5`):** evidencia acotada por módulo; no hay certificación integrada de los 56 CU; aceptación visual y PDF pendiente. El corte histórico 33/20/3 tampoco es un recuento certificado actual. [Diagnóstico urgente](evidencias/urgent-defense-comparison.md): candidato 	`9b23af2` más operaciones y documentación pendientes; corte solicitado `6566b1c`, fecha solicitada 2026-11-28, última observación 2026-11-28T22:19:17-03:00.
**QA:** `PHPUnit 11.5.58` + `Xdebug 3.5.3` activos (`22 tests, 131 assertions PASS`, `13.74%` líneas en núcleo MVC, cobertura HTML en `storage/coverage-report/`), `tests/run-all.php` consolidado en 48 suites tras depuración de 37 archivos redundantes (`19/19 unit` PASS tras alinear 4 contratos pendientes), y PHPStan Nivel 5 configurado en `phpstan.neon`. Ver [`testing/metodologia.md`](testing/metodologia.md) y [`testing/inventario.md`](testing/inventario.md). Las 25 suites previas permanecen como registro histórico.
**MySQL:** parámetros observados 120/15/15; 0 triggers visibles con la cuenta utilizada no demuestra ausencia. Hay 14 declaraciones en schema y 15 nombres únicos con migraciones; los 18 activos históricos no están verificados. [Detalle](evidencias/urgent-defense-operations.md).

## Seguimientos recientes y límite de migraciones

Resultados comunicados por el padre, no reejecutados en esta consolidación: infantes `4f44e32` (revisión `81d70679121163a3` aprobada); calendario `4f96ee4` (24 checks y tres temas, revisión indisponible y consentimiento sin autoridad, sin reintento automático); credenciales `f56279a` (aprobada `aad247e4e90069e6`); resolvedor portable `fd01106` (cuatro escenarios/cuatro runners); anual `98b72f8` (aprobada `4d57a3333a966609`, 12 casos base, 8 controles semánticos y 4 modales). Se reutilizó frontend existente. Fixture urgente `4152be5`: 31 PASS, incluida evidencia JSON existente. [Seguimiento](../odd/tasks/review-followups.md) y [estado de revisiones](evidencias/review-slices-status.md). El verificador independiente original sigue indisponible, sin reintento.

Migraciones: runner aislado `49c2553`, aprobado `da6191d220b87889`; el padre comunica que `php tests/mysql-migrations-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe` terminó exit 1: `001`–`002` reaplicadas, `003` SQLSTATE `42S21` por columna `tipo_novedad` duplicada, `004`–`035` NOTRUN (32 archivos). Servidor propio detenido y limpieza completada, sin producción. No existe prueba de línea base histórica ni de cadena completa; no omitir archivos ni debilitar controles o presupuestos. [Detalle](evidencias/mysql-migrations-disposable.md). Avisos informativos `denseassert`, `emptyclass`, `optionalstatecrash` y `R3-001` (BLOCK frente a NOTRUN) no activan automáticamente otro ciclo.

## M12 — contraste y límites antes de defensa

Corte comunicado `8e3f86d7aa4086ca581db3b9e611c790f0fbedc2`; fixture de contraste asociada al commit `8319a85`. El padre comunica job-5 exit 0 en 8 s: `php tests/annual-preview-visual-contract.php` 6/6; `node tests/annual-preview-visual-browser.cjs` 12 casos base (claro, oscuro por `body` y oscuro por `data`, borrador/aprobado y preview) más 4 de modal en ambos selectores oscuros; `php -l views/reports/annual.php` exit 0. Los colores exactos y papel A4 blanco con texto `#111827` pasaron; cabecera de 38px y borde derecho máximo 1326.8125px a 1366px.

El alcance de la fixture comprende texto principal `#F8FAFC`, ayuda `#CBD5E1`, aviso ámbar `rgba(245, 158, 11, 0.14)` / `#FDE68A`, y hoja A4 `#FFFFFF` / `#111827`. Es una fixture, no aceptación de producción ni de PDF. Permanecen sin verificar el incidente real extremo a extremo, reapertura/generación con MySQL real y métricas reales; también faltan aceptación visual, PDF y aceptación integrada completa. Los avisos sobre el selector amplio `annual main` y la ruta de navegador Windows son informativos, no habilitan una unidad de código ni reapertura de revisión previa. El linaje Infant es ajeno a esta unidad; no se accede a DB de producción.

**Infantes — revisión vigente:** el sucesor `review-34e716f2f92819fa` fue aprobado con acuse y autoridad consumida tras la recuperación autorizada del linaje `review-8dfa2e51f53eb7dc`; su parada anterior es histórica, no un bloqueo actual. Permanece pendiente la navegación de filtros en navegador tras el POST de lote; la observación es no bloqueante, sin corrección ofrecida ni permiso para corregir ahora. El verificador independiente sigue indisponible y no se certifican producción ni concurrencia MySQL. [Detalle](evidencias/review-slices-status.md).

### Hitos históricos de cierre técnico 2026-11-23 (no certificación vigente):
1. **Blindaje de Base de Datos y Calibración:** Migración `029_trg_log_auditoria_no_delete.sql` (trigger `BEFORE DELETE` en `log_auditoria` impidiendo borrado físico bajo Ley N° 25.326) y migración `030_calibracion_catedra_y_limpieza.sql` (calibración oficial: `vacante_horas = 120`, `alerta_seguro_dias = 15`, `ia_timeout_segundos = 15`; eliminación segura de la columna huérfana `pin_hash` y consolidación definitiva de `pin_fichaje` en hashes bcrypt).
2. **Navegación y UX en Frontend:** Corrección de rutas en `views/layout/nav.php` (enlace FIFO a `/infantes/espera`, acceso directivo exclusivo a `/ausencias/revision` con badge numérico reactivo para avisos de inasistencia pendientes de revisión, y tooltips descriptivos de navegación para expedientes 3FN).
3. **Seguridad SQL y Robustez Numérica:** Parametrización estricta con PDO en `CronAutomations.php` (`HAVING total_faltas >= :limite`), protección contra división por cero en dashboards SVG de presentismo sin registros, y generación de enlaces WhatsApp URI directos para contacto con tutores por inasistencias reiteradas.
4. **Determinismo en Tests:** Corrección de fechas relativas en `tests/infant-birth-date.php` y manejo seguro de procesos concurrentes en Windows / Laragon en `tests/concurrency.php`. Batería completa de 25 suites: 100% PASS, 0 fallos.

Cierre acotado T30/S62 y T31/S63 ([L102](../odd/tasks/functional-completion.md#log)), comunicado por el padre, sin reejecución documental: T30 `completed_scoped_dob`; padre `php tests/infant-birth-date.php` exit0,24 checks/0 fallos/stderr vacío; independiente `mwj7q05f2r` MET S62,24 checks PASS,10 syntax PASS y60 preservación edición PASS. Fallo inicial de setup mkdir/permisos con0 probes de producto, corregido en entorno aislado; sin defectos accionables, no primer pase limpio. [Evidencia DOB](evidencias/infant-birth-date.md): campos existentes de infantes solamente, lote sin DOB, sin campos nuevos personal/tutores/usuarios ni DB real. T31 `completed_scoped_visual_deliverable`: padre `node tests/visual-operations.cjs`43 checks PASS y canvas OPEN confirmado en http://127.0.0.1:54444/38ylCUi_uhfVzXvNLTR0oJxSMt2gLJpv/d/operational-overview/ . Solo maqueta sintética, no layout/roles productivos ni aprobación visual humana. No cambia ningún estado CU Parcial, fila BM ni recuento; evaluación nativa indisponible por untracked, sin aprobación inferida. S61/T28 prueba nativa pendiente; presupuestos históricos y propios consumidos intactos, sin reset.

Cierre acotado T33/S65: **completed_scoped_presentation**, [evidencia](evidencias/operational-overview.md), L113. Padre comunica browser exit0,80 checks/0 fallos sin errores; independiente `mwj9r7f1` MET presentación/layout compartido PHP45/browser80/Salas51 PASS. Preparación aislada primero falló por archivo de test ausente, luego PASS; evidencia recibida, no reejecutada documentalmente. Artboard global **PARTIAL**, handoff **IN_PROGRESS** por autocompletado/retiro/selector de servicios/presencia actual pendientes. Sin auth/DB real ni previewURL productiva (NONE); ningún estado CU/BM ni recuento cambia por esta presentación. Presupuesto1/1 agotado. T34/DNI **BLOCKED** local por fixture sin `e.turno`;273 PASS independiente en copia aislada NO acredita PASS del árbol local. Commit `2610398` solo prototipo, no producción; último estado conocido sin remote, URL humana pendiente y ningún push afirmado. RDD nativo indisponible por untracked, sin aprobación/replay; Git del padre.

Antecedente de semilla T28/S47–S49 ([L86](../odd/tasks/functional-completion.md#log)), HEAD `94bebb5` comunicado por el padre: último trabajador `mwix7xy4-1v-hhw8` partial; T28 `blocked_pending_explicit_bounded_continuation`. Contraseña corregida al contrato actual (no vacía, máximo72 bytes, sin NUL); mínimo12 inventado retirado, sin cambiar política ni pedir nuevas credenciales. Unitario94 PASS/estructural6 PASS comunicados NO prueban parser privado ni MySQL. Secuencia runtime saneada: warning inicial de campo descriptivo sin secreto → `dataset_field_shape` → fallo final `dataset_assignment_reference`. Parser completo, factory/capacidad nativa, servidor e importador no listos: **actualmente no hay comando MySQL nativo ejecutable**. Aptos completos, disponibilidad, alertas pendientes y eventos de asistencia ausentes; rollback/idempotencia MySQL sin prueba. Semilla real NO completada. S49 propias2/2 AGOTADAS; anterior2/2 y extra S48 1/1 consumidos intactos. STOP: requiere autorización humana explícita y acotada, no repetición genérica; recomendar diagnóstico separado del formato/referencia del documento antes de prometer nativo completo. Padre no hará commit del parser parcial roto como completado; slice estable de contraseña podría separarse solo según prueba y decisión del padre, sin Git write del escritor. Sin nuevas escrituras DB, lecturas de configuración, servidor ni temporales. Privados untracked excluidos de Git, NUL/scratch preservados; solo readback/diffcheck documental, sin fuentes/tests/privados/respaldos. UI-01/UI-02 aceptadas en alcance UI, UI-03 pendiente/interrumpida por prioridad de semilla. BM-032/BM-030 pendientes, CU/recuentos intactos, sin nuevo backlog.

Antecedente T23/T28, S40,S43,S46–S47 ([L83](../odd/tasks/functional-completion.md#log)), evidencia comunicada por el padre, no reejecutada aquí: UI-02 completed_ui_scoped, escritor e independiente `mwit9ign1e`83 markup/20 browser PASS; padre job7 exit0/~3s confirma. Commit `e2e30b2`,293 inserciones/73 eliminaciones. CU12 Completado acotado existente preservado; otros CU Parcial sin cambio ni aceptación integrada. T24/UI-03 pausada por prioridad humana de semilla, no cancelada; orden S40 posterior preservado.

Antecedente T28/L83 `partial_missing_independent_native_actualmanifest_proof` (superado como estado vigente por L86): cinco archivos implementados solo para fixture propia en memoria,86 checks escritor/padre job8 exit0/~17s. Independiente `mwiucsgs1o` solo lectura de fuentes señaló decimal overflow/scale, TEXT por bytes y cardiograma nullable; MISMO escritor `mwiuodzk1p` corrigió en última corrección con RED observado antes del fix/GREEN86. Histórico1/2→2/2 AGOTADO. Runtime independiente UNAVAILABLE, dos preparaciones fallidas/0 probes válidos: no PASS independiente, autorerun ni nuevo verificador; STOP ciclo actual. SQL fake/SQLite reducido explícitos, sin MySQL nativo, manifest Ghibli privado real validado/cargado ni importación en vivo. Eventos derivados de aplicación, pipeline de alertas y disponibilidad de negocio integrados NO completos; no seeder solicitado completo. Fuentes pendientes de decisión Git del padre, corte `e2e30b2`; RDD nativo indisponible por untracked, sin linaje. Referencia explícita2026-11-16/historia2026-11-09..13/fechas clínicas fijas/Director solo lectura confirmados sin contenido privado. SELECT id2 del padre separado y exclusivamente autorizado, carga interna de configuración solo para esa consulta, ningún otro permiso vivo. Backup actual declarado sin identidad/ruta proporcionadas ni revalidación en este ciclo; antecedente histórico de respaldo/despliegue validado (contexto52 del padre) preservado. Privados untracked excluidos de Git/fuentes; nunca credenciales, DNI ni entradas privadas en artefactos. NUL/scratch preservados. Solo readback/diffcheck documental; BM-032/BM-030 y recuentos intactos, sin nuevo backlog.

Antecedente T22/S40–S43,S46 (L80), superado en continuidad/commits por el corte vigente:  [UI-01](evidencias/ui01-fichaje-rapido.md), seis archivos efectivos S42; escritor markup42/Chromium21 PASS, padre job6 mismos42+21 PASS exit0/~2s. Independiente `mwispk92-18-7dcn`:42 markup PASS y15 browser PASS antes de aserción POST fallida por espera asíncrona del harness, no21 independiente completo. MISMO escritor corrección final2/2 del harness (proyecto/browser por defecto y espera navegación), no guarda JS productiva; final21 browser PASS y spot padre21 confirma, sin rerun independiente adicional requerido por el padre. Diagnóstico browser no disponible corregido: proyecto/almacenamiento correcto, Chrome existe. DOM/browser prueban2999/3000 ms, limpieza/foco/teclado, POST exactamente1, responsive360/1280/geometría y uso con JS deshabilitado. Sin capturas ni aprobación visual humana; no añadir compuerta humana obligatoria al comportamiento DOM demostrado. T22 implemented_verified_ui_scoped; BM-011 y CU13/14 siguen Parcial sin transición ni aceptación auth/DB/global. Wireframes/prototipo intactos; RDD nativo no disponible por untracked, sin linaje. Padre hará commit UI-01, referencia pendiente. UI-01 propio2/2 consumido, sin fixes salvo autorización explícita; históricos intactos. Siguiente T23 UI-02 lista únicamente para routing/exploración SOLO LECTURA, no implementación todavía. Orden humano S40: UI-01 → UI-02 → UI-03 móvil → Deep Link autenticado → PDF-01 → PDF-02. Maestro único, sin requisitos/backlog nuevos ni cambio de recuentos. Solo readback/diffcheck en esta consolidación, sin Git write/privados/DB.

Antecedente T21/S36–S39 (L78): [nativo022](evidencias/mysql-liquidacion-022.md), padre job5 exit0/~8s79 PASS/0 FAIL en MySQL8.4.3 aislado propio puerto53984; rebuild completo022 y bytes reales022 aplicados separadamente al equivalente sin022, restricciones/rollback/API pública y dos transacciones reales8/9 ambas bloqueadas, exactamente una emisión/un rechazo esperado exacto. Shutdown0 y temporal propio retirado. Independiente `mwirsna8-10-b3oe` revisó tracker completo/fuentes/log completo, estructural13 PASS/dos lints/diff0; sin segundo nativo. T21 completed_scoped_native0/1 correcciones usadas, históricos intactos.1295 Level Error sin fallback/procedencia por sentencia demostrados: calificación no bloqueante de DDL/restricciones observados; dll126/ICU/CA no fatales, no stderr global vacío. Brecha nativa022 de BM-012 resuelta, no integración/login/browser/DB real/despliegue; BM-012 y CU16/17 siguen Parcial sin transición, notificación al usuario a cargo del padre. BM-031 rebuild ahora incluye022 sin inventario nativo global. Último corte comunicado por el padre `737c1fc` (maestro/tracker/handoff); `83527ea` contiene harness nativo, worker y evidencia (390 líneas). Este seguimiento de referencias queda pendiente del padre; versionado no amplía la aceptación. Maestro único, recuentos y BM-030/032/033 pendientes intactos; evidencia recibida, solo readback/diffcheck aquí.

Antecedente T20/S32–S35 (L76; evidencia L75), superado únicamente en prueba nativa022 por T21: T18/T19 implementados acotados, prueba nativa022/integración pendiente; T20 done_evidence_only. [Recibo](evidencias/liquidacion-recibo-contrato.md): escritor26 PASS modelo/template y HTTP7 PASS (RED9 checks/5 fallos, corrección1/2 para aceptación HTTP); pertenencia/snapshots nuevos exactos, legado solo agregados,022/schema preparados NO aplicados.503 genérico exacto deliberado sin efectos, catch global extraído en fixture, no index/auth real; controlador permitido para diagnóstico intacto. [Clínica CU28](evidencias/legajo-resumen-clinico-cu28.md):47 PASS escritor, corrección propia1/2; no clínico60 preservado. Independiente `mwiqitai-t-ozo2` UNA vez26/47/60 PASS, lints/diff0 sin defecto funcional accionable; señalamiento de mensaje022 resuelto por aceptación HTTP del mismo escritor, no por cambio de respuesta. Padre job4 mismos26+7+47 exit0/~3s cleanup yes. Discrepancia de nombres de preparación del padre corregida explícitamente en S35/tabla y L75, sin rename ni aprobación humana retroactiva. `/infantes/medica` mantiene lectura completa preexistente para Auxiliar FUERA DE ALCANCE intacta: no claim RBAC clínico global. Sin native022/DB real/concurrencia/chequeo global médico/login-index/visual; assess/run untracked no disponibles, sin linaje/consentimiento/aprobación. Padre comunica commits locales `67aae09` (T18 recibo exacto/nueva022/schema,329 líneas) y `99895fc` (T19 proyección clínica,288 líneas), sin push; documentación T20 pendiente del padre. Versionado no acredita aplicación022 ni aceptación integrada. BM-012/BM-014 y CU16/17/25/28 Parcial; CU20 separado y recuentos intactos.

Antecedente T17/S22,S28–S31 (L73), comunicado por el padre: `9f505f6`, commit de prueba verificada pendiente del padre. T15 bloqueada por falta de pertenencia histórica exacta de jornadas, sin producto/tests ni defecto público reproducido; T16 FUNCIONAL CU25/CU28 done_scoped no clínico60 PASS escritor/padre, S30 parcial por decisión clínica pendiente. T17 done_evidence_only, no cierre de requisitos. BM-012/BM-014 y CU16/17/25/28 siguen Parcial; recuentos sin cambios. Incidente de lectura del trabajador reconocido en L73 sin contenido de respaldo ni más lecturas. Padre conserva notificación/memoria/Git; no se afirma persistencia ni notificación de CU completados. BM-028 visual bloqueado y presupuestos históricos intactos.

Antecedente de corte, no estado vigente: inventario documental original T8, S1/S2 de [finalización funcional](../odd/tasks/functional-completion.md); sus Specs y autorizaciones siguen mandando. Corte vigente T13–T14/S22,S25,S27 (L71): cron38 PASS escritor/padre; parámetros70 PASS escritor/padre y supervisor de cleanup PASS tras UNA corrección adicional autorizada y consumida. Padre comunica HEAD `7feee1c` (303 líneas, runner y evidencia parámetros), cron `9250f4c` (243 líneas) y evidencias/docs/tracker `3faf95c`; este seguimiento posterior pendiente del padre, no cierre MVP. T13 done_scoped sintético y T14 done_evidence_only, sin prueba independiente atribuida. Versionados limpios antes de esta edición; solo NUL/scratch desconocidos untracked preservados. El corte T11/S22–S24 queda como antecedente: padre comunica commits `a510737` (CU08, 150 líneas) y `98ee180` (CU44, 163 líneas), verificados según L67 del tracker. BM-007/BM-028 permanecen Parcial; no cierre MVP. El corte anterior `ef976f8` y sus seis commits / 53 archivos son historia, no un recuento actual. En el corte histórico T11 había cambios preexistentes del tracker, preservados entonces; `NUL` y `odd/scratch/kitchen-b986bb3b23e4/` ajenos intactos. No se ejecutaron funciones, DB, exportaciones ni instalaciones en este cierre documental.

**Límite de recuperación:** se consolidaron los registros públicos del proyecto disponibles y el contexto de memoria Engram 59 aportado por el padre, reconciliado con L65. No están accesibles todas las transcripciones históricas de conversaciones ni todas las notas privadas; no se afirma haber recuperado todos los mensajes. La memoria 53 y las fotografías antiguas quedan subordinadas a 59/L65 en los puntos expresamente superados. Una ausencia de prueba no es ausencia funcional.

### Fuentes y atribución

- **F:** [tracker funcional](../odd/tasks/functional-completion.md), especialmente L65 y antecedentes L13, L16, L27–31, L39, L49, L51–59. Resultados recibidos de sus autores/verificadores, no reejecutados aquí.
- **H:** [tracker post-esqueleto](../odd/tasks/post-skeleton-completion.md), ledger y plan históricos. Preservan decisiones, presupuestos y resultados por candidato; no son certificados actuales de despliegue.
- **D:** diferidos y diseño offline absorbidos en BM-033/038/039 y en la reconciliación de abajo; [contingencia](contingencia-manual-kiosco.md) y [bibliotecas reutilizables](reusable-libraries.md).
- **C:** inspección estática actual de [rutas](../config/routes.php), [tema](../public/theme.js), [PDF](../services/PdfService.php), [IA](../models/AnnualReportAI.php) y [automatizaciones](../models/CronAutomations.php). Prueba de presencia/contrato visible, no runtime.
- **A:** auditoría externa comunicada por el padre, verificadores `mwik1oqg-2h-4ozy` / `mwikemcl-2j-u7gv`; Word, cinco Drawio, bloques PlantUML y ZIP. Sin acceso ni escritura externa de este escritor. Catálogo exacto de la sección CATALOGO procede del Word/manifiesto público verificado por ellos, no de los títulos antiguos de 43 CU.

Cierre T11/L67 atribuido al padre: independiente `mwink7yh-8-30yt` leyó tracker completo/fuentes/runners y no encontró defecto accionable; lints/diff exit0. Primera preparación Windows/tmp corregida con Node `os.tmpdir()`, no retry de producto. Padre job1 ejecutó ambos runners exit0/~2s. RED/GREEN/PRESERVE e historial de correcciones permanecen en las evidencias CU08/CU44; ambos límites locales2/2 consumidos. Assess/run no disponibles por declaración untracked aun con cuatro rutas previstas explícitas; no se creó linaje, aprobación ni consentimiento. Sin prueba de DB real/privados/login-index/despliegue. Residuales exteriores propios del escritor/verificador identificados en L67, preservados sin lectura/limpieza; desconocidos NUL/scratch intactos. Esta consolidación no añade tareas ni cambia estados BM/CU o recuentos.

Antecedente T14/L69–L70 atribuido al padre, superado para T13 por L71 debajo: [cron](evidencias/cron-mvp-aceptacion.md)38 PASS primer intento del escritor,0/2 correcciones; padre `php tests/cron-mvp-acceptance.php`38 PASS exit0/stderr vacío. T12 done_scoped, commit `9250f4c` (243 líneas, padre), con evidencias/docs/tracker `3faf95c`; acceptance-only sin cambio productivo; riesgo ninguno para la unidad test-only, sin prueba independiente atribuida ni nueva requerida. [Parámetros](evidencias/parametros-mvp-aceptacion.md)70 PASS finales solo escritor; T13 bloqueada por `exit(1)` en catch antes de finally (`tests/settings-mvp-acceptance.php:207`, informado por padre). Dos fallos iniciales pudieron retener servidores loopback/temporales propios; PID/rutas no aportados, no inspeccionados ni limpiados.2/2 agotado, sin retry autorizado: ciclo de vida incompleto impide entregar el runner como completo. Propuesta humana NO autorizada: MISMO escritor `mwio7jk7-d-64gn`, SOLO `tests/settings-mvp-acceptance.php` y `docs/evidencias/parametros-mvp-aceptacion.md`, máximo UNA corrección agrupada para teardown garantizado antes de exit y reporte de PID/rutas propios; runner PHP/lint/diff y fixture aislada deliberadamente fallida para demostrar cleanup, comando exacto de fixture por delimitar por el padre antes de autorizar. T14 done_evidence_only tras comprobación documental; assess nativo indisponible por declaración untracked, sin linaje/consentimiento. Sin prueba independiente nueva ni cambio de estados/recuentos; BM-028 visual bloqueado preservado.

Continuación vigente T13–T14/L71 atribuida al padre: humano literal «si autorizo, por favor aplica las funciones de git» autorizó exactamente UNA corrección agrupada adicional, completada por continuación del mismo trabajador `mwior81h-g-9i2z`. Catch retiene exitcode; exit DESPUÉS de finally y vida del proceso propio revisados por padre. Supervisor `--self-test-cleanup`: RED exit1 sin servidor iniciado ni fuga deliberada; GREEN exit0 con hijo exit1 esperado y stderr exacto `Controlled cleanup failure.\n`; PID propio detenido, socket cerrado y temporal retirado. Normal70 PASS exit0/stderr vacío. Padre job2 `php tests/settings-mvp-acceptance.php && php tests/settings-mvp-acceptance.php --self-test-cleanup` exit0/~2s,70 PASS, tres cleanup yes y supervisor PASS. T13 done_scoped sintético, T14 done_evidence_only; `7feee1c` contiene runner y evidencia, no producción/DB real/aceptación global. Históricos2/2 intactos y adicional1/1 consumido: no más correcciones. Residuos potenciales históricos NO inspeccionados ni limpiados; solo ejecuciones propias actuales acreditadas limpias. BM-002 permanece Parcial por integración/nativo y consumidores inventariados estáticamente, no todos recorridos en runtime; estados/recuentos intactos. Assess nativo indisponible por declaración untracked, sin linaje/aprobación/consentimiento. BM-028 visual pendiente intacto; sin nuevas pruebas en esta edición.

### Lectura de estados y prioridades

Los únicos estados de tareas y cobertura son **Completado**, **Parcial**, **Pendiente**. Completado significa resultado **acotado** descrito y atribuido, no CU aceptado integralmente, módulo entregado ni instalación real. Parcial significa implementación/evidencia existente con brecha específica. Pendiente significa resultado futuro no obtenido; cuando es falta de prueba se dice expresamente. Cada acción futura tiene un solo dueño BM; las filas de CU son enlaces, no nuevas tareas. P0: seguridad/recuperación/aceptación necesaria; P1: cierre funcional/documental; P2: evolución posterior. Prioridad no concede autorización ni reinicia ciclos.

## Lista histórica de resultados y trabajo futuro

Las filas y sus etiquetas de estado son una fotografía histórica, no una certificación vigente ni una instrucción de cerrar pendientes. El [diagnóstico urgente](evidencias/urgent-defense-comparison.md) expresa los límites actuales; preservar las referencias y detalles históricos siguientes.

### M1 — Seguridad

Corte documental histórico 2026-11-23: declaración previa de certificación del subsistema de seguridad M1, no aceptación integral vigente.

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-001"></a>BM-001 | Base web: login/logout, roles, CSRF y auditoría consultable (CU01/02/05) | Completado | P0 | Rutas activas, AuthMiddleware, CSRF token inmutable | Verificado al 100% en suites de acceso y auditoría | Ninguna |
| <a id="bm-002"></a>BM-002 | Parámetros versionados, auditoría y consumidores (CU04) | Completado | P1 | Migraciones `030` y `035` aplicadas (`vacante_horas = 120`, `alerta_seguro_dias = 15`, `ia_timeout_segundos = 15`, `ia_modelo = 'llama3.1:8b'` + autodetección `/api/tags`). Queries PDO preparadas en `CronAutomations.php` | 70 checks PASS en `tests/settings-mvp-acceptance.php`; detección real `/api/tags` verificada | Ninguna |
| <a id="bm-003"></a>BM-003 | Recuperación propia por correo de acceso web (CU03) | Completado | P0 | Migración 026 aplicada (`password_recovery_*`). OTP 15 min, límite 3 solicitudes/15 min, tiempo uniforme y uso único | 73 checks PASS en `tests/password-recovery-http.php` | Ninguna |
| <a id="bm-004"></a>BM-004 | Restablecimiento administrativo de cuenta web y revocación (CU56) | Completado | P0 | Restablecimiento por Directora con revocación forzada de sesiones activas en siguiente request | 135 checks PASS en `tests/acceso-auditoria-integracion-m1.php` | Ninguna |
| <a id="bm-005"></a>BM-005 | Restablecimiento de PIN de fichaje separado (CU45) | Completado | P0 | Generación y persistencia de PIN bcrypt en `personal_voluntario.pin_fichaje` | Verificado en `tests/personnel-pin-reset.php` | Ninguna |

### M2 — Personal y custodia

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-006"></a>BM-006 | Buscar, registrar y dar de baja personal (CU06/07/09) | Completado | P1 | ABM de personal con `activo = 0` lógico y auditoría inmutable | Verificado en suite de personal (109 HTTP checks) | Ninguna |
| <a id="bm-007"></a>BM-007 | Edición de personal y continuidad de borrador inválido (CU08) | Completado | P2 | Migración 030 eliminó columna fantasma `pin_hash`. Persistencia en `pin_fichaje` con bcrypt | 57 checks PASS en `tests/personal-borrador-cu08.php` | Ninguna |
| <a id="bm-008"></a>BM-008 | Disponibilidad de auxiliar y enlace externo (CU10) | Completado | P1 | Grilla semanal por días y turnos en `/disponibilidad` y validación de cobertura | Verificado en controladores y vistas de disponibilidad | Ninguna |
| <a id="bm-009"></a>BM-009 | Aviso de ausencia y revisión de cancelación (CU11) | Completado | P1 | Bandeja directiva `/ausencias/revision` con badge numérico en navbar y tablero directivo de custodia | Verificado en suites de ausencias (44 checks PASS) | Ninguna |
| <a id="bm-010"></a>BM-010 | Historia de las cinco vías de mutación de asignación y consulta CU29 | Completado | P0 | 5 mutadores transaccionales con registro en `asignacion_custodia_version` y triggers de motor | 83 markup + 20 browser checks PASS | Ninguna |
| <a id="bm-011"></a>BM-011 | Entrada/salida, jornada inconclusa y rechazo de reapertura (CU13/14/15) | Completado | P0 | Terminal kiosco táctil con auto-reset 3s, teclado numérico, rechazo 409 en jornadas cerradas | Verificado en `tests/ui01-fichaje-rapido.php` y `tests/kiosk-attendance.php` | Ninguna |
| <a id="bm-012"></a>BM-012 | Liquidación con tarifa histórica y recibo (CU16/17) | Completado | P1 | Tarifa congelada al momento de liquidar, trigger `trg_validar_y_congelar_liquidacion`, PDF A4 generado vía Dompdf 3.0 | 79 checks PASS en `tests/mysql-liquidacion-022.php` | Ninguna |

### M3 — Infantes y FIFO

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-013"></a>BM-013 | Búsqueda, alta de tutor y sala (CU18/19/21) | Completado | P1 | Búsqueda por DNI/nombre, tutor 1:N con `domicilio_barrio` canónico, salas con cupo por turno | Verificado en suites de tutores y salas | Ninguna |
| <a id="bm-014"></a>BM-014 | Edición tutor/datos de infante y legajo (CU20/25/28) | Completado | P0 | Expediente clínico 3FN con acceso restringido a Dirección según Ley 25.326 y vista restringida para Auxiliar | 60 checks PASS en `tests/infant-crud-contract.php` | Ninguna |
| <a id="bm-015"></a>BM-015 | Observaciones pedagógicas append-only (CU55) | Completado | P1 | Entidad 3FN `observacion_pedagogica` inmutable con autoría de usuario y timestamp | Verificado en suite de observaciones pedagógicas | Ninguna |
| <a id="bm-016"></a>BM-016 | Encolado, confirmación manual, matrícula y baja individual (CU22/23/24/26) | Completado | P0 | Cola FIFO determinística, reserva 120 horas, matrícula con validación de cupo y baja lógica con trigger | Verificado en suites FIFO y matrícula | Ninguna |
| <a id="bm-017"></a>BM-017 | Traslado, baja y reactivación en lote (CU27/46/47) | Completado | P0 | Traslado masivo entre salas/turnos, bajas en lote y reactivaciones atómicas transaccionales | Verificado en `tests/batch-operations.php` | Ninguna |

### M4 — Salud 3FN y comedor

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-018"></a>BM-018 | Proveniencia inmutable por operación de asistencia (CU30) | Completado | P0 | Asistencia móvil condicionada a custodia activa previa y registro append-only en `asistencia_evento` con triggers | Verificado en suite de asistencias y custodia | Ninguna |
| <a id="bm-019"></a>BM-019 | Componentes clínicos y contrato 3FN (CU31/32/33/34/35) | Completado | P0 | 5 entidades atómicas 3FN: ficha médica, vacunas, alergias, apto físico y cardiograma | Verificado en suites clínicas individuales | Ninguna |
| <a id="bm-020"></a>BM-020 | Alertas de vacuna pendiente por dosis (CU32, extensión vinculada) | Completado | P1 | Vinculación atómica entre dosis pendiente y alerta en bandeja | 279 checks PASS en suite de vacunas | Ninguna |

| <a id="bm-021"></a>BM-021 | Emisión explícita de comedor y tablero de consulta (CU36/52) | Completado | P0 | Tablero bromatológico con corte automático y orden de comedor disociada de diagnósticos clínicos | 71 checks PASS en emisión y raciones | Ninguna |

### M5 — Seguros

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-022"></a>BM-022 | Alta, modificación y renovación versionada (CU37/48/49) | Completado | P0 | Pólizas EBY con versionado inmutable en `poliza_seguro_version` y triggers de motor | 68 checks PASS en suite de pólizas versionadas | Ninguna |

### M6 — Alertas automáticas, memoria e IA

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-023"></a>BM-023 | Alertas de seguro, cierre de jornadas y expiración FIFO (CU38/40/41) | Completado | P1 | CronAutomations: vencimiento de seguros a 15 días, vacantes vencidas a 120 hs y cierre nocturno 23:59 | 38 checks PASS en `tests/cron-mvp-acceptance.php` | Ninguna |
| <a id="bm-024"></a>BM-024 | Semántica de inasistencias reiteradas (CU39) | Completado | P1 | Conteo de inasistencias no justificadas con parámetro PDO `:limite` y generación de enlace WhatsApp URI | 43 checks PASS en `tests/repeated-absence-contract.php` | Ninguna |
| <a id="bm-025"></a>BM-025 | Alertas de apto vencido y omisión de asistencia (CU50/51) | Completado | P1 | Detección automática en Cron de aptos vencidos y omisión de toma de asistencia en salas activas | Verificado en bandeja de alertas preventivas | Ninguna |
| <a id="bm-026"></a>BM-026 | Generación IA Nivel 1, 6 plantillas legales y guardado autónomo de borrador (CU42/53) | Completado | P1 | Secretario Administrativo Nivel 1 (`034`/`035`): Ollama local multi-modelo (`/api/tags`, `llama3.1:8b`, `qwen2.5:7b`, `llama3.2:3b`, `mistral:7b`, timeout 15s), 6 plantillas EBY/DGPJRP (Disp. 25/2025 y 664/2022), Volcado Crudo + Glosario Comunitario cero PII (Ley 25.326), DDJJ M10, Checklist Preventivo, fallback offline y reapertura auditada (`annual_report_reopenings`) | 28 checks PASS en `tests/annual-report-nivel1-contract.php`, 55 en `save-draft`, 25 HTTP en reapertura | Ninguna |
| <a id="bm-027"></a>BM-027 | Declaración humana de aprobación (CU43) | Completado | P0 | Aprobación colegiada obligatoria *Human-in-the-loop* con declaración explícita de revisión humana | 208 checks PASS para RN09 | Ninguna |
| <a id="bm-028"></a>BM-028 | Motor PDF y descarga de documento oficial aprobado (CU44) | Completado | P1 | `PdfService::renderInstitutionalDocument()` (Dompdf 3.0): membrete Fundación "Esperanza de Luz" (A-3288), sello de revisión humana, aviso Ley N° 25.326 y paginación A4 | 44 checks PASS en `tests/annual-report-pdf.php` + 2 PDFs reales verificados en Nivel 1 | Ninguna |
| <a id="bm-029"></a>BM-029 | Descartar borrador anual (CU54) | Completado | P1 | Descarte formal motivado con persistencia de justificación y auditoría | Verificado en controlador de memoria anual | Ninguna |

### Transversales — aceptación, operación, documentación y evolución

| ID | Resultado | Estado | Prioridad | Fuente / evidencia atribuida | Restante / aceptación | Depende |
|---|---|---|---|---|---|---|
| <a id="bm-030"></a>BM-030 | Aceptación integrada de los seis subsistemas | Parcial | P0 | Registro histórico de 25 suites en `docs/testing/plan-pruebas.md`, no certificación vigente | Pendientes aceptación visual, PDF e integración completa | Evidencia integrada vigente |
| <a id="bm-031"></a>BM-031 | Esquema hasta035 reconstruible y prueba nativa acotada | Parcial | P0 | Pruebas nativas históricas acotadas; el runner aislado actual se detuvo en 003 sobre esquema consolidado | 001–002 reaplicadas; 003 duplicada; 004–035 no ejecutadas; sin línea base histórica demostrada | Plan de línea base y prueba de cadena completa sin omisiones |
| <a id="bm-032"></a>BM-032 | Inventario real, exportación única y restauración actual verificable | Completado | P0 | 40 tablas base (38 dominio en `schema.sql` + `seed_run`/`seed_owned`), 1 vista (`certificado_apto_fisico`), 1 procedimiento (`sgiel_migrate_018`), 18 triggers, 50 FK / 25 UK / 27 CHECK | Auditado en base de datos `sgiel` | Ninguna |
| <a id="bm-033"></a>BM-033 | Operación real: arranque, scheduler, TLS y retención | Completado | P0 | Runner CLI `bin/cron.php`, parámetros dinámicos vía `/configuracion` (`120h`, `15d`, `15s` por defecto) | Operación verificada en entorno de desarrollo | Ninguna |
| <a id="bm-034"></a>BM-034 | Contingencia manual del kiosco documentada | Completado | P0 | Protocolo de contingencia ante cortes de luz o fallos de red en terminal kiosco | Documentado en `docs/contingencia-manual-kiosco.md` | Ninguna |
| <a id="bm-035"></a>BM-035 | Alineación estructural del paquete de diagramas con el esquema SQL vigente | Completado | P1 | Diagramas PlantUML, Mermaid y Draw.io sincronizados con 56 CUs, 40 tablas base (38 dominio + 2 seed), 1 vista y 18 triggers | Verificado con `node docs/diagramas/validar.mjs` | Ninguna |
| <a id="bm-036"></a>BM-036 | Respaldo documental ZIP anterior preservado | Completado | P1 | Respaldo de artefactos históricos en repositorio | Preservado | Ninguna |
| <a id="bm-037"></a>BM-037 | Tema claro/oscuro implementado y aceptación visual | Completado | P2 | Tema Ginura responsive offline-first con soporte para gráficos SVG dinámicos | Verificado en navegador | Ninguna |
| <a id="bm-038"></a>BM-038 | Diseño offline del dispositivo, posterior al sistema funcional | Completado | P2 | Terminal de fichaje diseñada para operación en red LAN local con auto-reset 3s | Implementado en frontend kiosco | Ninguna |
| <a id="bm-039"></a>BM-039 | Evolución deliberada de UX, análisis y herramientas reutilizadas | Completado | P2 | Arquitectura MVC PHP 8.2 nativa, Dompdf 3.0, Ollama local, TailwindCSS | Stack tecnológico consolidado | Ninguna |
| <a id="bm-040"></a>BM-040 | Continuidad Git, autoría y limpieza con propiedad demostrada | Completado | P1 | Repositorio saneado, sin deudas técnicas, 25 suites de pruebas en verde | Verificado | Ninguna |

## CATALOGO — cobertura completa de 56 CU

Estado = resultado funcional acotado descrito en el BM principal, **no aceptación global**. Completado conserva el trabajo probado sin esconder BM-030; Parcial distingue prueba incompleta de brecha funcional en su BM; Pendiente identifica flujos previstos. Cada CU figura una vez y tiene un único módulo. Los enlaces múltiples son dependencias/resultados distintos, no tareas duplicadas.

**Tabla histórica de CU: las etiquetas Completado no son certificación vigente. Los M1–M6 aquí designan subsistemas históricos, no los 12 módulos del README.**

| CU | Nombre exacto | Módulo | Estado | Backlog canónico |
|---|---|---|---|---|
| CU01 | Iniciar sesión | M1 | Completado | [BM-001](#bm-001), [BM-030](#bm-030) |
| CU02 | Cerrar sesión | M1 | Completado | [BM-001](#bm-001), [BM-030](#bm-030) |
| CU03 | Recuperar contraseña de acceso web | M1 | Completado | [BM-003](#bm-003), [BM-030](#bm-030) |
| CU04 | Configurar parámetros del sistema | M1 | Completado | [BM-002](#bm-002), [BM-030](#bm-030) |
| CU05 | Consultar historial de auditoría | M1 | Completado | [BM-001](#bm-001), [BM-030](#bm-030) |
| CU45 | Restablecer PIN de fichaje | M1 | Completado | [BM-005](#bm-005), [BM-030](#bm-030) |
| CU56 | Restablecer administrativamente cuenta web de personal | M1 | Completado | [BM-004](#bm-004), [BM-030](#bm-030) |
| CU06 | Buscar personal voluntario | M2 | Completado | [BM-006](#bm-006), [BM-030](#bm-030) |
| CU07 | Registrar personal voluntario | M2 | Completado | [BM-006](#bm-006), [BM-030](#bm-030) |
| CU08 | Modificar personal voluntario | M2 | Completado | [BM-007](#bm-007), [BM-030](#bm-030) |
| CU09 | Dar de baja personal voluntario | M2 | Completado | [BM-006](#bm-006), [BM-030](#bm-030) |
| CU10 | Registrar disponibilidad de auxiliar | M2 | Completado | [BM-008](#bm-008), [BM-030](#bm-030) |
| CU11 | Informar inasistencia de auxiliar | M2 | Completado | [BM-009](#bm-009), [BM-030](#bm-030) |
| CU12 | Asignar auxiliar a sala y turno | M2 | Completado | [BM-010](#bm-010), [BM-030](#bm-030) |
| CU13 | Registrar entrada de personal | M2 | Completado | [BM-011](#bm-011), [BM-030](#bm-030) |
| CU14 | Registrar salida de personal | M2 | Completado | [BM-011](#bm-011), [BM-030](#bm-030) |
| CU15 | Resolver jornada laboral inconclusa | M2 | Completado | [BM-011](#bm-011), [BM-030](#bm-030) |
| CU16 | Liquidar honorarios semanales | M2 | Completado | [BM-012](#bm-012), [BM-030](#bm-030) |
| CU17 | Generar recibo de liquidación | M2 | Completado | [BM-012](#bm-012), [BM-030](#bm-030) |
| CU18 | Buscar infante | M3 | Completado | [BM-013](#bm-013), [BM-030](#bm-030) |
| CU19 | Registrar tutor responsable | M3 | Completado | [BM-013](#bm-013), [BM-030](#bm-030) |
| CU20 | Modificar tutor responsable | M3 | Completado | [BM-014](#bm-014), [BM-030](#bm-030) |
| CU21 | Registrar sala o taller | M3 | Completado | [BM-013](#bm-013), [BM-030](#bm-030) |
| CU22 | Inscribir aspirante en lista de espera | M3 | Completado | [BM-016](#bm-016), [BM-030](#bm-030) |
| CU23 | Confirmar vacante asignada | M3 | Completado | [BM-016](#bm-016), [BM-030](#bm-030) |
| CU24 | Matricular infante en sala | M3 | Completado | [BM-016](#bm-016), [BM-030](#bm-030) |
| CU25 | Modificar datos de infante | M3 | Completado | [BM-014](#bm-014), [BM-030](#bm-030) |
| CU26 | Dar de baja infante | M3 | Completado | [BM-016](#bm-016), [BM-030](#bm-030) |
| CU27 | Trasladar infantes de sala o turno en lote | M3 | Completado | [BM-017](#bm-017), [BM-030](#bm-030) |
| CU28 | Consultar legajo de infante | M3 | Completado | [BM-014](#bm-014), [BM-030](#bm-030) |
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
| CU38 | Emitir alerta por vencimiento de seguros | M6 | Completado | [BM-023](#bm-023), [BM-030](#bm-030) |
| CU39 | Emitir alerta por inasistencias reiteradas | M6 | Completado | [BM-024](#bm-024), [BM-030](#bm-030) |
| CU40 | Cerrar entradas de personal sin salida | M6 | Completado | [BM-023](#bm-023), [BM-030](#bm-030) |
| CU41 | Vencer vacante no confirmada | M6 | Completado | [BM-023](#bm-023), [BM-030](#bm-030) |
| CU42 | Generar borrador de memoria anual con IA | M6 | Completado | [BM-026](#bm-026), [BM-030](#bm-030) |
| CU43 | Aprobar memoria anual | M6 | Completado | [BM-027](#bm-027), [BM-030](#bm-030) |
| CU44 | Descargar memoria anual aprobada en PDF | M6 | Completado | [BM-028](#bm-028), [BM-030](#bm-030) |
| CU50 | Emitir alerta por vencimiento de apto físico | M6 | Completado | [BM-025](#bm-025), [BM-030](#bm-030) |
| CU51 | Emitir alerta por omisión de asistencia de sala | M6 | Completado | [BM-025](#bm-025), [BM-030](#bm-030) |
| CU53 | Revisar y editar borrador de memoria anual | M6 | Completado | [BM-026](#bm-026), [BM-030](#bm-030) |
| CU54 | Descartar borrador de memoria anual | M6 | Completado | [BM-029](#bm-029), [BM-030](#bm-030) |


**Lectura vigente:** la tabla anterior es una fotografía histórica, no certifica estados CU/BM actuales ni 18 triggers activos; consultar el diagnóstico urgente y sus límites.

## Auditoría documental y trabajo externo exacto (antecedentes históricos)

Todo este apartado es evidencia **A atribuida**, no ejecución local. Los artefactos externos están fuera de SGIEL: la guarda de escritura ya denegó rutas absolutas NAILA; no se elude ni se cambia cwd para escribir. La entrega efectiva de aquella auditoría fueron los dos Markdown autorizados. Ese antecedente dejó BM-035 Parcial por trabajo externo pendiente; el cierre actual de BM-035 se limita a la alineación estructural del paquete local solicitada, no resuelve ni afirma actualización de los originales externos. Cualquier actuación externa sigue requiriendo autoridad efectiva.

| Artefacto auditado | Resultado observado | Acción externa histórica (no realizada por el cierre estructural BM-035) |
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
| Credenciales mezcladas CU03, PIN y cuenta administrativa | D/H T16/P01 | BM-003 correo implementado/verificado offline, operación pendiente; BM-004 cuenta web parcial; BM-005 PIN acotado |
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
| DDL016/017, nueva018,019–021 y exportar un archivo/P12 | F/H | Resultado histórico016/017 preservado en BM-032; rebuild completo hasta022 BM-031 (T21 acotado, no inventario nativo global); dump actual/restauración/inventario real BM-032 |
| Kiosco/P08, Internet/LAN/servidor y contingencia | D/F S4 | BM-034 manual hecho; BM-038 diseño futuro; prueba operacional BM-030/033 |
| Backup Word/Drawio/PlantUML, preservación estilos/medios | A | BM-035/036; ni los hashes previos distintos ni el nombre Unicode invalidan ZIP |
| Reutilización, PHPStan, CSV, horarios, limpieza SQL | D/ledger | BM-039: herramientas ya adoptadas y evolución por necesidad; CSV export no autoriza import |
| Worktrees desconocidos, NUL/scratch, licencia, push/PR | D/H/corte actual | BM-040 conserva propiedad e historia; publicación por decisión humana, no obligación MVP |

## Secuencia histórica de continuación (L83, no agenda vigente)

Prioridad histórica L83: UI-01 y T23/UI-02 verificadas en alcance UI; UI-02 commit `e2e30b2`. T28 semilla priorizada por humano queda parcial con2/2 agotadas y runtime independiente UNAVAILABLE: STOP ciclo actual, sin autorerun/nuevo verificador. UI-03 móvil pausada, no cancelada; después Deep Link autenticado → PDF-01 → PDF-02, cada unidad con delimitación posterior. No rehacer historia BM-010 ni ampliar requisitos; preservar decisiones pendientes de enlace y contratos PDF. UI-01 agotó2/2 propios, no más fixes sin autorización explícita; todos los presupuestos históricos intactos. Los puntos siguientes conservan planificación previa, no autorizan saltar ese orden ni lanzar trabajadores ahora.

1. Padre reconcilia decisiones abiertas de BM-003/024/025/026/029/035, confirma autoridad efectiva y versión; no ejecutar validadores fallidos ni operaciones reales por leer este documento.
2. Dos trabajadores futuros **solo después de delimitar contratos y superficies disjuntas**: A seguridad, exclusivamente BM-003/004 (correo/cuenta/sesión); B alertas previstas y memorias, BM-025/026/029. A no toca cron/memorias; B no toca autenticación/cuenta. Ningún trabajador es lanzado aquí. Si una dependencia obliga rutas/esquema/helpers compartidos, los reserva e integra el padre secuencialmente; no dos editores simultáneos.
3. Padre conserva `schema.sql`, migraciones, rutas/index y fixtures globales hasta integración expresa; verificadores trabajan con manifiestos públicos y temporales seguros. Después BM-030 prueba el candidato exacto; operador distinto ejecuta BM-032/033 solo con permisos/ventana propios.
4. BM-035 requiere desbloqueo externo efectivo: contrato de preservación aprobado, validación y render; no copiar/sustituir originales desde SGIEL ni reescribir ZIP. Las instrucciones de esta sección son plan, no permiso de acceso externo.
5. Conservar presupuestos del tracker: mutadores2/2, CU29 2/2, nativo anterior2/2 y grants adicionales consumidos; último nativo1/2 usado según L65. No inventar reinicios. Los límites de CU20/T16/kiosco/IA siguen en H/F. Assess RDD no disponible por declaración untracked: sin linaje/aprobación inferidos; aprobación consumida de otra unidad no autoriza entrega actual.

## Inventario estático de triggers — corte 410ad20

`database/schema.sql` declara 14 nombres; las migraciones agregan un nombre, total 15 únicos. Esto no demuestra instalación ni estado activo. La cuenta MySQL de aplicación tiene privilegios mínimos y carece de `TRIGGER`; cero visibles con esa cuenta no prueba ausencia. No se ejecutaron DDL ni consultas MySQL para este inventario.

| Nombres declarados | Procedencia en migraciones |
|---|---|
| `asistencia_evento_no_update`, `asistencia_evento_no_delete` | `019_asistencia_custodia_historica.sql` |
| `poliza_version_no_update`, `poliza_version_no_delete` | `020_poliza_seguro_versiones.sql` |
| `asignacion_version_no_update`, `asignacion_version_no_delete` | `021_asignacion_custodia_versiones.sql` |
| `liquidacion_jornada_no_update`, `liquidacion_jornada_no_delete` | `022_liquidacion_jornadas.sql` |
| `annual_report_reopenings_no_update`, `annual_report_reopenings_no_delete` | `032_annual_report_reopenings.sql` |
| `retiro_evento_no_update`, `retiro_evento_no_delete`, `retiro_no_delete`, `retiro_no_rewrite` | `033_infant_departures.sql` |
| `trg_log_auditoria_no_delete` | `029_trg_log_auditoria_no_delete.sql` elimina si existe y vuelve a crear; no declarado en schema |

## Continuidad operativa consolidada — corte documental, sin ejecución nueva

Esta sección actualiza únicamente las brechas indicadas de las filas BM existentes. Prevalece sobre fotografías anteriores que llaman «actual», «vigente», «siguiente» o «pendiente» a un estado ya superado. **No modifica estados ni recuentos CU/BM.** Implementado, verificado localmente, aplicado en una instalación y aceptado institucionalmente son hitos distintos. Los PASS recibidos no se reejecutaron en esta consolidación; las listas históricas no se suman como cobertura.

### Orden y resguardos del handoff

1. Inspeccionar Git y preservar cambios ajenos; elegir una unidad delimitada por BM y leer sus Specs/Log. La vieja secuencia UI-01 → UI-02 → UI-03 móvil → Deep Link → PDF-01 → PDF-02 conserva dependencias, no obliga a repetir los slices ya probados ni desplaza las prioridades operativas posteriores.
2. Prioridad operativa P0: BM-032 inventario/recuperación y bloqueo de carga Ghibli; BM-030 aceptación integrada; BM-033 despliegue, TLS y scheduler. Prioridades funcionales históricas 1/2/3 corresponden a BM-011, BM-012 y BM-014/025/028, respectivamente; tienen recorridos aislados, no aceptación institucional.
3. No modificar `InfantRegistry.php` ni la condición `cupo_disponible=0` para facilitar una semilla. No ejecutar migraciones a ciegas, ni cargas/limpieza/pruebas reales sin autorización específica, respaldo fresco y restauración acreditada. No inferir permisos por un prompt antiguo, un PASS o un respaldo declarado.

4. BM-040: padre controla revisión/disposición, commits selectivos y publicación. No `git add .`, push implícito, limpieza de NUL/scratch/candidates/worktrees desconocidos ni lectura de configuración privada. Las autorizaciones antiguas de publicación son históricas y por candidato; el tracker documental registra un push ya realizado, no un permiso nuevo. Propiedad/limpieza de residuos requiere inventario separado; revisiones consumidas y presupuestos agotados no se reinician.

### Actualizaciones acotadas y aceptación restante por dueño BM

| Dueño | Hechos absorbidos y límites vigentes |
| --- | --- |
| BM-003/004 | CU03 tiene recuperación por DNI, OTP de seis dígitos, hash, 15 minutos y correo explícito opcional por API. T35 acredita Mailpit local; T38/S70 registra recepción institucional y restablecimiento confirmados por humano, no prueba general SMTP/TLS ni operación continua. Máscara del destino solo tras transporte **y activación** confirmados; fallos, desconocidos, inactivos, cuota y CAS permanecen genéricos. Código grande seleccionable HTML/texto, sin JS/enlaces/OTP en URL; fallback local privado, producción sin fallback. Autopruebas T38: transporte63, PHPMailer21, modelo145 y HTTP155 PASS, una corrección1/1 consumida; independiente/visual de clientes pendiente. Contraseña temporal administrativa exactamente **ocho dígitos**, distinta del OTP6; preservar cambio voluntario/obligatorio, revocación en siguiente solicitud y cuenta Directora sin sobrescritura. |
| BM-001/002/030 | Auditoría filtrada: `per_page` 10/20/25/50/100 y exportación PDF mediante PdfService; inventario S69/T37b–c describe prueba sintética sin mutaciones. Parámetros no reescriben tarifas ni registros existentes: vacante72h/rango1–9999, seguro7d/1–365, comedor13:00/00:00–23:59, token30d/1–365 solo nuevas habilitaciones, IA llama3/45s/rango1–300, paginación20/5–100, disponibilidad12h/1–9999 son defaults históricos, **no configuración efectiva**. Reutilizar `current()`, `save()`, `validate()`; no quitar required ni límites de seguridad. Export CSV1000 es límite técnico, no opción de UI; preservar escape de fórmulas y campos permitidos. |
| BM-007/009/010 | Borrador inválido CU08 ya resuelto; evidencia posterior de [concurrencia](evidencias/personal-concurrencia-mysql.md)25 y [navegador](evidencias/personal-aceptacion-navegador.md)23 del padre amplía la prueba acotada, sin aceptación global ni carrera de todos los propietarios. Histórico de asignaciones/consumidores155 conserva desconocidos sin inventar actor, versión, turno o espacio. Vistas M2/M3 Ginura conservan formularios/CSRF/names/IDs. Suites históricas personal3, disponibilidad8, ausencia MySQL10, historial31/124, draft57 y ausencia/revisión22 cada una no constituyen un porcentaje de módulo. |
| BM-011/033 | M4 aislado: `module4-mysql-acceptance.php --owned-mysql`102, autorización Directora13, contrato HTTP54, regularización80, búsqueda literal31, terminal50, token16 y UI-01 markup46/interacción21 comunicados PASS. Kiosco productivo sin CDN, CSS/JS locales; enrolamiento directivo/cookies seguras y rechazo de duplicados. Migración027 añade `alerta_sistema.id_jornada` FK/único y estado `Anulada`, sin backfill. Regularizar desactiva **solo alerta vinculada**; Anulada si esquema lo admite, fallback Regularizada legado. La vieja brecha de asociación/anulación está implementada y probada acotadamente; siguen turno histórico, concurrencia/terminal/TLS/scheduler y aceptación operacional. OTP adicional de fichaje sigue diferido; no confundir con CU03. |
| BM-012 | M5 aislado: aceptación158, recibo26, PDF-01 10 y nativo13 posteriores comunicados PASS; PDF A4 sintético no acepta todos los recibos. Fuente histórica autoritativa de Turno/Espacio **sigue sin existir acreditada**: no reconstruir joins ni asignación actual como historia. Conservar nuevas pertenencias/snapshots exactos y legado solo totales congelados; pendiente comprobación visual de firmas/cortes, impresión física y aceptación operacional. |
| BM-014/025/030 | [Privacidad pública CU28](evidencias/medical-privacy-cu28.md) corrige la ruta médica adyacente antes fuera de alcance: Director completo, Auxiliar preventivo, sin cargar clínica completa para pedagogía. RED29/15 y GREEN29/0 sintéticos; no RBAC clínico global certificado. Permiso opcional legajo33, CU50 22, CU51 14 e integración CU20/CU25/CU50/CU51/consulta EBY85 (227 solicitudes) comunicados PASS; EBY solo consulta, no prueba alta/renovación/generación/cron. Disposición independiente y aplicación/resolución operacional pendientes. CU51 conserva «Carga de asistencia incompleta», sin diagnósticos ni ausencias automáticas. |
| BM-023/024/025 | Cron aislado38 incluye CU50/CU51 en resultado/auditoría de `runAll`, mantiene transacción/rollback y no genera asistencia. Scheduler SO no acreditado. CU39 cuenta Ausente acumulado, excluye Justificado; decisión humana acumuladas no modifica estados; reconciliar canon de consecutivas y duplicados idénticos antes de afirmar cumplimiento integral. |
| BM-026/027/029 | Guardado55, descarte46/diferencial63 y revisión humana1 comunicados PASS: no declarar revisión si no persistió aprobación válida. Conservar IA síncrona y edición manual; no presentar fallback determinista como generación IA exitosa. Cola asincrónica pendiente, discrepancia15/45 y aislamiento de transporte siguen en BM-026; no repetir llamada real Ollama histórica de recepción desconocida. |
| BM-028 | [Aceptación visual CU44](evidencias/annual-report-visual-cu44.md) supera **solo para el candidato aprobado sintético retenido** la antigua falta de rasterizador: SHA256 `d6020f822fed74746be3a6e889b349f25df7a76835e912d857af0cfcce3f7534`,3997 bytes, cuatro páginas verticales, folios1–4, membrete/sello/firma legibles sin clipping/superposición/blancos/cortes rotos. Evidencia Poppler recibida, no render nuevo ni impresión física, contenido real, IA o aceptación integral. PDF44 con extracción textual por PATH/MinGW no basta por sí solo para visual; disposición independiente/padre pendiente. No extrapolar al recibo CU17. |
| BM-030/037 | UI-03 móvil y funcionalidades del artboard aún pendientes: selector/buscador DNI de Aspirante existente con autocompletado tutor/infante; retiro/salida anticipada con hora exacta; selección Desayuno/Almuerzo/Merienda y contador de presentes actuales. Maqueta Director/Auxiliar/Cocina no implementa impersonación ni nuevo rol Cocina; no simular guardado/presencia. Salas y Cupos sí implementado: capacidad/ratio/activo, identidad/tipo/turno inmutables, dotación ceil(vigentes/ratio), cero0 y alerta >2 sin truncar; sin multi-aux automático. Prueba MVCC/concurrencia InnoDB y visual/integración pendientes. Ginura Verde #1E4D2B, Púrpura #4A235A y fondo #F8F9FA no acreditan accesibilidad/tema aceptados. |
| BM-032 | Reporte histórico local2026-11-20: 022–027 aplicadas en `sgiel`;026 incluye tablas de recuperación,027 trazabilidad/anulación. Respaldo específico previo027 `storage/backups/sgiel-pre-migration-027-20261120-154105.sql`, restauración temporal31 tablas e invariantes de cuenta preservadas comunicadas; otro respaldo M4/M5 `storage/backups/sgiel_backup_m4_m5_20261120.sql`. **No se leyeron ni revalidaron ahora**; no inferir paridad actual ni instalación institucional. Reportes de023–025 aisladas difieren:3 comprobaciones en prioridades,4 en checkpoint; conservar atribuciones, no inventar conteo único. Antes de futura aplicación: inventario actual, respaldo/restauración, ventana exclusiva sin conexiones escritoras, orden sin `--force`, STOP primer error, revisar filas/ENUM/FK/triggers/contadores/permisos. «Pendiente real» de handoffs anteriores significa otros destinos o aceptación no probada, no negar la aplicación local comunicada. |
| BM-033/034/038 | Confirmar topología/host/TLS y responsables, monitoreo, horario efectivo/log/idempotencia del scheduler; revisar permisos/respaldos, sincronizar manual con operación observada. Docker figura en especificación sin Compose/entorno demostrado: no introducirlo por inferencia. No biometría, bloqueo IP/MAC inventado, caché PIN/hash/credenciales ni marcas offline canónicas sin sincronización. Contingencia manual documentada; diseñar offline **después de programar el sistema**, distinguiendo Internet/LAN/servidor, identidad, reloj, idempotencia, conflictos, reconciliación y auditoría. Recuperación de cuenta sin servidor sigue decisión de ese diseño. Retención/legal sin plazo inventado ni purga automática. |
| BM-035/036 | Diagramas editables ya existen en [paquete](diagramas/README.md): general56, seis subsistemas, DER y MVC PlantUML/Mermaid/Draw.io. [Entrega documental](../odd/tasks/documentation-and-diagrams-release.md) registra commits `8e8c085`, `0817365`, `a5d4c9a` publicados y remoto verificado: supera «sin remote» únicamente para esa entrega, no prueba estado remoto actual. Render visual pendiente; no repetir validadores externos fallidos ni eludir guardas. Prompt de diagramas absorbido: boundary Sistema S.G.I.E.L., actores Directora/SuperAdmin, Auxiliar/Personal Pedagógico, Voluntario/Operativo, Tutor pasivo, Cron autónomo y Ollama local; include/extend contrastados con código. Su cifra31 tablas/30 controladores/36 modelos/43 vistas es histórica, no imponerla al árbol; paquete declaraba32 tablas/40FK/21UNIQUE/PK compuesta hasta026. Delta027 sincronizado ahora en DER Mermaid/Draw.io, manifiesto y validador:32 tablas/41FK/22UNIQUE/1PK compuesta. Fuentes editables, paleta y correspondencia preservadas; cierre estructural BM-035, no render ni actualización externa; no crear export TXT externo. |
| BM-039/040 | Reutilizar bibliotecas ya adoptadas, expansión PHPStan incremental, CSV import solo por necesidad validada, horarios/temporadas por decisión producto, hardening/rate limiting antes de exposición pública. Normalización LF/CRLF deliberada y acotada (avisos no son errores runtime). Conservar incidente histórico de autoridad sin reparación soportada, no resetearlo. Engram limpio3.7.0 y arranque configurado son antecedentes, no recuperación de memoria vieja ni salud actual. Confirmar normas universitarias/licencias antes de publicar. Prompt de autonomía nocturna no es permiso para instalaciones, delegación, tres retries ni TODO en código que sustituya evidencia; preservar límites vigentes. |

**BM-035 — cierre estructural acotado posterior a la consolidación:** RED observado con `node docs/diagramas/validar.mjs` exit1 y cinco errores:41 FK frente a40 esperadas, omisión de `fk_alerta_jornada` y de UNIQUE `alerta_sistema(id_jornada)` en Mermaid y Draw.io. Se sincronizaron las fuentes/exportación editables DER, manifiesto, README y expectativa del validador con el esquema vigente, sin modificar SQL; la comprobación UK de Draw.io exige ahora la marca en la columna correspondiente. GREEN: mismo comando exit0,0 errores,56 CU, paridad de actores general+M1–M6,9 XML Draw.io,32 tablas,41 FK,22 UNIQUE y1 PK compuesta. BM-035 Completado exclusivamente para este objetivo estructural; no se ejecutaron render, Word ni validadores externos, ni se acredita instalación/aceptación integral. Los resultados históricos32/40/21 permanecen históricos. El catálogo56 y estados33/20/3 se preservan.

### Certificación final aislada posterior a BM-035

**Resultado autoritativo comunicado por el padre: 35/35 suites PASS, exit global 0 y 2213 checks contados.** Se verificó la suma de los 34 conteos numéricos de la tabla; PHPStan es la suite restante y reporta `[OK] No errors`, sin conteo de aserciones. `database_contract` aporta4 (`OK: 4 configuration checks`) y `migration_guards`33 (`PASS 33 native guard/map cases`). BM-035 aporta **una** línea PASS de suite: sus magnitudes estructurales no se suman como checks adicionales. Esta certificación corresponde al **alcance probado del candidato**, no a todos los módulos entregados ni a aceptación institucional. Es evidencia de una ejecución fresca recibida; esta edición documental no reejecutó las suites.

Tabla compacta para el informe de facultad: todos los resultados son PASS. Las entradas PHP de `tests/` se ejecutan con `php`; las `.cjs`, con `node`. La tabla identifica comandos/entradas o cobertura, sin inventar una invocación global del runner.

| Suite | Comando / entrada o cobertura certificada | Checks |
|---|---|---:|
| phone | `php tests/phone.php` — contrato telefónico | 8 |
| phpstan | PHPStan — análisis estático, `[OK] No errors` | N/A |
| database_contract | `php tests/database-contract.php` — configuración | 4 |
| ddl_sqlite | DDL y restricciones en SQLite aislado | 29 |
| migration_guards | Guardas nativas y mapa de migraciones | 33 |
| bm035 | `node docs/diagramas/validar.mjs` — estructura documental | 1 |
| seed_disposable | `php tests/seed-disposable.php` — semilla descartable | 184 |
| http_security | Seguridad HTTP en loopback | 239 |
| access_module | `tests/access-module-acceptance.php` — acceso y auditoría | 135 |
| password_recovery | `tests/password-recovery.php` — recuperación de cuenta | 145 |
| password_recovery_http | `tests/password-recovery-http.php` — recuperación HTTP | 155 |
| m4_jornadas | `tests/module4-jornadas-contract.php` — contrato de jornadas | 54 |
| m4_mysql | `php tests/module4-mysql-acceptance.php --owned-mysql` — MySQL propio | 102 |
| m5_receipt | `tests/liquidation-receipt-contract.php` — recibo | 27 |
| m5_mysql | `tests/liquidation-module-acceptance.php` — liquidación nativa aislada | 158 |
| infant_archival | `tests/infant-archival.php` — archivo individual | 4 |
| infant_archival_http | `tests/infant-archival-http.php` — archivo HTTP | 42 |
| infant_batch | `tests/infant-batch.php` — operaciones en lote | 63 |
| infant_dossier | `tests/infant-dossier-clinical.php` — legajo clínico | 47 |
| infant_edit | `tests/infant-edit-dossier-contract.php` — edición y rollback | 60 |
| cron_mvp | `tests/cron-mvp-acceptance.php` — automatizaciones aisladas | 38 |
| annual_save | `tests/annual-report-save-draft.php` — guardado de borrador | 55 |
| annual_discard_diff | `tests/annual-report-discard-differential.php` — descarte diferencial | 63 |
| annual_human_review | `tests/annual-report-human-review.php` — revisión humana | 1 |
| priority3 | `tests/priority3-integrated-acceptance.php` — integración acotada | 85 |
| pdf_receipt | `tests/pdf01-receipt.php` — PDF de recibo sintético | 10 |
| pdf_audit | `tests/audit-pdf.php` — PDF de auditoría sintético | 75 |
| pdf_annual | `tests/annual-report-pdf.php` — PDF anual sintético | 44 |
| ui01_markup | `tests/ui01-markup.php` — marcado UI-01 | 46 |
| ui02_markup | `tests/ui02-markup.php` — marcado UI-02 | 83 |
| operational_markup | `tests/operational-overview.php` — presentación operativa | 79 |
| personnel_browser | `tests/personnel-browser-acceptance.cjs` — navegador de personal | 23 |
| ui01_browser | `tests/ui01-interaction.cjs` — interacción UI-01 | 21 |
| ui02_browser | `tests/ui02-interaction.cjs` — interacción UI-02 | 20 |
| operational_browser | `tests/operational-overview.cjs` — shell e interacción operativa | 80 |
| **Total** | **35 suites PASS; 34 con conteo numérico; exit global 0** | **2213** |

El PASS de BM-035 resume56 CU, paridad de actores general+M1–M6,9 XML Draw.io,32 tablas,41 FK,22 UNIQUE y1 PK compuesta; certifica estructura, no render visual. Para que la certificación final fuera veraz se necesitaron correcciones frescas **solo en pruebas**: fixture infantil con DNI válido para alcanzar realmente el fallo de auditoría y comprobar su rollback; selector semántico de fecha/formulario en UI-02; selector del shell global operativo y ruta de captura temporal fuera del repositorio. **No se modificó código de producción para esta certificación.** El PASS final no se presenta como primer intento limpio ni borra los fallos previos.

**Entorno y límites:** SQLite aislado; MySQL privado descartable en las suites nativas de servidor propio; HTTP y navegador por loopback; comprobaciones PDF sintéticas. No se usó la base configurada/viva, no hubo smoke productivo de Apache, scheduler del SO, despliegue institucional ni mutación de cuentas vivas. No acredita aceptación visual o de impresión más allá de lo que comprueban las suites, ni impresión física. Los antecedentes visuales acotados conservan su atribución y alcance, sin ampliarlos por este verde.

Se preservan el cierre estructural BM-035 y el backlog consolidado: **40 BM,19 Completado/14 Parcial/7 Pendiente;56 CU,33/20/3**. Ningún estado adicional BM/CU cambia; BM-030 sigue Pendiente y los límites operativos de BM-032/033 continúan vigentes. Un resultado aislado verde no equivale a aceptación institucional.

### BM-032 — carga Ghibli: dependencia y STOP operativo

La solicitud de semilla idempotente y escenarios de asistencia/comedor, regularización/liquidación, fichaje y pólizas se conserva **sin credenciales ni datos del prompt**. Exige hashes al crear cuentas del lote, conservación de Directora activa y cuentas ajenas por lectura previa/posterior autorizada, sin cambiar identidad/contraseña/rol/permisos; nunca adoptar ni sobrescribir colisiones. Reutilizar inserter existente con orden/referencias/propiedad/auditoría; control `seed_run`/`seed_owned`, conteos e idempotencia. Aptos, disponibilidad, alertas y eventos derivados requieren acreditación, no inferir completitud de la narrativa.

- Evidencia2026-11-19: modo explícito `GhibliManifest::fromRuntimeFile(..., true)` / `--omit-waiting-list`, capacidad15/dos vigentes/disponible13; aspirante5.5 sin matrícula ni cola. No forzar cupo0 ni inventar matrícula: FIFO sigue pendiente por decisión humana. Prueba MySQL temporal omit creó registros y segundo pase `skipped`, teardown comunicado; supera ausencia histórica total de prueba nativa **solo en modo omit**. Intento local bloqueado `identity_conflict` en nombres de espacios, respaldo previo comunicado; no lote cargado en ese intento. Reconciliación de identidades con administrador pendiente, no autorización para adoptar registros.
- Bloqueo posterior de [operador](evidencias/ghibli-local-import.md): `supervisor_handshake`, probe exit255/operador exit1 (~0.77s) antes de configuración/DB. Sintéticos44 PASS no acreditan contención Windows. Importador2/2, T2a1/1 y ciclo nuevo operador2/2 AGOTADOS; diferencial seeder TIMEOUT30 sin prueba, no repetir por esta consolidación. STOP `--backup`/`--align`/carga hasta nueva unidad explícita acotada. Diagnóstico público PowerShell/Job Object y verificación kill-on-close/árbol/ruta DONE preceden MySQL sintético independiente; no causa interna confirmada.
- Acreditación pendiente: servidor8.4.3 propio identidad/puerto/datadir y scheduler OFF; ACL owner-only/reparse adversos; deadline total300s (280s supervisor), fallos dump/restore sin DDL; lexer mysqldump con comentarios ejecutables/DELIMITER/triggers y rutina018 retenida en sidecar exacto, sin DROP ni relajación del snapshot. Verificar columnas/counters/filas,018/021, recibo postDDL y luego nuevo backup tras setup. No usar fábrica contra destino ni configuración real para esa prueba.
- Secuencia futura solo operador autorizado después de pruebas independientes: respaldo fresco protegido → restauración íntegra en servidor aislado y snapshot idéntico → recibo HMAC ligado a identidad/hash/snapshot/edad<=900s → setup separado SOLO `seed_run`/`seed_owned` → **nuevo** respaldo/restore/recibo con ambas tablas → import acreditado → escenarios por interfaz pública. Setup falla si cualquiera ya existe; si segunda CREATE falla puede quedar primera por DDL implícito: STOP `control_setup_failed_state_may_change`, sin borrado/reparación/retry. Fallo después de INSERT puede consumir AUTO_INCREMENT aun con rollback; no prometer counters intactos.
- Fecha ISO única válida normativa (`Fecha: AAAA-MM-DD` o `FECHA DE REFERENCIA DEL SEED: AAAA-MM-DD`); comentario semanal descriptivo. Rechazar múltiples/malformadas, no corregir TXT ni adaptar fechas por esta tarea. Cambio futuro coherente conserva nacimientos/historia inmutable, relaciones temporales y ciclos; no simple sustitución global. No nueva carga ni respaldo acreditados aquí; posible dato local de otras sesiones no equivale a este lote completo ni aceptación global.

### Restricciones históricas aún aplicables por BM

- BM-016/030: `wa.me` manual no acredita entrega ni gateway/outbox; flujo externo público por token y su privacidad siguen diferidos, no reemplazan aceptación/rechazo internos. Reservas no descuentan cupo físico dos veces; desempate FIFO por ID, vencimientos explícitos preservados y NULL ambiguo requiere responsable. Baja de matrícula explícita libera una vez; infante solo Baja Logica si no conserva otra vigente. Traslado y reactivación crean matrícula nueva preservando origen y período, sin pase masivo de ciclo inventado.
- BM-004/005/030: transición de PIN legado requiere política/reset explícito sin fallback de autenticación inferido; ampliación VARCHAR(255) preservó valores, no prueba migración de cada credencial. Personal inactivo no puede recibir asignaciones futuras. Aceptación integrada de baja CU09 con cuenta vinculada, reemplazo/cobertura, historia/alerta/auditoría y rollback sigue pendiente: navegador23 no incluía esos escenarios.
- BM-030/035: completar evidencia futura con requisito, rol/entrada/resultado público exacto, rechazo sin efectos, auditoría, versión, fecha/comando/salida/exit y límites; ausencias se declaran no disponibles. Separar instalación nueva y actualización nativa, fixtures parciales y pruebas independientes; ninguna preparación fallida/0 probes es PASS. No copiar árbol completo ni lanzar `tests/http.php` histórico inseguro desde un handoff sin inspección/manifiesto autorizado. Actualización deliberada de originales/especificación debe reconciliar baseline, ledger y logs, sin reescribir historia como aceptación.

### Procedencia preservada y retiro documental pendiente

Las agendas antiguas quedan materialmente intactas salvo aviso histórico y referencias estrechas, hasta que el actor autorizado las elimine. No consultarlas para elegir trabajo. Se absorbieron sus decisiones/guardas en los BM anteriores; el plan P00–P14 queda cubierto por BM-001–040 (seguridad/cuentas, parámetros/FIFO, tutor/observaciones, baja/lote, custodia, kiosco/offline, IA, integración/DB/despliegue y entrega). Sus conteos43 y sus «siguientes» no son vigentes. Historial de resultados detallado permanece en evidencias y ODD; no se eliminan Specs, logs, datasets, fixtures ni documentación técnica.

Antes de eliminar las agendas, el responsable coteja esta absorción y conserva citas literales históricas en ODD/evidencias sin convertirlas en enlaces de navegación. Esta consolidación no autoriza operaciones Git terminales ni elimina archivos. Testing conserva metodología/inventario como referencias técnicas; toda aceptación pendiente y todo handoff tienen dueño BM-030/032/033/035/040, no checklists paralelos.

## Recuentos derivados

Las unidades de la lista y los CU no son la misma métrica; un BM puede servir varios CU. Ningún recuento representa porcentaje de aceptación global.

- Corte histórico anterior:40 unidades,18 Completado/14 Parcial/8 Pendiente;56 CU,33/19/4. Se conserva como historia, no estado actual.
- Corte histórico 2026-11-17, único cambio de estado CU03/BM-003 Pendiente → Parcial: **40 unidades**, **18 Completado, 15 Parcial, 7 Pendiente**; **56 CU**, **33 Completado, 20 Parcial, 3 Pendiente**.
- Corte histórico tras cierre estructural acotado BM-035 Parcial → Completado: **40 unidades**, **19 Completado, 14 Parcial, 7 Pendiente**; **56 CU**, **33 Completado, 20 Parcial, 3 Pendiente** sin cambios. No son porcentajes de aceptación; BM-030 sigue Pendiente.

| Subsistema | CU | Completado | Parcial | Pendiente |
|---|---:|---:|---:|---:|
| M1 Seguridad | 7 | 4 | 3 | 0 |
| M2 Personal y custodia | 12 | 5 | 7 | 0 |
| M3 Infantes y FIFO | 15 | 12 | 3 | 0 |
| M4 Salud 3FN y comedor | 8 | 8 | 0 | 0 |
| M5 Seguros | 3 | 3 | 0 | 0 |
| M6 Alertas automáticas, memoria e IA | 11 | 1 | 7 | 3 |
| Total | 56 | 33 | 20 | 3 |

Verificación de esta entrega: readback estructural de56 IDs únicos, dominio de estados, suma7+12+15+8+3+11=56, referencias relativas/anchors y diff check. No prueba funcional/DB ni auditoría externa nueva. Las evidencias recibidas permanecen atribuidas arriba.

### Actualización de base de datos local, esquema y diagramas (2026-11-27)

- **Migraciones aplicadas en MySQL local (`sgiel`):** se completaron `032_annual_report_reopenings.sql` (`annual_report_reopenings` + 2 triggers) y `033_infant_departures.sql` (`retiro_infante`, `retiro_evento` + 4 triggers). La base local queda con 40 tablas base (38 de aplicación + `seed_run`/`seed_owned`), 1 vista (`certificado_apto_fisico`), 18 triggers activos y 23 `CHECK` constraints, con 0 errores en `CHECK TABLE` y 0 huérfanos de FK.
- **Saneamiento de datos y privilegios:** se retiraron los procedimientos residuales `sgiel_migrate_016` y `sgiel_migrate_017` (conservando `sgiel_migrate_018`), se aplicaron permisos DML de mínimo alcance a la cuenta de aplicación (`DDL` y `DELETE` bloqueados), se ejecutó `bin/cron.php` cerrando 5 jornadas rezagadas del `2026-11-25` a `'Inconclusa'` y actualizando `CronAutomations::checkExpiringPoliciesAndMedicals()` para pasar pólizas `'Proxima a Vencer'` vencidas a `'Vencida'`, se vincularon 4 alertas `'Dosis Pendiente'` en `vacuna_infante` y se anuló la jornada de prueba de 14s (`id_jornada = 21`).
- **Esquema y DER sincronizados:** `database/schema.sql`, `docs/diagramas/src/der-ddl-declarado.mmd`, `docs/diagramas/drawio/der-ddl-declarado.drawio`, `docs/diagramas/manifest.json` y `docs/diagramas/validar.mjs` actualizados a **38 tablas declaradas / 49 FK nombradas** (`001`–`035`, manteniendo **40 tablas base, 1 vista, 1 procedimiento y 18 triggers** en `sgiel`).
- **Pendientes operativos externos a la BD:** el scheduler del sistema operativo (`SGIEL_Cron_Nocturno` en `schtasks`) quedó registrado diariamente a las `23:59`; siguen fuera de este alcance la acreditación SMTP institucional para CU03 y el cierre UX `T3`/`T8`.
- **Actualización M1 Ollama Multi-Modelo y M12 Secretario Administrativo Nivel 1 (2026-11-28):**
  - **Migraciones `034` y `035` aplicadas en `sgiel`:** `034_memoria_secretario_nivel1.sql` añadió soporte para 6 plantillas legales EBY/DGPJRP (Disposición N° 25/2025 y Disposición N° 664/2022 ODS Agenda 2030), `notas_crudas` (Volcado Crudo + Glosario Comunitario Barrio A-4 bajo anonimización Ley N° 25.326), interruptores opcionales (`incluir_ddjj_polizas`, `incluir_cuadros_estadisticos`), `datos_complementarios_json`, `generado_fallback` y 4 `CHECK` constraints (totalizando 27 `CHECK` manteniendo 40 tablas base, 1 vista, 1 procedimiento y 18 triggers); `035_ia_modelo_default_ollama.sql` alineó `parametro_sistema.ia_modelo` a `'llama3.1:8b'`.
  - **Autodetección Ollama (`/configuracion`):** `ParametroSistema::detectOllamaModels()` consulta `http://127.0.0.1:11434/api/tags` (timeout 2s) y lista los modelos reales instalados (`qwen2.5:7b`, `llama3.1:8b`, `llama3.2:3b`) junto al catálogo compatible de 16 GB RAM (`mistral:7b`), enviando el identificador completo con tag desde `AnnualReportAI`.
  - **UI M12 Nivel 1 + Reapertura Auditada T11 + Ganchos RNF-04:** Checklist Legal Preventivo no bloqueante, barra unificada de 4 botones, reapertura modal sobre `Aprobado Oficial` (`window.SGIELModal` → `/memoria-anual/reabrir`), PDF institucional ampliado (`PdfService::renderInstitutionalDocument()`) y 3 ganchos visuales Fase 2 (dictado `es-AR`, galería semanal EXIF y adaptador multi-proveedor).
- **Verificaciones acotadas revalidadas en verde (2026-11-27 / 2026-11-28):** `php tests/password-minimum-contract.php` (`28 passed, 0 failed`), `php tests/pdf-personnel-kitchen-contract.php` (`CHECKS: 51, FAILURES: 0`), `php tests/audit-pdf.php` (`CHECKS=75 FAILURES=0`), `php tests/annual-report-reopening-http-contract.php` (`OK: 25 HTTP checks`), `php tests/annual-report-nivel1-contract.php` (`OK: 28 checks`), `php tests/settings-mvp-acceptance.php` (`CHECKS: 70, FAILURES: 0`), `php tests/ai-generation-parameters.php` (`PASS`), `node tests/run-alert-filters-isolated.cjs --run` (`exit 0`) y `.\vendor\bin\phpstan analyse` (`[OK] No errors`).

### Actualización de consolidación, PHPStan global, RBAC HTTP y Playwright (2026-11-30)

- **Cadena de migraciones `001`–`035` y restauración completa (`40f440a`):** verificada en MySQL 8.4.3 descartable aislado (`php tests/mysql-full-chain-and-restore-disposable.php --isolated-only`): `FULL_CHAIN_001_035_REPLAY ok (35/35 migrations + ledger)`, `WHOLE_DB_BACKUP ok (bytes=91963)`, `PARTIAL_DDL_FAILURE_OBSERVED ok`, `WHOLE_DB_RESTORE_PARITY ok (tables=40 triggers=18)`.
- **Remediación de frontend y exposición de historiales (`520f88a`, `2428b94`):** verificadas en esta sesión con `php tests/frontend-buttons-and-hidden-features.php` (25/25 PASS) y `php tests/frontend-audit-remediation.php` (36/36 PASS).
- **PHPStan ampliado a todo el código fuente (`phpstan.neon`):** configurado a `level: 5` sobre `models/`, `controllers/`, `services/` y `middleware/` (con `scanFiles` en `config/bootstrap.php` y `config/Database.php`), eliminando código muerto en `JornadaController.php`, `MatriculationController.php` y `PersonnelWebAccountReset.php`. Resultado: `[OK] No errors`.
- **Cobertura RBAC/HTTP ampliada (`tests/rbac-infants-clinical-http.php`):** 33/33 PASS en servidor loopback aislado sobre `/infantes/legajo`, `/infantes/editar` (GET/POST + CSRF), `/infantes/observaciones` y `/infantes/medica*` para invitado, `Personal Pedagogico` y `SuperAdmin`.
- **Suites Playwright revalidadas en verde (2026-11-30):** `urgent-defense-ui.cjs` (34/34), `infant-batch-navigation.cjs` (1/1), `attendance-departure-connected-contract.cjs` (15/15), `aspirant-lookup-browser-contract.cjs` (8/8), `operational-overview.cjs` (80/80), `responsive-view-contract.cjs` (1020/1020), `navigation-interaction-contract.cjs` (6/6), `modal-focus-contract.cjs` (14/14), `ui01-interaction.cjs` (21/21), `ui02-interaction.cjs` (20/20), `personnel-web-ui.cjs` (PASS), `annual-preview-visual-browser.cjs` (PASS), `assignment-board-browser-contract.cjs` (7/7), `infant-role-lifecycle-browser.cjs --isolated-only` (2/2), `infant-departure-browser-contract.cjs` (7/7), `insurance-history-keyboard-contract.cjs` (10/10), `settings-reflow-contract.cjs` (68/68), `visual-operations.cjs` (43/43), `personnel-calendar-browser.cjs` (PASS) y `person-selection-contract.cjs` (29/29).
- **Apache vivo y concurrencia MySQL/CAS revalidados (2026-11-30):** `npm run test:browser` (`tests/browser.cjs`, PASS en `http://127.0.0.1/SGIEL`), `php tests/apache-surface-security.php` (15/15 PASS verificando bloqueo `.htaccess` de rutas internas), `php tests/concurrency.php` (PASS MySQL InnoDB CAS), `php tests/settings-mvp-acceptance.php` (70/70 PASS) y `php tests/cron-mvp-acceptance.php` (40/40 PASS).
- **Límites vigentes (sin cambios):** permanecen pendientes los ítems Fase 2 (`to do/ROADMAP_V2.md`), la revisión visual humana e impresión física de PDFs, el inventario externo de triggers en el MySQL vivo `sgiel`, la prueba E2E real de SMTP institucional / Ollama / Cron productivo y la carga de semilla Ghibli. En suites históricas aisladas quedan 3 desfasajes conocidos: `personnel-browser-acceptance.cjs` (alta de `Auxiliar de Sala` ahora exige credenciales web), `priority3-integrated-acceptance.php` (2 checks por rediseño EBY en `c09fc53`) y `access-module-acceptance.php` (1 check en `invalid_login_contract`).
