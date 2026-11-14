# Plan de cierre de SGIEL

**Respuesta:** el catálogo organiza **6 módulos y 43 casos de uso**. Hay código y pruebas parciales valiosas; **ningún módulo está declarado entregado de extremo a extremo**. Esto no significa que todo esté sin programar. No hay base para un porcentaje ni una fecha de finalización confiables.

Este documento es un punto de reanudación durable, no una autorización para repetir pruebas agotadas ni una aprobación de revisión. El seguimiento de decisiones es [post-skeleton completion](../odd/tasks/post-skeleton-completion.md); la especificación de partida es [project-specification](project-specification.md), susceptible de errores. El [índice de evidencias](evidencias/README.md) explica los límites de sus informes.

## Cómo leer el estado

- **Código presente**: se encontró una implementación o candidata; no implica que funcione en producción.
- **Prueba histórica**: resultado atribuido a su autor o a un verificador, en el alcance y versión indicados; no es una ejecución actual.
- **Commit**: preserva una instantánea, no demuestra revisión, despliegue ni aceptación institucional.
- **Pendiente de línea base**: no se ha establecido aquí evidencia suficiente para declarar el caso terminado; no equivale a ausencia de código.
- **Cierre**: requiere traza de requisitos, comportamiento público, datos, permisos, revisión aplicable y aceptación/despliegue según corresponda.
- Los conteos acumulativos de un fixture no se suman como pruebas independientes; SQLite no demuestra concurrencia ni migraciones MySQL.

## Reanudación actual: preparación documental

- Git comprobado: HEAD `99b452991f59201748b8809da7e88efb0d252ee5`, rama `feat/sprint-1-security`; índice y archivos versionados limpios antes de esta edición. Se conserva `odd/scratch/kitchen-b986bb3b23e4/`, único directorio sin seguimiento observado inicialmente.
- Evidencia del padre: consulta `Database::getConexion` exit 0, MySQL 8.4.3, base `sgiel`, 25 BASE TABLES, SGIELMySQL Running. No es prueba de paridad ni cierre; sustituye la afirmación contradictoria de 28 tablas/paridad completa. El escritor no consultó la base ni ejecutó migraciones.
- T36 y T43 conservan evidencia acotada posterior: L103–L104 acreditan 254 controles independientes en dos intentos para registro/guardas de vacunas; L109 acredita 344 para comedor; L98 acredita 170 para ficha básica T42. Son resultados históricos, no ejecuciones de esta preparación.
- Siguiente código: [alertas por dosis pendiente](../odd/tasks/vaccine-pending-alerts.md), S1–S4 no implementadas como unidad; faltan creación/resolución y vínculo persistido en `alerta_sistema`. T44 ofrece sugerencias editables, no catálogo exhaustivo ni calendario clínico.
- [Orden y reanudación](../odd/tasks/cleanup-and-resume.md) conserva solicitud y trazabilidad. Retener review S45, scratch y candidates; las dos carpetas hermanas de verificación no tienen propiedad acreditada. No hubo limpieza ni movimiento. Padre controla entrega Git; sin revisión nativa ni reinicio de presupuestos en esta unidad.

## Fotografía histórica de partida (no vigente)

Las referencias a HEAD, árbol ambiental y candidatos sin commit de esta sección describen sus momentos respectivos, no el índice actual. La evidencia posterior de revisión de alergias está en [revisión cerrada](evidencias/revision-alergias-diferida.md); su aprobación es solo del candidato consumido, no transferible. Los límites de despliegue siguen pendientes.

HEAD informado y comprobado al redactar aquella actualización: `fb17ec1` (`fix(medical): authorize and audit food allergy registration`), base `0e77453`, rama `feat/sprint-1-security`. El árbol contiene numerosos cambios y archivos sin seguimiento preexistentes preservados intactos. El índice estaba vacío. El estado cambia: una nueva IA debe inspeccionarlo sin modificarlo. El archivo `docs/evidencias/corte-comedor.md` está materializado e idéntico a HEAD, según verificación del padre y comparación Git de esta corrección. Si en el futuro aparece eliminado, investigar su titularidad y estado antes de actuar; no realizar limpieza automática.

`fb17ec1` contiene el registro auditado de alergias e intolerancias alimentarias (CU-33, 5 archivos, 413+, 22-) con 31 comprobaciones independientes PASS (`tests/allergy.php`: bounded SQLite + loopback HTTP, stderr 0, 4 lints PHP; `mwe80lkd-5m-xayn`), preservando 41 comprobaciones de cardiograma (CU-35) y 28 de apto físico (CU-34). `0e77453` documentó el contrato verificado y límites de migración de cardiograma. `5a7034b` contiene el registro auditado de estudios de cardiograma (CU-35, 7 archivos, 470+, 31-) con 41 comprobaciones independientes PASS (`tests/cardiogram.php`: 39 comprobaciones previas (incluyen controles estructurales) + 2 estáticas de idempotencia de migración, stderr 0, 4 lints PHP; `mwe6xtrt-5h-ts55`), preservando 28 comprobaciones de apto físico (CU-34). `9c45b3b` contiene el registro auditado de apto físico infantil (CU-34) con 28 comprobaciones independientes PASS (`mwe5bkpa-5b-ds4y`, stderr 0, 5 lints PHP); ninguno de ellos acredita MySQL 8.4, despliegue TLS ni revisión RDD nativa. `24d2981` consolidó los tres documentos iniciales de continuidad y plan. `c28ef12` contiene seis archivos de comedor; el índice exacto tuvo 21 comprobaciones independientes en total: 19 SQLite y dos SQL estáticas, más cuatro lint. No acredita HTTP ni MySQL. `39f101e` contiene la declaración humana CU43 y tuvo 208 comprobaciones HTTP independientes para ese alcance; la revisión nativa histórica cerró **solo esa unidad**, no el proyecto. `656137f` (CU19), `3455fec` (CU21), `71dc538` (CU25 parcial), `78a5d84` (PIN CU03), `6a57d2e` (kiosco acotado), `5ee931c` (evidencias) y `a1a972e` (recomendación de infraestructura) son hitos históricos, no certificados globales.

En aquella fotografía, los candidatos sin commit incluían CU11, CU20, observaciones, parámetros, reservas, CU26 y la integración reciente de alertas de seguros (T31). La limpieza actual de Git no acredita por sí sola su cierre funcional. No se debe confundir el árbol ambiental con un candidato aislado ni aplicar indiscriminadamente parches de `odd/candidates/`: son artefactos fuente, no una versión productiva canónica. El índice y la selección pueden divergir.

### Reconciliación de base de datos y contrato canónico de alergias (T35 / CU-33 / CU-36)

