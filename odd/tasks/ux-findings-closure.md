# Plan propuesto: cierre UX y reconciliación de vistas

Índice de evidencia: `docs/evidencias/ux-session-reconciliation.md`. No transferir cierres de otras raíces sin coincidencia actual.

IMPLEMENTATIONAUTHORIZED — ejecución autorizada en orden, sin pedir permiso por cada paso; la delimitación técnica y verificaciones siguen a cargo del parent. Varias unidades independientes ya avanzaron; T4 permanece parcial por dependencias y límites de prueba. Ninguna autorización del plan habilita importación, despliegue, backup ni acceso a base real bloqueados o excluidos.

## Specs

S1. Solicitud humana exacta: 'arma un plan de trabajo para resolver todos esos detalles.para ir cerrando. luego revisa que otraa sesiones quesaron abiertas'

S2. Audit baseline (evidencia de auditoría anterior, no solicitud humana nueva), en HEAD `bc786db`:
- PDF de personal: `estado='0'` se muestra erróneamente como Activos por `!empty('0')`, `views/personnel/pdf_list.php:169-170`.
- El resumen PDF omite filtros aplicados DNI, nombre, turno y día.
- Historial de edición de seguros: el contenedor con overflow carece de foco y etiqueta accesible.
- Modal global: el código no contiene el foco; es una preocupación de fuente aún sin reproducción en navegador.

S3. Solicitud humana exacta: 'añade al plan de trabajo las actividades de las sesionones que quedaron abierts.. obviamente todoa debes revisar ya fueron resueltas o quedaeon a mesio hacer. habia una sesion que estaba auditando las vistas, lo responsive, que todo lo planeado escrito esté plasmado que se vea'

S4. Solicitud humana exacta: 'bien. has una ultima revision de todas las sesiones anteriores para sumarlos al plan de trabajo. y procede a empezar de forma directa, en orden y sin pausas'

S5. Decisión humana explícita: 'Exigir al menos 8 caracteres' — 'Hacer cumplir en servidor el mínimo que ya comunica la pantalla, conservando el máximo de 72 bytes y las demás comprobaciones.'

## Tasks

| Unidad | Specs | Ruta | Estado | Commit |
|---|---|---|---|---|
| T1 PDF: estado y resumen completo | S1, S2 | writer + parent spot-check | done_render_scoped — evidencia en `docs/evidencias/personnel-pdf-filter-contract.md`; binario pendiente T10 | 1f56c59 |
| T2 Historial de seguros accesible | S1, S2 | writer + parent spot-check | done_keyboard_scoped — evidencia `docs/evidencias/insurance-history-keyboard-contract.md`; zoom nativo pendiente T8 | aee3162 |
| T3 Foco en modal global | S1, S2 | writer + verifier independiente; Risk 3 | blocked_exhausted — PRESERVE 9/10, regresión de transición y revisión pendientes; sin reiniciar ciclo, ver `docs/evidencias/modal-focus-contract.md` | pending |
| T4 Integración final y evidencia | S1, S2, S3, S4 | writer + verifier; parent spot-check | partial_consolidated_pending_other_units — corte no final en `docs/evidencias/ux-current-checkpoint.md` | pending |
| T5 Inventario y trazabilidad | S3, S4 | writer + verifier | done_static_verified — evidencia independiente del parent `mwwsq64v-15-tygu`: 55/55, sin duplicados, faltantes ni pendientes; muestra de 8 familias concordante, solo fuente | e837b50 |
| T6 Fichas y selección de registros | S3, S4 | writer + verifier | surname_contract_verified_native_unavailable — filtro CU-18 verificado independientemente, revisión nativa ítem 3 Risk 3 no disponible y sin entrega; T6 sigue parcial, modal pendiente T3 y otros flujos pendientes. Evidencia `docs/evidencias/person-dossiers-current-contract.md` | pending |
| T7 Estados y acciones | S3, S5 | writer + verifier | partial — dashboard y ausencias acotados; S5 implementado localmente pero prueba independiente fallida y fuente sin certificar, demás estados pendientes | dashboard 27a6c10; ausencias cf06bcd; contraseña pending |
| T8 Responsive y accesibilidad transversal | S3 | writer + verifier independiente si Risk 3 | failed_one_run — exit 1, 989 controles y 9 fallos; diagnóstico adicional solo lectura, `docs/evidencias/responsive-view-matrix.md` | pending |
| T9 Asistencia, asignaciones y comedor | S3 | writer + verifier; Risk 2 privacidad | guard_verified_independent_native_unavailable — guardia de comedor verificada independientemente, revisión nativa ítem 2 no disponible y corrección no entregada; T9 global parcial, persistencia y selección interactiva pendientes | pending |
| T10 PDF y impresión: binarios | S3 | writer + verifier | failed_one_run — exit 1, contrato 47/51, texto comedor sin acreditar y avisos deprecated; parent informó PDF anual 44/44 y recibo 10/10, auditoría omitida y revisión visual pendiente; `docs/evidencias/pdf-binary-current-contract.md` | pending |
| T11 Memoria anual, alertas y seguros | S3, S4 | writer + verifier | partial — aptos aislados 22/22; regeneración fallida una vez por fixture sin reintento; estados reales de memoria anual, botones, cron real, integración y roles, versiones/modal y spot parent pendientes | pending |
| T12 Roles, navegación y privacidad | S3 | writer + verifier; Risk 2 privacidad | partial — CU28 29/29 y guardias HTTP/navegación 7/7 confirmados por parent; controladores de negocio y navegación interactiva pendientes, modal compartido bloqueado por T3; sin reescritura global de políticas | pending |

