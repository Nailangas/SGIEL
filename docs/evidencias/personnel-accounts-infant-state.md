# Evidencia parcial T1 y T3

## Continuación «continua» — estado vigente

El detalle vigente de commits, acuses, pruebas frescas comunicadas por el padre, advertencias y parada obligatoria está en `docs/evidencias/review-slices-status.md`. El historial inferior es fechado por su posición y no describe el estado actual. Los cortes de fuente están comprometidos; permanecen sin commit los cuatro archivos urgentes originales y documentos de seguimiento/evidencia. `docs/GUION_VIDEO_DEFENSA.md` permanece intacto. No se realizaron pruebas en este cierre documental.


## Cierre documental T4: S1–S3, estado PARCIAL

Hay implementación de cuentas, calendario y PRG/modal de infantes, pero no aceptación completa. Las observaciones siguientes son las comunicadas por el responsable; no se reejecutaron en este cierre documental:

- S1: HTTP de personal 6 comprobaciones con sesión y CSRF reales y controlador inyectado, no autenticación de producción; credenciales 12, reset 8, edición 57, actor 43, auto-restablecimiento 142 y recuperación 145. El flujo aislado de Andrea Motta sin cuenta genera usuario y clave temporal, muestra esta última y comprueba el hash vinculado; no acredita el estado ni credenciales de una persona real. La nota anterior de archivo HTTP ausente era histórica y queda superada por las 6 comprobaciones válidas.
- S2: calendario 18 comprobaciones y navegador en tres temas; iconos 34×34 tras corregir especificidad local frente a `.operational-shell .btn` global de 44px. Fixture sintético; no prueba aceptación integral. Filas inactivas mantienen ocultas las acciones de edición y baja potencialmente inseguras.
- S3: HTTP 46 incluye baja individual Directora, Auxiliar 403, reactivación y repetición obsoleta; lote 63 y modal 5. Las pruebas aisladas no sustituyen integración completa.
- El responsable ejecutó `php -l` en todos los PHP existentes y nuevos modificados: exit 0; lint de los fixtures más recientes también exit 0.

S1 y S3 aún requieren prueba independiente y mayor evidencia de autenticación completa y concurrencia MySQL. El verificador independiente `mx1e1ybl-z-3ji2` quedó detenido 30 minutos en acceso fuera del worktree y terminó por timeout sin veredicto; no se permite reintento. Native START rechazó `lens_context_budget_exceeded` antes de crear autoridad para el candidato SHA-256 `82c9a39e680a730c9b6f31c3c559d0f1f14d631ad791fc0c99559813b0b03084`; no se creó linaje ni hubo aprobación de revisión. Parada explícita del candidato original sin reintento; la continuación queda limitada a commits más pequeños. La prueba independiente y la revisión quedan bloqueadas por esos resultados, no aprobadas.

Fuentes del alcance presentes sin commit, según `git status --short`:

- Cuentas: `controllers/PersonnelRegistrationController.php`, `controllers/PersonnelEditingController.php`, `controllers/PersonnelWebAccountResetController.php`; `models/PersonnelRegistration.php`, `models/PersonnelEditing.php`, `models/PersonnelWebAccountReset.php`, `models/PersonnelWebCredentials.php`; `views/personnel/create.php`, `views/personnel/edit.php`, `views/personnel/index.php`, `views/personnel/reset_web.php`; `public/assets/js/personnel-web-credentials.js`.
- Calendario y estilos compartidos: `views/personnel/availability_pills.php`, `views/personnel/index.php`, `public/style.css`.
- Infantes: `controllers/InfantArchivalController.php`, `controllers/InfantBatchController.php`, `models/InfantArchival.php`, `models/InfantBatch.php`, `views/infants/index.php`, `public/style.css`.

HEAD `410ad20`; no se realizó commit ni publicación. El código permanece sin commit junto con cambios preexistentes anuales y otros cuatro archivos previos; `docs/GUION_VIDEO_DEFENSA.md` es no rastreado y quedó intacto. No se usaron base productiva, credenciales, migraciones ni evidencia de secretos.

## T1: restablecimiento HTTP aislado S1 (parcial)

`php tests/personnel-web-http.php`: exit 0, 6 comprobaciones. GET de formulario real y POST con sesión y CSRF reales para Andrea Motta sin cuenta: usuario generado, contraseña temporal visible y hash vinculado comprobados en SQLite sintético; CSRF inválido devuelve 403 y conserva estado y contadores. Se inyecta directamente el controlador con actor Directora/SuperAdmin; no se prueba el front controller ni la autenticación de producción. Ambos `php -l` de test y fixture exit 0. No demuestra el resto de S1, MySQL ni concurrencia. No hubo RED significativo: se añadió cobertura a comportamiento ya implementado.

