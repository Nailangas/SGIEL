# Isolated acceptance and upgrade
T1 and T2 functional acceptance is met within the isolated scope below; native review is blocked and overall certification remains pending.

## Specs

S1. “Crear una cuenta de Personal, iniciar sesión y cambiar la contraseña.”

S2. “Editar sin reemplazar la contraseña y restablecer el acceso.”

S3. “Archivar y reactivar un infante, conservando filtros y mostrando el mensaje una sola vez.”

S4. “Reabrir Memoria Anual, conservar su historial y exportar el PDF.”

S5. “Confirmar las restricciones de Auxiliar y de la vista previa de rol.”

S6. “Revisar sus dependencias y condiciones previas.” “Agruparlas en unidades pequeñas y coherentes.” “Ensayarlas sobre el estado histórico correcto, con datos sintéticos.” “Verificar conservación de datos, errores y recuperación.”

S7. “Cómo identificar el estado de una base existente.” “Cómo registrar las migraciones aplicadas.” “Qué respaldo realizar y cómo verificar su restauración.” “Qué hacer si una migración falla parcialmente.” “Qué comprobaciones ejecutar después.”

## Tasks

| ID | Specs | Scope | Status | Route | Commit |
| --- | --- | --- | --- | --- | --- |
| T1 | S1, S2 | Connected personnel lifecycle: account creation, login, password change, password-preserving edit and access reset. | functional MET; native review BLOCKED pending human action; not overall certified | writer/test complete; preserve ACL | bcd917af8b7cca77d3c1430c24227d88617728e0 |
| T2 | S3, S5 | Connected infant archive/reactivation and role acceptance within existing restrictions and prior proof limits. | functional MET; native review BLOCKED pending human action; not overall certified | writer/test complete; preserve ACL | 071429641a07ef984f37214bd0b8c9ca380b42fd |
| T3 | S4 | Annual report reopening, history and PDF acceptance within existing read-only acceptance limits; not the old full HTTP sweep. | partial; connected proof BLOCKED by prior limits; S4 not MET | evidence reconciliation complete; no retry or reset | pending |
| T4 | S6 | Audit migrations 004–035 incrementally in coherent dependency groups against the correct historical state with synthetic data; never blindly apply them. Migrations 001–003 were already validated; an isolated synthetic fixture may replay these prerequisites to rebuild its baseline, without retouching an application database or reopening authority. | in progress; 004–006 runtime MET, bounded 007 functional proof MET with independent runtime unavailable; synthetic 007 recovery prototype PASS; bounded 008–012 PASS (d70145c); bounded 013 PASS (job 32); bounded 014 PASS (job 33); bounded 015 PASS (job 39); bounded AUDITED REVISED 016 PASS (job 41); bounded 017 PASS (job 44); 018–035 and full-chain integration pending | writer/test in progress | 16490ed |
| T5 | S7 | Update the backup, restoration and upgrade procedure, including tested restoration and partial-failure recovery. | in progress; synthetic recovery prototype PASS; operational ledger, procedure and whole-database restore unvalidated | writer/test in progress | pending |

## Log

L38. Parent job 44 exited 0 in eight seconds with `SYNTHETIC_GUARD_AND_RESTORE`, `AUTHENTIC_CANONICAL_AND_REPEAT` and `SYNTHETIC_LEGACY_CONVERSION_AND_REPEAT` all passing; owned identity, stop and cleanup were confirmed. Independent bounded 017 assessment was MET with no remaining defect: exact full SHOW CREATE includes counter 2, foreign keys are unchanged and inbound children are zero. Job 43 was a fixture-collation restoration RED, resolved by exact recreation without weakening comparisons. The derived mojibake fixture is synthetic, not evidence of deployment or whole-chain integration. T4/S6 remains in progress for 018–035 and full-chain integration; environmental risk item 5 applies. Untracked `NUL` remains excluded with origin unknown pending safe parent cleanup.

L37. Parent job 43 identified the 017 fixture restoration mismatch: rows and routine count were unchanged, and the table counter remained 2, but the two enum columns retained explicit charset and collation rather than the original inherited definition. This is a fixture issue, not an observed migration failure. Restoration now recreates only the owned table from captured exact DDL and synthetic rows after identity and inbound-FK checks; strict comparisons remain. Corrected parent runtime remains pending; S6 and full-chain proof remain incomplete, and environmental risk item 5 applies.

