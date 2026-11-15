# Operaciones infantiles en lote — CU27

Candidato T2, S1–S2/S6/S9/S10/S11/S12. Estado actual: **code_verified_scoped; operación018 pendiente y evaluación nativa de revisión no disponible; T2 no done**. Independiente SQLite63/42/27/diferencial válido y contraste MySQL solo lectura SUCCESS comunicados por padre. Concurrencia nativa permanece evidencia exclusiva del escritor. Antecedentes de preparación fallida y GREEN43/53 preservados abajo no representan el estado actual. Producción sin migración018; DDL vivo no autorizado en esta etapa.

## Uso

Desde el padrón, abrir **Gestión Múltiple de Infantes en Lote** (`GET /infantes/lote`). La búsqueda reutiliza CU18: DNI de infante/tutor, nombre/apellido, estado, espacio y turno. Se muestran hasta 100 infantes por búsqueda con sus matrículas históricas. Refine los filtros para localizar otra selección. Marque una matrícula explícita por infante, individualmente o mediante «Seleccionar todos» (elige la primera matrícula mostrada por infante; revise su estado antes de confirmar).

Elija acción, destino y turno cuando corresponda. El espacio existente determina sala y turno; no se crea un turno paralelo ni un contador adicional. El resumen muestra miembros, acción, destino, turno y ciclo. La confirmación y CSRF son obligatorios en `POST /infantes/lote`. Solo la Directora operativa activa tiene acceso, también si su rol web es pedagógico; un SuperAdmin sin esa función no tiene permiso.

- **Cambiar de Salita/Turno**: seleccione matrículas Vigentes, sin otra vigente por infante y con destino diferente. Se inactivan los orígenes y se crean matrículas con IDs nuevos, mismo ciclo lectivo y fecha del traslado. S9: `transfer_new_enrollment`, «Traslado con matrícula nueva — recomendado».
- **Dar de Baja en Lote**: seleccione matrículas Vigentes e ingrese motivo (1–255 caracteres, sin controles ni datos clínicos). Se inactivan solo las seleccionadas; el expediente pasa a Baja Logica únicamente si no conserva otra vigente. El motivo se conserva únicamente en matricula.motivo_baja de las matrículas seleccionadas; no se copia texto libre al log. Requiere aplicar la migración 018 mediante una futura operación autorizada.
- **Reactivar Matrícula en Sala**: seleccione matrículas Inactivas de infantes sin ninguna Vigente, indique destino/turno y nuevo ciclo, válido (rango YEAR 1901–2155), sin exigir un año posterior al historial. Crea matrícula Vigente nueva con fecha actual e ID nuevo, sin modificar el historial inactivo. S6: `reactivation_new_enrollment`, «Crear una matrícula nueva — recomendado».

No hay borrado físico. Asistencias, custodia, fechas e IDs anteriores permanecen intactos. No se añaden reglas clínicas. Reenviar la misma selección ya procesada se rechaza por estado no elegible sin volver a liberar/ocupar cupos ni auditar. No es un mecanismo de idempotencia por token: el identificador explícito de matrícula origen y su estado previenen repetición.

## Atomicidad y capacidad

Antes de escribir se valida todo el lote (1–100 infantes, IDs positivos estrictos y únicos, pertenencia de cada matrícula, estados, destino, turno, ciclo y capacidad agregada). La Directora se bloquea y revalida dentro de la transacción. Infantes y matrículas se bloquean en orden por ID; espacios se bloquean en orden numérico. Se reutiliza `VacancyReservations::offers/unreserved/claim/promoteAvailable`: las ofertas ajenas reservan capacidad, las propias se reclaman sin doble débito físico. Cada nueva matrícula consume un cupo físico; las ofertas no lo consumen por separado. Después de consolidar liberaciones se promueve una vez por espacio liberado mediante el helper existente, con orden FIFO fecha/ID y respeto de reservas previas.

La creación usa `InfantMatriculation::createInTransaction`, extracción mínima autorizada por S10: `approve_batch_matriculation_core`, «Autorizar reutilización de InfantMatriculation». El llamador conserva transacción, validaciones, bloqueos y auditoría; el núcleo crea matrícula, consume cupo, activa expediente y reclama oferta. `matriculate()` conserva su contrato público y control transaccional previo.

