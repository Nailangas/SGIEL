# Inventario de archivos de prueba de SGIEL

Este índice permite localizar suites y apoyos, no contar cobertura a partir de archivos. Los resultados se deben clasificar como **PASS, FAIL, NOT RUN o BLOCKED** según la [metodología](metodologia.md). El [mapa canónico](../documentacion-proyecto.md) separa aceptación de evidencia histórica. El catálogo detallado preservado debajo no es una enumeración generada ni exhaustiva del árbol actual.

## Auditoría filtrada S69 / T37b–c

`php tests/audit-pdf.php` prueba HTTP mediante dispatcher, autorización y PdfService reales sobre SQLite sintética temporal: allowlist/default/rechazos de `per_page`, filas y enlaces, filtros, PDF completo A4, escape, caché, vacío y límite de 1000; comprueba ausencia de cambios en filas y secuencias. No acredita DB real, concurrencia MySQL ni aceptación visual. `php tests/pagination-parameters.php` conserva consumidores configurados; auditoría usa 20 cuando el valor global no pertenece a su allowlist. `tests/access-module-acceptance.php` requiere la factory nativa exclusiva del padre; `tests/http.php` queda para la regresión transversal paterna.

## Ruta rápida

1. Elegir la agrupación funcional en la tabla siguiente.
2. Buscar el archivo en el catálogo; seguir el enlace de fuente para conocer sus comprobaciones exactas.
3. Consultar la evidencia, si está identificada, y sus límites. Usar la [metodología](metodologia.md) para registrar una futura ejecución autorizada.

## Alcance, conteo y procedencia

No se publica un total absoluto de archivos o suites: el árbol evoluciona y un total vigente requiere enumeración generada de una revisión identificada. Los helpers, routers, workers y fixtures no deben contarse como suites autónomas. El propósito de un archivo no garantiza ejecución ni dependencias disponibles.

### Matriz prioritaria S68 / T36: cinco suites exactas

Todos los resultados siguientes son **atribuidos al seguimiento T35**, no ejecutados durante T36d. T36e debe registrar su propia observación, revisión, entorno y salida; por ahora el resultado nuevo es **NOT RUN** en las cinco filas.

| Comando solicitado | Alcance orientador, no cobertura integral | Evidencia anterior T35 | T36d |
| --- | --- | --- | --- |
| `php tests/http.php` | Regresión HTTP transversal | PASS239, exit0, final del padre | NOT RUN |
| `php tests/password-recovery.php` | Dominio CU03, identidad, cuotas, canje y efectos | PASS53, exit0, padre e independiente | NOT RUN |
| `php tests/password-recovery-http.php` | Contrato HTTP CU03, respuestas uniformes y rutas | PASS HTTP78, exit0, padre e independiente | NOT RUN |
| `php tests/mail-transport-contract.php` | Transporte mediante espía offline, modo local y fallback; no entrega SMTP real | CHECKS46 FAILURES0, exit0, independiente | NOT RUN |
| `php tests/priority3-integrated-acceptance.php` | Integración de prioridades de cuidados, alertas y memoria | PASS85 / 227 requests, exit0, final del padre | NOT RUN |

