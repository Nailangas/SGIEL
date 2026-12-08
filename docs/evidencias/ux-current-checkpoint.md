# Corte de consolidación UX

S8/T12 — corte vigente, evidencia comunicada por el parent y no reejecutada: job 95 `php vendor/bin/phpstan analyse --no-progress --memory-limit=256M`, nivel configurado 5, exit 0, sin errores, 21 s. Job 94 PASS aislado, no GREEN integral; job 93 FAILED por contraste y DB final no ejecutada sigue siendo el resultado principal. S8/T12 OPEN, sin aceptación; último GREEN completo job 79.
La inspección de fuente basal confirma un enlace válido mediante `DOMContentLoaded`; no hay prueba del Content-Type real en runtime ni otro bug confirmado. El PASS basal aislado no demuestra ese Content-Type.
Recuperación nativa de `4e6a91b6d6f04a7e` autorizada, aún BLOCKED: los seis inputs exactos `predecessorLineage`, `expectedPredecessorRevision`, `successorLineage`, `disposition`, `actor`, `reason` faltan; el proveedor no los emitió. `gentle-ai review recover --help` no encontrado en PATH, exit 127; no autoriza mutaciones. HEAD `532dd4b`; preservar JSON de alergia y documentación sin commit, sin commit de corrección ni combinación hasta resolver autoridad.
NEXT: obtener del proveedor confiable los seis valores exactos, incluidos actor, disposition y successor autorizados; no inventarlos. Después, el parent decide la recuperación y disposición con autoridad; no hay aprobación ni presupuesto de reintento nuevo.

S8/T12 — evidencia comunicada por el parent, no reejecutada: job 94 exit 0 en 14 s; `php tests/vaccine-pending-alerts.php --isolated-only` 110/110, probe MySQL local NOT RUN / SKIPPED; medical-basic 28/28, medical-basic-http 10/10, allergy 40/40; navegador basic 9/9, vaccine 10/10, allergy 12/12. Este corte aislado no es GREEN de aplicación completa: job 93 exit 1 por contraste `coverage: not-met` y DB final no alcanzada. S8/T12 abiertos; último GREEN completo job 79.

S8/T12 — handoff crítico comunicado por el parent: driver en `532dd4b`, revisión `4e6a91b6d6f04a7e` `correction_required`, R3-001: el commit congelado carece de la dependencia cliente JSON de aplicación aún sin commit (split previo incorrecto del parent); sin aprobación. La persona eligió recuperación nativa de esta revisión; no habilita publicación ni acceso a datos. Facade recover sin entrada exige input; `{}` devolvió `native-input-required` con `predecessorLineage`, `expectedPredecessorRevision`, `successorLineage`, `disposition`, `actor`, `reason` y `mutation: false`; no se inventaron valores. `gentle-ai review recover --help` exit 127, comando no encontrado en PATH. Recuperación BLOCKED sin autoridad para mutar, reset ni abandono; cambios JSON productivos y documentación siguen sin commit y se preservan. Unidad PARTIAL; independiente JSON UNVERIFIED sin reintento. Job 93: clínica 13/13, alergia 12/12 y comedor 5/5; global FAILED por contraste, DB final no alcanzada. S8/T12 abiertos; último GREEN completo job 79.

## S8/T12 — checkpoint vigente: job 93 FAILED

Evidencia JSON comunicada por el parent, no reejecutada aquí: job 93 exit 1 en 73 s; `clinical-ui-journey` 13/13, `allergy-ui-journey` 12/12 y `kitchen-after-allergy` 5/5, todas true. Alergia incluye `response_json`, redirect, navegación, flash, `visible_row`, `reload_row`, `invalid_exact`, `rejection_preserves_rows_audits_counters` y `dossier_projection`.
Contraste en cuatro rutas UNKNOWN con cobertura `not-met`: resultado global FAILED, no prueba de bajo contraste ni PASS. Las comprobaciones finales de DB no se alcanzaron; no hay prueba de 20 auditorías en este intento. Limpieza informada: `OWNED_PROCESS_STOPPED`, `OWNED_CLEANUP` y `MIRROR_CLEANUP`.
La captura final del POST en fuente conserva el mismo decoder/admisión del fixture, respuesta antes de fulfill y barrera de navegación. Guardia independiente 15/15 y captura estática 1/1 son pruebas separadas, no prueba independiente real de la ruta final.
JSON/flash: parent repitió `php tests/allergy.php` 40/40 y `node tests/medical-rejection-recovery-browser.cjs` 12/12, exit 0; además inspeccionó fuente. Independiente `mx8807g8` UNVERIFIED: timeout 30 min esperando acceso fuera del worktree, cero ejecuciones y sin reintento. Revisión nativa pendiente para ambas unidades, sin aprobación.
Jobs 87–92 permanecen como historia fallida: multipart abort, doble GET/flash, oráculo 303 anterior, cuerpo descartado, timeout del gate y carrera de flash con URL idéntica, respectivamente. Básica y vacuna conservan riesgo análogo de flash no corregido. S8 y T12 abiertos; último GREEN completo job 79. Este corte prevalece sobre estados RUNNING históricos.

S8/T12 — unidad JSON de alergia PARTIAL: el parent reejecutó `php tests/allergy.php` 40/40 y `node tests/medical-rejection-recovery-browser.cjs` 12/12, ambos exit 0; guardia clínica 15/15 exit 0 verificada independientemente antes, por separado. Independiente de JSON `mx8807g8` UNVERIFIED: timeout de 30 min esperando permiso bash fuera del worktree, sin acceso concedido ni prueba de ejecución y sin reintento automático; las pruebas del parent no sustituyen la verificación independiente requerida. Revisión nativa de esta unidad pendiente, sin aprobación. Job 89 RUNNING, resultado desconocido; básica y vacuna conservan riesgo análogo de flash, no corregido. S8/T12 abiertos; job 82 FAILED por contraste, último GREEN completo job 79. Alcance local sintético, no auditoría integral.

Job 88 FAILED comunicado: alergia `redirect=true`, `flash=false`. Ajuste local solo de éxito de alergia: respuesta JSON opt-in evita GET automático, seguida de una navegación; HTML ordinario conserva 303. `php tests/allergy.php` RED en negociación y GREEN 40/40 (SQLite sintético, flash presente en primer GET y ausente en el siguiente, una alergia y auditoría); navegador sintético RED por timeout y GREEN 12/12, un POST y un GET. Básica y vacuna mantienen riesgo análogo aceptado pendiente, no corregido. Sin nueva auditoría real ni verificación independiente; S8/T12 abiertos.

S8/T12 basal `dca0c47`: revisión nativa `0a5f237b08e97a44` aprobada y consumida sin advisories (`forecast`, `pi_host_relay`; risk, resilience, readability, reliability). Independiente sigue UNVERIFIED: timeout esperando lectura fuera del worktree, sin acceso concedido ni probes de ejecución, sin reintento automático; writer y parent 9/9 no completan la unidad. Parent comunicó job 86: modelos 28/28 y CGI 10/10 sintéticos; job 87 de regresión clínica integrada lanzado, RUNNING y resultado desconocido. S8 y T12 abiertos; job 82 FAILED por contraste, último GREEN completo job 79.

## S8 — recuperación basal en navegador, parcial

`tests/medical-basic-recovery-browser.cjs` con vista `views/medical/index.php` y loopback sintético: RED en 400, timeout esperando alerta tras navegación; GREEN 9/9 (400, marcado, 403, 500, red, 200 inesperado, 303, pendiente y checkbox desmarcado). Conserva seis campos y contexto, validez, foco y reintento; un POST, sin reintento automático. Fixture no prueba backend, autorización ni DB. `node tests/medical-vaccine-recovery-browser.cjs` 10/10 y `node tests/medical-rejection-recovery-browser.cjs` 9/9; lint PHP y node --check exit 0. Parent comunicó job 86: `tests/medical-basic.php` 28/28 y `tests/medical-basic-http.php` 10/10, SQLite/CGI sintético, no reejecutados aquí. Parent reejecutó `node tests/medical-basic-recovery-browser.cjs`: exit 0, 9/9; informó diff exit 0. Independiente `mx869w1g`: UNVERIFIED tras timeout de 30 min esperando acceso de lectura fuera del worktree; acceso no concedido y cero prueba de ejecución, sin reintento automático. Unidad PARTIAL: writer y parent 9/9 no sustituyen la verificación independiente requerida; no está plenamente verificada. Revisión nativa posterior: ver corte vigente arriba; S8 y T12 abiertos, job 82 FAILED por contraste.

## S8 — vacuna: frontera aislada SQLite

`php tests/vaccine-pending-alerts.php --isolated-only`: exit 0, 110/110; `php tests/vaccine-isolation-cli-contract.php`: exit 0, 3/3. La opción omite exclusivamente el probe MySQL local: **NOT RUN / SKIPPED**, no cobertura MySQL completa. La ayuda advierte que el modo predeterminado lo ejecuta; ese modo no se ejecutó. La guardia abarca toda la sección MySQL; la salida sola no demuestra ausencia de conexión. El modelo real usa SQLite sintético sin bootstrap de DB. RED no ejecutado por riesgo de conexión previo al cambio.

Evidencia comunicada por parent, no reejecutada: job 84 exit 0; job 85 alergia 36/36, fixture loopback sintético, no backend ni DB reales. Job 82 sigue FAILED por contraste; S8 y T12 abiertos.

## S8 — recuperación de vacuna, fixture local

`node tests/medical-vaccine-recovery-browser.cjs`: RED 0/10 (primer 409 sin alerta), GREEN 10/10; alergia PRESERVE 9/9. Aplicada válida usa fecha 2020-01-02; conserva seis campos y contexto oculto, alerta segura, un POST y sin navegación en rechazo. Pendiente limpia y deshabilita fecha y la omite del cuerpo real.
Evidencia comunicada por parent: verificador independiente MET 10/10, exit 0, stderr vacío, scratch nuevo con enlace a `node_modules` y Chromium existente, sin instalación; parent 10/10. Revisión nativa `d948df06f989f7ea` aprobada y consumida: `forecast`, `pi_host_relay`, cuatro lentes (risk, resilience, readability, reliability).
Advisory `R4-vaccine-submit-timeout`, WARNING informativo, resilience, `views/medical` 426–448: “A vaccine submission has no timeout or cancellation path: if the POST remains pending, the button stays disabled and the form remains locked indefinitely, leaving the user without a recovery action.” Sin corrección ofrecida, implementación ni reejecución por el advisory.
El fixture loopback no prueba backend, autorización ni DB reales. Solo vacuna MET; S8 y T12 abiertos. Brechas independientes anteriores de alergia, tutor y lote sin cambios; job 82 FAILED por contraste, último GREEN completo job 79.

## S8 — estado vigente de recuperación de alergia

Evidencia comunicada: worker y parent ejecutaron `node tests/medical-rejection-recovery-browser.cjs` exit 0, 9/9; parent informó `php -l` de la vista y diff exit 0. El verificador independiente quedó UNVERIFIED: preparación exit 1 por payload superior a 20000 archivos/256 MiB; única corrección exit 1 por ausencia de `node_modules/playwright-core/lib/server/registry/index.js`, cero probes y sin más reintentos. La inspección de fuente fue solo estática, no PASS funcional; los 9/9 no sustituyen prueba independiente, cuya ausencia impide completar la unidad. Los estados HTTP son del fixture, sin backend, autenticación ni DB reales; vacuna no corregida ni cubierta. Revisión nativa pendiente; S8 y T12 abiertos, job 82 FAILED por contraste.

## S8 — recuperación clínica: fixture HTTP local

`node --check tests/medical-rejection-recovery-browser.cjs` exit 0; `node tests/medical-rejection-recovery-browser.cjs` exit 0, 9/9 escenarios. Vista PHP, modal global y handler reales con servidor Node sintético en 127.0.0.1: seis rechazos, 303 → GET seguido por fetch → GET de navegación (un POST y dos GET, estados 303/200/200), duplicado pendiente y cierre/reapertura. El writer anterior comunicó RED antes de producción y luego seis rechazos PASS pero fallo de redirect por DNS `fixture.invalid/saved`; no se confunde con GREEN. El transporte de fixture se corrigió por separado, sin cambio productivo adicional. Respuestas simuladas: no prueba backend real, autenticación ni DB. La prueba clínica de teclado de aplicación completa no está disponible como standalone y no se ejecutó; job 82 no se repitió. S8 y T12 siguen abiertos.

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