Una auditoría del lote, en la misma transacción, registra actor, fecha, acción, IDs de miembros/matrículas origen/nuevas y destino/ciclo. No contiene nombres, DNI, motivo libre ni historia clínica. Fallos de promoción o auditoría revierten todo el lote. Mensaje de capacidad exacto del canon: «La salita destino solo posee X vacantes disponibles y usted ha seleccionado Y infantes. Ajuste la selección o el cupo antes de continuar». Éxito: «Se actualizaron N expedientes exitosamente.»

## Evidencia observada

- RED `php tests/infant-batch.php`: exit255, `FAIL public missing batch GET flow / read-only`, antes de implementar el flujo.
- GREEN `php tests/infant-batch.php`: exit0, 43 PASS; incluye GET real, vista, búsqueda DNI, selección, Directora, CSRF, entradas inválidas, lote mixto, capacidad cero/insuficiente con reservas, turno ajeno, rollback de promoción/auditoría, éxitos con estado completo exacto de las tres acciones, historia/fechas/IDs, FIFO empate fecha/ID, duplicados y propiedad transaccional del núcleo. Fixture HTTP usa controlador/modelo/vista/rutas reales, identidad/CSRF de fixture explícitos y observación de tablas/secuencias exclusivamente de fixture.
- `php tests/infant-archival-http.php`: exit0, 42 PASS.
- `php tests/vacancy-reservations.php`: exit0, 27 PASS, SQLite ordinario.
- `php tests/vacancy-reservations.php --differential 3a16d0298530c6650077b81c4148b6ba6ff92a42`: exit0; base/candidato exit0, stdout 1378 bytes idéntico, stderr0; 27 controles y efectos públicos idénticos. Solo fuentes necesarias extraídas mediante git show en temporal externo, retirado por el runner.

Una corrección de teardown: referencia PDO del creador retenida impedía retirar SQLite en Windows. Repetición después de liberar la referencia: 43 PASS sin advertencias. Se conserva para retirada por padre el residual de esa ejecución: `C:/Users/naila/AppData/Local/Temp/gpki92b9/gabi1bfz/sgiel-batch-a37036afecd261ec`. No se ejecutó limpieza retrospectiva.

## Continuación de aceptación — historia del bloqueo XPath

Se retiró la regla no canónica de año posterior al máximo histórico: CU27 no la exige y schema.sql:389–401 solo tiene PK por ID, sin UNIQUE de infante/ciclo. RED observado exit255 en reactivación de ciclo actual; después de retirar la regla, esa reactivación y estado completo pasan. Se añadieron rollback público de auditoría para baja/reactivación y lotes mixtos con estado/counters completos. Reserva propia Confirmada: éxito y estado completo sin doble débito observados.

Último `php tests/infant-batch.php`: exit255 después de 45 PASS; `DOMXPath::query(): Invalid expression` en tests/infant-batch.php:115 por comillas escapadas dentro de expresión XPath entre comillas simples. El fallo impide ejecutar los controles posteriores de selección con múltiples matrículas y comprobaciones finales de logs. Hubo un ajuste de fixture de capacidad (tres ofertas existentes, no dos) antes de este fallo. No se corrige nuevamente por límite de la continuación; presupuesto total 2/2 consumido conservadoramente. Prueba completa NO GREEN. Regresiones CU26 HTTP42 y reservas27 exit0; diferencial base3a16d02 exit0 stdout1378/stderr0 idénticos. Sin MySQL ni index/auth real.

Se deduplican resultados CU18 por infante y la UI desmarca otra identidad del mismo infante al marcar manualmente. Estas últimas comprobaciones no tienen evidencia runtime completa debido al fallo XPath. T2 in_progress/CU27 awaiting_verification bloqueada por prueba candidata fallida, no done.

## Evidencia del escritor — corrección XPath verificada

Nueva unidad acotada autorizada literalmente: «si autorizo las veces que sean necesarias hasta que termines todas las tareas». Solo quoting XPath tests/infant-batch.php:115 y documentación; sin cambios de negocio ni reinicio del presupuesto anterior CU27 (2/2 agotado). Se reprodujo exit255 tras 45 PASS y los dos warnings XPath/length; se retiraron únicamente los escapes de comillas dobles dentro de los dos literales XPath PHP simples, conservando las dos identidades y las aserciones de longitud exacta.

