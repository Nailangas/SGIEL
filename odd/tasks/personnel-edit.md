# MVP personnel editing — CU-08
Edit the existing active legajo without creating another identity or changing credentials. Preserve historical auxiliary rows and all assignments.
Base09b1931/7b2e173; branch feat/sprint-1-security. Local commits only; CU-09 is the next separate slice.

## Specs
S1. "Decido explícitamente comenzar sin la base anterior. No quiero recuperar ningún recuerdo ni archivo previo. Inicializá una base limpia con el nuevo Engram Core 3.7.0, arrancá el servicio y continuá con el MVP de SGIEL."
S2. Human selected "Permitir corregir DNI con auditoría": "Validar formato y unicidad, mantener el mismo legajo e historial; nunca cambiar PIN desde esta pantalla."
S3. CU-08 MVP: GET/POST /personal/editar, SuperAdmin only and CSRF. Active personnel only; edit DNI/name/surname/phone/function/rate under existing registration field limits. Do not read/update PIN, linked account or active state. Successful change redirects303 to same detail and audits field-level before/after; unchanged submission does not audit. Invalid/duplicate422, invalid identifier400, missing404, inactive409. Guard stale edits409. Exclude credentials from forms/audit.
S4. Function change to Auxiliar de Sala ensures specialization exists; changing away is blocked409 while current/future active assignments exist. Never delete existing auxiliary/history rows. Update/specialization/audit atomic with rollback on failure. No live personnel changes in tests. Narrow runtime column UPDATE grants only after isolated validation; preserve denied PIN SELECT and DELETE.
S5. Verify public interface and existing registration/search/export behavior; docs/ledger/backlog and local work-unit commits. CU-09 deactivation deferred to separate slice, no fake endpoint.
Risk:item2 permissions, item4 stale-update concurrency, item3 shared router/view behavior.

## Tasks
T1 | S1 | parent | done | Clean Core3.7.0 running; native doctor10/10 active sgiel; first config memory saved. Incident documentation pending local commit.
T2 | S2-S4 | parent | in_progress | Test-first edit route/atomic update, minimal UI, docs. Commit pending.
T3 | S3-S5 | independent verify | pending | Public synthetic tests, MySQL/grants checks, native review then local commit.

## Log
L1. "Decido explícitamente comenzar sin la base anterior. No quiero recuperar ningún recuerdo ni archivo previo. Inicializá una base limpia con el nuevo Engram Core 3.7.0, arrancá el servicio y continuá con el MVP de SGIEL."
L2. User selected "Permitir corregir DNI con auditoría" after correction/uniqueness/history explanation. No PIN reset authorized in edit.
L3. Deliver CU-08 independently before CU-09 to limit review scope and credential/deactivation effects. Existing assignment guard uses physical Activa status and current/future date; no schema rename.