## S8 — recuperación de motivo de reactivación

Contrato aislado con controlador, modelo y vista reales y PDO simulado: RED 1/3 por pérdida del motivo; GREEN 3/3. En 422 se escapa el motivo string, confirmación queda sin marcar y snapshot procede de la vista previa; motivo no string queda vacío. GET ignora POST global. Solo una consulta preview simulada y ninguna transacción en los rechazos. Vista 24/24 y controlador 7/7; sin HTTP, DB real, autorización ni enforcement CSRF. S8 y T12 siguen abiertos; job 82 sigue FAILED por contraste.

## S8 — reactivación: contrato de vista limitado

Render sintético de la vista real: 24/24 PASS; formulario, etiquetas, destinos y escape en estado inicial y error. La vista no retiene motivo ni confirmación. Sin HTTP, autorización, enforcement CSRF, teclado ni DB; job 82 sigue FAILED por contraste y S8/T12 abiertos.

## S8 — último intento: job 82 FAILED; lectura de edición de tutor parcial

Evidencia comunicada por el parent, no reejecutada aquí: job 82 terminó exit 1 en 74 s. El modo JSON `tutor-edit-read` pasó 19/19 comprobaciones: admin únicamente `fixture_status=true`; directora las 17 verdaderas: `fixture_status`, `fixture_url`, `form_unique`, `identity_csrf`, `fixture_dni`, `fixture_nombre`, `fixture_apellido`, `fixture_telefono_whatsapp`, `label_required_dni`, `label_required_nombre`, `label_required_apellido`, `label_required_parentesco`, `label_required_telefono_whatsapp`, `label_required_domicilio_barrio`, `native_valid`, `invalid_id` y `missing_id`; auxiliar únicamente `fixture_status=true`. El driver espera 200 para directora y 403 para los otros dos: su fuente confirma 1 + 3 + 4 + 6 + 1 + 2 = 17 para directora, más una por cada otro rol.

La ruta GET declara SuperAdmin (`config/routes.php:46`); el controlador exige además Directora activa y devuelve 403 si no lo es (`controllers/TutorEditingController.php:8-11`). La consulta de `models/DirectorPolicy.php:11-13` exige usuario vinculado, función Directora y activo: explica la denegación del admin no directivo y la admisión de Directora; auxiliar queda denegada por el rol declarado. No se deduce autorización de SuperAdmin por su nombre. Los tres JSON indican `navigation: not-covered-no-edit-link`: navegación no cubierta, no un defecto de enlace demostrado. Se hizo GET sin POST de guardado ni cambios de identidad probados; CSRF de sesión normal condicional no equivale a una escritura de identidad.

El resultado global sigue FAILED por contraste UNKNOWN con `coverage: not-met`, no PASS ni prueba de bajo contraste; no se alcanzaron las comprobaciones finales de DB y no se atribuyen 20 auditorías a job 82. El último GREEN completo sigue siendo job 79. El parent informó limpieza del entorno y del espejo propios. Los commits locales `86011ce` (contraste) y `76fed5f` (inventario estático: 94 paths, 63 GET y 61 POST) no están publicados. S8 y T12 siguen abiertos; este corte prevalece sobre los históricos.

## S8 — inventario estático independiente

`php tests/audit-route-inventory.php` informa 94 paths declarados y 124 combinaciones método/path (63 GET, 61 POST), no pantallas. Solo busca literales del driver: no prueba ejecución ni método; NOT ESTABLISHED no equivale a no cubierto. Paths dinámicos, queries, BASE_PATH y recorridos requieren comprobación independiente. No reemplaza el contraste fallido de job 81; S8 y T12 siguen abiertos.

## S8 — intento histórico: job 81 FAILED; contraste INCOMPLETE

Evidencia comunicada por el parent, no reejecutada aquí: job 81 terminó exit 1 en 73 s; las cuatro páginas quedaron con `coverage: not-met`, principalmente por UNKNOWN `ancestor-effect:backdrop-filter`, `background-alpha` y `text/ancestorclipped`. Job 80 también falló por cobertura. No hay prueba concluyente de bajo contraste ni PASS: el sampler DOM acotado es conservador y no puede medir el desenfoque; `public/style.css:105-109` aplica fondo translúcido y `backdrop-filter: blur(8px)` a `main, .sgiel-container`. Hace falta un método raster/píxel o manual, no certificación AA automática.

La exclusión falsa por imagen ocluida por fondo opaco se corrigió; seis fixtures Node pasaron, sin demostrar cobertura en navegador. En job 81 pasaron los recorridos previos y las etiquetas, pero el fallo del driver de contraste impidió las comprobaciones finales de DB: no hay prueba actual de 20 eventos. El último GREEN completo sigue siendo job 79, con ambos modales 13/13 y 20 auditorías exactas; no convierte job 81 en GREEN.

S8 y T12 siguen abiertos. La unidad nueva es local, sin publicación remota; el driver diagnóstico queda sin commit hasta decisión explícita del parent para commit WIP. No se eliminaron fallos ni se relajaron pruebas; este estado prevalece sobre encabezados históricos.

## S8 — último GREEN completo: job 79, teclado clínico (parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 79 terminó con exit 0 real en 73 s. Vacuna y alergia pasaron 13/13 cada una: Enter desde el disparador real, diálogo visible con rol y nombre accesible, foco inicial interno, controles visibles habilitados, contención circular con Tab y Shift+Tab, y Escape con diálogo oculto dentro de 2 s y retorno al disparador exacto.

Job 78 falló la consulta inmediata de visibilidad durante la transición CSS de 0,22 s; la prueba se corrigió con espera acotada, sin pausa arbitraria ni cambio productivo. Se preservaron las siete inspecciones previas de etiquetas, los recorridos anteriores, las 20 auditorías exactas y las filas finales; el parent confirmó limpieza del entorno y espejo propios.

Solo se cubren esos dos modales: no certifica AA ni teclado integral. S8 y T12 siguen parciales; unidad local no publicada, sin cambios productivos. Este corte prevalece sobre los históricos.

## S8 — checkpoint histórico: job 77, etiquetas (parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 77 terminó con exit 0 real en 70 s. El escáner DOM acotado realizó siete inspecciones en cinco rutas: alta de infantes 15 controles, alta de salas 6, disponibilidad 10, ausencias 6, clínica basal 6, vacuna 6 y alergia 3: 52 observaciones, no necesariamente controles únicos porque clínica basal puede repetirse. En todas `missing=false`, IDs duplicados 0 y asociaciones `for` inválidas 0.

Job 76 informó `fields: []` en clínica con contexto incorrecto de rol, ID y visibilidad de formulario; job 77 usó Directora elegible con ID y abrió los modales. No se confirmó ni corrigió un defecto productivo de etiquetas. La inspección nueva fue GET de solo lectura; no hubo cambios productivos. Los recorridos previos pasaron, las 20 auditorías exactas y filas finales se preservaron y el parent informó limpieza del entorno y espejo propios.

Esto no implementa el algoritmo completo de nombre accesible ni certifica AA, contraste o teclado. S8 y T12 siguen parciales, sin conformidad WCAG global; unidad local no publicada. Este checkpoint prevalece sobre los cortes históricos.

## S8 — checkpoint vigente: job 75 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 75 terminó con exit 0 real en 69 s. El alta real de infante usó tutor existente, sin sala ni matrícula; éxito con flash y redirección exactos, búsqueda y ficha conservadas. El DNI duplicado redirigió con campos retenidos; IPC 21/22 confirmó todas las filas, auditorías y contadores sin cambios. Infante nuevo, ficha médica inicial y auditoría `Alta Integral Infante` exactos: TRUE; 20 eventos en total, 19 previos más uno. Todos los recorridos anteriores y su preservación pasaron; el parent informó limpieza del entorno y espejo propios. No se inventa un conteo de comprobaciones del recorrido. S8 y T12 siguen abiertos: este corte no certifica tutor nuevo, matrícula ni el flujo de alta de credenciales de auditoría; permanecen los demás pendientes. Corte previo local `7f77d4c`; unidad local no publicada. Este checkpoint prevalece sobre los históricos.


## S8 — checkpoint histórico: job 74 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 74 terminó con exit 0 real en 66 s. Directora usó el botón real `Restaurar cobertura original` para el aviso propio de auxiliar sin asignación: pasó de `Cancelación Pendiente de Revisión` a `Cancelado Confirmado`, con `cobertura_restaurada=false`. La auditoría `Confirmar cancelación de aviso` verificó actor y detalles exactos, incluida la decisión `restaurar`; la lectura final de auxiliar mostró el mismo estado.

La repetición devolvió 409; IPC 19/20 confirmó todas las filas, auditorías y contadores sin cambios. Se verificaron estrictamente 19 auditorías y pasaron todos los recorridos previos. El parent informó detención del proceso propio y limpieza del entorno y espejo propios.

Job 73 queda como historia: funcional GREEN pero fallo global por omitir los cuatro checkpoints request/ack 19/20 de la lista de limpieza; se corrigió la lista explícita sin debilitar la guardia y el parent retiró con seguridad el espejo propio retenido. No hay fallo de limpieza activo informado. `allowlist_probe` es diagnóstico, no requisito funcional contable.

S8 y T12 siguen abiertos: no se cubren cobertura con asignación, reemplazos ni la rama `continuar`, además de los pendientes generales. Corte previo local `f366223`; unidad local no publicada. Este checkpoint prevalece sobre los históricos.


## S8 — checkpoint histórico: job 72 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 72 terminó con exit 0 real en 66 s. Auxiliar solicitó la cancelación de su aviso propio; la UI confirmó y la recarga mostró `Cancelación Pendiente de Revisión`, no cancelación final. La repetición devolvió 409 `El aviso ya no puede anularse.`; IPC comprobó filas, auditorías y contadores sin cambios.

Se verificaron la fila final exacta y las auditorías de creación y cancelación: 18 en total, 17 previas más una. Pasaron todos los recorridos previos; cobertura, alertas e historial preservados. El parent informó limpieza del entorno aislado y espejo propio. Sin borrado físico ni aprobación de Directora; S8 y T12 siguen abiertos. Unidad local no publicada; este corte prevalece sobre los históricos.

## S8 — checkpoint histórico: job 71 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 71 terminó con exit 0 real en 72 s. Auxiliar real sin asignación para hoy por la tarde registró un aviso mediante formulario, con confirmación visible y recarga; fecha pasada se rechazó con 422 y valores retenidos. Los checkpoints IPC adyacentes 15/16 verificaron filas, auditorías y todos los contadores sin cambios por el rechazo.

La fila final exacta de ausencia y su auditoría dieron TRUE; se verificaron exactamente 17 auditorías: las 16 previas más `Registrar Aviso de Inasistencia`. Todos los recorridos previos pasaron, con preservación y sin cambios en cobertura, alertas ni historial. El parent informó limpieza del entorno aislado y espejo propio.

Es un recorrido limitado sin custodia; no prueba solicitud de cobertura, alertas, anulación ni revisión de Directora. S8 y T12 siguen abiertos, junto con los demás pendientes históricos. El corte local previo es `1969103`; la unidad nueva no se ha publicado. Sin cambios productivos en esta unidad. Este checkpoint prevalece sobre los históricos.

## S8 — checkpoint histórico: job 70 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada aquí: job 70 terminó con exit 0 real en 67 s. Tras la alergia, GET de comedor mostró preview 1/0/1 y alerta visible con identidad exacta `Activo, Fixture` (apellido, nombre), sala, alérgeno, dieta y severidad. La orden histórica almacenada conservó 1/1/0; no hubo POST de reemisión.

Los checkpoints IPC 13/14 preservaron todas las tablas, auditorías y contadores; se verificaron exactamente 16 auditorías y pasaron todos los recorridos previos. El parent informó limpieza del entorno aislado y espejo propio. Jobs 68/69 fallaron por expectativa incorrecta del nombre, no por defecto productivo demostrado; la fuente confirma el orden mostrado. Se conservan como historia.

