# Plan propuesto: cierre UX y reconciliación de vistas

S8/T12 OPEN sin aceptación: job 95 PHPStan nivel 5 exit 0; job 94 PASS aislado, job 93 FAILED por contraste y DB final no ejecutada. Recuperación nativa BLOCKED; evidencia, límites y NEXT en `docs/evidencias/ux-current-checkpoint.md`.

S8/T12: job 94 aislado exit 0, no GREEN integral; recuperación BLOCKED y job 93 FAILED. Evidencia y límites en `docs/evidencias/ux-current-checkpoint.md`; S8/T12 abiertos.

S8/T12: job 93 FAILED por contraste; recorridos clínico, alergia y comedor posterior pasaron en el alcance comunicado. Detalle y límites en `docs/evidencias/ux-current-checkpoint.md`; revisión nativa pendiente en ambas unidades.
S8/T12 abiertos; último GREEN completo job 79. Los cortes inferiores son históricos cuando difieran.

S8/T12: según el parent, job 92 FAILED con `response_json` y `redirect` PASS pero `flash=false`. La espera de URL idéntica puede resolver antes de la navegación; causa aún no confirmada. Se prepara espera de navegación documental y flash exacto; próxima ejecución causal del parent PENDING, sin GREEN. S8 y T12 siguen abiertos.

S8/T12: según el parent, job 91 agotó el timeout del gate JSON de alergia; la hipótesis es que retener el GET no resuelve la lectura del cuerpo mediante la API del navegador. Captura del POST antes de entregar la respuesta preparada, con guard existente; ejecución causal del parent PENDING, sin GREEN. S8 y T12 siguen abiertos.

S8/T12: según el parent, job 90 pasó `response_json` (estado y MIME) pero `response.json()` falló por `Network.getResponseBody` sin recurso tras navegación. Es una carrera del ciclo de vida del oráculo, no un bug de producto demostrado. Se inicia la lectura antes del click y se retiene temporalmente solo el GET de navegación a la ficha fixture, delegándolo luego al guard de contexto; timeout y liberación acotados. Se conservan JSON, redirect exacto, URL y flash. Falta la única ejecución causal aislada del parent; no se afirma GREEN ni snapshot final. S8 y T12 siguen abiertos.

S8/T12: según el parent, job 89 falló en `allergy` con `redirect=false`; preview DB 5/5 y teclado clínico 13/13 por modalidad pasaron. La fuente del driver esperaba 303 y Location, mientras el controlador opt-in devuelve 200 JSON con `redirect`; se ajusta ese oráculo sin alterar espera de navegación, flash exacto ni comprobaciones posteriores. No se ejecutó integración tras el ajuste ni se afirma snapshot final de DB. Unidad PARTIAL, independiente UNVERIFIED y revisión nativa pendiente; S8/T12 abiertos, contraste FAILED y último GREEN completo job 79.

S8/T12: job 88 falló, alergia `redirect=true` y `flash=false`; el doble GET consume el mensaje. Corrección local solo para alergia: negociación JSON opt-in y un GET visible; contrato SQLite 40/40 y navegador sintético 12/12. Básica y vacuna conservan riesgo análogo aceptado pendiente de otra unidad; no se declaran corregidas. S8/T12 permanecen abiertos; no equivale a auditoría integral ni verificación independiente.

S8/T12 job 87 FAILED: teclado clínico 26/26; timeout vacuna/alergia y comedor posterior falso, sin nuevo defecto clínico confirmado. El guard del driver interpretaba multipart como URL-encoded; decodificación acotada preparada, sin ejecución integral posterior ni snapshot final de DB. Contraste sigue FAILED; S8/T12 abiertos. PASS basal no demuestra enlace del handler, cuya inicialización depende de DOMContentLoaded; envío nativo real pendiente. El contrato extrae funciones reales, no sustituye navegador completo ni verificación independiente de seguridad de escritura.

S8/T12 basal `dca0c47`: revisión nativa aprobada y consumida; independiente UNVERIFIED y unidad PARTIAL. Job 87 RUNNING, resultado desconocido; evidencia y límites en `docs/evidencias/ux-current-checkpoint.md`. S8 y T12 abiertos; job 82 FAILED por contraste, último GREEN completo job 79.

S8/T12: frontera SQLite de vacuna 110/110 y contrato CLI 3/3; MySQL local NOT RUN / SKIPPED. Jobs 84 y 85 comunicados, límites en `docs/evidencias/ux-current-checkpoint.md`; contraste job 82 FAILED, S8 y T12 abiertos.

## S8 — vacuna, fixture local

Commit `32fe952`: vacuna independiente MET 10/10 y revisión nativa aprobada y consumida; detalle y límites en `docs/evidencias/ux-current-checkpoint.md`. Solo vacuna MET; S8 y T12 abiertos.

## S8 — estado vigente de recuperación de alergia

Evidencia comunicada: worker y parent ejecutaron `node tests/medical-rejection-recovery-browser.cjs` exit 0, 9/9; parent informó `php -l` de la vista y diff exit 0. El verificador independiente quedó UNVERIFIED: preparación exit 1 por payload superior a 20000 archivos/256 MiB; única corrección exit 1 por ausencia de `node_modules/playwright-core/lib/server/registry/index.js`, cero probes y sin más reintentos. La inspección de fuente fue solo estática, no PASS funcional; los 9/9 no sustituyen prueba independiente, cuya ausencia impide completar la unidad. Los estados HTTP son del fixture, sin backend, autenticación ni DB reales; vacuna no corregida ni cubierta. Revisión nativa pendiente; S8 y T12 abiertos, job 82 FAILED por contraste.

## S8 — recuperación clínica: fixture HTTP local

`node --check tests/medical-rejection-recovery-browser.cjs` exit 0; `node tests/medical-rejection-recovery-browser.cjs` exit 0, 9/9 escenarios. Vista PHP, modal global y handler reales con servidor Node sintético en 127.0.0.1: seis rechazos, 303 → GET seguido por fetch → GET de navegación (un POST y dos GET, estados 303/200/200), duplicado pendiente y cierre/reapertura. El writer anterior comunicó RED antes de producción y luego seis rechazos PASS pero fallo de redirect por DNS `fixture.invalid/saved`; no se confunde con GREEN. El transporte de fixture se corrigió por separado, sin cambio productivo adicional. Respuestas simuladas: no prueba backend real, autenticación ni DB. La prueba clínica de teclado de aplicación completa no está disponible como standalone y no se ejecutó; job 82 no se repitió. S8 y T12 siguen abiertos.

## S8 — diagnóstico de rechazo clínico en navegador

`node --check tests/medical-rejection-recovery-browser.cjs` y `node tests/medical-rejection-recovery-browser.cjs`: exit 0; 1 PASS diagnóstico del comportamiento actual, no aceptación ni GREEN de recuperación. Chromium renderiza la vista PHP real y usa el modal y script global reales, con datos sintéticos y rutas de red interceptadas: al introducir una opción de gravedad inválida artificial y enviar el formulario ordinario de alergia, recibe un 409 de texto plano simulado con el cuerpo exacto observado anteriormente; navega a la respuesta y el formulario deja de estar en el documento. No prueba recuperación mediante Atrás, controlador real, autorización ni DB; no se enviaron datos a un servidor. Job 67, comunicado previamente, probó por `fetch` el 409 real y preservación de filas, auditorías y contadores, no esta navegación. La gravedad inválida requiere manipular el DOM; no demuestra frecuencia en uso normal. Vacuna no cubierta por este diagnóstico de navegador. No se modificó producción; S8 y T12 siguen abiertos y job 82 FAILED por contraste.

## S8 — navegador de recuperación de edición de tutor

`node --check tests/tutor-edit-recovery-browser.cjs` y `node tests/tutor-edit-recovery-browser.cjs`: exit 0; 1 PASS. Vista PHP real renderizada con datos sintéticos en Chromium: siete campos, escape, ID de fila, CSRF presente, alerta, validez y Tab en orden DOM. Sin CGI, HTTP, autorización ni DB; no sustituye la ejecución independiente, que sigue UNVERIFIED tras timeout de 30 min sin acceso ni ejecución. Revisión nativa `a188edcf13409a97` aprobada y consumida; advisory R2-form-data-field-list comunicado, informativo. S8 y T12 abiertos; contraste job 82 FAILED, último GREEN completo job 79.

## S8 — recuperación de edición de tutor (alcance limitado)

Unidad local sin commit: controlador y vista reales, contrato PDO simulado RED 1/3 → GREEN 3/3, sin transacciones. El 422 pasa de texto plano a formulario con alerta; el modal envía formulario HTML normal.

Parent reejecutó `php tests/tutor-edit-recovery-contract.php` exit 0, 3/3, y `php tests/tutor-edit-contract.php` exit 0, 70/70: streams exactos y limpieza confirmada; SQLite/CGI sintético incluye DNI duplicado y preservación de filas, auditoría y contadores. No prueba MySQL real ni navegador completo.

Unidad PARTIAL: independiente `mx83j412` UNVERIFIED, timeout tras 30 min esperando permiso de lectura fuera del worktree, sin acceso concedido ni veredicto de ejecución; no PASS ni reintento automático. Revisión nativa pendiente; S8 y T12 abiertos. Contraste job 82 FAILED; último GREEN completo job 79.


## S8 — navegador de recuperación de baja

`node --check tests/personnel-deactivation-recovery-browser.cjs` y `node tests/personnel-deactivation-recovery-browser.cjs`: exit 0; PASS en vista PHP real con fila sintética, motivo escapado, confirmación, validez, campos ocultos, alerta y Tab. Sin HTTP, DB ni autorización; no prueba MySQL real. Contrato controlador/vista previo 3/3 y regresión SQLite sintética 124/124 comunicados, no reejecutados. Revisión nativa `f370947a7b0d49f3` aprobada y consumida sin advisories; verificación independiente previa de lote PARTIAL sigue pendiente, no reejecutada. S8 y T12 abiertos; contraste job 82 FAILED, último GREEN completo job 79.


## S8 — recuperación de baja (alcance limitado)

Contrato aislado: RED 1/3, GREEN 3/3; 422 conserva motivo escapado, confirmación nueva, snapshot de preview y CSRF nuevo. PDO simulado solo permite lecturas preview, sin prueba de preservación en DB ni HTTP, navegador, autorización o MySQL. Regresión de modelo comunicada por parent: SQLite sintético 124/124, no HTTP. S8 y T12 siguen abiertos; contraste job 82 sigue FAILED.

## S8 — navegador de vista de lote

`node tests/personnel-reactivation-batch-browser.cjs` exit 0: PASS en ambas ramas (IDs y todos), motivo exacto, selección, confirmación requerida, validez nativa, alerta y Tab. Render de vista real en navegador; no HTTP, autorización ni DB. La ejecución independiente 7/7 sigue sin verificar; job 82 sigue FAILED. S8 y T12 abiertos.

## S8 — recuperación de lote aislada

`php tests/personnel-reactivation-batch-contract.php`: writer RED 4/7 → GREEN 7/7; spot-check del parent exit 0, 7/7. Vista real y PDO sin consultas en procesos aislados: 422 conserva selección o todos dinámico y motivo escapado; confirmación nueva. Verifier independiente: estática OK, ejecución PARTIAL: primer intento timeout exit 124 a 30 s; autocorrección exit 1 por vista nueva ausente en copia parcial de scratch, 4 rechazos PASS y 3 casos de render exit 255. Presupuesto de corrección de setup agotado, sin reintento automático; los GREEN de writer y parent no sustituyen la ejecución independiente. No prueba HTTP, navegador, DB real ni autorización. S8 y T12 abiertos; job 82 sigue FAILED por contraste, último GREEN global job 79. Revisión del candidato no ejecutada, sin aprobación ni cierre verificado.

## S8 — diagnóstico aislado de reactivación por lote

`php tests/personnel-reactivation-batch-contract.php` exit 0, 4/4; `php -l tests/personnel-reactivation-batch-contract.php` exit 0. Controlador y modelo reales, PDO simulado que rechaza consultas y transacciones, helpers stub y un proceso por caso: selección sintética válida con motivo válido sin confirmación o motivo inválido con confirmación devuelve estado 422 y texto plano `Ingresá un motivo válido y confirmá la reactivación.`, sin motivo en cuerpo ni sesión; selección vacía devuelve 400 `Seleccioná al menos un colaborador inactivo.` y CSRF stub falso devuelve 403 `Solicitud inválida.`. El controlador valida primero la selección; el modelo valida confirmación y motivo antes de transacción y consultas. Es diagnóstico del comportamiento actual, no aceptación ni expectativa permanente: al implementar recuperación deben cambiarse las expectativas. No prueba HTTP, navegador, conservación en UI, enforcement CSRF ni DB real; no hubo reactivación. No cubre GET de lote. No hay GREEN de la auditoría integral: job 82 sigue FAILED por contraste; S8 y T12 siguen abiertos.

## S8 — recuperación de motivo de reactivación

Contrato aislado con controlador, modelo y vista reales y PDO simulado: RED 1/3 por pérdida del motivo; GREEN 3/3. En 422 se escapa el motivo string, confirmación queda sin marcar y snapshot procede de la vista previa; motivo no string queda vacío. GET ignora POST global. Solo una consulta preview simulada y ninguna transacción en los rechazos. Vista 24/24 y controlador 7/7; sin HTTP, DB real, autorización ni enforcement CSRF. S8 y T12 siguen abiertos; job 82 sigue FAILED por contraste.

## S8 — contrato aislado de reactivación de personal

`php -l tests/personnel-reactivation-controller-contract.php` exit 0; `php tests/personnel-reactivation-controller-contract.php` exit 0, 7/7 casos: GET ID cero, ausente, inexistente e inactivo; POST sin confirmación, motivo inválido y snapshot obsoleto. Controlador y modelo reales con PDO simulado y render stub, procesos aislados y comparación de estado, cuerpo, stderr y contador simulado; el snapshot permite solo el UPDATE no operativo de bloqueo simulado y rechaza consultas inesperadas. No prueba escrituras ni contadores de base real, router, middleware, roles ni navegador. Cobertura nueva sobre implementación existente: no hay RED funcional. S8 y T12 siguen abiertos; contraste de job 82 sigue FAILED.

## S8 — último intento: job 82 FAILED; lectura de edición de tutor parcial

Evidencia comunicada por el parent, no reejecutada aquí: job 82 terminó exit 1 en 74 s. El modo JSON `tutor-edit-read` pasó 19/19 comprobaciones: admin únicamente `fixture_status=true`; directora las 17 verdaderas: `fixture_status`, `fixture_url`, `form_unique`, `identity_csrf`, `fixture_dni`, `fixture_nombre`, `fixture_apellido`, `fixture_telefono_whatsapp`, `label_required_dni`, `label_required_nombre`, `label_required_apellido`, `label_required_parentesco`, `label_required_telefono_whatsapp`, `label_required_domicilio_barrio`, `native_valid`, `invalid_id` y `missing_id`; auxiliar únicamente `fixture_status=true`. El driver espera 200 para directora y 403 para los otros dos: su fuente confirma 1 + 3 + 4 + 6 + 1 + 2 = 17 para directora, más una por cada otro rol.

