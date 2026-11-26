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

S6. Decisión humana explícita: 'Permitir reapertura auditada' — 'Definir una acción explícita de reapertura, con confirmación y motivo, preservando una copia del informe oficial anterior. Requiere una unidad adicional de diseño y persistencia.'

S7. Decisión humana explícita: 'También SuperAdmin no directivo' — 'Mantener acceso administrativo a esas tres áreas para SuperAdmin activo, aunque no tenga vínculo operativo de Directora; documentar y verificar esa política.' Las tres áreas son auditoría, exportación de personal y administración de seguros; no modifica las decisiones de Directora activa para comedor ni reapertura de memoria.

## Tasks

Checkpoint de preservación `50bca78`: todo el trabajo pendiente de fuente, pruebas y documentación quedó guardado, no certificado; las exclusiones no rastreadas permanecen intactas. La columna Commit indica procedencia, no aprobación ni cierre. El assessment nativo del parent está disponible: riesgo alto, `baseRef 4c3758c`, `committedOnly`, 38 rutas y 1601 líneas cambiadas, `reviewDue true`, `candidateConsumed false`; no es aprobación, START ni linaje. El proveedor 5.0.0 identificó Git anidado no linked worktree en `odd/scratch/module4-cu50-cu51-verifier/`, incluso con committed-only y exclusión de no rastreados. La persona eligió ignorar solo esa carpeta; una línea de mantenimiento en `.gitignore` pasó `git check-ignore` exit 0, sin mover ni eliminar archivos. El ejecutable 5.0.0 funciona por ruta absoluta desde la instalación autorizada de solo lectura, aunque sigue ausente del PATH. No se ejecutó revisión masiva por pruebas pendientes y checkpoint sobredimensionado de 1528. No se reinician presupuestos ni se repiten pruebas fallidas.

