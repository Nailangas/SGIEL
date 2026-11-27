# T9 — asistencia, asignaciones y comedor: evidencia acotada

Alcance S3/S4: fuente actual y contratos sintéticos aislados; sin datos reales, bootstrap ejecutado ni configuración privada. El navegador se ejercitó únicamente en la actualización conectada de asignación descrita abajo. Política suministrada: auxiliar ve información preventiva mínima de todos los infantes, asistencia solo de su custodia/sala/turno; preview efectiva de auxiliar no ve totales globales de comedor. No se cambió política ni fuente. El parent confirmó 3/3 para preview integrada de asistencia; esto no certifica todos los flujos ni sustituye la revisión que corresponda al resto de T9.

| Requisito | Campo/acción/rol y controles de fuente | Prueba, estado | Brecha |
|---|---|---|---|
| Salud preventiva mínima para todos | `PreventiveHealthController::show`: auxiliar activa o Directora en preview; consulta primaria de identidad sin filtro de sala, detalle con grupo/RH, alergias activas, alertas vinculadas y último apto; `views/medical/preventive-list.php` escapa salida. Política anterior `docs/evidencias/medical-privacy-cu28.md` confirma vínculo de auxiliar sin nueva restricción por sala. | UI 20/20 incluye lista y detalle sintéticos, consultas sin campos sensibles y auxiliar activa; sesión 32/32 ruta permitida. | Solo un infante en fixture; no demuestra listado multisalitas completo ni flujos reales. |
| Asistencia propia | `AttendanceController::form` obtiene custodia activa por usuario y rechaza selección distinta; `InfantAttendance::rollCall` consulta matrícula vigente y sala, alergias por sala. Modelo valida propiedad, fecha, turno permitido y matrícula activa dentro de transacción antes de escribir. | UI 20/20 incluye seis rechazos de custodia/matrícula/fecha/turno sin cambios de tablas ni secuencias. | No prueba GET real de lista multisalitas o cambio de turno; el modelo valida turno permitido, no compara reloj contra turno actual. |
| Sin registrar y asignaciones | Vista de asistencia muestra `Sin registrar` cuando no hay custodia; con custodia un registro ausente aparece preseleccionado `Presente`. Director selecciona sala/turno; lectura no crea custodia (`AttendanceController::form`). `RoomShiftAssignment::assign` exige Directora activa, colisión/disponibilidad y transacción con historial y auditoría. | Asignación 31/31 integración de modelo: alta, reemplazo, rechazos, historial y rollback. | No prueba formulario/controlador de asignación, lectura de asistencia ni UX de default; no afirmar cobertura completa. Aunque `ensureDirectoraCustody` puede crear asignación automática, el formulario inspeccionado no la llama; no se concluye que no existan otros llamadores fuera del alcance. |
| Feedback y cálculo global | `AttendanceController::submit` valida CSRF y datos, pasa rol efectivo al modelo, escapa errores; éxito no-SuperAdmin exacto `Asistencia de la sala registrada.`; SuperAdmin recibe totales. `saveAttendance` emite y guarda orden global por fecha/turno dentro de la transacción, conservando asistencia ajena; consultas globales son internas. | Asistencia 16/16; UI 20/20 prueba auxiliar sintética, flash, 2 presentes globales y fila ajena intacta; raciones 6/6. | Fixture HTTP de guardado usa actor auxiliar sintético, **no** sesión real de Directora en preview: falta prueba integrada de preview → guardar → feedback. Tampoco prueba todas las salidas o condiciones concurrentes. |
| Preview sin totales globales | `RolePreview::effectiveUser` cambia rol efectivo a pedagógico; `permits` excluye `/comedor`, `/comedor/emitir`, `/comedor/pdf`; dashboard evita consultas globales según UI. | Sesión 32/32 y UI 20/20: navegación, dashboard, selección preview y ruta de asistencia. | No hay prueba HTTP de esos tres endpoints de comedor en preview ni guardado con preview efectiva. Las rutas generales en `config/routes.php` admiten `Personal Pedagogico` para comedor; `AttendanceController::kitchen` consulta orden global y `emit` permite auxiliar activa. Esto es fuente para auxiliar real, no prueba de autorización integral ni cambio de política; revisar con parent sin extrapolar la restricción específica de preview. |

## Asignación conectada sintética en navegador — actualización