Cobertura nueva solo de prueba, local y no publicada, sin cambios productivos. El GET posterior a alergia no acredita un PDF nuevo ni reemisión de orden. S8 y T12 siguen parciales: faltan roles y mutaciones restantes, revisión visual PDF, accesibilidad AA, rendimiento, SMTP y scheduler. Este corte prevalece sobre los históricos.

## S8 — checkpoint histórico: job 67 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 67 terminó con exit 0 real en 61 s. Alergia 10/10: identidad inicial y CSRF, validación nativa, redirección, mensaje visible y recarga; gravedad inválida rechazada con 409 y cuerpo exacto, con checkpoints IPC que preservan filas, auditorías y todos los contadores. La proyección en ficha pasó.

La fila exacta de alergia derivada de fuente se validó en el runtime final; no se atribuye salida a un modo independiente inexistente. Se comprobaron exactamente 16 auditorías: 15 previas y una nueva, verificada sin texto clínico. Snapshots preservados, diff keys `[]`, NULL de sala preservado y descripción nueva persistente; recorridos anteriores PASS y limpieza del entorno aislado y espejo propio informada por el parent.

Cobertura nueva sin cambios productivos; unidad local no publicada. S8 sigue parcial: no cubre todos los componentes clínicos ni regeneración de orden alimentaria. Los controles de comedor precedieron a la alergia; no validan una orden ni proyección de dieta posteriores. S8 y T12 siguen abiertos, incluidos revisión visual PDF, accesibilidad AA, rutas y roles completos, ciclo de sala, rendimiento, SMTP y scheduler. Este corte prevalece sobre los históricos.

## S8 — checkpoint histórico: jobs 65 y 66 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 65 terminó exit 0 en 66 s; pasaron todos los recorridos previos y exactamente 15 auditorías. Se preservó NULL en el fixture, persistió el marcador de descripción de la sala nueva y el diagnóstico final informó diff keys `[]`; se informó limpieza del entorno aislado y espejo. Job 66 pasó dos casos enfocados en la vista real: fila con perfil y limpieza explícita. Su preparación tuvo inicialmente Chromium ausente y timeout del modal, además de interrupciones del writer: no se afirma RED enfocado.

El RED de UI real fue job 60 (descripción perdida) y job 64 (perfil no solicitado); GREEN integral en job 65. La paridad de esquema tuvo RED→GREEN contractual, ejecutado por parent e independiente; la preparación independiente agotó una copia a 30 s, pero el contrato finito pasó realmente. La revisión estática independiente del modal pasó NULL, vacío, '0' y escape; no certifica funcionalidad, que corresponde al PASS real del parent en job 66.

Correcciones locales: `bbec044` sincroniza el nullable canónico con migración existente 038, sin migración nueva ni aplicación a DB privada; `9a9a70c` usa descripción real, no perfil, y aserciones de navegador NULL exactas. Alta `75fb657` y ratio `60e72c7` son cortes locales previos. Sin nueva publicación solicitada; no se acredita push.

S8 y T12 siguen abiertos: revisión visual PDF, accesibilidad AA, rutas y roles completos, demás ciclo de sala, rendimiento, SMTP y scheduler pendientes. Jobs 61–64 fallidos son evidencia histórica, no fallos actuales. Este corte prevalece sobre encabezados históricos.

## S8 — checkpoint histórico: job 59 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 59 terminó con exit 0 real en 68 s. Edición de sala ocupada 16/16 mediante modal real: ratio 10→9, con persistencia tras recarga y en el formulario. El cupo positivo 1, inferior a los 2 ocupantes, fue rechazado con HTTP 422 y cuerpo exacto; snapshots IPC inmediatamente adyacentes confirmaron filas, auditorías y todos los contadores sin cambios.

El único delta final de sala fue el ratio; se verificó la auditoría exacta `ActualizarSala` y 14 eventos: los 13 anteriores más uno. Alta 10/10, disponibilidad, matrícula, asistencia, edición clínica, recorridos previos y texto seleccionado de los cuatro PDF pasaron; el parent informó limpieza del entorno aislado y espejo propio. Cobertura nueva, sin cambios productivos ni bug de aplicación verificado. La ausencia de columna de descripción en el esquema canónico deja su persistencia pendiente de reproducción, no demuestra defecto.

S8 y T12 siguen abiertos: otros roles y límites, desactivación y demás ciclo de sala, revisión visual PDF, accesibilidad AA, rendimiento, SMTP y scheduler siguen pendientes. Este corte prevalece sobre los históricos. Publicación histórica `809043e`; `75fb657` es el corte local previo de alta, y la nueva edición no está publicada.

## S8 — checkpoint histórico: job 58 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 58 terminó exit 0 en 63 s. Alta de sala 10/10 con formulario real de Directora: HTTP 303, mensaje visible y recarga. El rechazo de cupo cero devolvió HTTP 422 con cuerpo exacto; los checkpoints IPC inmediatamente anterior y posterior confirmaron filas, auditorías y todos los contadores sin cambios. Se confirmó exactamente la nueva sala y la auditoría de texto `RegistrarSala`; total final: 13 eventos, los 12 anteriores más uno.

Se preservaron disponibilidad 8/8, matrícula 10/10, asistencia, edición clínica, recorridos anteriores y texto seleccionado de los cuatro PDF. El parent informó limpieza del entorno aislado y espejo propio. Job 57 falló por exigir 302 cuando la fuente responde 303; se corrigió solo la prueba, sin demostrar bug de aplicación. Cobertura nueva y parcial del POST de alta, no del ciclo completo de salas.

S8 y T12 siguen abiertos: faltan otros roles y límites, otras mutaciones, revisión visual PDF, accesibilidad AA, rendimiento, SMTP y scheduler. Este corte prevalece sobre los históricos donde difieran. `origin/feat/functional-completion` en `809043e` es publicación histórica; no acredita publicación de la unidad o pruebas nuevas.

> Publicación histórica en `origin/feat/functional-completion`: `809043e`; no incluye necesariamente esta unidad ni sus pruebas. S8/T12 siguen abiertos, sin certificación integral.

## S8 — checkpoint histórico: job 48 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 48 terminó exit 0 en 57 s. Disponibilidad de auxiliar pasó 8/8: guardado real, recarga de diez casillas con exactamente dos seleccionadas y rechazo de duplicado 422; snapshots de filas, auditorías y todos los contadores permanecieron sin cambios en el rechazo. Matrícula pasó 10/10; asistencia, edición clínica y comprobaciones finales pasaron. Se observaron exactamente 12 auditorías, preservando las 11 anteriores y agregando `ModificarDisponibilidad`; pasaron los recorridos anteriores y el texto seleccionado de los cuatro PDF. El parent informó limpieza del entorno aislado y espejo propio.

El dispatcher IPC atiende independientemente los seis checkpoints y exige todos. La discrepancia entre fecha MySQL y PHP afectaba al fixture: se corrigieron solo fechas sintéticas de custodia, matrícula e infantes usando PHP, manteniendo fecha SQL para marcas de tiempo SQL. Job 47 falló por un binding de fecha omitido y fue corregido. Los fallos de jobs 45 y 46 son históricos, no fallos actuales; se conservan abajo.

S8 y T12 siguen abiertos, sin aceptación de punta a punta. Permanecen pendientes la revisión visual PDF (sin rasterizador), la cobertura de todas las rutas y mutaciones, contraste, rendimiento, SMTP y scheduler. El esquema médico histórico del PDF es desconocido; no se afirma compatibilidad histórica. Este corte prevalece sobre los anteriores donde difieran.


## S8 — job 45: corte histórico de intento fallido

Evidencia comunicada por el parent, no reejecutada aquí. Job 45 **FAILED**: disponibilidad guardó y recargó las diez casillas; el checkpoint del duplicado quedó bloqueado porque matrícula falló antes de solicitar 3/4 y el dispatcher exigía orden secuencial. Asistencia recibió 403 y no se registró; por ello faltó la fila sintética de comedor. La aserción conjunta de estado/fecha del expediente fue falsa: una diferencia de fecha es posible, no demostrada. No se acreditaron rechazo duplicado ni 12 auditorías finales.

El cambio solo de pruebas despacha independientemente los seis checkpoints, manteniendo la obligación de verificarlos y comparar snapshots y contadores; todavía no está GREEN. Job 46 estaba en curso al recibir este corte, sin resultado atribuido; el parent actualizará su resultado. Último GREEN completo: job 44, matrícula 10/10, 11 auditorías y texto seleccionado de cuatro PDF, no aceptación integral. Solo hay `pdftotext`; sin rasterizador disponible, la revisión visual PDF sigue pendiente. S8 y T12 permanecen abiertos.

### Reproducción futura autorizada (solo parent)

El runtime crea y elimina su propia instancia MySQL desechable y espejo; no usar datos reales. Requiere PHP, Node/Playwright y el ejecutable MySQL previsto por el fixture. Desde la raíz, la auditoría usa:

```sh
php tests/fixtures/full-app-isolated-runtime.php --audit --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
```

El argumento debe coincidir exactamente con la constante `MYSQLD` del fixture; no es portable por sustitución del argumento solamente. Para auditoría, configurar previamente `SGIEL_AUDIT_PDFTOTEXT` con la ruta absoluta local al ejecutable `pdftotext` (por ejemplo `/ruta/absoluta/a/pdftotext`, según sistema); si falta o no es archivo, el runtime falla. Es configuración local opcional fuera de la auditoría, no publicar rutas privadas ni configuración. La extracción de texto no sustituye revisión visual. No se ejecutó este comando en esta actualización documental.

## S8 — último GREEN completo: job 44, matrícula (histórico parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 44 terminó con exit 0. El formulario real de matrícula del SuperAdmin sintético pasó 10/10 comprobaciones: identidad y año del fixture, CSRF, turno, validación nativa, redirección y feedback, y estado y fecha del expediente. El POST duplicado devolvió 409 con el mensaje exacto esperado y sin redirección; los checkpoints inmediatamente anterior y posterior conservaron filas, auditorías y todos los contadores sin cambios.

El estado final contiene exactamente la matrícula esperada, el cupo reducido y `estado_expediente=Activo`, con el campo separado `estado` sin cambios; se comprobó la auditoría exacta `MatricularInfante`. Hubo 11 auditorías finales: las diez anteriores más la nueva. Se preservó el snapshot de lista de espera; todos los recorridos previos y el texto seleccionado de los cuatro PDF pasaron, y se informó limpieza.

Esta es cobertura nueva, no una corrección de aplicación. El POST solo está probado parcialmente: éxito y duplicado para esa identidad y fixture, no todos los límites ni roles. La limitación final del recorrido de tutor permanece: no hay prueba de IPC allí. La revisión visual PDF y demás pendientes de S8 continúan abiertos; no se acredita cierre integral. Este corte conserva su alcance histórico; el estado del último intento figura arriba.

## S8 — job 43, texto seleccionado de PDF (histórico parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 43 terminó exit 0. Sobre PDF reales y fixtures sintéticos, `pdftotext` confirmó para Directora DNI, nombre, tutor, escuela y grupo sanguíneo de la ficha de infante; en comedor pasaron la fecha y el oráculo estricto `-layout`, con una cabecera y una fila sintética Mañana 1/1/0; también pasaron los marcadores sintéticos anual e histórico. Son comprobaciones seleccionadas, no certificación de contenido completo.

Jobs 41 y 42 permanecen registrados como FAILED: el diagnóstico de la fila real identificó un oráculo de orden de extracción incorrecto, no un bug de aplicación demostrado. El worker informó PASS de casos negativos del parser estricto. Los recorridos anteriores siguieron en verde; exactamente diez auditorías finales, snapshots y filas de informes e historial sin cambios, y limpieza informada. Las comprobaciones reales exitosas por rol de jobs 40 y 43 prevalecen sobre la etiqueta estática desactualizada `historicalSuccess='pending_parent_audit'`.

Solo se dispone de `pdftotext`, sin herramienta visual PDF instalada: revisión visual pendiente; no se certifican accesibilidad AA ni contenido completo. S8 sigue abierto. Este corte prevalece sobre pendientes históricos donde difieran, sin borrar su historia.