GREEN del escritor `php tests/infant-batch.php`: exit0, 53 PASS, sin warnings ni errores observados; stdout termina `CHECKS 53`. Incluye los controles antes inaccesibles: ambas matrículas activas renderizadas una vez, rechazo de doble identidad, lote mixto con otra Vigente y baja de identidad alternativa con estado completo preservado. Servidor stdout vacío y stderr solo transporte, comprobados por el runner. No se ejecutó JavaScript en navegador.

PRESERVE reejecutado: `php tests/infant-archival-http.php` exit0, 42 PASS; `php tests/vacancy-reservations.php` exit0, 27 PASS; diferencial contra `3a16d0298530c6650077b81c4148b6ba6ff92a42` exit0, base/candidato stdout1378 idéntico y stderr0, 27 controles por lado y efectos públicos idénticos. Una corrección XPath de una autorizada consumida; cero restantes en esta unidad. Este resultado superó el fallo XPath histórico, no sustituye verificación independiente. Estado posterior vigente: T2 blocked por CU27 tras preparación independiente fallida, como se detalla debajo. No hubo limpieza retrospectiva ni ejecución MySQL/live.

## Historia: preparación independiente fallida y observaciones iniciales

Informe recibido del padre, no reejecutado aquí: independiente `mwhfx7nr-1f-gz0a` falló en preparación antes de pruebas, **0 probes**, incluso con temporal canónico Node C:/WINDOWS/temp. No obtuvo PASS runtime. No se atribuye una causa adicional no observada ni se solicita reintento automático.

Observaciones estáticas comunicadas, pendientes de reproducir/contrastar y **no confirmadas como bugs**:

- Posible llamada desde `InfantBatch::search` al filtro turno de `InfantRegistry` que refiere `m.turno`, ausente de matricula canónica: verificar recorrido efectivo antes de concluir.
- Posible ausencia del punto final en mensaje exacto de capacidad: cotejar literal canónico y respuesta pública; la descripción anterior no resuelve el señalamiento.
- Motivo validado sin retención y posible conflicto con `motivo_baja` canónico: contrastar contrato/esquema sin inventar almacenamiento de texto privado o clínico ni nueva política.
- `createInTransaction` con actor opcional null permisivo: contrastar contrato público previo y consumidores; una ausencia de autorización en legado no prueba por sí sola una nueva regresión de seguridad.

CU27 está bloqueado y no listo para commit; CU26 sigue done acotado, commit `3a16d0298530c6650077b81c4148b6ba6ff92a42`, cierre nativo consumido `review-19387ed97c36b65a`. T1 done, commit `647f3564a9d5f9200fe753c4a746ae9f3d491fd6`, cierre consumido `review-1e8722b6765478f9`. No consultar/repetir esas revisiones; otros frentes pendientes.

El padre debe obtener continuación humana delimitada para resolver preparación aislada, reproducir observaciones y autorizar únicamente arreglos confirmados, con ejecutor, superficies, presupuesto y checks acotados. Esta documentación no autoriza continuar ni reinicia CU27 2/2 o XPath 1/1 agotados. Sin pruebas, cambios fuente, DB, limpieza ni revisión en esta actualización.

## Historia: contraste S11 antes de autorización S12

Autorización S11 registrada en seguimiento, con dos correcciones agrupadas nuevas sin reiniciar presupuestos anteriores. Esta continuación todavía no ejecutó tests ni cambió negocio.

El contraste de documentos confirma una discrepancia concreta: `docs/project-specification.md:1876` define `matricula.motivo_baja VARCHAR(255)` como causa registrada de baja CU27; `database/schema.sql:389–401` carece de esa columna y la búsqueda acotada de migraciones no encontró motivo_baja. No se puede satisfacer literalmente esa persistencia mediante las superficies actuales sin cambiar esquema. Copiar motivo libre a auditoría general no es una sustitución autorizada: faltaría un control de privacidad que impida incluir personas/datos clínicos, y una lista inventada de motivos perdería información exigida por el contrato. No se implementó ninguna de esas políticas.

La hipótesis de puntuación no coincide con el literal CU27:933 leído: las comillas terminan en «continuar» sin punto; no se añade uno. La fuente de InfantBatch::search elimina turno antes de llamar CU18, por lo que el supuesto SQL m.turno no está confirmado y necesita reproducción pública. La API nueva con actor opcional sí requiere el contraste y endurecimiento solicitados, aún sin editar. No se presenta esta inspección como prueba runtime de ninguna hipótesis.