En `ec6b440`, `node tests/assignment-board-browser-contract.cjs` terminó exit 0, 7/7 etapas PASS writer y parent; assessment medium `reviewDue false`, sin nueva aprobación nativa y sin cambios de fuente productiva. El contrato histórico de modelo 31/31 no se repitió. Además, lint `php -l tests/fixtures/assignment-board-browser-router.php` y `node --check tests/assignment-board-browser-contract.cjs` exit 0. Chromium envió el formulario real con auxiliar disponible y recibió 303 → GET; la vista real mostró sala, fecha, turno, responsable y estado, y el readback confirmó tablero público, historial, auditoría y actor sintético. Un GET posterior preservó el snapshot. Controlador y modelo reales, SQLite propio persistente y actor Directora fijo; no demuestra autenticación, dispatcher, base real, concurrencia ni apariencia visual. JS y recursos no documentales bloqueados. Artefactos: `odd/scratch/verification-artifacts/assignment-board-browser/1795753397598-2304/`; temp conservado por el runner. No prueba reasignación forzada ni cierra T9; el estado de revisión de comedor permanece intacto. La brecha de formulario/controlador de la tabla anterior corresponde al corte previo.

## Navegación compartida — comparación diferencial acotada

Una única ejecución de `php tests/auxiliary-kitchen-access-contract.php --nav-preserve --baseline C:/Users/naila/AppData/Local/Temp/gpk1KZjv/sgiel-nav-baseline-3bKUCX.php` terminó exit 1: 8 PASS y 16 FAIL, en 24 comparaciones de seis actores y cuatro rutas. La cantidad del enlace de comedor coincidió con lo esperado en los 24 casos; falló la igualdad estricta del resto HTML para los cuatro actores administrativos. El comparador solo elimina el anchor y compara texto byte a byte: la diferencia de salto de línea asociada al condicional PHP del anchor es una causa probable, no verificada. Tras una corrección del comparador que normaliza exclusivamente el espacio entre el contenedor, el anchor de comedor opcional y el enlace médico inmediato, una ejecución autorizada del mismo comando devolvió exit 0, 24/24 PASS. Se conserva la comparación exacta del resto HTML y la comprobación independiente de presencia del enlace; se comprueban seis actores y cuatro rutas. La prueba usa SQLite en memoria y `DirectorPolicy` real; no observa navegador. Verifier independiente `mwww94p3` reportó MET para esta unidad y navegación 24/24; revisión nativa no disponible, no aprobada.

## Auxiliar real y comedor — reproducción histórica de seguridad

Posteriormente se implementó una guardia de Directora activa en rutas y controlador; evidencia y límites de validación en `docs/evidencias/auxiliary-kitchen-access-contract.md`. Estado acotado `guard_verified_independent_native_unavailable`: verifier independiente `mwww94p3` MET, 16 comprobaciones de política sin fallos frente a 17 PASS del writer; preview 3/3, UI 20/20, asistencia 16/16 y raciones 6/6. El parent evaluó revisión nativa alta/no evaluable por `odd` preexistente no rastreado: desconocido no implica aprobación y no se emitió candidato nativo. Las tres superficies productivas de la guardia siguen sin commit ni entrega; T9 sigue parcial. El resultado RED siguiente es histórico, no estado actual.

Política comunicada por el parent (paráfrasis, no cita textual): una auxiliar no debe acceder a conteos globales de comedor; el cálculo global interno de asistencia debe preservarse. La restricción previa de preview no demostraba el caso de auxiliar real.

`php -l tests/auxiliary-kitchen-access-contract.php`: exit 0, sin errores de sintaxis. Una única ejecución `php tests/auxiliary-kitchen-access-contract.php`: exit 1, cuatro fallos esperados del contrato de autorización:

```text
PASS active authenticated auxiliary without preview
FAIL /comedor status=200 total=2 rooms=0 body_empty=no
FAIL /comedor/pdf status=200 total=2 rooms=2 body_empty=no
FAIL /comedor/emitir status=303 total=none rooms=0 body_empty=yes
FAIL public order and audit unchanged
FAILURES 4
```

