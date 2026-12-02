# Kiosk temporary PIN

Objective: complete terminal-only attendance with a temporary email PIN and reuse of QR. Branch: `feat/functional-completion`. Delivery: ask on risk; local commit after verification, no publishing. Runners: PHP and Node.

## Specs

- **S1 — Original request:** «revisa el modulo de fichaje. recientemente hice modificaciones en el flujo, Ingresar DNI->sen envia al correo electronico un pin temporal-> se debe ingresar el pin temporal en la terminal de fichaje, para validar su ingreso/salida, tambien hable de un QR , pero prioriza que funcione el PIN, o si no es mucho trabajo,ambos»
- **S2 — Research and reuse:** «busca en la web posibles soluciones, recicla»
- **S3 — Selected scope:** «Solo en la terminal — recomendado», described «Priorizar DNI + PIN temporal y reutilizar el QR en la terminal; quitar del nuevo flujo la posibilidad de fichar mediante el enlace del celular.»

## Tasks

- **T1 — in_progress (blocked: independent proof unavailable)** | Writer: `gentle-ai-worker` | Implementation checkpoint commit: `33a2c32`
  - Implement and verify the coherent terminal-only attendance flow: DNI, temporary PIN sent by email and entered at the terminal, plus reuse of QR at the terminal. Remove attendance punching through the mobile link from the new flow. Include code, deterministic behavior tests, and relevant documentation; preserve existing supported behavior. Address the known consume-before-punch robustness defect and verify security and concurrency behavior.
  - Forecast: approximately 350–500 authored diff lines; one coherent high-risk work unit (security item 2 and concurrency item 4). Start `in_progress` only when implementation starts. Verify before a local commit; do not publish.
  - UI evidence for S1–S3: `docs/evidencias/kiosk-temporary-pin.md`.

## Log

- **L1 — Initial tracking and baseline:** Original request: «revisa el modulo de fichaje. recientemente hice modificaciones en el flujo, Ingresar DNI->sen envia al correo electronico un pin temporal-> se debe ingresar el pin temporal en la terminal de fichaje, para validar su ingreso/salida, tambien hable de un QR , pero prioriza que funcione el PIN, o si no es mucho trabajo,ambos». Follow-up: «busca en la web posibles soluciones, recicla». Decision: «Solo en la terminal — recomendado», described «Priorizar DNI + PIN temporal y reutilizar el QR en la terminal; quitar del nuevo flujo la posibilidad de fichar mediante el enlace del celular.» Implementation is authorized; this entry records the plan only.
  - Baseline HEAD: `417fd21308148f99c47364c734381cb672340b6f`. Existing PHP `kiosk-email-verification`: PASS 13; `kiosk-terminal`: PASS 53. `ui01-markup`: FAIL 20/46; `ui01-interaction`: TypeError, null field `pin` at line 45; these reflect stale old UI contracts.
  - Research/reuse leads: PHPMailer and local `QrCode`, plus existing `KioskAttendance` methods. Known robustness defect: consume before punch. Mobile confirmation currently punches without the terminal.

- **L2 — UI focused evidence:** Browser geometry identified visible `#theme-toggle-btn` at 38px high before its targeted 44px minimum; hidden form buttons had no client rectangles. Synthetic browser checks passed 24/24 including 360/1280px, focus/reset, one POST and no-JS native form validity; PHP markup passed 50/50. See L3 for subsequent verification and remaining gaps.

- **L3 — T1 evidence and open gates (S1–S3):** Parent-observed focused checks passed: `php tests/kiosk-temporary-pin.php` 40/40; `php tests/kiosk-email-verification.php` 13/13; `php tests/kiosk-terminal.php` 53/53; `php tests/ui01-markup.php` 50/50; and `node tests/ui01-interaction.cjs` 24/24 (180 checks total). These assertions are not equivalent to all required proofs. PHP lint on changed files previously passed. UI evidence and limitations are recorded in `docs/evidencias/kiosk-temporary-pin.md`.
  - Independent verification produced no functional verdict: the initial run had zero probes because changes were unstaged; after a staged repair and relaunch, the preparer failed twice validating effective `os.tmpdir`, again with zero probes. The preparation allowance is exhausted; there is no automatic retry. The user may explicitly request new independent verification after infrastructure repair.
  - Native committed-only review against base `e4d66b154e3bbf3d0df773bd26c445167be4a13b` closed approved; acknowledged authority was burned for lineage `review-f94208e3ea525831`. Nonblocking advisories have no correction route: reviewer claim `R2-001` concerns the purpose/readability of the SQLite dummy UPDATE lock at `models/KioskAttendance.php:286`; reviewer claim `R3-qr-race-test-input` says the QR worker hex at `tests/kiosk-temporary-pin.php:17` lacks the required prefix, making the concurrency claim questionable. These are reviewer claims, not established facts; no strong QR race correctness claim is made pending later work.
  - MySQL-specific locks, physical camera and real SMTP remain unverified. The full suite was deliberately not run: `tests/concurrency.php` uses administrative MySQL and creates/deletes a database; `tests/browser.cjs` uses local Apache. No product failure was observed.
  - Implementation checkpoint `33a2c32` is not completion. T1 remains `in_progress`, blocked and incomplete because independent proof is unavailable.
