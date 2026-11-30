# Migration 013: isolated historical dependency fixture

Parent job 30 failed before proof markers without phase or codes. Diagnostic parent
job 31 exited 1 at `repeat_stmt_4`, SQLSTATE `HY000`, errno `2014`: the test
driver left the result of the prepared SELECT no-op pending, so the subsequent
DEALLOCATE encountered commands out of sync. This is a driver failure, not an
observed migration failure. The driver now drains every rowset and closes each
cursor before the next statement; immutable migration SQL remains unchanged.
Parent job 32 exited 0 in five seconds with `FIRST_AND_REPEAT ok` and
`MIXED_BOUNDARY ok`, and confirmed owned identity, process stop and cleanup.
The bounded 013 fixture therefore passes. Independent static delta verification
marked result draining MET with no SQL or assertion weakening. This is S6 bounded
work, not a full chain or recovery proof.

The historical public schema is commit `22a1043d7281983843132ffa452fbb9f5a25d3c1`,
blob `3e596158f33ccd5e3615d0313f88589cc24b47d2`. Its cardiogram table has
`fecha_estudio` and neither new column; the test inserts synthetic tutor, infant,
medical record and legacy cardiogram through actual foreign keys. Migration 013
first appeared at commit `5a7034b1355e84c72600f49fc95188b036e8aa5d`, blob
`dca4ff39cb174f80efdf171418ab89ef83ec54b9`; working bytes must match.

Dynamic SQL audit of that exact blob: INFORMATION_SCHEMA lookup is constrained to
`DATABASE()`, `estudio_cardiograma`, and the two fixed column names. The only
prepared strings are fixed SELECT no-ops or fixed ALTERs adding those columns;
no input is interpolated, and there is no external database, global, file or
privilege operation. Only after hash and byte equality checks, eight line-final
statement terminators split this particular script; semicolons inside its quoted
messages are not split. This is not a general SQL parser.

The test expects preservation, nullable varchar(100)/varchar(40), synthetic signed
metadata, repeat no-op, and unchanged routines. The mixed-state boundary drops
only a column the test just created, then verifies the missing column is restored.
An existing wrong-type column is skipped, not validated or repaired by 013; its
administrator prerequisite is outside this test's positive contract. 014 and 015
require separate authentic baseline research. S6 remains pending 014–035 and
whole-chain integration. Environmental risk item 5 remains applicable.

Parent runtime command (only on the authorized native environment):
`php tests/migration-013-cardiogram-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe`