La ruta GET declara SuperAdmin (`config/routes.php:46`); el controlador exige además Directora activa y devuelve 403 si no lo es (`controllers/TutorEditingController.php:8-11`). La consulta de `models/DirectorPolicy.php:11-13` exige usuario vinculado, función Directora y activo: explica la denegación del admin no directivo y la admisión de Directora; auxiliar queda denegada por el rol declarado. No se deduce autorización de SuperAdmin por su nombre. Los tres JSON indican `navigation: not-covered-no-edit-link`: navegación no cubierta, no un defecto de enlace demostrado. Se hizo GET sin POST de guardado ni cambios de identidad probados; CSRF de sesión normal condicional no equivale a una escritura de identidad.

El resultado global sigue FAILED por contraste UNKNOWN con `coverage: not-met`, no PASS ni prueba de bajo contraste; no se alcanzaron las comprobaciones finales de DB y no se atribuyen 20 auditorías a job 82. El último GREEN completo sigue siendo job 79. El parent informó limpieza del entorno y del espejo propios. Los commits locales `86011ce` (contraste) y `76fed5f` (inventario estático: 94 paths, 63 GET y 61 POST) no están publicados. S8 y T12 siguen abiertos; este corte prevalece sobre los históricos.

## S8 — contrato público del inventario

`php tests/audit-route-inventory-contract.php` terminó exit 0: coteja las 124 combinaciones con el mapa puro de rutas y valida los streams y códigos normal, `--help` y opción inválida. Ambos archivos PHP pasaron `php -l`. Las referencias son solo por path, no prueban método ni ejecución; el análisis estático no resuelve paths dinámicos. Sin navegador ni base de datos; el contraste de job 81 sigue FAILED/INCOMPLETE y S8 y T12 siguen abiertos.

## S8 — inventario estático independiente

`php tests/audit-route-inventory.php` enumera el mapa declarado y referencias literales del driver, sin ejecutar navegador. Son 94 paths y 124 combinaciones método/path: 63 GET y 61 POST, no 94 pantallas. La referencia literal no demuestra método ni ejecución; NOT ESTABLISHED no significa ausencia de cobertura. Paths dinámicos, queries, BASE_PATH y recorridos requieren evidencia separada. Este inventario no sustituye el contraste fallido de job 81; S8 y T12 siguen abiertos.

## S8 — intento histórico: job 81 FAILED; contraste INCOMPLETE

Evidencia comunicada por el parent, no reejecutada aquí: job 81 terminó exit 1 en 73 s; las cuatro páginas quedaron con `coverage: not-met`, principalmente por UNKNOWN `ancestor-effect:backdrop-filter`, `background-alpha` y `text/ancestorclipped`. Job 80 también falló por cobertura. No hay prueba concluyente de bajo contraste ni PASS: el sampler DOM acotado es conservador y no puede medir el desenfoque; `public/style.css:105-109` aplica fondo translúcido y `backdrop-filter: blur(8px)` a `main, .sgiel-container`. Hace falta un método raster/píxel o manual, no certificación AA automática.

La exclusión falsa por imagen ocluida por fondo opaco se corrigió; seis fixtures Node pasaron, sin demostrar cobertura en navegador. En job 81 pasaron los recorridos previos y las etiquetas, pero el fallo del driver de contraste impidió las comprobaciones finales de DB: no hay prueba actual de 20 eventos. El último GREEN completo sigue siendo job 79, con ambos modales 13/13 y 20 auditorías exactas; no convierte job 81 en GREEN.

S8 y T12 siguen abiertos. La unidad nueva es local, sin publicación remota; el driver diagnóstico queda sin commit hasta decisión explícita del parent para commit WIP. No se eliminaron fallos ni se relajaron pruebas; este estado prevalece sobre encabezados históricos.

## S8 — validación local del sampler, navegador pendiente

Un fixture Node con VM ejecutó el callback exacto de `page.evaluate` con DOM y estilos simulados: negro/blanco 21:1, mismo color 1:1, gradiente detrás de fondo opaco ignorado, gradiente antes del fondo opaco UNKNOWN y opacidad ancestral 0,5 UNKNOWN. También `backdropFilter` indefinido produce `ancestor-effect:backdrop-filter` UNKNOWN: esto no identifica el valor computado real del navegador ni prueba la causa de job 80, por lo que no se relaja la exclusión. Job 80 informa clasificaciones UNKNOWN, no fallos de contraste. Falta la auditoría aislada del parent y cobertura real; S8 y T12 siguen parciales, sin certificación AA.

## S8 — job 80: cobertura de contraste no alcanzada

Según el parent, job 80 terminó exit 1: las cuatro páginas quedaron con `coverage: not-met`, con muestras UNKNOWN principalmente por efectos de ancestros, alfa de fondo o recorte. Esto no demuestra un defecto de bajo contraste ni que todos los efectos sean reales. El sampler rechazaba `background-image` incluso detrás del primer fondo opaco; ese fondo oculta imágenes posteriores, pero no elimina efectos de grupo de ancestros. Se limita la comprobación de imagen a la acumulación aún no resuelta y se siguen revisando opacity, filter, backdrop-filter, mezcla, clip y máscara en todos los ancestros; el diagnóstico de efecto nombra la propiedad sin imprimir su valor. Alfa parcial y recorte siguen UNKNOWN. El límite estricto de Range frente a la caja puede descartar texto no recortado, pero no se ha probado aquí y no se debilita. No hay prueba matemática ni ejecución de navegador observada para este ajuste: queda pendiente validación y una auditoría aislada del parent; no se garantiza una muestra medible por página. Si no hay cobertura, contraste no disponible y auditoría fallida, nunca PASS. S8 y T12 siguen parciales.

## S8 — muestreo de contraste preparado, ejecución pendiente

Se prepara muestreo GET acotado en inicio e infantes de Directora, alta de sala abierta y ausencias de Auxiliar. Solo h1 y botones con texto directo sin texto hijo: colores opacos y fondos resolubles, efectos o recortes dudosos UNKNOWN, umbral de texto normal/grande y cobertura mínima de una medición por página. Un FAIL o cobertura ausente falla la auditoría; UNKNOWN no es PASS. No se registran textos. Sin ejecución real ni cambios productivos; falta la auditoría aislada del parent. No cubre etiquetas complejas, hover, foco ni alertas y no certifica AA; S8 y T12 siguen parciales.

## S8 — último GREEN completo: job 79, teclado clínico (parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 79 terminó con exit 0 real en 73 s. Vacuna y alergia pasaron 13/13 cada una: Enter desde el disparador real, diálogo visible con rol y nombre accesible, foco inicial interno, controles visibles habilitados, contención circular con Tab y Shift+Tab, y Escape con diálogo oculto dentro de 2 s y retorno al disparador exacto.

Job 78 falló la consulta inmediata de visibilidad durante la transición CSS de 0,22 s; la prueba se corrigió con espera acotada, sin pausa arbitraria ni cambio productivo. Se preservaron las siete inspecciones previas de etiquetas, los recorridos anteriores, las 20 auditorías exactas y las filas finales; el parent confirmó limpieza del entorno y espejo propios.

Solo se cubren esos dos modales: no certifica AA ni teclado integral. S8 y T12 siguen parciales; unidad local no publicada, sin cambios productivos. Este corte prevalece sobre los históricos.

## S8 — job 78 fallido: espera de cierre preparada

Según el parent, vacuna y alergia pasaron 12/13 comprobaciones: `escape_closed=false` y `escape_exact_trigger=true`. El driver consultaba inmediatamente `isVisible()` del diálogo persistente (`views/layout/modal.php:2-3`), no una clase. `public/sgiel-ui.js:612-621` retira `is-open`, marca el backdrop oculto para accesibilidad y devuelve foco sin retirar el diálogo; `public/style.css:3288-3291` demora `visibility: hidden` 0,22 s. Esa transición explica una lectura inmediata visible compatible con foco restaurado, pero el resultado comunicado no demuestra por sí solo la causa temporal ni un defecto productivo. La prueba espera como máximo 2 s a que el diálogo quede oculto y conserva comprobaciones exactas de foco y Tab; sin Escape adicional ni espera arbitraria. Falta ejecución aislada del parent: no se afirma GREEN ni defecto de aplicación; S8 y T12 siguen parciales.

## S8 — teclado clínico preparado; auditoría pendiente

Para Directora y ficha fixture existente se prepara GET sin POST de vacuna y alergia: Enter desde cada disparador real, diálogo visible con rol y nombre accesible, foco inicial interno, controles visibles habilitados no vacíos, retorno circular Tab y Shift+Tab, y Escape con foco en el disparador exacto. Se registran identificadores y booleanos, sin texto clínico ni valores. Los fallos de ambas variantes se acumulan; la auditoría real única del parent queda pendiente, sin afirmar RED ni GREEN ni corregir producción. No se certifica AA ni se cubren todos los modales; S8 y T12 siguen parciales.

## S8 — checkpoint histórico: job 77, etiquetas (parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 77 terminó con exit 0 real en 70 s. El escáner DOM acotado realizó siete inspecciones en cinco rutas: alta de infantes 15 controles, alta de salas 6, disponibilidad 10, ausencias 6, clínica basal 6, vacuna 6 y alergia 3: 52 observaciones, no necesariamente controles únicos porque clínica basal puede repetirse. En todas `missing=false`, IDs duplicados 0 y asociaciones `for` inválidas 0.

Job 76 informó `fields: []` en clínica con contexto incorrecto de rol, ID y visibilidad de formulario; job 77 usó Directora elegible con ID y abrió los modales. No se confirmó ni corrigió un defecto productivo de etiquetas. La inspección nueva fue GET de solo lectura; no hubo cambios productivos. Los recorridos previos pasaron, las 20 auditorías exactas y filas finales se preservaron y el parent informó limpieza del entorno y espejo propios.

Esto no implementa el algoritmo completo de nombre accesible ni certifica AA, contraste o teclado. S8 y T12 siguen parciales, sin conformidad WCAG global; unidad local no publicada. Este checkpoint prevalece sobre los cortes históricos.

## S8 — job 76 fallido: diagnóstico clínico preparado

El parent informó fallo `fields: []`, `missing: true` en clínica; no demuestra un defecto de etiquetas. El diagnóstico previo usaba admin, aunque `models/MedicalRecord.php:24-30` reserva la ficha completa a Directora y `controllers/MedicalController.php:10-11,25-26,36` exige ID y selecciona la vista; el fallo registrado no distingue denegación, navegación o visibilidad. `views/medical/index.php:78-108` muestra el formulario basal directamente, no dentro de modal; `:118,152,194,214,356-375` define botones y plantillas para vacuna y alergia, copiadas al modal al abrirlo. El recorrido previo usa ese formulario basal y abre vacuna (`tests/full-app-isolated-browser.cjs:688-701`). Se usa Directora con ID fixture y se abren por separado ambos componentes; cero controles sigue siendo fallo, se informan todos y los ID duplicados se cuentan también ocultos en el DOM. GET solamente, sin valores clínicos ni query en salida. Falta la auditoría real del parent: no hay GREEN ni defecto productivo confirmado; S8 sigue abierto.

## S8 — nombres de controles preparados, ejecución pendiente

Diagnóstico GET aislado preparado para alta de infante, alta de sala (abierta explícitamente), disponibilidad y ausencias de auxiliar y ficha médica básica. `views/infants/create.php:26-27` y `views/medical/index.php:82-83` muestran etiquetas envolventes. Se comprueban controles nativos visibles habilitados, incluidos readonly, etiquetas asociadas, aria y título, IDs visibles duplicados y asociación `for`; placeholder no cuenta. No se imprimen valores ni textos clínicos. Los demás modales no se abren; la inspección DOM no implementa el algoritmo completo de nombre accesible ni certifica AA o contraste. El guard de la página prohíbe métodos distintos de GET; se conservan snapshots y veinte auditorías finales existentes. Falta la única auditoría real del parent: no se afirma resultado, defecto ni GREEN; S8 sigue abierto.

## S8 — checkpoint vigente: job 75 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 75 terminó con exit 0 real en 69 s. El alta real de infante usó tutor existente, sin sala ni matrícula; éxito con flash y redirección exactos, búsqueda y ficha conservadas. El DNI duplicado redirigió con campos retenidos; IPC 21/22 confirmó todas las filas, auditorías y contadores sin cambios. Infante nuevo, ficha médica inicial y auditoría `Alta Integral Infante` exactos: TRUE; 20 eventos en total, 19 previos más uno. Todos los recorridos anteriores y su preservación pasaron; el parent informó limpieza del entorno y espejo propios. No se inventa un conteo de comprobaciones del recorrido. S8 y T12 siguen abiertos: este corte no certifica tutor nuevo, matrícula ni el flujo de alta de credenciales de auditoría; permanecen los demás pendientes. Corte previo local `7f77d4c`; unidad local no publicada. Este checkpoint prevalece sobre los históricos.


## S8 — alta de infante preparada, auditoría entonces pendiente

Se prepara el formulario real con tutor fixture y sin sala; se exigen ficha inicial y auditoría exactas, veinte eventos en total y preservación de filas. El DNI duplicado debe conservar campos y no alterar filas, auditorías ni contadores en IPC 21/22. No se acredita RED funcional para cobertura nueva ni GREEN antes de la auditoría aislada del parent; S8 y T12 siguen abiertos.

## S8 — checkpoint histórico: job 74 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 74 terminó con exit 0 real en 66 s. Directora usó el botón real `Restaurar cobertura original` para el aviso propio de auxiliar sin asignación: pasó de `Cancelación Pendiente de Revisión` a `Cancelado Confirmado`, con `cobertura_restaurada=false`. La auditoría `Confirmar cancelación de aviso` verificó actor y detalles exactos, incluida la decisión `restaurar`; la lectura final de auxiliar mostró el mismo estado.

La repetición devolvió 409; IPC 19/20 confirmó todas las filas, auditorías y contadores sin cambios. Se verificaron estrictamente 19 auditorías y pasaron todos los recorridos previos. El parent informó detención del proceso propio y limpieza del entorno y espejo propios.

Job 73 queda como historia: funcional GREEN pero fallo global por omitir los cuatro checkpoints request/ack 19/20 de la lista de limpieza; se corrigió la lista explícita sin debilitar la guardia y el parent retiró con seguridad el espejo propio retenido. No hay fallo de limpieza activo informado. `allowlist_probe` es diagnóstico, no requisito funcional contable.

S8 y T12 siguen abiertos: no se cubren cobertura con asignación, reemplazos ni la rama `continuar`, además de los pendientes generales. Corte previo local `f366223`; unidad local no publicada. Este checkpoint prevalece sobre los históricos.


## S8 — job 73: funcional GREEN, limpieza fallida

Según el parent, el driver terminó exit 0: recorridos funcionales y revisión de ausencia pasaron, con 19 auditorías y filas finales exactas. El proceso global terminó exit 1 por `MIRROR_RETAINED`, no es PASS integral. El espejo retenía exclusivamente checkpoints 19/20 request y ack; la lista de limpieza terminaba en 18. Se agregan esos cuatro nombres exactos sin flexibilizar la protección ante archivos inesperados o enlaces. Limpieza corregida pendiente de nueva auditoría del parent; S8 y T12 siguen abiertos.

## S8 — confirmación directiva preparada, auditoría pendiente

