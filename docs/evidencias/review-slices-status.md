# Cierre de cortes — estado parcial

Usuario: «continua». Evidencia fresca comunicada por el padre; no reejecutada en este cierre.

## Cortes comprometidos y revisión nativa

- Reapertura anual: `575909351fb4ca939b86caf3d029f2d476773b02`, diff 98, aprobada, acuse `review-9ce2e16df6995f13`.
- Visual anual: `8319a85e82eadb6e6abe18beca2e2eacb83bbf43`, diff 311, aprobada, acuse `review-5f0ad7a038a2edcb`.
- Cuentas: `42a5917398e0829da442cf0074dca5da094f3343`, diff 462, aprobada, acuse `review-ed167ab90d32316e`.
- Calendario: `9f3338281f4cca7edd6c7686439a5b3424d98a9d`, diff 199, aprobada, acuse `review-13a01e171696bd79`.
- Infantes: el corte inicial `ea9a6e27408c04a0519089d8242b86f0b1742bef`, diff 247, no fue aprobado. El sucesor `review-34e716f2f92819fa` revisó el candidato comprometido congelado `sha256:362bfe484081e55391681956688031b40ad576ed99b67f3d63ad912a61b89f9a`, rango desde `9f3338281f4cca7edd6c7686439a5b3424d98a9d` hasta `8e3f86d`; aprobado con acuse y autoridad consumida, revisión `28f4e2e3eec4d534ba739c902d9ab930e5c684b1f4970d35ca36ce00a1058a03`.

## Seguimientos posteriores (nuevas unidades)

Resultados atribuidos al padre; no alteran las aprobaciones históricas anteriores ni sustituyen al verificador independiente original, indisponible sin reintento.

| Seguimiento | Commit y resultado acotado |
|---|---|
| Infantes F1 | `4f44e32`, aprobada `81d70679121163a3`. |
| Calendario F2 | `4f96ee4`, 24 checks y tres temas; revisión indisponible, consentimiento sin autoridad y sin reintento automático. |
| Credenciales F3 | `f56279a`, aprobada `aad247e4e90069e6`. |
| Portabilidad y anual F4 | `fd01106`: cuatro escenarios/cuatro runners; `98b72f8`: aprobada `4d57a3333a966609`, 12 base, 8 semánticos y 4 modales. |
| Migración F5 | `49c2553`, runner aprobado `da6191d220b87889`; ejecución parcial: 003 duplicada y 004–035 NOTRUN, no cadena completa. [Detalle](mysql-migrations-disposable.md). |
| Fixture urgente | `4152be5`, 31 PASS, incluida evidencia JSON existente. |

Avisos informativos persistidos: anual `denseassert`, `emptyclass`, `optionalstatecrash`; migración `R3-001` (BLOCK frente a NOTRUN). No autorizan corrección ni ciclo nuevo automático.

## Parada y límites

Histórico: el linaje de infantes `review-8dfa2e51f53eb7dc` quedó `escalated`, causa `unknown_causality`, hallazgo `R3-director-role-rejected`, terminal `native_stop_required`. Esa parada se conserva como historia, no como bloqueo vigente: la recuperación nativa fue autorizada por `naila.lesiw` con el motivo exacto «Autorizo la recuperación del linaje review-8dfa2e51f53eb7dc para finalizar la validación de baja lógica individual de infantes y control de rol Directora.» y produjo el sucesor aprobado indicado arriba. No realizar operaciones de ciclo de vida en esta actualización documental.

Observaciones no bloqueantes, sin corrección ofrecida y sin permiso para corregir ahora:

- `R2-duplicated-reason-validation`, `models/InfantBatch.php:32-35`: «La validación del motivo para operaciones individuales está duplicada inmediatamente después de la validación general de `baja`/`reactivar`. Esto obliga a mantener dos copias de las mismas reglas de codificación, longitud y caracteres de control, y dificulta distinguir qué validación aplica realmente a cada flujo.»
- `R3-prg-filter-navigation`, `views/infants/index.php:424-425`: «El flujo JavaScript intercepta el POST del lote y, ante un redirect 303, ejecuta `window.location.reload()` en lugar de navegar a la URL indicada por `Location`. Por tanto, los filtros enviados mediante `return_filters` no se aplican en el navegador: el usuario vuelve a la URL actual, no a la lista con los filtros preservados.»

El verificador independiente está indisponible y no se reintenta; la aprobación nativa no lo sustituye. Incidentes productivos, integración end-to-end y concurrencia MySQL no verificados. No declarar ninguna tarea global terminada.

## Evidencia fresca informada

- Anual: 9/31/55/46; visual 6 y 12 combinaciones base más 4 aperturas de modal; sesión de rol 32, UI 20, asistencia 3.
- Cuentas: 12/8, HTTP 6, edición 57, actor 43, auto-restablecimiento 142, recuperación 145 y UI en navegador.
- Calendario: 18 y navegador en 3 temas. Infantes: HTTP 46, batch 63, archival 4, modal 5, urgente 31.
- Lint de todos los PHP preparados: exit 0. Estas cifras son reportadas por el padre, no verificación independiente.

## Pendientes y entrega

- Anual: revisar el alcance amplio de `main` y la dependencia del navegador Windows; causa del incidente real sigue desconocida.
- Cuentas: revisar límites de sufijos y posible problema de carga del helper.
- Calendario: revisar duplicación de elegibilidad y disponibilidad malformada.
- Fuente comprometida salvo los cuatro archivos urgentes originales y documentos de seguimiento/evidencia; `docs/GUION_VIDEO_DEFENSA.md` intacto. El padre conserva Git y toda disposición posterior.