| Unidad | Specs | Ruta | Estado | Commit |
|---|---|---|---|---|
| T1 PDF: estado y resumen completo | S1, S2 | writer + parent spot-check | done_render_scoped — evidencia en `docs/evidencias/personnel-pdf-filter-contract.md`; binario pendiente T10 | 1f56c59 |
| T2 Historial de seguros accesible | S1, S2 | writer + parent spot-check | done_keyboard_scoped — evidencia `docs/evidencias/insurance-history-keyboard-contract.md`; zoom nativo pendiente T8 | aee3162 |
| T3 Foco en modal global | S1, S2 | writer + verifier independiente; Risk 3 | blocked_exhausted — PRESERVE 9/10; reversión parcial de tres líneas de transición aprobada, sin prueba funcional posterior ni certificación de foco; revisión pendiente y ciclo sin reiniciar, ver `docs/evidencias/modal-focus-contract.md` | 50bca78 (estado anterior, sin certificar) |
| T4 Integración final y evidencia | S1, S2, S3, S4 | writer + verifier; parent spot-check | partial_blocked_dependencies — corte no final en `docs/evidencias/ux-current-checkpoint.md`; sin cierre ni prueba fabricada | 50bca78 (corte previo) |
| T5 Inventario y trazabilidad | S3, S4 | writer + verifier | done_static_verified — evidencia independiente del parent `mwwsq64v-15-tygu`: 55/55, sin duplicados, faltantes ni pendientes; muestra de 8 familias concordante, solo fuente | e837b50 |
| T6 Fichas y selección de registros | S3, S4 | writer + verifier | surname_slice_review_approved — filtro CU-18 verificado independientemente y candidato aislado aprobado; no aprueba el checkpoint primario ni cierra T6, modal pendiente T3 y otros flujos pendientes. Evidencia `docs/evidencias/person-dossiers-current-contract.md` | 50bca78 (sin certificar) |
| T7 Estados y acciones | S3, S5 | writer + verifier | partial — dashboard y ausencias acotados; S5 implementado localmente pero prueba independiente fallida y fuente sin certificar, demás estados pendientes | dashboard 27a6c10; ausencias cf06bcd; contraseña 50bca78 (sin certificar) |
| T8 Responsive y accesibilidad transversal | S3 | writer + verifier independiente si Risk 3 | failed_one_run — exit 1, 989 controles y 9 fallos; diagnóstico adicional solo lectura, `docs/evidencias/responsive-view-matrix.md` | 50bca78 (evidencia) |
| T9 Asistencia, asignaciones y comedor | S3 | writer + verifier; Risk 2 privacidad | guard_review_admission_blocked — guardia verificada independientemente; revisión aislada en reviewing con rechazo repetido de admisión del proveedor, sin aprobación; T9 global parcial, persistencia y selección interactiva pendientes | 50bca78 (sin certificar) |
| T10 PDF y impresión: binarios | S3 | writer + verifier | partial — contrato previo 47/51, texto comedor sin acreditar y avisos deprecated; parent informó PDF anual 44/44 y recibo 10/10; auditoría aislada 8/8 sin dispatcher ni middleware, revisión visual pendiente; `docs/evidencias/pdf-binary-current-contract.md` | 50bca78 (evidencia previa) |
| T11 Memoria anual, alertas y seguros | S3, S4, S6 | writer + verifier | blocked_missingproof_review_due — reapertura local: T1core verified_independent_review_due, T2public partial_verifiedsubset_blocked_missingproof; cuatro casos HTTP sin prueba, corrección T2 agotada, revisión nativa pendiente, sin entrega. Detalle `docs/evidencias/annual-report-reopening-contract.md`; cron, integración y otros pendientes conservados | 50bca78 (sin certificar) |
| T12 Roles, navegación y privacidad | S3, S7 | writer + verifier; Risk 2 privacidad | partial_blocked_proof — S7 implementado localmente; 14/14 parent, settings 70/70 y seguros 56/56 writer+parent; preservación Directora vinculada, JS y dispatcher completo no probados; modal depende de T3 | 50bca78 (sin certificar) |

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
- **T6:** Contrastar fichas de personal, infantes y tutores con datos guardados y visibles; selección de registros, no solo desplegables, teclado y alternativas mediante acciones GET existentes, sin inventar operaciones masivas. Cuatro contratos sintéticos pasaron (47/47, 33/33, 60/60, 70/70), edición infantes spot parent 60/60 y selección navegador aislada 29/29 tanto writer como parent, commit `8a69e62`; son contratos acotados, no cierre integral. Filtro CU-18 por apellido de tutor implementado y verificado independientemente; guardado en `50bca78`. Revisión nativa aprobada solo para el candidato aislado `1d28f25`, sin aprobación del checkpoint primario ni entrega certificada; detalle en `docs/evidencias/ux-isolated-review-checkpoint.md`. Evidencia `docs/evidencias/infant-tutor-surname-contract.md`. Permanecen en T6 datos visibles, edad/estado, espera, matrícula y baja individual/lote; estados y acciones transversales se cotejan en T7, responsive/teclado en T8 y permisos/navegación por rol en T12. Flujos dependientes del modal esperan T3. Resto de flujos y verifier siguen pendientes. T3 no certificado bloquea pruebas dependientes del modal; PRESERVE 9/10 sigue pendiente y la reversión parcial de transición carece de prueba funcional posterior, sin reiniciar presupuesto agotado. Detalle y prueba finita pendiente: `docs/evidencias/person-dossiers-current-contract.md`.
- **T7:** Disponibilidad auxiliar: contrato CGI sintético 10/10, sin dispatcher ni middleware, evidencia y límites en `docs/evidencias/availability-state-isolated-contract.md`; no cierra T7. Borrador de ausencias tras rechazo `done_http_scoped_parent`: contrato HTTP sintético 15/15 observado por parent; commit `cf06bcd`; no cierra T7. Evidencia `docs/evidencias/absence-draft-contract.md`. Unidad acotada de presentación dashboard `renderverified_parent`: parent observó contrato 43/43, comparación con base 4/4 y ambos lint PHP aprobados; commit `27a6c10`. Evaluación nativa previamente no disponible no equivale a aprobación. No cierra T7. Evidencia `docs/evidencias/dashboard-presentation-contract.md`. Revisar estados y acciones de autenticación, settings, disponibilidad, ausencias y tutores; ubicación superior donde corresponda sin promover acciones destructivas a ciegas. Comprobar guardado, error, carga y aviso de cambios sin guardar solo donde exista esa función. Cambio de contraseña S5 implementado en alcance local pero no certificado: unidad BLOCKED por prueba independiente faltante; contrato writer diagnóstico 28/28 no resuelve ejecución independiente 22/23 cuya preparación aislada falló, discrepancia sin causa establecida. Corrección agrupada agotada, sin más comprobaciones funcionales ni reintentos. Assessment nativo disponible, riesgo alto y revisión pendiente; sin aprobación ni candidato consumido. `controllers/AuthController.php`, `views/auth/change_password.php` y `tests/password-minimum-contract.php` quedaron guardados en `50bca78`, sin entrega certificada. Writer 17/17 → 23/23; verifier independiente 22/23 falló login largo y preparación de aislamiento; diagnóstico de lectura no confirmó prefijo bcrypt. La corrección agrupada e instrumentación individual dieron writer 28/28, sin explicar la discrepancia. No repetir preparación ni enviar tercer verifier. No cierra T7. Evidencia `docs/evidencias/password-minimum-contract.md`. Los demás estados sin revisar permanecen pendientes, sin bloquear T8 independiente.
- **T8:** Matriz transversal para todas las familias: 320, 768 y 1440 px, zoom 200%, texto largo, tablas, botones y teclado; distinguir zoom nativo de CSS. No repetir ciclos históricos agotados sin hipótesis nueva y presupuesto autorizado. Diagnóstico previo: 9 fallos, sin corrección ni reintento en esta unidad. CSS compartido, si cambia, es Risk 3; T2 y T3 conservan sus temas específicos.
- **T9:** Asistencia, asignaciones y cocina: sala, turno, sin registrar, feedback y privacidad; no inventar asignaciones ni filtrar estadísticas globales a roles no autorizados. Risk 2. Fuente, cinco contratos aislados 16/16, 32/32, 20/20, 31/31 y 6/6 y contrato HTTP sintético integrado de preview 3/3 documentados en `docs/evidencias/attendance-kitchen-role-contract.md`; no prueban cobertura completa de asignación, contadores no observables ni todas las vistas. Parent confirmó preview integrada 3/3; render aislado existente de asignaciones 83/83, sin Directora ni ambos turnos, ni interacción o guardado. Pendientes concretos: valores y etiquetas de opciones, controlador y persistencia positiva con historial de custodia, asistencia multisalitas y cambio de turno, concurrencia y contadores no observables, selección y teclado en navegador. Son pruebas faltantes, no defectos demostrados; cotejar además la política de comedor para auxiliar real descrita en evidencia. Reproducción aislada nueva con auxiliar activa real (sin preview): comedor GET y PDF entregan total global sintético 2, PDF desglosa dos salas, emisión redirige y cambia orden/auditoría; contrato de denegación falla 4 comprobaciones. Política comunicada: auxiliar sin conteos globales, preservando cálculo interno. Guardia posterior de Directora activa y contrato sintético 17/17 con preservación 3/3, 20/20, 16/16 y 6/6; detalle y límites en `docs/evidencias/auxiliary-kitchen-access-contract.md`. Comparación diferencial de navegación: primera ejecución 8/24 por comparación estricta de espacios; tras corrección acotada del comparador, 24/24 y resto HTML exacto fuera del espacio y anchor de comedor. Evidencia y límites en `docs/evidencias/attendance-kitchen-role-contract.md`. Guardia `guard_verified_independent_review_due`: verifier `mwww94p3` MET, 16 comprobaciones de política sin fallos frente a 17 PASS del writer; navegación 24/24, preview 3/3, UI 20/20, asistencia 16/16 y raciones 6/6. Revisión nativa aislada en `reviewing`: riesgo admitido y rechazo repetido de legibilidad por discrepancia de hash de sujeto; sin aprobación ni reintento. Detalle en `docs/evidencias/ux-isolated-review-checkpoint.md`. `config/routes.php`, `controllers/AttendanceController.php` y `views/layout/nav.php` quedaron guardados en `50bca78`, sin entrega certificada. No implica cierre UX ni altera bloqueos T3/T6/T8.
- **T10:** Comprobar procedencia y contenido del PDF binario/impresión en cinco familias, separando HTML de binario; no inventar hashes. T1 es dueño de la corrección de filtros y etiqueta de personal.
- **T11:** Fuente y contratos aislados de memoria, omisión y versiones en `docs/evidencias/annual-alerts-insurance-contract.md`; generación con stub inició con tres PASS pero falló al regenerar por columna ausente en fixture, sin reintento. Aptos vencidos: contrato aislado 22/22 con SQLite en memoria, render HTML sintético y roles de controlador; no acredita cron real ni sesión HTTP. Pendientes resolución autorizada del fixture, flujos integrados y roles, modal/versiones tras T3, zoom nativo T8 y spot-check parent; no crear políticas nuevas. T2 es dueño del teclado de historial de seguros.
- **T12:** Evidencia parcial en `docs/evidencias/navigation-role-privacy-contract.md`: parent confirmó navegación/guardias 7/7 y CU28 29/29, no repetidos; anchors medidos sin JS no prueban interacción. Fuente actual coteja guardia de guardado CU04 con Directora y separa metadata SuperAdmin de guardias de negocio, incluido PDF histórico S6 con guardia Directora activa. S7 resuelve auditoría, exportación de personal y seguros: mantener acceso a SuperAdmin activo no directivo; la fuente pública concuerda con esa política, con límites y pruebas pendientes detallados en evidencia. Contratos HTTP aislados nuevos: parámetros 70/70 y seguros 56/56, exit 0, sin repetir; usan helpers extraídos del bootstrap público sin ejecutar sus imports ni leer configuración privada. Detalles, limpieza y límites en evidencia. Contrato sintético nuevo auditoría GET/CSV 14/14, exit 0, demuestra acceso de SuperAdmin no vinculado y rechazos; junto con seguros 56/56 acredita S7 en esos alcances. Salvedad: dos casos etiquetados Directora activa no cumplen vínculo real de DirectorPolicy porque el fixture carece de `personal_voluntario.id_usuario`; no prueban preservación. Diagnóstico de una ejecución, sin corrección ni reintento. La extracción READ de helpers del bootstrap público fue segura: no ejecutó includes reales de DSN privado; esto aclara la restricción anterior demasiado amplia. Navegación JS y dispatcher completo no probados; no proponer reintentos de límites agotados. Verificar por separado GET de configuración y navegación interactiva solo cuando exista autoridad y prueba disponibles; no afirmar que todos los controladores estén verificados. T12 sigue parcial Risk 2; S5 contraseña no certificada y S6 reapertura parcial conservados, sin modificar sus fuentes.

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

