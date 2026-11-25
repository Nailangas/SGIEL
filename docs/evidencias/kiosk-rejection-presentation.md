# Navigable punch rejection

Browser punch errors retain their HTTP status and show a return link to the kiosk. Non-HTML responses retain their existing body and status. Terminal setup errors keep their existing navigation.

## Daily rule

`KioskAttendance::recordPunch` authenticates the volunteer, uses the Buenos Aires date and selects the latest jornada for that volunteer and date. `Cerrada`, `Regularizada` and `Anulada` reject another punch with “Su jornada ya está cerrada.”; `Abierta` closes only with a later time, and `Inconclusa` requires review. No jornada creates an entry. Rejections roll back. There is no multi-segment setting or reopening in this change.

The declared schema defines the jornada state enum and decimal hours, and the liquidation snapshot has unique jornada membership (`database/schema.sql`). This presentation change does not alter either model or schema. SQLite fixtures do not establish MySQL trigger or constraint behavior; no native MySQL test was run.

The focused fixture checks the public weekly preview before and after a rejected third punch, including a synthetic paid membership and full stored-state snapshot. It compares standalone status renders byte-for-byte against the pre-task view reconstructed by removing the task's link conditional. Authenticated-layout rendering is not covered by that differential.

## Safe demonstration

Use an isolated synthetic fixture, never a real volunteer or production records. Run `php tests/kiosk-rejection-presentation.php`: it controls the clock and creates a fictional identity in SQLite memory, records entry and exit, and checks the rejected third punch. Use distinct fictional identities for independent daily scenarios; changing a real record to repeat a test risks attendance and liquidation integrity.