Se prepara el botón real `Restaurar cobertura original` para el aviso sintético propio sin asignación. La fuente confirma la cancelación con `Cancelado Confirmado`; al no existir asignación no restaura cobertura ni agrega historial o alerta. La auditoría esperada es `Confirmar cancelación de aviso`, decisión `restaurar` y `cobertura_restaurada=false`: 19 eventos nuevos, preservando los 18 anteriores. Repetir el mismo ID y decisión debe devolver 409 y preservar filas, auditorías y contadores en IPC 19/20. La otra opción `continuar` no se cubre. Sin RED funcional aplicable a cobertura nueva ni GREEN hasta la auditoría aislada del parent; S8 y T12 siguen abiertos.

## S8 — solicitud de cancelación preparada, auditoría pendiente

Se prepara la solicitud desde el botón real del aviso propio sintético de hoy por la tarde, sin asignación. La fuente conserva la fila y cambia su estado a `Cancelación Pendiente de Revisión`, sin restaurar cobertura; no presenta diálogo de confirmación. El modelo exige auxiliar activo propietario y estado vigente, sin validar fecha en esta operación; el texto de ayuda menciona antes de su fecha. La repetición del mismo ID devuelve 409 `El aviso ya no puede anularse.`; checkpoints 17/18 deben preservar todas las filas, auditorías y contadores. Se conservan las 17 auditorías previas y se exige una adicional exacta. No se acredita RED ni GREEN funcional: falta la auditoría aislada del parent. S8 y T12 permanecen abiertos. No se ejecuta la confirmación directiva ni se prueban otros IDs o roles.

## S8 — checkpoint histórico: job 72 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 72 terminó con exit 0 real en 66 s. Auxiliar solicitó la cancelación de su aviso propio; la UI confirmó y la recarga mostró `Cancelación Pendiente de Revisión`, no cancelación final. La repetición devolvió 409 `El aviso ya no puede anularse.`; IPC comprobó filas, auditorías y contadores sin cambios.

Se verificaron la fila final exacta y las auditorías de creación y cancelación: 18 en total, 17 previas más una. Pasaron todos los recorridos previos; cobertura, alertas e historial preservados. El parent informó limpieza del entorno aislado y espejo propio. Sin borrado físico ni aprobación de Directora; S8 y T12 siguen abiertos. Unidad local no publicada; este corte prevalece sobre los históricos.

## S8 — checkpoint histórico: job 71 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 71 terminó con exit 0 real en 72 s. Auxiliar real sin asignación para hoy por la tarde registró un aviso mediante formulario, con confirmación visible y recarga; fecha pasada se rechazó con 422 y valores retenidos. Los checkpoints IPC adyacentes 15/16 verificaron filas, auditorías y todos los contadores sin cambios por el rechazo.

La fila final exacta de ausencia y su auditoría dieron TRUE; se verificaron exactamente 17 auditorías: las 16 previas más `Registrar Aviso de Inasistencia`. Todos los recorridos previos pasaron, con preservación y sin cambios en cobertura, alertas ni historial. El parent informó limpieza del entorno aislado y espejo propio.

Es un recorrido limitado sin custodia; no prueba solicitud de cobertura, alertas, anulación ni revisión de Directora. S8 y T12 siguen abiertos, junto con los demás pendientes históricos. El corte local previo es `1969103`; la unidad nueva no se ha publicado. Sin cambios productivos en esta unidad. Este checkpoint prevalece sobre los históricos.

## S8 — aviso auxiliar preparado, auditoría entonces pendiente

Se prepara cobertura del formulario real de auxiliar para hoy por la tarde, sin asignación en ese turno; la asignación sintética existente es de mañana. La fuente inserta un aviso y una auditoría `Registrar Aviso de Inasistencia`, sin solicitar cobertura ni crear alerta o historial. El rechazo de fecha pasada usa CSRF válido y verifica 422, valores retenidos y checkpoints 15/16 de todas las filas, auditorías y contadores. Se conservan los recorridos previos y se esperan 17 auditorías. RED no aplicable a nueva cobertura sin defecto alegado; no se acredita GREEN funcional hasta la auditoría aislada del parent. S8 y T12 siguen parciales.

## S8 — checkpoint histórico: job 70 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 70 terminó con exit 0 real en 67 s. Tras la alergia, GET de comedor mostró preview 1/0/1 y alerta visible con identidad exacta `Activo, Fixture` (apellido, nombre), sala, alérgeno, dieta y severidad. La orden histórica almacenada conservó 1/1/0; no hubo POST de reemisión.

Los checkpoints IPC 13/14 preservaron todas las tablas, auditorías y contadores; se verificaron exactamente 16 auditorías y pasaron todos los recorridos previos. El parent informó limpieza del entorno aislado y espejo propio. Jobs 68/69 fallaron por expectativa incorrecta del nombre, no por defecto productivo demostrado; la fuente confirma el orden mostrado. Se conservan como historia.

Cobertura nueva solo de prueba, local y no publicada, sin cambios productivos. El GET posterior a alergia no acredita un PDF nuevo ni reemisión de orden. S8 y T12 siguen parciales: faltan roles y mutaciones restantes, revisión visual PDF, accesibilidad AA, rendimiento, SMTP y scheduler. Este corte prevalece sobre los históricos.

## S8 — job 69 fallido: oráculo de nombre corregido

Según el parent, job 69 falló solo la coincidencia del infante: presente y visible, con sala, alérgeno, dieta y severidad coincidentes y preview 1/0/1. El fixture asigna nombre `Fixture` y apellido `Activo` al infante activo; `computeReport` vincula asistencia y alergia por el mismo ID y construye `Activo, Fixture`, que la vista coloca en `strong` sin enlace. La prueba esperaba el orden inverso. Se corrige únicamente el oráculo para exigir el nombre completo exacto en ese elemento, preservando los demás controles y el historial emitido 1/1/0. No se acredita GREEN funcional ni defecto productivo; falta ejecución aislada del parent y S8 sigue abierto.

## S8 — job 68 fallido: diagnóstico de alerta pendiente

Según el parent, job 68 falló `visible_diet_alert` tras GET y fecha correctos y preview 1/0/1; alergia 10/10, recorridos anteriores y NULL de sala preservado pasaron. No es GREEN ni prueba de defecto productivo. `views/kitchen/index.php:114-124` renderiza `.k-diet-alert` con persona/sala, alérgeno, dieta y severidad; `models/InfantAttendance.php:503-527` proyecta esos campos. No hay base para retirar la exigencia de severidad. Se conserva la aserción y se preparan booleanos de presencia, visibilidad y coincidencia por campo, sin textos clínicos; falta ejecución aislada del parent. El historial y los checkpoints siguen exigidos; S8 continúa abierto.

## S8 — preview de comedor posterior a alergia preparada

Se prepara GET de Directora tras registrar la alergia sintética: preview 1 presente, 0 comunes y 1 especial con alerta visible; el historial conserva la orden emitida 1/1/0, sin reemitirla. Checkpoints comprueban todas las tablas, auditorías y contadores antes y después del GET. No se agregó prueba PDF posterior. Falta la auditoría aislada del parent: sin GREEN funcional, S8 sigue abierto.

## S8 — checkpoint histórico: job 67 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 67 terminó con exit 0 real en 61 s. Alergia 10/10: identidad inicial y CSRF, validación nativa, redirección, mensaje visible y recarga; gravedad inválida rechazada con 409 y cuerpo exacto, con checkpoints IPC que preservan filas, auditorías y todos los contadores. La proyección en ficha pasó.

La fila exacta de alergia derivada de fuente se validó en el runtime final; no se atribuye salida a un modo independiente inexistente. Se comprobaron exactamente 16 auditorías: 15 previas y una nueva, verificada sin texto clínico. Snapshots preservados, diff keys `[]`, NULL de sala preservado y descripción nueva persistente; recorridos anteriores PASS y limpieza del entorno aislado y espejo propio informada por el parent.

Cobertura nueva sin cambios productivos; unidad local no publicada. S8 sigue parcial: no cubre todos los componentes clínicos ni regeneración de orden alimentaria. Los controles de comedor precedieron a la alergia; no validan una orden ni proyección de dieta posteriores. S8 y T12 siguen abiertos, incluidos revisión visual PDF, accesibilidad AA, rutas y roles completos, ciclo de sala, rendimiento, SMTP y scheduler. Este corte prevalece sobre los históricos.

## S8 — alergia sintética preparada; auditoría entonces pendiente

El driver previo no cubría POST de alergia. Se prepara el formulario real al final del recorrido, después de PDF y descripción de sala, con Directora activa, ficha sintética existente y gravedad `Leve`. Un POST autenticado con gravedad inválida se rodea de checkpoints de filas, auditorías y contadores. La fuente inserta una alergia y una auditoría sin texto clínico; no regenera la orden de comedor, que conserva sus comprobaciones anteriores. Se esperan 16 auditorías, incluidas las 15 previas. Cobertura nueva sin defecto demostrado ni GREEN funcional: falta la auditoría aislada del parent; S8 sigue abierto.

## S8 — checkpoint histórico: jobs 65 y 66 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 65 terminó exit 0 en 66 s; pasaron todos los recorridos previos y exactamente 15 auditorías. Se preservó NULL en el fixture, persistió el marcador de descripción de la sala nueva y el diagnóstico final informó diff keys `[]`; se informó limpieza del entorno aislado y espejo. Job 66 pasó dos casos enfocados en la vista real: fila con perfil y limpieza explícita. Su preparación tuvo inicialmente Chromium ausente y timeout del modal, además de interrupciones del writer: no se afirma RED enfocado.

El RED de UI real fue job 60 (descripción perdida) y job 64 (perfil no solicitado); GREEN integral en job 65. La paridad de esquema tuvo RED→GREEN contractual, ejecutado por parent e independiente; la preparación independiente agotó una copia a 30 s, pero el contrato finito pasó realmente. La revisión estática independiente del modal pasó NULL, vacío, '0' y escape; no certifica funcionalidad, que corresponde al PASS real del parent en job 66.

Correcciones locales: `bbec044` sincroniza el nullable canónico con migración existente 038, sin migración nueva ni aplicación a DB privada; `9a9a70c` usa descripción real, no perfil, y aserciones de navegador NULL exactas. Alta `75fb657` y ratio `60e72c7` son cortes locales previos. Sin nueva publicación solicitada; no se acredita push.

S8 y T12 siguen abiertos: revisión visual PDF, accesibilidad AA, rutas y roles completos, demás ciclo de sala, rendimiento, SMTP y scheduler pendientes. Jobs 61–64 fallidos son evidencia histórica, no fallos actuales. Este corte prevalece sobre encabezados históricos.

TaskRisk: item 5 (esquema) e item 3 (modal compartido). Revisiones nativas aprobadas, cerradas y consumidas: esquema `review-bdcf130898391903` y modal `review-9bafe559393ec548`, sin reapertura ni reintentos. Forecast de ambos: transporte `pi_host_relay`, `model_runs=3`, lentes review-risk/readability/reliability. Modal sin advisories.

Advisory no bloqueante del esquema: WARNING, info, readability, `tests/space-description-schema-contract.php:8-9`, id `R2-brittle-schema-contract-regex`: "The schema contract test encodes the expected DDL as formatting-sensitive regular expressions, including a hard-coded table terminator and whitespace pattern. Legitimate schema reformatting can therefore produce a false failure, making the test's intent and maintenance cost less clear." La aprobación se mantiene; no se ofreció corrección.

## S8 — diagnóstico histórico del POST preparado, auditoría entonces pendiente

El recorrido de ratio registra únicamente booleanos y tipo sanitizados para comparar la descripción inicial del modal y el POST con el perfil del payload DOM, sin imprimir valores ni credenciales. No modifica la descripción ni la expectativa NULL; el flujo continúa hasta la comparación final. Falta la única auditoría aislada del parent para confirmar o descartar la atribución causal; no se acredita RED ni GREEN funcional y S8 permanece abierto. No hay corrección productiva en esta unidad.

## S8 — job 63 fallido: origen de descripción no solicitada

Según la evidencia comunicada por el parent, la sala fixture ID 4 tenía descripción NULL en baseline y esperado, pero una cadena no vacía en el estado real; la nueva sala ID 5 conservó el marcador esperado. Pasaron 15 auditorías y los controles exactos de sala, pero falló preservación: no es GREEN integral. La fuente actual del driver solo rellena el ratio en `roomEditJourney`; el único `fill` de descripción pertenece al recorrido posterior de la sala nueva. No hay marcador sobrante que eliminar del recorrido de ratio.

El origen identificado en fuente es distinto: `models/SpaceRegistry.php` genera `perfil_espacio` por defecto cuando la descripción está vacía; `views/spaces/create.php` incluye descripción y perfil en el payload y, en `initialDesc`, sustituye la descripción vacía por ese perfil. El textarea envía ese valor sin intervención del driver y el modelo lo acepta al actualizar. La auditoría `ActualizarSala` contiene texto genérico, no un desglose de campos, por lo que su coincidencia exacta no demuestra que solo cambiara ratio. La evidencia de job 63 no incluye el valor concreto ni una reproducción aislada del payload: la atribución causal requiere confirmación funcional. No se cambió el esperado NULL ni se limpió el formulario para ocultar el comportamiento. Una corrección productiva y su reproducción quedan fuera de esta unidad; S8 sigue abierto.

## S8 — job 61 fallido: diagnóstico de preservación pendiente

El parent informa que la persistencia real de descripción, fila y auditoría exactas de sala, 15 auditorías y todos los recorridos pasaron, pero el proceso terminó exit 1: `edit-final` y `tutor-final` compartieron `preserved=false`. No es certificación de éxito integral. La fuente agrega al esperado la nueva sala tal como se leyó y comprueba su descripción por separado; por eso no se demuestra que esa descripción cause el fallo. La sala original conserva descripción NULL en el esperado y el modelo normaliza una descripción vacía a NULL. Sin evidencia de las columnas efectivamente distintas no se modifica ninguna expectativa. Se prepara diagnóstico limitado a nombres de tablas y columnas discrepantes, sin valores ni SQL, preservando todas las comparaciones; corresponde al parent una sola repetición aislada para identificar la causa. Risk item 5 sigue pendiente de revisión y S8 permanece abierto. La corrección productiva de esquema de una columna permanece sin cambios en esta unidad; no se acredita GREEN funcional final.

## S8 — job 60: defecto confirmado, corrección preparada

El parent informó RED público: el modal permitió editar y el POST respondió 303 con confirmación, pero la descripción no sobrevivió la recarga. El esquema canónico de instalación nueva omitía `espacio_formativo.descripcion`, aunque la migración 038 existente la incorpora. Se sincroniza el CREATE canónico con `varchar(255) NULL DEFAULT NULL` después de `nombre_espacio`, sin nueva migración ni cambio de compatibilidad para esquemas antiguos. El fixture final exige el marcador y 15 auditorías exactas. Falta la auditoría integral aislada del parent: no se afirma GREEN funcional. S8 sigue abierto.

## S8 — diagnóstico de descripción preparado, reproducción pendiente