## Criterios por unidad

### T1 — PDF de personal, una sola unidad de comportamiento

- Corregir juntos la etiqueta de estado y la integridad del resumen, sin alterar la selección de registros.
- Comprobar `estado='0'` → Inactivos, `estado='1'` → Activos y ausencia/default → comportamiento activo vigente.
- Mostrar fielmente todos los filtros efectivamente aplicados: rol, estado, DNI, nombre, turno y día.
- Para filtros omitidos, reflejar únicamente el default real o ausencia, sin inventar filtros activos.
- Comprobar combinaciones y caracteres especiales: salida escapada y sin interpretación como marcado.
- Contrastar resumen y resultados públicos; preservar formato, orden, permisos y comportamiento existente.
- Distinguir prueba del HTML renderizado de prueba del PDF binario generado: una no demuestra la otra.
- Confirmar texto del resumen en el PDF generado si existe herramienta autorizada; si no, registrar prueba pendiente.
- Superficies futuras candidatas: `views/personnel/pdf_list.php`, `tests/personnel-pdf-filter-contract.php` y documentación de evidencia nueva.
- Si la ruta real exige otros archivos, solicitar autorización explícita antes de ampliar alcance.

### T2 — Historial de seguros y teclado

- Antes de afirmar el problema o su cierre, reproducir con navegador real y datos sintéticos.
- En 320, 768 y 1440 px, recorrer con Tab; documentar foco visible y nombre accesible del área de historial.
- Donde haya desbordamiento, con foco en el contenedor comprobar ArrowRight y desplazamiento horizontal real.
- Comprobar acceso por teclado a botones y controles posteriores, sin trampa de foco.
- Repetir la comprobación a zoom 200%; registrar viewport, zoom, navegador y resultados observados.
- Identificar si foco y etiqueta proceden del comportamiento nativo o de atributos/CSS; no confundir estilo con nombre accesible.
- Añadir indicación de uso por teclado cuando corresponda, asociada al área y verificable públicamente.
- Preservar lectura de versiones y edición/renovación previas; no modificar datos reales.
- Si no hay navegador disponible: marcar no realizado, no instalar y no declarar cierre.
- Superficies futuras candidatas: `views/insurance/edit.php`, `tests/insurance-history-keyboard-contract.cjs` y evidencia nueva.

### T3 — Modal global compartido

