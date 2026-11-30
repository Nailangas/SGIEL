# Historical 019–021 fixture

Bounded historical runtime PASS (observed on owned disposable MySQL 8.4.3, both in Gentle Shell `job-47` and re-verified cleanly). The fixture reconstructs the authentic full schema from Git commit `22a1043d7281983843132ffa452fbb9f5a25d3c1` (blob `3e596158f33ccd5e3615d0313f88589cc24b47d2`), not minimal substitute parent tables. It verifies the exact working-tree migration blobs (`019`, `020`, `021`) before use, populates synthetic legacy dependencies, compares their complete rows and `SHOW CREATE TABLE` before and after, and verifies:

- `OWNED_ROOT_CREATED yes` / `OWNED_IDENTITY yes`
- `HISTORICAL_PARENTS_AND_NO_BACKFILL ok` (parent tables and rows preserved verbatim; history tables remain empty with no fabricated backfill)
- `HISTORICAL_VALID_APPEND ok` (valid inserts into `asistencia_evento`, `poliza_seguro_version`, `asignacion_custodia_version`)
- `HISTORICAL_IMMUTABILITY ok` (`UPDATE` and `DELETE` rejected by triggers with SQLSTATE `45000` / errno `1644`, leaving rows unchanged)
- `OWNED_PROCESS_STOPPED yes` / `OWNED_CLEANUP yes`

Invocation (owned isolated server only):

```sh
php tests/mysql-history-native.php --historical-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
```

Scope limits: FK rejection, metadata, JSON and unique/version boundaries, repeat and recovery are not exercised inside `--historical-only` (FK/JSON/version/concurrency/rollback are separately exercised by the default runner of `tests/mysql-history-native.php` on minimal parents). InnoDB may reserve `AUTO_INCREMENT` values on failed inserts; no gap-free claim is made. This is a bounded 019–021 historical PASS, not full-chain or deployment evidence.