## S8 — checkpoint vigente: job 40, PDF anual e histórico (parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 40 terminó exit 0 en DB aislada propia con fixtures sintéticos, incluido informe anual en estado aprobado y copia histórica. El PDF anual respondió 200 para SuperAdmin no directivo y Directora, y 403 para auxiliar; el histórico respondió 200 para Directora y 403 para SuperAdmin no directivo y auxiliar, conforme a las guardias esperadas de fuente. En los éxitos se comprobaron attachment e inline, nombre con año, MIME, disposición y firma PDF. Se conservaron las comprobaciones 404 esperadas para año ausente e historial ausente.

El parent verificó las comprobaciones reales: la etiqueta estática del driver `historicalSuccess='pending_parent_audit'` está desactualizada y no es autoridad sobre ese resultado. Se preservaron los snapshots de informes e historial, los flujos anteriores y exactamente diez auditorías; se informó limpieza. No se invocaron comandos de aprobación, generación de informes ni LLM; el estado aprobado era solo dato fixture. El contenido y la presentación visual del PDF siguen sin verificarse.

Job 40 supera el pendiente de éxito anual e histórico de job 39 sin borrar su historia. S8 permanece abierto: quedan UI, rutas y POST seguros y otros flujos, rendimiento, SMTP y accesibilidad global; no se acredita cobertura integral.


## S8 — checkpoint vigente: job 39, lectura de informes (parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 39 terminó exit 0; lectura de informes: SuperAdmin no directivo 12/12, Directora 13/13 y auxiliar 5/5. El PDF de auditoría respondió 200 en modos attachment e inline para SuperAdmin y Directora, y 403 para auxiliar. Se comprobaron MIME, disposición, firma y estructura básica; esto no certifica contenido ni presentación visual.

Sin fixture anual aprobado, el PDF anual respondió 404 con la constante exacta esperada para ambos roles administrativos y 403 para auxiliar. Sin versión histórica existente, Directora recibió 404 con el cuerpo exacto esperado, SuperAdmin no directivo 403 por guardia directiva y auxiliar 403. Son comprobaciones de error, no de éxito anual o histórico. No se generaron informes ni se invocaron LLM o servicios. Se informaron exactamente diez auditorías, snapshots sin cambios y limpieza.

S8 sigue parcial: el éxito anual y el histórico requieren un informe sintético aprobado y un fixture de historial; no se acredita cobertura integral de informes. Este corte prevalece sobre preparaciones y checkpoints históricos donde difieran.

## S8 — checkpoint vigente: job 38, PDF de infantes y comedor (parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 38 terminó exit 0 en MySQL con el recorrido completo. Las comprobaciones PDF fueron SuperAdmin no directivo 18/18, Directora 24/24 y auxiliar 18/18. La plantilla en blanco y la ficha de infante respondieron 200 en modos attachment e inline para los tres roles; comedor respondió 200 para Directora y 403 para los otros dos, conforme a la expectativa derivada de fuente. Se preservaron los demás flujos, con exactamente diez auditorías y limpieza informada. Las comprobaciones PDF abarcan metadatos, firma y estructura básica, no contenido visual ni identidad completa.

Los jobs 35–37 observaron 503 reales en la ficha; el diagnóstico de ejecución con `0exceptions[]` no identificó la causa. La fuente y la regresión sí la identificaron: la corrección productiva `0567055c` sustituye `fm.obra_social` y `fm.observaciones_generales` por alias NULL porque esas columnas no existen en el esquema canónico, sin escribir el esquema de DB. El esquema histórico es desconocido; no se afirma compatibilidad histórica. El worker inicial agotó tiempo y dejó trabajo parcial: no se registró RED del nuevo contrato aislado. El contrato obtuvo GREEN 17/17; la verificación independiente también dio PASS 17/17 con Dompdf real y SQLite. El contrato aislado comprueba escape HTML y banderas clínicas, no el aspecto visual global del PDF.

Revisión nativa `review-b8a2ee8527c3f364`: cerrada y aprobada, dos lentes consumidas; dos WARNING no bloqueantes de carácter informativo. Se registran literalmente las afirmaciones, ambas en `controllers/InfantController.php:28`:

> R1-medical-data-omitted: The infant dossier query now replaces existing medical fields with NULL, so generated infant dossiers no longer include the stored social-insurance and general-medical-observation values. This is a concrete data-loss regression for any valid dossier request that previously exposed those fields.

> R3-001: The candidate replaces the infant's persisted medical insurance and general medical observations with SQL NULL values for every dossier PDF. A valid record containing either field will now render those values as absent, regressing the baseline behavior and potentially omitting medical information from the exported dossier.

Estas afirmaciones se conservan sin descartarlas: el esquema canónico carece de esas columnas y no se inspeccionó historia de esquema; por tanto la existencia previa de tales valores en otros esquemas no queda establecida por esta evidencia. No se reabre ni corrige el recibo de revisión.

S8 sigue abierto: restan contenido e identidad completos y presentación visual de PDF, otros flujos y rutas, rendimiento, SMTP y accesibilidad global. Este corte prevalece sobre pendientes históricos sin borrarlos; no certifica cobertura integral.


## S8 — checkpoint vigente: job 34, exportaciones de personal (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 34 terminó exit 0. La lectura de exportaciones obtuvo SuperAdmin no directivo 18/18, Directora 18/18 y auxiliar 3/3, incluidas las comprobaciones de denegación. Las rutas reales comprobadas fueron GET `/personal/plantilla-pdf`, `/personal/exportar-pdf` y `/personal/exportar`.

El CSV se comprobó con filtro acotado al DNI sintético `90000001`, encabezado, fila e identidad; no hubo columnas de credenciales y `credentialColumnPresent` fue `false`. En los PDF se comprobaron MIME, cabecera de disposición y estructura básica `%PDF` y EOF: esto no certifica renderizado visual. Se comprobó foco visible en los tres enlaces, sin activarlos ni demostrar navegación. No se registraron contenidos ni credenciales.

El array `findings` del driver contiene `INFORMATION`, `visible: true` y `credentialColumnPresent: false`: son observaciones, no defectos ni bugs nuevos. Se preservaron todos los recorridos anteriores y snapshots exactos; hubo exactamente diez auditorías y se informó limpieza.

S8 sigue parcial: restan otros PDF, su comprobación visual, casos límite de exportación y otros recorridos, además de rendimiento, SMTP y accesibilidad global. No se afirma cobertura integral de las 94 rutas. Este corte prevalece sobre pendientes de cortes anteriores sin borrar su historia.

## S8 — checkpoint vigente: job 33, lectura de cuentas (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 32 comprobó los formularios de lectura de cuentas por rol, pero confirmó `bare_denial` en restablecimiento para SuperAdmin no directivo y auxiliar. Tras la corrección `8c7b2f1`, job 33 terminó exit 0, sin hallazgos de cuentas y con todas sus comprobaciones aprobadas. La lectura cubrió cambio de contraseña por las tres identidades y restablecimiento con fixture: Directora accede al formulario y SuperAdmin no directivo y auxiliar reciben la denegación correspondiente. Recuperación anónima se examinó solo por metadatos; no se enviaron POST de cuentas ni se registraron valores de credenciales.

La corrección presenta la denegación HTML compartida y preserva autorización, lecturas, JSON y el comportamiento genérico. El contrato HTTP obtuvo 38/38 tanto por parent como por writer y autenticación 19 comprobaciones aprobadas por writer. El parent confirma además 38 comprobaciones HTTP e integración real completa de navegador en job 33, exactamente diez auditorías, preservación de comprobaciones anteriores y limpieza.

Revisión nativa `review-4886b0557df0cc5f`: cerrada y aprobada, dos lentes consumidas (riesgo y confiabilidad), sin advisory. El verificador independiente dio PASS estático, pero ejecución NO DISPONIBLE: setup agotó 60 s y el intento con PATH limpio malformado terminó exit 127 (entorno Files/OpenSSH), sin ejecutar PHP ni comprobación alguna; no queda presupuesto de reintento. Esto no constituye certificación independiente de ejecución.

S8 sigue parcial: no se realizaron escrituras de cuentas; quedan SMTP, rendimiento, accesibilidad global y rutas y flujos restantes. Este checkpoint prevalece sobre afirmaciones pendientes de los cortes históricos inferiores sin borrarlas; no acredita cierre integral.


## S8 — checkpoint vigente: job 31, lectura de personal (alcance parcial)

Evidencia de ejecución real comunicada por el parent, no reejecutada en esta edición: job 31 terminó exit 0. Lectura de personal: SuperAdmin no directivo 3/3 (ficha GET 200, baja GET 200, PIN GET 403); Directora 13/13 (el enlace de fila abre tarjeta rápida, modal PIN con metadatos, ficha completa GET 200 renderizada, baja GET 200 renderizada y PIN GET 200 con metadatos del formulario); auxiliar 3/3, las tres respuestas 403. La tarjeta rápida no ofrece enlace a la ficha completa: es una brecha intencional de descubribilidad, no una ruta ausente.

No se envió POST de baja ni PIN, ni se registraron credenciales o capturas de ellas. Se preservaron los demás recorridos y comprobaciones, con exactamente diez auditorías finales y limpieza informada. La matriz canónica de 27 GET y sus estados por rol se conserva; este recorrido específico con fixture no sustituye esa matriz ni demuestra escrituras.

S8 sigue abierto: exportaciones, reactivación con fixture inactivo, pantallas de cuentas y otras rutas GET quedan pendientes de determinar posteriormente, además de otros flujos, rendimiento, SMTP y accesibilidad global. Este checkpoint prevalece sobre preparaciones y cortes históricos inferiores cuando difieran; no acredita cierre integral.

## S8 — checkpoint vigente: job 30 (alcance parcial)

Evidencia de la ejecución real comunicada por el parent, no reejecutada en esta edición: job 30 terminó exit 0; disponibilidad móvil obtuvo 4/4 comprobaciones y clasificación `all_controls_reachable`. Las diez casillas semanales recibieron foco visible de 3 px sólido púrpura y, tras desplazamiento explícito centrado, quedaron estrictamente dentro del viewport, sin recorte por ancestros (`ancestorClipping: false`). La medición inicial tras esperar fuentes informó cero fuera; la matriz aún informó tres fuera en una medición anterior a la estabilización de fuentes y layout. Esa discrepancia no confirma un defecto de producto y esta evidencia no justifica cambiar CSS productivo.

Job 28 terminó exit 0 pero su lista vacía y cero controles fuera produjeron un PASS vacuo, no prueba de alcanzabilidad. Job 29 sí enfocó las diez casillas, pero el desplazamiento mínimo nativo dejó Viernes 2 con bottom 844.390625 frente a viewport 844: el fallo estricto por 0.390625 px fue una suposición de la prueba, no inaccesibilidad confirmada. El desplazamiento explícito real de job 30 aporta la comprobación posterior; se conservan ambos antecedentes y sus límites.

Las capturas existentes de la matriz se restauraron exactamente antes de job 30; la ejecución real incluyó 22 capturas. Se preservaron las demás comprobaciones: clínica 13/13, asistencia 11/11, ediciones de infante y personal 7/7 cada una, y exactamente diez auditorías; se informó limpieza. No se atribuye un hash al próximo commit, a cargo del parent.

S8 sigue abierto en su conjunto: restan rutas, mutaciones y otros flujos, rendimiento, SMTP y accesibilidad global; no se certifica cobertura integral ni accesibilidad general. Los cortes inferiores son históricos y este checkpoint prevalece donde difieran.


## S8 — checkpoint histórico: job 27 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición: job 27 terminó con exit 0 y asistencia UI 11/11 PASS. El recorrido real utilizó GET nativo, sala y custodia sintéticas, CSRF y planilla; seleccionó Presente, envió el POST y comprobó redirección y éxito. El enlace a comedor conservó fecha y filtro Mañana; se observaron 1 presente, 1 ración estándar y 0 especiales, además de la identidad en historial.

El estado final comprobado contiene exactamente una asistencia, un evento y una orden; hay exactamente dos auditorías nuevas, `Emitir Orden Comedor` y `Tomar Asistencia`, y diez auditorías totales exactas. Se preservaron los inicios de sesión, tutor y ediciones clínicas anteriores. Clínica sigue 13/13 PASS: para el rechazo comprobado, filas clínicas, auditorías y TODOS los contadores permanecieron sin cambios, con el alcance específico del job 26 conservado abajo.