L36. Parent job 42 exited 1 at `synthetic_guard baseline_not_restored` before proof markers; owned identity, stop and cleanup were confirmed. Strict restoration diagnostics now distinguish rows, DDL, column metadata, indexes, foreign keys and routine count without printing rows. The cause remains unobserved; parent runtime is pending. T4/S6 remains in progress, including 017–035 and full-chain integration; environmental risk item 5 applies.

L35. Parent job 41 exited 0 in six seconds with all four 016 guard/restore, first-application, links/rejections and whole-repeat markers; enhanced metadata assertions passed, with owned identity, stop and cleanup confirmed. Independent static delta verification marked the critical gaps closed (MET). This bounded PASS covers AUDITED REVISED 016 from `ff7996` (blob `181cf8e48db6f156195feb728bb8c8547dbdab66`), distinct from historical first revision `a5178fcc35d4953d8afc1a949c0ca45c01c3a685`, on the `22a1043` plus original 015 dependency fixture, not a full-chain replay. T4/S6 remains in progress for 017–035 and full-chain integration; environmental risk item 5 applies.

L34. Parent job 40 exited 0 in six seconds with all four 016 guard/restore, first-application, links/rejections and repeat markers; owned identity, stop and cleanup were confirmed. Enhanced baseline metadata comparisons and independent routine cleanup attempts await parent runtime; S6 and full-chain proof remain incomplete, and environmental risk item 5 applies.

L33. Prepared the bounded 016 dependency fixture using authentic `22a1043` plus immutable original 015 and AUDITED REVISED 016 from public `ff7996` (blob `181cf8e48db6f156195feb728bb8c8547dbdab66`), not the distinct historical first 016 blob. Parent native runtime and behavioral RED remain pending; this is not full-chain proof. T4/S6 remains in progress and environmental risk item 5 applies.

L32. Parent job 39 exited 0 in six seconds: `SYNTHETIC_NULL_GUARD`, `BASELINE_RESTORED`, `AUTHENTIC_FIRST_APPLICATION`, `BOUNDARIES_AND_REJECTIONS` and `WHOLE_REPEAT_REJECTION` all passed; owned identity, stop and cleanup were confirmed. Independent static delta verification marked exact fresh DDL, counter and row preservation MET. Job 36 was a CHECK-normalization test RED; the eight pure self-tests passed and corrected native comparison passed. Job 38 was a stale DDL baseline test RED, not an observed migration failure. The derived NULL guard variant was restored to the authentic baseline exactly before original 015 application; this is not full-chain proof. Bounded 014 PASS remains referenced by `af7e058`; T4/S6 remains in progress for 016–035 and full-chain integration.

L31. Parent job 38 failed at `aplicada_null`: diagnostic `counter_only=yes`, expected AUTO_INCREMENT 3, actual 5. Independent static inspection confirmed the DDL snapshot preceded valid explicit-ID inserts 3 and 4. The fixture now snapshots full DDL after validating those rows and requires exact preservation after each rejection and repeat; diagnostics remain. This is a baseline-timing test bug, not an observed migration failure. Corrected parent runtime remains pending; T4/S6 and whole 015 proof remain incomplete.

L30. Parent reports job 37 exit 1 after `SYNTHETIC_NULL_GUARD`, `BASELINE_RESTORED` and `AUTHENTIC_FIRST_APPLICATION` passed, at `rejection_changed`. Invalid cases are UPDATEs; successful explicit-ID inserts precede them after the DDL snapshot, making counter advancement by those inserts an unconfirmed hypothesis. Strict row/DDL comparisons now have bounded diagnostics; parent runtime is pending. S6 and whole 015 proof remain incomplete.

L29. Parent job 36 exited 1 at `first_check_clause`: MySQL metadata supplied `_utf8mb4` and escaped quoted literals, mishandled by the old normalization. A bounded grouping-preserving comparison and pure mutation checks are prepared; parent native rerun remains pending, not a 015 PASS. S6 remains incomplete; environmental risk item 5 applies.