Se prepara una prueba pública del modal de edición sobre la sala sintética recién creada, conservando sus demás campos. Si el control está ausente o deshabilitado se registra la capacidad como falsa, no un defecto; si permite editar, se exige la persistencia del marcador tras POST, confirmación y recarga. La falta de columna en el esquema canónico no confirma por sí sola pérdida ni bug. El modelo solo audita cambios detectados: sin columna de descripción y sin otros cambios, la expectativa final existente sigue siendo 14 auditorías; si la ejecución revela persistencia o una auditoría adicional, se revisará el contrato con esa evidencia, sin flexibilizarlo por anticipado. Un fallo deliberado de persistencia puede impedir las comprobaciones finales de DB. La ejecución aislada única corresponde al parent; aún no hay RED ni GREEN funcional de esta prueba y S8 sigue abierto.

## S8 — checkpoint histórico: job 59 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 59 terminó con exit 0 real en 68 s. Edición de sala ocupada 16/16 mediante modal real: ratio 10→9, con persistencia tras recarga y en el formulario. El cupo positivo 1, inferior a los 2 ocupantes, fue rechazado con HTTP 422 y cuerpo exacto; snapshots IPC inmediatamente adyacentes confirmaron filas, auditorías y todos los contadores sin cambios.

El único delta final de sala fue el ratio; se verificó la auditoría exacta `ActualizarSala` y 14 eventos: los 13 anteriores más uno. Alta 10/10, disponibilidad, matrícula, asistencia, edición clínica, recorridos previos y texto seleccionado de los cuatro PDF pasaron; el parent informó limpieza del entorno aislado y espejo propio. Cobertura nueva, sin cambios productivos ni bug de aplicación verificado. La ausencia de columna de descripción en el esquema canónico deja su persistencia pendiente de reproducción, no demuestra defecto.

S8 y T12 siguen abiertos: otros roles y límites, desactivación y demás ciclo de sala, revisión visual PDF, accesibilidad AA, rendimiento, SMTP y scheduler siguen pendientes. Este corte prevalece sobre los históricos. Publicación histórica `809043e`; `75fb657` es el corte local previo de alta, y la nueva edición no está publicada.

## S8 — edición sintética de sala preparada, auditoría pendiente

Se prepara al final la edición por modal real de la sala ocupada: ratio 10 a 9, sin alterar cupo, estado ni horarios, con rechazo de cupo 1 y snapshots IPC adyacentes. Se esperan 14 auditorías y preservación del resto del fixture; falta la auditoría integral del parent, sin GREEN funcional ni RED de defecto. El esquema canónico aislado no tiene columna de descripción: no se acredita su persistencia y queda como observación de UI sin verificar, no como defecto ni corrección. S8 sigue abierto.

## S8 — checkpoint histórico: job 58 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 58 terminó exit 0 en 63 s. Alta de sala 10/10 con formulario real de Directora: HTTP 303, mensaje visible y recarga. El rechazo de cupo cero devolvió HTTP 422 con cuerpo exacto; los checkpoints IPC inmediatamente anterior y posterior confirmaron filas, auditorías y todos los contadores sin cambios. Se confirmó exactamente la nueva sala y la auditoría de texto `RegistrarSala`; total final: 13 eventos, los 12 anteriores más uno.

Se preservaron disponibilidad 8/8, matrícula 10/10, asistencia, edición clínica, recorridos anteriores y texto seleccionado de los cuatro PDF. El parent informó limpieza del entorno aislado y espejo propio. Job 57 falló por exigir 302 cuando la fuente responde 303; se corrigió solo la prueba, sin demostrar bug de aplicación. Cobertura nueva y parcial del POST de alta, no del ciclo completo de salas.

S8 y T12 siguen abiertos: faltan otros roles y límites, otras mutaciones, revisión visual PDF, accesibilidad AA, rendimiento, SMTP y scheduler. Este corte prevalece sobre los históricos donde difieran. `origin/feat/functional-completion` en `809043e` es publicación histórica; no acredita publicación de la unidad o pruebas nuevas.

## S8 — job 57 fallido: expectativa de redirección corregida, auditoría pendiente

Según el parent, job 57 FAILED solo en `redirect` del alta de sala, tras pasar GET, ausencia inicial, CSRF y validación nativa; matrícula 10/10, disponibilidad 8/8, recorridos previos y texto seleccionado PDF pasaron. No se observaron las trece auditorías finales y no se demuestra un bug de aplicación. El controlador llama `redirectTo('/salas/alta')` y el helper fija HTTP 303; la prueba exigía erróneamente 302. Se corrige a 303 conservando destino y demás aserciones. La vista contiene exactamente los campos admitidos y el botón submit no tiene nombre; el waiter filtra el POST, no el GET redirigido. No se ha ejecutado la nueva auditoría; S8 sigue parcial.

## S8 — alta de sala preparada, auditoría pendiente

Se prepara al final del recorrido un alta real con Directora activa y datos sintéticos, seguida de rechazo HTTP de cupo cero con CSRF; la validación nativa impediría ese envío desde el formulario. Se exigen redirección, mensaje y recarga, una fila y auditoría exactas y ocho checkpoints, con snapshots y contadores sin cambios tras el rechazo. La fuente registra `RegistrarSala` con detalle de texto, no JSON; se conservan las doce auditorías previas esperadas y se exige un total de trece. Cobertura nueva sin RED de defecto ni GREEN funcional: corresponde al parent ejecutar la auditoría aislada. S8 permanece parcial.

## S8 — checkpoint histórico: job 48 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 48 terminó exit 0 en 57 s. Disponibilidad de auxiliar pasó 8/8: guardado real, recarga de diez casillas con exactamente dos seleccionadas y rechazo de duplicado 422; snapshots de filas, auditorías y todos los contadores permanecieron sin cambios en el rechazo. Matrícula pasó 10/10; asistencia, edición clínica y comprobaciones finales pasaron. Se observaron exactamente 12 auditorías, preservando las 11 anteriores y agregando `ModificarDisponibilidad`; pasaron los recorridos anteriores y el texto seleccionado de los cuatro PDF. El parent informó limpieza del entorno aislado y espejo propio.

El dispatcher IPC atiende independientemente los seis checkpoints y exige todos. La discrepancia entre fecha MySQL y PHP afectaba al fixture: se corrigieron solo fechas sintéticas de custodia, matrícula e infantes usando PHP, manteniendo fecha SQL para marcas de tiempo SQL. Job 47 falló por un binding de fecha omitido y fue corregido. Los fallos de jobs 45 y 46 son históricos, no fallos actuales; se conservan abajo.

S8 y T12 siguen abiertos, sin aceptación de punta a punta. Permanecen pendientes la revisión visual PDF (sin rasterizador), la cobertura de todas las rutas y mutaciones, contraste, rendimiento, SMTP y scheduler. El esquema médico histórico del PDF es desconocido; no se afirma compatibilidad histórica. Este corte prevalece sobre los anteriores donde difieran.


## S8 — job 47 histórico: corrección del binding pendiente en ese corte

El parent informa que job 47 falló en la preparación del fixture con PDOException, antes del navegador. El diff muestra una causa concreta: al añadir un octavo placeholder de fecha a la sentencia compartida de infantes, la segunda ejecución conservó solo siete parámetros. Se añade la fecha PHP también para el aspirante; las sentencias modificadas de matrícula y asignación tienen el mismo número de placeholders y parámetros. La corrección no se ha ejecutado contra la DB ni acredita GREEN funcional; el parent debe repetir la auditoría. Se conservan las aserciones y S8 sigue abierto.

## S8 — job 46 histórico: ajuste del fixture pendiente en ese corte

Job 46 FAILED: el diagnóstico estructurado informó `database_matches_php=false`, `assignment_matches_php=false` y año coincidente; matrícula pasó 10/10. La custodia sintética usaba la fecha MySQL, pero `InfantAttendance::getActiveCustody` exige la fecha PHP: esto explica la falta de custodia del fixture para asistencia y la fila de comedor posterior ausente, sin demostrar defecto productivo. No se conoce el sentido de la diferencia solo por esos booleanos. Se prepara fecha PHP para alta, matrícula y asignación sintéticas; las marcas de tiempo SQL siguen comparándose con fecha MySQL. Un cruce de medianoche durante la ejecución sigue siendo límite.

Disponibilidad falló `save_redirect`; el log no contiene estado ni error de respuesta, por lo que su causa no está demostrada. El modelo protege las asignaciones activas futuras por día y turno; la selección cubre la mañana de la fecha PHP, pero la fecha anterior del fixture podía ser otra. Se conserva la aserción y se agrega diagnóstico limitado de estado y coincidencia booleana de errores constantes, sin cuerpos. El ajuste y diagnóstico no se han ejecutado funcionalmente; no se acredita GREEN ni 12 auditorías. S8 y T12 permanecen abiertos, junto con revisión visual PDF y demás cobertura pendiente. Publicación WIP solo con pendientes declarados; no implica cierre.

## S8 — job 45: corte histórico de intento fallido

Evidencia comunicada por el parent, no reejecutada aquí. Job 45 **FAILED**: disponibilidad guardó y recargó las diez casillas; el checkpoint del duplicado quedó bloqueado porque matrícula falló antes de solicitar 3/4 y el dispatcher exigía orden secuencial. Asistencia recibió 403 y no se registró; por ello faltó la fila sintética de comedor. La aserción conjunta de estado/fecha del expediente fue falsa: una diferencia de fecha es posible, no demostrada. No se acreditaron rechazo duplicado ni 12 auditorías finales.

El cambio solo de pruebas despacha independientemente los seis checkpoints, manteniendo la obligación de verificarlos y comparar snapshots y contadores; todavía no está GREEN. Job 46 estaba en curso al recibir este corte, sin resultado atribuido; el parent actualizará su resultado. Último GREEN completo: job 44, matrícula 10/10, 11 auditorías y texto seleccionado de cuatro PDF, no aceptación integral. Solo hay `pdftotext`; sin rasterizador disponible, la revisión visual PDF sigue pendiente. S8 y T12 permanecen abiertos.

## S8 — job 45 fallido: diagnóstico y repetición pendientes

Job 45 informó guardado y recarga de disponibilidad con diez casillas exactas, pero el checkpoint 5 agotó el plazo: matrícula falló antes de solicitar 3 y 4, mientras el dispatcher exigía el siguiente número secuencial. Se prepara despacho independiente por solicitud sin eliminar la obligación final de seis checkpoints ni la comparación de snapshots y contadores. No se verificó rechazo duplicado ni auditoría final de 12 eventos.

Asistencia informó timeout al buscar el formulario y auxiliar recibió 403; PDF comedor no tuvo fila sintética tras no registrarse asistencia. Matrícula confirmó feedback pero falló el predicado conjunto de estado y fecha. La causa raíz de esos fallos no está demostrada: el fixture usa CURRENT_DATE de MySQL y la aplicación fecha PHP; se preparan diagnósticos booleanos acotados de concordancia de fecha y componentes del predicado, sin datos ni cuerpos. No se asume cruce de medianoche. Queda pendiente auditoría real del parent y no se declara GREEN funcional ni cierre S8.

## S8 — disponibilidad preparada, auditoría pendiente

Se prepara guardado real de dos turnos por la auxiliar sintética, manteniendo cubierta la asignación de hoy, con recarga y comparación de diez casillas. El rechazo de duplicados se deriva del parser de fuente y se rodea de snapshots IPC de tablas, auditoría y contadores. La fuente identifica el legajo por sesión, sin ID en el formulario; el allowlist limita rol y campos. La persistencia esperada comprende diez filas y una auditoría adicional exacta (12 en total); el parent debe ejecutar la auditoría real. Cobertura nueva, sin RED de defecto ni GREEN funcional aún; S8 permanece parcial.

## S8 — último GREEN completo: job 44, matrícula (histórico parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 44 terminó con exit 0. El formulario real de matrícula del SuperAdmin sintético pasó 10/10 comprobaciones: identidad y año del fixture, CSRF, turno, validación nativa, redirección y feedback, y estado y fecha del expediente. El POST duplicado devolvió 409 con el mensaje exacto esperado y sin redirección; los checkpoints inmediatamente anterior y posterior conservaron filas, auditorías y todos los contadores sin cambios.

El estado final contiene exactamente la matrícula esperada, el cupo reducido y `estado_expediente=Activo`, con el campo separado `estado` sin cambios; se comprobó la auditoría exacta `MatricularInfante`. Hubo 11 auditorías finales: las diez anteriores más la nueva. Se preservó el snapshot de lista de espera; todos los recorridos previos y el texto seleccionado de los cuatro PDF pasaron, y se informó limpieza.

Esta es cobertura nueva, no una corrección de aplicación. El POST solo está probado parcialmente: éxito y duplicado para esa identidad y fixture, no todos los límites ni roles. La limitación final del recorrido de tutor permanece: no hay prueba de IPC allí. La revisión visual PDF y demás pendientes de S8 continúan abiertos; no se acredita cierre integral. Este corte conserva su alcance histórico; el estado del último intento figura arriba.

## S8 — matrícula preparada, auditoría pendiente

Se prepara al final de los recorridos un POST real de formulario para el SuperAdmin sintético y aspirante/sala existentes, seguido del rechazo de matrícula duplicada con los mismos identificadores y CSRF. La fuente valida cupo antes del duplicado: el fixture conserva ocho plazas después del éxito y espera 409 sin redirección con el mensaje exacto del ciclo. Los checkpoints inmediatamente adyacentes al rechazo comparan matrículas, sala, espera, infantes, auditorías y todos los contadores. El estado final espera una matrícula vigente con fecha, expediente activo, cupo reducido y una auditoría exacta adicional, conservando las diez anteriores y la lista de espera. No se ejecutó la auditoría integral ni se acredita éxito funcional; corresponde al parent. S8 continúa parcial.

## S8 — job 43, texto seleccionado de PDF (histórico parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 43 terminó exit 0. Sobre PDF reales y fixtures sintéticos, `pdftotext` confirmó para Directora DNI, nombre, tutor, escuela y grupo sanguíneo de la ficha de infante; en comedor pasaron la fecha y el oráculo estricto `-layout`, con una cabecera y una fila sintética Mañana 1/1/0; también pasaron los marcadores sintéticos anual e histórico. Son comprobaciones seleccionadas, no certificación de contenido completo.

Jobs 41 y 42 permanecen registrados como FAILED: el diagnóstico de la fila real identificó un oráculo de orden de extracción incorrecto, no un bug de aplicación demostrado. El worker informó PASS de casos negativos del parser estricto. Los recorridos anteriores siguieron en verde; exactamente diez auditorías finales, snapshots y filas de informes e historial sin cambios, y limpieza informada. Las comprobaciones reales exitosas por rol de jobs 40 y 43 prevalecen sobre la etiqueta estática desactualizada `historicalSuccess='pending_parent_audit'`.

Solo se dispone de `pdftotext`, sin herramienta visual PDF instalada: revisión visual pendiente; no se certifican accesibilidad AA ni contenido completo. S8 sigue abierto. Este corte prevalece sobre pendientes históricos donde difieran, sin borrar su historia.

## S8 — job 42: corrección del oráculo PDF de cocina, auditoría pendiente