El fixture sintético asigna explícitamente custodia a la auxiliar: por ello `aux/asistencia` espera ahora 200, frente al 403 de la línea base anterior sin esa custodia. Es una corrección del contexto del fixture, no un cambio de autorización. El timeout del writer se recuperó como trabajo parcial validado estáticamente antes del job 27 del parent; no se atribuye RED ni ejecución funcional inventados. Esta unidad documental no cambia código productivo.

S8, T9 y T12 siguen abiertos: no se declara completa la auditoría de las 94 rutas ni de las 61 plantillas, ni certificación de accesibilidad; restan otros flujos, componentes clínicos, rendimiento y SMTP. En móvil, las tres acciones de disponibilidad aún requieren verificación real: podrían usar desplazamiento horizontal contenido; no se declara defecto. Los checkpoints inferiores son históricos y el presente prevalece donde difieran.

## S8 — checkpoint histórico: job 26 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición; este corte prevalece sobre los estados pendientes de cortes anteriores. Job 26 terminó exit 0: clínica 13/13, incluida la restricción nativa inicial por fecha de aplicación obligatoria ausente. Tras completar la fecha, el nombre de vacuna en espacios pasó la validación nativa y el servidor respondió 409 con el mensaje exacto `Nombre de vacuna y dosis son obligatorios.`. Los snapshots IPC antes y después del rechazo comprobaron sin cambios las filas clínicas especificadas, auditorías y TODOS los contadores `AUTO_INCREMENT`; no se extiende esa garantía a otros rechazos. La identidad final exacta de ficha y vacuna y sus auditorías se comprobó, con ocho eventos completos.

Job 25 permanece registrado como fallido: no hubo POST por faltar la fecha de aplicación requerida; no demuestra defecto de la aplicación. La evidencia del job 26 supera la mención anterior de rechazo clínico pendiente sin borrar ese historial. Se preservaron las comprobaciones previas de navegación, tutor y GET, y las ediciones de infante 7/7 y personal 7/7. La ficha completa de personal se verificó después de editar; sigue faltando únicamente su enlace desde la tarjeta rápida.

S8 y T12 siguen abiertos: faltan escrituras de asistencia, otros componentes clínicos, accesibilidad global, rendimiento y SMTP, además de otras superficies; no se afirma cobertura de las 94 rutas. En móvil, tres acciones de disponibilidad quedaron fuera de las métricas: no se confirma aún un defecto. El commit de las nuevas pruebas unitarias clínicas corresponde al parent.

## S8 — checkpoint histórico: jobs 19–23 (alcance parcial)

Evidencia comunicada por el parent, no reejecutada en esta edición; este corte prevalece sobre las afirmaciones de estado de los cortes históricos inferiores. Job 23 terminó exit 0: edición de infante 7/7 y personal 7/7; la ficha completa de personal se comprobó mediante POST, redirección, respuesta 200 y valor tras recarga. El enlace desde la tarjeta rápida sigue ausente: es un límite de descubribilidad, no ausencia global de cobertura de la ficha. El driver permite POST solo a los dos IDs de fixture en las rutas correspondientes.

El estado final de DB2 preservó los deltas exactos de campos y todos los demás fixtures. Hubo exactamente seis auditorías: tres login, una creación de tutor y dos ediciones, con actor, tabla, ID, acción, detalle e IP comprobados. El snapshot prueba estado final, no contadores por cada rechazo ni una garantía más amplia. Jobs 20 (selector) y 21/22 (expectativa equivocada de tres auditorías totales al olvidar login) permanecen registrados como fallidos; no son bugs demostrados de la aplicación.

Job 19: corrección SVG en `78d35ad`, contrato de render 6 comprobaciones y desaparición de los errores reales de consola tanto en dashboard como en admin. Revisión nativa `review-7c3d37e49ca16f39` cerrada y consumida (burned), con un advisory no bloqueante íntegro:

- R3-dashboard-svg-contract-coverage: The new contract verifies only the synthetic dashboard render with an empty layout and two counts of synthetic spaces. It does not exercise the normal dashboard layout, real data shapes, or browser SVG rendering, so it can pass while integration-specific rendering regressions remain undetected.

En los 81 GET no hubo denegaciones desnudas ni estados inesperados. Job 23 todavía etiqueta el 400 esperado de baja como `browser_errors`; no es un bug confirmado. Auditoría parcial: siguen pendientes escrituras clínicas y de asistencia, las demás de las 94 rutas, contraste, rendimiento y SMTP, entre otras superficies. No se declara completo S8 ni T12. Último commit comunicado `78d35ad`; el siguiente commit del harness corresponde al parent.


## S8 — consolidación vigente comunicada por el parent

Las secciones inferiores son cortes históricos. Diseño sincronizado y tres alternativas `fc6fb41`; elección humana propuesta 02 ya citada abajo. Harness poblado `62f6c01`: infantes 14/14, personal 10/10, ficha completa pendiente; tutor 12/12 y auxiliar 3/3. Sidebar `beb38f8`: PHP 56/56, navegación 77/77 y navegación nueva GREEN 15/15 tras RED 13/15 del primer Escape. Middleware HTML `893c161` 19/19; cinco denegaciones de controlador `eabd0b5` 28/28 incluyendo Accept q=0; restantes de asistencia y alertas `3be9379` 25/25. Contratos HTTP preservados 72/72 (25+28+19).

Job 17: 81 GET, tres identidades, sin `bare_denial`; 403 esperados con título, main y enlace de retorno; sin high. Job 18: mismos GET y recorridos verdes según parent; parseo de consola pendiente. Consola en `/` y `/admin` aún sin clasificar; 400 de baja sin ID es respuesta esperada por recurso, no defecto. Tutor 26/26 PASS del parent; preparación independiente del fixture falló con `no such table` y `unlink` booleano: no se borra el fallo ni se atribuye defecto a la aplicación.

Review Risk 3 `review-c8ff62572673edc9`: cerrada, aprobada y consumida (burned). Risk 2 `review-6f3e82c43bf588a8`: cerrada. Todos los siguientes claims son WARNING informativos no bloqueantes; no reabren el recibo ni implican corrección:

- R2-split-shell-boundary: The new application-shell structure is opened and closed across separate layout partials, with a bare closing </div> at the start of this file and its matching closure deferred to footer.php. This makes the DOM nesting implicit and fragile: future changes to header, navigation, or footer can silently place main content or the footer outside the intended shell.
- R3-sidebar-role-fixture: La prueba declara usuarios en la variable local `$user`, pero no establece explícitamente la sesión o el contexto de autenticación que consumen normalmente las vistas de layout. Por ello, las comprobaciones de navegación para Directora y Auxiliar pueden ejecutarse con el usuario global/default en lugar de con cada identidad declarada, dejando sin probar realmente los límites por rol.
- R3-sidebar-runtime-coverage: El contrato nuevo solo inspecciona HTML y presencia de reglas CSS; no ejercita el comportamiento introducido por `matchMedia`, la apertura/cierre responsive de `<details>`, Escape, devolución de foco al summary, submenús abiertos ni el layout en distintos viewport. Un resultado PASS de este archivo no demostraría esos flujos interactivos.
- R2-001: The denial-path fixture is duplicated in two separate loops, so adding or removing a case in one loop can silently leave the HTML and JSON coverage out of sync.
- R2-002: Response-header retrieval uses an opaque eval fallback, which obscures the test's behavior and makes failures harder to diagnose; the test could normalize access to the standard HTTP response-header variable directly.

Risk 2 `review-355b038af92cf147` y `review-bf57857bc2abb8ee` cerradas sin claims. Las 22 capturas sintéticas permanecen no rastreadas y no seleccionadas para Git; no están versionadas. S8 sigue abierto: escrituras ampliadas aisladas, rendimiento, SMTP, contraste, ficha completa de personal y otras superficies pendientes; T12 no se cierra. No hay pregunta de producto detenida.


## S8 — checkpoint posterior: job 14 y shell lateral

Evidencia comunicada por el parent: job 14 con datos sintéticos poblados, infantes 14/14 y personal 10/10; queda sin cubrir la ficha completa de personal, ausente el enlace desde la tarjeta rápida. Tutor 12/12 y auxiliar 3/3 en sus recorridos acotados. El fixture quedó preservado en estado final; esto no demuestra contadores por rechazo. Base privada intacta; proceso y espejo aislados limpiados.

La persona eligió literalmente «Barra lateral — recomendada para escritorio» (design/sgiel-audit-navigation/02-barra-lateral.html). Las tres propuestas y seis viewports son artefactos estáticos, no pruebas de la aplicación. El shell lateral está implementado, pendiente de revisión nativa independiente del ítem compartido 3. Navegación nueva en navegador: RED 13/15, primer Escape cerraba el exterior y foco incorrecto; GREEN 15/15 al ceder Escape cuando abre un submenú. Contratos PHP de sidebar 56/56 y navegación por rol 77/77 rerun independientemente. No certifican todos los roles ni el shell completo.

El parent observó en inicio desktop título y contenido principal visibles, con parte superior aproximadamente en 129 px y navegación lateral; en salas a 390 px, header ~244 px, navegación ~70 px y main ~332 px, frente al corte anterior ~550 px. Son observaciones puntuales, no conformidad AA ni rendimiento global.

Sigue confirmada la UX de 403 desnudo sin layout de error compartido; errores de consola en dashboard/admin siguen sin clasificar. GET de baja sin ID da 400 esperado, no bug JS. Pendientes recorridos más amplios por rol, ficha completa, escrituras clínicas y de personal aisladas, SMTP, rendimiento, contraste y accesibilidad. T3 agotado permanece intacto; S8 no está cerrado. Los commits de artboards, harness y shell corresponden al parent; IDs aún desconocidos. Los cortes inferiores son históricos.

## S8 — resultado vigente job 10 (parent)

Auditoría real exit 0 en 23 s: tres identidades, 27 rutas y 81 GET. Tutor UI real 12/12 PASS: alta válida 303 y vista creada; tanto inválido como duplicado 422 con alerta exacta, campos retenidos, modal visible y foco de teclado. MySQL propio: estado final exacto de un tutor y una auditoría PASS, sin demostrar contadores nativos por rechazo; instancia y espejo limpiados. Sin escrituras de red no deseadas y bloqueos externos 0.

Las tres correcciones pasaron writer, independiente y parent: activo 7/7 cada uno, navegación 77/77 cada uno y tutor 26/26 cada uno, además del navegador 12/12. Denegación 403 desnuda sigue como hallazgo UX, no 500; el único error de navegador Directora/baja 400 era esperado por ID ausente y clasificación duplicada, no defecto productivo. De 18 capturas generadas, el parent revisó visualmente solo Directora inicio desktop y salas móvil. Los cortes inferiores son históricos; sus referencias a job 10 pendiente quedan superadas por este resultado.

S8 sigue parcial: próxima superficie, infantes y personal con datos sintéticos poblados; faltan permisos, clínica, búsqueda, errores, responsive, contraste y otros recorridos. Reorganización visual importante requiere propuesta previa con sistema de diseño vigente o solicitar sincronización de fuentes obsoletas; decisión aún no consultada al usuario. Parent prevé commits por infraestructura (dos archivos nuevos y plan/matriz; total por confirmar), activo y test, navegación y test, tutor controlador/vista y test; conservar artefactos con comportamiento, inicialmente infraestructura y tres documentos de evidencia, pies posteriores tras commits. Ningún hash nuevo atribuido.

## S8 — corte anterior antes de commits (evidencia del parent)

S8 sigue **parcial**, sin cierre global. Job 4: smoke MySQL 8.4.3 propio con identidad no root y cleanup PASS. Job 5: `index.php` real, una identidad, 13 GET (10×200, 3×403 esperados por falta de vínculo Directora); job 6: dos identidades, 26 GET; jobs 7/8/9: tres identidades, 27 GET cada una, 81 requests por job, métricas a 1440 y 390 px. Todas las cuentas sintéticas válidas usaron autenticación completa, no sesión inyectada. Inventario 94 rutas/61 plantillas no equivale a las 27 rutas cubiertas. Los 403 esperados no son bug; ID vacío en baja de infante produce 400, no página blanca productiva. Las pantallas blancas informadas por usuario no se reprodujeron todas. En job 9 las respuestas 200 esperadas cubiertas no tuvieron 500, sin extrapolar conteos.

