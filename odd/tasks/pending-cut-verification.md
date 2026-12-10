# Pending cut verification

Tracking for the cut originally published externally through `d023375fab3d40b8c57ee7e01ab8314ef628af99`. T1–T3 functional units and T4 review are done within the scopes below; T5 publication is confirmed, with no publication pending for that cut. No global completion is claimed.

## Specs

- S1: «VERIFICA TODOS LOS CAMBIOS Y SUBR AL GIT»
- S2: «Sí, verificá y publicá el corte actual»
- S3: «revisa el estado y continua con las tareas»

## Tasks

| ID | Specs | Status and route |
|---|---|---|
| T0 | S1–S3 | Done for tracking reconciliation: pin `d023375`; document the external publication and remaining work. |
| T1 | S1–S3 | Functional unit done: synthetic MySQL seed across all families passed with owned cleanup, commit `d32f396`. |
| T2 | S1–S3 | Functional unit done: administrative atomic expiry and HTTP checks, commit `85dde66799d9e6b846ec91a710a4e438ac438de2`; independent verification passed in the scope below. |
| T3 | S1–S3 | Functional unit done within tested scope: UI tests commit `419554d72db7822c77cbf824a0353a932b85458d`, no-argument test correction `61d23b8`; physical microphone, Windows cron installation and full visual acceptance not claimed. |
| T4 | S1–S3 | Done for the administrative and test units: independent verification and native reviews closed and acknowledged as below. |
| T5 | S1–S3 | DONE: parent push job 20 exited 0 and confirmed `origin/feat/functional-completion` at `78353126963ba20f0f0b839cfe7833a81652e2cb`, with a clean synced tree; no force push. |

## Current checkpoint

- Latest human instruction: «completa todas, sin pausas. deja las preguntas , decisiones para lo ultimo, intenta completar todo ya tienes todos los permisos.» The human confirmed the whole dataset is fictional and authorized.
- `85dde66799d9e6b846ec91a710a4e438ac438de2`: administrative atomic expiry, HTTP 45 PASS and restored 85 checks PASS, 227/260. Independent admin verification passed 45 + 85 and source audit.
- `d32f396`: seed across all families, MySQL PASS with owned cleanup. `419554d72db7822c77cbf824a0353a932b85458d`: 26 browser, 42 frontend and 6 assignment checks PASS. `61d23b8` removed unsupported `--mysqld`; no-arguments test now PASS, job 19.
- Independent test-unit verification of `419554d`: preparation/seed, 26 browser and 42 frontend PASS after one corrected SHA setup; first setup ran zero probes. Native admin `review-8b5f472a9f5e3441` CLOSED, ACK consumed; test units `review-dd4349c9b957fd74` CLOSED, ACK consumed after 16-line diff correction (maximum 60) validated.
- Nonblocking advisories: `R4-no-pdf-argument-check` conflicts with the parent's actual 85 PASS; no change. `R3-download-route-query-mismatch`: gallery fulfillment used a synthetic payload; the reviewer's assertion that EXIF data was actually served is not established. Do not claim strong EXIF coverage.
- Current history is global for authorized roles as verified; this is not room-privacy certification. No real DB or private configuration, physical microphone, Windows cron installation or full visual acceptance was verified. Historical one-shot PDF 2024, PDF-01, migration-chain and space checks were not rerun.

## Constraints and historical evidence

Earlier pending statements below, including the T4 checkpoint after the log, are superseded historical snapshots, not the current status above.

- The human originally froze changes through `d023375`. Preserve external work and do not infer global completion.
- Historical baseline `e37e8b210a129976c7481c87abc07b2de38e93a2`. External `9a5ada9` cleaned up `odd/tasks`, including historical files; this tracking file was untracked and externally removed, so it cannot be recovered with `git show`. Do not restore the old task directory wholesale.
- External commits `9a5ada9` and `0cba692` were already published, not by us and not verified by us. Phase 2 at `0cba692` adds voice, gallery and cron installation (three files, 252 lines); not yet tested here. `d023375` changes one EXIF assertion in `tests/annual-report-nivel1-contract.php` (one insertion and one deletion); it is not proof of a test run.
- Previously reported results only: seed structural 6 PASS, native guards 28 PASS, admin alerts 6 PASS and synthetic browser 6 PASS. Their scope is limited; no test was run for this documentation update.
- Seed migration 039's BEFORE INSERT trigger computes a nonzero rate and total for the cited fixture; literal zero insert values do not establish an actual zero error. Runtime behavior and trigger presence remain unconfirmed. See `docs/evidencias/pending-seed-verification.md`.
- Investigate possible weakening without weakening tests: `tests/priority3-integrated-acceptance.php` state comparison and admin/inactive actors; `tests/frontend-audit-remediation.php` CSRF threshold 6→5; `tests/ui02-markup.php` script check restricted to `main`.
- The one-shot PDF 2024, PDF-01, migration-chain and space checks are consumed: do not rerun them. Never use a real database or private configuration. No force push, no weakening tests, and no restoration of external cleanup.

## Log

- L1: «VERIFICA TODOS LOS CAMBIOS Y SUBR AL GIT»
- L2: Human choice «Sí, verificá y publicá el corte actual»; later request «revisa el estado y continua con las tareas».
- L3: Human confirmed freeze: «Pauso mis cambios; verificá hasta d023375».
- L4: Read-only local observation: clean worktree and HEAD `d023375fab3d40b8c57ee7e01ab8314ef628af99`; `git show --stat` reports the EXIF assertion change above. `git ls-remote origin refs/heads/feat/functional-completion` returned the same full ID. Publication was external; no independent verification or functional run is claimed here.

## T4 checkpoint

- Reported HEAD `61d23b8`; administrative tests 45 PASS and 85 PASS, browser 26 PASS, frontend 42 PASS.
- Disposable F1 MySQL passed with owned shutdown and cleanup; independent verification passed.
- Native reviews `review-8b5f472a9f5e3441` and `review-dd4349c9b957fd74` closed and ACK burned.
- Nonblocking `R3-download-route-query-mismatch` limits claimed gallery/EXIF evidence.
- Historical, superseded: new commits were not yet pushed and publication remained pending. No real DB, PDF rerun or cron installation.

## Final log — T5 publication

- Parent push job 20 exited 0 and confirmed `origin/feat/functional-completion` at `78353126963ba20f0f0b839cfe7833a81652e2cb`, with a clean synced tree; no force push. This is scoped publication evidence, not global acceptance.