L28. Parent job 35 exited 1 at `first_check_clause` after `SYNTHETIC_NULL_GUARD ok` and `BASELINE_RESTORED ok`; named column, key, row, CHECK count and enforcement comparisons passed. The actual normalized CHECK clause remains unobserved; public-expression-only comparison diagnostics are prepared without weakening the assertion. No 015 PASS is claimed; S6 remains incomplete and environmental risk item 5 applies.

L27. Parent job 34 FAIL: exit 1 after eight seconds, `SYNTHETIC_NULL_GUARD ok` followed by `metadata_or_preservation`; owned identity, stop and cleanup confirmed. The immutable 015 DDL supports the expected column order, enum spelling and default; the actual failing comparison remains unknown. Strict named diagnostics and a baseline-restored marker are prepared for parent runtime; no 015 PASS is claimed. S6 remains incomplete and environmental risk item 5 applies.

L26. Prepared the bounded 015 fixture against the authentic `22a1043` baseline and original `c11fe351` migration. The NULL-date guard uses an explicitly synthetic nullable-date variant; the fixture requires restoration to exact baseline DDL and rows before genuine application. Parent runtime and error-code confirmation remain pending; no 015 PASS is claimed. The bounded 014 PASS is referenced by `af7e058`; S6, 015–035 and full-chain integration remain incomplete, and environmental risk item 5 applies.

L25. Parent job 33 exited 0 in six seconds with `PRE_DDL_REJECTION`, `FIRST_APPLICATION`, `BOUNDARIES_AND_REJECTIONS` and `WHOLE_REPEAT_REJECTION` all `ok`; owned identity, stop and cleanup were confirmed. Independent static verification was MET with no static defects. The bounded 014 fixture uses the authentic `22a1043` legacy baseline and original migration; the retained routine causes whole-migration repeat rejection until explicitly cleaned up. S6 remains incomplete for 015–035 and full-chain integration; environmental risk item 5 applies.

L24. Prepared the bounded 014 allergy fixture against historical `22a1043` and the immutable original migration. Native runtime, error-code confirmation and behavioral RED remain pending; no 014 PASS is claimed. S6 and whole-chain integration remain incomplete; environmental risk item 5 applies.

L23. Parent job 32 exited 0 in five seconds with `FIRST_AND_REPEAT ok` and `MIXED_BOUNDARY ok`; owned identity, stop and cleanup were confirmed. The bounded 013 fixture passes after the job 31 driver RED (HY000/2014) and rowset-draining fix. Independent static delta verification marked draining MET with no SQL or assertion weakening; historical migration SQL remains immutable. An existing wrong-type column is skipped, not repaired or validated. S6 remains incomplete for 014–035 and full-chain integration; environmental risk item 5 applies.

L22. Parent job 31 exited 1 at `repeat_stmt_4` with SQLSTATE HY000 / errno 2014: the test driver left the prepared SELECT no-op result pending before DEALLOCATE, causing commands out of sync. The driver now drains all rowsets and closes cursors; immutable migration SQL is unchanged. First application likely worked but no PASS is claimed without markers. Parent runtime and shutdown SQL after the fix remain unobserved; S6 remains in progress and environmental risk item 5 applies.

L21. Parent job 30 failed (exit 1 after 11 seconds) with PDOException database_error before proof markers; owned identity, process stop and cleanup were confirmed, shutdown SQL unavailable. Phase and codes were not captured; bounded diagnostics are prepared for parent runtime. No 013 pass is claimed; T4/S6 remains in progress and environmental risk item 5 applies.

L20. Prepared isolated 013 historical cardiogram fixture; native runtime remains parent-reserved and pending. The fixed dynamic SQL is confined to the current database and the two audited columns. 014–015 require separate baseline research; S6 and whole-chain proof remain pending. Environmental risk item 5 applies.

