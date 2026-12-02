# Synthetic person completion — planner evidence

T1 remains partial: the operator is read-only, and apply, transactional recovery and independent verification remain future work. The fixture-only `--plan-details` exposes proposed values; the default output exposes aggregate counts and a digest only. Do not use fixture details with real data. Clinical proposals are synthetic demonstrations, not medical advice or an official vaccination calendar. Proposed pending vaccines reference planned medical records symbolically, and no allergies are inferred. No live write is authorized.

Validation uses `php tests/synthetic-person-completion.php`, PHP lint on the three PHP files, and `php bin/complete-synthetic-person-data.php --help`. Fixture tests create their own temporary SQLite database; no production database is used.
