# MVP auxiliary availability — CU-10
Recurring Monday–Friday morning/afternoon grid for the active auxiliary linked to the session. No JWT issuance, assignment creation or absence endpoint in this slice.
Base1a38855/0b28e87; feature branch, local commits only.

## Specs
S1. "continua trabajando en el Mvp ahorrando tokens y guardando en la memoria lo que dejas para programar despues de terminar de armar el \"esqueleto\"...Si hay, resuelve los Fallos y Advertencia existentes...Acepto tus sugerencias y te doy la autorizacion. recuerda: reutilizar herramientas,materiales,etc, de la web para ahorrar trabajo y tokens..aplicar las funcionalidades de git... tienes la autorizacion de detectar mejoras fuera de la documentacion original base @\"Documentacion en Proceso S.I.G.E.L. .md\" ... quiero un codigo bien organizado y limpio"
S2. User selected "Exigir horario para liberar asignaciones": "Recomendado: sin horario, no calcular plazos ficticios; sólo bloquear cambios que afecten una asignación." Session auth follows existing MVP; JWT/deep link deferred separately.
S3. GET/POST /disponibilidad for Personal Pedagogico only and own linked active Auxiliar de Sala. Guest303 login, other role/unlinked/inactive403. Grid10 slots Lunes–Viernes x Manana/Tarde; absent row means unavailable. No submitted auxiliary ID accepted. POST CSRF403, malformed slots422, stale preview409, successful303. Repeated unchanged save no audit. Preserve existing other-user grid/state.
S4. Unchecking a matching recurring slot inspects all current/future Activa assignments in local America/Argentina/Buenos_Aires. Configured disponibilidad_horas (default12) threshold: less blocks409; exact threshold allowed. Missing start time blocks only affected release with clear message. Exact original12h message: "No es posible modificar la disponibilidad a menos de 12 hs de un turno con salita asignada. Por favor, registre un Aviso de Inasistencia". For non12 policy display actual hours. On allowed release assignment Requiere Suplente, critical Sala Descubierta alert per assignment; availability/audit atomic, rollback on failure. Keep history; lock account/personnel/auxiliary/assignment and settings consistently; recheck own active state. No fake CU11 link.
S5. Tests public HTTP isolated plus deterministic clock boundary and scratch MySQL where applicable; independent security/concurrency verify, native review, docs/backlog/memory, local commits. Narrow INSERT/UPDATE availability only plus existing assignment/audit/alert permissions; no JWT/PIN writes. Actual boot/Apache transition remain independently blocked by human unavailability.
Risk:item2 own-record authorization, item4 transactions/concurrency, item3 shared routing/dashboard.

## Tasks
T1 | S2-S4 | parent | done | RED ruta ausente observada;120HTTP PASS. Model AuxiliaryAvailability con transacciones y lock range; límites de horario configurables sin valores fijos inventados. Pruebas deterministas de umbral exacto y desfase de 1 segundo en tests/availability.php PASS. Permisos mínimos aplicados con verificación negativa.
T2 | S3-S5 | independent verify | pending | Functional/boundary/MySQL checks and native review.
T3 | S1-S5 | parent | pending | Documentation, local commits and mirrored continuity.

## Log
L1. Original request quoted verbatim in S1.
L2. User selected configured-shift requirement, no invented08:00/13:00 fallback. No JWT authentication changes authorized in this slice.