- Risk 3: cambio compartido; requiere verifier independiente y revisión nativa RDD si corresponde, con consentimiento humano cuando sea debido.
- La continuidad S4 autoriza implementación secuencial; no sustituye aprobación nativa ni consentimiento de revisión cuando corresponda.
- Antes de corregir, reproducir en navegador el escape de foco observado en fuente; registrar si no se reproduce.
- Al abrir, verificar foco inicial dentro del diálogo y nombre/semántica accesibles conservados.
- Tab desde el último control vuelve al primero; Shift+Tab desde el primero vuelve al último.
- Controles ocultos, deshabilitados o retirados no deben recibir foco; manejar ausencia de controles enfocables.
- Recalcular controles ante contenido dinámico y comprobar foco sin escape tras los cambios.
- Escape cierra y devuelve foco al disparador disponible; comprobar cierre mediante botón y reapertura.
- Ejercitar consumidores reales de terminal, PDF e historial donde utilicen el modal compartido.
- Preservar acciones y roles existentes, permisos, CSRF y demás límites de seguridad; sin regresiones.
- Comparar consumidores compartidos contra la base con entradas afectadas, salida y conducta pública equivalentes salvo el cambio pedido.
- Superficies futuras candidatas: `public/sgiel-ui.js`, `views/layout/modal.php`, `tests/global-modal-focus-contract.cjs` y evidencia nueva.
- Si un consumidor requiere cambios adicionales, elevar sus rutas exactas antes de editarlas.

### T4 — Integración y evidencia

- Depende de T1–T3 y T5–T12; integrar resultados, pendientes y límites en `docs/evidencias/ux-findings-closure.md` propuesto.
- Registrar comandos, salidas, entorno y cobertura real; distinguir render, binario y navegador efectivo.
- No registrar datos personales, secretos, identificadores de usuarios ni artefactos sensibles.
- Repetir comprobaciones funcionales públicas de los flujos afectados y solicitar spot-check del parent.
- Una unidad solo cierra con comprobaciones funcionales observables y spot-check del parent; documentar faltantes.
- El parent reconcilia el alcance de sesiones accesibles; no registrar nombres ni IDs de pares aquí.

### T5–T12 — Unidades de reconciliación