## T3: reactivación individual HTTP S3.2 (parcial)

`php tests/infant-archival-http.php`: exit 0, CHECKS 46, preservadas las 44 comprobaciones previas. POST individual real al controlador inyectado: matrícula nueva en destino y ciclo solicitados, expediente activo, cupo debitado, motivo auditado, historial íntegro y 303 a `/infantes`, comparando todo el estado SQLite. Repetición obsoleta: 409 con cuerpo exacto y estado y contadores intactos. Fixture sintético añade turno, actividad y fecha de alta; SQLite temporal exclusivamente. `php -l tests/infant-archival-http.php` y `php -l tests/fixtures/infant-archival-router.php`: exit 0. Cobertura GREEN de comportamiento existente, sin RED de cambio de producto. No demuestra autenticación real, MySQL, concurrencia ni restantes negativas individuales; T3 sigue parcial.

## T3: HTTP individual S3.2 (parcial)

`php tests/infant-archival-http.php`: exit 0, CHECKS 44 (42 existentes más dos casos). POST individual Directora/SuperAdmin con CSRF obtenido del formulario real del fixture: 303 a `/infantes`, motivo exacto en auditoría, baja de expediente y matrícula, liberación de cupo y comparación completa del estado. POST individual Auxiliar: 403, cuerpo exacto y estado y contadores sin cambios. Router aislado inyecta rol y usa SQLite temporal; no usa base productiva. `php -l tests/infant-archival-http.php` y `php -l tests/fixtures/infant-archival-router.php`: exit 0, sin errores. No hubo RED significativo: se amplió cobertura de comportamiento ya implementado. No demuestra reactivación, CSRF negativo individual, carreras ni integración MySQL; T3 sigue parcial.

## T3: avance individual S3.2–3 (parcial)

Se agregó modal individual, acciones compactas y se reutilizaron las transacciones de baja y reactivación. RED `php tests/infant-state-modal.php`: exit 1, 2/5 fallos; GREEN exit 0, 5/5. Regresiones SQLite: archival 4 PASS; archival HTTP 42; batch 63; urgent-defense HTTP 31/31. Sintaxis PHP modificados sin errores. La prueba de vista es estructural, no verifica interacción real, escape del motivo ni respuestas HTTP del flujo nuevo. Faltan pruebas públicas de autorización, CSRF, motivo/auditoría, estados, carreras y rollback del flujo individual, y comparación diferencial del código compartido. No declarar T3 completo; sin datos productivos.

## T3: PRG lote, alcance S3.1

Baseline `php tests/infant-batch.php`: exit 0, CHECKS 63, respuesta cruda 200. RED con contrato HTTP modificado: exit 255, `RuntimeException: FAIL transfer exact success`. GREEN: mismo comando exit 0, CHECKS 63; comprueba 303, Location local con filtros codificados, cuerpo vacío, alerta verde y consumo único; conserva comparaciones completas de estados, auditoría y contadores, CSRF y rechazos. Router HTTP usa SQLite temporal y sustituye la búsqueda del listado: no demuestra integración completa con base real ni navegador. `php -l` de controlador, vista, prueba y fixture: exit 0, sin errores. El fetch modal usa redirección manual para evitar consumir el flash antes de recargar. No se tocaron datos productivos. S3.2 y S3.3 pendientes.

Actualización: `php tests/personnel-editing-draft.php` exit 0, 57/57 tras permitir el asset estático conocido, conservando payloads XSS. `node tests/personnel-web-ui.cjs` exit 0 usa Chromium real con `page.setContent` (DOM sintético, no formulario servido). Ambos controladores comprueban CSRF antes de `choose_role` por inspección; falta probarlo con sesión HTTP real. `php tests/personnel-web-http.php` exit 1, archivo ausente: falta crear runner y fixture aislado y cubrir flujos públicos; MySQL no verificado. Regresiones actuales: credenciales 12/12, reset 8/8, actor 43/43, self-reset 142/142, recuperación 145/145. T1 permanece parcial. No se usaron datos productivos.

No hay RED observado para este ajuste de prueba, que corrige un falso positivo; pendiente demostrar transacciones y autorización mediante rutas HTTP reales.

## T2: navegador real S2 (parcial)

`node tests/personnel-calendar-browser.cjs`: RED exit 1, iconos 34×44; CSS computado `min-height: 44px`, `height: 44px`, `box-sizing: border-box`, padding 0 y borde 1px. La regla posterior de `public/operational-overview.css` `.operational-shell .btn` igualaba en especificidad a `.personnel-actions .personnel-action-icon` e imponía 44px. Se aumentó solo la especificidad de esos iconos sin cambiar la regla global. GREEN exit 0: 34×34 en claro, body-dark y data-dark, alineación, filtros, colores y apertura de ficha real con usuario, disponibilidad y controles según rol/estado. `php tests/personnel-calendar-ui.php`: exit 0, 18/18; lint de index, partial y fixture exit 0. Fixture sintético sin base productiva; filas inactivas conservan ocultación previa de editar/baja. Quedan revisión independiente y cobertura integral de S2.