En respuesta a la instrucción S44, se completó la reconciliación integral entre la documentación humana original (`C:/laragon/www/Documentacion en Proceso S.I.G.E.L. .md`), el DDL canónico (`database/schema.sql`) y la implementación de la aplicación:
- **Procedencia y metadatos:** Se documentó en `docs/evidencias/reconciliacion-base-datos.md` la procedencia fáctica del esquema (25 tablas en HEAD y `22a1043`; 26 en espacio de trabajo por `parametro_sistema` no comprometido), aclarando que el error histórico 1044 de MySQL correspondió a la denegación de `CREATE DATABASE` desechable y no a un bloqueo del motor. Las marcas temporales registradas en Git por sí solas no acreditan la fecha exacta de despliegue en MySQL ni la cronología física de las tablas.
- **Alineación canónica de Alergias:** Se reconciliaron las columnas físicas de `alergia_infante` en `database/schema.sql` (`id_alergia`, `id_ficha`, `alergeno`, `severidad`, `menu_sustituto_indicado`, `activa`), incorporando `activa tinyint(1) NOT NULL DEFAULT '1'` con CHECK y ampliando el enum a 4 valores (`'Leve'`, `'Moderada'`, `'Severa Anafilaxia'`, `'Severa'`). Se preservan ambos valores severos sin coerción clínica automática.
- **Proyección de API Pública y lectura fail-closed:** `MedicalRecord::getFullRecord` e `InfantAttendance` leen las columnas canónicas y proyectan las claves públicas legadas (`alergeno_prohibido`, `dieta_sustituta`, `nivel_gravedad`, `activa`) mediante alias SQL, fallando de forma segura si la columna `activa` no está presente (requiere migración 014).
- **Artefactos y pruebas:** Se prepararon `database/preflight/medical_contract.sql` (lectura de metadatos de columnas y restricciones CHECK) y `database/migrations/014_alergia_contract.sql` (procedimiento almacenado preparado con pre-validación total antes de DDL, sin sentencias `DROP PROCEDURE` ejecutables en todo el script, retención intencional de la rutina tras ejecución para inspección del DBA, validación de `COLUMN_DEFAULT IS NULL` en columnas base y validación estricta de `CHECK_CLAUSE` enforzada con `ENFORCED = 'YES'` y normalizada a `activa in (0,1)`). Se unificó el fixture SQLite en `tests/fixtures/medical-schema.sql` (36 pruebas de alergias PASS, 41 de cardiograma PASS, 28 de apto físico PASS) y se implementó `tests/database-contract.php` (21 pruebas estructurales y PDO canónico PASS).
- **Estado de Verificación (S45):** Verificaciones independientes `mweahm3g-5r-duh4` y `mweb50d9-5t-c7lf` auditaron el candidato; se corrigió la permisividad de NULL en `tc.ENFORCED` exigiendo estrictamente `tc.ENFORCED = 'YES'`, se eliminó el DROP final tras CALL para retener intencionalmente la rutina para inspección del DBA (forzando colisión fail-closed en re-ejecución) y se actualizaron las pruebas estructurales (`tests/database-contract.php` con 21 comprobaciones PASS), quedando pendiente nueva verificación independiente; no se afirma despliegue ni aprobación en MySQL real. T35 continúa en progreso (vacunas y MySQL productivo pendientes bajo T4).

### Integración reciente: registro y validación de alergias alimentarias infantiles (T34 / CU-33)

Sobre HEAD `0e77453`, el padre confirmó `fb17ec1` (`fix(medical): authorize and audit food allergy registration`, 5 archivos, 413 inserciones, 22 eliminaciones): `models/MedicalRecord.php` (`addAllergy`), `controllers/MedicalController.php` (`addComponent` con rama `alergia` y `handleAddAllergy`), `views/medical/index.php` (CU-33), `tests/allergy.php` (31 comprobaciones) y `docs/evidencias/alergias.md`.
- **Pruebas independientes:** Verificador independiente `mwe80lkd-5m-xayn` sobre índice limpio aprobó 31 comprobaciones PASS de alergias (`tests/allergy.php`: bounded SQLite + loopback HTTP, no 31 HTTP puras), 41 comprobaciones de estudio de cardiograma (`tests/cardiogram.php`) PASS, 28 comprobaciones de apto físico (`tests/medical-clearance.php`) PASS, exit 0, stderr 0 y 4 lints PHP limpios (`models/MedicalRecord.php`, `policies/DirectorPolicy.php`, `controllers/MedicalController.php`, `views/medical/index.php`; notar que el 4.º lint independiente corresponde a la vista y no al archivo de pruebas, sin atribuir lints de pruebas del autor a la suite independiente del aplicativo).
- **Cobertura probada:** Loopback HTTP real y modelo sintético SQLite: autorización estricta por `DirectorPolicy` (Directora activa requerida; denegación 403 a Auxiliar, Admin genérico e Inactiva), CSRF, validación estricta de alérgeno (<=100) y dieta sustituta obligatoria (<=255) en Unicode, categorías clínicas de severidad explícitas `MedicalRecord::NIVELES_ALERGIA = ['Leve', 'Moderada', 'Severa']` sin configuración libre, rechazo estricto sin coerción de `'Severa Anafilaxia'` del esquema canónico o valores no permitidos con HTTP 409 controlado (`InvalidArgumentException`), correspondencia ficha/infante como 6.º argumento opcional preservando la firma pública de 5 argumentos legados, privacidad en auditoría omitiendo alérgeno, dieta y severidad de `log_auditoria`, rollback transaccional ante fallo de auditoría (HTTP 500 genérico), y formulario condicionado a `canAddApto`. Sin persistencia automática ni sincronización de pedidos para comedor (CU-36 permanece pendiente y segregado).
- **Discrepancia estructural y límites:** Discrepancia conocida entre columnas de aplicación (`alergeno_prohibido`, `dieta_sustituta`, `nivel_gravedad`, `activa`) y el DDL de `database/schema.sql` (`alergeno`, `menu_sustituto_indicado`, `severidad enum('Leve','Moderada','Severa Anafilaxia')`, sin `activa`). Bloqueo documentado para despliegue en MySQL bajo T4; sin traducción automática que degrade datos clínicos. Sin escrituras ni lecturas en MySQL 8.4 productivo ni ejecución de DDL.
- **Evaluación nativa y riesgo:** RDD clasificado HIGH (ítem 2 de seguridad), declarado inasequible por presencia de archivos no rastreados en el espacio de trabajo; reviewDue no devuelto, sin START ni aprobación RDD nativa. La ruta de riesgo quedó satisfecha por la verificación independiente acotada. Extra advice del verificador: el envío de `component_type[]` como arreglo malformado activa la guarda previa genérica de `addComponent` devolviendo HTTP 400 con `'Datos de apto físico inválidos.'`; se mantiene sin cambios la guarda genérica existente del controlador (sugerencia no bloqueadora, no es defecto nuevo; alcance de T34 en verde sin reintentos).
- **Estado:** Código comprometido en `fb17ec1` y verificado de forma acotada. No equivale a entrega final de CU-33 ni del Módulo 4 (M4 sigue sin estar completo de extremo a extremo); integración MySQL 8.4 y despliegue segregados en T4. T34 concluida en implementación acotada; T4 despliegue pendiente.

### Integración reciente: registro auditado de estudio de cardiograma (T33 / CU-35)

