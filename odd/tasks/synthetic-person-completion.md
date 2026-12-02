# Synthetic person completion
Status: T1 partial; fixture-only apply and scoped journal recovery implemented; real apply remains blocked pending MySQL readiness and private Windows journal validation.
Scope: a separately authorized, auditable synthetic clinical data operation; no live writes are authorized here.

## Specs

- **S1 — Human request (exact):** «yo quiero que analices todos los campos de personas, que estan sin completar y las completes, como fecha de nacimiento, si tiene alguna alergia, la ficha medica, las vacunas etc. es todo ficticio»
- **S2 — Parent operational constraints (not a user quote):** Preserve existing nonempty values; distinguish genuinely missing data from semantic unknown or not applicable values and legacy mirror fields. Pending vaccines can validly have a null application date; do not treat every missing date as invalid. Exclude credentials, PINs, roles, accounts, primary keys, foreign keys, and state changes. Use a deterministic, explicitly synthetic clinical batch with auditable provenance. Relate infant medical records through `id_ficha`, not `id_infante`. Use existing public helpers and a scoped, reversible validation and recovery plan; never blanket overwrite. The previous backup/restore one-attempt limit is exhausted and must not be retried. Do not inherit prior ceremony or assume automatic permission for a new operation. The separate prior account/delete objective remains paused and is not part of this task.

## Tasks

- **T1 — Partial:** Design and implement the scoped operator, public-interface tests, and documentation for S1–S2; validate synthetic data semantics, preservation, provenance, and recovery without live writes.
- **T2 — Pending:** Obtain independent verification and native review as due for the validated candidate; resolve findings before any application.
- **T3 — Pending:** With separate authorization, apply the validated transaction and report aggregate results; preserve recovery and audit evidence. Commits remain pending.

## Log

- **L1 — Exact human request:** «yo quiero que analices todos los campos de personas, que estan sin completar y las completes, como fecha de nacimiento, si tiene alguna alergia, la ficha medica, las vacunas etc. es todo ficticio»
- **L2 — Prior observed read-only counts and parent operational constraints, not invented user requirements:** 52 infants, 31 tutors, 20 personnel, 42 medical records, 11 allergy records, and 17 vaccine records. All birthdates were already filled. Infant `escuela_contra_turno`: 52 blank; `autorizados_retiro`: 12 blank; `observaciones_pedagogicas`: 12 blank. Tutor `domicilio`: 6 blank; `observaciones`: 6 blank. Medical `seguimiento_escuela45`: 40 blank (per parent-provided stdout); `obs_psicopedagogica_confidencial`: 10 blank; `derivacion`: 10 blank. Allergy `protocolo`: 4 blank; `menu_sustituto_obligatorio`: 4 blank; `gravedad`: 4 blank. Vaccine `fecha_aplicacion`: 4 blank (pending can be valid); `lote`: 11 blank; `centro_salud_efector`: 1 blank; legacy `vacuna`: 7 blank and `efector`: 7 blank. Ten infants lack a medical record. Infant–medical relations use `id_ficha`, not `id_infante`. These observations do not by themselves establish that every blank requires a value; S2 governs semantics, exclusions, provenance, and recovery. No database query or live write was performed for this bootstrap.