Se solicita al padre resolver exclusivamente la superficie de persistencia del motivo antes de escribir negocio: ampliar esquema/migración para campo dedicado canónico o diferir ese frente conservando CU27 parcial. No se concede ampliación aquí. Presupuesto nuevo S11 0/2 usado; CU27 anterior 2/2 y XPath1/1 permanecen agotados. Independiente y resto de checks pendientes; no retry de preparación iniciado.

## Historia: resultado S11/S12 del escritor antes de verificación independiente

S12 literal: `approve_cu27_reason_schema`, «Autorizar campo dedicado y migración preparada». Dos grupos S11 consumidos: (1) motivo dedicado/DDL y fixture, (2) API nueva cerrada; 0/2 restantes, sin reinicio de presupuestos anteriores.

Contraste de cuatro señalamientos:

- **Turno refutado en el recorrido probado**: GET público /infantes/lote?turno=Manana sobre fixture sin matricula.turno pasa antes de cualquier corrección. InfantBatch ya retiraba turno antes de CU18. No se cambió ese recorrido ni InfantRegistry.
- **Punto final refutado**: literal CU27:933 termina en «continuar» sin punto entre comillas. Los rechazos HTTP comparan exactamente ese literal y pasan; no se alteró puntuación.
- **Motivo confirmado y corregido**: RED público exit255 en estado completo posterior a baja, con nueva columna nullable en fixture pero todavía sin persistencia. Ahora baja guarda el motivo validado UTF-8 no vacío hasta255 caracteres solo en las identidades seleccionadas. Traslado y reactivación no inventan motivo de baja; histórico permanece. Auditoría conserva únicamente metadatos/IDs, sin texto de motivo. Pruebas rechazan vacío,256 caracteres,array y UTF-8 inválido sin cambios de filas/counters.
- **Actor opcional confirmado y corregido en API nueva**: RED exit255 en denegación de null antes del endurecimiento. createInTransaction exige int actor sin default, transacción activa, bloqueo/revalidación DirectorPolicy; null y actores0/2/3/4 se rechazan sin cambios. Inserción compartida privada para matriculate legado conserva política pública anterior; no se atribuye nueva escalada al contrato legado.

GREEN `php tests/infant-batch.php` exit0,63 PASS, servidor stdout vacío/stderr transporte solamente. Estado completo verifica motivo, auditoría sin payload y no interferencia entre las tres acciones. PRESERVE HTTP42 y reservas27 exit0; diferencial base3a16d02 exit0, 27 por lado, stdout1378/stderr0 y efectos idénticos. Solo evidencia del escritor; independiente mwhfx7nr-1f-gz0a anterior sigue sin runtime, no se reintentó preparación aquí.

DDL **preparado, no aplicado ni ejecutado**: database/schema.sql agrega motivo_baja nullable VARCHAR(255); migración018 agrega columna sin backfill y preflight de motor, inventario/atributos basales. Rechaza esquema desconocido/ya migrado antes de ALTER; procedimiento retenido y ejecución sin --force, sin cleanup ni rerun ciego. DDL MySQL y guardas necesitan prueba futura autorizada; SQLite no las certifica. CU27 permanece operacionalmente pendiente de migración y aceptación independiente; no cierre T2.

## Verificación nativa aislada — evidencia parcial

Padre comunica independiente `mwhgmsk1-1j-mxps` PASS63HTTP/42CU26/27reservas/diferencial fullbase3a16d02. No equivale a prueba nativa independiente. Autorización nueva solo fixture MySQL, una corrección harness máxima, negocio y migración018 inmutables; presupuestos anteriores intactos.

`php tests/infant-batch.php --native` exit0: DB única `sgiel_cu27_verify_871cc3ca4a57a161`; migración018 exacta SHA256 `ae85bb0aa41544d3f4db3910433e971cc2151241c61bcdcbfff932bd06450f6c`, cliente mysql.exe exit0/stdout vacío/stderr vacío. Una ejecución de DDL exclusivamente en fixture: fila previa no vacía preservada, nueva columna NULL, metadata varchar(255)/nullable/defaultNULL exacta; PK/FK/índices/inventario constraints antes/después iguales. No DDL producción. Rutina018 retenida.