L25. Decisión humana S5 `preserve_password_requirement` («Conservar el mínimo de 8 caracteres»): conservar la implementación existente min8Unicode/max72bytes sin reversión; no certificada, sin repetir pruebas agotadas ni cerrar T7. Cocina/comedor permanece al final.

L24. Solicitud humana exacta: 'continua reaolviwndo la mayor cantidad de tareas y al final dime una lista de laa tareaa pendientes.' El explorador `mwxkgm9k` cotejó estáticamente navegación y header actuales: todos los `href` internos enumerados y destinos de roles y formulario logout coinciden con rutas, excluido comedor; `infantes?context=medica` usa la ruta base `infantes`. Sin aceptación de integración, autenticación ni JS. Checklist restante canónico en `docs/evidencias/ux-current-checkpoint.md`; T4 no cerrada. La aprobación nativa de `245a1d7` alcanza solo esa unidad NEWTEST; no traslada aprobación a otros alcances. Comedor permanece al final, sin cambiar linaje ni repetir intentos.

L23. Solicitud humana exacta: 'continua'. T11: una ejecución aislada de filtros exit 1, cero PASS, aviso del arnés por salida previa a `http_response_code()` (test líneas 32/56) y fallo compuesto de estado/orden, sin defecto de producto demostrado; fixture conservado, sin repetición ni lint. Detalle en `docs/evidencias/alert-filters-isolated-contract.md`. T12: el explorador `mwxk1y96` cotejó estáticamente enlaces de dashboard y dashboard auxiliar con rutas y normalización, no navegación ni header completos; sin destinos rotos confirmados ni runtime. T4 sigue parcial, sin cierre ni presupuestos nuevos; cocina/comedor al final.

