# Plan propuesto: cierre UX y reconciliación de vistas

Índice de evidencia: `docs/evidencias/ux-session-reconciliation.md`. No transferir cierres de otras raíces sin coincidencia actual.

IMPLEMENTATIONAUTHORIZED — ejecución autorizada en orden, sin pedir permiso por cada paso; la delimitación técnica y verificaciones siguen a cargo del parent. T5 quedó verificada estáticamente; T1 es la siguiente unidad funcional. Ninguna autorización del plan habilita importación, despliegue, backup ni acceso a base real bloqueados o excluidos.

## Specs

S1. Solicitud humana exacta: 'arma un plan de trabajo para resolver todos esos detalles.para ir cerrando. luego revisa que otraa sesiones quesaron abiertas'

S2. Audit baseline (evidencia de auditoría anterior, no solicitud humana nueva), en HEAD `bc786db`:
- PDF de personal: `estado='0'` se muestra erróneamente como Activos por `!empty('0')`, `views/personnel/pdf_list.php:169-170`.
- El resumen PDF omite filtros aplicados DNI, nombre, turno y día.
- Historial de edición de seguros: el contenedor con overflow carece de foco y etiqueta accesible.
- Modal global: el código no contiene el foco; es una preocupación de fuente aún sin reproducción en navegador.

S3. Solicitud humana exacta: 'añade al plan de trabajo las actividades de las sesionones que quedaron abierts.. obviamente todoa debes revisar ya fueron resueltas o quedaeon a mesio hacer. habia una sesion que estaba auditando las vistas, lo responsive, que todo lo planeado escrito esté plasmado que se vea'

S4. Solicitud humana exacta: 'bien. has una ultima revision de todas las sesiones anteriores para sumarlos al plan de trabajo. y procede a empezar de forma directa, en orden y sin pausas'

## Tasks

| Unidad | Specs | Ruta | Estado | Commit |
|---|---|---|---|---|
| T1 PDF: estado y resumen completo | S1, S2 | writer + parent spot-check | done_render_scoped — evidencia en `docs/evidencias/personnel-pdf-filter-contract.md`; binario pendiente T10 | 1f56c59 |
| T2 Historial de seguros accesible | S1, S2 | writer + parent spot-check | done_keyboard_scoped — evidencia `docs/evidencias/insurance-history-keyboard-contract.md`; zoom nativo pendiente T8 | aee3162 |
| T3 Foco en modal global | S1, S2 | writer + verifier independiente; Risk 3 | await_parent — PRESERVE diferencial parcial; aserción compuesta fallida y verifier independiente pendientes, ver `docs/evidencias/modal-focus-contract.md` | pending |
| T4 Integración final y evidencia | S1, S2, S3 | writer + verifier; parent spot-check | pending | pending |
| T5 Inventario y trazabilidad | S3, S4 | writer + verifier | done_static_verified — evidencia independiente del parent `mwwsq64v-15-tygu`: 55/55, sin duplicados, faltantes ni pendientes; muestra de 8 familias concordante, solo fuente | e837b50 |
| T6 Fichas y selección de registros | S3, S4 | writer + verifier | partial — contratos 210/210 y selección aislada 29/29 verificada por parent; CU-18 exige apellido de tutor, control y ruta de consulta faltan en fuente; modal pendiente T3 y verifier pendiente. Evidencia `docs/evidencias/person-dossiers-current-contract.md` | pending |
| T7 Estados y acciones | S3 | writer + verifier | pending | pending |
| T8 Responsive y accesibilidad transversal | S3 | writer + verifier independiente si Risk 3 | pending | pending |
| T9 Asistencia, asignaciones y comedor | S3 | writer + verifier; Risk 2 privacidad | pending | pending |
| T10 PDF y impresión: binarios | S3 | writer + verifier | pending | pending |
| T11 Memoria anual, alertas y seguros | S3 | writer + verifier | pending | pending |
| T12 Roles, navegación y privacidad | S3 | writer + verifier; Risk 2 privacidad | pending | pending |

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
- **T6:** Contrastar fichas de personal, infantes y tutores con datos guardados y visibles; selección de registros, no solo desplegables, teclado y alternativas mediante acciones GET existentes, sin inventar operaciones masivas. Cuatro contratos sintéticos pasaron (47/47, 33/33, 60/60, 70/70), edición infantes spot parent 60/60 y selección navegador aislada 29/29 tanto writer como parent; son contratos acotados, no cierre integral. CU-18 requiere filtro por apellido de tutor ausente en fuente; su prueba y corrección delimitada son la siguiente unidad antes de T7. Resto de flujos y verifier siguen pendientes. T3 no certificado bloquea pruebas dependientes del modal; PRESERVE 9/10 y transición requieren resolución separada sin reiniciar presupuesto agotado. Detalle y prueba finita pendiente: `docs/evidencias/person-dossiers-current-contract.md`.
- **T7:** Revisar estados y acciones de autenticación, settings, disponibilidad, ausencias y tutores; ubicación superior donde corresponda sin promover acciones destructivas a ciegas. Comprobar guardado, error, carga y aviso de cambios sin guardar solo donde exista esa función.
- **T8:** Matriz transversal para todas las familias: 320, 768 y 1440 px, zoom 200%, texto largo, tablas, botones y teclado; distinguir zoom nativo de CSS. No repetir ciclos históricos agotados sin hipótesis nueva y presupuesto autorizado. CSS compartido, si cambia, es Risk 3; T2 y T3 conservan sus temas específicos.
- **T9:** Asistencia, asignaciones y cocina: sala, turno, sin registrar, feedback y privacidad; no inventar asignaciones ni filtrar estadísticas globales a roles no autorizados. Risk 2.
- **T10:** Comprobar procedencia y contenido del PDF binario/impresión en cinco familias, separando HTML de binario; no inventar hashes. T1 es dueño de la corrección de filtros y etiqueta de personal.
- **T11:** Comparar documentos y flujos reales de memoria anual, alertas y seguros, incluidos estados e historial; no crear políticas nuevas. T2 es dueño del teclado de historial de seguros.
- **T12:** Contrastar roles, navegación, autenticación, privacidad, rutas y componentes visibles; reutilizar como regresión el alcance existente de role-preview 20/32, sin convertirlo en cierre global. Risk 2.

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