El parent comunica que el diagnóstico `-layout` de job 42 identificó encabezados con Presentes, Estándar y Especiales y la fila sintética con Mañana y cifras 1/1/0, mientras `normalizedCountsMatch` fue false. La fuente productiva sitúa sala y turno antes de las tres cifras: el orden de extracción normalizada de la prueba anterior era incorrecto, no se demuestra un bug de aplicación. El oráculo preparado usa el texto `-layout` completo para exigir exactamente una cabecera de tabla y una fila sintética completa con 1/1/0, sin filtrar números adicionales; conserva la comprobación de fecha. La autocomprobación es sintética, no reemplaza la próxima auditoría del parent ni la revisión visual. S8 sigue parcial.

## S8 — job 41: diagnóstico de texto PDF de cocina pendiente

Según el parent, job 41 falló únicamente `kitchen_attachment_counts`: extracción y fecha, cinco marcadores de infante y marcadores anual e histórico pasaron; los 11 controles UI de asistencia y el baseline previo habían pasado. No se ha demostrado un defecto de aplicación ni números incorrectos. El fixture espera 1 presente, 1 común y 0 especiales; la vista PDF ordena las columnas Presentes, Menú Estándar y Menús Especiales, y la fila contiene sala y turno, no fecha. La expresión existente busca `Sala Sintetica`, `Mañana`, `1`, `1`, `0` consecutivos tras normalizar el texto, pero no se conserva la extracción del job para determinar si el orden de lectura difiere.

Se mantiene intacta la aserción fallida y se prepara diagnóstico `pdftotext -layout` para la próxima auditoría del parent: únicamente tokens permitidos de encabezado y fila sintética y resultado booleano de coincidencia, sin texto completo ni cuerpos. La siguiente ejecución debe distinguir orden de extracción de cifras erróneas antes de corregir la expectativa. No se ha ejecutado auditoría ni verificado contenido completo o presentación visual; S8 sigue parcial.

## S8 — contenido PDF preparado, prueba pendiente

Se preparan aserciones de texto extraído para Directora sobre ficha de infante, comedor y memorias anual e histórica, con marcadores de fixtures sintéticos; solo se informan resultados booleanos, no texto ni cuerpos. La ejecución integral y la confirmación de los cuatro PDF quedan pendientes del parent. El extractor instalado Xpdf se identificó con `pdftotext.exe -v` (versión 4.06, salida 99); requiere configurar `SGIEL_AUDIT_PDFTOTEXT` con su ruta absoluta. No se dispone de herramienta de rasterización: la revisión visual queda pendiente. No se declara completo S8 ni contenido verificado antes de ejecutar las aserciones.

## S8 — checkpoint vigente: job 40, PDF anual e histórico (parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 40 terminó exit 0 en DB aislada propia con fixtures sintéticos, incluido informe anual en estado aprobado y copia histórica. El PDF anual respondió 200 para SuperAdmin no directivo y Directora, y 403 para auxiliar; el histórico respondió 200 para Directora y 403 para SuperAdmin no directivo y auxiliar, conforme a las guardias esperadas de fuente. En los éxitos se comprobaron attachment e inline, nombre con año, MIME, disposición y firma PDF. Se conservaron las comprobaciones 404 esperadas para año ausente e historial ausente.

El parent verificó las comprobaciones reales: la etiqueta estática del driver `historicalSuccess='pending_parent_audit'` está desactualizada y no es autoridad sobre ese resultado. Se preservaron los snapshots de informes e historial, los flujos anteriores y exactamente diez auditorías; se informó limpieza. No se invocaron comandos de aprobación, generación de informes ni LLM; el estado aprobado era solo dato fixture. El contenido y la presentación visual del PDF siguen sin verificarse.

Job 40 supera el pendiente de éxito anual e histórico de job 39 sin borrar su historia. S8 permanece abierto: quedan UI, rutas y POST seguros y otros flujos, rendimiento, SMTP y accesibilidad global; no se acredita cobertura integral.


## S8 — éxito anual e histórico preparado, auditoría pendiente

Fixture sintético en MySQL aislado con estado aprobado solo como dato de prueba y copia histórica obtenida del registro completo. GET de PDF anual e histórico preparados para permisos, ambos modos, nombre y estructura; se preservan errores 404 con año e ID ausentes. Los snapshots de ambas tablas y las diez auditorías existentes deben verificarse en la ejecución única del parent. No se ejecutó aprobación, reapertura, generación ni LLM; no se acredita éxito funcional, contenido o presentación visual. S8 sigue parcial.

## S8 — checkpoint vigente: job 39, lectura de informes (parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 39 terminó exit 0; lectura de informes: SuperAdmin no directivo 12/12, Directora 13/13 y auxiliar 5/5. El PDF de auditoría respondió 200 en modos attachment e inline para SuperAdmin y Directora, y 403 para auxiliar. Se comprobaron MIME, disposición, firma y estructura básica; esto no certifica contenido ni presentación visual.

Sin fixture anual aprobado, el PDF anual respondió 404 con la constante exacta esperada para ambos roles administrativos y 403 para auxiliar. Sin versión histórica existente, Directora recibió 404 con el cuerpo exacto esperado, SuperAdmin no directivo 403 por guardia directiva y auxiliar 403. Son comprobaciones de error, no de éxito anual o histórico. No se generaron informes ni se invocaron LLM o servicios. Se informaron exactamente diez auditorías, snapshots sin cambios y limpieza.

S8 sigue parcial: el éxito anual y el histórico requieren un informe sintético aprobado y un fixture de historial; no se acredita cobertura integral de informes. Este corte prevalece sobre preparaciones y checkpoints históricos donde difieran.

## S8 — lectura de informes preparada, auditoría pendiente

Se prepara lectura GET aislada posterior a los diez eventos: PDF de auditoría en modos adjunto e inline para SuperAdmin y Directora, denegado a auxiliar; se reutiliza el verificador de metadatos, firma y EOF sin registrar cuerpos. Memoria anual sin fixture aprobado espera 404 con mensaje exacto para roles administrativos y 403 para auxiliar; no es un defecto. La tabla `annual_report_reopenings` figura en el esquema del fixture y no se crea fixture histórico: Directora espera 404, SuperAdmin no directivo 403 por guardia y auxiliar 403 por ruta. Una respuesta 503 no se considera éxito: debe investigarse disponibilidad real de tabla. No se generan informes ni se invoca Ollama o SMTP. La ejecución real y preservación de snapshots y diez auditorías corresponden al parent; éxito histórico y anual, contenido e identidad y presentación visual siguen pendientes. S8 continúa parcial.

## S8 — checkpoint vigente: job 38, PDF de infantes y comedor (parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 38 terminó exit 0 en MySQL con el recorrido completo. Las comprobaciones PDF fueron SuperAdmin no directivo 18/18, Directora 24/24 y auxiliar 18/18. La plantilla en blanco y la ficha de infante respondieron 200 en modos attachment e inline para los tres roles; comedor respondió 200 para Directora y 403 para los otros dos, conforme a la expectativa derivada de fuente. Se preservaron los demás flujos, con exactamente diez auditorías y limpieza informada. Las comprobaciones PDF abarcan metadatos, firma y estructura básica, no contenido visual ni identidad completa.

Los jobs 35–37 observaron 503 reales en la ficha; el diagnóstico de ejecución con `0exceptions[]` no identificó la causa. La fuente y la regresión sí la identificaron: la corrección productiva `0567055c` sustituye `fm.obra_social` y `fm.observaciones_generales` por alias NULL porque esas columnas no existen en el esquema canónico, sin escribir el esquema de DB. El esquema histórico es desconocido; no se afirma compatibilidad histórica. El worker inicial agotó tiempo y dejó trabajo parcial: no se registró RED del nuevo contrato aislado. El contrato obtuvo GREEN 17/17; la verificación independiente también dio PASS 17/17 con Dompdf real y SQLite. El contrato aislado comprueba escape HTML y banderas clínicas, no el aspecto visual global del PDF.

Revisión nativa `review-b8a2ee8527c3f364`: cerrada y aprobada, dos lentes consumidas; dos WARNING no bloqueantes de carácter informativo. Se registran literalmente las afirmaciones, ambas en `controllers/InfantController.php:28`:

> R1-medical-data-omitted: The infant dossier query now replaces existing medical fields with NULL, so generated infant dossiers no longer include the stored social-insurance and general-medical-observation values. This is a concrete data-loss regression for any valid dossier request that previously exposed those fields.

> R3-001: The candidate replaces the infant's persisted medical insurance and general medical observations with SQL NULL values for every dossier PDF. A valid record containing either field will now render those values as absent, regressing the baseline behavior and potentially omitting medical information from the exported dossier.

Estas afirmaciones se conservan sin descartarlas: el esquema canónico carece de esas columnas y no se inspeccionó historia de esquema; por tanto la existencia previa de tales valores en otros esquemas no queda establecida por esta evidencia. No se reabre ni corrige el recibo de revisión.

S8 sigue abierto: restan contenido e identidad completos y presentación visual de PDF, otros flujos y rutas, rendimiento, SMTP y accesibilidad global. Este corte prevalece sobre pendientes históricos sin borrarlos; no certifica cobertura integral.


## S8 — job 36: diagnóstico PDF pendiente

Según el parent, la ficha PDF real respondió 503 para los tres roles; la plantilla en blanco y comedor para Directora respondieron 200. Se trata de un fallo observado, no de una causa demostrada ni de un defecto temporal confirmado. Se prepara lectura redacted del stderr propio del servidor antes de su limpieza, incluso si falla el driver: solo clases permitidas, SQLSTATE, código y posible identificador de columna desconocida; no se emiten mensajes, SQL ni rutas. El log de excepciones capturadas no identifica la solicitud, por lo que cualquier correlación requiere cautela. Las expectativas permanecen intactas; diagnóstico y auditoría siguiente pendientes del parent. S8 sigue parcial.

## S8 — job 35: diagnóstico PDF pendiente

El parent comunica que la plantilla pasó 8 comprobaciones por cada rol, pero `infant_attachment_status` falló en los tres sin informar el estado real; el job no prueba la causa ni permite concluir denegación o error 500. Se prepara instrumentación acotada de estado, MIME y categorías constantes sin registrar cuerpos, rutas de excepción ni argumentos; cada solicitud PDF continúa independientemente tras un fallo y mantiene la expectativa original. La fuente de la vista acepta fecha nula y el controlador captura errores de cálculo de edad: no se demostró un campo faltante del fixture ni una causa del fallo. La próxima auditoría, stderr del servidor controlado y snapshots corresponden al parent; contenido, identidad y presentación visual siguen sin verificar. S8 permanece parcial.

## S8 — lectura PDF de infantes y comedor preparada, prueba pendiente

Se prepara un recorrido GET para las tres identidades después de la asistencia: plantilla y ficha de infante por `id` y comedor por fecha del servidor y turno `Manana`. La fuente permite ambos PDF de infantes también al rol pedagógico, con proyección que incluye información médica; comedor requiere Directora activa. Las respuestas previstas comprueban modo adjunto y `inline=1`, MIME, nombre seguro y firma básica, sin registrar cuerpos. No se dispone de extractor PDF identificado: identidad, contenido y presentación visual no están verificados. La visibilidad y foco de enlaces son observaciones, no defectos confirmados. La ejecución real, las diez auditorías y el snapshot preservado quedan pendientes del parent; S8 sigue parcial.

## S8 — checkpoint vigente: job 34, exportaciones de personal (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 34 terminó exit 0. La lectura de exportaciones obtuvo SuperAdmin no directivo 18/18, Directora 18/18 y auxiliar 3/3, incluidas las comprobaciones de denegación. Las rutas reales comprobadas fueron GET `/personal/plantilla-pdf`, `/personal/exportar-pdf` y `/personal/exportar`.

El CSV se comprobó con filtro acotado al DNI sintético `90000001`, encabezado, fila e identidad; no hubo columnas de credenciales y `credentialColumnPresent` fue `false`. En los PDF se comprobaron MIME, cabecera de disposición y estructura básica `%PDF` y EOF: esto no certifica renderizado visual. Se comprobó foco visible en los tres enlaces, sin activarlos ni demostrar navegación. No se registraron contenidos ni credenciales.

El array `findings` del driver contiene `INFORMATION`, `visible: true` y `credentialColumnPresent: false`: son observaciones, no defectos ni bugs nuevos. Se preservaron todos los recorridos anteriores y snapshots exactos; hubo exactamente diez auditorías y se informó limpieza.

S8 sigue parcial: restan otros PDF, su comprobación visual, casos límite de exportación y otros recorridos, además de rendimiento, SMTP y accesibilidad global. No se afirma cobertura integral de las 94 rutas. Este corte prevalece sobre pendientes de cortes anteriores sin borrar su historia.

## S8 — exportaciones de personal preparadas, auditoría pendiente

Se preparan GET autenticados en contexto aislado para plantilla PDF en blanco, CSV y nómina PDF filtrados por DNI sintético `90000001`. Se comprueban autorización por rol, metadatos y estructura básica sin registrar cuerpos ni credenciales; la firma PDF no acredita validez visual. La fuente define la plantilla sin persona, sin mutaciones ni auditorías, y exportaciones de lectura; la comprobación real de snapshots y diez auditorías queda pendiente del parent. La ejecución real, la identidad exportada y la descubribilidad de enlaces aún no están acreditadas. S8 sigue parcial; no se afirma cobertura integral de PDF.

## S8 — checkpoint vigente: job 33, lectura de cuentas (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 32 comprobó los formularios de lectura de cuentas por rol, pero confirmó `bare_denial` en restablecimiento para SuperAdmin no directivo y auxiliar. Tras la corrección `8c7b2f1`, job 33 terminó exit 0, sin hallazgos de cuentas y con todas sus comprobaciones aprobadas. La lectura cubrió cambio de contraseña por las tres identidades y restablecimiento con fixture: Directora accede al formulario y SuperAdmin no directivo y auxiliar reciben la denegación correspondiente. Recuperación anónima se examinó solo por metadatos; no se enviaron POST de cuentas ni se registraron valores de credenciales.

La corrección presenta la denegación HTML compartida y preserva autorización, lecturas, JSON y el comportamiento genérico. El contrato HTTP obtuvo 38/38 tanto por parent como por writer y autenticación 19 comprobaciones aprobadas por writer. El parent confirma además 38 comprobaciones HTTP e integración real completa de navegador en job 33, exactamente diez auditorías, preservación de comprobaciones anteriores y limpieza.

Revisión nativa `review-4886b0557df0cc5f`: cerrada y aprobada, dos lentes consumidas (riesgo y confiabilidad), sin advisory. El verificador independiente dio PASS estático, pero ejecución NO DISPONIBLE: setup agotó 60 s y el intento con PATH limpio malformado terminó exit 127 (entorno Files/OpenSSH), sin ejecutar PHP ni comprobación alguna; no queda presupuesto de reintento. Esto no constituye certificación independiente de ejecución.

S8 sigue parcial: no se realizaron escrituras de cuentas; quedan SMTP, rendimiento, accesibilidad global y rutas y flujos restantes. Este checkpoint prevalece sobre afirmaciones pendientes de los cortes históricos inferiores sin borrarlas; no acredita cierre integral.


## S8 — denegación de restablecimiento, prueba de navegador pendiente

