# Project documentation

`project-specification.md` is the versioned snapshot of the original `../Documentacion en Proceso S.I.G.E.L. .md` (relative to the repository's parent directory). The original was preserved, not moved. Snapshot equality was checked before its first commit.

This captures project documentation in the same Git history as the application without initializing a repository over the Laragon web root or including unrelated files. When updating the original, synchronize this snapshot in the corresponding work unit; do not silently let the two copies diverge.

Use [`backlog-maestro.md`](backlog-maestro.md) as the only current agenda: status, priorities, deferred work, next steps and operational handoff. [`implementation-ledger.md`](implementation-ledger.md) preserves historical deliveries, commits and differences from the baseline, not a competing TODO list. Keep implementation, local verification, deployment and institutional acceptance distinct; do not overwrite the original baseline as routine progress bookkeeping.

Current verified application scope, architecture and runnable commands are in `../README.md`. Detailed quality assurance evidence and 100% test pass verification (25 suites, 0 failures) are documented in [`testing/plan-pruebas.md`](testing/plan-pruebas.md). Detailed execution evidence and known review-integration incidents are in `../odd/tasks/`.