L19. Parent job 29 exited 0 in eight seconds: FIRST_APPLICATION, BOUNDARIES_AND_REJECTIONS and NON_REENTRANT_REJECTIONS passed, with owned identity, stop and cleanup confirmed. The completed strict repeat loop observed HY000/3822 for 012 as well as 011; independent static classification marked exact pairs and preservation MET. Jobs 27 and 28 were test error-code classification REDs, not observed migration failures. The bounded 008–012 fixture passes on historical schema plus 001, not a full-chain replay. T4/S6 remains in progress for 013–035 and full-chain integration; T5/S7 operational procedure and whole-database restoration remain pending.

L18. Parent job 28 exited 1 after FIRST_APPLICATION and BOUNDARIES_AND_REJECTIONS passed: 011 repeat expected 42S21/1060 but observed HY000/3822; owned identity, stop and cleanup were confirmed. Strict repeat expectations now distinguish named CHECK migrations 011 and 012 from 008–010. The 012 outcome and corrected full repeat loop remain unobserved pending parent runtime; T4/S6 remains in progress.

L17. Parent job 27 exited 1: FIRST_APPLICATION and BOUNDARIES_AND_REJECTIONS passed, then repeat testing reported unexpected_error; owned identity, stop and cleanup were confirmed. The migration and native codes were not captured. Safe diagnostics are prepared for a parent rerun; duplicate named CHECK precedence is unconfirmed. T4/S6 remains in progress, not a group pass.

L16. Prepared 008–012 settings-extension dependency fixture on historical schema plus 001; parent runtime pending. This is not a full 001–012 replay. S6 remains incomplete for 013–035 and whole-chain proof; T5/S7 operational procedure and whole-database restoration remain pending. Prior 007 synthetic recovery proof is unchanged.

L15. Parent job 26 exited 0 in eight seconds: `PRE_DDL_REJECTION`, `FIRST_APPLICATION`, `NON_REENTRANT_REJECTION`, `INSTRUMENTED_COPY_PARTIAL_DDL`, `SNAPSHOT_RESTORE` and `ORIGINAL_AFTER_RESTORE` passed, with owned identity, stop and cleanup confirmed. The instrumented copy failed after the first ALTER; ROLLBACK did not undo that DDL. The synthetic snapshot was verified, restoration parity checked and the original reapplied successfully. Independent static verification found all new recovery-unit requirements MET with no defects; no independent native execution occurred and the prior unavailable verifier was not retried. T4/S6 remains incomplete for 008–035; T5/S7 remains incomplete for the operational ledger and procedure and whole-database restoration. No real database backup was authorized or validated.

L14. Parent job 25 exited 0 in seven seconds: `PRE_DDL_REJECTION`, `FIRST_APPLICATION`, and `NON_REENTRANT_REJECTION` passed, with owned identity, stop and cleanup confirmed. Enhanced `vacante_horas=96`, routine presence and absence, and final metadata assertions passed. The bounded 007 functional proof is MET; independent runtime verification is unavailable after scratch-permission setup failure, with static audit only and no retry. This is a minimal dependency baseline of historical `22a1043` plus 001, not a full 001–007 chain; 002–006 were not replayed. Native RDD remains blocked by ACL; preserve ACL and do not retry. S6 remains incomplete: 008–035 and partial-DDL recovery remain pending; S7 and T5 remain pending.

L13. Parent job 24 exited 0 in seven seconds with 007 pre-DDL rejection, first-application and non-reentrant rejection markers, owned identity, stop and cleanup. Enhanced settings, routine-existence and final metadata assertions await parent runtime; independent runtime setup failed on scratch permissions and is unavailable without retry. S6 remains incomplete; T5 recovery and S7 remain pending.

L12. Prepared a bounded 007 isolated dependency fixture on historical schema plus 001; parent runtime remains pending. It is not a full 001–007 replay. Pre-DDL rejection, conversion and non-reentrant rejection are expectations, not observed results; partial-failure recovery remains T5 pending. S6 and S7 are not MET.

L11. Parent job 23 exited 0 in 8 seconds with all 001–006 contract markers and owned identity, stop and cleanup. Expanded 004–005 exact column, index, foreign-key and collation metadata checks passed alongside constraints, preservation and non-reentrant repeat rejection; independent static verification closed P1. The bounded 004–006 runtime is MET; 007–035 and recovery remain pending, so S6 is not MET. Native ACL review remains blocked; no retry.