Sobre HEAD `dbe6b75`, el padre confirmó `5a7034b` (`fix(medical): align cardiogram validation and schema`, 7 archivos, 470 inserciones, 31 eliminaciones): `models/MedicalRecord.php` (`addCardio`), `controllers/MedicalController.php` (`addComponent` con rama `cardio` y `handleAddCardio`), `views/medical/index.php` (CU-35), DDL en `database/schema.sql` (2 líneas añadidas en `estudio_cardiograma`), migración preparada e idempotente `database/migrations/013_cardiograma_profesional.sql` (bloques dinámicos `INFORMATION_SCHEMA.COLUMNS` para MySQL 8.4), suite enfocada en `tests/cardiogram.php` (230 líneas) y documentación en `docs/evidencias/cardiogramas.md`.
- **Pruebas independientes y corrección agrupada 1:** Verificación independiente corregida `mwe6xtrt-5h-ts55` sobre índice limpio aprobó 41 comprobaciones PASS (`tests/cardiogram.php`: 39 comprobaciones previas (incluyen controles estructurales) + 2 estáticas de idempotencia de migración; no son 41 HTTP puras ni sumas acumulativas), 28 comprobaciones de regresión de apto físico PASS (`tests/medical-clearance.php`) y 4 lints PHP limpios. La verificación previa independiente `mwe6k1m8-5f-m864` (39 comprobaciones previas + 28 CU-34 PASS) detectó defecto por duplicación de columnas al ejecutar la migración 013 sobre instalaciones limpias que ya aplican `database/schema.sql`; se consumió la única corrección agrupada autorizada `mwe6q9io-5g-2url`, resolviendo el defecto con guardas dinámicas `INFORMATION_SCHEMA.COLUMNS` para MySQL 8.4 sin mutar datos. Sonda ad-hoc adicional sobre futuros valores enum con error de parseo previo quedó sin ejecutar; no se reintentó al no constituir fallo de prueba funcional.
- **Cobertura probada:** Loopback HTTP real y modelo sintético SQLite: validación de categorías diagnósticas enum canónicas (`Normal`, `Requiere Seguimiento`, `Patologia Detectada`), rechazo del valor legado 'Patologico' con HTTP 409 controlado (`InvalidArgumentException`), obligatoriedad de indicaciones médicas ante diagnósticos no normales, fechas estrictas `Y-m-d` (1000..9999) sin política de 365 días, límites Unicode (`cardiologo_firmante` 100, `matricula_profesional` 40, `indicaciones_cuidado` 255), verificación de correspondencia ficha/infante, autorización estricta por `DirectorPolicy` (403 a Auxiliar, Admin genérico e Inactiva), omisión de indicaciones clínicas en `log_auditoria` para preservar el secreto médico, rollback transaccional ante fallo de auditoría (500 genérico), rechazo de arreglos con 400 en `addComponent` y preservación de firma pública con 7 parámetros legados.
- **Evaluación nativa y límites:** RDD clasificado HIGH (ítem 2 de seguridad), declarado inasequible por requerir selección explícita de archivos no rastreados en el espacio de trabajo; reviewDue no devuelto, sin START ni aprobación RDD nativa. Ruta de riesgo cubierta para el alcance acotado por la verificación independiente. Sin escrituras en MySQL 8.4 productivo ni ejecución de la migración DDL 013 (preparada con bloques dinámicos idempotentes, preflight administrativo requerido; no se valida DDL falso en producción). En `database/schema.sql` solo se confirmaron las 2 columnas nulleables, preservando los cambios ambientales de parámetros, vacantes e inasistencias mediante hunk selectivo en el staging.
- **Estado:** Código comprometido en `5a7034b` y verificado independientemente en alcance acotado. No equivale a entrega final de CU-35 ni del Módulo 4 (M4 sigue sin estar completo de extremo a extremo); integración MySQL 8.4 y despliegue segregados en T4. T33 concluida en implementación acotada; T4 despliegue pendiente (la tarea no queda permanentemente bloqueada).

### Integración reciente: registro auditado de apto físico infantil (T32 / CU-34)

Sobre HEAD `6c13ac0`, el padre confirmó `9c45b3b` (`feat(medical): register audited physical clearance certificates`, 6 archivos, 488 inserciones, 1 eliminación): `models/MedicalRecord.php` (`addApto`), `controllers/MedicalController.php` (`addComponent` con rama `apto` y guarda no escalar compartida), `views/medical/index.php`, `tests/medical-clearance.php` (238 líneas), `tests/medical-clearance-fixture.php` (61 líneas) y `docs/evidencias/apto-fisico.md`.
- **Pruebas independientes y corrección:** El primer intento independiente (27 pruebas) detectó desvío en `component_type[]=apto` no escalar, que causaba redirección silenciosa (303 no-op) sin registrar ni auditar. Se consumió la única corrección agrupada autorizada con RED determinista exit 255 (13 pass, 14 fail) y GREEN 28 PASS. El verificador independiente corregido `mwe5bkpa-5b-ds4y` aprobó 28 comprobaciones PASS, stderr 0 y 5 lints PHP limpios en caché sobre el índice.
- **Cobertura probada:** Loopback HTTP real y modelo sintético SQLite: autorización estricta `DirectorPolicy` (Directora activa requerida; denegación 403 a Auxiliar, Admin genérico e Inactiva), CSRF, historia append-only con escape HTML, fechas estrictas `Y-m-d` 1000..9999 (`emision <= vencimiento`), límites Unicode `mb_strlen`, comprobación de pertenencia ficha/infante, rollback transaccional ante fallo de auditoría (500 genérico) y preservación de las 4 operaciones médicas preexistentes (`saveBasic`, `vacuna`, `alergia`, `cardio`).
- **Evaluación nativa y límites:** RDD clasificado HIGH (ítem 2 de seguridad), declarado inasequible por presencia de archivos no rastreados en el espacio de trabajo; reviewDue no devuelto, sin START ni aprobación RDD. Ruta de riesgo mitigada por la verificación independiente acotada; no se afirma RDD aprobado. Sin escrituras en MySQL 8.4 productivo ni despliegue TLS; esquema base ya contenía tabla `apto_fisico`, sin migración DDL.
- **Riesgo compartido (riesgos 2 y 3):** `addComponent` ahora rechaza arreglos en `component_type` con HTTP 400 antes de bifurcar, afectando a vacunas, alergias y cardio ante entradas malformadas de tipo arreglo, sin alterar el comportamiento ante entradas escalares válidas.
- **Estado:** Código comprometido y verificado funcionalmente en alcance acotado. No equivale a entrega final de CU-34 ni del Módulo 4; integración MySQL segregada para T4.

### Integración reciente: candidato aislado de alerta de seguros (T31)

Sobre HEAD `24d2981`, se preparó el candidato aislado de anticipación configurable de alertas de seguros EBY (`alerta_seguro_dias`, 1–365 días, predeterminado 7) en `odd/candidates/insurance-alert/` con parche `odd/candidates/insurance-alert.patch` y manifiesto `odd/candidates/insurance-alert-manifest.json` (7 archivos: migración 008, `docs/evidencias/alertas-seguros.md`, `models/CronAutomations.php`, `models/ParametroSistema.php`, `tests/dining-cutoff-parameters.php`, `tests/insurance-alert-parameters.php`, `views/settings/index.php`).
- **Pruebas del autor:** 16 comprobaciones enfocadas PASS, regresión de corte de comedor 21 PASS, 5 lints PHP y paridad diferencial estricta con HEAD en `CronAutomations` público y validación de disponibilidad 12/24 (stdout, stderr y exit 0 idénticos).
- **Incidente de verificación independiente:** El padre indexó selectivamente las 7 rutas del parche y verificó el parche. El verificador independiente `mwe3tuzq-55-2v37` ejecutó 0 pruebas al afirmar que `tests/insurance-alert-parameters.php requires VacancyReservations absent payload`. El padre demostró mediante `git show :tests/insurance-alert-parameters.php` que dicho archivo indexado ÚNICAMENTE requiere `ParametroSistema.php` y `CronAutomations.php`, sin ninguna referencia ni require a `VacancyReservations`. La dependencia alegada no existía en el índice; se trató de un incidente de selección de fuentes o contaminación ambiental del verificador.
- **Estado de Git:** Sin reintento automático bajo las mismas restricciones. El padre retiró del índice únicamente sus 7 rutas con `git restore --staged -- ...`. El índice quedó vacío y HEAD permanece en `24d2981`, sin nuevo commit ni escrituras en código productivo.
- **Estado de la tarea:** T31 permanece como candidato aislado pendiente de verificación / bloqueado; requiere un nuevo intento independiente acotado explícito con la raíz exacta de blobs indexados tras verificar guardas. No se debe agregar una dependencia ficticia a `VacancyReservations` (lo cual arrastraría CU26 bloqueado). No se afirma unidad funcional completa.

