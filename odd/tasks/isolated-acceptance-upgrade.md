# Isolated acceptance and upgrade
T1 functional acceptance is met within the isolated scope below; native review is blocked and overall certification remains pending.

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
| T1 | S1, S2 | Connected personnel lifecycle: account creation, login, password change, password-preserving edit and access reset. | functional MET; native review BLOCKED pending human action; not overall certified | writer/test complete; preserve ACL | pending |
| T2 | S3, S5 | Connected infant archive/reactivation and role acceptance within existing restrictions and prior proof limits. | pending | writer/test pending | pending |
| T3 | S4 | Annual report reopening, history and PDF acceptance within existing read-only acceptance limits; not the old full HTTP sweep. | pending | writer/test pending | pending |
| T4 | S6 | Audit migrations 004–035 incrementally in coherent dependency groups against the correct historical state with synthetic data; never blindly apply them. Migrations 001–003 were already validated; an isolated synthetic fixture may replay these prerequisites to rebuild its baseline, without retouching an application database or reopening authority. | pending | writer/test pending | pending |
| T5 | S7 | Update the backup, restoration and upgrade procedure, including tested restoration and partial-failure recovery. | pending | writer/test pending | pending |

## Log

L4. Parent job 17: `php tests/personnel-account-lifecycle-acceptance.php --isolated-only` exited 0 with 24 checks / 0 failures and no cleanup warnings. Independent verification marked S1 and S2 MET for the isolated SQLite public journey, not production or native concurrency. Audit plaintext exclusion is fixture-storage evidence only. Native review remains BLOCKED pending human action; preserve ACL. T1 is not overall certified; its commit reference remains pending. T2 is next and pending.

Related helper evidence: `php tests/personnel-web-credentials.php` RED 23 / 1 then 25 / 0; `php tests/personnel-web-reset.php` 8 / 3 with stale expectations then 8 / 0. The defect was a noncanonical role lookup, not authorization broadening. The first runtime had a temporary cleanup failure; the corrected job 17 had no cleanup warnings.

L3. Parent-observed job 16 passed all 10 connected S1 checks; independent verification marked S1 MET. At that point S2 runtime and behavioral RED were pending; see L4 for the subsequent runtime.

L2. S1 finding: job 14 failed staff registration with canonical `Personal Pedagogico`; job 15 passed registration with the helper's `PersonalPedagogico` spelling but failed staff login. The helper lookup disagreed with `Usuario`'s canonical role mapping. The lookup and fixture were corrected; connected runtime verification and S2 were then pending (see L3–L4).

L1. Human authorization: “autorizo a continuar con tu recomendacion”. The preceding authorized recommendation strings are quoted verbatim in S1–S7 above. Current Git HEAD is `eb7143d`; do not rewrite historical hashes. This is tracking only: no implementation has begun. Reuse existing components and tests and retain prior proof limits; do not reset prior results. Annual T2 public acceptance remains subject to its prior limits: the old full HTTP sweep and correction cycle were exhausted, and the old verifier was unavailable; do not retry them. Migration 003 runtime passed; native ACL review remains blocked pending human action: preserve ACL. No application database, private configuration, real accounts, port 3306, GUION changes, ACL changes, RDD disabling, blocked-review retries, installation, downloads or pushes are authorized. Writer/test routes and commits remain pending; no acceptance is claimed.