L10. Parent job 22 exited 0 in 8 seconds with all 001–006 markers and owned identity, stop and cleanup. Independent verification marked the bounded functional block MET but identified an exact 004–005 metadata gap. The expanded metadata assertions await parent runtime; S6 and recovery remain incomplete.

L9. Prepared the 004–006 historical group using fixed audited blobs and synthetic dependencies after 001–003. First application and non-reentrant repeat errors are test expectations, not observed results; parent-owned isolated runtime remains pending. S6 remains incomplete for 004–035 and recovery.

L8. T3 reconciled historical evidence in `docs/evidencias/isolated-annual-acceptance-status.md`: synthetic core, HTTP and PDF results support scoped behavior, not connected real-auth acceptance, deployed visual PDF or production history. S4 remains partial, not MET; T2public correction was exhausted and the original independent verifier remains unavailable without retry. No annual tests were run or limits reset. T4 and T5 remain pending and independently runnable within their existing scope.

L7. Parent job 21 exited 0: connected HTTP 24 checks / 0 failures and browser 2 / 0. Native baja and reactivación each produced one POST, a 303 preserving exact filters, the expected public state and one flash absent after reload. Independent static assessment marked S3 conditionally MET, with runtime now passed, and S5 MET for the exercised Auxiliar and preview route checks, not universal RBAC. T2 is functionally MET within isolated SQLite scope; this is not deployed acceptance or MySQL concurrency evidence. Native ACL review remains BLOCKED pending human action; preserve ACL and do not retry it. Job 19's ordering failure was a test comparison issue, not a demonstrated application bug. Prior proof limits remain unchanged.

L6. Parent job 20 passed the connected HTTP lifecycle with 24 checks and 0 failures. Native browser filter propagation remains pending; browser acceptance is prepared separately.

L5. T2 job 19 exited 255 after 14 checks: baja returned 303 with `/infantes?dni=00000101&nombre=Uno`, while the test expected the reverse query order. The redirect check now compares the exact decoded filter map without duplicate or extra keys, independently of order; corrected runtime remains pending. Native browser filter propagation remains a separate future test gap.

L4. Parent job 17: `php tests/personnel-account-lifecycle-acceptance.php --isolated-only` exited 0 with 24 checks / 0 failures and no cleanup warnings. Independent verification marked S1 and S2 MET for the isolated SQLite public journey, not production or native concurrency. Audit plaintext exclusion is fixture-storage evidence only. Native review remains BLOCKED pending human action; preserve ACL. T1 is not overall certified; its commit reference remains pending. T2 is next and pending.

Related helper evidence: `php tests/personnel-web-credentials.php` RED 23 / 1 then 25 / 0; `php tests/personnel-web-reset.php` 8 / 3 with stale expectations then 8 / 0. The defect was a noncanonical role lookup, not authorization broadening. The first runtime had a temporary cleanup failure; the corrected job 17 had no cleanup warnings.

L3. Parent-observed job 16 passed all 10 connected S1 checks; independent verification marked S1 MET. At that point S2 runtime and behavioral RED were pending; see L4 for the subsequent runtime.

L2. S1 finding: job 14 failed staff registration with canonical `Personal Pedagogico`; job 15 passed registration with the helper's `PersonalPedagogico` spelling but failed staff login. The helper lookup disagreed with `Usuario`'s canonical role mapping. The lookup and fixture were corrected; connected runtime verification and S2 were then pending (see L3–L4).

L1. Human authorization: “autorizo a continuar con tu recomendacion”. The preceding authorized recommendation strings are quoted verbatim in S1–S7 above. Current Git HEAD is `eb7143d`; do not rewrite historical hashes. This is tracking only: no implementation has begun. Reuse existing components and tests and retain prior proof limits; do not reset prior results. Annual T2 public acceptance remains subject to its prior limits: the old full HTTP sweep and correction cycle were exhausted, and the old verifier was unavailable; do not retry them. Migration 003 runtime passed; native ACL review remains blocked pending human action: preserve ACL. No application database, private configuration, real accounts, port 3306, GUION changes, ACL changes, RDD disabling, blocked-review retries, installation, downloads or pushes are authorized. Writer/test routes and commits remain pending; no acceptance is claimed.
