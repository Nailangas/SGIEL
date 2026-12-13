# Attachment upload improvements

Plan the attachment half only; cleanup verification remains separate in `odd/tasks/payment-records.md`. This bootstrap does not execute or implement source changes.
Source implementation is authorized after bootstrap, subject to separately scoped units, verification and review.

## Specs

- **S1:** «intenta solucionar esa verificacion, y aplica los cambios sobre adjuntar imagenes, ademas de buscar en internet como solucionar todo» — this feature covers only attaching images; verification cleanup is separate.
- **S2:** «Mejorar carga y seguridad (recomendado)» — «Probar y corregir permisos, límites, validación, vista previa y carga móvil; conservar originales en la base de datos.»
- **S3 — Existing contract to preserve:** EvidenceUpload accepts PDF, JPEG and PNG up to 5 MiB, at most 10 per owner; original payloads are immutable in the database. Preserve existing policy and tests, including authorized Directora administrative access; do not replace it with SuperAdmin-only access or widen roles. Shared validation has no explicit pixel limits; resource exhaustion is a hypothesis, not a confirmed exploit.
- **S4 — Boundaries:** No OCR, external AI, replacement or deletion of originals, storage migration, or role-policy widening. Insurance lacks pre-upload preview and size feedback; reports already have a gallery and EXIF handling, so do not duplicate them.
- **S5 — Technical rationale, not additional human requirements:** Consult the researched [OWASP File Upload Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html), [MDN file input](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/input/file), and [MDN Using files from web applications](https://developer.mozilla.org/en-US/docs/Web/API/File_API/Using_files_from_web_applications). No pixel threshold is specified: a future implementation may choose and document a bound only with a justified memory budget and tests.

## Tasks

- **T1 — Shared validation and security** · S1–S5 · Partial; shared image resource limits implemented, independent review pending. Test first and improve shared validation, permissions and resource handling while preserving the existing formats, byte and owner limits, immutable originals and authorization policy. If a pixel bound is warranted, justify its memory budget, test and document the chosen bound; do not present the hypothesis as a proven exploit. Update relevant existing documentation in `docs/relevamiento-requisitos.md` and `docs/testing/plan-pruebas.md`, not new overview docs. Use existing protected-evidence and report-attachment tests where applicable. Risk 2 for security, risk 3 for shared validator; backend changes require a separate commit and independent/native review owned by the parent.
- **T2 — Insurance and mobile preview** · S1, S2, S4–S5 · Pending. Add insurance pre-upload preview and size feedback, and improve mobile selection/upload with isolated browser tests, preserving server validation and originals. Exercise accessible feedback and rejection behavior; retain report gallery and EXIF behavior without duplication. Parent scopes review and verification separately.
- **T3 — Public HTTP parity and evidence** · S1–S4 · Pending. Verify through public HTTP fixtures using their own isolated SQLite state: authorized and denied roles, accepted formats and limits, rejection without stored-data/counter changes, and preservation of original payloads. Compare insurance and report behavior where contracts are shared; record observed evidence and limitations without claiming deployment or native-database proof. Parent owns independent verification and review.

## Log

- Original request: «intenta solucionar esa verificacion, y aplica los cambios sobre adjuntar imagenes, ademas de buscar en internet como solucionar todo».
- Decision: «Mejorar carga y seguridad (recomendado)» — «Probar y corregir permisos, límites, validación, vista previa y carga móvil; conservar originales en la base de datos.»
- Planning bootstrap only; no runtime tests, source writes, database or service operations are authorized in this unit. Existing research links are rationale, not a claim of new browsing.
