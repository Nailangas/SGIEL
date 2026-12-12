# Read-only child calendar comparison

Run `php bin/child-calendar-compare.php --read-only` to compare the configured child calendar with the provisional fixture manifest. `--help` works offline. This diagnostic only selects calendar fields; it does not apply, overwrite, or change the schema. It reports aggregate counts, never row values. A successful comparison does not approve or apply the provisional calendar.

The semantic fields are status, label, source, provisional flag and start/end time. Equivalent boolean and zero-second time representations are normalized; NULL remains distinct. `matched`, `differing` and `missing` count expected keys, `extra` counts unexpected keys, and `duplicate` counts additional actual rows beyond the first per key. Actual duplicate keys are excluded from matched/differing; inspect duplicates before interpreting totals. Duplicate expected (date, activity) keys are rejected with `InvalidArgumentException('invalid_expected_calendar')` before any database query.

Add `--details` after `--read-only` for fixed, allowlisted aggregate keys. Field counts overlap: one differing row can increment several fields. `operational` includes any status, time or provisional difference; `label_source_only` excludes those. Activity counts cover differing keys, while transitions count status differences from expected to actual. Unknown enum values are grouped as `other`; duplicate actual keys are excluded from details.

## Observed evidence

- Parent preflight: 636 manifest rows and 636 overlapping keys; overlap alone is not semantic equality.
- One authorized live comparison: exit 0, stdout `{"status":"success","comparison":{"matched":546,"differing":90,"missing":0,"extra":0,"duplicate":0}}`; stderr empty.
- One authorized detailed live comparison, exit 0, stderr empty: `{"status":"success","comparison":{"matched":546,"differing":90,"missing":0,"extra":0,"duplicate":0,"details":{"fields":{"status":90,"label":90,"source":90,"provisional":0,"start_time":90,"end_time":90},"categories":{"label_source_only":0,"operational":90},"activities":{"school":90,"daycare":0,"workshop":0,"other":0},"status_transitions":{"open":{"open":0,"closed":0,"pending":0,"other":0},"closed":{"open":0,"closed":0,"pending":0,"other":0},"pending":{"open":90,"closed":0,"pending":0,"other":0},"other":{"open":0,"closed":0,"pending":0,"other":0}}}}}`.
- All 90 differing keys are school entries expected pending but actually open; each also differs in label, source and both times. This establishes the type of difference, not who made it or whether it should be overwritten.
- Isolated comparison tests: `php tests/child-calendar-comparison.php` passed 33 checks, including duplicate expected rows rejected before a query. Existing application and protection gates remain in force.
