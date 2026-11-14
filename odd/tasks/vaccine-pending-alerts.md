# Pending vaccine dose alerts
Objective: complete the explicitly accepted pending-dose alert policy for CU-32; preserve existing medical work.
Branch: `feat/sprint-1-security`. Delivery: selective reviewable work unit, tests via PHP CLI; no real database deployment.

## Specs
- **S1.** User request: “continuar con el plan de trabajo para terminar el proyecto sgiel”. This document covers only the pending-dose alert unit, not overall completion.
- **S2.** Accepted choice: “Una alerta por dosis pendiente (recomendado)”. Accepted effect: “Crear una alerta interna vinculada a cada dosis cargada como Pendiente y resolverla automáticamente al registrar esa misma dosis como Aplicada. Sin mensajes automáticos ni inferencia de atrasos.”
- **S3.** Existing CU-32 excerpt: “cambia su estado a "Aplicada", ingresa la fecha real de vacunación y el sistema desactiva la alerta social de acompañamiento asociada.”
- **S4.** Existing user quality requirement: “Sigamos trabajando con foco en la calidad del código. Recordemos cumplir con las características de un buen código: legibilidad, simplicidad, que sea autoexplicativo, modular, con baja duplicación, fácil de probar, bajo acoplamiento, alta cohesión, consistente y fácil de mantener.”

## Tasks
- **T1** — S1–S4; route: gentle-ai-worker (context backstop); status: in_progress. Implement atomic dose-linked internal alert creation/resolution with tests and prepared additive SQL; preserve existing DirectorPolicy, audit and vaccine contracts. Commit: pending. Risk: item 1 (prepared stored-data migration), item 2 (clinical privacy), item 4 (atomic linked state).
- **T2** — S2–S4; route: independent gentle-ai-verify after assess; status: pending. Verify focused behavior and affected medical regressions on isolated synthetic state. Commit: pending.
- **T3** — S1–S4; route: parent; status: pending. Spot check, candidate-scoped review if due and consented, selective Git delivery with documentation. Real MySQL/TLS/concurrency proof stays in existing T4, not claimed here.

## Log
- **L1.** User: “continuar con el plan de trabajo para terminar el proyecto sgiel”. Recovery from `odd/tasks/post-skeleton-completion.md` and Engram 45: T36 bounded vaccine registration independently passed 254 checks across two attempts; T42 basic medical independently passed 170; T43 kitchen independently passed 344; T44 suggestions parent checks passed 204. These are historical bounded results, not new checks or module closure. Main branch HEAD observed `1aad9bf`, empty index, extensive unrelated preserved edits. Approved allergy worktree/authority must not be touched. Old exhausted cycles and denied database provisioning remain unchanged.
- **L2.** Human selected exact tool option `pending_dose_linked_alert`: “Una alerta por dosis pendiente (recomendado)” with effect quoted in S2. This authorizes the new linked alert behavior, not any real DDL, external messages, clinical calendar inference or historical backfill.
- **L3.** Technical route: reuse `MedicalRecord::addVaccine`, `DirectorPolicy`, transaction/audit patterns and actual alert schema. Link alert by stored identifier, never message matching. No clinical details or infant identity in general alert messages. Validate metadata before prepared additive DDL; reject unknown layouts, no automatic destructive cleanup or bulk historical changes. Writer self-review plus independent verification required; one grouped correction after independent blockers. Worker must report legacy pending rows without links honestly, not invent resolved alerts. Parent owns staging/commits and native review; no worker commits.