`php tests/infant-batch.php --native-existing sgiel_cu27_verify_871cc3ca4a57a161` exit0: dos workers concurrentes acreditados en data_lock_waits sobre barrera de actor; ambos exit0 stderr vacío. Traslados compiten por una plaza: uno éxito, otro denegación exacta capacidad0; una matrícula nueva, un débito destino, liberación origen1, una auditoría, oferta FIFO notificada sin débito físico extra y fechas originales conservadas. Núcleo nuevo deniega actor0 manteniendo transacción del llamador y sin cambios de filas.

**No completado**: pareja bajas duplicadas no ejecutada porque el ganador dejó origen2 y worker solo implementa baja origen1; rollback de auditoría no ejecutado por ausencia de hijo archivado elegible. Trigger `fixture_audit_failure` quedó retenido en fixture. No se ejecutaron Unicode255/256, guarda sintética de esquema desconocido/ya migrado, ni reactivate concurrente. No se afirma que esos checks pasaron ni cobertura nativa completa. Sin corrección harness aplicada hasta este punto; limitación requiere continuación acotada del padre sobre la fixture retenida, no otra DB/DDL ni cleanup automático.

Hash agregado solo COUNT de tablas vivas sgiel antes/después en ambas ejecuciones idéntico `255966db14e3803633cf7176560780349345bf93683a7fbd035176a65148b6df`; no se leyeron filas privadas ni se ejecutó DML/DDL vivo. Fixture/rutina/trigger conservados para padre, sin DROP ni usuarios/grants. AUTO_INCREMENT observado tras competencia: log2/matricula4; no se exige que InnoDB counters retrocedan al rollback. T2 awaiting_native_independent, no done; nativo aún parcial.

## Continuación nativa, fase con trigger retenido

Una corrección harness autorizada aplicada: worker recibe identidad explícita y modo `--native-existing NAME complete` continúa sin recrear DB ni repetir018. `php tests/infant-batch.php --native-existing sgiel_cu27_verify_871cc3ca4a57a161 complete` exit0,6 PASS (incluye existencia fixture), sin stderr/diagnósticos observados. Unicode256 mediante apply público se rechaza sin cambios de filas/counters. Unicode255 llega al fallo audit esperado; rollback conserva filas completas de matrícula/motivo, infante, espacios, FIFO y log. Counters metadata fresca antes/después iguales en este caso: log2→2, matrícula4→4; no se exige ese comportamiento para otros rollbacks InnoDB.

Predicado exacto `n<>6` extraído del guard de inventario018 y evaluado SELECT read-only: metadata aplicada7 y desconocida derivada8 se rechazan; baseline6 pasa ese predicado. Esto NO es ejecución de procedimiento ni prueba de todas sus guardas; no hubo nueva llamada018 ni DDL.

Pendiente acción exacta del padre después del rollback observado: `DROP TRIGGER \`sgiel_cu27_verify_871cc3ca4a57a161\`.\`fixture_audit_failure\`;`. El escritor no ejecutó DROP ni alteró el trigger. Después, ejecutar de nuevo `php tests/infant-batch.php --native-existing sgiel_cu27_verify_871cc3ca4a57a161 complete`: fase ya preparada de dos bajas sobre la misma identidad Vigente real con barrera data_lock_waits, persistencia255 y comparación completa de efectos; todavía NO ejecutada ni acreditada.

Presupuesto harness1/1 consumido, sin nueva corrección disponible ni reinicio de ciclos previos. Fixture y rutina retenidas; hash agregado vivo pre/post igual255966db14e3803633cf7176560780349345bf93683a7fbd035176a65148b6df. T2 awaiting_native_independent, no done. Rollback nativo de reactivación y pareja archivo/reactivación no acreditados; la fase observada prueba rollback de baja únicamente.

## Cierre de evidencia nativa del escritor — fase posterior PASS

Padre comunica retirada exacta del trigger fixture_audit_failure en sgiel_cu27_verify_871cc3ca4a57a161, exit0, exclusivamente aislada. Humano reafirma literalmente: «autorizo todas las tomas de decisiones que mejor se adapten al proyecto, las veces que sean necesarias hasta que termines todas las tareas, si te bloqueas en alguna, automaticamente busca en internet como resolverlas , busca en los foros y reutiliza todas las herramientas y bibliotecas disponibles». No se amplió presupuesto ni se investigó un problema ya resuelto.

