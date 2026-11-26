# Corte de consolidación UX

Corte documental S3/S4, **parcial; no aceptación final**. No se ejecutaron pruebas en esta consolidación. Índice y matriz histórica: [ux-session-reconciliation.md](ux-session-reconciliation.md), [ux-view-trace.md](ux-view-trace.md). La evidencia citada distingue fuente, render, HTTP sintético, binario y navegador; ninguna los hace equivalentes.

## Base y estado de unidades

HEAD local `cf06bcd`; no es un árbol limpio. Slices ya confirmados: `e837b50` T5 inventario, `1f56c59` T1 PDF HTML, `aee3162` T2 teclado, `8a69e62` selección T6, `27a6c10` dashboard T7 y `cf06bcd` borrador de ausencias T7. Los documentos y pruebas no rastreados también son evidencia pendiente de revisión/selección, no parte oculta de esa base.

| Unidad | Estado y evidencia concreta |
|---|---|
| T1 | done_render_scoped: 15/15 render; PDF binario separado en T10. |
| T2 | done_keyboard_scoped: 10/10 teclado y 3/3 preservación; zoom CSS no es zoom nativo. |
| T3 | bloqueada, ciclo de corrección agotado; `public/sgiel-ui.js` modificado, **sin certificar**. GREEN 14/14 no resuelve PRESERVE: 1/10 falló, nueve snapshots dinámicos iguales pero sin salida correcta significativa demostrada. La apertura pierde transición y puede borrar su valor inline previo. Sin autoridad de rollback; no incluir ese archivo en el commit documental. [Evidencia](modal-focus-contract.md). |
| T4 | partial_consolidated_pending_other_units: este corte no cierra dependencias ni sustituye spot-check o aceptación. |
| T5 | done_static_verified: 55/55 trazas, muestra independiente de 8 familias solo en fuente; no 55 vistas aceptadas visualmente. |
| T6 | parcial; CU-18 exige apellido de tutor, requisito canónico confirmado, no función opcional nueva. Contrato 17/17 y verifier independiente MET; los tres archivos de fuente `controllers/InfantController.php`, `models/InfantRegistry.php`, `views/infants/index.php` siguen sin commit. Revisión nativa Risk 3 no disponible por guard ODD preexistente, **no aprobación ni entrega**. No incluir esa fuente en el commit documental sin disposición aprobada del parent. [Evidencia](infant-tutor-surname-contract.md). |
| T7 | parcial: dashboard 43/43 y diferencial 4/4; ausencias HTTP 15/15, ambos con spot parent. |
| T8 | falló una ejecución: exit 1, 989 comprobaciones, 9 fallos; sin corrección ni repetición. [Mediciones](responsive-view-matrix.md). |
| T9 | guard_verified_independent_native_unavailable para la guardia de comedor; T9 global sigue parcial. Verifier independiente `mwww94p3` MET: 16 comprobaciones pertinentes sin fallos frente a 17 PASS del writer; navegación 24/24, preview 3/3, UI 20/20, asistencia 16/16 y raciones 6/6. Auxiliar real denegada en GET/PDF/emisión; Directora real permitida y cálculo global interno de asistencia preservado. Revisión nativa alta no evaluable por `odd` preexistente no rastreado de contenido desconocido: sin aprobación ni candidato nativo. La corrección de seguridad nueva no está entregada: `config/routes.php`, `controllers/AttendanceController.php` y `views/layout/nav.php` siguen sin commit. Preview y markup asignaciones 83/83 no prueban interacción ni persistencia integral. |
| T10 | falló una ejecución: exit 1, 51 comprobaciones, 4 fallos compuestos de texto comedor; 47 pasaron y hubo avisos `curl_close` deprecated. PDF anual 44/44 y recibo 10/10 informados por parent; auditoría omitida. |
| T11 | parcial: regeneración exit 255 tras tres PASS por columna `texto_final_editado` ausente del fixture, sin reintento; no es defecto de producto demostrado. Apto aislado 22/22. |
| T12 | parcial: parent confirmó privacidad CU28 29/29 y navegación/guardias HTTP 7/7, no todos los controladores ni navegación interactiva. |

## Continuidad y límites

Las sondas independientes de lectura previstas ya se completaron; no se autorizan más intentos de navegador ni se reinician presupuestos o ciclos agotados. T7, T9, T11 y T12 siguen parciales; persisten estados y flujos integrados, selección y navegación interactiva, concurrencia y contadores no observables, auditoría PDF, cron y revisión visual según corresponda. No se simulan como verificados. T8 conserva sus 9 fallos y T10 sus 4 fallos compuestos, sin repetición; T11 conserva el fallo del fixture sin reintento.

T3 y sus dependientes permanecen sin certificar; el parent determina disposición y revisión aplicable. El parent también decide la disposición de la fuente T6 y de la corrección de seguridad T9, sin interpretar indisponibilidad nativa como aprobación. Puede seleccionar por rutas exactas documentación existente para un commit separado; este corte no autoriza ni ejecuta commit. Excluir `public/sgiel-ui.js` y las fuentes T6 y T9 no dispuestas; no incluir indiscriminadamente documentos o pruebas no rastreados ni alterar archivos ajenos.

## Decisiones, requisitos y límites

- Decisión humana genuina de seguridad T7: la vista de cambio de contraseña comunica mínimo 8 caracteres y el servidor acepta no vacía hasta 72; decidir política antes de cambiar validación o mensaje. No bloquea el trabajo independiente anterior.
- Expectativas pendientes no son defectos demostrados ni autorización de implementar funciones nuevas: autocompletado de espera, retiro con hora, presencia actual y selección de servicio alimentario precisan backend o alcance propio; UI-03 móvil y Deep Link conservan su contexto histórico y política por resolver. La ausencia de backend no justifica fingir persistencia.
- Falta aceptación visual de las 55 vistas, MySQL real y concurrencia, ngrok, navegador completo con zoom nativo 200%, impresión/PDF visual y flujos integrados indicados arriba. No se afirma ejecución de cron, despliegue, importación ni backup. Sin datos reales ni configuración privada en este corte.