La sesión sintética verifica usuario activo 2, rol efectivo pedagógico, voluntaria auxiliar activa, consulta real `DirectorPolicy` negativa y ausencia de preview. Las rutas, middleware, controlador y consultas del modelo son reales; `renderView` y `renderPdf` capturan datos en JSON, sin generar PDF binario. Dos salas sintéticas presentes contribuyen al total; el PDF capturado contiene desglose de dos salas. La emisión devolvió redirección y cambió el snapshot de orden/auditoría expuesto por fixture, no exclusivamente interfaces públicas de producción; no se midieron secuencias. SQLite y escrituras son sintéticos en temp con limpieza en `finally`. Se comprueba 403 y cuerpo exacto esperado; el fallo no acredita corrección ni revisión. Fuente: rutas `config/routes.php:43-45`, controladores `kitchen`, `kitchenPdf` y `emit`, y autorización de actor en modelo. Sin cambios de guardias ni código productivo; Risk 2 y resolución/revisión quedan al parent.

## Preview integrada de asistencia — evidencia adicional acotada

`php -l tests/role-preview-attendance-flow.php`: exit 0, stdout `No syntax errors detected in tests/role-preview-attendance-flow.php`, stderr vacío. `php tests/role-preview-attendance-flow.php`: exit 0, stderr vacío, stdout íntegro:

```text
PASS director preview saves own attendance with neutral feedback and global kitchen calculation
PASS foreign custody rejected without changing director observables
PASS preview kitchen GET PDF and emit denied without changing director observables
```

Servidor HTTP y SQLite sintéticos en temp; autenticación, proyección de preview, controlador y modelos reales, con login y helpers de fixture. Render sustituido por JSON de datos del controlador: no acredita HTML ni PDF binario. El snapshot de Directora usa interfaces públicas de modelos de asistencia y auditoría y GET de comedor; compara registros y conteo de auditoría, no todas las secuencias internas. La sesión conserva identidad y binding; el rol almacenado se establece en la fixture y el middleware real lo consulta. La limpieza del servidor y temp se realiza en `finally`. No usa bootstrap ni DB real. Las brechas de preview señaladas en la tabla anterior corresponden a los contratos históricos; esta prueba añade la integración descrita aquí. El parent confirmó el mismo alcance integrado 3/3. En aquel corte permanecían pendientes contadores no observables, formulario/controlador y UI de asignaciones, otras interfaces y flujos por rol; la actualización conectada posterior acredita el recorrido positivo acotado, no T9 completo.

## Render existente del tablero de asignaciones

`php tests/ui02-markup.php`: exit 0; stderr vacío; stdout íntegro:

```text
PASS mixed dedicated CSS
PASS mixed filter and manual GET refresh
PASS mixed explicit response context
PASS mixed server-only uncovered alert
PASS mixed assignment form count
PASS mixed row 0 exact hidden payload
PASS mixed row 0 availability/force preserved
PASS mixed row 1 exact hidden payload
PASS mixed row 1 availability/force preserved
PASS mixed row 2 exact hidden payload
PASS mixed row 2 availability/force preserved
PASS mixed escaped content
PASS mixed no new script/live claim
PASS covered dedicated CSS
PASS covered filter and manual GET refresh
PASS covered explicit response context
PASS covered server-only uncovered alert
PASS covered assignment form count
PASS covered row 0 exact hidden payload
PASS covered row 0 availability/force preserved
PASS covered escaped content
PASS covered no new script/live claim
PASS empty dedicated CSS
PASS empty filter and manual GET refresh
PASS empty explicit response context
PASS empty server-only uncovered alert
PASS empty assignment form count
PASS empty escaped content
PASS empty no new script/live claim
PASS explicit empty board
PASS noaux dedicated CSS
PASS noaux filter and manual GET refresh
PASS noaux explicit response context
PASS noaux server-only uncovered alert
PASS noaux assignment form count
PASS noaux row 0 exact hidden payload
PASS noaux row 0 availability/force preserved
PASS noaux row 1 exact hidden payload
PASS noaux row 1 availability/force preserved
PASS noaux row 2 exact hidden payload
PASS noaux row 2 availability/force preserved
PASS noaux escaped content
PASS noaux no new script/live claim
PASS explicit empty availability
PASS error dedicated CSS
PASS error filter and manual GET refresh
PASS error explicit response context
PASS error server-only uncovered alert
PASS error assignment form count
PASS error row 0 exact hidden payload
PASS error row 0 availability/force preserved
PASS error row 1 exact hidden payload
PASS error row 1 availability/force preserved
PASS error row 2 exact hidden payload
PASS error row 2 availability/force preserved
PASS error escaped content
PASS error no new script/live claim
PASS success dedicated CSS
PASS success filter and manual GET refresh
PASS success explicit response context
PASS success server-only uncovered alert
PASS success assignment form count
PASS success row 0 exact hidden payload
PASS success row 0 availability/force preserved
PASS success row 1 exact hidden payload
PASS success row 1 availability/force preserved
PASS success row 2 exact hidden payload
PASS success row 2 availability/force preserved
PASS success escaped content
PASS success no new script/live claim
PASS long dedicated CSS
PASS long filter and manual GET refresh
PASS long explicit response context
PASS long server-only uncovered alert
PASS long assignment form count
PASS long row 0 exact hidden payload
PASS long row 0 availability/force preserved
PASS long row 1 exact hidden payload
PASS long row 1 availability/force preserved
PASS long row 2 exact hidden payload
PASS long row 2 availability/force preserved
PASS long escaped content
PASS long no new script/live claim
CHECKS 83 FAILURES 0
```

