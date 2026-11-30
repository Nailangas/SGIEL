# Bounded disposable verification — Migrations 022–027

Executed on an owned disposable MySQL 8.4.3 instance via:

```sh
php tests/migrations-022-027-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
```

## Baseline & Dependency Groups

- Authentic historical schema: Git commit `22a1043d7281983843132ffa452fbb9f5a25d3c1` (`database/schema.sql`, blob `3e596158f33ccd5e3615d0313f88589cc24b47d2`) populated with synthetic legacy rows respecting existing triggers (including CU-16).
- Prerequisites replayed: `015` and `016` (required by `024`'s `Dosis Pendiente` enum value).
- Groups tested:
  - **022–023**: `liquidacion_jornada` (no backfill, parent row preservation, unique `id_jornada`, FK rejection `1452`, immutability triggers `45000/1644`, repeat `42S01/1050`); `memoria_anual_ia` discard columns/enum/FK (row preservation, FK rejection `1452`, repeat `42S21/1060`).
  - **024–025 & 027**: `alerta_sistema` generated columns `apto_pendiente` and `alerta_omision_pendiente` (legacy alert preservation, duplicate active rejection `1062`, re-open after `leida=1`, repeat `42S21/1060`); `jornada.estado_jornada` `'Anulada'` + `alerta_sistema.id_jornada` unique/FK (no backfill, duplicate/FK rejections, repeat `42S21/1060`).
  - **026**: `password_recovery_quota` (`scope` CHECK `3819`), `password_recovery_state` (`attempts` CHECK `3819`, FK `1452`), `password_recovery_request`, repeat `42S01/1050`.

## Observed Result

- Exit code `0`: `MIGRATION_022 ok`, `MIGRATION_023 ok`, `MIGRATION_024 ok`, `MIGRATION_025 ok`, `MIGRATION_026 ok`, `MIGRATION_027 ok`.
- Owned server identity, stop and temp cleanup verified (`OWNED_IDENTITY yes`, `OWNED_PROCESS_STOPPED yes`, `OWNED_CLEANUP yes`).