Fuente exacta de esos conteos: [Evidencia vigente T35](../../odd/tasks/functional-completion.md#evidencia-vigente-t35--cu-03-local-y-auditoría-integral-s67). El crecimiento del código y las aserciones de T36 no debe sustituirse por estos números históricos. T35 también informa `php tests/access-module-acceptance.php` CHECKS135/FAILURES0, `php tests/module4-mysql-acceptance.php --owned-mysql` PASS102 y `php tests/liquidation-module-acceptance.php` CHECKS158/FAILURES0, todos exit0: son la auditoría anterior de siete suites, no tres comandos adicionales de S68. La prueba viva local por Mailpit se registra aparte; no acredita SMTP institucional ni cierre de los 56 CU.

**Convenciones:** P = script de prueba; D = diagnóstico (puede incluir aserciones); H = helper/router/worker; F = fixture SQL. G1–G12 remiten a las agrupaciones de abajo; X indica infraestructura transversal. En la columna evidencia, «—» significa **sin informe de ejecución identificado en esta lectura: NOT RUN**, no ausencia demostrada de toda evidencia histórica. La fuente del archivo siempre está enlazada. Cuando no existe una asociación CU/BM explícita en estas tablas o en la evidencia, se mantiene **sin trazabilidad identificada a nivel de caso**; la agrupación temática no inventa ese vínculo.

## Trazabilidad funcional: 12 agrupaciones, no seis subsistemas

Esta tabla es un mapa de lectura del [plan secuencial](../../odd/tasks/modules-sequential-completion.md), no otro backlog. Los estados pertenecen al [maestro](../backlog-maestro.md). G1/T1 retomada y OPEN/parcial con bloqueo operativo; la excepción anterior G2/T2 es histórica, no cierre ni prioridad vigente. Documentar G3–G12 no las activa ni las cierra.

| Grupo | Función y requisitos de referencia | Archivos orientadores | Límite principal |
| --- | --- | --- | --- |
| G1 | Acceso, administración, auditoría: CU01–05/45/56; BM-001–005 | account-*, password-reset, settings | CU03 offline53/41/73, CU04 nativo25, acceso135 y actor43 independientes; SMTP institucional/despliegue global pendientes; evidencia local posterior en T35 |
| G2 | Personal: BM-006/007 | personnel-* | Concurrencia e integración no inferidas del fixture |
| G3 | Disponibilidad, ausencias, asignaciones: BM-008–010 | availability, absence-*, assignment-*, infant-custody* | Deep Link requiere contrato/decisión; historia aislada no cierra integración |
| G4 | Fichaje/jornadas: CU13–15; BM-011/034 | kiosk-*, jornada-*, ui01-* | Terminal, reapertura e integración tienen brechas propias |
| G5 | Liquidación/recibos: CU16/17; BM-012 | liquidation-*, pdf01-*, receipt-* | Visual, firmas, cortes e integración pendientes |
| G6 | Registro, tutores, salas: BM-013 | tutor-registration, infant-registration, space-capacity | SQLite y protocolo de locks no prueban concurrencia InnoDB |
| G7 | FIFO, inscripción y lote: BM-016/017 | vacancy-*, infant-batch, infant-archival* | Pruebas nativas acotadas no acreditan despliegue completo |
| G8 | Edición/legajo/observaciones: CU20/25/28; BM-014/015 | tutor-edit, infant-edit-*, infant-dossier-* | Privacidad/integración y diferencial tienen límites específicos |
| G9 | Asistencia/comedor: CU30/36; BM-018/021 | infant-attendance, kitchen-*, dining-* | Visual/móvil/integración; maqueta no equivale a backend |
| G10 | Salud: CU31–35; BM-019/020 | medical-*, vaccine-*, allergy, cardiogram | Prueba sintética no acredita operación clínica ni DB viva |
| G11 | Seguros: BM-022 | insurance-* | Versiones y nativo acotado no cierran index/login/visual |
| G12 | Alertas, memoria, IA/PDF: BM-023–029 | cron-*, repeated-absence, annual-report-*, ai-* | Scheduler, decisiones IA y semántica de alertas separados |
| X | Integración/esquema/operación: BM-030–033/035 | database-*, mysql-*, seed-*, http, apache, browser | No hay cobertura global deducible del número de archivos |

## Catálogo de referencia de `tests/`

Las rutas se muestran relativas a `tests/`. Para todos los renglones: comando realmente ejecutado aquí, fecha de ejecución, entorno de ejecución, salida y código de salida de producto = **no disponible / NOT RUN**. La observación nueva es exclusivamente documental. Los datos conocidos de ejecuciones anteriores están en las fuentes enlazadas y el resumen posterior; no se reconstruyen comandos ni fechas ausentes. Los casos, entradas y aserciones detallados se consultan en el script público, no se presentan como casos ejecutados nuevos.

### Acceso, personal y asignaciones

Incorporaciones físicas M1 del corte2026-11-17 (incluidas, no adicionales al total):

| Ruta (fuente) | Tipo | Grupo | Propósito / evidencia recibida |
| --- | --- | --- | --- |
| [access-module-acceptance.php](../../tests/access-module-acceptance.php) | P | G1 | [Acceso integrado135 independiente](../evidencias/acceso-auditoria-integracion-m1.md), `49c3ceb`; no operación real |
| [password-recovery.php](../../tests/password-recovery.php) | P | G1 | [Dominio SQLite53 independiente](../evidencias/password-recovery-cu03.md), `ef9c098` |
| [password-recovery-mysql.php](../../tests/password-recovery-mysql.php) | P | G1 | [MySQL41 independiente con026 aislada](../evidencias/password-recovery-cu03.md), `940fe3b` |
| [password-recovery-http.php](../../tests/password-recovery-http.php) | P | G1 | [HTTP73 independiente offline](../evidencias/password-recovery-cu03.md), `c476c56`; nueve diferenciales incluidos |
| [native-mysql-factory-identity.php](../../tests/native-mysql-factory-identity.php) | P | X | [Identidad/parada/cleanup nativo y guardas28](../evidencias/native-mysql-factory-cu03.md), `e74d2d9` |
| [settings-mysql-runtime.php](../../tests/settings-mysql-runtime.php) | P | G1 | [CU04 runtime25 independiente](../evidencias/parametros-mysql-runtime.md), `8d514d8`; cuatro familias, no seguros/IA |


| Ruta (fuente) | Tipo | Grupo | Propósito | Evidencia histórica identificada |
| --- | --- | --- | --- | --- |
| [absence-notice-mysql.php](../../tests/absence-notice-mysql.php) | P | G3 | Avisos de ausencia con adaptador MySQL; requiere revisión de entorno antes de cualquier uso | — |
| [annual-report-discard.php](../../tests/annual-report-discard.php) | P | G12 | Descarte de borrador de memoria anual, autorización, auditoría y preservación de estado en fixture SQLite | — |
| [absence-notice-review.php](../../tests/absence-notice-review.php) | P | G3 | Revisión/cancelación supervisada de avisos | [Matriz CU11](../evidencias/matriz.md) |
| [absence-notice.php](../../tests/absence-notice.php) | P | G3 | Alta de aviso y efectos HTTP aislados | [Matriz CU11](../evidencias/matriz.md) |
| [account-reset-actor-transaction.php](../../tests/account-reset-actor-transaction.php) | P | G1 | Revalidar actor dentro de la transacción y preservar rollback | [Cuenta web](../evidencias/restablecimiento-cuenta-web.md) |
| [account-self-reset-contract.php](../../tests/account-self-reset-contract.php) | P | G1 | Restablecimiento propio CU56 por CGI/sesiones sintéticas | [Plan, L3](../../odd/tasks/modules-sequential-completion.md#log) |
| [assignment-history-consumers.php](../../tests/assignment-history-consumers.php) | P | G3 | Historia desde consumidores y rollback de múltiples escrituras | [Historial](../evidencias/historial-asignaciones.md) |
| [assignment-history.php](../../tests/assignment-history.php) | P | G3 | API pública de historia y tablero de asignación | [Historial](../evidencias/historial-asignaciones.md) |
| [availability.php](../../tests/availability.php) | P | G3 | Disponibilidad de auxiliares | — |
| [mail-smoke-command.php](../../tests/mail-smoke-command.php) | P | G1 | Validación offline de argumentos y salidas del comando manual de correo; no envía ni lee configuración privada | — |
| [mail-transport-contract.php](../../tests/mail-transport-contract.php) | P | G1 | Contrato público de transporte deshabilitado por defecto, validación y errores sanitizados mediante espía offline; sin SMTP real | [Contrato offline MET](../evidencias/mail-transport-offline.md), [guía](../email-integration.md) |
| [password-reset-fixture.php](../../tests/password-reset-fixture.php) | H | G1 | Router aislado de restablecimiento | [Cuenta web](../evidencias/restablecimiento-cuenta-web.md) |
| [password-reset-fixture.sql](../../tests/password-reset-fixture.sql) | F | G1 | Estado sintético para restablecimiento | [Cuenta web](../evidencias/restablecimiento-cuenta-web.md) |
| [password-reset.php](../../tests/password-reset.php) | P | G1 | Restablecimiento administrativo y credencial temporal | [Cuenta web](../evidencias/restablecimiento-cuenta-web.md) |
| [phpmailer-integration.php](../../tests/phpmailer-integration.php) | P | G1 | Composer autoload y PHPMailer real: MIME UTF-8, aislamiento, configuración y errores redactados; sin SMTP | [MIME offline20/0 independiente](../evidencias/phpmailer-integracion-offline.md) |
| [personnel-browser-acceptance.cjs](../../tests/personnel-browser-acceptance.cjs) | P | G2 | Login real y CU06–09 en navegador con fixture sintético aislado; roles, CSRF y privacidad | [Navegador job13](../evidencias/personal-aceptacion-navegador.md) |
| [personnel-browser-fixture.php](../../tests/personnel-browser-fixture.php) | H | G2 | Router PHP/SQLite y aserciones privadas de filas, auditorías y contadores; sin bootstrap ni DB viva | [Navegador job13](../evidencias/personal-aceptacion-navegador.md) |
| [personnel-concurrency.php](../../tests/personnel-concurrency.php) | P | G2 | Dos workers reales y bloqueo observado en MySQL propio descartable; edición ganadora y rechazo obsoleto | [Concurrencia job12](../evidencias/personal-concurrencia-mysql.md) |
| [personnel-editing-draft.php](../../tests/personnel-editing-draft.php) | P | G2 | Edición y borrador por controlador HTTP | [Borrador CU08](../evidencias/personal-borrador-cu08.md) |
| [personnel-fixture.sql](../../tests/personnel-fixture.sql) | F | G2 | Esquema/datos de personal para pruebas aisladas | — |
| [personnel-mysql.php](../../tests/personnel-mysql.php) | P | G2/G3 | Personal y disponibilidad en MySQL scratch | — |
| [settings-mvp-acceptance.php](../../tests/settings-mvp-acceptance.php) | P | G1 | Parámetros CU04 y supervisor de limpieza | [Aceptación](../evidencias/parametros-mvp-aceptacion.md) |

### Fichaje, liquidación y presentación compartida

| Ruta (fuente) | Tipo | Grupo | Propósito | Evidencia histórica identificada |
| --- | --- | --- | --- | --- |
| [jornada-regularization-contract.php](../../tests/jornada-regularization-contract.php) | D | G4 | Diagnóstico del contrato actual de regularización CU15 | [Checkpoint](../evidencias/continuidad-historica.md) |
| [kiosk-fixture.php](../../tests/kiosk-fixture.php) | H | G4 | Router HTTP sintético de terminal | [Infraestructura](../evidencias/infraestructura-y-fichaje.md) |
| [kiosk-fixture.sql](../../tests/kiosk-fixture.sql) | F | G4 | Estado sintético de terminal/jornadas | [Infraestructura](../evidencias/infraestructura-y-fichaje.md) |
| [kiosk-terminal.php](../../tests/kiosk-terminal.php) | P | G4 | Contrato de terminal y autorización de fichaje | [Checkpoint](../evidencias/continuidad-historica.md), [infraestructura](../evidencias/infraestructura-y-fichaje.md) |
| [kiosk-token-parameters.php](../../tests/kiosk-token-parameters.php) | P | G4 | Parámetro de vigencia del token de terminal | [Parámetros](../evidencias/parametros-del-sistema.md) |
| [liquidation-receipt-contract.php](../../tests/liquidation-receipt-contract.php) | P | G5 | Membresías, snapshots, recibo y modo HTTP público | [Contrato](../evidencias/liquidacion-recibo-contrato.md) |
| [pdf01-receipt.php](../../tests/pdf01-receipt.php) | P | G5 | Binario PDF, A4 y contenido de recibo | [PDF-01 histórico](../evidencias/pdf01-recibo.md) |
| [receipt-presentation-diagnostic.php](../../tests/receipt-presentation-diagnostic.php) | D | G5 | CGI real, PDF retenido sintético y texto; no aprobación visual | [Corrección posterior](../evidencias/continuidad-historica.md) |
| [ui01-markup.php](../../tests/ui01-markup.php) | P | G4 | Markup de fichaje y contrato de controlador | [UI-01](../evidencias/ui01-fichaje-rapido.md) |
| [ui01-interaction.cjs](../../tests/ui01-interaction.cjs) | P | G4 | Teclado, foco, tiempos y POST en Chromium interceptado | [UI-01](../evidencias/ui01-fichaje-rapido.md) |
| [ui02-markup.php](../../tests/ui02-markup.php) | P | G3/G6 | Markup de salas/custodia | [UI-02](../evidencias/ui02-salas-custodia.md) |
| [ui02-interaction.cjs](../../tests/ui02-interaction.cjs) | P | G3/G6 | Interacción de tablero con transporte simulado | [UI-02](../evidencias/ui02-salas-custodia.md) |
| [operational-overview.php](../../tests/operational-overview.php) | P | X | Shell y estados operativos con vista real y datos sintéticos | [Vista operativa](../evidencias/operational-overview.md) |
| [operational-overview.cjs](../../tests/operational-overview.cjs) | P | X | Layout compartido responsive en Chromium | [Vista operativa](../evidencias/operational-overview.md) |
| [visual-operations.cjs](../../tests/visual-operations.cjs) | P | X | Maqueta autónoma; no backend operativo | [Checkpoint T31](../evidencias/continuidad-historica.md) |
| [frontend-cdn-diagnostic.cjs](../../tests/frontend-cdn-diagnostic.cjs) | D | X | Diagnóstico de recursos CDN y presentación; no ejecutar por catálogo | — |

### Infantes, tutores, salas y matrícula

| Ruta (fuente) | Tipo | Grupo | Propósito | Evidencia histórica identificada |
| --- | --- | --- | --- | --- |
| [infant-archival-http.php](../../tests/infant-archival-http.php) | P | G7 | Baja lógica por HTTP y diferencial opcional | [Baja lógica](../evidencias/baja-logica.md) |
| [infant-archival.php](../../tests/infant-archival.php) | P | G7 | Modelo de baja lógica | [Baja lógica](../evidencias/baja-logica.md) |
| [infant-attendance.php](../../tests/infant-attendance.php) | P | G9 | Eventos de asistencia y atribución histórica | [Historial](../evidencias/historial-asignaciones.md), [matriz](../evidencias/matriz.md) |
| [infant-batch.php](../../tests/infant-batch.php) | P | G7 | Operaciones en lote; modos nativos separados | [Lotes](../evidencias/operaciones-infantiles-lote.md) |
| [infant-birth-date.php](../../tests/infant-birth-date.php) | P | G6/G8 | Fecha de nacimiento en alta/edición y matrícula preservada | [Fecha](../evidencias/infant-birth-date.md) |
| [infant-custody-history.php](../../tests/infant-custody-history.php) | P | G3 | Consulta histórica de custodia CU29 | [Custodia histórica](../evidencias/custodia-historica-cu29.md) |
| [infant-custody.php](../../tests/infant-custody.php) | P | G3 | Consulta de custodia y permisos | [Matriz](../evidencias/matriz.md), [historial](../evidencias/historial-asignaciones.md) |
| [infant-dossier-alert-permission.php](../../tests/infant-dossier-alert-permission.php) | D | G8 | Diagnóstico de permiso opcional de alertas en legajo | [Checkpoint CU28](../evidencias/continuidad-historica.md) |
| [infant-dossier-clinical.php](../../tests/infant-dossier-clinical.php) | P | G8/G10 | Resumen clínico, niveles de acceso y privacidad CU28 | [Resumen clínico](../evidencias/legajo-resumen-clinico-cu28.md) |
| [infant-edit-contract.php](../../tests/infant-edit-contract.php) | D | G8 | Diagnóstico de comportamiento actual de edición CU25 | [Checkpoint CU25](../evidencias/continuidad-historica.md) |
| [infant-edit-dossier-contract.php](../../tests/infant-edit-dossier-contract.php) | P | G8 | Contrato no clínico de edición/legajo | [Contrato](../evidencias/infante-edicion-legajo-contrato.md) |
| [infant-registration.php](../../tests/infant-registration.php) | P | G6 | Alta integral mediante CGI sin servidor productivo | — |
| [space-capacity.php](../../tests/space-capacity.php) | P | G6 | Salas/cupos, ratio y protocolo de locks; 51 checks PASS en aislamiento tras restaurar «Salas y Cupos» en views/layout/nav.php | [Salas](../evidencias/salas-cupos.md) |
| [tutor-edit-contract.php](../../tests/tutor-edit-contract.php) | D | G8 | Contrato actual de edición de tutor CU20 | [Checkpoint CU20](../evidencias/continuidad-historica.md) |
| [tutor-registration.php](../../tests/tutor-registration.php) | P | G6/G8/G1 | Suite acumulativa de tutor/sala/edición y PIN | [Matriz histórica](../evidencias/matriz.md) |
| [vacancy-72-hours.php](../../tests/vacancy-72-hours.php) | P | G7 | Ventana configurable de vacantes y política Directora | [72 horas](../evidencias/vacantes-72-horas.md) |
| [vacancy-offers-http.php](../../tests/vacancy-offers-http.php) | P | G7 | Ofertas y acciones por controlador/rutas | [Reservas](../evidencias/reservas-vacantes.md) |
| [vacancy-reservations.php](../../tests/vacancy-reservations.php) | P | G7 | FIFO/reservas y modos diferencial/nativo optativos | [Reservas](../evidencias/reservas-vacantes.md) |

### Comedor y salud

| Ruta (fuente) | Tipo | Grupo | Propósito | Evidencia histórica identificada |
| --- | --- | --- | --- | --- |
| [allergy.php](../../tests/allergy.php) | P | G10 | Registro y validación de alergias alimentarias | [Alergias](../evidencias/alergias.md) |
| [cardiogram.php](../../tests/cardiogram.php) | P | G10 | Registro de estudios de cardiograma | [Cardiogramas](../evidencias/cardiogramas.md) |
| [dining-cutoff-parameters.php](../../tests/dining-cutoff-parameters.php) | P | G9 | Parámetro de corte de comedor y asistencia preservada | [Corte](../evidencias/corte-comedor.md) |
| [expired-medical-alert.php](../../tests/expired-medical-alert.php) | P | G10/G12 | Alertas sintéticas por aptos físicos vencidos, permisos, privacidad y no mutación de consultas | — |
| [kitchen-diet-presentation.php](../../tests/kitchen-diet-presentation.php) | P | G9 | Restricciones literales, escape, dietas y formularios preservados | Informe del padre de esta delegación: 21; detalle abajo |
| [kitchen-emission-fixture.php](../../tests/kitchen-emission-fixture.php) | H | G9 | Router aislado de comedor | [Raciones/emisión](../evidencias/raciones-comedor.md) |
| [kitchen-emission.php](../../tests/kitchen-emission.php) | P | G9 | Previsualización no mutativa y emisión atómica autorizada | [Raciones/emisión](../evidencias/raciones-comedor.md) |
| [kitchen-rations.php](../../tests/kitchen-rations.php) | P | G9 | Una ración especial por infante con todas las advertencias | [Raciones](../evidencias/raciones-comedor.md) |
| [medical-basic-http.php](../../tests/medical-basic-http.php) | P | G10 | Ficha básica por HTTP y permisos | [Ficha básica](../evidencias/ficha-basica.md) |
| [medical-basic.php](../../tests/medical-basic.php) | P | G10 | Magnitudes, identidad y auditoría de ficha básica | [Ficha básica](../evidencias/ficha-basica.md) |
| [medical-clearance-fixture.php](../../tests/medical-clearance-fixture.php) | H | G10 | Router aislado de componentes médicos | [Apto físico](../evidencias/apto-fisico.md) |
| [medical-clearance.php](../../tests/medical-clearance.php) | P | G10 | Contrato de apto físico infantil | [Apto físico](../evidencias/apto-fisico.md) |
| [vaccine-pending-alerts.php](../../tests/vaccine-pending-alerts.php) | P | G10/G12 | Alertas por dosis y guardas de esquema; nativo separado | [Vacunas](../evidencias/vacunas.md) |
| [vaccine-suggestions.php](../../tests/vaccine-suggestions.php) | P | G10 | Sugerencias editables, sin restringir entrada libre | [Vacunas](../evidencias/vacunas.md) |
| [vaccine.php](../../tests/vaccine.php) | P | G10 | Registro de vacunas y contrato canónico | [Vacunas](../evidencias/vacunas.md) |

### Seguros, alertas, memoria y parámetros

| Ruta (fuente) | Tipo | Grupo | Propósito | Evidencia histórica identificada |
| --- | --- | --- | --- | --- |
| [ai-generation-parameters.php](../../tests/ai-generation-parameters.php) | P | G12 | Modelo/timeout IA configurables y revisión humana preservada | [Parámetros](../evidencias/parametros-del-sistema.md) |
| [annual-report-save-draft.php](../../tests/annual-report-save-draft.php) | P | G12 | Guardado CU53 sin aprobación, autorización, snapshot, no-op, rollback y vista real escapada | [CU53: independiente 55](../evidencias/memoria-guardar-borrador-cu53.md#resultado-independiente-vigente--t4s4s5) |
| [annual-report-discard-differential.php](../../tests/annual-report-discard-differential.php) | P | G12 | PRESERVE del descarte entre baseline y candidato en procesos aislados; 11 casos | [CU53: independiente 63](../evidencias/memoria-guardar-borrador-cu53.md#resultado-independiente-vigente--t4s4s5) |
| [cu53-verifier-launcher.cjs](../../tests/cu53-verifier-launcher.cjs) | P | G12/X | Contrato offline del preparador, argv nativo y aislamiento; no ejecuta producto real | [Preparador CU53](../evidencias/memoria-guardar-borrador-cu53.md) |
| [room-attendance-omission-alert.php](../../tests/room-attendance-omission-alert.php) | P | G12 | Alertas CU51 por omisión de carga, fronteras temporales y preservación sin ausencias automáticas | [CU51](../evidencias/omision-asistencia-cu51.md) |
| [annual-report-human-review.php](../../tests/annual-report-human-review.php) | P | G12 | Declaración explícita antes de aprobar memoria CU43 | [Matriz](../evidencias/matriz.md) |
| [annual-report-pdf.php](../../tests/annual-report-pdf.php) | P | G12 | PDF CU44, acceso y servicio compartido | [Memoria PDF](../evidencias/memoria-pdf-cu44.md) |
| [cron-mvp-acceptance.php](../../tests/cron-mvp-acceptance.php) | P | G12 | APIs de automatización sintéticas; no scheduler instalado | [Cron](../evidencias/cron-mvp-aceptacion.md) |
| [insurance-alert-parameters.php](../../tests/insurance-alert-parameters.php) | P | G11/G12 | Anticipación configurable de alertas de seguro | [Parámetros](../evidencias/parametros-del-sistema.md), [integración histórica](../evidencias/integracion-alertas-seguros.md) |
| [insurance-policy-http.php](../../tests/insurance-policy-http.php) | P | G11 | Edición/renovación por HTTP aislado | [Pólizas](../evidencias/polizas-versionadas.md) |
| [insurance-policy-versions.php](../../tests/insurance-policy-versions.php) | P | G11 | Versiones, renovación y rollback del modelo | [Pólizas](../evidencias/polizas-versionadas.md) |
| [pagination-parameters.php](../../tests/pagination-parameters.php) | P | X | Paginación configurable y lookahead; 44 checks PASS en aislamiento tras corregir columna turno en fixture y regex de navegación | [Parámetros](../evidencias/parametros-del-sistema.md) |
| [repeated-absence-contract.php](../../tests/repeated-absence-contract.php) | P | G12 | Contrato acumulado actual de ausencias CU39 | [Checkpoint CU39](../evidencias/continuidad-historica.md) |

### Infraestructura, identidad y semilla

| Ruta (fuente) | Tipo | Grupo | Propósito | Evidencia histórica identificada |
| --- | --- | --- | --- | --- |
| [apache.php](../../tests/apache.php) | P | X | Montaje Apache en subdirectorio descartable | [README](../../README.md) |
| [browser.cjs](../../tests/browser.cjs) | P | X | Smoke contra Apache local; no ejecutarlo por inventariar | [README](../../README.md) |
| [concurrency.php](../../tests/concurrency.php) | P | X/G1 | Conflicto de versión de parámetros en MySQL scratch | [README](../../README.md) |
| [database-contract.php](../../tests/database-contract.php) | P | X | DDL, alias canónicos, guardas y estructura documental | [Reconciliación](../evidencias/reconciliacion-base-datos-s45.md) |
| [database.php](../../tests/database.php) | P | X | Rechazo de configuración antes de conectar | [README](../../README.md) |
| [dni-contract.php](../../tests/dni-contract.php) | P | X | DNI ASCII exacto en APIs/controladores compartidos | [DNI](../evidencias/dni-eight-digits.md), [checkpoint local](../evidencias/continuidad-historica.md) |
| [ghibli-assignment-reference.php](../../tests/ghibli-assignment-reference.php) | P | X/G3 | API/CLI de extracción de asignaciones con narrativa sintética | — |
| [ghibli-clinical-reference.php](../../tests/ghibli-clinical-reference.php) | P | X/G10 | API/CLI de extracción clínica con narrativa sintética | — |
| [ghibli-policy-reference.php](../../tests/ghibli-policy-reference.php) | P | X/G11 | API/CLI de anotaciones de estado de pólizas | — |
| [ghibli-waiting-list-policy.php](../../tests/ghibli-waiting-list-policy.php) | P | X/G7 | Política explícita de omisión FIFO y contrato CLI de ayuda | — |
| [http.php](../../tests/http.php) | P | X | Regresión HTTP amplia; modo enfocado de memoria | [Matriz](../evidencias/matriz.md), [reproducción y advertencias](../evidencias/reproduccion.md) |
| [mysql-history-native.php](../../tests/mysql-history-native.php) | P | X/G3/G11 | Esquema019–021 e historia en MySQL descartable optativo | [MySQL historia](../evidencias/mysql-historiales-019-021.md) |
| [mysql-liquidation-native.php](../../tests/mysql-liquidation-native.php) | P | G5/X | Migración022 y concurrencia de liquidación optativa | [MySQL022](../evidencias/mysql-liquidacion-022.md) |
| [mysql-migration-deployment.php](../../tests/mysql-migration-deployment.php) | P | X | Regresión de guardas/comparadores de despliegue | [Despliegue](../evidencias/despliegue-base-datos.md) |
| [mysql-seed-disposable.php](../../tests/mysql-seed-disposable.php) | P | X | Runner estructural y entrada optativa de semilla; no importar datos | [Semilla](../evidencias/seed-disposable.md) |
| [phone.php](../../tests/phone.php) | P | X | Normalización y validación de contacto telefónico | [README](../../README.md) |
| [seed-disposable.php](../../tests/seed-disposable.php) | P | X | Contratos de semilla con datos sintéticos | [Semilla](../evidencias/seed-disposable.md) |
| [seed-manifest-diagnostic.php](../../tests/seed-manifest-diagnostic.php) | P | X | Regresión del diagnóstico saneado del manifiesto; incluye CLI probe | [Semilla](../evidencias/seed-disposable.md) |
| [seed-native-guards.php](../../tests/seed-native-guards.php) | P | X | Guardas de semilla nativa | [Semilla](../evidencias/seed-disposable.md) |

`seed-manifest-diagnostic.php` se clasifica P porque su modo principal es una suite de aserciones de regresión; su nombre no lo convierte automáticamente en diagnóstico exploratorio. Las referencias Ghibli se clasifican P tras leer su modo principal de aserciones; sus subprocesos `--probe` son parte de esos runners, no archivos ni suites adicionales.

### Apoyos en `tests/fixtures/`

| Ruta (fuente) | Tipo | Grupo | Propósito / evidencia |
| --- | --- | --- | --- |
| [fixtures/access-module-router.php](../../tests/fixtures/access-module-router.php) | H | G1 | Dispatcher real aislado; access-module-acceptance.php |
| [fixtures/password-recovery-router.php](../../tests/fixtures/password-recovery-router.php) | H | G1 | HTTP sintético CU03; password-recovery-http.php |
| [fixtures/settings-mysql-router.php](../../tests/fixtures/settings-mysql-router.php) | H | G1 | Router MySQL aislado CU04; settings-mysql-runtime.php |
| [fixtures/password-recovery-schema.sql](../../tests/fixtures/password-recovery-schema.sql) | F | G1 | Esquema SQLite sintético CU03 |
| [fixtures/password-recovery-mysql.sql](../../tests/fixtures/password-recovery-mysql.sql) | F | G1 | Fixture histórico; prueba MySQL actual aplica026 real aislada |


| Ruta (fuente) | Tipo | Grupo | Propósito | Evidencia o consumidor conocido |
| --- | --- | --- | --- | --- |
| [fixtures/assignment-history-schema.sql](../../tests/fixtures/assignment-history-schema.sql) | F | G3/G9 | Esquema sintético de historia compartida | [Historial](../evidencias/historial-asignaciones.md) |
| [fixtures/infant-archival-router.php](../../tests/fixtures/infant-archival-router.php) | H | G7 | Transporte de baja lógica | infant-archival-http.php |
| [fixtures/infant-attendance-router.php](../../tests/fixtures/infant-attendance-router.php) | H | G9 | Transporte de asistencia con actor sintético | infant-attendance.php |
| [fixtures/infant-batch-router.php](../../tests/fixtures/infant-batch-router.php) | H | G7 | Transporte de operaciones en lote | infant-batch.php |
| [fixtures/infant-custody-history-router.php](../../tests/fixtures/infant-custody-history-router.php) | H | G3 | Transporte de custodia histórica | infant-custody-history.php |
| [fixtures/insurance-policy-router.php](../../tests/fixtures/insurance-policy-router.php) | H | G11 | Sesiones sintéticas y controlador de pólizas | insurance-policy-http.php |
| [fixtures/medical-schema.sql](../../tests/fixtures/medical-schema.sql) | F | G10 | DDL SQLite canónico médico compartido | [Alergias](../evidencias/alergias.md) |
| [fixtures/mysql-history-native-worker.php](../../tests/fixtures/mysql-history-native-worker.php) | H | G3/G11/X | Worker público de historia/seguros | mysql-history-native.php |
| [fixtures/mysql-liquidation-native-worker.php](../../tests/fixtures/mysql-liquidation-native-worker.php) | H | G5 | Worker público de liquidación | mysql-liquidation-native.php |
| [fixtures/mysql-seed-native-worker.php](../../tests/fixtures/mysql-seed-native-worker.php) | H | X | Worker de semilla con manifiesto sintético | mysql-seed-disposable.php |
| [fixtures/operational-overview.php](../../tests/fixtures/operational-overview.php) | H | X | Renderizador de vistas con datos sintéticos | operational-overview.php / operational-overview.cjs |
| [fixtures/vacancy-offers-router.php](../../tests/fixtures/vacancy-offers-router.php) | H | G7 | Transporte de ofertas de vacantes | vacancy-offers-http.php |
| [fixtures/vaccine-pending-alert-schema.sql](../../tests/fixtures/vaccine-pending-alert-schema.sql) | F | G10/G12 | Esquema sintético de alertas por dosis | vaccine-pending-alerts.php |
| [fixtures/vaccine-schema.sql](../../tests/fixtures/vaccine-schema.sql) | F | G10 | Esquema sintético de vacunas | [Vacunas](../evidencias/vacunas.md) |

## Resultados recientes: atribución y límites

No son ejecuciones nuevas. Si una fuente no ofrece fecha exacta, entorno completo, logs durables o código de salida, esos campos son **no disponibles**, aunque comunique PASS. No fecharlos con la fecha del catálogo.

| Alcance / comando informado | Resultado atribuido | Entorno / procedencia | Límite y fuente |
| --- | --- | --- | --- |
| `php -d max_execution_time=30 tests/annual-report-save-draft.php` y `php -d max_execution_time=30 tests/annual-report-discard-differential.php` | Independiente: 55 y 63 aserciones respectivamente; 11 casos diferenciales, baseline y candidato exactamente iguales; ambos exit0, stderr vacío | Padre comunica `mwkly8np-6a-puj5`, preparador Git válido por launcher Node nativo, primera invocación exit0; scratch baseline `a929961` | [CU53 S4/S5 MET](../evidencias/memoria-guardar-borrador-cu53.md#resultado-independiente-vigente--t4s4s5), sin hallazgos severos; SQLite, no concurrencia MySQL ni producción; commit padre pendiente |
| `php tests/phpmailer-integration.php` | Escritor20 e independiente20, sin sumar cobertura; independiente exit0, CHECKS20/FAILURES0, stderr vacío, exactamente una ejecución | Padre comunica `mwjyure4-4p-jiex`, preparación válida vinculada a Git, baseline `f634307`; PHPMailer real7.2 | [MIME offline](../evidencias/phpmailer-integracion-offline.md): preSend sin SMTP; no prueba TLS/certificados, entrega ni OTP, no cierre M1 |
| `php tests/mail-transport-contract.php` | Autor35, padre35 e independiente35; independiente exit0, FAILURES0, stderr vacío, una ejecución; no sumar cobertura | Padre comunica verificador `mwjy9sca-4d-9ras`, preparación exit0, baseline Git `4d0484f`, candidato mínimo de tres archivos | [Contrato offline MET](../evidencias/mail-transport-offline.md). Supera setup anterior de 0 probes solo para correo offline; en ese corte no había PHPMailer real instalado; sin bootstrap, SMTP/TLS, entrega, credenciales ni OTP verificados. Espía adaptado posteriormente sin reejecutar35; evidencia histórica, no aprobación del árbol modificado ni cierre M1 |
| `php tests/account-self-reset-contract.php` | 96 comprobaciones, 0 fallos; exit0, cleanup PASS | Padre confirma bgjob7; sesiones sintéticas y controladores/middleware reales | [Plan L3](../../odd/tasks/modules-sequential-completion.md#log). Verificación independiente de fuentes previa no equivale a runtime independiente; sin MySQL/CAS ni integración completa |
| `php tests/account-reset-actor-transaction.php` | Autor RED exit1, 43/9; GREEN exit0, 43/0. Padre confirma 43/0 | SQLite sintético en memoria, modelo/política reales | [Evidencia](../evidencias/restablecimiento-cuenta-web.md). Autor y padre = autocomprobación. Pendiente independiente histórico superado: verificador `mwkn9lr5-6p-83w6` exit0/stderr vacío,43/0 y cleanup PASS. Se conservan fallos previos de preparación/0 probes; no concurrencia MySQL/CAS completa |
| `node tests/personnel-browser-acceptance.cjs --run` | Padre confirma job13: exit0, CHECKS23/FAILURES0, cleanup PASS | Login/controladores/middleware reales, navegador y PHP/SQLite sintético propio | [Aceptación acotada CU06–09](../evidencias/personal-aceptacion-navegador.md). Sin cuenta vinculada al objetivo ni reemplazos; sin index productivo/DB viva, independiente y entrega pendientes; M2 OPEN |
| `php tests/personnel-concurrency.php --native --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe` | Padre confirma job12: exit0, CHECKS25/FAILURES0, cleanup PASS | MySQL Community8.4.3 propio aislado, dos conexiones esperando locks observados | [Concurrencia](../evidencias/personal-concurrencia-mysql.md). Revisión de fuentes no es ejecución independiente; no prueba despliegue ni cierra M2 |
| `php tests/kitchen-diet-presentation.php` | 21 comprobaciones verificadas comunicadas en la delegación; salida exacta/código/fecha no disponibles en esa comunicación | Fuente pública: prueba de presentación sin bootstrap/sesión/DB; commit de cocina `9937c03` citado por [plan L2](../../odd/tasks/modules-sequential-completion.md#log) | Informe atribuido al padre, no ejecución ni verificación independiente de este escritor. Sin evidencia durable de salida identificada aquí. No acredita cocina integrada, decisiones clínicas ni aceptación visual |
| `php tests/receipt-presentation-diagnostic.php` | 17 PASS nuevos en aislamiento; exit/fecha exactos no disponibles en checkpoint | Resultado verificado comunicado por padre; CGI sintético y PDF retenido según fuente | [Checkpoint](../evidencias/continuidad-historica.md): vista `eb0d3d2`, corrección de conteo `3f46133`; artefacto retenido **1 página A4**. No 2 ni 3: contar MediaBox era incorrecto. No se abrió el artefacto aquí; firmas/cortes/visual pendientes |

El [informe PDF-01 anterior](../evidencias/pdf01-recibo.md) registra 10 controles y describe dos páginas mediante MediaBox. Se conserva sin sobrescribirlo: para el artefacto retenido del diagnóstico posterior prevalece la corrección de una página del checkpoint. No extrapolar un artefacto a todos los recibos ni convertir presencia de texto de firmas en aceptación visual. También se preservan informes válidos de [emisión71 y raciones6](../evidencias/raciones-comedor.md), distintos de las 21 comprobaciones de presentación; no sumarlos para afirmar cobertura.

[Handoff M1 vigente](../evidencias/cierre-tecnico-modulo-1.md): los70 sintéticos de parámetros son históricos;25 nativos independientes no completan CU04; la evidencia de DNI aislada no demuestra PASS del árbol local ([checkpoint](../evidencias/continuidad-historica.md)); los conteos acumulativos de tutor en la [matriz](../evidencias/matriz.md) no se suman. No hay afirmación «todos los scripts PASS».

## Fuera de `tests/`: descubrimiento acotado y exclusiones

Se buscaron nombres de test en `controllers/`, `models/`, `services/` y `lib/`, sin scripts adicionales identificados. Se consultaron nombres de `bin/`, `database/preflight/` y referencias del README/documentación. No es una búsqueda exhaustiva de contenidos de todo el repositorio.

| Ruta o superficie | Clasificación / tratamiento |
| --- | --- |
| [scripts/prepare-cu53-verification.cjs](../../scripts/prepare-cu53-verification.cjs) | Preparador/launcher operativo, fuera de `tests/`: enlazado pero no contado como test ni archivo del catálogo |
| [bin/cron.php](../../bin/cron.php) | Utilidad operativa; no suite ni prueba de scheduler instalada |
| [bin/seed-disposable.php](../../bin/seed-disposable.php) | Utilidad de semilla, no ejecución de prueba acreditada |
| [database/preflight/medical_contract.sql](../../database/preflight/medical_contract.sql) | Diagnóstico SQL de metadatos; NOT RUN aquí; [contexto](../evidencias/reconciliacion-base-datos.md) |
| [database/preflight/vaccine_contract.sql](../../database/preflight/vaccine_contract.sql) | Diagnóstico SQL de contrato; NOT RUN aquí; [contexto](../evidencias/vacunas.md) |
| [database/preflight/vaccine_pending_alert.sql](../../database/preflight/vaccine_pending_alert.sql) | Diagnóstico SQL de alertas; NOT RUN aquí; [contexto](../evidencias/despliegue-base-datos.md) |
| [database/preflight/mysql_deployment_validation.php](../../database/preflight/mysql_deployment_validation.php) | Herramienta operativa de validación/despliegue, no lanzar para catalogar; [historia](../evidencias/despliegue-base-datos.md) |
| `tools/up-diagrams/check.mjs` | Referencia histórica en el maestro; directorio `tools/` ausente en este corte. No enlace resoluble ni ejecución nueva; no se inventa archivo |
| `odd/candidates/*/tests/` | Copias históricas de candidatos identificadas por nombres; excluidas de este índice y no reejecutadas. No reemplazan la suite de raíz |
| `.git/`, dependencias, almacenamiento, capturas y datasets | Excluidos de inspección de contenido; no son fuentes autorizadas para completar resultados |

No se abrieron fixtures SQL de datos para inferir identidades ni se consultó configuración privada. La descripción de esos archivos se basa en su función como apoyo y referencias públicas de consumidores. No se revisaron los bytes de imágenes/PDFs ni logs privados.

## Comprobación documental histórica y continuidad

Las casillas siguientes registran el corte documental D4, no una agenda activa. Completar fichas con comandos/fechas/versiones observados pertenece a BM-030/035; disposición y commit del padre a BM-040 del [maestro](../backlog-maestro.md). No ejecutar suites ni crear fichas por inferencia de esta lista.

La comprobación documental valida destinos de enlaces relativos sin ejecutar PHP/CJS/SQL. No demuestra catálogo exhaustivo, corrección de tests, validez de anclas ni aceptación humana. Para una enumeración física vigente se debe generar el listado desde una revisión identificada, separando archivos de suites.

- [x] Fixtures y workers visibles, no sumados como tests autónomos.
- [x] Enlaces a fuentes y a evidencias conocidas; ausencia de evidencia explícita.
- [x] Diferenciación de histórico, autor/padre e independiente pendiente.
- [ ] Completar fichas de casos a partir de futuras ejecuciones expresamente autorizadas; comandos, fechas y versiones ausentes no se reconstruyen.
- [ ] Lectura independiente, revisión/disposición y commit documental por padre (D6).

El inventario cubre D4/S3 como documentación transversal. No declara cierre de CU, módulos, despliegue, seguridad M1 ni revisión independiente. Continuar por la [metodología](metodologia.md) y el [maestro](../backlog-maestro.md), sin cambiar aquí sus estados.