El contrato existente aislado renderiza vista y layout reales con arrays sintéticos, sin bootstrap ni DB. Comprueba formularios, payload oculto, cantidad de opciones, fuerza, contexto, cobertura, escape, estados vacíos y nombres largos; solo consulta turno Mañana, no identifica valores/textos de cada opción ni prueba versión de custodia, interacción, teclado, envío o persistencia. La vista no contiene JavaScript inline propio; no se ejecuta JavaScript. No acredita geometría, concurrencia ni CU-13 completo. El fixture usa SuperAdmin sintético, no una sesión de Directora ni grupos reales.

Pendientes concretos: contrastar opciones y etiquetas con datos de Directora y ambos turnos; ampliar más allá del recorrido positivo conectado de formulario/controlador y persistencia con historial descrito arriba; lectura de asistencia multisalitas y cambio de turno; concurrencia y contadores no observables; selección y teclado en navegador. Son brechas de certificación, no defectos funcionales demostrados. La discrepancia de permisos de comedor para auxiliar real descrita arriba requiere cotejo de política por el parent antes de concluir defecto. El parent consolida la evidencia y decide el siguiente paso técnico acotado.

## Ejecución y limpieza

Cinco comandos ejecutados una vez, en primer plano, PHP local; todos código 0, stderr vacío en salida observada. Se reproducen stdout íntegros a continuación. Los runners con archivos usan directorios aleatorios bajo temp del sistema y `finally` termina procesos y elimina sus fixtures; salida exitosa confirma que esos bloques no reportaron error, no es auditoría independiente del filesystem. `kitchen-rations` usa SQLite en memoria. El primer runner copia `config/bootstrap.php` público y extrae funciones sin ejecutar bootstrap; los demás routers usan solo modelos/controladores y rutas públicas con SQLite sintético. Sin acceso a cuentas o DB real.

### `php tests/infant-attendance.php` — exit 0; 16/16
```text
PASS new history starts empty without inferred legacy versions
PASS creation preserves controller response
PASS creation captures exact attendance, authenticated actor and snapshot
PASS rectification preserves controller response
PASS rectification retains first version and captures changed assignment and actor
PASS two batch audits preserved with exact event links and no personal payload
PASS successful same-state write retains existing behavior and records its operation
PASS invalid request leaves complete state and counters unchanged
PASS invalid request leaves complete state and counters unchanged
PASS invalid request leaves complete state and counters unchanged
PASS unauthorized actor rolls back all effects
PASS skipped invalid row creates no version
PASS asistencia_evento failure rolls back attendance, events, order, audits and counters
PASS log_auditoria failure rolls back attendance, events, order, audits and counters
PASS fixture immutable constraint rejects mutation without effects
PASS fixture immutable constraint rejects mutation without effects
CHECKS: 16
```