Ejecución única preparada `php tests/infant-batch.php --native-existing sgiel_cu27_verify_871cc3ca4a57a161 complete`: exit0,13 PASS, sin diagnósticos stderr observados. Dos bajas sobre la misma identidad Vigente real acreditadas simultáneamente en data_lock_waits: workers exit0/stderr vacío; uno devuelve éxito count1, otro denegación exacta «El lote contiene matrículas no elegibles.». Una sola liberación y auditoría, motivo Unicode255 intacto, demás filas/historia/FIFO preservadas por comparación completa. Auditoría mínima con pertenencia correcta, sin payload del motivo. Unicode256 rechazo sin efectos y predicado018 read-only también pasan.

Counters frescos antes/después de esta fase: log_auditoria2→3, matricula4→4. Hash agregado vivo pre/post idéntico255966db14e3803633cf7176560780349345bf93683a7fbd035176a65148b6df. Fixture y rutina018 retenidas para padre; trigger ya retirado por padre, no por escritor. No hubo DB nueva, migración018 repetida ni DML/DDL producción. Harness1/1 agotado intacto; ningún arreglo adicional.

Evidencia nativa del escritor completada para alcance autorizado observado: migración exacta y preservación, competencia de traslados, rollback de baja/auditoría y límites Unicode, concurrencia de bajas, núcleo actor/propiedad transaccional y metadatos/guard inventario read-only. No se atribuyen pruebas nativas de otras parejas ni de todas las guardas del procedimiento. T2 **awaiting_native_independent**, no done; corresponde al padre aceptación independiente y limpieza posterior. Independiente SQLite previo mwhgmsk1-1j-mxps PASS preservado; no equivale a aceptación nativa.

## Estado vigente — contraste independiente acotado y revisión no disponible

Padre comunica `mwi0gmbs-1o-z232` SUCCESS mediante lectura MySQL8.4.3/InnoDB de fixture existente. Motivo nullable varchar255; matrículas IDs1/2 Inactiva (ID2 motivo255), ID3 Vigente; PK/FK/índices/constraints intactos. Rutina018 existe, hash `6493de000042a17d966e2d6ab2bf356cc9478547d76ff66b1d376cf40ad81b42`; fuente018 hash `ae85bb0aa41544d3f4db3910433e971cc2151241c61bcdcbfff932bd06450f6c`. Metadata producción sin motivo_baja ni rutina018. Información recibida, no consultada nuevamente aquí. No hubo reejecución independiente de concurrencia; permanece solo escritor.

Independiente anterior `mwhgmsk1-1j-mxps` PASS63HTTP/42CU26/27reservas/diferencial fullbase3a16d0298530c6650077b81c4148b6ba6ff92a42 continúa válido. Esto acredita código en alcance acotado, no cierre T2 ni despliegue. Migración018 solo aplicada a fixture; producción permanece preparada/no aplicada y sin autorización de DDL vivo actual.

Padre comunica evaluación nativa de revisión no disponible: fallo por declaración untracked pese a selección prevista de gentle_review_run; inspección de selección explícita ready no resuelve assess. No se creó linaje de autoridad ni consentimiento, no hubo review run. Sin aprobación inferida, opt-out, replay o reset. Estado T2 code_verified_scoped con operación018 y revisión pendientes; presupuestos agotados intactos.

Último literal humano registrado S13: «continua trabajando, ya tengo dos cuentas de Codex y una de Antigravity, es posible que pongas a varios agentes a trabajar ?». Padre informa dos agentes internos en paralelo, T3 exploración solo lectura; no escritor fuente ni cuentas externas configuradas acreditados. Esta actualización solo documental no ejecuta pruebas/DB/revisión ni modifica código. Memoria/mirror53 pendiente del padre: no disponibles herramientas canónicas search/fullread/update, sin persistencia afirmada ni save duplicado.

## Preparación documental de aplicación018 — S15, NO ejecutada

Decisión humana «Autorizar aplicación controlada»: nuevo respaldo/restauración validada y mantenimiento exclusivo antes de ejecutar018 una vez. Padre/DBA son ejecutores futuros; este escritor no crea/lee/copia/transmite dumps ni consulta manifest con snapshots privados. S14 «Conservar cada versión — recomendado» resuelve custodia T3; no incorpora019 a este despliegue.

### Evidencia de repositorio y límites actuales