- **T5:** Las 55 plantillas tienen traza estática en `docs/evidencias/ux-view-trace.md`; la muestra independiente del parent verificó 8 familias solo en fuente. Referencias específicas no localizadas quedan identificadas para triage, no bloquean por sí solas el inventario estático. T6–T12 conservan cotejos funcionales, visuales y de permisos; nombres de archivos no son inspección sustantiva.
- **T6:** Contrastar fichas de personal, infantes y tutores con datos guardados y visibles; selección de registros, no solo desplegables, teclado y alternativas mediante acciones GET existentes, sin inventar operaciones masivas. Cuatro contratos sintéticos pasaron (47/47, 33/33, 60/60, 70/70), edición infantes spot parent 60/60 y selección navegador aislada 29/29 tanto writer como parent, commit `8a69e62`; son contratos acotados, no cierre integral. Filtro CU-18 por apellido de tutor implementado y verificado independientemente; revisión nativa no disponible, sin aprobación ni entrega. Evidencia `docs/evidencias/infant-tutor-surname-contract.md`. Permanecen en T6 datos visibles, edad/estado, espera, matrícula y baja individual/lote; estados y acciones transversales se cotejan en T7, responsive/teclado en T8 y permisos/navegación por rol en T12. Flujos dependientes del modal esperan T3. Resto de flujos y verifier siguen pendientes. T3 no certificado bloquea pruebas dependientes del modal; PRESERVE 9/10 y transición requieren resolución separada sin reiniciar presupuesto agotado. Detalle y prueba finita pendiente: `docs/evidencias/person-dossiers-current-contract.md`.
- **T7:** Borrador de ausencias tras rechazo `done_http_scoped_parent`: contrato HTTP sintético 15/15 observado por parent; commit `cf06bcd`; no cierra T7. Evidencia `docs/evidencias/absence-draft-contract.md`. Unidad acotada de presentación dashboard `renderverified_parent`: parent observó contrato 43/43, comparación con base 4/4 y ambos lint PHP aprobados; commit `27a6c10`. Evaluación nativa previamente no disponible no equivale a aprobación. No cierra T7. Evidencia `docs/evidencias/dashboard-presentation-contract.md`. Revisar estados y acciones de autenticación, settings, disponibilidad, ausencias y tutores; ubicación superior donde corresponda sin promover acciones destructivas a ciegas. Comprobar guardado, error, carga y aviso de cambios sin guardar solo donde exista esa función. Cambio de contraseña S5 implementado en alcance local pero no certificado: unidad BLOCKED por prueba independiente faltante; contrato writer diagnóstico 28/28 no resuelve ejecución independiente 22/23 cuya preparación aislada falló, discrepancia sin causa establecida. Corrección agrupada agotada, sin más comprobaciones funcionales ni reintentos. Parent evaluó ítem 2 alto/no evaluable por `odd` preexistente no rastreado: UNKNOWN no es aprobación, sin candidato nativo; revisión Risk 2 pendiente. `controllers/AuthController.php`, `views/auth/change_password.php` y `tests/password-minimum-contract.php` siguen sin commit ni entrega. Writer 17/17 → 23/23; verifier independiente 22/23 falló login largo y preparación de aislamiento; diagnóstico de lectura no confirmó prefijo bcrypt. La corrección agrupada e instrumentación individual dieron writer 28/28, sin explicar la discrepancia. No repetir preparación ni enviar tercer verifier. No cierra T7. Evidencia `docs/evidencias/password-minimum-contract.md`. Los demás estados sin revisar permanecen pendientes, sin bloquear T8 independiente.
- **T8:** Matriz transversal para todas las familias: 320, 768 y 1440 px, zoom 200%, texto largo, tablas, botones y teclado; distinguir zoom nativo de CSS. No repetir ciclos históricos agotados sin hipótesis nueva y presupuesto autorizado. Diagnóstico previo: 9 fallos, sin corrección ni reintento en esta unidad. CSS compartido, si cambia, es Risk 3; T2 y T3 conservan sus temas específicos.
- **T9:** Asistencia, asignaciones y cocina: sala, turno, sin registrar, feedback y privacidad; no inventar asignaciones ni filtrar estadísticas globales a roles no autorizados. Risk 2. Fuente, cinco contratos aislados 16/16, 32/32, 20/20, 31/31 y 6/6 y contrato HTTP sintético integrado de preview 3/3 documentados en `docs/evidencias/attendance-kitchen-role-contract.md`; no prueban cobertura completa de asignación, contadores no observables ni todas las vistas. Parent confirmó preview integrada 3/3; render aislado existente de asignaciones 83/83, sin Directora ni ambos turnos, ni interacción o guardado. Pendientes concretos: valores y etiquetas de opciones, controlador y persistencia positiva con historial de custodia, asistencia multisalitas y cambio de turno, concurrencia y contadores no observables, selección y teclado en navegador. Son pruebas faltantes, no defectos demostrados; cotejar además la política de comedor para auxiliar real descrita en evidencia. Reproducción aislada nueva con auxiliar activa real (sin preview): comedor GET y PDF entregan total global sintético 2, PDF desglosa dos salas, emisión redirige y cambia orden/auditoría; contrato de denegación falla 4 comprobaciones. Política comunicada: auxiliar sin conteos globales, preservando cálculo interno. Guardia posterior de Directora activa y contrato sintético 17/17 con preservación 3/3, 20/20, 16/16 y 6/6; detalle y límites en `docs/evidencias/auxiliary-kitchen-access-contract.md`. Comparación diferencial de navegación: primera ejecución 8/24 por comparación estricta de espacios; tras corrección acotada del comparador, 24/24 y resto HTML exacto fuera del espacio y anchor de comedor. Evidencia y límites en `docs/evidencias/attendance-kitchen-role-contract.md`. Guardia `guard_verified_independent_native_unavailable`: verifier `mwww94p3` MET, 16 comprobaciones de política sin fallos frente a 17 PASS del writer; navegación 24/24, preview 3/3, UI 20/20, asistencia 16/16 y raciones 6/6. Parent evaluó revisión nativa alta/no evaluable por `odd` preexistente no rastreado; desconocido no es aprobación y no se emitió candidato nativo. `config/routes.php`, `controllers/AttendanceController.php` y `views/layout/nav.php` siguen sin commit ni entrega. No implica cierre UX ni altera bloqueos T3/T6/T8.
- **T10:** Comprobar procedencia y contenido del PDF binario/impresión en cinco familias, separando HTML de binario; no inventar hashes. T1 es dueño de la corrección de filtros y etiqueta de personal.
- **T11:** Fuente y contratos aislados de memoria, omisión y versiones en `docs/evidencias/annual-alerts-insurance-contract.md`; generación con stub inició con tres PASS pero falló al regenerar por columna ausente en fixture, sin reintento. Aptos vencidos: contrato aislado 22/22 con SQLite en memoria, render HTML sintético y roles de controlador; no acredita cron real ni sesión HTTP. Pendientes resolución autorizada del fixture, flujos integrados y roles, modal/versiones tras T3, zoom nativo T8 y spot-check parent; no crear políticas nuevas. T2 es dueño del teclado de historial de seguros.
- **T12:** Fuente de rutas, middleware, preview y navegación y CU28 aislado 29/29 documentados en `docs/evidencias/navigation-role-privacy-contract.md`; preview 20/32 y flujo HTTP de asistencia 3/3 son evidencia previa T9, no repetida. Fixture HTTP aislado 7/7 coteja enlaces y guardias reales por rol, invitado y sesión inactiva; usa terminal sintético para rutas de negocio y no acredita sus controladores. Parent confirmó 7/7 de guardias y navegación y 29/29 de privacidad; pendientes demás flujos de negocio y navegación interactiva. No cambia política ni cierra T12. Risk 2.

