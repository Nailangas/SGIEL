# Full-chain 001–035 replay & whole-database restore proof (T4 / T5)

Executed on an owned disposable MySQL 8.4.3 server via:

```sh
php tests/mysql-full-chain-and-restore-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
```

## Scope & Safety Boundaries

- Server: owned isolated `mysqld.exe` (8.4.3) in temporary storage on a dynamic loopback port (`!= 3306`); zero access to port `3306`, application database, or private configuration.
- Historical baseline: Git commit `22a1043d7281983843132ffa452fbb9f5a25d3c1:database/schema.sql` (blob `3e596158f33ccd5e3615d0313f88589cc24b47d2`) populated with synthetic legacy records across roles, users, personnel, spaces, assignments, tutors, infants, matriculations, attendances, medical files, vaccines, allergies, physical clearances, insurance policies, annual reports, shifts, and liquidations.
- Sequential chain: all **35** immutable migration files (`database/migrations/001_*.sql` through `035_*.sql`) applied in order and recorded in `schema_migrations(version, checksum_sha256, applied_at)`, followed by cleanup of retained migration helper procedures (`sgiel_migrate_007`, `014`, `015`, `016`, `018`).
- Backup & recovery:
  1. Whole-database logical dump produced with `mysqldump.exe --single-transaction --routines --triggers --events --set-gtid-purged=OFF`.
  2. Partial-DDL failure injected inside a transaction (`ALTER TABLE` + `DROP TABLE` + duplicate column error) confirming `ROLLBACK` does not revert committed DDL.
  3. Corrupted database dropped, recreated empty, and restored from the `mysqldump` artifact via `mysql.exe`.
  4. Full parity checked across all tables, views, triggers, routines, and every row of every base table, plus post-restore verification that `trg_log_auditoria_no_delete` still blocks `DELETE FROM log_auditoria` (`45000/1644`).

## Observed Result

- Exit code `0`:
  - `OWNED_ROOT_CREATED yes`
  - `OWNED_IDENTITY yes`
  - `FULL_CHAIN_001_035_REPLAY ok (35/35 migrations + ledger)`
  - `WHOLE_DB_BACKUP ok (bytes=91963)`
  - `PARTIAL_DDL_FAILURE_OBSERVED ok`
  - `WHOLE_DB_RESTORE_PARITY ok (tables=40 triggers=18)`
  - `OWNED_PROCESS_STOPPED yes`
  - `OWNED_CLEANUP yes`

## Explicit Limits

This proves the complete 001–035 upgrade chain and whole-database backup/restore cycle on an isolated synthetic MySQL 8.4.3 server. Executing any upgrade on a real production database still requires its own maintenance window, live state inspection, backup verification, and explicit authorization.
