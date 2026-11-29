# Isolated personnel account lifecycle

The connected S1 candidate uses a fresh SQLite database and a loopback PHP server. Run only with:

```sh
php tests/personnel-account-lifecycle-acceptance.php --isolated-only
```

It requires PHP CLI, PDO SQLite, cURL, and the existing Composer libphonenumber and mbstring polyfill dependencies. The fixture explicitly loads public application classes and routes; it does not load application bootstrap or database configuration. The administrator and staff are synthetic. The candidate exercises HTTP login, registration, forced password change and a fresh login with the changed password.

The parent-observed runtime RED (job 14, exit 255) passed the administrator login and registration form, then failed staff registration with the canonical `Personal Pedagogico` fixture. Changing the fixture to `PersonalPedagogico` let registration pass in job 15, but staff login then failed: `Usuario` does not resolve that spelling. The root cause was the registration helper's noncanonical role lookup, not the original fixture. The fixture and lookup now use `Personal Pedagogico`; a credential test checks the created account through `Usuario::byUsername` and verifies its password. Parent-observed job 16 passed all 10 connected S1 checks; independent verification marked S1 MET. Registration failures report the HTTP status and only a recognized fixed validation message, never the response body.

The owned server is stopped before cleanup; the parent SQLite statement and connection are released before unlinking. Cleanup checks the ownership marker, removes only expected fixture files and session files, and reports retained paths without recursively deleting unknown entries. The first runtime had a temporary cleanup failure; after the fix, parent job 17 completed without cleanup warnings.

S2 extends the same journey through public edit and reset routes using a synthetic active Directora linked to the authenticated administrator. It checks blank-password preservation, public edit fields, CSRF rejection and continued login, fixture SQL audit exclusion of plaintext, denial of the old password, forced change with the temporary credential, and fresh final login. The SQL audit check is fixture-database evidence, not public audit UI evidence. No behavioral RED was observed for the missing router dispatch before implementation.

Parent-observed job 17 ran `php tests/personnel-account-lifecycle-acceptance.php --isolated-only` with exit 0, 24 checks passed and 0 failures. Independent verification marked S1 and S2 MET using the connected isolated SQLite public journey and static inspection of real controllers, guards and cookies. This is not production or native database concurrency evidence; native review remains blocked pending human action, with ACL preserved.

The related helper history was `php tests/personnel-web-credentials.php`: RED 23 checks / 1 failure, then 25 / 0; `php tests/personnel-web-reset.php`: 8 / 3 with stale expectations, then 8 / 0. The origin was canonical role lookup disagreement, not authorization broadening.