## Orden y método de ejecución

1. T5 primero; después priorizar T1 como corrección puntual y ordenar las demás unidades según su inventario.
2. T2–T3 y T6–T12 siguen T5; no paralelizar writers compartidos hasta demostrar superficies disjuntas. T3 conserva el foco modal y T8 el resto de la matriz transversal.
3. T4 es FINAL y depende de T1–T3 y T5–T12, con evidencia real y revisión independiente según corresponda.
4. Para cada cambio funcional aplicable: RED observable, GREEN mínimo y PRESERVE de comportamiento previo.
5. Para código compartido, agregar comparación diferencial de consumidores contra la base antes de terminar.
6. Respetar el presupuesto de correcciones original; no reiniciar ciclos antiguos ni cambiar a otra raíz para reiniciarlos.
7. S4 autoriza continuidad sin consulta por cada paso; el parent delimita superficies y comandos y conserva decisiones de revisión y restricciones específicas. Importación, despliegue y backup excluidos o bloqueados no quedan habilitados.

## Comandos propuestos — NOT EXIST / NOT RUN

Estos contratos y comandos son propuestas exactas, no archivos existentes ni ejecuciones realizadas:

- `php tests/personnel-pdf-filter-contract.php` — NOT EXIST / NOT RUN; render y, si se habilita, binario por separado.
- `node tests/insurance-history-keyboard-contract.cjs` — NOT EXIST / NOT RUN; navegador real disponible y autorizado.
- `node tests/global-modal-focus-contract.cjs` — NOT EXIST / NOT RUN; navegador real disponible y autorizado.

No instalar navegadores ni dependencias como sustituto de evidencia; declarar cualquier limitación pendiente.

## Log

L1. 'arma un plan de trabajo para resolver todos esos detalles.para ir cerrando. luego revisa que otraa sesiones quesaron abiertas'

L2. Baseline de auditoría de solo lectura, HEAD `bc786db`: `views/personnel/pdf_list.php:169-170` y resumen de filtros; `views/insurance/edit.php` contenedor de historial; `public/sgiel-ui.js` y `views/layout/modal.php` modalidad compartida. No se ejecutaron pruebas ni navegador para este plan.

L3. 'añade al plan de trabajo las actividades de las sesionones que quedaron abierts.. obviamente todoa debes revisar ya fueron resueltas o quedaeon a mesio hacer. habia una sesion que estaba auditando las vistas, lo responsive, que todo lo planeado escrito esté plasmado que se vea'

L4. 'bien. has una ultima revision de todas las sesiones anteriores para sumarlos al plan de trabajo. y procede a empezar de forma directa, en orden y sin pausas'

L6. Decisión humana explícita: 'Exigir al menos 8 caracteres' — 'Hacer cumplir en servidor el mínimo que ya comunica la pantalla, conservando el máximo de 72 bytes y las demás comprobaciones.'

L5. Corte documental parcial: guardia T9 verificada independientemente, revisión nativa no evaluable y corrección de seguridad no entregada; T4 y las unidades restantes no quedan cerradas. Sondas independientes de lectura completadas, sin nuevos intentos de navegador ni reinicio de límites. S5 ya decidió mínimo de 8 caracteres y máximo de 72 bytes; implementación local sin certificación ni commit. El siguiente paso humano es una disposición de mantenimiento autorizada para el guard nativo `odd`, sin eliminarlo a ciegas. T4 sigue parcial; el commit documental de este corte queda pendiente, sin SHA supuesto.