- Cliente existente: `C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe`; dump previsto en el mismo directorio como `mysqldump.exe`, existencia/versión a verificar por operador antes de usar (no ejecutado aquí).
- `.gitignore` excluye `/storage/*`; `git check-ignore` confirmó candidatos018. `.htaccess` raíz prohíbe storage y `storage/.htaccess` declara `Require all denied`. No prueba HTTP/ACL actual: operador debe comprobar denegación HTTP real en todos los vhosts y ACL NTFS privada antes de generar respaldo; no inventar403 observado.
- `storage/mysql-deployment/validation.json` **existe**, comprobación de existencia únicamente; no leído. No asumir ausencia ni sobrescribirlo. No reutilizar respaldo final antiguo como respaldo fresco018.
- `database/preflight/mysql_deployment_validation.php` existe, pero sus prepare-live/apply-live/resume-recovery pertenecen al delta016/017 y manifest histórico. Sus funciones comparadoras documentadas en despliegue-base-datos.md sirven de referencia, NO ejecutar sus modos para018. No hay orquestador018 revisado listo en esta unidad; no se crea helper aquí.
- Mantenimiento existente es ventana humana específica de SGIEL (docs/evidencias/despliegue-base-datos.md:21–24), no un flag técnico comprobado. GET_LOCK no cerca aplicación no cooperante; no detener servicios compartidos ni tocar grants/globales.

### Secuencia acotada del padre/operador privado

1. Confirmar responsable, inicio y exclusividad de SGIEL: web/kiosco, scheduler/cron, CLI/importadores y administradores sin escrituras hasta cierre explícito del padre. Confirmación fresca: la ventana histórica no se presume abierta. Si no puede cercar todos los productores, STOP antes de respaldo/DDL; requiere mecanismo específico separado, no afirmar bloqueo HTTP inexistente.
2. Autorizar almacenamiento/ACL privada y DB recuperación única `sgiel_cu27_018_restore_<UTC14>_<hex16>` mediante nombre concreto generado y collision-check. Candidatos exactos iniciales: `storage/mysql-deployment/cu27-018-pre.sql`, `storage/mysql-deployment/cu27-018-validation.json`; si existen, STOP sin sobrescribir ni borrar. No abrirlos en chat/herramientas del escritor. No incluir dumps en git, respuestas, logs o servicios externos.
3. Operador captura baseline completo **en proceso privado**, no imprime filas: endpoint127.0.0.1:3306/MySQL8.4.3/DATABASE()sgiel, inventario/motores, hashes/recuentos de TODAS las tablas mediante serialización determinista por PK de valores tipados/NULL/binarios y SHA256 de flujo, metadata/SHOW CREATE, PK/FK/UK/CHECK (incluido enforcement), índices, allocation efectivo, triggers/rutinas/eventos/definers/SQL_MODE. No usar GROUP_CONCAT truncable ni solo COUNT como prueba de igualdad. Publicar únicamente cantidades/digests y booleanos; raw snapshots privados. Sin lógica ad hoc que ignore cambios.
4. Obtener nuevo dump con comando argument-array equivalente siguiente, **no ejecutado**; reservar destino inexistente y no sobrescribir. Tamaño>0, SHA256, exit0 y stderr saneado sin datos; conservar hash inmutable. Nunca imprimir dump:

```text
C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqldump.exe --protocol=TCP --host=127.0.0.1 --port=3306 --user=root --default-character-set=utf8mb4 --single-transaction --routines --triggers --events --hex-blob --no-tablespaces --set-gtid-purged=OFF --result-file=C:/laragon/www/SGIEL/storage/mysql-deployment/cu27-018-pre.sql sgiel
```

5. **Barrera privada**: restauración necesita leer el dump, que contiene datos personales. Este escritor no está autorizado a hacerlo. Operador privado/DBA debe validar internamente completion y ausencia de CREATE DATABASE/USE/redirecciones calificadas peligrosas antes de importar. Herramienta actual018 específica para esto aún no aprobada; no sustituir por inspección visual/chat ni invocar helper histórico. Registrar solo PASS/hash/tamaño, nunca contenido. Si no dispone de operador/herramienta privada capaz de estas guardas, STOP: respaldo no validado.
6. Operador crea exclusivamente DB recuperación con nombre collision-checked aprobado, mismo charset/collation, y restaura con stdin privado del dump, comando diseñado sin `--force`:

```text
C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe --protocol=TCP --host=127.0.0.1 --port=3306 --user=root --default-character-set=utf8mb4 --database=sgiel_cu27_018_restore_<UTC14>_<hex16>
```