### `php tests/role-preview-session.php` — exit 0; 32/32
```text
PASS nonpreview director admin preserved
PASS director enters preview with fixed redirect
PASS identity and password binding unchanged
PASS unsafe routes denied
PASS guarded operational routes allowed
PASS rejected switch leaves state unchanged
PASS rejected switch leaves state unchanged
PASS rejected switch leaves state unchanged
PASS rejected switch leaves state unchanged
PASS GET cannot switch
PASS director returns
PASS non-director entry denied 2
PASS non-director return denied 2
PASS non-director entry denied 3
PASS non-director return denied 3
PASS nonpreview sibling authorization preserved
PASS forged preview cleared
PASS forged preview cleared
PASS invalid password binding destroys session
PASS stale director preview cleared
PASS baseline differential 1 /admin
PASS baseline differential 1 /disponibilidad
PASS baseline differential 1 /ausencias
PASS baseline differential 1 /personal
PASS baseline differential 2 /admin
PASS baseline differential 2 /disponibilidad
PASS baseline differential 2 /ausencias
PASS baseline differential 2 /personal
PASS baseline differential 3 /admin
PASS baseline differential 3 /disponibilidad
PASS baseline differential 3 /ausencias
PASS baseline differential 3 /personal
OK
```

### `php tests/role-preview-ui.php` — exit 0; 20/20
```text
PASS preview CSRF selector, amber return, legacy GET inert
PASS preview has independent CSRF return button posting Directora
PASS preview navigation restricts director URLs
PASS director navigation preserved
PASS dashboard skips global queries
PASS preview minimal list
PASS director preview preventive detail never selects sensitive fields
PASS preventive invalid or missing id
PASS preventive invalid or missing id
PASS inactive or unknown actor denied before clinical reads
PASS inactive or unknown actor denied before clinical reads
PASS active auxiliary preventive access
PASS foreign custody denied without row or sequence changes
PASS foreign enrollment denied without row or sequence changes
PASS inactive enrollment denied without row or sequence changes
PASS stale custody denied without row or sequence changes
PASS inactive custody denied without row or sequence changes
PASS invalid shift denied without row or sequence changes
PASS owned attendance hides global kitchen totals while preserving global order and foreign attendance
PASS director kitchen success flash preserved
CHECKS=20 FAILURES=0
```

### `php tests/assignment-history.php` — exit 0; 31/31
```text
PASS: create returns ID and public board shows assigned auxiliary
PASS: effective creation appends one history event
PASS: public history API preserves unknown legacy without inferred events
PASS: creation records actual actor, typed non-PII snapshot and capture time
PASS: creation preserves all unrelated rows, resolves only matching alert and retains exact audit
PASS: no-op retains assignment ID
PASS: no-op adds exact existing audit only, without history or other counter changes
PASS: forced replacement preserves original row and public board behavior
PASS: replacement appends exact before/after and retains earlier immutable event
PASS: replacement preserves full unrelated state and exact forced audit/counters
PASS: collision message and all rows/counters preserved
PASS: availability rejection preserves all rows/counters
PASS: missing room preserves existing guard
PASS: missing auxiliary preserves existing guard
PASS: invalid date guard unchanged
PASS: invalid shift guard unchanged
PASS: inactive actor rejected without any mutation
PASS: non-director actor rejected without any mutation
PASS: append-only restriction rejects mutation with full state unchanged
PASS: append-only restriction rejects mutation with full state unchanged
PASS: existing legacy row has no invented historical actor/version
PASS: legacy before is captured now and marked unknown, not backfilled
PASS: collision still precedes injected write failure
PASS: history failure rolls back new row, history, alerts, audit and counters
PASS: availability guard remains prior to write
PASS: history failure rolls back existing row and every counter
PASS: collision still precedes injected write failure
PASS: audit failure rolls back new row, history, alerts, audit and counters
PASS: availability guard remains prior to write
PASS: audit failure rolls back existing row and every counter
PASS: missing history table fails closed and rolls back all rows/counters
CHECKS: 31
```

### `php tests/kitchen-rations.php` — exit 0; 6/6
```text
PASS empty attendance preserves zero rations
PASS one allergy retains previous one-special-one-standard behavior
PASS two active allergies in one child produce only one special ration
PASS all active dietary warnings survive and inactive allergy is excluded
PASS repeated public report preserves the complete result
PASS two allergic children produce two special rations while retaining three warnings
ALL 6 CHECKS PASSED
```

Además del contrato UI anterior, no se ejecutaron pruebas adicionales, diagnóstico T8 ni `medical-privacy-cu28` (T12). Ningún fallo o skip entre los cinco comandos; flujos no cubiertos quedan pendientes arriba. T3/T6/T8 conservan sus bloqueos previos. Evaluación nativa no disponible no equivale a aprobación; su gestión corresponde al parent.