Defectos confirmados corregidos, sin cambio de política productiva:
- Activo `spaces-ui.css` ausente de allowlist en `index.php`: RED 3, GREEN 7 con negativos de seguridad; independiente 7.
- Navegación anunciaba tres enlaces exclusivos de Directora al administrador sin vínculo: RED seis fallos, GREEN 77; independiente 77.
- Tutor devolvía 422 desnudo y perdía formulario: job 8 observó `fields retained` FALSE; controlador/vista ahora renderizan 422 con allowlist escapada y reapertura del modal. Test nuevo RED 16 fallos, GREEN 26; independiente 26 y parent 26. Job 9 retuvo campos; dos mensajes fallaron con el oráculo anterior de body completo. Driver corregido exige alerta visible de texto exacto, modal y foco; job 10 está en curso, **sin PASS atribuido** hasta resultado del parent. Alta válida 303 y estado final exacto de un tutor y una auditoría PASS en jobs 8/9; no demuestra contador nativo por rechazo.

Las 18 capturas están en `docs/evidencias/operational-overview-screenshots/`, nombres `audit-{admin,director,auxiliar}-{home,infantes,personal,salas}-{desktop,mobile}.png` según combinaciones existentes. El parent leyó visualmente `audit-director-salas-mobile.png`: header/navegación ocupan aproximadamente 550 px antes del contenido principal; y dashboard desktop: tarjetas y barras de título densas. Una reorganización importante exige propuesta visual antes de implementar; la oferta de diseño/sistema está pendiente, no sincronizada todavía. UX de 403 desnudo sigue trazada sin corrección global.

Siguiente unidad: datos sintéticos poblados y flujos reales de infantes/personal, contraste y teclado en formularios; propuesta de arquitectura de información mayor pendiente. No se reinician presupuestos ni ciclos históricos. El parent separará commits de harness y las tres unidades productivas; no se atribuyen hashes nuevos.

## S8 — Job 9 y corrección del oráculo

Según el parent, el recorrido real posterior a la corrección de tutores produjo 7 comprobaciones: 5 PASS y `invalid_message` y `duplicate_message` false. Se observaron HTTP 422 y retención de campos; creación válida y auditoría DB exacta PASS. El driver comparaba el texto de todo el body con el mensaje de la respuesta anterior simple, aunque la vista ahora renderiza HTML completo con `role="alert"`; estas dos clasificaciones son del harness, no defectos de producto confirmados. El oráculo corregido exige alerta visible con texto español exacto, campos retenidos, modal visible y foco por teclado en ambos rechazos; aún no se ejecutó y no demuestra PASS.

Para SuperAdmin sin vínculo operativo, cuatro expectativas 403 se cotejaron con las guardas de los controladores y modelos: revisión de ausencias, comedor y las dos alertas de Directora. Las respuestas 403 esperadas no deben duplicarse como errores JS por la consola de recurso HTTP; la UX de denegación desnuda se registra por separado. El fixture actual vincula auxiliar a `auxiliar_sala`; disponibilidad se espera 200 para auxiliar y 403 para Directora por rol. Los conteos corregidos y la visibilidad real de la alerta requieren una única auditoría posterior del parent; no se afirman resultados nuevos.

## S8 — Job 7 comunicado por parent; sin aceptación integral

Job 7 terminó exit 0 con tres identidades y 27 GET por identidad: 81 resultados con métricas desktop y móvil, no 81 pruebas aprobadas. El conteo de hallazgos del driver duplica errores de consola asociados a 403; requiere reconciliación, no sumar eventos como defectos independientes. Las identidades son SuperAdmin sin vínculo operativo, SuperAdmin con Directora activa vinculada y Personal Pedagogico auxiliar; Directora no es un rol web adicional. Los 403 adicionales de `/infantes/lote` y `/infantes/baja` para el administrador sin vínculo responden a DirectorPolicy; para Directora, `/infantes/baja` sin ID devuelve 400 por datos incompletos, no es defecto. La auxiliar de ese job carecía de relación `auxiliar_sala`, por lo que disponibilidad no probó el caso operativo completo.

El espejo copia todo `public`, incluido `spaces-ui.css`, pero `index.php` no incluye ese archivo en su allowlist: el activo fallido requiere diagnóstico de respuesta real, no declarar que faltaba en la copia. No se ejecutó aún el nuevo recorrido con la navegación local modificada ni el recorrido de escritura de tutor; quedan pendientes verificación DB/auditoría, navegación por teclado, capturas pobladas de infantes, móvil, zoom y el resto de S8.

## S8 — Job 6 comunicado por parent; extensión aún sin ejecutar

Job 6: dos identidades autenticadas reales, 13 GET por identidad (26 en total), exit 0; en `/salas` de Directora se observó un activo fallido y un error de consola, sin URL ni estado capturados. La causa y el recurso permanecen desconocidos. Ocho capturas existentes corresponden a dashboard y personal, desktop y móvil por ambas identidades; no implican revisión visual. Los tres 403 del SuperAdmin sin vínculo operativo son esperados por las guardas, pero la denegación desnuda y la navegación que anuncia esos tres destinos son hallazgos UX, no PASS ni permiso para cambiar roles. Los controles de menús cerrados no son faltantes por tamaño cero.

La próxima ejecución del parent está pendiente: el driver propone 27 GET por cada una de tres identidades, con auxiliar pedagógica sintética, capturas adicionales y métricas; cobertura propuesta no es cobertura observada. No se realizó nueva ejecución ni corrección de producto en esta unidad. Verificar visualmente las capturas, los estados efectivos y los mensajes sanitizados después del recorrido. CRUD, teclado más amplio, zoom y demás variantes siguen pendientes.

## S8 — navegador real: corte comunicado por parent

Job 5 del parent: login real SuperAdmin sintético sin vínculo de Directora; 13 GET, 10 HTTP 200 con contenido principal y 3 HTTP 403 (`/salas`, `/tutores/alta`, `/infantes/espera`), sin 500 ni fallos JS/activos en las páginas 200. Las tres denegaciones requieren cotejo de política: `SpaceController`, `TutorController` e `InfantController::waitlist` exigen `DirectorPolicy`, que busca personal activo vinculado con función Directora. Denegación sin título/main es UX de error separada, no pantalla de negocio blanca. Los tres controles de tamaño cero en `/personal` pueden pertenecer a menús cerrados: no defecto confirmado. Proceso y raíz MySQL propios detenidos/limpios según parent; falta confirmación de limpieza del espejo, no inferirla. El siguiente driver añade Directora vinculada y clasificación, sin ejecución ni PASS global; auxiliar y demás recorridos pendientes.

## S8 — actualización de capacidad

El ejecutable autorizado `C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe --version` devolvió exit 0 y versión 8.4.3. La persona aceptó `seed_fixture` fijo únicamente dentro de una instancia propia aislada con datadir temporal, puerto único distinto de 3306 y guardia de identidad; la aplicación debe usar cuenta no root restringida a esa base. No se creó instancia ni proceso de servidor, no se conectó a MySQL de trabajo y no se ejecutó login ni navegador. El harness, las pruebas negativas de guardia y el smoke real siguen pendientes; no se atribuye cobertura de rutas.

## S8 — capacidad física y siguiente unidad (no ejecución de recorridos)

HEAD `87dc8b1`; cambios ajenos no rastreados `docs/CONTINUAR-AQUI.md` y `nul` preservados. Inventario vigente: 94 rutas declaradas y 61 plantillas rastreadas; detalle y alias en [ux-view-trace.md](ux-view-trace.md).

- PHP CLI 8.5.12 con `pdo_mysql`, `mysqli` y SQLite; Node 22.20.0, npm 10.9.3. `@playwright/test` resuelve localmente; navegador y su versión no comprobados. Dos procesos `mysqld.exe` y dos `httpd.exe` observados; no se conectó a ellos. `mysql`, `mysqld`, `mariadbd` no están en PATH. GET público `http://localhost/SGIEL/login`: HTTP 200 `text/html`; raíz devuelve 303. No se inspeccionó visualmente ni se envió formulario.
- Tests existentes fijan `C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe`; existencia y versión no comprobadas porque está fuera del proyecto y no se autorizó ejecutar ruta externa. Para comprobar exclusivamente `--version`, solicitar autorización para esa ruta absoluta; no asumir su disponibilidad ni tocar instancias existentes.
- `index.php` sirve login GET sin DB; demás rutas usan `config/Database.php`, que exige cuenta no root con contraseña y lee `config/local.php` si existe. Clon debe excluirlo y excluir `.env`, datos privados, `odd` y scratch; fijar entorno explícito al servidor descartable y aislar correo/red y sesiones. Nunca copiar ni leer configuración real.
- `lib/Seed/NativeMysqlFactory.php` crea servidor y esquema propios en `storage/seed-native-*`, puerto loopback no 3306 e identidad; helpers `tests/mysql-fresh-install-disposable.php`, `tests/mysql-seed-disposable.php` y `tests/fixtures/mysql-seed-native-worker.php` son puntos de partida, no acreditan login completo: la semilla sintética declara omisiones y crea secretos efímeros. Factory usa root internamente; aplicación exige usuario dedicado no root. Diseñar y demostrar creación restringida de cuenta descartable y roles sintéticos, cierre y aislamiento antes de POST. No se ejecutó factory, instalación, migración, seed ni base.
- Candidato para próxima autorización de writer: `tests/full-app-isolated-browser.cjs` y `tests/fixtures/full-app-isolated-runtime.php` (driver y bootstrap efímero); evidencia `docs/evidencias/ux-view-trace.md`, `docs/evidencias/ux-current-checkpoint.md`, plan `odd/tasks/ux-findings-closure.md`. Son rutas propuestas, no autorización presente. Clonar solo `index.php`, `config/routes.php`, `config/bootstrap.php`, `config/Database.php`, `controllers/`, `models/`, `middleware/`, `services/`, `lib/`, `views/`, `public/`, `database/schema.sql` y dependencias locales imprescindibles `vendor/` y `node_modules/`, previo filtrado explícito de enlaces y secretos; validar que dependencias no arrastren configuración privada. Scratch en temp de sistema; sin copiar DB o `storage`. No se ha probado que este allowlist baste. La factory presupone `storage` en su raíz: crear directorio vacío en clon temporal, nunca copiarlo. Excluir efectos externos de correo/IA antes de cada acción.


Corte documental S3/S4, **parcial; no aceptación final**. No se ejecutaron pruebas en esta consolidación. Índice y matriz histórica: [ux-session-reconciliation.md](ux-session-reconciliation.md), [ux-view-trace.md](ux-view-trace.md). La evidencia citada distingue fuente, render, HTTP sintético, binario y navegador; ninguna los hace equivalentes.

## Asignación conectada sintética, alcance local T9

En `ec6b440`, Chromium ejercitó formulario real → HTTP POST de controlador/modelo reales → 303 → GET de vista real, con SQLite sintético persistente: 7/7 etapas PASS writer y parent, exit 0; ambos chequeos de sintaxis exit 0. Assessment medium `reviewDue false`, sin nueva aprobación nativa; fuente productiva sin cambios. El contrato histórico de modelo 31/31 no se repitió. Tablero público, historial y auditoría muestran la asignación y actor sintético, y el GET posterior no cambia el snapshot. No prueba autenticación, dispatcher, concurrencia, visual ni reasignación forzada. Detalle y artefactos en [evidencia T9](attendance-kitchen-role-contract.md). T9 global y revisión nativa de comedor siguen pendientes; no se alteró fuente productiva.

## Matrícula: turno visible, alcance local T6

El formulario CU24 muestra el turno configurado junto al nombre y las vacantes de cada sala; mantiene `id_espacio` como única selección y muestra «Turno no disponible» si falta o no se reconoce. Contrato `php tests/matriculation-shift-view-contract.php`: RED exit 1 con tres etiquetas ausentes y GREEN exit 0; controlador y vista reales con SQLite en memoria, infante sintético inyectado al render por limitación de `filter_input` en CLI. Comprueba identidad, campos, acción POST, CSRF, ciclo, opciones y cupos; no prueba navegador, dispatcher ni persistencia. En `ff47cae`, `MatriculationController::form` selecciona el turno y la vista lo muestra en las opciones, sin cambiar el POST de `id_espacio`. El contrato del parent pasó; revisión nativa `review-217df8a466797874` aprobada, ACK consumido sin avisos, solo para este slice. No se conoce otro defecto de matrícula. T6 sigue parcial por el alcance original de fichas de personal, infantes y tutores, selección, teclado y acciones GET existentes.