L22. T11/S3 filtros de bandeja: una ejecución aislada `php tests/alert-filters-isolated-contract.php` exit 1, cero PASS; stdout/stderr combinados, no separados. Aviso del harness por salida anterior a `http_response_code()` en líneas 32/56; la aserción compuesta de estado/orden no demuestra defecto de producto. Todas las aserciones runtime quedan sin acreditar, incluido snapshot de filas y contadores; límite de una ejecución consumido, sin corrección, reejecución ni lint. Cotejo previo únicamente estático; fixture temporal conservado y detalle en `docs/evidencias/alert-filters-isolated-contract.md`. Cocina/comedor diferido; T11 y T4 no cerradas.

L21. T6/S3: cotejo estático comunicado por `mwxi41h6` de CU19/20 y CU25 con modelos y vistas de edición; parent confirmó el conjunto de campos de infantes. No se confirmó un campo editable persistido requerido ausente; medicina, matrícula y estado son flujos separados. No acredita cumplimiento integral ni aceptación runtime; detalle en `docs/evidencias/ux-current-checkpoint.md`. T3: commit `7dbbd92`, ACK nativo `review-4373549d6c192457` aprobado y consumido solo para la reversión de tres líneas; advertencia no bloqueante `R3-modal-focus-unverified` y texto íntegro en `docs/evidencias/modal-focus-contract.md`. Sin nueva ejecución ni cierre global; comedor permanece al final.

