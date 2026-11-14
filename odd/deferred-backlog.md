# Deferred work after the MVP skeleton

Purpose: durable local continuity while Engram is unavailable. This is a prioritized backlog, not an assertion that these features are implemented. Source requirements remain in `docs/project-specification.md`; delivery evidence is in `docs/implementation-ledger.md` and `odd/tasks/`.

## Reanudación vigente

La secuencia de abajo es histórica, no un certificado de entrega. Ver [plan de cierre](../docs/plan-de-cierre.md) y [seguimiento de orden y reanudación](tasks/cleanup-and-resume.md). Git comprobado antes de editar: HEAD `99b452991f59201748b8809da7e88efb0d252ee5`, rama `feat/sprint-1-security`, índice/versionados limpios; `odd/scratch/kitchen-b986bb3b23e4/` conservado sin seguimiento.

El padre informa MySQL 8.4.3, base `sgiel`, 25 BASE TABLES, consulta de solo lectura exit 0 y SGIELMySQL Running. No prueba paridad ni módulos completos; 28 tablas/paridad completa quedó contradicho. Sin nueva consulta ni DDL en esta preparación.

Siguiente unidad funcional: [alertas vinculadas por dosis pendiente](tasks/vaccine-pending-alerts.md), S1–S4 pendientes como unidad. Registro/transición de vacunas T36 y sugerencias editables T44 ya tienen evidencia histórica acotada; no rehacerlos ni confundirlos con alertas. Kiosco con token ya tiene implementación acotada T20; offline y recuperación conservan sus límites posteriores del canónico. 72 h es valor inicial configurable, no plazo fijo.

Conservar `SGIEL-review-s45` (13 archivos indexados, cero commits exclusivos según el padre), scratch y candidates; propiedad de `.sgiel-verify.KwvNOd` / `.sgiel-verify.ZRrZai` no verificada. Ninguna limpieza, movimiento o eliminación realizados. Revisión de alergias consumida/burned: no consultar ni repetir; presupuestos agotados intactos. Esta unidad solo prepara documentación, sin cierre funcional ni entrega Git.

## Secuencia histórica del MVP

1. CU-07 registration delivered in09b1931; hash storage and migration verified. Continue with the following slices.
2. CU-08 edit delivered79e4945, including audited DNI correction. CU-09 delivered1a38855: guarded logical deactivation with assignment/shift warnings and explicit confirmation.
3. CU-10/12 minimal availability and room/shift assignment.
4. CU-13/14/15 kiosk entry/exit and unfinished-day resolution; define legacy-PIN transition before implementing authentication.
5. Child/guardian registration, room placement and attendance (CU-18 onward), then minimum health/allergy/dining restrictions.
6. Minimum liquidation/receipt and insurance flows according to actual course acceptance criteria. Re-evaluate order after each working vertical slice; do not build empty endpoints as completed modules.

La sesión histórica informó Dompdf, cron y memoria anual con Ollama. Su declaración de «100% de los Casos de Uso» no está sustentada como estado actual: existen brechas funcionales, scheduler/despliegue no acreditados y pruebas de IA pendientes. Preservar la evidencia acotada sin convertirla en cierre integral.

## Deferred enhancements
- Modo claro / modo oscuro dinámico (toggle UI / prefers-color-scheme): diferido a la etapa de pulido de diseño y accesibilidad post-esqueleto. Actualmente el sistema opera con CSS nativo optimizado en modo claro para máxima velocidad y ahorro de recursos.
- Parametrización avanzada de horarios y límites de turnos: expandir `parametro_sistema` para permitir franjas horarias personalizadas, múltiples turnos configurables y reglas de anticipación dinámicas por rol o temporada (post-esqueleto).

| Item | Resume condition / guard |
| --- | --- |
| PDF engine (e.g. Dompdf) | Install with actual receipt/report templates, resource restrictions and tests; do not write a PDF renderer from scratch. |
| Full-project strict PHPStan coverage | Incremental expansion when touching modules; current maximum level covers the phone service only. |
| Authenticated browser journeys | Synthetic browser fixtures once essential end-to-end flows exist; never real credentials/live mutations. |
| Bulk import / CSV customization | Real operational need and explicit validation/permissions; current CSV is export-only. |
| Password recovery / administrative PIN reset (CU-03) | Define delivery channel and credential lifecycle; no paid service or secrets provisioned implicitly. |
| Automated notifications, scheduled closures and waitlist expiry | Implement after core transitions;72h policy, reliable scheduling and idempotent effects. |
| AI report drafts / Ollama and human approval | After reliable source records and ordinary PDF reporting; no automatic high-impact decisions. |
| UI polish / wider redesign | After usable MVP; retain accessible controls and escaped output now. |
| Production hardening/rate limiting/hosting | Before internet exposure, independently from academic local MVP. |
| Git newline policy for Composer/JS/NEON | Informational LF/CRLF notices are not runtime failures; normalize deliberately, preserve unrelated files. |

## Unresolved items, not silently deferred decisions

- PIN storage widening completed with backup/scratch validation, preserving legacy values. Define reset/transition before kiosk authentication; no legacy fallback inferred.
- Native review nonblocking suggestion R2-duplicate-sql-error-handling at models/PersonnelRegistration.php:44-45: readability cleanup in separate later work; approved review stands.
- Historical first-review authority incident: no supported repair currently offered; do not reset or erase it.
- Engram clean start authorized and completed Core3.7.0; native doctor/save passed. No previous memories recovered and no Windows autostart configured.
- CU08 nonblocking R3-FormValidationStateLoss: invalid edit re-renders stored values instead of submitted draft; preserve draft in a separate future UX improvement.
- Expand CU08 simultaneous-concurrency and role-transition functional probes; current source verification is not an executed race proof.
- University ownership/submission policies: human confirms before any public license/publication. Private project licensing has no software-license fee; third-party licenses remain in force.

## User direction

"continua priorizando las funcionalidad Mvp para ahorrar tokens, deja guardada en alguna parte de tu memoria lo que dejas para programar despues,xuandonterminemos de armar el \"esqueleto\".  Acepto tus sugerencias. si hay, resuelve los Fallos y Advertencia existentes... recuerda: reutilizar herramientas para ahorrar trabajo y tokens,aplicar las funcionalidades de git, tienes la auririzacion de detectar mejoras fuera de la documentacion original base."

"por favor recuercuerda documentar todo lo realizado para luego hacer un versionado de la documentacion original.."
