# Migration 007: isolated dependency proof observed

Parent job 25 exited 0 in seven seconds: `PRE_DDL_REJECTION`, `FIRST_APPLICATION`, and `NON_REENTRANT_REJECTION` passed; owned identity, stop and cleanup were confirmed. The enhanced `vacante_horas=96`, routine presence and absence, and final metadata assertions passed. The bounded 007 functional proof is met; independent runtime verification is unavailable after setup failed on scratch permissions, with static audit only and no retry. Native RDD review remains blocked by ACL; preserve ACL and do not retry. A bounded synthetic recovery prototype subsequently passed in parent job 26; it is not operational recovery proof.
The fixture loads historical schema `22a1043d7281983843132ffa452fbb9f5a25d3c1` (schema blob `3e596158f33ccd5e3615d0313f88589cc24b47d2`) and audited 001 (blob `c16c02b40f97a83036c7b1b2e47f44fab79d6701`). It does **not** replay 002–006 and is not an 001–007 chain proof. Their audited changes affect `personal_voluntario`, `aviso_inasistencia`, `observacion_pedagogica`, `dispositivo_fichaje`, and `usuario`, not 007's `lista_espera` and `parametro_sistema` dependencies; runtime guards additionally check the actual 007 baseline. Previous 001–006 proof remains separate.

The first 007 commit is `c11fe351f499f728b8b953e595ff2bcac0170c30`, blob `efc67baf483ca98f48ee790d0cc379c5f20d8b5d`; the working public file must exactly match. The original procedure, CALL and DROP use that fixed blob, with the owned factory connection and temporary mirror; a separately instrumented procedure copy is used only for the recovery fault. No arbitrary migration parsing or application database is used. The failure assertion compares rows, the complete settings row and table DDL, not the entire database: the created routine exists until explicitly dropped. Enhanced checks query its actual existence and absence, assert final column metadata, and exercise `vacante_horas=96`, all legacy enum values, NULL rejection, conversion and a non-reentrant retry. The subsequent partial-DDL recovery prototype is limited to this rebuildable synthetic fixture; no production recovery conclusion follows.

T5 prototype PASS: parent job 26 exited 0 in eight seconds, with all three prior
markers and `INSTRUMENTED_COPY_PARTIAL_DDL ok`, `SNAPSHOT_RESTORE ok`, and
`ORIGINAL_AFTER_RESTORE ok`; owned identity, stop and cleanup were confirmed.
A checksum-verified JSON snapshot of synthetic rows, settings and `SHOW CREATE TABLE`
was taken before valid 007. A separately instrumented procedure copy signalled after
the first enum ALTER and before the UPDATE; this was not an original-migration failure.
ROLLBACK did not undo the DDL. The owned table was restored via PDO after an inbound-FK
guard and identity check; snapshot parity and original reapplication succeeded.
Independent static verification found all new recovery-unit requirements met with no
defects; no independent native execution was performed, and the unavailable prior
verifier was not retried. The operational ledger and procedure, whole-database restore
and real backup remain unvalidated; no real database backup was authorized.

Parent command for the enhanced test, not run by the writer:
`php tests/migration-007-vacante-72hs-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe`
