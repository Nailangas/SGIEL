# Garden simulation evidence
Baseline: pending · T1 inventory incomplete.

- Tracking: `odd/tasks/garden-simulation.md`; T1–T5 pending, with S1–S6 covered by the task routes.
- Known calendar sources and limits are recorded in the tracking log; the proposed schedule is approved only as a simulation base.
- The first externally bounded 30-second read-only inventory attempt exited 1 with `inventory_error:schema_migrations`. Its SQLSTATE was not logged, so the cause is unknown: absence, permissions, syntax or another failure cannot be distinguished. All counts from that attempt were discarded. The inventory was not completed. This is not evidence that a migration was unapplied and does not authorize creating a table.
- A later partial inventory retained aggregate counts: 92 children, 84 enrollments, 1301 attendance records and 17 spaces; other reported tables were empty. The ledger query failed with SQLSTATE `42000`; its cause is unknown. Stop at the ledger and do not retry it. Inventory remains incomplete; empty tables are not permission to populate them.
- T2 has an offline planning structure only, not a disposable simulation run, real application, or end-to-end execution. `lib/Seed/GardenPeriodPlan.php` accepts an array and validates the single closed planning shape in `tests/fixtures/garden-period-plan.json`; it is not seed manifest input and invokes no importer. A successful result proves structure only, not operational dates, staffing, capacity, eligibility, or authorization.
- The fixture records unverified holiday candidates, not a complete list or an empty assertion of no holidays. 7 December 2026 is a confirmed non-working day under Resolution 164 but remains pending direction; 25 March 2027 (Jueves Santo) remains pending with no attendance. The calendar is incomplete, dates are unreviewed, and eligibility is not implemented. Separate groups and staff are declared constraints, not verified assignments. No attendance or assignments are generated. The simulation base does not authorize live application.

## Bounded disposable seed evidence

`php tests/garden-period-seed-disposable.php` exited 0: 34 checks, eight synthetic rows, first apply created and identical second apply skipped; the public snapshot showed the synthetic unowned director unchanged and invalid manifest rejection left rows and counters unchanged. The copied native factory reported owned identity, stopped process and cleanup, and the temporary wrapper reported cleanup. It used its own full canonical schema, not migrations or the real database.

The static fixture includes two synthetic enrollments dated 2 September 2026 and 2 March 2027, with as-of 31 March 2027. Weekdays were checked, not holiday applicability; no attendance, recess operation or daily activity is generated. This does not demonstrate a complete period simulation, an end-of-March garden state, or preservation of either protected real user. It demonstrates preservation only of the factory's synthetic director. Calendar review, case-by-case decisions, full-period coverage, and T2 remain incomplete.

## Offline daily calendar candidate

`php tests/garden-period-calendar.php` passed 766 assertions: 212 dates, with 7 closed as the approved simulation holiday-exclusion policy, 145 pending calendar review and 60 weekends without activities. The separate curated evidence fixture cites Law 27,399 for the listed national holidays; the dates of Carnaval and Good Friday are calendar calculations, not proof of a complete official 2027 dataset. Local holidays and asuetos remain unverified. Every other weekday remains pending review, not open; 7 December and 25 March additionally remain pending direction with no activity candidates. Closed is a simulation policy, not a claim of blanket institutional religious closure. Times and separate groups/staff are declarations, not verified capacity or assignments. This pure list makes no attendance or operational records and does not prove full-period business-entity generation, real-user protection, or a live closing state. T2 remains pending.

Parent spot check of job 28: true; this does not establish full-period proof.

## Calendar update: law-derived dates

Law 27,399, articles 1 and 6, is the source: https://www.argentina.gob.ar/normativa/nacional/ley-27399-281835/texto. Article 6 states: «Los feriados nacionales cuyas fechas coincidan con los días martes y miércoles serán trasladados al día lunes anterior. Los que coincidan con los días jueves y viernes serán trasladados al día lunes siguiente.» Thus the 12 October 2026 Monday remains on its original date, and the 20 November 2026 Friday observance moves to Monday 23 November; 20 November is not also loaded as a holiday and remains pending calendar review. These dates are derived from the statute and weekday calculation, not verified against an official year-specific publication. The fixture remains incomplete, and other weekdays remain pending review.

The public offline test now reports 776 assertions over 212 dates: 9 simulation-policy closures, 143 pending review and 60 weekends. The local Misiones dates 11 September, 21 September, 2 November, 9 November and 30 November remain unresolved as to applicable norms and are not loaded as closures. The earlier ledger SQLSTATE `42000` has an unknown cause, not an established privilege failure; no SQL was run or authorized by this update. No API import, database or live authentication access, or OS changes were made.

## Read-only inventory diagnostic

Review the entire `bin/garden-simulation-inventory.php` before execution. It loads only `config/Database.php` and calls `Database::getConexion()` after explicit opt-in; that factory has no native connection timeout. The operator must enforce an external 30-second timeout covering the entire process, including connection and all queries. On timeout, report failure and do not rerun automatically. After review, the intended command on a host with GNU timeout is:

```sh
timeout 30s php bin/garden-simulation-inventory.php --read-only
```

`php bin/garden-simulation-inventory.php --help` requires no database; missing or invalid arguments exit 2 without connecting. The inventory requires MySQL, uses a read-only consistent-snapshot transaction and rolls back. A dedicated read-only account is not present; the actual application credentials therefore require particular care, and the read-only transaction is the current safeguard, not a privilege guarantee. Snapshot consistency depends on transactional table engines; verify that assumption before relying on counts.

The JSON report contains fixed table names, descriptive domain, identity/access and technical categories, aggregate counts, and counts for three canonical space types. These categories are not a seed eligibility assessment or seed plan; in particular users and roles are identity/access data. No user records or identifiers are output. Table states are `ok`, `missing` (SQLSTATE `42S02`), `error`, or `unknown`; unknown counts are null, not zero. A missing table or other error makes `inventory_complete` false and exits 1. Missing tables are recorded while other fixed table counts continue; another query error stops further queries and preserves collected counts. Failures include only fixed context and a validated five-alphanumeric-character SQLSTATE, or null if unavailable; no exception messages or credentials are printed. A timeout is not a completed inventory result.