## Actualización vigente: T6, T9 y retiros

T6/T9 se retomaron tras otras unidades por «continua»; la pausa histórica no es una postergación indefinida. T6 conserva cuatro contratos de campos 47/33/60/70 (210 comprobaciones), selección navegador 29/29 writer y parent y slice apellido aprobado solo aisladamente; no se ejecutó una prueba nueva. Quedan datos visibles, edad/estado, espera, matrícula y bajas, con flujos de modal dependientes de T3.

Retiros: `728f75f` CGI POST real con controlador/modelos públicos y SQLite en memoria, 8 PASS writer y parent, revisión `review-5a98d82e6514f943` APPROVED ACK consumido sin avisos; `e765023` vista real en navegador, 7 PASS writer y parent, validación nativa de motivo, payloads e historial escapado con 204 ficticio, assessment medium `reviewDue false`, sin aprobación; `1b947bb` vista→HTTP→controlador/modelos→SQLite sintético→redirect/render, 9 PASS writer y parent, assessment medium no debido, sin nueva revisión. Guardado de asistencia, presencia 1, retiro, presencia 0, historial actor/hora y asistencia y comida almacenadas intactas cierran esa frontera conectada sintética. CSS/JS bloqueados y actor/sesión/CSRF/dispatcher sintéticos: no prueban autenticación ni despacho de producción. Posteriormente `1d18e82` cubrió anulación y salida posterior conectadas con 15 PASS, y `46ad581` la búsqueda GET en navegador con 8 PASS, ambos writer y parent. El explorador independiente `mwygoqy9` declaró MET S1–S7; la función permanece `done_scoped` en `b4bc712`, no parcial: T3b y T4 están `done_scoped`, seis unidades cerradas en su alcance, no producción. Readback de búsqueda recrea SQLite por petición, no prueba persistencia entre peticiones. 15/24/38/4/10 históricos no repetidos. MySQL, DDL nativo y concurrencia son límites de despliegue, no prerrequisitos de toda UX.

T9 macro sigue parcial por sus restantes cortes de custodia, asignación y comedor; el flujo conectado positivo acotado está acreditado arriba, no la cobertura integral; el binding de revisión de comedor sigue discrepante, sin aprobación ni reintento. No transferir el cierre conectado de retiros a todo T9.

## Actualización vigente: T4, T8 y T10

Este corte reemplaza las caracterizaciones anteriores de exit 99 sin causa y header limitado a diagnóstico: no sustituye los fallos históricos. Siguen **3/12 unidades done en sus alcances acotados**, no cierre global.

- **PDF:** `5f4be52` identifica el ejecutable Git Xpdf 4.06; `pdftotext -v` devuelve 99 tanto con entorno reducido como heredado, por lo que PATH/entorno no es la causa. Fuente `pdftotext.cc` líneas 165, 185–188 y 338: 99 corresponde a esa ruta de versión. Solo se acepta para identidad con argumentos `-v`, banner exacto y stderr vacío; extracción exige exit 0. Clasificación 6/6, preparación exit 0, cuatro generaciones y extracciones exit 0 y 11/11 marcadores. Datos sintéticos, sin producción, impresión ni comedor. Chromium mostró personal legible 1/1 en `run-4sfenp` según revisión del parent; búsqueda DOM dio falso negativo. `run-A3Ynsr` falló selector iframe a 10 s pese a URL interna de frame presente. No se declara Chromium indisponible ni readiness o paginación automatizados; visual de auditoría, recibo y anual pendiente. Ciclo detenido, sin reintento.
- **Header:** `606e605` aplica `white-space: normal` al nombre en móvil ≤640 px. El nombre largo causaba raíz 375 a viewport 320: 340 px dentro de padre 269; contrafactual 375→320→375. RED 6/12 fallos antes del CSS; GREEN writer e independiente 12/12, capturas revisadas por parent con nombre visible y envuelto. `review-d4ddc971a6b16865` aprobada, ACK consumido solo para este slice, lentes legibilidad y fiabilidad. Avisos R2 geometría y líneas de texto frágiles, R3 fase before solo etiqueta artefactos y no recrea fuente anterior; RED previo a escritura no convierte el comando before actual en prueba histórica. Sin corrección adicional ni nueva revisión.
- **Settings:** tras `b525c83`, raíz actual 404 a 320 y 848 a 768 en ambos estados. Primera prueba 68 controles/58 fallos incluyó una exigencia vertical incorrecta del viewport inicial; diagnóstico `2vpQcQ` 68/32 incluye 28 resultados de controles no fiables por comparar coordenadas antes y después de scroll. Son errores propios del harness, no 58 o 32 defectos de producto. Dos contrafactuales de header sin efecto; causa desconocida, hipótesis grid span 2 no verificada en fuente. Ciclo detenido sin presupuesto nuevo.
- **Pausa histórica:** T6 y T9 fueron pospuestas por la persona hasta después de otras tareas y posteriormente retomadas según la actualización vigente. No se aplicaron migraciones 032/033 ni se accedió a configuración privada o base real, ni hubo instalación o push; discrepancia de binding de linaje comedor sin reintento ni reset. T3, otras pruebas integradas y revisiones pendientes conservan sus límites; documentación no equivale a resolverlos.

Detalles y evidencia: [responsive](responsive-view-matrix.md), [PDF](pdf-binary-current-contract.md). Sin pruebas funcionales nuevas en esta consolidación.

## Unidad aislada posterior

Según evidencia comunicada por el parent, el commit `245a1d757dcb9e3f508ea932c8acd0c81151e0dc`, base `f3e0cfb92399a957b606fb834d6a88c74332136a`, contiene 9 archivos, 313 adiciones y 8 eliminaciones, incluidas las pruebas aisladas de auditoría 8/8, tutores 13/13 y disponibilidad 10/10 y su documentación. La revisión nativa cerrada aprobó **solo esa unidad**; no aprueba el checkpoint original, T7 o T10 completos ni comedor. El assessment anteriormente no disponible es histórico para esa unidad nueva, no una limitación vigente de ella; las limitaciones de otras fuentes y unidades permanecen. El verifier independiente hizo inspección estática/lint, no runtime; no hubo repetición. Detalles y salvedades en [revisión aislada](ux-isolated-review-checkpoint.md).

## Endurecimiento posterior del harness, sin ejecución funcional

