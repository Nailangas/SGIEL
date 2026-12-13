# Payment records
Plan: operational evidence separate from liquidation snapshots; no financial transfers.
Status: T1 registration independent functional probe remains unproven; cancellation independent synthetic verification and native source review closed. T2 remains partial; payment routes and dispatch are connected in source, not established in deployment.

## Specs

- **S1:** «Agregar registro de pagos» — «Diseñar primero pagos separados de la liquidación, con saldos, fechas y duplicados; implementación nueva que requiere definir sus reglas.»
- **S2:** «¿Una liquidación puede abonarse mediante varios pagos parciales?» — «Sí, varios pagos (recomendado)».
- **S3:** «¿Qué hacemos si el importe supera el saldo pendiente?» — «Bloquear el exceso (recomendado)».
- **S4:** «Referencia y advertencia (recomendado)» — «Referencia externa opcional y única por liquidación; mismo importe/fecha advierte, pero permite confirmar un pago distinto.»
- **S5:** «Registro mínimo por SuperAdmin (recomendado)» — «Importe en ARS, fecha efectiva, referencia y nota opcionales; anulación con motivo. Sin mover dinero ni gestionar caja/bancos o clasificar jurídicamente.»

## Tasks

Source implementation is authorized after these decisions, but actual DB operations, migration execution, native/payment operations and transfers are not authorized by exhausted historical budgets. T2 native setup exhaustion and migration/PDF budgets in `odd/tasks/integral-simulation-2024-2027.md` remain unchanged. Existing `WeeklyLiquidation::emit` snapshots totals without payment/saldo; preserve calculations and derive balance from a separate ledger of operational evidence. Synthetic model tests cover registration and cancellation; they do not establish native behavior.

Each bounded cohesive unit targets ~400 authored lines, not a hard limit. Parent routes independent verification and native review per unit and owns separate high-risk commits. Risk 1: stored financial evidence; risk 2: SuperAdmin/CSRF; risk 4: atomic balances; risk 3 only where existing shared contracts are touched. Independent/native proof is not implied by synthetic tests.

- **T1 — Ledger design and persistence** · S1–S5 · Partial. T1a registration commit `af5554b50` (213 lines), parent/writer PASS; independent verifier setup succeeded but probe failed on a string-versus-int assertion and its malformed PHP correction exhausted the budget, so functional independent verification remains unproven and no rerun is authorized. Native review `cd1fdc2f51c922d5` approved registration source, not functional behavior; its MySQL 8-only collation advisory is deferred. T1b cancellation independent synthetic verifier passed 17 checks and native review `8561fa9d` closed; native database verification remains missing. `database/migrations/050_liquidation_payments.sql` is source only, never executed. Risk 1/4; SQLite does not prove MySQL concurrency or authorization. Independent functional and native database verification remain missing. `WeeklyLiquidation` is unchanged.
- **T2 — Registration and cancellation interface** · S1–S5 · Partial; commit pending. Standalone controller and minimal view exercise synthetic SQLite ledger registration, duplicate confirmation and cancellation, with explicit read-only column readiness checks; routes and dispatch are connected in source. Synthetic SQLite exercises actual `Usuario` role mapping and `RolePreview`; `models/Usuario.php:10–20`, `middleware/RolePreview.php:25–31`, `index.php:129` and `config/bootstrap.php:226–228` show original and effective role provenance. Extracted dispatch arms are not HTTP integration. Functional deployment, independent verification and native database proof remain pending. Earlier closed standalone review does not cover the changed controller and routing candidate, which needs fresh review. Route through `controllers/LiquidationController.php`, `index.php` and `views/liquidation/` or dedicated adjacent components; enforce SuperAdmin and CSRF, duplicate warning/confirmation and reasoned cancellation; synthetic public-interface tests. Risk 1/2/4; risk 3 if shared contracts change.
- **T3 — Evidence, integration and preservation** · S1–S5 · Pending; commit pending. Exercise partials, excess, duplicate references and warnings, cancellation, access, atomicity and unchanged liquidation calculations using synthetic tests in `tests/` (existing candidates: `liquidation-module-acceptance.php`, `liquidation-receipt-contract.php`, `phpunit/Unit/LiquidationCalculationTest.php`); update relevant existing documentation. Risk 1/2/4, risk 3 only if shared contracts are touched; route independent and native verification separately, subject to authorization and exhausted budgets.

Technical tactics to evaluate, not additional human specs: transactional serialization of balance checks, idempotency, audit trail and immutable cancellation history. No legal classification, currency conversion, refund or real transfer is implied.

## Log

- Original authorization: «autorizo que soluciones todo».
- Earlier choice: «Agregar registro de pagos»; «Diseñar primero pagos separados de la liquidación, con saldos, fechas y duplicados; implementación nueva que requiere definir sus reglas.»
- Questionnaire: «¿Una liquidación puede abonarse mediante varios pagos parciales?» — «Sí, varios pagos (recomendado)»; «¿Qué hacemos si el importe supera el saldo pendiente?» — «Bloquear el exceso (recomendado)»; «Referencia y advertencia (recomendado)» — «Referencia externa opcional y única por liquidación; mismo importe/fecha advierte, pero permite confirmar un pago distinto.»; «Registro mínimo por SuperAdmin (recomendado)» — «Importe en ARS, fecha efectiva, referencia y nota opcionales; anulación con motivo. Sin mover dinero ni gestionar caja/bancos o clasificar jurídicamente.»
- Planning documentation only; no source, schema, database, native or payment operation was performed.