`<...>` son campos deliberadamente no ejecutables, a sustituir por el único nombre aprobado, sin interpolación libre; stdin handle al archivo, no shell echo/contenido en comando. No restaurar sobre sgiel. Comparar todas las filas/recuentos/hashes y metadatos/rutinas/triggers/eventos con baseline. Comparadores existentes permiten normalizar únicamente CRLF fuera de tokens bajo SQL_MODE probado y allocation equivalente no regresivo, nunca borrar diferencias de lógica/definer/constraints. Sin DML de prueba sobre vivo. Mismatch => STOP, no nueva copia/restore/retry automático ni DDL.
7. Solo tras paridad independiente aceptada, ventana vigente y permisos administrativos efectivos, revalidar baseline/ausencia de motivo_baja y sgiel_migrate_018; rechazo de ya aplicado/parcial/desconocido. Verificar SHA256 fuente018 exactamente `ae85bb0aa41544d3f4db3910433e971cc2151241c61bcdcbfff932bd06450f6c`. Revalidar inventario del guard018 (matricula seis columnas basales) y estado actual, sin adaptar SQL sobre la marcha.
8. Padre ejecutaría una única vez bytes exactos018, stdin handle desde archivo fuente, sin --force, sin redirección de dump:

```text
C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe --protocol=TCP --host=127.0.0.1 --port=3306 --user=root --default-character-set=utf8mb4 --batch --database=sgiel
```

Entrada exclusiva `database/migrations/018_matricula_motivo_baja.sql`; comando no ejecutado en esta unidad. Guardar exit y salida saneada. El procedimiento permanece: no DROP/rerun. Primer error => STOP, conservar evidencia/ventana.
9. Comparación privada posterior: hashes de TODAS las filas previas iguales proyectando solo nueva columna fuera de comparación; motivo_baja NULL para cada matrícula previa; ninguna fila agregada/borrada, ningún otro cambio de tabla/índice/FK/PK/CHECK/trigger/evento/rutina previa. Únicos deltas permitidos: columna nullableVARCHAR255 defaultNULL en matricula y nueva rutina018 con definición fuente esperada. Counters efectivos sin regresión; no aceptar diferencias sin explicación. Sin invocar CU27 mutante sobre datos reales como smoke test. Publicar solo resultados agregados, no datos de niños.
10. Padre acepta verificación independiente, registra manifest018 separado (hash backup/tamaño, nombre recovery, timestamps/responsable sin PII, digests/paridad/delta/exits y aplicación única). Cierra ventana únicamente después de consistencia/compatibilidad. Artefactos y recovery retenidos hasta decisión posterior de limpieza; no se autoriza DROP/eliminación aquí.

### Recuperación y STOP

DDL hace commit implícito: no prometer rollback SQL. Antes de ALTER fallido, conservar base y evidencia; después de cambio parcial, mantener aplicación cercada, DBA determina estado real y plan específico. No restaurar respaldo encima de vivo por defecto: podría perder escrituras/datos no relacionados. Recuperación validada permanece separada; cualquier restauración sobre vivo exige decisión adicional con alcance/delta conciliados y preservación de escrituras posteriores. No eliminar columna/rutina ni tocar otras tablas para forzar reentrada.

Prerrequisitos **no satisfechos en esta unidad**: ventana fresca confirmada, rutas nuevas/ACL/HTTP verificados para operación, backup fresco y restore/paridad privados, herramienta018 acotada/operador privado, baseline vivo actual y permisos efectivos. Próxima acción exacta del padre: asignar operador privado y delimitar validación018 de respaldo/restauración (sin DDL todavía), confirmar ventana y nombres concretos inexistentes; obtener evidencia agregada independiente antes de ordenar paso8. S15 concede aplicación condicionada, no elimina estas barreras ni permite al escritor acceder al dump. No hay bloqueo de decisión custodia: S14 resuelta; T3a–d detallados en seguimiento y019 no aplicado con018.

## Límites

SQLite prueba atomicidad y contadores de fixture, no locks concurrentes InnoDB ni conservación de AUTO_INCREMENT después de rollback MySQL. El index real se conecta y despacha en código, verificado estructuralmente; HTTP completo de login/AuthMiddleware/index y concurrencia MySQL quedan para verificación autorizada del padre. No se leyeron credenciales ni se ejecutó contra DB real. La prueba de regresión confirma el contrato existente de matrícula, sin endurecer sus permisos o cambiar consumidores ajenos.