Job 32 confirmó denegación desnuda para SuperAdmin no directivo y auxiliar en `/personal/restablecer-cuenta`. La guardia existente presenta ahora el 403 HTML compartido sin cambiar predicado, orden, CSRF ni mensaje plano. Contrato HTTP con stubs: RED 32/38, GREEN 38/38; verifica ausencia de llamadas de reset y estado sintético intacto, formulario GET y rechazo CSRF. No ejecuta POST de restablecimiento ni acredita navegador real o integración completa; verificación independiente y job 33 pendientes del parent. S8 permanece abierto.

## S8 — lectura de cuentas preparada, prueba real pendiente

Se prepara lectura GET de `/cambiar-contrasena`, `/personal/restablecer-cuenta?id=fixture` y `/recuperar-contrasena` para las tres identidades y recuperación en contexto anónimo aislado. El fixture de personal es Directora activa con usuario activo; la política de reset exige Directora activa, por lo que SuperAdmin no directivo y auxiliar esperan 403 desnudo existente. El cambio normal renderiza formulario 200: el controlador actual no redirige por `debe_cambiar_password=0`. Recuperación pública se despacha antes de autenticación incluso con sesión. Se comprueban metadatos sin registrar valores, enviar formularios ni capturar estas pantallas. La auditoría real y sus resultados quedan pendientes del parent; no se acredita cobertura todavía y S8 sigue abierto.

## S8 — checkpoint vigente: job 31, lectura de personal (alcance parcial)

Evidencia de ejecución real comunicada por el parent, no reejecutada en esta edición: job 31 terminó exit 0. Lectura de personal: SuperAdmin no directivo 3/3 (ficha GET 200, baja GET 200, PIN GET 403); Directora 13/13 (el enlace de fila abre tarjeta rápida, modal PIN con metadatos, ficha completa GET 200 renderizada, baja GET 200 renderizada y PIN GET 200 con metadatos del formulario); auxiliar 3/3, las tres respuestas 403. La tarjeta rápida no ofrece enlace a la ficha completa: es una brecha intencional de descubribilidad, no una ruta ausente.

No se envió POST de baja ni PIN, ni se registraron credenciales o capturas de ellas. Se preservaron los demás recorridos y comprobaciones, con exactamente diez auditorías finales y limpieza informada. La matriz canónica de 27 GET y sus estados por rol se conserva; este recorrido específico con fixture no sustituye esa matriz ni demuestra escrituras.

S8 sigue abierto: exportaciones, reactivación con fixture inactivo, pantallas de cuentas y otras rutas GET quedan pendientes de determinar posteriormente, además de otros flujos, rendimiento, SMTP y accesibilidad global. Este checkpoint prevalece sobre preparaciones y cortes históricos inferiores cuando difieran; no acredita cierre integral.

## S8 — reconciliación de GET y recorrido preparado

Job 30 comunicado por el parent conserva la matriz de 27 rutas × tres identidades, con estados esperados; la tabla canónica distingue esas cargas GET de POST y flujos profundos. Ya incluía /personal/alta, /infantes/alta y /infantes/matricular; no son rutas nuevas. La ficha de personal con ID fixture ya se cargó tras editar en job 23; el enlace de fila abre tarjeta rápida, que carece de enlace a ficha completa.

Se prepara, sin ejecutar ni adelantar resultados, un único recorrido de lectura de personal. Lote nuevo de rutas fuera de la matriz genérica: /personal/ficha?id=fixture (GET ya cubierto tras edición, nueva comprobación de descubribilidad), /personal/baja?id=fixture y /personal/pin?id=fixture (renders GET no cubiertos por dicha matriz). Fuente: baja solo ejecuta mutación con save; PIN exige Directora activa y solo genera credenciales con save. Directora espera 200 y formularios; SuperAdmin no directivo espera 200 ficha/baja y 403 PIN; auxiliar espera 403 en las tres por router. La tarjeta abre modal PIN, mientras GET de PIN se consulta directamente; no se envía formulario, no se captura pantalla ni texto de credenciales. Exportaciones y reactivación sin fixture inactivo se difieren. Auditoría real y resultados nuevos pendientes del parent; S8 sigue abierto.

## S8 — checkpoint vigente: job 30 (alcance parcial)

Evidencia de la ejecución real comunicada por el parent, no reejecutada en esta edición: job 30 terminó exit 0; disponibilidad móvil obtuvo 4/4 comprobaciones y clasificación `all_controls_reachable`. Las diez casillas semanales recibieron foco visible de 3 px sólido púrpura y, tras desplazamiento explícito centrado, quedaron estrictamente dentro del viewport, sin recorte por ancestros (`ancestorClipping: false`). La medición inicial tras esperar fuentes informó cero fuera; la matriz aún informó tres fuera en una medición anterior a la estabilización de fuentes y layout. Esa discrepancia no confirma un defecto de producto y esta evidencia no justifica cambiar CSS productivo.

Job 28 terminó exit 0 pero su lista vacía y cero controles fuera produjeron un PASS vacuo, no prueba de alcanzabilidad. Job 29 sí enfocó las diez casillas, pero el desplazamiento mínimo nativo dejó Viernes 2 con bottom 844.390625 frente a viewport 844: el fallo estricto por 0.390625 px fue una suposición de la prueba, no inaccesibilidad confirmada. El desplazamiento explícito real de job 30 aporta la comprobación posterior; se conservan ambos antecedentes y sus límites.

Las capturas existentes de la matriz se restauraron exactamente antes de job 30; la ejecución real incluyó 22 capturas. Se preservaron las demás comprobaciones: clínica 13/13, asistencia 11/11, ediciones de infante y personal 7/7 cada una, y exactamente diez auditorías; se informó limpieza. No se atribuye un hash al próximo commit, a cargo del parent.

S8 sigue abierto en su conjunto: restan rutas, mutaciones y otros flujos, rendimiento, SMTP y accesibilidad global; no se certifica cobertura integral ni accesibilidad general. Los cortes inferiores son históricos y este checkpoint prevalece donde difieran.


## S8 — disponibilidad móvil: job 29 y prueba explícita pendiente

Job 29, evidencia JSON comunicada por el parent: las diez casillas recibieron foco y todas quedaron horizontalmente dentro de 390 px; ocho comprobaciones restantes pasaron. Viernes 2 quedó con bottom 844.390625 frente a viewport 844 tras el desplazamiento mínimo nativo de foco. El criterio estricto anterior falló por 0.39 px: no demuestra inaccesibilidad ni defecto de producto, pues la persona puede desplazar la página explícitamente y la solicitud original era alcanzabilidad horizontal. Se conserva como historia, sin corregir CSS para esa suposición.

El recorrido preparado ahora conserva rectángulos antes y después del foco, realiza desplazamiento explícito centrado y mide tras dos frames, sin tolerancia; informa necesidad de desplazamiento, límites de ancestros recortadores y estilo de foco. Solo clasifica alcanzables los diez controles comprobados. La ejecución real queda pendiente de la auditoría única del parent; un fallo explícito requeriría análisis, no se anticipa defecto. No se agregan capturas. S8 sigue abierto.

## S8 — disponibilidad móvil: prueba preparada, ejecución pendiente

Job 28, comunicado por el parent, terminó exit 0 pero el recorrido informó cero controles fuera y una lista vacía; su PASS vacuo no demuestra alcanzabilidad ni desplazamiento contenido, mientras la matriz registró tres fuera. Se corrigió el recorrido de solo lectura a 390 px para esperar fuentes y layout, registrar el conteo observado y probar todas las casillas semanales mediante foco, sin activarlas ni enviar el formulario. Exige una lista no vacía y completa y comprueba desplazamiento cuando corresponde. La clasificación depende de la próxima auditoría real del parent; todavía no se afirma accesibilidad ni defecto. El nuevo recorrido no genera capturas; el driver conserva las capturas existentes de otros recorridos. S8 permanece abierto.

## S8 — checkpoint histórico: job 27 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 27 terminó con exit 0 y asistencia UI 11/11 PASS. El recorrido real utilizó GET nativo, sala y custodia sintéticas, CSRF y planilla; seleccionó Presente, envió el POST y comprobó redirección y éxito. El enlace a comedor conservó fecha y filtro Mañana; se observaron 1 presente, 1 ración estándar y 0 especiales, además de la identidad en historial.

El estado final comprobado contiene exactamente una asistencia, un evento y una orden; hay exactamente dos auditorías nuevas, `Emitir Orden Comedor` y `Tomar Asistencia`, y diez auditorías totales exactas. Se preservaron los inicios de sesión, tutor y ediciones clínicas anteriores. Clínica sigue 13/13 PASS: para el rechazo comprobado, filas clínicas, auditorías y TODOS los contadores permanecieron sin cambios, con el alcance específico del job 26 conservado abajo.

El fixture sintético asigna explícitamente custodia a la auxiliar: por ello `aux/asistencia` espera ahora 200, frente al 403 de la línea base anterior sin esa custodia. Es una corrección del contexto del fixture, no un cambio de autorización. El timeout del writer se recuperó como trabajo parcial validado estáticamente antes del job 27 del parent; no se atribuye RED ni ejecución funcional inventados. Esta unidad documental no cambia código productivo.

S8, T9 y T12 siguen abiertos: no se declara completa la auditoría de las 94 rutas ni de las 61 plantillas, ni certificación de accesibilidad; restan otros flujos, componentes clínicos, rendimiento y SMTP. En móvil, las tres acciones de disponibilidad aún requieren verificación real: podrían usar desplazamiento horizontal contenido; no se declara defecto. Los checkpoints inferiores son históricos y el presente prevalece donde difieran.

## S8 — checkpoint histórico: job 26 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición; este corte prevalece sobre los estados pendientes de cortes anteriores. Job 26 terminó exit 0: clínica 13/13, incluida la restricción nativa inicial por fecha de aplicación obligatoria ausente. Tras completar la fecha, el nombre de vacuna en espacios pasó la validación nativa y el servidor respondió 409 con el mensaje exacto `Nombre de vacuna y dosis son obligatorios.`. Los snapshots IPC antes y después del rechazo comprobaron sin cambios las filas clínicas especificadas, auditorías y TODOS los contadores `AUTO_INCREMENT`; no se extiende esa garantía a otros rechazos. La identidad final exacta de ficha y vacuna y sus auditorías se comprobó, con ocho eventos completos.

Job 25 permanece registrado como fallido: no hubo POST por faltar la fecha de aplicación requerida; no demuestra defecto de la aplicación. La evidencia del job 26 supera la mención anterior de rechazo clínico pendiente sin borrar ese historial. Se preservaron las comprobaciones previas de navegación, tutor y GET, y las ediciones de infante 7/7 y personal 7/7. La ficha completa de personal se verificó después de editar; sigue faltando únicamente su enlace desde la tarjeta rápida.

S8 y T12 siguen abiertos: faltan escrituras de asistencia, otros componentes clínicos, accesibilidad global, rendimiento y SMTP, además de otras superficies; no se afirma cobertura de las 94 rutas. En móvil, tres acciones de disponibilidad quedaron fuera de las métricas: no se confirma aún un defecto. El commit de las nuevas pruebas unitarias clínicas corresponde al parent.

## S8 — clínica sintética y rechazo pendiente (corte histórico, superado por job 26)

Job 24, evidencia comunicada por el parent: PASS, clínica 7 comprobaciones, filas exactas, ocho auditorías y snapshot final preservado. No acredita el rechazo clínico. Job 25 falló por timeout esperando el POST después de `rejection_form_identity_csrf`; checkpoint 1 reconocido y checkpoint 2 no alcanzado. No demuestra defecto de producto. La fuente muestra que el estado predeterminado Aplicada hace obligatoria la fecha de aplicación y el driver no la llenaba; el nombre en espacios satisface `required` nativo. Se corrige el fixture para comprobar esa invalidez inicial, completar la fecha y conservar el botón real; la hipótesis requiere confirmación en la única auditoría del parent. Dos checkpoints IPC comparan filas clínicas, infante, auditorías y todos los contadores antes y después; 409, mensaje exacto y preservación siguen pendientes. S8 permanece parcial.

## S8 — checkpoint histórico: jobs 19–23 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición; este corte prevalece sobre las afirmaciones de estado de los cortes históricos inferiores. Job 23 terminó exit 0: edición de infante 7/7 y personal 7/7; la ficha completa de personal se comprobó mediante POST, redirección, respuesta 200 y valor tras recarga. El enlace desde la tarjeta rápida sigue ausente: es un límite de descubribilidad, no ausencia global de cobertura de la ficha. El driver permite POST solo a los dos IDs de fixture en las rutas correspondientes.

El estado final de DB2 preservó los deltas exactos de campos y todos los demás fixtures. Hubo exactamente seis auditorías: tres login, una creación de tutor y dos ediciones, con actor, tabla, ID, acción, detalle e IP comprobados. El snapshot prueba estado final, no contadores por cada rechazo ni una garantía más amplia. Jobs 20 (selector) y 21/22 (expectativa equivocada de tres auditorías totales al olvidar login) permanecen registrados como fallidos; no son bugs demostrados de la aplicación.

Job 19: corrección SVG en `78d35ad`, contrato de render 6 comprobaciones y desaparición de los errores reales de consola tanto en dashboard como en admin. Revisión nativa `review-7c3d37e49ca16f39` cerrada y consumida (burned), con un advisory no bloqueante íntegro:

- R3-dashboard-svg-contract-coverage: The new contract verifies only the synthetic dashboard render with an empty layout and two counts of synthetic spaces. It does not exercise the normal dashboard layout, real data shapes, or browser SVG rendering, so it can pass while integration-specific rendering regressions remain undetected.

En los 81 GET no hubo denegaciones desnudas ni estados inesperados. Job 23 todavía etiqueta el 400 esperado de baja como `browser_errors`; no es un bug confirmado. Auditoría parcial: siguen pendientes escrituras clínicas y de asistencia, las demás de las 94 rutas, contraste, rendimiento y SMTP, entre otras superficies. No se declara completo S8 ni T12. Último commit comunicado `78d35ad`; el siguiente commit del harness corresponde al parent.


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

S8. Solicitud humana exacta:

> Auditá SGIEL de punta a punta, tanto técnicamente como en UX/UI. No te limites a las pruebas existentes: recorré las pantallas y los flujos reales por rol. Buscá pantallas blancas, errores, botones faltantes o inaccesibles, navegación confusa, formularios defectuosos, problemas de responsive, accesibilidad e inconsistencias visuales. Primero inventariá las pantallas, roles y flujos actuales y armá un plan de cobertura. Después ejecutalo, documentá los hallazgos y corregí los defectos confirmados por prioridad. Usá datos aislados para operaciones que escriban. Preservá cambios ajenos y no modifiques datos de trabajo, permisos ni reglas de negocio para hacer pasar pruebas.
>
> Para reorganizaciones importantes, mostri una propuesta visual antes de implementarla. Consultame solamente decisiones de producto, accesos faltantes u operaciones riesgosas. Actualizá los documentos existentes y separá los cambios en commits, sin push. Informá qué revisaste, qué corregiste y qué sigue sin comprobarse.

## Tasks

## S8 — SVG de dashboard, alcance parcial

Job 18 informó errores SVG `height="auto"` en `/` y `/admin`. El gráfico conserva viewBox y ancho responsive y usa `height: auto` en estilo, sin atributo SVG inválido. Contrato de render sintético de la vista completa con layout vacío: RED 8 comprobaciones, 4 fallos; GREEN 6 comprobaciones, 0 fallos (el número varía al retirar el atributo). No sustituye verificación en navegador ni cierra la auditoría S8.