## Los seis módulos

La matriz conserva alcances y conteos de sus versiones históricas (p. ej. 72/84 vacunas y 17/21 contrato), no corridas actuales ni totales sumables. Para vacunas, T36/L104 acredita registro/guardas acotados; T44/L110 añade sugerencias locales. Las alertas vinculadas siguen pendientes en su especificación propia. Las discrepancias de alergias previas a T35 fueron reconciliadas en archivos, sin prueba de migración real.

| Módulo oficial | CU | Situación conocida | Próximo resultado verificable |
|---|---:|---|---|
| 1. Seguridad y Configuración | 01–05 (5) | PIN administrativo comprometido; restablecimiento web parcial, parámetros y paginación candidatos; sesiones PHP, no JWT demostrado. | Probar roles, sesión, recuperación y configuración en candidato aislado; resolver brechas de seguridad y migración. |
| 2. Personal Voluntario y Organización de Salas | 06–17 (12) | Kiosco comprometido y probado acotadamente; CU11 sin commit con evidencia SQLite; varios flujos requieren línea base. | Integrar avisos, fichaje y liquidación; verificar transiciones, permisos y recibo real. |
| 3. Gestión de Infantes, Salas y Asistencia | 18–30 (13) | Alta de tutor y sala comprometidas; edición y observaciones parciales; reservas y baja candidatas; custodia histórica incompleta. | Integrar FIFO, baja y cambios múltiples; probar historia, permisos y concurrencia. |
| 4. Ficha Médica Fraccionada y Comedor | 31–36 (6) | CU-32 vacunas implementado bajo T36 (84 pruebas PASS, DDL canónico aditivo con restricción CHECK de estado/fecha `chk_vacuna_estado_fecha`, migración 015 con pre-validación de metadatos/filas históricas y preflight preparados); CU-33 alergias reconciliado en T35 (36 pruebas PASS, DDL canónico y migración 014 preparada); CU-34 apto físico con código confirmado en `9c45b3b` (28 PASS); CU-35 cardiograma con código confirmado en `5a7034b` (41 PASS); CU-36 emisión explícita y auditoría atómica bajo T43 con previsualización GET de solo lectura, CSRF, validación de actor activo Directora/Auxiliar en modelo y controlador y privacidad estricta (71 checks PASS en `tests/kitchen-emission.php`, 6 en `tests/kitchen-rations.php`); integración MySQL 8.4 y despliegue segregados en T4. | Auditar cada operación médica restante, privacidad y cruce de asistencia/alérgenos; integración MySQL en T4. |
| 5. Seguros Institucionales | 37 (1) | Parámetro de anticipación con 16 comprobaciones independientes históricas (T24); nuevo candidato T31 con 16 del autor e incidente de verificación independiente (0 pruebas); el ABM completo necesita línea base. | Verificar pólizas, renovaciones y relación con alertas en HTTP/MySQL. |
| 6. Alertas Automáticas y Reportes con IA | 38–43 (6) | Cron y generación tienen código; CU43 tiene declaración validada en un alcance específico. IA parametrizada solo con prueba del autor. | Verificar scheduler real, aislamiento IA, anonimización y aprobación/exportación sin ampliar el alcance probado. |

Infraestructura, documentación, controles de seguridad y parámetros son transversales: no se cuentan como un séptimo módulo.

## Matriz completa de casos de uso

Cada caso pertenece aquí a un único módulo principal, aunque incluya operaciones de otros. Fuente de títulos: catálogo de `project-specification.md`. «LB» significa línea base pendiente; las referencias indican evidencia o código a inspeccionar, no necesariamente que prueben el título completo. Salvo el alcance expresamente atribuido, el funcionamiento en entorno real es desconocido.

