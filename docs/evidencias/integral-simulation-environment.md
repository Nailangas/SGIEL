# Integral simulation environment preflight

`php tests/fixtures/integral-simulation-runtime.php --help` and `--check` are offline preflight commands. The latter reports fixed-path capability presence only; it starts no database, browser, server or network connection and does not establish that the software works.

The demonstration is intentionally unavailable. Neither `--demo` nor the browser stub provisions anything. An owned app mirror, synthetic login, loopback server and headed browser still need implementation. A standalone pure-PHP owned temporary-directory lifecycle is implemented and tested separately; it does not provide process, database or demo isolation. The extracted inert fixture passed 11 offline guards, including inert callable loading. `php tests/integral-simulation-fixture-preservation.php` passed four HEAD/current CLI differentials for `--help` and three rejected argument sets, comparing exact exit, stdout and stderr after verifying the identical fail-closed guard; no path normalization was needed. It also compares whitespace/comment-normalized fixture body tokens and extracted-call wiring against HEAD, and checks detection of a synthetic token mutation. This is structural and rejected-CLI evidence, not native runtime equivalence. Isolation and process lifecycle require independent review before any native demonstration. No January 2024–March 2027 scenarios have been run.

The current database is the intended final destination, replacing the earlier isolated-only delivery choice; an owned isolated copy and its guards remain necessary for preparatory testing. Read-only reconciliation of existing data and protected scope is in progress; the space inventory below is partial. Fictional additions and necessary edits require scope preflight and diff; protect all data belonging to `naila.lesiw` and any historically protected alias already constrained. Deletion requires identified rows, dependencies and impact and specific human confirmation. The user declined a new backup; no prior backup is claimed recoverable. Test-account credentials were supplied ephemerally and their value is not recorded.

The parent’s read-only current-space query observed 17 `espacio_formativo` rows: 15 active and 2 inactive, including Huerta (id 10) and test spaces 28, 29 and 30; matrícula dependencies exist. These rows are not 17 physical rooms. The current schema conflates logical activity/type/shift and has no physical-room foreign key, so a future technical design is needed; no row-to-room mapping has been verified.

The human choice «Usar Sala 1–6 y Huerta exterior» is a proposal: Sala 1–4 normally used, Sala 5–6 currently reserve, and outdoor Huerta separate, while retaining current names as activities/groups. All six indoor rooms can be occupied simultaneously; reserve is informational rather than a restriction, and no full-occupancy mandate is implied. This proposed mapping has not been implemented and does not authorize destructive application. Capacity displays may differ from current active counts: id 29 was observed with maximum 10, available 4 and vigente 3. A waiting list or reservation might explain the difference; investigate the domain before asserting a bug. All tests have been requested, not demonstrated to pass. Native execution, exhausted PDF and migration work, and manual cron limits remain in force. The earlier documentation update performed no database, service, browser or test execution.

## Personnel schedule dry-run

`php bin/personnel-simulation-preflight.php --help` is offline. `--check` uses the normal database configuration and a MySQL read-only transaction, rolled back before reporting; it accepts no target override. It resolves only the two authorized linked accounts and fails closed on missing, ambiguous or unexpected personnel IDs. It reports monthly weekday eligibility and existing IDs and snapshot-membership flags, not contact data or payment amounts. Dates before a known admission are excluded; unknown admission produces a diagnostic and no proposed dates. Weekdays are not an official holiday calendar, 2027 is fictional future planning, and the result is always not ready to apply. Existing records and snapshots are preserved, including duplicates and annulled or open rows. The tool cannot insert or authorize application. Public data-flow, live schema compatibility and read-only enforcement remain subject to parent inspection and an authorized live check; none is claimed here. T10 remains partial and T2 isolation proof remains outstanding.

The offline public CLI contract runs the actual script with a copied helper and synthetic PDO double in an owned temporary sandbox. It checks transaction ordering, allowlisted queries, rollback and fail-closed output, plus unchanged synthetic state; this is double-based evidence, not native MySQL read-only enforcement or independent verification. No actual database check was run. Risk 2 requires independent verification before actual access; no approval is claimed.

## Personnel schedule evidence and proposal

The parent’s read-only job 19 exited 0 and observed schedule columns on 17 space rows. Active morning ids 1, 4, 5, 7, 8 and 28 run weekdays 08:00–12:00; active afternoon ids 2 and 29 run weekdays 14:00–18:00. Huerta id 10 runs Tuesday and Thursday 16:00–18:00; other rows include shorter workshops. Inactive ids 6 and 11 do not establish operating hours. These are activity schedules per space, not global institutional hours, which remain unknown.

