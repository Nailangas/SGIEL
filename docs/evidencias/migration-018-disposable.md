# Migration 018 disposable fixture

Parent job 45 exited 0 in six seconds with all four proof markers and owned identity, process stop and cleanup confirmed. Independent static assessment identified a first-application full-DDL/counter assertion gap. Parent job 46 exited 0 in eight seconds with guard/restore, first application, boundaries and whole-repeat markers all passing, including the enhanced exact DDL/counter assertion; owned identity, stop and cleanup were confirmed. Independent static assessment closed the gap. This is a bounded 018 PASS; behavioral RED was not observed.

At HEAD `64bd606b020199c8f0292d1546707cfe5fc7b566`, public 018 is blob `4d7f8c3c84eb3228b5ce697ad8b4413487260611`, also from commit `a86ff34951a17fa5e2194c360858cc333f3dbda1`. The test verifies both the Git blob and exact working SQL bytes. Historical `22a1043d7281983843132ffa452fbb9f5a25d3c1:database/schema.sql`, blob `3e596158f33ccd5e3615d0313f88589cc24b47d2`, has the six columns and attributes named by the 018 guard; its two foreign keys reference `infante` and `espacio_formativo`, not a periodo table. The fixture uses that schema, not invented back-DDL or a full migration chain.

Parent command:

`php tests/migration-018-matriculation-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe`

Expected guard: `45000/1644` before DDL; first application: success; whole CREATE repeat: `42000/1304`; oversized reason: `22001/1406` under strict mode. These were asserted by the job 45 and job 46 fixtures; the enhanced full-DDL assertion passed in job 46. The retained procedure and CALL are extracted unchanged; the synthetic extra column is dropped and exact baseline DDL must return before application. The original adds one nullable `varchar(255)` and has no subsequent DDL or data conversion; no separate 018 partial-recovery proof is claimed. The prior synthetic 007 recovery prototype is distinct. S6 and full-chain integration remain pending; environmental risk item 5 applies.