| ID | Título exacto | Evidencia y confianza limitada; siguiente comprobación |
|---|---|---|
| CU-01 | Iniciar sesión | `config/routes.php`, `controllers/AuthController.php`: código/sesiones; LB roles, caducidad y sesión real. |
| CU-02 | Cerrar sesión | `controllers/AuthController.php`: código; LB invalidación de sesión y repetición. |
| CU-03 | Restablecer credenciales de acceso | `78a5d84`: PIN independiente acotado; T16 web 31 autor, regresión y CAS pendientes; recuperación propia no cerrada. |
| CU-04 | Configurar parámetros del sistema | `models/ParametroSistema.php`, T23–T28: pruebas parciales; aislamiento, HTTP y MySQL pendientes. |
| CU-05 | Consultar historial de auditoría | `models/LogAuditoria.php`, T28: paginación acotada; LB filtros, permisos e integridad. |
| CU-06 | Buscar personal voluntario | `views/personnel/index.php`, T28: vista y paginación acotadas; LB búsqueda y usos incluidos. |
| CU-07 | Registrar personal voluntario | `controllers/PersonnelRegistrationController.php`, `models/PersonnelRegistration.php`, ruta `/personal/alta`: código; LB validaciones y HTTP. |
| CU-08 | Modificar personal voluntario | `controllers/PersonnelEditingController.php`, `models/PersonnelEditing.php`, ruta `/personal/editar`: código; LB cambios, auditoría y roles. |
| CU-09 | Dar de baja personal voluntario | `controllers/PersonnelDeactivationController.php`, `models/PersonnelDeactivation.php`, ruta `/personal/baja`: código; LB historia y alerta de reemplazo. |
| CU-10 | Registrar disponibilidad de auxiliar | T2 y T28 en registro canónico: persistencia parcial histórica; LB enlaces y reglas temporales. |
| CU-11 | Informar inasistencia de auxiliar | `tests/absence-notice.php`, `tests/absence-notice-review.php`: 22 + 22 independientes y regresión 208; SQLite, sin commit ni MySQL. |
| CU-12 | Asignar auxiliar a sala y turno | S14 y T2: LB asignación previa, historial y responsabilidad. |
| CU-13 | Registrar entrada de personal | `6a57d2e`: kiosco verificado acotadamente; faltan TLS, despliegue y sincronización offline. |
| CU-14 | Registrar salida de personal | `6a57d2e`: mismo alcance parcial; LB cálculo y escenarios reales. |
| CU-15 | Resolver jornada laboral inconclusa | `config/routes.php`: LB justificación, auditoría y liquidación. |
| CU-16 | Liquidar honorarios semanales | `config/routes.php`: LB bloqueo por jornada inconclusa y tarifa histórica. |
| CU-17 | Generar recibo de liquidación | `config/routes.php`: LB contenido y formato real; no asumir PDF binario. |
| CU-18 | Buscar infante | `views/infants/index.php`, T28: paginación y vista probadas acotadamente; LB filtros y contratos incluidos. |
| CU-19 | Registrar tutor responsable | `656137f`: 43 acumulativas independientes; revisión nativa y MySQL pendientes. |
| CU-20 | Modificar tutor responsable | `tests/tutor-registration.php`: 179 contacto y 187 DNI independientes históricas; sin commit; diferencial compartido sin resolver. |
| CU-21 | Registrar sala o taller | `3455fec`: 75 acumulativas independientes; revisión nativa y MySQL pendientes. |
| CU-22 | Inscribir aspirante en lista de espera | `models/InfantRegistry.php`: encolado; verificar condición pública real y concurrencia, sin inventar condición adicional. |
| CU-23 | Confirmar vacante asignada | `evidencias/pendientes-tecnicos.md`: gestión manual parcial; flujo público no completo, FIFO y privacidad pendientes. |
| CU-24 | Matricular infante en sala | `models/InfantMatriculation.php`: helper de reservas; 27 independientes históricas previas a cambios compartidos actuales, no prueba integral. |
| CU-25 | Modificar datos de infante | `71dc538`: edición parcial; T17 observaciones 220 acumulativas independientes sin commit, dependencia CU20 y despliegue pendientes. |
| CU-26 | Dar de baja infante | `models/InfantArchival.php`, `tests/infant-archival.php`: candidata, 4 pruebas SQLite del autor; HTTP, historia y concurrencia pendientes. |
| CU-27 | Actualizar sala o estado de múltiples infantes | `config/routes.php`: sin ruta dedicada; flujo múltiple de extremo a extremo no programado en el alcance confirmado. Diseñar tras FIFO y baja, sin afirmar ausencia de todo código relacionado. |
| CU-28 | Consultar legajo de infante | `config/routes.php`, `controllers/MatriculationController.php`: despacho del legajo; LB visibilidad y datos médicos por rol. |
| CU-29 | Consultar responsable a cargo de infante | `tests/infant-custody.php`: 13 del autor, parcial; historia asignada y autor de asistencia faltan. |
| CU-30 | Tomar asistencia de infantes | `config/routes.php`: LB asignación, autorización y cruce con comedor. |
| CU-31 | Registrar datos básicos de ficha médica | `controllers/MedicalController.php`, `models/MedicalRecord.php`: ruta básica y `saveBasic` presentes; LB reciente de permisos y preservación. |
| CU-32 | Registrar vacuna de infante | T36: contrato de registro acotado implementado; `MedicalRecord::addVaccine` (compatibilidad 6 argumentos y opcionales al final), `DirectorPolicy` con bloqueo de actor, fechas estrictas Y-m-d >= nacimiento, Aplicada con fecha real y Pendiente con fecha NULL rechazando contradictorias, rechazo controlado 409 con fecha previa de duplicados Aplicada sin mutar auditoría/contadores y rechazo 409 de duplicados Pendiente, transición Pendiente->Aplicada sobre el mismo id_vacuna y auditoría atómica libre de datos clínicos; DDL en `schema.sql` con named CHECK `chk_vacuna_estado_fecha`, migración fail-closed 015 y preflight preparados; 72 comprobaciones PASS (`tests/vaccine.php`); catálogo oficial y alertas automáticas no implementados (gaps acotados documentados); MySQL 8.4 productivo y RDD pendientes (T4). |
| CU-33 | Registrar alergia alimentaria | T35 / `fb17ec1`: reconciliación de contrato canónico completada (columnas `alergeno`, `severidad`, `menu_sustituto_indicado`, `activa`; enum de 4 valores; alias SQL públicos preservados); migración 014 y preflight preparados; 36 comprobaciones PASS (`tests/allergy.php`: bounded SQLite + loopback HTTP, stderr 0) y 17 comprobaciones de contrato (`tests/database-contract.php`); LB MySQL 8.4 productivo y revisión RDD pendientes (T4); no es entrega global de CU ni de M4. |
| CU-34 | Registrar apto físico | `9c45b3b`: código confirmado (6 archivos, 488+, 1-); 28 comprobaciones independientes PASS (`mwe5bkpa-5b-ds4y`, stderr 0, 5 lint); SQLite en HTTP loopback y modelo sintético; integración MySQL 8.4, TLS y RDD nativo pendientes (T4); no es entrega global de CU ni de M4. |
| CU-35 | Registrar estudio de cardiograma | `5a7034b`: código confirmado (7 archivos, 470+, 31-); 41 comprobaciones independientes PASS (`mwe6xtrt-5h-ts55`: 39 comprobaciones previas (incluyen controles estructurales) + 2 estáticas de migración, stderr 0, 4 lints; no son 41 HTTP puras sin sumas); enum canónico Normal/Requiere Seguimiento/Patologia Detectada, rechazo controlado de 'Patologico' con 409, indicaciones obligatorias en no normales, DirectorPolicy, migración 013 idempotente con INFORMATION_SCHEMA preparada; LB MySQL 8.4 productivo y revisión RDD pendientes (T4); no es entrega global de CU ni de M4. |
| CU-36 | Emitir alerta de alergias para comedor | T43 implementado: previsualización GET de solo lectura, emisión explícita POST `/comedor/emitir` con validación de Directora/Auxiliar activa en modelo y controlador con CSRF, auditoría atómica de `orden_comedor` sin datos clínicos, rollback 500 y privacidad corregida en `saveAttendance` (71 checks PASS en `tests/kitchen-emission.php`, 6 en `tests/kitchen-rations.php`); concurrencia y MySQL 8.4 pendientes bajo T4. |
| CU-37 | Administrar pólizas de seguro | `tests/insurance-alert-parameters.php`: alerta 16 independientes históricas (T24); nuevo candidato T31 con 16 del autor y 0 independientes por incidente de selección de fuentes; no prueba ABM entero. |
| CU-38 | Emitir alerta por vencimiento de seguros | T24: 16 independientes históricas SQLite; candidato T31 en `odd/candidates/` (16 autor, verificación independiente detenida con 0 pruebas por incidente de arnés); scheduler real y migración 008 no demostrados. |
| CU-39 | Emitir alerta por inasistencias reiteradas | `models/CronAutomations.php`: código; LB umbral y omisión de asistencia. |
| CU-40 | Cerrar entradas de personal sin salida | `models/CronAutomations.php`: código; LB ejecución programada y bloqueo de pago. |
| CU-41 | Vencer vacante no confirmada | `models/VacancyReservations.php`, T22–T23: 27 reservas y 28 parámetros independientes anteriores; revalidar helper actual y cron. |
| CU-42 | Generar borrador de memoria anual con IA | `models/AnnualReportAI.php`: 17 herméticas del autor; incidente de llamada local y prueba independiente pendiente. |
| CU-43 | Aprobar y descargar memoria anual en PDF | `39f101e`: declaración y 208 HTTP independientes para alcance RN09; LB resto de generación/formato y despliegue. |

## Contratos que no se deben perder

1. La directora configura el plazo de oferta: 72 horas es **valor inicial**, no constante obligatoria. Conservar vencimientos explícitos.
2. Una reserva no consume dos veces la capacidad física; promoción FIFO por fecha y desempate por ID; operaciones compartidas deben ser atómicas.
3. CU26 selecciona matrícula explícita: pasa a `Inactiva`; infante `Baja Logica` solo si no quedan otras vigentes, si no permanece `Activo`. Incrementar una vez capacidad física y promover sin decrementarla dos veces. La candidata requiere prueba independiente.
4. El aviso de ausencia cancelado queda pendiente de revisión, sala `Requiere Suplente` hasta decisión de Directora y auditoría de transición. No borrar historial.
5. Observaciones asociadas al infante: Auxiliar y Directora pueden crear y leer; autor desde servidor, historial append-only, sin edición ni borrado pretendidos.
6. La consulta de custodia distingue asignación previa de presencia física y autor de asistencia. No reconstruir como hechos asignaciones históricas ausentes.
7. Conservar archivo lógico e historia; no hay purga automática autorizada. Investigar fuentes jurídicas fiables antes de establecer plazo o política legal.
8. Kiosco institucional autorizado por Directora con token local, DNI y PIN; sin bloqueo IP/MAC inventado ni biometría. No guardar PIN o hash en caché para operar offline.
9. `wa.me` es comunicación manual, no notificación automática entregada; no existe evidencia de gateway/outbox desplegado.
10. `ParametroSistema::current()`, `save()` y `validate()` son métodos observados; reutilizar la validación existente, sin inventar `get()`/`all()` ni validadores inexistentes. Parametrización no desactiva roles, CSRF, criptografía ni atomicidad.
11. La especificación menciona 15 segundos de IA, pero el valor actual informado es 45; verificar fuente y decisión antes de cambiarlo. No llamar realmente a Ollama durante esta reanudación.
12. Los horarios 00:00 y 23:59 aparecen en la especificación; no prueban que exista scheduler instalado o activo.