For S21/S22 the human chose «Jornada continua, sin cambiar el kiosco»: fictional Monday–Friday Andrea 10:00–18:00 (8 hours) and Naila 14:00–18:00 (4 hours), with no non-worked pause. This supersedes the earlier Andrea 08:00–12:00 plus 14:00–18:00 split recorded historically in L19/L20. It is not historical fact, institutional global hours or a legal recommendation for real work. All six indoor rooms may be used, and personnel and children's calendars differ. Parent actual read-only jobs 20/21 verified the following linked records and selected-period aggregates for 2024-01-01 through 2027-03-31; this documentation unit did not query the database:

| Account | User id | Personnel id | Current access role | 2026 jornadas | Stored hours: sum / min / max | Statuses | Missing exits |
|---|---:|---:|---|---:|---|---|---:|
| `naila.lesiw` | 2 | 1 | `Directora` | 4 | 5.68 / 0 / 5.58 | 3 `Cerrada`, 1 `Anulada` | 0 |
| `andrea.motte` | 13 | 26 | `Directora` | 4 | 12 / 2 / 4 | 3 `Cerrada`, 1 `Regularizada` | 0 |

Naila's sum includes an `Anulada` row and is not an effective worked-hours total. Within the selected interval, neither linked person has jornadas in years other than 2026; this is not a whole-database claim. Neither has multiple daily rows, overlaps or `liquidacion_jornada` memberships in the inspected scope; absence of membership is not proof of payment. The user describes their account as SuperAdmin; the observed `Directora` role is an existing fact, not a correction or authorization to change access. Both profiles and access roles remain unchanged.

The source explorer observed that `KioskAttendance` rejects a new entry when the latest jornada is closed on the same day with «Su jornada ya está cerrada.»; the selected continuous option needs no kiosk change, and none is authorized. The hours are ready for planning only: public data-flow and database proof remain absent. Preserve SuperAdmin profile access, the existing `Directora` roles, personnel ids 26 and 1, all eight existing jornada rows and jornada/liquidation referential rules; do not overwrite them. No actual insertion is authorized without a plan and checks, including T2 independent proof and isolation and S15/S18 protections. T2 remains proof-blocked without a reset. No actual database writes occurred or are authorized by this documentation.

The parent repeated the phone-country browser check: 4/4 synthetic rendered forms passed, without database access. It is neither independent approval nor proof of phone persistence. The document identity pure-policy pass is offline only and does not establish foreign-document integration.

## Current temporal inventory

The parent ran read-only aggregate job 14 (exit 0; all seven modules reported success) in a read-only transaction followed by rollback. This documentation update did not query or modify the database. The current database **already contains future fictitious records in 2027**; these observations are neither a new load nor proof of real historical activity.

| Module / date field | Count | Observed range | Counts by year |
|---|---:|---|---|
| Child registrations / `infante.fecha_alta` | 92 | 2024-03-04–2026-12-09 | 2024: 20; 2025: 17; 2026: 55 |
| Child departures / `infante.fecha_baja` | 4 non-null of 92 | 2026-09-15–2026-10-22 | 2026: 4 |
| `matricula` | 84 | 2024-03-04–2026-12-15 | 2024: 2; 2025: 0; 2026: 82 |
| `asistencia_infante` | 4009 | 2025-12-10–2027-03-31 | 2025: 38; 2026: 1263; 2027: 2708 |
| `jornada` | 357 | 2025-12-08–2027-03-31 | 2025: 3; 2026: 181; 2027: 173 |
| Insurance incidents / `event_date` | 10 | 2025-04-14–2027-03-10 | 2025: 3; 2026: 5; 2027: 2 |
| `liquidacion.fecha_emision` | 45 | 2025-12-12 17:30:00–2027-03-31 18:00:00 | 2025: 1; 2026: 20; 2027: 24 |

`retiro_infante` records daily pickups, not enrollment departures; `infante.fecha_baja` is the departure field. The other 88 children are not thereby missing departures or invalid. No 2024 attendance, jornadas, incidents or liquidations, and no 2025 matriculas, were observed; these gaps are not automatically bugs, nor does the scenario require every day or every table to be filled. Before changes, check temporal coherence against birth, admission, enrollment and calendars; reconcile using existing IDs to avoid blind duplicates and preserve family semantics. The inventory does not establish those checks or authorize writes.

## Date-order diagnostics