L20. Solicitud humana exacta: 'intenta trabajar sin pausas. estas en modo yolo.' La persona seleccionó explícitamente `scoped_modal_reversal`: retirar solo las líneas de regresión demostradas. El parent contrastó el diff histórico de `50bca78^` a `50bca78` y el diff vivo, y retiró en `openGlobalModal` únicamente `transition='none'`, el comentario de `offsetWidth` y `transition=''`; preservó el resto de la fuente y la trampa `keydown`. Informó `node --check` y `git diff --check` exit 0, solo aviso LF→CRLF; sin nueva prueba funcional ni navegador. Accesibilidad y foco inicial no certificados, aún pueden fallar; T3 sigue bloqueada, PRESERVE 9/10 sin resolver y corrección original agotada. No es cierre ni corrección demostrada del foco.

L19. Solicitud humana exacta: 'intenta trabajar sin pausas. estas en modo yolo.' Evidencia comunicada por el parent: unidad `245a1d757dcb9e3f508ea932c8acd0c81151e0dc`, base `f3e0cfb92399a957b606fb834d6a88c74332136a`, 9 archivos, 313 adiciones y 8 eliminaciones; incluye pruebas aisladas de auditoría 8/8, tutores 13/13 y disponibilidad 10/10 y documentación. Revisión nativa `review-a1892cf06662159f` CLOSED, ACK exacto exitoso y autoridad consumida, objetivo `sha256:b8769cec1000fc87ec4e3edc59f8b7a61f65b092d1307c6b417001fd60e68c69`, dos ejecuciones de modelo host para riesgo y fiabilidad; aprueba solo esa unidad, no el checkpoint original, T7/T10 completos ni comedor. Riesgo nativo alto por proceso/sink del harness; verifier independiente estático/lint `mwxh0juv` no encontró brecha concreta de bootstrap privado ni base real, pero señaló falta de limpieza finally excepcional CGI, auditoría limitada a extremos 0001/0055 y no los 55 marcadores, límite 1001 y no 1000, y `proc_close` sin comprobar. Sin ejecución independiente de runtime ni repetición; procedencia y límites en `docs/evidencias/ux-isolated-review-checkpoint.md`. T4 permanece parcial.