## Parámetros conocidos: inventario inicial

Los valores son predeterminados o límites observados en código y evidencia, no prueba de la configuración efectiva desplegada. Se guardan en `parametro_sistema`; migraciones y pruebas reales requieren P12. El resto del inventario incluye tarifa, turnos y ausencias sin inventar sus valores iniciales.

| Parámetro | Valor inicial / rango observado | Persistencia y brecha |
|---|---|---|
| Vacante | 72 horas; 1–9999 | `vacante_horas`; 007 preparada, no validada en MySQL; respetar plazos existentes y detener NULL ambiguos. |
| Seguro | 7 días; 1–365 | `alerta_seguro_dias`; 008 preparada, sin MySQL/HTTP integral. |
| Comedor | 13:00; 00:00–23:59 | `comedor_corte_turno_hora`; 009 en `c28ef12`, sin validar/aplicar en MySQL. |
| Kiosco | 30 días; 1–365 | `kiosco_token_dias`; 010 preparada; solo nuevas habilitaciones, candidato sin verificación independiente. |
| IA | `llama3`, 45 segundos; timeout 1–300 | `ia_modelo` y `ia_timeout_segundos`; 011 preparada, prueba independiente pendiente; 15 en especificación es discrepancia. |
| Paginación | 20 filas; 5–100 | `paginacion_filas`; 012 preparada, cuatro listados acotados; HTTP/MySQL pendientes. |
| Disponibilidad | 12 horas de referencia previa; 1–9999 | `disponibilidad_horas`; verificar valor almacenado y esquema efectivo, prueba diferencial de contratos compartidos pendiente. |

## Secuencia de trabajo por paquetes

Cada paquete futuro requiere derivar sus rutas exactas al inspeccionar dependencias, declarar superficies estrechas y presupuesto de corrección; los ejemplos no autorizan editar fuera de ese alcance. Ejecutor habitual: implementador para cambios y pruebas del autor; padre para aislamiento Git, revisión y decisiones; verificador independiente cuando corresponda. Las tareas normales pueden avanzar sin pedir aprobación individual, pero los ciclos explícitamente agotados no se reinician solos.

### P00 — Reconciliar el inventario
- Depende de: ninguno. Ejecutor: padre/analista, lectura selectiva.
- Rutas candidatas: esta matriz, `odd/tasks/post-skeleton-completion.md`, `config/routes.php`, controladores y pruebas de cada CU.
- Acción: cotejar HEAD, cambios sin seguimiento, fuente, requisitos y evidencia; identificar dependencias compartidas y estados anteriores obsoletos.
- Verificación: cada CU tiene ruta de entrada o brecha identificada, evidencia y límites; no ejecutar funcionalidad.
- Termina cuando: se actualiza matriz con fuente y fecha sin degradar evidencia previa. Si hay conflicto, preservar ambas versiones y registrar cuál es más reciente.

### P01 — Seguridad y cuentas
- Depende de P00; puede avanzar separado de P03. Rutas candidatas: `controllers/PersonnelWebAccountResetController.php`, `models/PersonnelWebAccountReset.php`, `models/Usuario.php`, fixtures de cuenta.
- Reconciliar T16: 31 pruebas de contraseña y 37 de kiosco del autor; regresión tutor falló por dependencia ausente del fixture, diagnóstico hecho, no prueba nueva.
- Cobertura futura: contraseña temporal, cambio obligatorio, revocación de sesiones, rol activo, CSRF, CAS y actores concurrentes; no registrar credenciales.
- Ciclo agrupado anterior agotado: solicitar nueva autorización acotada para corregir/probar ese ámbito; no reintentar automáticamente. Migración 006 no aplicada.
- Cierre: resultado independiente del candidato exacto, comportamiento previo preservado y MySQL concurrente; falla se documenta y se continúa con otro paquete.

### P02 — Aislar parámetros y dependencias FIFO
- Depende de P00. Rutas candidatas: `models/ParametroSistema.php`, `controllers/SettingsController.php`, `models/VacancyReservations.php`, migraciones correspondientes y pruebas enfocadas.
- Separar cambios mezclados sin descartar el trabajo ambiental; conservar configuración, versiones y auditoría. 28 pruebas independientes de plazo preservaron vencimientos explícitos; 27 de reservas son históricas, anteriores al helper compartido actual.
- Validar guardar mediante interfaz pública, permisos, CSRF, compatibilidad de esquema y fallo seguro; prueba diferencial de contratos compartidos.
- Termina con candidato exacto y dependencias integradas, sin afirmar que 007 está aplicada. Si un plazo NULL notificado es ambiguo, detener migración y decidir datos con responsable.

### P03 — Tutor, observaciones y avisos en paralelo
- Depende de P00; separar unidades y dependencias, no editar simultáneamente el fixture compartido. Rutas candidatas: controladores/modelos de tutor, avisos, observaciones, pruebas asociadas.
- CU20 contacto y DNI: conservar identidad y hermanos; auditoría antes/después; el diferencial de búsqueda agotó tres preparaciones, sin demostrar error de aplicación. No repetir sin nuevo ciclo acotado autorizado.
- T17: 220 acumulativas independientes, ocho lint; depende de CU20. Integrar append-only y permisos antes de desplegar 004.
- CU11: 22 alta + 22 revisión son suites distintas, más regresión 208; no sumar como 44 funciones. Faltan MySQL, datos heredados y concurrencia.
- Termina por unidad cuando el candidato exacto, dependencia, pruebas y revisión aplicable están documentados; bloqueo de una unidad no detiene las demás.

### P04 — Ofertas, matrícula y FIFO
- Depende de P02. Rutas candidatas: `models/InfantRegistry.php`, `models/InfantMatriculation.php`, `models/VacancyReservations.php`, `models/CronAutomations.php` y pruebas de reservas.
- Completar CU23 de aceptación/rechazo y sus permisos; conservar comunicación manual `wa.me`. Verificar el comportamiento público existente de encolado antes de añadir condiciones.
- Probar cupo físico, reserva previa, orden FIFO, vencimiento exacto, rechazo, duplicados, rollback y concurrencia MySQL.
- Cierre: estado persistido, contadores y auditoría correctos para éxito y rechazo; evidencia HTTP y diferencial cron/matrícula. Si falta política de interacción externa, continuar flujo interno seguro y registrar decisión.

### P05 — Baja individual CU26
- Depende de P04; candidata ya presente en `controllers/InfantArchivalController.php`, `models/InfantArchival.php`, rutas y vista.
- Las 4 pruebas del autor son integración SQLite por consulta directa, no HTTP completo; pasaron además regresiones autor de reservas 27, parámetros 28, paginación 48 y lint. Una corrección de fixture ya se consumió.
- Faltan CSRF positivo/negativo, Directora inactiva, ofertas reservadas previas, historia, diferencial del cron compartido, prueba independiente y concurrencia MySQL. No repetir automáticamente el ciclo agotado.
- Cierre: selección explícita, una liberación, promoción y preservación históricas verificadas por interfaz y base aislada; fallo conserva estado y auditoría correcta.

