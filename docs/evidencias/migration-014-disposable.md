# Migration 014 disposable fixture

Runtime: **bounded PASS**, parent-owned isolated job 33 exited 0 in six seconds. `PRE_DDL_REJECTION`, `FIRST_APPLICATION`, `BOUNDARIES_AND_REJECTIONS`, and `WHOLE_REPEAT_REJECTION` all reported `ok`; owned identity, process stop and cleanup were confirmed. Independent static verification was MET with no static defects. No behavioral RED is claimed.

The fixture uses the fixed authentic historical schema blob at `22a1043` and the original 014 blob, with synthetic foreign-key dependencies; it does not replay 001–013 or demonstrate full-chain integration. The historical schema has the legacy three-value severity enum and no `activa` column.

The bounded checks cover pre-DDL variant-column rejection without data or metadata changes, successful reconciliation and legacy-row preservation, enforced active-value boundaries, and whole-file repeat rejection while the migration’s retained routine exists. The fixture cleans up its own routine only after the repeat check; the original whole migration is not repeatable while that routine remains. This does not verify production backup or recovery; environmental risk item 5 applies. S6, migrations 015–035 and full-chain integration remain pending.