Según el parent, los cambios locales no confirmados separan las aserciones de alertas y retrasan PASS a stderr sin cambiar expectativas; añaden `finally` CGI a tutores y disponibilidad; y agregan en auditoría aserciones para los 55 marcadores y la frontera exacta 1000 antes de 1001. Se comunicó sintaxis 4/4 PASS, no pruebas funcionales actuales. Los resultados históricos 8/8, 13/13 y 10/10 corresponden a bytes anteriores; las revisiones nativas previas tampoco se transfieren a estos cambios. El verifier independiente `mwxq4em3` halló estructuras estáticamente consistentes salvo su afirmación de falta de `curl_close`: el parent comprobó PHP 8.5.12 y la [documentación oficial](https://www.php.net/manual/en/function.curl-close.php), que indica que no tiene efecto desde PHP 8.0 y está deprecated desde 8.5. Su ausencia explícita por sí sola no demuestra fuga de un `CurlHandle` local a la petición; no se añade la llamada deprecated ni se afirma una corrección de fuga.

## Base y estado de unidades

Checkpoint local de fuente, pruebas y documentación `50bca78` (`chore(checkpoint): preserve pending UX work and verification evidence`), anterior a esta actualización documental: guardado, **no certificado ni aprobado para producción**. El árbol conserva exclusiones no rastreadas; no fueron eliminadas. Slices anteriores confirmados: `e837b50` T5 inventario, `1f56c59` T1 PDF HTML, `aee3162` T2 teclado, `8a69e62` selección T6, `27a6c10` dashboard T7 y `cf06bcd` borrador de ausencias T7. El checkpoint preserva todo el trabajo pendiente de fuente, pruebas y documentación, sin convertirlo en verificación ni aprobación.

| Unidad | Estado y evidencia concreta |
|---|---|
| T1 | done_render_scoped: 15/15 render; PDF binario separado en T10. |
| T2 | done_keyboard_scoped: 10/10 teclado y 3/3 preservación; zoom CSS no es zoom nativo. |
| T3 | bloqueada, ciclo de corrección agotado; `public/sgiel-ui.js` sigue **sin certificar**. GREEN histórico 14/14 no resuelve PRESERVE 9/10. La persona aprobó `scoped_modal_reversal`: el parent retiró solo las tres líneas de transición responsables de la regresión, preservando el resto y la trampa `keydown`. Comprobó sintaxis y diff, sin repetición funcional ni navegador; accesibilidad y foco inicial no certificados, aún pueden fallar. El checkpoint `50bca78` conserva el estado anterior a esta reversión parcial. [Evidencia](modal-focus-contract.md). |
| T4 | partial_consolidated_pending_other_units: este corte no cierra dependencias ni sustituye spot-check o aceptación. |
| T5 | done_static_verified: 55/55 trazas, muestra independiente de 8 familias solo en fuente; no 55 vistas aceptadas visualmente. |
| T6 | parcial; CU-18 exige apellido de tutor, requisito canónico confirmado, no función opcional nueva. Contrato 17/17 y verifier independiente MET; los tres archivos de fuente `controllers/InfantController.php`, `models/InfantRegistry.php`, `views/infants/index.php` quedaron guardados en `50bca78`, sin certificar. Revisión nativa aprobada solo para el slice aislado de apellido de tutor; no transfiere aprobación al checkpoint primario ni cierra T6. [Evidencia](infant-tutor-surname-contract.md); [límite de revisión](ux-isolated-review-checkpoint.md). |
| T7 | parcial: dashboard 43/43 y diferencial 4/4; ausencias HTTP 15/15, ambos con spot parent. CGI sintético directo: [tutores 13/13](tutor-state-isolated-contract.md) y [disponibilidad 10/10](availability-state-isolated-contract.md), con snapshots SQL y sin dispatcher, middleware ni navegador; no prueban autenticación real, MySQL ni concurrencia. S5 decidido e implementado localmente: mínimo 8 caracteres y máximo 72 bytes; fuente de contraseña guardada en `50bca78`, sin certificación. Writer 17/17 → 23/23; verifier independiente 22/23 falló login largo y preparación de aislamiento; diagnóstico de solo lectura no atribuyó causa al prefijo bcrypt. Una corrección agrupada e instrumentación individual dieron writer 28/28, sin explicar la discrepancia independiente; límite agotado, sin tercer verifier. Evaluación nativa disponible, revisión pendiente; sin aprobación ni candidato consumido. [Evidencia](password-minimum-contract.md). |
| T8 | falló una ejecución: exit 1, 989 comprobaciones, 9 fallos. Corrección `local3gridcorrection` de settings confirmada en `b525c83`, pero sin verificación funcional ni repetición; no demuestra resolver el desborde. El assessment committed sobre parent `1e2c72ccccac5e315ab15b5924c76cf2056413a3` informó riesgo medium, `reviewDue false` y `under_budget`; el coordinador devolvió `request-context-requires-fresh-review` debido al contexto de solicitud suministrado, sin ejecución de linaje, aprobación ni revisión. Diagnóstico estático posterior de salas y ausencias sin causa total demostrada ni corrección global a ciegas. [Mediciones y límites](responsive-view-matrix.md). |
| T9 | guard_verified_independent_review_due para la guardia de comedor; T9 global sigue parcial. Verifier independiente `mwww94p3` MET: 16 comprobaciones pertinentes sin fallos frente a 17 PASS del writer; navegación 24/24, preview 3/3, UI 20/20, asistencia 16/16 y raciones 6/6. Auxiliar real denegada en GET/PDF/emisión; Directora real permitida y cálculo global interno de asistencia preservado. Revisión nativa aislada en `reviewing`: una lente admitida y rechazo repetido de admisión por discrepancia de hash; sin aprobación ni reintento. La corrección de seguridad quedó guardada en `50bca78`, sin entrega certificada: `config/routes.php`, `controllers/AttendanceController.php` y `views/layout/nav.php`. Preview y markup asignaciones 83/83 no prueban interacción ni persistencia integral; `ec6b440` sí acredita el flujo conectado sintético positivo 7/7 en su alcance. |
| T10 | falló una ejecución: exit 1, 51 comprobaciones, 4 fallos compuestos de texto comedor; 47 pasaron y hubo avisos `curl_close` deprecated. PDF anual 44/44 y recibo 10/10 informados por parent; auditoría fue omitida en aquella ejecución, pero un [contrato binario aislado posterior](pdf-binary-current-contract.md) pasó 8/8 con controlador/modelo/servicio reales y SQLite sintético, sin dispatcher, middleware, autorización, navegador ni MySQL. La revisión visual sigue pendiente. |
| T11 | bloqueado por prueba faltante y revisión nativa: reapertura S6 guardada en `50bca78`, sin entrega certificada. T1core verified_independent_review_due; T2public partial_verifiedsubset_blocked_missingproof. Verifier `mwwze6qs`: MET S1 y subconjunto S2; HTTP 18/18, núcleo 31/31, guardado 55/55, descarte 46/46 y PDF anual 44/44, stderr vacío; diferencial previo 3/3. Cuatro casos HTTP no verificados, no defectos reproducidos; corrección T2 agotada. Migración 032 no aplicada; evaluación nativa disponible no es aprobación. [Evidencia](annual-report-reopening-contract.md). Descarte parent 46/46 y alerta de seguros parámetros 16/16 PASS; regeneración anterior exit 255 por columna ausente del fixture, sin reintento; apto aislado 22/22. Filtros de bandeja: una ejecución aislada exit 1, cero PASS; salida de aviso del arnés antes de `http_response_code()` (test líneas 32/56), con stdout/stderr combinados. La aserción compuesta de estado/orden falló, sin demostrar defecto de producto; ninguna aserción runtime, incluidos filas y contadores, queda acreditada. Sin reejecución ni lint; fixture conservado. [Evidencia](alert-filters-isolated-contract.md). Cron real, flujos integrados y spot parent pendientes. |
| T12 | partial_blocked_proof: S7 permite auditoría, exportación de personal y seguros a SuperAdmin activo sin vínculo de Directora; comedor y reapertura siguen exigiendo Directora activa. Settings 70/70 y seguros 56/56 PASS writer y parent; `tests/non-director-admin-access-contract.php` 14/14 PASS confirmado por parent. Dos casos llamados Directora activa no prueban preservación: su fixture carece de `personal_voluntario.id_usuario`; diagnóstico de una ejecución, sin corrección ni reintento. La extracción READ de helpers del bootstrap público es segura: no ejecutó includes reales de DSN privado; aclara la restricción anterior demasiado amplia. El explorador `mwxk1y96` cotejó estáticamente enlaces de dashboard y dashboard auxiliar con rutas y normalización: cobertura limitada, no navegación ni header completos; no confirmó destinos rotos y no hubo runtime. Navegación JS y dispatcher de aplicación completa no probados; modal depende de T3. [Evidencia](navigation-role-privacy-contract.md). |

Reconciliación T7/S3: [borrador de edición de personal](personal-borrador-cu08.md) registra writer 57/57 y PRESERVE 23/23 históricos; sus dos ajustes de preparación consumieron 2/2 correcciones, sin ejecución ni verificación independiente nueva en este corte. Tutores 13/13 y disponibilidad 10/10 pertenecen al alcance histórico de `245a1d7` aprobado, no a los harness posteriores; se conservan dashboard 43/43 y diferencial 4/4 y ausencias 15/15. Contraseña conserva mínimo 8 caracteres Unicode y máximo 72 bytes: writer 28/28 frente a independiente 22/23 no resuelto, ciclo agotado. Según el explorador `mwy73lpu`, no se encontraron otros estados concretos no intentados; T7 sigue parcial por contraseña e integración real, no cerrada.

En T6, el cotejo estático comunicado por el explorador `mwxi41h6` compara CU19/20 de `docs/project-specification.md:544-545` con `models/TutorEditing.php` y `views/tutors/edit.php`: los campos coinciden. Para CU25 (`docs/project-specification.md:550`), DNI, nombre, apellido, nacimiento, escuela y tutor coinciden con `models/InfantEditing.php` y `views/infants/edit.php`; el parent confirmó el conjunto de campos de esta última vista. Los aspectos médicos, matrícula y estado corresponden a flujos separados; no se confirmó ningún campo editable y persistido requerido ausente. Es evidencia estática acotada, no cumplimiento integral ni aceptación en ejecución.

## Checklist canónico restante

- [ ] **T1** `done_render_scoped`: acreditar PDF binario en T10; render no es aceptación visual.
- [ ] **T2** `done_keyboard_scoped`: falta zoom nativo 200% y alcance transversal T8.
- [ ] **T3** reversión parcial `7dbbd92` aprobada solo para tres líneas; foco y accesibilidad sin prueba funcional posterior, ciclo agotado.
- [ ] **T4** integración global no cerrada; depende de las demás unidades y de evidencia y spot-check pendientes.
- [x] **T5** `done_static_verified`: inventario estático 55/55, no aceptación visual de las vistas.
- [ ] **T6** campos de fichas, selección y apellido de tutor solo en alcances documentados; faltan otros flujos y dependencias de T3.
- [ ] **T7** discrepancia de contraseña independiente sin resolver; tutores 13/13 y disponibilidad 10/10 son resultados CGI históricos acotados. Los harness actuales incluyen `finally` sin ejecución funcional posterior; la aprobación anterior no se transfiere a esos bytes ni prueba flujos completos.
- [ ] **T8** nueve fallos históricos; header móvil `606e605` verificado y revisión aislada aprobada. Settings sigue en 404/848, causa desconocida y diagnóstico con error de coordenadas; ciclo detenido sin reintento. Otros aspectos transversales pendientes.
- [ ] **T9** guardia de comedor verificada independientemente pero sin aprobación de revisión aislada; `ec6b440` acredita persistencia positiva conectada acotada, mientras selección interactiva restante y demás alcance global siguen pendientes. Comedor permanece al final, con su linaje y límites sin cambios ni reintento.
- [ ] **T10** auditoría binaria aislada histórica 8/8 limitada; 55 marcadores y frontera 1000 del harness actual sin ejecutar. Lote sintético posterior cuatro PDF/11 marcadores; personal visible 1/1, sin readiness automatizado ni visual de auditoría, recibo y anual. Comedor conserva cuatro fallos de texto, 47/51; ciclo de visor detenido.
- [ ] **T11** reapertura: cuatro casos HTTP faltantes, ciclo de corrección agotado y migración 032 no aplicada en MySQL real. Filtros de alertas: ejecución histórica del arnés fallida, cero PASS y sin defecto de producto demostrado; harness corregido sin GREEN funcional observado.
- [ ] **T12** navegación y header actuales cotejados estáticamente por `mwxkgm9k`: todos los `href` internos enumerados y destinos de roles y formulario logout coinciden con rutas, excluido comedor; `infantes?context=medica` usa la ruta base `infantes`. No acredita integración, autenticación ni aceptación JS.

La revisión nativa aprobó la unidad NEWTEST `245a1d7` únicamente; el assessment no está indisponible para esa unidad. Las referencias históricas a indisponibilidad conservan su sentido para otros alcances.

## Continuidad y límites

T4 permanece parcial y bloqueada por dependencias, no cerrada. Próximos pasos condicionados, no nuevas rondas: preservar fuentes y pruebas sin certificar; el parent conserva los límites de revisión aislada de T6 y T9, y conserva como prueba faltante los cuatro casos HTTP S6 y la preservación con Directora realmente vinculada S7, sin reiniciar los límites agotados. Navegación JS, dispatcher completo y MySQL real no están probados. `config/routes.php` comparte cambios T9 y memoria anual: no separar ni certificar por su mera coexistencia. El checkpoint guardó la fuente sin certificar; no hubo push ni operación con datos reales.

Las sondas independientes de lectura previstas ya se completaron; no se reinician presupuestos o ciclos agotados. Nuevos cortes acotados requieren autorización y comandos propios; no se autoriza repetir intentos agotados. T7, T9, T11 y T12 siguen parciales; persisten estados y flujos integrados, selección y navegación interactiva, concurrencia y contadores no observables, autorización y recorrido completo de auditoría PDF, cron y revisión visual según corresponda. Las afirmaciones anteriores de auditoría omitida y estados sin probar corresponden al corte previo: la evidencia aislada posterior de auditoría 8/8, tutores 13/13 y disponibilidad 10/10 acredita únicamente los alcances indicados arriba, no los flujos completos. No se simulan como verificados. T8 conserva sus 9 fallos y T10 sus 4 fallos compuestos, sin repetición; T11 conserva el fallo del fixture sin reintento.

T3 y sus dependientes permanecen sin certificar; el parent determina disposición y revisión aplicable. La aprobación de T6 alcanza únicamente el candidato aislado; T9 conserva un rechazo de admisión del proveedor, sin aprobación. Los worktrees registrados se preservan; detalle y continuidad condicionada en [ux-isolated-review-checkpoint.md](ux-isolated-review-checkpoint.md). El checkpoint `50bca78` preservó `public/sgiel-ui.js` con la regresión T3 conocida; la reversión parcial autorizada posterior retiró únicamente sus tres líneas identificadas, sin demostrar funcionalmente el resultado. Guardar no equivale a certificar ni autoriza despliegue. Este corte no ejecuta commit ni altera exclusiones no rastreadas.

## Decisiones, requisitos y límites

- S7: 'También SuperAdmin no directivo' mantiene acceso administrativo a auditoría, exportación de personal y seguros para SuperAdmin activo sin vínculo de Directora; no modifica comedor ni reapertura de memoria, ni política de inactivos. Implementación guardada en `50bca78` sin certificación integral; este corte no cambia fuente ni pruebas.
- Reapertura de memoria anual: decisión humana 'Permitir reapertura auditada', guardada en `50bca78` con confirmación, motivo y copia oficial; formulario inline sin depender del modal T3. Verificación independiente parcial y cuatro pruebas HTTP faltantes impiden cierre; evaluación nativa disponible no equivale a aprobación. Sin migración real ni entrega.
- Causa nativa confirmada: proveedor 5.0.0 rechazó `odd/scratch/module4-cu50-cu51-verifier/` por Git anidado no linked worktree, incluso con committed-only y exclusión de no rastreados. La persona eligió ignorar solo esa carpeta; una línea en `.gitignore`, verificada por el parent con `git check-ignore` exit 0, sin mover ni eliminar archivos. Cualquier disposición de revisión queda al parent. S5 ya fue decidido: exigir al menos 8 caracteres conservando 72 bytes. La implementación en `controllers/AuthController.php` y `views/auth/change_password.php`, y `tests/password-minimum-contract.php`, quedaron guardados en `50bca78` sin prueba independiente satisfactoria. No reiniciar ciclos ni repetir el verifier cuya preparación falló.
- Tras resolver ese bloqueo histórico de ruta, assessment del parent disponible: riesgo alto, candidato `baseRef 4c3758c`, `committedOnly`, 38 rutas y 1601 líneas cambiadas, `reviewDue true`, `candidateConsumed false`. No es aprobación, START ni linaje; no se ejecutó revisión masiva por pruebas pendientes y checkpoint sobredimensionado de 1528. El ejecutable 5.0.0 se encontró en la instalación autorizada de solo lectura y funciona por ruta absoluta; sigue ausente del PATH. `.gitignore` es mantenimiento, sin cambios de configuración core.
- Expectativas pendientes no son defectos demostrados ni autorización de funciones nuevas: autocompletado y retiros cuentan con aceptación sintética `done_scoped` según la actualización vigente, no aceptación de producción; selección de servicio alimentario conserva su alcance propio. UI-03 móvil y Deep Link mantienen su contexto histórico y política por resolver. No fingir persistencia no acreditada.
- Falta aceptación visual de las 55 vistas, navegador completo con zoom nativo 200%, impresión/PDF visual y flujos integrados indicados arriba. MySQL real, concurrencia y ngrok no están acreditados y no son prerrequisitos de toda UX. No se afirma ejecución de cron, despliegue, importación ni backup. Sin datos reales ni configuración privada en este corte.
