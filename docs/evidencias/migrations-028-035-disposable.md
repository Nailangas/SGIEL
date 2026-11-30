# Bounded disposable verification — Migrations 028–035

Executed on an owned disposable MySQL 8.4.3 instance via:

```sh
php tests/migrations-028-035-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
```

## Baseline & Dependency Groups

- Authentic historical schema: Git commit `22a1043d7281983843132ffa452fbb9f5a25d3c1` (`database/schema.sql`, blob `3e596158f33ccd5e3615d0313f88589cc24b47d2`) upgraded cleanly through `001–027`, then populated with synthetic legacy rows across personnel, spaces, assignments, tutors, infants, matriculations, attendances, medical files, physical clearances, insurance policies, annual reports and shifts.
- Groups tested:
  - **028–031**: `028` extended columns + `certificado_apto_fisico` view (and idempotent repeat); `029` `trg_log_auditoria_no_delete` trigger (`45000/1644` + idempotent repeat); `030` `parametro_sistema` calibration (`120`, `15`, `15`) and orphan `personal_voluntario.pin_hash` drop (+ idempotent repeat); `031` transactional idempotent audit backfill (`synced=15`, `repeat_delta=0`).
  - **032–035**: `032` `annual_report_reopenings` (UNIQUE `(year, version)`, FK, immutability triggers `45000/1644`, repeat `42S01/1050`); `033` `retiro_infante` & `retiro_evento` (active uniqueness, CHECK `activo IS NULL OR activo = 1`, `retiro_no_delete`, `retiro_no_rewrite`, event immutability triggers, repeat `42S01/1050`); `034` 8 columns + index + 4 CHECK constraints (`3819`) + idempotent repeat with PDO rowset draining; `035` `ia_modelo` `'llama3' -> 'llama3.1:8b'` with single `version` increment and idempotent repeat (`version` unchanged on second run).

## Observed Result

- Exit code `0`: `MIGRATION_028 ok`, `MIGRATION_029 ok`, `MIGRATION_030 ok`, `MIGRATION_031 ok (synced=15 repeat_delta=0)`, `MIGRATION_032 ok`, `MIGRATION_033 ok`, `MIGRATION_034 ok`, `MIGRATION_035 ok`.
- Owned server identity, stop and temp cleanup verified (`OWNED_IDENTITY yes`, `OWNED_PROCESS_STOPPED yes`, `OWNED_CLEANUP yes`).