### P06 — Cambios múltiples CU27
- Depende de P05 y reglas compartidas de P04. No hay ruta dedicada en el mapa inspeccionado ni flujo integral confirmado; rutas futuras se derivan de búsqueda, matrícula y vista existentes.
- Implementar selección múltiple, cambio de sala/turno, baja o reactivación conforme al catálogo, con prevalidación de capacidad y transacción.
- Probar lotes mixtos, duplicados, fallo parcial, capacidad y roles; no inventar un requisito adicional de pase masivo de ciclo.
- Cierre: resultado verificable por niño y rollback íntegro ante error; decisión de producto solo si aparece ambigüedad consecuencial.

### P07 — Custodia histórica CU29
- Depende de P03 y asignaciones/asistencia. Rutas candidatas: `models/InfantCustody.php`, controlador, vista y prueba enfocada.
- Las 13 pruebas son del autor y parciales. Diseñar persistencia histórica de asignación previa y autor de asistencia con evidencia real; no fabricar datos históricos.
- Probar fecha/turno, entrada y salida, ausencia de asistencia, alerta roja exacta de S14, auditoría de consulta y privacidad.
- Cierre: evidencia independiente de historia y casos sin datos; si faltan registros antiguos, mostrar incertidumbre y elevar decisión de tratamiento.

### P08 — Kiosco, conectividad y cuenta offline
- Depende de P01 y decisiones de topología. Rutas candidatas: `models/KioskTerminal.php`, controlador/fixture de kiosco y `docs/evidencias/infraestructura-y-fichaje.md`.
- Internet caído con servidor LAN accesible es distinto a servidor/LAN caídos. La cola institucional offline fue aceptada como necesidad futura, no está implementada; no aceptar marcas sin sincronización como registros canónicos.
- Diseñar autenticación, protección del dispositivo, repetición idempotente, reloj, conflictos y auditoría antes de guardar eventos offline; sin caché de PIN ni hashes de contraseña. Recuperación offline de cuenta sigue abierta.
- T26: prueba anterior independiente 16/42; candidato aislado nuevo 16/49 solo autor, guardado por modelo, no HTTP. Token anterior de dos días expiró tras tres; token nuevo de 45 días permaneció válido.
- Verificador independiente ejecutó cero por `010_kiosco_token_dias.sql is not in cache`, pese a nueve rutas en índice según padre; cwd incorrecto es hipótesis, no causa probada. Preparación posterior se detuvo; sin repetición automática.
- Solicitar una nueva prueba acotada explícita tras resolver preparación; preservar manifiestos/parches y limpieza pendiente del primer fixture por el padre. Cierre: guardado HTTP, expiración anterior, revocación y despliegue seguro verificados.

### P09 — IA y revisión humana
- Depende de P00. Rutas candidatas: `models/AnnualReportAI.php`, controlador/reporte, `tests/ai-generation-parameters.php`.
- El RED inicial intentó transporte Ollama real local antes del seam; se desconoce si recibió datos. Las 17 pruebas herméticas son del autor. El independiente ejecutó cero al considerar inseguro un fallback cURL productivo legítimo.
- Antes de nueva prueba explícitamente acotada, establecer grafo de llamadas y guardia para impedir transporte real en fixture; no eliminar el transporte de producción ni repetir automáticamente.
- Verificar anonimización, borrador editable, declaración expresa, auditoría, exportación y formato de respuesta real. `39f101e` prueba la declaración, no todo el pipeline.
- Cierre: prueba aislada e independiente y decisión sobre discrepancia 45/15; ningún envío real hasta autorización y condiciones explícitas.

### P10 — Inventario de parámetros
- Depende de P02; paralelo a paquetes funcionales. Rutas candidatas: modelo y vista de configuración, cron y consumidores concretos.
- Inventariar valores operativos, horarios cron y alertas; documentar predeterminado, rango, fuente y si cambia registros existentes. Evitar añadir parámetros innecesarios antes de integrar FIFO.
- Seguro: 16 independientes históricas (T24 en árbol previo); nuevo candidato aislado T31 con 16 comprobaciones del autor únicamente (0 independientes por incidente de selección de fuentes en verificador `mwe3tuzq-55-2v37`), migración 008 pendiente de validación MySQL. Paginación: 48 independientes en cuatro listados, 20 por defecto y rango 5–100; exportar 1001 preserva límite técnico 1000, no es opción de interfaz.
- Comedor `c28ef12`: 21 independientes del índice exacto. Kiosco e IA tienen límites P08–P09. Verificar `current()`, `save()` y validadores existentes.
- Cierre por parámetro: HTTP, rol, CSRF, versionado, valor antiguo y migración; no eliminar límites técnicos de seguridad.

### P11 — Línea base funcional de los seis módulos
- Depende de P00; avanzar por módulo sin esperar todos los paquetes. Rutas: solo entradas, modelos, vistas y pruebas explícitamente identificados por cada CU.
- Preparar fixture privada aislada y manifiesto explícito; no ejecutar `tests/http.php` legado de forma amplia contra servidor o copia genérica. No recorrer `nul`, `.env`, `config/local.php` ni copiar proyecto/vendor completo.
- Por caso documentar rol, entrada, salida y estado persistido, auditoría, error y regresión; revisar permisos médicos y comprobante de liquidación, distinguiendo HTML imprimible de PDF binario.
- Cierre: fila de matriz con prueba atribuida y versión, o brecha concreta; resultado parcial no se convierte en entrega de módulo.

### P12 — Base de datos y migraciones
- Depende de P02 y candidatos aprobados; ejecutor: responsable de base y padre, en entorno confirmado y aislado.
- MySQL histórico observado: **8.4.3**, no asumir 8.0 por la especificación. Tablas reales existen. Estado de 001/002 desconocido; 003 no establecido; 004–012 preparadas y no aplicadas por esta sesión, salvo que una verificación futura pruebe otro estado.
- Antes de cualquier escritura: inventario de migraciones aplicadas y esquema efectivo, permisos, respaldo verificable y restauración ensayada; validar instalación nueva y actualización desde esquema existente.
- No ejecutar 001–012 a ciegas sobre base existente. Inspeccionar cada SQL y dependencias; 001 quedó idéntica en `c28ef12` y 009 es el único ADD del corte de comedor. No afirmar que las demás son independientes.
- 007 debe detenerse ante notificados con plazo NULL ambiguo, sin inventar backfill. MySQL real y concurrencia requieren autorización y datos de prueba controlados; SQLite no sustituye esa prueba.
- Cierre: ledger, secuencia probada en ambos caminos, evidencia de restauración, permisos mínimos y plan de reversión; ante duda conservar datos y elevar al administrador.

### P13 — Integración y despliegue
- Depende de P01–P12 para el alcance que se pretende entregar. Confirmar host, red, TLS, backups, scheduler, configuración y mantenimiento con la institución.
- La especificación menciona Docker, pero no hay prueba aquí de Compose existente o de disponibilidad. No introducir dependencia ni aprovisionar hasta decisión y entorno confirmados.
- Comprobar HTTP real con roles, CSRF, sesiones, conservación y fallos, cron instalado y horario efectivo; prueba de recuperación y restauración en entorno seguro.
- Cierre: evidencia de versión, manual operativo, monitoreo, responsables y aceptación humana; sin credenciales ni datos personales en resultados.

### P14 — Revisión, trazabilidad y entrega
- Depende de cada unidad anterior; no imponer una puerta general previa a trabajo independiente. Padre aísla cada candidato exacto y solicita revisión según riesgo.
- Para cada CU: enlazar requisito, entrada pública, prueba, versión/commit, fuente de resultado, revisión y despliegue o brecha. Distinguir aceptación de la institución de aprobación técnica.
- Unidades Git enfocadas, idealmente alrededor de 400 líneas o menos cuando sea razonable, con sus pruebas y documentación; no stage-all ni push implícito.
- Cierre final: 43 filas resueltas o excepciones aceptadas explícitamente; seis módulos con demostración integral y operación confirmada. Solo entonces estimar pendientes reales, no convertir recuentos de pruebas en porcentaje.