L18. T4, instrucción humana exacta: 'continua sin pausas , trabaja directamente'. Reconciliación documental del corte: auditoría PDF aislada 8/8, estados de tutor CGI 13/13 y disponibilidad CGI 10/10; evidencia y límites enlazados en `docs/evidencias/ux-current-checkpoint.md`. Las afirmaciones previas de auditoría omitida o estados sin probar describen el corte anterior, no invalidan estos alcances posteriores ni prueban dispatcher, middleware, navegador o integración completa. Comedor diferido al final por la persona; incidencia pública y límite de revisión en `docs/evidencias/ux-isolated-review-checkpoint.md`. T4 sigue parcial, sin cierre global ni reinicio de límites; sin pruebas ejecutadas en esta consolidación.

L17. T7 disponibilidad auxiliar: contrato CGI sintético aislado 10/10, exit 0; GET y persistencia visible, alertas de rechazo y snapshots SQL de tablas y contadores sintéticos. Evidencia y fixtures conservados en `docs/evidencias/availability-state-isolated-contract.md`; sin dispatcher, middleware ni navegador. T7 sigue parcial.

L16. T7 tutores: inspección y una ejecución CGI sintética aislada 13/13, exit 0; detalle, stdout y fixtures conservados en `docs/evidencias/tutor-state-isolated-contract.md`. Sin dispatcher, middleware ni navegador; snapshots de tablas sintéticas y contadores, no exclusivamente públicos. Los runners previos no se ejecutaron; política y 422 no se califican como defectos. T7 sigue parcial.

L15. T10: contrato binario de auditoría aislado 8/8, exit 0, con SQLite sintético y controlador/servicio reales sin bootstrap completo; artefactos temporales conservados y límites en `docs/evidencias/pdf-binary-current-contract.md`. No acredita dispatcher, middleware, navegador ni MySQL; comedor y revisión visual siguen pendientes, T10 no cerrado.

L14. Unidades aisladas preparadas en worktrees registrados: T6 aprobado solo en su candidato; T9 en reviewing por rechazo repetido de admisión del proveedor, no hallazgo de código. Sin reintentos automáticos ni reinicio de presupuestos; continuidad condicionada y límites en `docs/evidencias/ux-isolated-review-checkpoint.md`. T4 sigue parcial.

L13. Causa nativa resuelta para assessment: proveedor 5.0.0 rechazaba Git anidado no linked worktree en `odd/scratch/module4-cu50-cu51-verifier/`, incluso committed-only y exclusión de no rastreados. La persona eligió ignorar solo esa carpeta; `.gitignore` recibió una línea y el parent verificó `git check-ignore` exit 0, sin mover ni eliminar archivos. El ejecutable autorizado funciona por ruta absoluta aunque no está en PATH. Assessment posterior: riesgo alto, `baseRef 4c3758c`, `committedOnly`, 38 rutas, 1601 líneas cambiadas, `reviewDue true`, `candidateConsumed false`; no aprobación, START ni linaje. Sin revisión masiva por prueba pendiente y checkpoint de 1528 sobredimensionado. T4 sigue parcial por pruebas y alcance de revisión; no se reinician límites. Sin cambios core, base real, migración ni push.

L11. Corte documental actual: HEAD `26129f0`, fuente de funcionalidades nueva sin commit, incluidas rutas compartidas T9 y memoria anual; conservar toda fuente y pruebas sin certificar. S6 y S7 ya decididos, sin nueva consulta. S6: core 31/31 y diferencial 3/3 MET independiente; HTTP 18/18 y contratos anteriores 55/46/44 PASS independientes, pero faltan escape motivo/actor, Directora inactiva, tabla ausente y guardar/descartar tras ciclos. T2 usó una corrección y agotó su límite. Migración 032 preparada, no aplicada en MySQL real; revisión nativa ítem 1 alto UNKNOWN, sin aprobación. S7: settings 70/70 y seguros 56/56 PASS writer y parent, contrato `tests/non-director-admin-access-contract.php` 14/14 PASS parent; sus dos casos Directora activa no usan vínculo real por falta de `personal_voluntario.id_usuario` en fixture. Diagnóstico de una ejecución, sin corrección ni reintento; navegación JS y dispatcher completo no probados. T11 conserva descarte 46/46 parent, seguros parámetros 16/16 PASS y regeneración exit 255 por columna ausente sin repetición. T12 parcial bloqueada por prueba; T4 parcial por dependencias, no cerrada.

