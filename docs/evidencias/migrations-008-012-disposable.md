# Migrations 008–012: isolated dependency fixture

Status: bounded 008–012 fixture PASS. Parent job 29 exited 0 in eight seconds:
FIRST_APPLICATION, BOUNDARIES_AND_REJECTIONS and NON_REENTRANT_REJECTIONS passed;
owned identity, stop and cleanup were confirmed. Independent static classification
marked the exact pairs and preservation assertions MET.

Earlier RED history: parent job 27 exited 1 without capturing the migration or
native codes. Job 28 exited 1 after first application and boundary checks passed:
011 repeat expected 42S21/1060 but observed HY000/3822. These were test error-code
classification failures, not observed migration failures; owned identity, stop and
cleanup were confirmed.
This is historical `22a1043d7281983843132ffa452fbb9f5a25d3c1` schema plus 001,
not the complete 001–012 chain: 002–007 are not replayed. The five audited SQL
files all extend `parametro_sistema`; their immutable first-add Git objects and
blob hashes are pinned in the test, and working migration bytes must match.
The existing factory runs from an owned OS-temp mirror; no application bootstrap
or application database is used.

The fixture checks baseline table/column absence, one preserved nondefault row,
new column metadata and defaults, valid and invalid boundaries, native errors,
unchanged full row and metadata on rejection, and strict repeat error pairs.
The strict pair is 42S21/1060 for 008–010 and HY000/3822 for 011–012.
Job 29 completed the repeat loop, including 012 with HY000/3822; named CHECK
precedence explains the corrected classification.
The previous 007 synthetic partial-DDL recovery prototype is separate and does
not establish recovery for this group. S6 still requires 013–035 and full-chain
integration proof; S7/T5 operational procedure and whole-database restoration remain pending.
Environmental risk item 5 remains applicable. No production backup is validated.