## S8 — evidencia consolidada por subunidad

Evidencia comunicada por el parent; no implica cierre global de S8 ni de T12. Los cortes históricos inferiores conservan su contexto y quedan superados donde difieran del presente.

- Diseño y sincronización `fc6fb41`, tres alternativas; elección humana literal ya registrada abajo: «Barra lateral — recomendada para escritorio», propuesta 02.
- `62f6c01`: harness poblado; infantes 14/14, personal 10/10, ficha completa de personal pendiente; tutor 12/12 y auxiliar 3/3, alcances acotados.
- `beb38f8`: sidebar PHP 56/56, navegación 77/77 y nueva navegación 15/15; primer Escape RED 13/15, corrección GREEN 15/15. Risk 3 `review-c8ff62572673edc9` cerrado, aprobado y consumido (burned), con tres claims no bloqueantes íntegros en `docs/evidencias/ux-current-checkpoint.md`.
- `893c161`: middleware HTML 19/19; Risk 2 `review-6f3e82c43bf588a8` cerrado con dos claims no bloqueantes de mantenibilidad de pruebas, íntegros en el checkpoint.
- `eabd0b5`: cinco denegaciones de controladores, 28/28 incluyendo Accept q=0; Risk 2 `review-355b038af92cf147` cerrado sin claims.
- `3be9379`: denegaciones restantes de asistencia y alertas 25/25; Risk 2 `review-bf57857bc2abb8ee` cerrado sin claims.

Job 17: matriz de 81 GET por tres identidades, sin `bare_denial`; 403 esperados con título, main y enlace de retorno; sin hallazgos high. Job 18: mismos GET y recorridos en verde según parent; clasificación de consola pendiente de parseo, sin inventar resultados adicionales. Errores de consola de `/` y `/admin` aún sin clasificar; baja sin ID devuelve 400 esperado por recurso, no defecto. Los contratos HTTP preservados suman 72/72 (25+28+19). Tutor 26/26 PASS del parent; preparación independiente del fixture falló con `no such table` y `unlink` booleano, sin defecto de aplicación demostrado ni borrar ese fallo.

Las 22 capturas sintéticas siguen no rastreadas y no seleccionadas para Git, no versionadas. S8 continúa abierto: escrituras ampliadas aisladas, rendimiento, SMTP, contraste, ficha completa de personal y demás cobertura pendientes. No hay decisión de producto detenida.


## S8 — cinco denegaciones restantes, alcance parcial

Las cinco guardias de revisión de ausencias, comedor, asistencia y ambas alertas usan el render 403 sin terminar la ejecución; los predicados y mensajes se preservan. Contrato HTTP aislado con stubs: RED 18/25, GREEN 25/25; contratos previos 28/28 y 19/19. No acredita navegador real, dispatcher ni integración completa; S8 sigue parcial y requiere verificación independiente.

## S8 — denegación de elegibilidad en controladores, alcance parcial

Cinco guardias presentan 403 HTML y conservan el mensaje plano para clientes JSON y genéricos, sin cambiar CSRF ni predicados. Contrato HTTP aislado de controladores con stubs: RED 17/22, GREEN 22/22; middleware 19/19 y tutor 26/26 tras incluir explícitamente el helper para pruebas sin autoload. No acredita navegador real, dispatcher ni integración completa; S8 sigue parcial y requiere verificación independiente.

## S8 — denegación de rol, alcance parcial

El middleware presenta una página 403 accesible para solicitudes que anuncian `text/html`; conserva el cuerpo exacto `Acceso denegado.` para clientes JSON y genéricos. Contrato HTTP aislado sin base: RED 13/19 y GREEN 19/19, con restricciones de vista previa, rol efectivo, acceso permitido y redirección de invitado; navegación directiva 77/77. Lint de los tres PHP exitoso. No acredita navegador real posterior, integración completa ni verificación independiente; S8 permanece parcial y el parent decide revisión y commit.

## S8 — dirección visual seleccionada

La persona seleccionó «Barra lateral — recomendada para escritorio», `design/sgiel-audit-navigation/02-barra-lateral.html`; las otras propuestas permanecen como alternativas, no como dirección aprobada. La implementación lateral sigue parcial: se agregó encabezado compacto con estilos acotados y se preservaron las acciones existentes en fuente; contrato de render 56/56 y navegación por rol 77/77. Faltan comprobaciones en navegador real por rol, teclado, interacción de submenús, responsive, tema y capturas visuales, además de verificación independiente del shell compartido. La prueba de render no sustituye esa evidencia ni cierra S8.

## S8 — navegación compartida: prueba acotada

En navegador aislado, Directora a 390 y 1440 px: RED 13/15, fallaron `first_escape_navigation_open` y `first_escape_trigger_focus`; GREEN 15/15 tras ceder Escape al manejador existente cuando `.nav-item.is-open`. Ambas ejecuciones `php tests/fixtures/full-app-isolated-runtime.php --audit --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe` terminaron exit 0 y reportaron limpieza del proceso y espejo; exit 0 por sí solo no representa las comprobaciones JSON. Infantes 14/14 y personal 10/10 en ambas, con detalle completo de personal aún no cubierto. El título comprobado es el `<title>` no vacío, no su visibilidad visual. No se ejecutó la suite T3; S8 sigue parcial y requiere verificación independiente.

## S8 — actualización vigente del parent

Job 10: auditoría real exit 0 en 23 s, tres identidades, 27 rutas y 81 GET; alta de tutor en navegador 12/12 PASS. Tres correcciones verificadas acotadamente: activo 7/7, navegación 77/77 y tutor 26/26, cada una por writer, independiente y parent; tutor además 12/12 en navegador real. Detalles y límites en la matriz y checkpoint. S8 continúa parcial: siguiente superficie, flujos poblados de infantes y personal con datos sintéticos; faltan permisos, clínica, búsqueda, errores, responsive, contraste y demás cobertura. Propuesta visual importante requiere sistema de diseño vigente o solicitud de sincronización de fuentes obsoletas; aún no se consultó al usuario.

El parent prevé commits por unidades: infraestructura (dos archivos nuevos y plan/matriz, cantidad total por confirmar), activo y prueba, navegación y prueba, tutor controlador/vista y prueba. Mantener documentación junto al comportamiento: inicialmente infraestructura y tres documentos de evidencia; pies posteriores tras commits. Sin hashes atribuidos.

## Auditoría integral nueva — S8

1. **Inventario y aislamiento:** actualizar matriz de rutas, roles, variantes de política y plantillas; preparar clon mínimo y MySQL descartable con identidad y límites verificables, nunca base de trabajo.
2. **Recorridos reales por rol:** navegador sobre aplicación completa aislada; lectura y escritura sintéticas, estados, errores, teclado, accesibilidad, 320/768/1440 y zoom 200%, PDF, responsive y permisos; registrar pruebas y NOT RUN.
3. **Priorizar y corregir:** reproducir hallazgos, impacto y evidencia; corregir por prioridad con regresiones públicas, sin alterar negocio ni permisos. Respetar límites y ciclos agotados de T3/T7/T8/T11.
4. **Propuesta y entrega:** presentar propuesta visual antes de reorganizaciones importantes; conservar evidencia y separar commits por unidades mediante parent, sin push. Consultar decisiones de producto, acceso faltante u operaciones riesgosas.

Estado S8: **parcial** en las cuatro actividades. Inventario y aislamiento con smoke real acotado; recorridos reales parciales; tres defectos confirmados corregidos con regresiones acotadas; propuesta visual y entrega pendientes. Matriz canónica y niveles de evidencia en `docs/evidencias/ux-view-trace.md`; resultados y límites en `docs/evidencias/ux-current-checkpoint.md`. La siguiente unidad es poblar datos sintéticos y recorrer flujos reales de infantes y personal, más contraste y teclado en formularios; reorganización mayor requiere propuesta visual previa. No se reinician ciclos históricos ni se certifica la auditoría completa.


Checkpoint de preservación `50bca78`: todo el trabajo pendiente de fuente, pruebas y documentación quedó guardado, no certificado; las exclusiones no rastreadas permanecen intactas. La columna Commit indica procedencia, no aprobación ni cierre. El assessment nativo del parent está disponible: riesgo alto, `baseRef 4c3758c`, `committedOnly`, 38 rutas y 1601 líneas cambiadas, `reviewDue true`, `candidateConsumed false`; no es aprobación, START ni linaje. El proveedor 5.0.0 identificó Git anidado no linked worktree en `odd/scratch/module4-cu50-cu51-verifier/`, incluso con committed-only y exclusión de no rastreados. La persona eligió ignorar solo esa carpeta; una línea de mantenimiento en `.gitignore` pasó `git check-ignore` exit 0, sin mover ni eliminar archivos. El ejecutable 5.0.0 funciona por ruta absoluta desde la instalación autorizada de solo lectura, aunque sigue ausente del PATH. No se ejecutó revisión masiva por pruebas pendientes y checkpoint sobredimensionado de 1528. No se reinician presupuestos ni se repiten pruebas fallidas.

| Unidad | Specs | Ruta | Estado | Commit |
|---|---|---|---|---|
| T1 PDF: estado y resumen completo | S1, S2 | writer + parent spot-check | done_render_scoped — evidencia en `docs/evidencias/personnel-pdf-filter-contract.md`; binario pendiente T10 | 1f56c59 |
| T2 Historial de seguros accesible | S1, S2 | writer + parent spot-check | done_keyboard_scoped — evidencia `docs/evidencias/insurance-history-keyboard-contract.md`; zoom nativo pendiente T8 | aee3162 |
| T3 Foco en modal global | S1, S2 | writer + verifier independiente; Risk 3 | blocked_exhausted — PRESERVE 9/10; reversión parcial de tres líneas de transición aprobada, sin prueba funcional posterior ni certificación de foco; revisión pendiente y ciclo sin reiniciar, ver `docs/evidencias/modal-focus-contract.md` | 50bca78 (estado anterior, sin certificar) |
| T4 Integración final y evidencia | S1, S2, S3, S4 | writer + verifier; parent spot-check | partial_blocked_dependencies — corte no final en `docs/evidencias/ux-current-checkpoint.md`; sin cierre ni prueba fabricada | 50bca78 (corte previo) |
| T5 Inventario y trazabilidad | S3, S4 | writer + verifier | done_static_verified — evidencia independiente del parent `mwwsq64v-15-tygu`: 55/55, sin duplicados, faltantes ni pendientes; muestra de 8 familias concordante, solo fuente | e837b50 |
| T6 Fichas y selección de registros | S3, S4 | writer + verifier | partial — apellido CU-18 aprobado solo aisladamente; turno de matrícula `ff47cae` verificado y revisión aprobada en su alcance; no cierra fichas, selección ni flujos pendientes. Evidencia `docs/evidencias/person-dossiers-current-contract.md` y `docs/evidencias/ux-current-checkpoint.md` | 50bca78 (sin certificar); matrícula ff47cae |
| T7 Estados y acciones | S3, S5 | writer + verifier | partial — dashboard y ausencias acotados; S5 implementado localmente pero prueba independiente fallida y fuente sin certificar, demás estados pendientes | dashboard 27a6c10; ausencias cf06bcd; contraseña 50bca78 (sin certificar) |
| T8 Responsive y accesibilidad transversal | S3 | writer + verifier independiente si Risk 3 | partial_blocked — 9 fallos históricos; header móvil verificado y revisión aislada aprobada; settings desborda sin causa probada, ciclo detenido; `docs/evidencias/responsive-view-matrix.md` | 606e605 (header); b525c83 (settings sin aceptación) |
| T9 Asistencia, asignaciones y comedor | S3 | writer + verifier; Risk 2 privacidad | parcial — asignación conectada sintética `ec6b440` 7/7 writer y parent; guardia de comedor verificada independientemente, revisión aislada con rechazo de admisión y sin aprobación | ec6b440 (asignación acotada); 50bca78 (guardia sin certificar) |
| T10 PDF y impresión: binarios | S3 | writer + verifier | partial — 47/51 histórico; lote sintético cuatro PDF y 11 marcadores; personal visible 1/1 en Chromium, sin readiness automatizado ni revisión visual de auditoría, recibo y anual; `docs/evidencias/pdf-binary-current-contract.md` | 5f4be52 (clasificación Xpdf); 50bca78 (evidencia previa) |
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
- **T8:** Matriz transversal para todas las familias: 320, 768 y 1440 px, zoom 200%, texto largo, tablas, botones y teclado; distinguir zoom nativo de CSS. No repetir ciclos históricos agotados sin hipótesis nueva y presupuesto autorizado. Diagnóstico previo: 9 fallos; corrección local de settings confirmada en `b525c83`, sin verificación funcional ni reintento. Salas y ausencias conservan causa total desconocida; no aplicar una corrección global a ciegas. CSS compartido, si cambia, es Risk 3; T2 y T3 conservan sus temas específicos.
- **T9:** Actualización vigente: `ec6b440` ejercitó formulario real → HTTP controlador/modelo → 303 → GET de vista real, 7/7 PASS writer y parent. El readback público de tablero, historial y auditoría incluye actor sintético; un GET posterior deja intacto el snapshot almacenado. Assessment medium, `reviewDue false`, sin nueva aprobación nativa; fuente productiva sin cambios en ese slice. El modelo histórico 31/31 no se repitió. La evidencia conectada no cierra T9 global ni la discrepancia de binding de revisión de comedor, sin reintento ni reset. Detalle en `docs/evidencias/attendance-kitchen-role-contract.md`.

  Asistencia, asignaciones y cocina: sala, turno, sin registrar, feedback y privacidad; no inventar asignaciones ni filtrar estadísticas globales a roles no autorizados. Risk 2. Fuente, cinco contratos aislados 16/16, 32/32, 20/20, 31/31 y 6/6 y contrato HTTP sintético integrado de preview 3/3 documentados en `docs/evidencias/attendance-kitchen-role-contract.md`; no prueban cobertura completa de asignación, contadores no observables ni todas las vistas. Parent confirmó preview integrada 3/3; render aislado existente de asignaciones 83/83, sin Directora ni ambos turnos, ni interacción o guardado. En el corte anterior quedaban pendientes valores y etiquetas de opciones, controlador y persistencia positiva con historial de custodia; `ec6b440` aporta el flujo conectado acotado descrito arriba, no cobertura integral de opciones. Permanecen asistencia multisalitas y cambio de turno, concurrencia y contadores no observables, selección y teclado en navegador. Son pruebas faltantes, no defectos demostrados; cotejar además la política de comedor para auxiliar real descrita en evidencia. Reproducción aislada nueva con auxiliar activa real (sin preview): comedor GET y PDF entregan total global sintético 2, PDF desglosa dos salas, emisión redirige y cambia orden/auditoría; contrato de denegación falla 4 comprobaciones. Política comunicada: auxiliar sin conteos globales, preservando cálculo interno. Guardia posterior de Directora activa y contrato sintético 17/17 con preservación 3/3, 20/20, 16/16 y 6/6; detalle y límites en `docs/evidencias/auxiliary-kitchen-access-contract.md`. Comparación diferencial de navegación: primera ejecución 8/24 por comparación estricta de espacios; tras corrección acotada del comparador, 24/24 y resto HTML exacto fuera del espacio y anchor de comedor. Evidencia y límites en `docs/evidencias/attendance-kitchen-role-contract.md`. Guardia `guard_verified_independent_review_due`: verifier `mwww94p3` MET, 16 comprobaciones de política sin fallos frente a 17 PASS del writer; navegación 24/24, preview 3/3, UI 20/20, asistencia 16/16 y raciones 6/6. Revisión nativa aislada en `reviewing`: riesgo admitido y rechazo repetido de legibilidad por discrepancia de hash de sujeto; sin aprobación ni reintento. Detalle en `docs/evidencias/ux-isolated-review-checkpoint.md`. `config/routes.php`, `controllers/AttendanceController.php` y `views/layout/nav.php` quedaron guardados en `50bca78`, sin entrega certificada. No implica cierre UX ni altera bloqueos T3/T6/T8.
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

