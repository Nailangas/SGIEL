# Personnel search — CU-06
Objective: implement essential read-only personnel search before secure PIN registration. Branch feat/sprint-1-security; local commits only.
Runner PHP8.5 HTTP/Apache fixtures. Forecast150–250 lines; Engram unavailable.

## Specs
S1. "autorizo todo" (accepts preceding bounded verification, local browser tools and continuation to personnel search/registration).
S2. Existing CU06: "DNI, Apellido y Nombre, Rol Operativo", "Turno disponible", "Estado (Activo / Inactivo)", "grilla paginada detallando DNI, Nombre Completo, Rol, Teléfono, Sala/Turno asignado y disponibilidad", "id_voluntario".
S3. "No se encontraron voluntarios con los criterios especificados". Default active records ordered by surname.
Assumptions: GET /personal and /personal/ficha?id=N, SuperAdmin only. Exact DNI, literal partial surname/name, fixed role/shift enums, active default,20/page. Show current-day active room assignments, weekly declared availability; turn filter matches available weekly slots, not guaranteed free of assignments. Detail excludes PIN/hash/password/JWT. Read-only means no stored changes/audit insert. Invalid filters400, missing detail404. Registration deferred until PIN char4 upgraded securely; never store new plaintext PINs. No new DB schema required for CU06.
Risk:item2 (personal data access and secret exclusion).

## Tasks
T1 | S1-S3 | parent | done | RED observed default route absent; GREEN54 HTTP/16 Apache/4 config,3 changed PHP lint; MySQL public model query passed and PIN SELECT denied. Test handle cleanup warning fixed; rerun clean. Commit none.
T2 | S1-S3 | independent verify | done | New human-authorized attempt mwayrilj-h-xiug passed54 HTTP/16 Apache/4 config/3 lint exits0, stderr empty, S1-S3 MET. Parent HTTP spot-check54 PASS. Previous failed setup retained as history, exact secret-bearing scratch removed. Baseline differential not applicable: only new action branches/route entries, no shared parser/helper behavior changed. Commit none.
T3 | S1-S3 | parent | in_progress | Native review-e01ffa93d1775f1b approved risk/readability/reliability, exact acknowledgement burned revision sha256:7e03bd443f0da56e20190f919e77e5a890cc8ef768e4a21fbc5676420889d7e1 before staging. Local commit next; no push.

## Log
L4. "Te autorizo, continua" — authorizes exact scratch cleanup and one new bounded independent verification. Parent removed /tmp/tmp.eMSeBrzOxM, prepared minimal27-file payload excluding local.php/.env, confirmed no active child. New verifier passed all74 checks; parent rerun54 HTTP passed. No live row changes. Engram contract still incompatible, no summary saved.
L1. Original authorization: autorizo todo
L3. CU06 independent verifier preparation failed (zero tests), not code failure/unavailable capability. No retry, native review or CU06 commit performed. Secret-bearing scratch reported outside project; cleanup requires exact-target authorization. Source unchanged by verifier. Parent HTTP54/Apache16/config4 remain PASS, not independent proof.
L2. CU04 complete: b3f3864/5b53efd, four lenses approved acknowledged/burned. Playwright local browser smoke passed. CU06 uses existing tables only. CU07 discovered plaintext CHAR4 PIN mismatch, do not expand registration until safe migration. No accounts created by search. Initial review historical incident remains separate.
