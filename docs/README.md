# Project documentation

> Publicado en `origin/feat/functional-completion` hasta `040ce66`; ver [registro](../odd/tasks/ux-findings-closure.md#log). S8/T12 siguen abiertos, sin certificación integral.

> Auditoría UX S8/T12 abierta: [estado actual y límites](evidencias/ux-current-checkpoint.md), [matriz](evidencias/ux-view-trace.md) y [prioridades](backlog-maestro.md). Último resultado informado: job 48 exit 0 en 57 s, disponibilidad 8/8 y matrícula 10/10; no es aceptación integral. Revisión visual PDF pendiente.

> Guías actuales de [fichaje](manual-usuario.md) y [correo](email-integration.md); [evidencia y límites](evidencias/kiosk-temporary-pin.md).

`project-specification.md` is the versioned snapshot of the original `../Documentacion en Proceso S.I.G.E.L. .md` (relative to the repository's parent directory). The original was preserved, not moved. Snapshot equality was checked before its first commit.

This captures project documentation in the same Git history as the application without initializing a repository over the Laragon web root or including unrelated files. When updating the original, synchronize this snapshot in the corresponding work unit; do not silently let the two copies diverge.

Use [`backlog-maestro.md`](backlog-maestro.md) as the only current agenda: status, priorities, deferred work, next steps and operational handoff. Keep implementation, local verification, deployment and institutional acceptance distinct; do not overwrite the original baseline as routine progress bookkeeping.

Current verified application scope, architecture and runnable commands are in `../README.md`. Detailed quality assurance methodology, consolidated suite inventory (48 suites in `tests/run-all.php` plus `PHPUnit 11.5.58` with `Xdebug 3.5.3` coverage) and historical test records are documented in [`testing/metodologia.md`](testing/metodologia.md), [`testing/inventario.md`](testing/inventario.md) and [`testing/plan-pruebas.md`](testing/plan-pruebas.md). Detailed execution evidence and known review-integration incidents are in `../odd/tasks/`.