The parent’s read-only aggregate query job 15 exited 0; all four queries reported success. This documentation unit did not query the database.

| Population | Observed aggregate counts |
|---|---|
| 92 children | 0 missing `fecha_alta`; 3 registrations before birth; 0 departures before registration |
| 84 enrollments | 0 missing child registration; 0 enrollments before registration |
| 4009 attendance records | 167 before enrollment; 29 before child registration |
| 3 daily pickups | 0 before attendance |

The two attendance categories may overlap and must not be summed as 196. These are observed date-order inconsistency counts, not a whole-application failure. `retiro_infante` records daily pickup, distinct from enrollment departure in `infante.fecha_baja`. No per-record IDs, names or credentials were queried. Correct dates remain unresolved and no automatic correction has been made. T1 diagnostics remain ongoing; T3 remains partial, with no actual new load. Preserve protected account data and family links, and the six-room and separate outdoor Huerta rules described above.

## Independent verification gap

T2 is partial, blocked on independent proof, and not demo-authorized. First `gentle-ai-verify` task `mxl4qla0` lacked baseline/candidate and ran zero probes. Corrected launch `mxl4rnvk` exhausted two setup preparations: `--shared` clone rejected `unsupported shallow, shared, sparse, partial or replaced Git history`; `--no-local` clone failed to read candidate tree `50c686f1d5c82e11ee8a91e6d1e98717198d6d4b` (`fatal: unable to read tree`); the earlier unreachability explanation was not established. Zero independent probes ran and no S6/S15 verdict exists. Independent checks `php tests/integral-simulation-workspace.php` and `php -l lib/Seed/IntegralSimulationWorkspace.php` were not run. The parent local spot-check passed, but is not independent proof; symlink check SKIP. Native assessment was unavailable due to an untracked declaration; no approval is claimed. No further automatic verifier attempt is authorized; once prerequisites are repaired, a new explicit bounded human request is required. No need to disable RDD is asserted. No live database writes, demo or process launch occurred.

**L13 — Bounded human choice consumed:** The latest human choice «Corregir preparación y verificar una vez» was consumed by task `mxl4yyn6`; zero probes ran. `refs/verification/integral-workspace-01a26bac` resolved to candidate `50c686f1d5c82e11ee8a91e6d1e98717198d6d4b`, but `git clone --no-local --no-hardlinks` exited 128 with `fatal: unable to read tree (50c686f1d5c82e11ee8a91e6d1e98717198d6d4b)`. The corrected ref did not fix preparation; the prior unreachability explanation is insufficient and the root cause is unknown. No preparer or two independent probes ran; no S6/S15 verdict exists. `php tests/integral-simulation-workspace.php` and `php -l lib/Seed/IntegralSimulationWorkspace.php` were not run. The single human-authorized attempt is exhausted; no automatic retry. T2 remains partial, proof-blocked and not demo-authorized; independent research may continue, with only the T2-dependent demo blocked. The parent checked the reported Unix scratch and mapped current-temp paths and found them already absent; the actual runtime cleanup location is not identified. No original database changes occurred.

## Offline physical-space proposal

`PhysicalSpacePlan::plan($logicalInventory, $physicalCatalog, $allocations)` accepts caller-supplied arrays. Logical records and physical records use `id`; explicit allocations use `logical_id`, `physical_id`, `date` (`YYYY-MM-DD`), `start` and `end` (`HH:MM`). It returns the original arrays, proposal and not-ready-to-apply flags, and diagnostics. It does not construct a catalog or infer mappings, hours, capacity or occupancy. Missing interval metadata remains a gap; known same-room, same-date intervals are checked for overlap, including outdoors. Current reserve labels do not block assignments. The helper has no database or automatic-application interface; actual mapping, physical occupancy and capacity remain unresolved. Synthetic standalone tests are not longitudinal scenario evidence or live validation. The parent spot check `php tests/physical-space-plan.php` exited 0 with stdout `OK physical space plan\n` and empty stderr. Native assessment was unassessable because an explicit untracked declaration was required; no native approval is claimed. T3 remains partial, with no live mapping or writes.

## Family-link evidence gap

The parent observed read-only aggregate counts of 54 tutors, 92 children, 92 valid tutor links and 0 missing tutor links. These are referential counts, not proof of scientist-to-element discovery relationships or name provenance. The source explorer reported that SeedManifest's foreign key and the Ghibli parser preserve explicit family relations; no curated discovery catalog was found in the inspected code, without asserting absence elsewhere. Semantic verification is a separate future unit; the physical-space helper does not access or alter family data.