S8/T12: elección humana en UI «Autorizar recuperación de esta revisión»; alcance, bloqueo y evidencia en `docs/evidencias/ux-current-checkpoint.md`.

S8: `php tests/personnel-reactivation-view-contract.php` PASS 24/24; render sintético de vista real, sin HTTP ni DB. Job 82 sigue FAILED por contraste; S8/T12 abiertos.

Job 82: exit 1 en 74 s; lectura tutor 19/19 por roles, contraste UNKNOWN sin cobertura y sin comprobaciones finales DB. Limpieza de entorno y espejo confirmada por parent; detalle y límites en checkpoint vigente superior. Último GREEN completo job 79; S8 y T12 abiertos. Commits locales `86011ce` y `76fed5f` no publicados.

**PUBLICADO hasta `040ce66`** en `origin/feat/functional-completion`: job 55 exit 0, push desde `567055c`. Los 42 commits locales previos se entregaron mediante secuencia fast-forward escalonada, sin force, reset, rebase, merge ni PR. Las revisiones nativas aprobadas de los slices `704df150eca0ce6c`, `3f4909f809a8f0a5`, `ec11c00e93ef26e2`, `8908160ac473ffbc` y `b23c28a97f34a350` consumieron su autoridad; el assessment final `567055c..040ce66` fue medium, `reviewDue false`. El rechazo histórico `lens_context_budget_exceeded` del rango completo no creó autoridad y se resolvió mediante slices aprobados, no reintentando ese rango. Job 48 PASS: disponibilidad 8/8, matrícula 10/10 y 12 auditorías estrictas sin cambios. S8/T12 siguen abiertos, sin certificación integral.

Solicitud humana posterior exacta: «actualiza toda la doxumentacion existente y sube a git.» Esta autorización supera la restricción histórica de S8 de no hacer push.

Advisories nativos aprobados, WARNING informativos y no bloqueantes; no abren corrección ni reabren revisiones anteriores. El último es de confiabilidad y los demás de legibilidad. La afirmación histórica de fecha queda superada por el fixture posterior del job 48, sin afirmar una corrección global de relojes:

- R2-duplicated-artboard-implementation (`design/sgiel-audit-navigation/02-barra-lateral.html:8-13`): Cada una de las tres alternativas HTML contiene una copia completa del CSS base y de gran parte del contenido de la maqueta. Esto oculta qué diferencias son intencionales y permite que los artboards diverjan silenciosamente cuando se actualiza la navegación, los tokens o los estados.
- R2-inconsistent-middleware-dependency (`controllers/InfantArchivalController.php:11`): The new denial path calls AuthMiddleware directly, but this controller now conditionally loads the class inline while other changed controllers rely on it already being loaded. This obscures the controller's dependency and can cause a class-not-found failure when the controller is instantiated directly outside the normal front-controller bootstrap.
- R2-account-denial-finding-not-enforced (`driver:534`): The account-read journey records a bare HTML denial in `findings`, but the caller only marks the journey incomplete when a check is false; therefore this newly added probe can report success while the denial page remains structurally empty.
- R2-duplicated-checkpoint-documentation (`docs/evidencias/ux-current-checkpoint.md:6-103`): The same large S8 checkpoint narrative is duplicated across multiple evidence documents and repeated for successive jobs, making the authoritative status and later corrections difficult to maintain consistently.
- R3-date-boundary-determinism (`runtime:88`): The isolated browser audit derives SGIEL_AUDIT_SERVER_DATE from PHP date(), while the fixture and application also derive persisted dates with database CURRENT_DATE. Around a timezone or midnight boundary these values can differ, causing the clinical and attendance assertions to fail nondeterministically or submit a date that does not match the database date.

S8 — Job 22: el oráculo histórico esperaba tres eventos nuevos, pero la captura precede los tres inicios de sesión sintéticos además del alta de tutor y dos ediciones: seis eventos esperados. El fallo de conteo corresponde al fixture, no demuestra defecto de producción. Se ajustó el contrato para comprobar cada inicio de sesión por identidad y campos exactos, conservar las comprobaciones de tutor, ediciones y snapshot, y exigir seis en total. Validación integral de navegador pendiente del parent; no se afirma GREEN de auditoría aquí.

Propuesta S8: `design/sgiel-audit-navigation/` reúne `01-barra-tareas.html`, `02-barra-lateral.html` y `03-inicio-tareas.html` como alternativas pendientes de elección humana; sistema sincronizado desde CSS operativo y kiosco. Solo diseño, sin implementación ni cambio de permisos; S8 permanece parcial.

S8 avance parcial: ejecutable MySQL autorizado `--version` exit 0, versión 8.4.3; la persona acepta nombre fijo `seed_fixture` exclusivamente en instancia propia identificada con puerto no 3306. Sin instancia, login, navegador ni guardias negativas ejecutadas; harness y smoke pendientes. Se preserva el trabajo preexistente.


L39. T9/S3–S4: `ec6b440`, asignación conectada sintética 7/7 PASS writer y parent, formulario real → HTTP controlador/modelo → 303 → GET de vista real; readback público de tablero, historial y auditoría con actor y snapshot almacenado sin cambios tras GET posterior. Assessment medium `reviewDue false`, sin nueva aprobación nativa; fuente productiva sin cambios. Modelo histórico 31/31 no repetido; binding de revisión de comedor sin cambios, reintento ni reset. T9 global parcial; S1–S7 de aspirantes y retiros sigue `done_scoped` en `b4bc712`, sin transferir sus 15/8 sintéticos writer y parent a todo T9. T6 sigue parcial por cláusulas más amplias, sin defecto nuevo concreto de matrícula ni pruebas nuevas; `ff47cae` conserva su ACK. Sin runtime, DB, configuración ni limpieza en este corte documental.

L38. T6/S3–S4: slice de turno de matrícula `ff47cae`; `MatriculationController::form` selecciona el turno y la vista lo muestra en las opciones, conservando el POST de `id_espacio`. RED por tres etiquetas ausentes; GREEN del writer y contrato del parent PASS. Revisión nativa `review-217df8a466797874` aprobada, ACK consumido sin avisos, solo para este slice. No se conoce otro defecto de matrícula; T6 sigue parcial por fichas de personal, infantes y tutores, selección, teclado y GET existentes. Sin pruebas ni runtime nuevos en este corte. La función de aspirantes y retiros S1–S7 permanece `done_scoped` en `b4bc712`, no parcial; macros UX 3/12 done en alcance. Producción, DB y autenticación no son prerrequisitos de toda UX.

L37. T6/S3–S4: turno configurado visible en opciones de matrícula CU24, sin selector ni campo POST adicional; fallback explícito para turno desconocido. Contrato sintético de controlador y vista: RED exit 1 por tres etiquetas ausentes, GREEN exit 0; infante inyectado al render por límite CLI de `filter_input`. No acredita dispatcher, navegador ni persistencia; T6 sigue parcial, pendiente verificación del parent. Detalle en `docs/evidencias/ux-current-checkpoint.md`.

L36. Función de aspirantes y retiros: aceptación independiente `mwygoqy9` MET S1–S7, T3b/T4 `done_scoped`; seis unidades cerradas en su alcance. `46ad581` GET navegador 8 PASS y `1d18e82` flujo conectado 15 PASS writer y parent; readback de búsqueda con SQLite recreado por petición no demuestra persistencia entre peticiones. No cierra T6/T9 macro ni acredita producción; detalle en `odd/tasks/aspirant-lookup-departures.md`. Sin pruebas nuevas ni aplicación de 033.

L35. Solicitud humana exacta: «continua». T6 y T9 retomadas después de otras unidades, sin reiniciar presupuestos; la discrepancia de binding de revisión de comedor permanece. Retiros: `728f75f` CGI 8 PASS writer y parent, revisión `review-5a98d82e6514f943` APPROVED ACK consumido sin avisos; `e765023` navegador 7 PASS writer y parent, assessment medium `reviewDue false` sin aprobación; `1b947bb` conexión sintética 9 PASS writer y parent, assessment medium no debido sin nueva revisión. Guardado y retiro conectados cerrados solo en ese alcance; S1 navegador y S4/S7 anulación y salida posterior conectadas pendientes. T9 macro no cierra custodia ni comedor. Sin pruebas nuevas, fuente, ni repetición de 24/38/4/10.

L34. Solicitud humana exacta: 'googlea. busca la causa las.soluciones pruebalas. y reportate a mi. cuandonya esté resuelto todas las T'. Corte documental sin nuevas ejecuciones: `5f4be52` clasifica identidad Xpdf 4.06 y lote sintético PDF; `606e605` corrige el nombre móvil con verificación independiente y revisión aislada aprobada. Settings conserva desbordes sin causa probada y errores propios del harness; Chromium mostró personal legible pero no readiness automatizado. En aquel corte T6/T9 seguían diferidas por decisión humana; retomadas después según L35. No se reinician ciclos ni se declara cierre: 3/12 unidades con estado done acotado en aquel corte. Pendientes y límites en `docs/evidencias/ux-current-checkpoint.md`.

L33. T12/S7: autorización humana `authorize_director_fixture_fix_one_verification`; corregido vínculo sintético de Directora y selector acotado, sin cambios de producto. Lint exit 0 y una ejecución `--director-only` exit 0, 4/4 comprobaciones para los dos casos de auditoría GET y CSV, con política real, salida y estado sintético; fixture y logs conservados. Los 14/14 y 56/56 históricos no se repitieron y la evidencia anterior del vínculo incorrecto permanece. Solo fixture HTTP aislado; JS, dispatcher y autenticación integrada desconocidos. T12 sigue parcial; detalle en `docs/evidencias/navigation-role-privacy-contract.md`.

L32. Solicitud humana exacta: 'deja esto para despues. sigue con la tarea siguiente. y luego vuelve a intentarlo estos y el del comedor'. T6 y T9 quedan pausadas por la persona para retomarse después; volver no reinicia autoridad nativa ni presupuestos agotados. T7/S3: reconciliación documental en `docs/evidencias/ux-current-checkpoint.md`, sin ejecución nueva; permanece parcial por discrepancia de contraseña e integración real pendiente. El explorador `mwy73lpu` no encontró otros estados concretos no intentados.

L31. Nueva autorización humana para autocompletado de aspirantes y retiro anticipado reales, anteriormente de alcance solo visual: especificaciones, decisiones y cuatro unidades pendientes en `odd/tasks/aspirant-lookup-departures.md`. Este enlace no cierra el plan UX ni reinicia ciclos agotados; comedor permanece diferido al final. Corte exclusivamente documental, sin implementación ni migración aplicada.

L30. T9/S3: presentación local del conteo Justificados por tarjeta usando el entero ya suministrado por el modelo; contrato sintético RED exit 1 y GREEN 6/6 exit 0, sin bootstrap completo ni base real. Evidencia y límites en `docs/evidencias/attendance-summary-justified-contract.md`. No acredita autorización ni navegador; T9 sigue parcial y no se reinician presupuestos anteriores.

L29. Solicitud humana exacta: 'continua con todas tus tareas sin pausas entre medio'. T8/S3: `local3gridcorrection` de settings confirmada en `b525c83`, sin verificación funcional ni repetición; se conservan los 9 fallos históricos. Assessment committed sobre parent `1e2c72ccccac5e315ab15b5924c76cf2056413a3`: riesgo medium, `reviewDue false`, `under_budget`; el coordinador devolvió `request-context-requires-fresh-review` por el contexto de solicitud suministrado, sin ejecución de linaje, aprobación ni revisión. Explorador estático `mwxrvuq4`: raíz de salas y ausencias 375 px a viewport 320 con causa desconocida; tablas ya con overflow auto; grids 210/170 de salas en plantillas de modal ocultas no abiertas, grid 220 de ausencias posible pero no causa total demostrada. Sin corrección global a ciegas, runtime ni reintentos; T8 sigue abierta. Detalle en `docs/evidencias/responsive-view-matrix.md` y `docs/evidencias/ux-current-checkpoint.md`.

L28. Solicitud humana exacta: 'continua'; autorización humana exacta: 'excelente si, autorizo tu invesrigaxion y en aplicar todo'. T8/S3: corrección local limitada a tres mínimos de grid inline de `views/settings/index.php`, sin CSS compartido ni cambios de campos, texto, roles, validación o markup. Evidencia de bytes nuevos UNVERIFIED en `docs/evidencias/responsive-view-matrix.md`: no se afirma causa ni solución del desborde 447/848; sin navegador, render ni repetición de suite, GREEN funcional no observado. Se preserva el historial de 9 fallos y T8 no está done.

L27. Solicitud humana exacta: 'continua con todas tus tareas sin pausas entre medio'. Endurecimiento local no confirmado del harness: PASS de alertas retrasado a stderr y aserciones separadas sin cambiar expectativas; CGI de tutores y disponibilidad con `finally`; auditoría con aserciones de los 55 marcadores y frontera 1000 antes de 1001. Parent informó sintaxis 4/4 PASS, sin ejecución funcional; 8/8, 13/13 y 10/10 son históricos de bytes anteriores y no se transfiere aprobación nativa. Verifier `mwxq4em3` encontró estructuras estáticamente consistentes salvo su afirmación de falta de `curl_close`: parent comprobó PHP 8.5.12 y https://www.php.net/manual/en/function.curl-close.php; la función no tiene efecto desde PHP 8.0 y está deprecated desde 8.5. Su ausencia explícita no demuestra por sí sola fuga de un `CurlHandle` local a la petición; no se añade llamada deprecated ni se afirma corrección de fuga. GREEN actual y prueba observada de marcadores y frontera siguen pendientes; T4, T7, T10 y T11 no cierran ni se reinician límites. Detalle en `docs/evidencias/ux-current-checkpoint.md` y `docs/evidencias/pdf-binary-current-contract.md`.

L26. Autorización humana exacta: 'excelente si, autorizo tu invesrigaxion y en aplicar todo'. T11/S3: corrección limitada del canal de salida del harness y separación de aserciones, sin cambio de expectativas ni producción; referencia https://www.php.net/manual/en/function.header.php. La salida previa impedía ajustar el estado HTTP y los PASS también podían contaminar casos posteriores. Sin ejecución funcional adicional, GREEN no observado y presupuesto anterior conservado; fixture y evidencia originales preservados. Detalle y límites en `docs/evidencias/alert-filters-isolated-contract.md`; T11 y T4 no cierran.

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