## T2: interfaz de personal S2

Vista real con fixture sintético: `php tests/personnel-calendar-ui.php` RED exit 1 `FAIL: five day pills`, GREEN exit 0 `CHECKS 18 FAILURES 0`. Regresiones `php tests/personnel-editing-draft.php` exit 0 `CHECKS 57 FAILURES 0` y `php tests/account-self-reset-contract.php` exit 0 `CHECKS 142 FAILURES 0`. `php -l` de index, partial y test: exit 0, sin errores. No se ejecutó navegador: sin prueba visual o interacción JS real. Se preservó el comportamiento previo de ocultar editar/baja para inactivos; por ello no hay tres controles en esas filas. Sin consultas productivas.

## Historial

Integración parcial de formularios: edición expone usuario/correo y contraseña vacía; alta conserva datos no sensibles y ambos formularios ofrecen selección de función sin JS. Generador utiliza `crypto.getRandomValues`. `node tests/personnel-web-ui.cjs`: RED exit 1 (generación vacía), GREEN exit 0. `php tests/personnel-web-credentials.php`: 12/12; `php tests/personnel-web-reset.php`: 8/8; actor 43/43, auto-restablecimiento 142/142 y recuperación 145/145. `php tests/personnel-editing-draft.php` falla en «no executable submitted markup»: el test prohíbe cualquier script adicional al de tema, incluido el nuevo JS externo; requiere reconciliar la prueba fuera de las superficies autorizadas. `php tests/personnel-web-http.php` exit 1: archivo no creado; faltan router aislado, CSRF real y cobertura pública de transacción, errores y sin JS. MySQL único no verificado. T1 sigue parcial; no usar como entrega completa.


Actor/transacción: ejecución inicial observó 5 fallos de 43; el esquema versionado exige `username` y rol `Auxiliar de Sala`. Se corrigió exclusivamente el fixture sin quitar aserciones; ahora 43/43. Edición: RED 1 fallo de 12 por cuenta sin actualizar, GREEN 12/12 para actualización sintética y preservación de hash vacío. Implementación de modelo/controlador incompleta: faltan formulario, cobertura de validación/rollback y regresiones; no entregar. No se usaron datos productivos.

Integración de restablecimiento: RED controlador SQLite 3 fallos; GREEN 8 comprobaciones. No es una prueba HTTP completa: render y CSRF están sustituidos. Credenciales 11, auto-restablecimiento CGI 142 y recuperación 145 pasan. Actor/transacción falla 5 de 43: fixture no canónico `Auxiliar` y tabla usuario sin columna `username`, fuera del alcance autorizado. No demuestra compatibilidad de ese fixture ni cobertura pública completa; T1 sigue parcial.

Prueba sintética SQLite `php tests/personnel-web-credentials.php`: RED observado por ausencia de cuenta vinculada; GREEN 1 comprobación. No demuestra todos los criterios ni concurrencia MySQL. No se utilizaron datos productivos.

Regresiones: `personnel-editing-draft.php` 57, `account-reset-actor-transaction.php` 43, `account-self-reset-contract.php` 142 y `password-recovery.php` 145 comprobaciones exitosas. La primera ejecución de edición falló por validación compartida; se corrigió aislando la validación de credenciales al alta y pasó después.

Baseline preexistente comunicada: `urgent-defense-http.php` comprobaciones 30/31 fallaron por igualdad exacta de HTML después de solicitudes denegadas; no se repitió. `personnel-registration.php` no existe y no se ejecutó.

Unidad posterior parcial: `tests/personnel-web-reset.php` observó RED (`DomainException`, 1 fallo) y GREEN (2 comprobaciones) para creación sintética enlazada mediante el modelo. El modelo conserva el bloqueo y autorización de Directora, crea en transacción usando `PersonnelWebCredentials` y rechaza email inválido o duplicado; falta probar públicamente esas negativas y carreras. No hay integración de controlador/formulario: la creación aún no es accesible por la ruta. Tampoco están implementados los cambios de edición, visualización de usuario ni ocultación por rol. T1 sigue parcial y no entregable; no se tocaron datos productivos.

Regresiones observadas tras el cambio de modelo: credenciales 11, edición 57, actor 43, auto-restablecimiento 142 y recuperación 145, todas exitosas. No demuestran los flujos nuevos de interfaz ni concurrencia MySQL.