## Registro de bloqueos y decisiones

| Tipo | Situación | Desbloqueo acotado |
|---|---|---|
| Autoridad nativa / Integración | T34 CU-33: evaluación RDD HIGH inasequible por archivos no rastreados en workspace, sin START ni aprobación RDD; MySQL 8.4 y despliegue pendientes. | Ruta de riesgo validada por verificación independiente acotada (31 PASS `mwe80lkd-5m-xayn`); no afirmar RDD aprobado ni entrega íntegra de CU o M4; integración MySQL y despliegue segregados en T4 (tarea T34 completada en su implementación acotada, T4 pendiente, no bloqueada para siempre). |
| Autoridad nativa / Integración | T33 CU-35: evaluación RDD HIGH inasequible por archivos no rastreados en workspace, sin START ni aprobación RDD; MySQL 8.4 y despliegue pendientes. | Ruta de riesgo validada por verificación independiente acotada corregida (41 PASS `mwe6xtrt-5h-ts55`); no afirmar RDD aprobado ni entrega íntegra de CU o M4; integración MySQL y despliegue segregados en T4 (tarea T33 completada en su implementación acotada, T4 pendiente, no bloqueada para siempre). |
| Técnico / Esquema DB | T34 CU-33: discrepancia estructural entre almacenamiento actual (`alergeno_prohibido`, `dieta_sustituta`, `nivel_gravedad`, `activa`) y columnas canónicas en `database/schema.sql` (`alergeno`, `menu_sustituto_indicado`, `severidad` con enum 'Severa Anafilaxia', sin `activa`). Bloqueo conocido para despliegue en MySQL. | Implementación validada en contrato actual de la aplicación con pruebas SQLite; rechazo estricto de enums no conformes; pendiente migración con respaldo documentada en `docs/evidencias/alergias.md` antes de despliegue en MySQL 8.4; no reconciliar a ciegas sin autorización clínica/DBA. |
| Autoridad nativa / Integración | T32 CU-34: evaluación RDD HIGH inasequible por archivos no rastreados en workspace, sin START ni aprobación RDD; MySQL 8.4 y TLS pendientes. | Ruta de riesgo validada por verificación independiente acotada (28 PASS `mwe5bkpa-5b-ds4y`); no afirmar RDD aprobado ni entrega íntegra; integración MySQL segregada en T4. |
| Técnico/preparación | T31 cero pruebas por supuesta dependencia VacancyReservations alegada por verificador mwe3tuzq-55-2v37; comprobado con git show :tests/... que solo requiere ParametroSistema y CronAutomations. | Nuevo intento independiente acotado con raíz exacta de blobs indexados tras verificar guardas; no agregar VacancyReservations ficticio (arrastraría CU26). |
| Técnico/preparación | T26 cero pruebas por selección 010; causa desconocida. | Inspección del contexto y solicitud humana explícita de nuevo verificador, sin retry automático. |
| Prueba insegura | T27 intentó Ollama local; recepción desconocida. | Grafo de llamadas y guardia hermética, luego ciclo acotado autorizado. |
| Presupuesto consumido | T16, diferencial CU20 y ciclo CU26 tienen límites históricos. | Nueva autorización humana específica con alcance, ejecutor, límite y verificaciones; no resetear presupuesto. |
| Permisos/operación | Lectura real MySQL demostrada por el padre (8.4.3, `sgiel`, 25 BASE TABLES); paridad, migraciones, respaldo y concurrencia no demostrados. | Antes de escrituras: administrador confirma entorno, ledger y recuperación; no inferir permisos DDL de una lectura exitosa. |
| Autoridad nativa | Candidatos no rastreados requieren selección explícita; no hubo aprobación ni START nuevo. START anterior retenido por discrepancia workspace/commit, `mutation=false`, `automatic_retry=false`. | El proveedor de revisión y el padre resuelven autoridad; texto del plan no la concede, no resetear ni inventar recuperación. |
| Evidencia faltante | CU29 no conserva toda la historia; PDF real y scheduler no acreditados. | Mostrar desconocido y demostrar con fuentes o decidir tratamiento; jamás inventar hechos. |
| Producto/legal | Retención, metadatos de custodia y comportamiento offline sin servidor. | Investigar normativa fiable y presentar opciones concretas a responsable; no detener tareas independientes. |
| Infraestructura | Topología real, HTTPS, canal de recuperación y eventual SMTP sin confirmar. | Confirmar disponibilidad y decidir canal antes de implementar; no asumir proveedor existente. |

## Protocolo de prueba y evidencia futura

1. Empezar por requisito observable y prueba determinista RED cuando aplique; luego GREEN, preservación y diferencial de contratos compartidos. Si no aplica, justificarlo.
2. Ejercitar interfaz pública y registrar versión exacta del candidato, comando autorizado, exit, stdout, stderr, estado persistido y auditoría; no registrar secretos ni datos personales.
3. Rechazos deben demostrar que datos y contadores no cambiaron. Cubrir rol activo/inactivo, CSRF, repetición, límites y rollback según riesgo.
4. En concurrencia, ejecutar actores coordinados sobre MySQL aislado; SQLite y pruebas del autor no equivalen a prueba independiente o despliegue.
5. Una falla de preparación no es una falla de aplicación ni una prueba pasada. Registrar intentos y límites, no reintentar ciclos agotados sin autorización específica.
6. Usar manifiesto de archivos explícito para fixtures y copias selectivas. Evitar lecturas de secretos, árbol completo y `nul`; no borrar ni resetear cambios ajenos.
7. Guardar evidencia junto a la unidad y actualizar la matriz sin sobrescribir contexto histórico; el registro canónico conserva decisiones y secuencia.

## Durabilidad y próxima sesión

Actualización: HEAD actual `99b4529` reemplaza la fotografía de hunks mezclados/selección pendiente descrita a continuación. La preparación actual es solo documental y queda pendiente de revisión y entrega selectiva del padre; no resetea los ciclos históricos ni entrega comportamiento de alertas.

La versión inicial de este plan, `docs/CONTINUAR-AQUI.md` y `docs/evidencias/README.md` quedó preservada durablemente en el commit `24d2981`. Con el avance de CU-34 en `9c45b3b`, CU-35 en `5a7034b` y CU-33 en `fb17ec1`, las actualizaciones documentales (`docs/plan-de-cierre.md`, `docs/CONTINUAR-AQUI.md` y `docs/evidencias/alergias.md`) quedan preparadas para commit documental selectivo del responsable (3 documentos únicamente). `odd/tasks/post-skeleton-completion.md` contiene cambios preexistentes mezclados: excluirlo del commit documental salvo aislamiento preciso de los nuevos hunks. No stage-all, no descartar cambios y no publicar sin decisión del responsable. Un archivo no confirmado puede perderse al cambiar de máquina o IA: revisar el commit antes de cerrar sesión.

Al reanudar: leer primero la entrada corta, este plan y las Specs/Log recientes del canónico; inspeccionar `git status --short` e índice sin tocar datos. Actualizar fotografía y elegir un paquete desbloqueado. Esta unidad T30 solo documenta: no ejecuta automáticamente los paquetes ni autoriza por sí misma migraciones, llamadas externas, repetición de pruebas bloqueadas o revisión. No revoca las autorizaciones anteriores de trabajo ordinario; al reanudar se elige trabajo autorizado respetando los límites vigentes, sin pedir aprobación general para cada tarea normal.