L12. Metadata Git de solo lectura confirma `odd/tasks` rastreado y `odd/scratch` mixto rastreado/no rastreado; no identifica causa nativa exacta. Sin borrar, mover, ignorar ni sortear guard. Siguientes disposiciones son preservar trabajo no certificado y resolver bloqueos de revisión/prueba solo con autoridad y límites aplicables; no ejecutar ciclos adicionales ni inventar pruebas. Sin fuente o pruebas modificadas en este corte, migración real, datos reales, push ni commit de fuente.

L10. Decisión S7 registrada antes de cualquier código futuro: mantener acceso administrativo de SuperAdmin activo no vinculado a Directora en auditoría, exportación de personal y administración de seguros; no debilitar guardias de otras áreas ni alterar política de usuarios inactivos. Este corte es documental, sin cambios de fuente o pruebas.

L9. Corte de reapertura S6 comunicado por parent: implementación local sin commit ni entrega; verifier independiente `mwwze6qs` MET S1 y subconjunto S2, no S2 completo. Cuatro casos HTTP faltantes son ausencia de prueba, no defectos reproducidos. T2 agotó su corrección; revisión nativa alta no evaluable por `odd` preexistente, UNKNOWN no es aprobación. Migración 032 no aplicada ni probada en MySQL real. T11 permanece bloqueado; T12 conserva trabajo independiente pendiente.

L8. Decisión humana explícita: 'Permitir reapertura auditada' — 'Definir una acción explícita de reapertura, con confirmación y motivo, preservando una copia del informe oficial anterior. Requiere una unidad adicional de diseño y persistencia.' T11 conserva su ID; el diseño y ejecución pendientes se detallan en `odd/tasks/annual-report-reopening.md`, con división interna A/B solo si resulta necesaria por tamaño. Sin implementación ni GREEN en este corte.

L1. 'arma un plan de trabajo para resolver todos esos detalles.para ir cerrando. luego revisa que otraa sesiones quesaron abiertas'

L2. Baseline de auditoría de solo lectura, HEAD `bc786db`: `views/personnel/pdf_list.php:169-170` y resumen de filtros; `views/insurance/edit.php` contenedor de historial; `public/sgiel-ui.js` y `views/layout/modal.php` modalidad compartida. No se ejecutaron pruebas ni navegador para este plan.

L3. 'añade al plan de trabajo las actividades de las sesionones que quedaron abierts.. obviamente todoa debes revisar ya fueron resueltas o quedaeon a mesio hacer. habia una sesion que estaba auditando las vistas, lo responsive, que todo lo planeado escrito esté plasmado que se vea'

L4. 'bien. has una ultima revision de todas las sesiones anteriores para sumarlos al plan de trabajo. y procede a empezar de forma directa, en orden y sin pausas'

L6. Decisión humana explícita: 'Exigir al menos 8 caracteres' — 'Hacer cumplir en servidor el mínimo que ya comunica la pantalla, conservando el máximo de 72 bytes y las demás comprobaciones.'

L7. 'comtinua trabajando autorizo' — continuidad de T11, sin reiniciar límites. Descarte aislado 46/46 y alerta de seguros 16/16; mapeo de estados, botones, roles y límites de inmutabilidad en `docs/evidencias/annual-alerts-insurance-contract.md`. No se corrigió ni repitió fixture de generación; T11 continúa parcial. Parent confirmó `odd/tasks` rastreado y `odd/scratch` mixto rastreado/no rastreado; evaluación redactada anterior no identifica archivo causal. Sin certificación de cambios sucios ajenos.

L5. Corte documental parcial: guardia T9 verificada independientemente, revisión nativa no evaluable y corrección de seguridad no entregada; T4 y las unidades restantes no quedan cerradas. Sondas independientes de lectura completadas, sin nuevos intentos de navegador ni reinicio de límites. S5 ya decidió mínimo de 8 caracteres y máximo de 72 bytes; implementación local sin certificación ni commit. El siguiente paso humano es una disposición de mantenimiento autorizada para el guard nativo `odd`, sin eliminarlo a ciegas. T4 sigue parcial; el commit documental de este corte queda pendiente, sin SHA supuesto.
