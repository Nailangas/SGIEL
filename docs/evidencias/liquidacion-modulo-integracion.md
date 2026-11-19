# Liquidación operativa 5 — integración pública aislada (T2)

## Unidad vigente — decisión `auto_pdf_redirect` (S2–S5)

La decisión humana «Abrir el PDF automáticamente» sustituye la frontera histórica de emisión automática sin exigir almacenamiento: tras éxito CU16,303 exacto a `/liquidacion/recibo?id=<id>&pdf=1`. El navegador solicita el PDF por la ruta autenticada existente; conserva disposición `attachment`, por lo que abrirlo o descargarlo depende del navegador. No se persisten bytes/path, no se agrega esquema ni se modifica storage, modelo o fórmula. La vista compartida HTML/PDF muestra `Cerrada Válida` y `Regularizada por Dirección` desde los estados congelados; no modifica snapshots ni preview. Legado conserva literalmente `Detalle histórico no disponible.`, sin tabla ni estados inferidos.

Autor: writer delegado; candidato: diff acotado de controlador, vista, aceptación integrada y documentación de esta unidad. Revisión/disposición paterna y verificación independiente del candidato nuevo pendientes. La evidencia independiente155/0 y visual retenida que sigue abajo es antecedente, no aprobación de este diff.

TDD observado, comando `php tests/liquidation-module-acceptance.php`:

- RED antes de producción: exit1, **75 checks aprobados/1 fallo**, redirect y etiquetas incumplidos. Primera ejecución dejó fase sobrescrita por teardown; una mejora diagnóstica del test y repetición antes de producción expuso `FAILED_CHECK auto_pdf_redirect_FAIL_canonical_labels_FAIL`, mismo75/1. No correcciones productivas en RED.
- GREEN después de producción: exit0, **158 checks/0 fallos**; `PDF bytes=5734 pages=1 format=A4_portrait visual_acceptance=NOT_CLAIMED`; `CU17 confirmation=303_to_authenticated_pdf auto_pdf_redirect=PASS persisted_pdf=NOT_USED`. Cero correcciones productivas posteriores a GREEN.
- PRESERVE: GET autenticado al **Location exacto** de confirmación genera bytes PDF completos, tipo/disposición/nombre/longitud y cabeceras privadas exactas. Preview conserva comportamiento; rechazos de sesión/rol/CSRF/inconclusas/duplicados comparan filas, auditoría y contadores sin escrituras. Membresías y estados snapshot iguales a fuentes,3,50h ×12,50 =43,75 y auditoría transaccional exactos. HTML histórico permanece idéntico tras cambios de tarifa/parámetro/horas fuente. Legado no muestra etiquetas inferidas. Sin cambios de helpers compartidos con comandos ajenos: diferencial no aplicable.
- Todas las ejecuciones detuvieron HTTP/MySQL propios y confirmaron `OWNED_CLEANUP yes`; sin PDF retenido nuevo ni suites históricas reejecutadas. El scratch excluido creado y retirado por la fábrica existente está limitado a su instancia sintética; no DB real.

Veredictos: **S2 PASS funcional acotado** a inclusión CU17 por redirect automático y generación autenticada; **S3 parcial** (etiquetas y layout del hash vigente aceptados visualmente por el padre según el log final; `Turno / Espacio` pendiente); **S4 PASS** en aceptación nueva; **S5 pending** independiente aplicable, disposición y handoff operativo. Risk item3: Turno/Espacio sin enlace histórico autoritativo; no joins ni datos inventados. Risk item5: decisión funcional automática implementada sin persistencia; aceptación/disposición independiente del candidato nuevo y entrega operativa siguen pendientes. M5 permanece OPEN/parcial, sin cierre CU16/CU17/BM-012/BM-030 ni afirmación de022 viva. Actualización de PRIORIDADES canónico pendiente del padre: no incluido en superficies autorizadas; TXT externo no tocado.

## Retención diagnóstica del candidato vigente — S3/S5

Autor: writer delegado. `php tests/liquidation-module-acceptance.php --retain-pdf=storage/receipt-presentation-diagnostic/synthetic-eb5bb10ac653bddb.pdf`, exactamente una aceptación final, exit0: **158 checks/0 fallos**. Respuesta PDF obtenida por GET autenticado al Location exacto de confirmación; **5734 bytes**, **1 objeto de página A4 vertical**, SHA-256 **`ca9cc9169df7992235a82ec2bbc8149400ae478ff6843a58d0669e33149a1690`**. Se copia esa misma respuesta, sin regenerarla, solo después de pasar todas las comprobaciones, detener HTTP/MySQL propios y confirmar `OWNED_CLEANUP yes`. HTTP hijo: stdout0 bytes, stderr3005 bytes, sin diagnósticos PHP detectados.

Opción exclusiva de la sonda: `--retain-pdf=storage/receipt-presentation-diagnostic/synthetic-eb5bb10ac653bddb.pdf`; `--help` documenta uso y ausencia de retención por defecto. Solo acepta esa ruta exacta existente, no crea directorios y rechaza enlaces/rutas reales distintas. Valores absolutos, traversal, nombres alternativos, opciones desconocidas/duplicadas se rechazan antes de iniciar MySQL/HTTP (exit2, stdout vacío, stderr exacto). Guards estructurales: **19/0**, artefacto y raíces propias sin cambios; primer probe tuvo dos avisos de interpolación del propio comando de guardia, corregidos en una única repetición limpia. RED estructural previo: exit1, `RED retention option guard missing`. No se repite aceptación por defecto: su no-retención se comprueba estructuralmente (target null, única escritura tras retorno de fábrica y condicionada al opt-in).

El archivo designado reemplaza al antecedente visual `67d2501d3ca49948b8d047068293580863f0b4412a862ab57447547738193ab0`: aquella aceptación visual sigue válida solo para sus bytes históricos. Al registrar esta retención, la aceptación visual del hash nuevo exacto estaba pendiente y no se había renderizado ni inferido firmas, cortes o legibilidad por bytes/paginación. El log final registra ahora aceptación visual paterna de esos bytes; no constituye revisión independiente del candidato. Retención diagnóstica del test, nunca persistencia productiva CU17. S3 continúa parcial por `Turno / Espacio`; S5 continúa pendiente de independiente aplicable, disposición paterna y handoff. Sin suites históricas, esquema/producción, cierre, despliegue, commit ni push.

## Antecedentes preservados (no describen el redirect vigente)

## Alcance y autoría

Sonda del contrato existente escrita y ejecutada inicialmente por el worker de implementación; posteriormente ejecutada por el padre y, exactamente una vez en aislamiento, por un verificador independiente, según evidencia recibida del padre. Revisión/disposición del candidato y Git corresponden al padre. T2 tiene prueba funcional independiente y S4 PASS; S2 sigue incompleto por la emisión/persistencia automática CU17 no demostrada. Se preservan los límites de S1 y S5. La evidencia visual posterior recibida acepta el layout T1 del artefacto sintético retenido, no S3 integral ni cierre CU16/CU17, BM-012 o BM-030. No se reejecutaron contrato26, HTTP7, nativo022 ni PDF17 históricos; sus conteos no se suman.

Superficies ejecutables: `tests/liquidation-module-acceptance.php` y `tests/fixtures/liquidation-module-router.php`. El router reutiliza la incrustación pública existente `tests/fixtures/access-module-router.php`: PDO sintético por singleton, identidad completa del servidor y sesiones persistentes en tabla propia. No se ejecuta la suite access-module. Las sesiones se crean por GET/POST `/login`, AuthController real y regeneración de ID; no se insertan actores autenticados ni CSRF prefabricados. Despacho por `index.php`, rutas y AuthMiddleware reales; LiquidationController, WeeklyLiquidation, PdfService y Dompdf existentes sin sustitutos.

## Ejecución observada

Comando único, foreground, límite externo 30 s:

```text
php -d max_execution_time=30 tests/liquidation-module-acceptance.php
```

Exit **0**; **155 comprobaciones, 0 fallos**. Primera sonda del contrato existente, no RED de un cambio de comportamiento. Cero correcciones de fixture, cero reintentos. Sin instalaciones, cambios productivos ni ejecución de scripts históricos.

Stdout completo:

```text
OWNED_ROOT_CREATED yes
OWNED_IDENTITY yes
PDF bytes=5730 pages=1 format=A4_portrait visual_acceptance=NOT_CLAIMED
CU17 confirmation=303_to_real_receipt download=explicit_authenticated_GET automatic_persisted_pdf=NOT_CLAIMED
HTTP_SERVER_CHANNELS stdout_bytes=0 stderr_bytes=2902
OWNED_PROCESS_STOPPED yes
LOG init.stdout captured_redacted
LOG init.stderr captured_redacted
LOG server.stdout captured_redacted
LOG server.stderr captured_redacted
LOG server.log captured_redacted
OWNED_CLEANUP yes
PASS liquidation_module CHECKS=155 FAILURES=0
```

Stderr del comando: vacío. El stderr del servidor HTTP hijo contiene 2902 bytes de diagnóstico operacional del servidor embebido; se verifica ausencia de Warning/Fatal/Notice/Deprecated, errores SGIEL, SQLSTATE y stack traces, sin volcar cookies ni credenciales. Stdout del hijo: 0 bytes.

## Verificación paterna e independiente recibida

Ambos ejecutaron `php tests/liquidation-module-acceptance.php`: padre **exit0, 155 comprobaciones/0 fallos**, con proceso propio detenido y limpieza confirmada; verificador independiente **exit0, 155 comprobaciones/0 fallos**, exactamente una ejecución en aislamiento. No se suman estos conteos a los del worker ni a suites históricas. El verificador informa PASS para login/index/rutas/middleware/controller/model reales, bloqueo por inconclusas, rechazo de duplicados, tarifa y snapshots congelados, auditoría y descarga binaria PDF autenticada; **S4 PASS**. Son ejecuciones recibidas, no reejecutadas por esta unidad documental. No se repitieron suites históricas ni se cambió comportamiento fuente.

## Aislamiento y base

`NativeMysqlFactory` público sin modificaciones crea una instancia nueva MySQL 8.4.3, loopback no3306 y árbol de propiedad aleatoria `storage/seed-native-<24 hex>/`, y verifica datadir/puerto/versión/PID/server_id antes de DDL/DML. Ambiente Windows obtenido mediante su método existente, no un ambiente vacío. Esquema canónico cargado por la propia fábrica: se verifica que termina con el DDL exacto del artefacto022 actual y que sus dos triggers existen. **022 ya incluido: no se aplica dos veces**. No acredita despliegue vivo de022. No se consultan configuración privada, `.env`, DB local real, SMTP ni datos personales; todas las filas son sintéticas. No se crea scratch externo ni se guarda PDF/HTML en disco. La respuesta binaria permanece en memoria. HTTP hijo detenido; fábrica confirma proceso detenido y árbol propio limpiado; residuos históricos intactos.

## Invariantes comprobadas

- Login público de Directora y Auxiliar; ID de sesión regenerado. Invitado redirigido exactamente a `/login`; Auxiliar 403 `Acceso denegado.` para preliquidación, POST de emisión, recibo HTML y PDF de otro colaborador.
- Rechazos comparan todas las tablas de negocio y sus AUTO_INCREMENT, incluida auditoría; solo se excluye la tabla de transporte de sesiones. CSRF inválido 403 `Solicitud inválida.` sin escrituras. Jornadas inconclusas: alerta en preview y 409 exacto al confirmar, sin cambios. Preview válido que queda obsoleto al introducir una inconclusa también devuelve ese 409 sin cambios.
- Cerrada 2 h + Regularizada 1,5 h producen 3,50 h, tarifa `personal_voluntario.valor_hora` 12,50 y total43,75. Sin nuevas reglas de semana ni redondeo. Emisión incrementa exactamente una liquidación, dos memberships y una auditoría; conserva filas previas y todas las tablas fuente.
- Snapshots completos iguales a jornadas1 y2, pertenencia exacta `[1,2]`, período/colaborador/totales congelados exactos. Auditoría exacta de actor, acción, tabla, ID, payload, IP y formato de timestamp. Reconfirmación 409 `El colaborador no registra horas pendientes de liquidación en el período seleccionado.` sin pagos duplicados, escrituras ni cambios de contadores. Preview posterior no vuelve a ofrecer las jornadas pagadas.
- Recibo HTML contiene fechas, horarios, estados, subtotales diarios, totales, membrete institucional, no fiscalidad y ambas firmas. Permanece idéntico tras modificar tarifa del colaborador, parámetro global `tarifa_hora` y horas fuente. Legado coherente sin memberships muestra `Detalle histórico no disponible.` y solo agregados, sin inventar desglose. Directora puede consultar ese otro colaborador conforme a las rutas actuales; no se inventa una restricción de propiedad inexistente. ID inexistente devuelve404 exacto.
- Descarga real `?pdf=1`: status200, `application/pdf`, disposición attachment con nombre numérico seguro, Content-Length exacto, política private/no-store/no-cache, Pragma y Expires exactos; `%PDF-` y EOF, sin HTML/error. **5730 bytes; 1 objeto `/Type /Page`**, no conteo de MediaBox. Dimensiones del objeto de página595,28 ×841,89 puntos, A4 vertical. Lecturas posteriores y descarga sin efectos en filas/auditoría/contadores.

## Fronteras de aceptación y antecedentes visuales

Estado actual: layout T1 aceptado visualmente para el recibo sintético retenido (log posterior al final); S3 incompleto por columna y etiquetas canónicas faltantes. Los intentos Chrome descritos a continuación se conservan como antecedentes fallidos, no como veredicto visual vigente.

Confirmación devuelve303 hacia recibo HTML real; desde allí se verifica descarga binaria autenticada explícita. Esto prueba más que un enlace o servicio PDF directo, pero **S2 sigue incompleto: `automatic_persisted_pdf=NOT_CLAIMED`**. Redirect más GET autenticado explícito **no demuestra emisión/persistencia automática del PDF al confirmar CU16**, exigida por CU17. No se modifica la fórmula ni la política para ocultar esa frontera.

El PDF retenido de T1 conserva SHA-256 `67d2501d3ca49948b8d047068293580863f0b4412a862ab57447547738193ab0` y **un objeto de página A4 vertical**; no se confunde con la respuesta binaria en memoria de la sonda. Según el nuevo intento comunicado por el padre, Chrome headless sobre el PDF local produjo otra vez un screenshot del visor uniformemente oscuro/en blanco y print-to-PDF de solo **1070 bytes**. Es una **ruta de visualización fallida**, no aceptación visual ni prueba de que el PDF fuente esté vacío. Firmas, cortes, legibilidad y superposición **no inspeccionados**; bytes y dimensiones tampoco prueban esos aspectos. Esta unidad no ejecutó renders ni modificó el PDF; T1 sigue pending.

También sigue pendiente la columna canónica Turno/Espacio y etiquetas extendidas S3, que la vista actual no incluye literalmente; esta sonda documenta el comportamiento actual, no lo declara conformidad visual integral. T3 sigue pending: ya existe prueba funcional independiente, pero falta aceptación visual independiente aplicable, disposición paterna y handoff operativo. No se declara módulo al100%, cierre CU16/CU17, entrega ni despliegue.

Aclaración posterior recibida del padre: tras el primer intento `file://`, una segunda ruta nueva sirvió el PDF retenido mediante un servidor PHP propio en loopback y Chrome headless con presupuesto de tiempo virtual de **8 segundos**. El comando terminó **exit0**, pero el screenshot fue nuevamente uniformemente oscuro/en blanco; el servidor propio quedó detenido. Esto confirma que el visor Chrome headless no es una ruta utilizable de aceptación visual aquí; **no demuestra que el PDF fuente esté vacío ni inspecciona firmas, cortes, legibilidad o superposición**. T1 permanece pendiente y **no se autoriza un tercer reintento automático**; las demás conclusiones no cambian.

## Log — aceptación visual posterior recibida

Evidencia comunicada por el padre, no reejecutada aquí: Poppler portátil 24.08.0, `pdftoppm -png -r 144`, desde ZIP temporal descargado SHA-256 `58a6f9ae269756231d2f9aa6cba39d75fec6deacaf3c4a50683383b5f3d5a527`, sin instalación ni mutación del proyecto. Advertencia `No display font for Symbol/ArialUnicode`; todas las páginas rasterizadas correctamente. El PDF retenido identificado arriba tiene una página A4 vertical; membrete, identificación, fechas, tabla, totales y ambas áreas de firma legibles. No se observan clipping, superposición, cortes rotos ni salida en blanco. **Layout T1 aceptado para este artefacto sintético**, superando la limitación del visor Chrome; no es aceptación S3 integral: faltan visiblemente `Turno / Espacio` y las etiquetas son `Cerrada`/`Regularizada`, no `Cerrada Válida`/`Regularizada por Dirección`. No se inventan datos. `automatic_persisted_pdf=NOT_CLAIMED` permanece; T3/disposición/handoff y límites de despliegue/022 viva siguen pendientes. Esta actualización solo documenta evidencia recibida: sin renders, pruebas, cambios de fuentes/artefactos/DB ni commit/push.

## Log — aceptación visual paterna del candidato vigente

Evidencia observada por el padre y recibida, no reejecutada aquí: PDF SHA-256 **`ca9cc9169df7992235a82ec2bbc8149400ae478ff6843a58d0669e33149a1690`**, **5734 bytes**. Poppler portátil **24.08.0**, ZIP SHA-256 `58a6f9ae269756231d2f9aa6cba39d75fec6deacaf3c4a50683383b5f3d5a527`, `pdftoppm -png -r 144`: emitió advertencias por fuentes de visualización Symbol/ArialUnicode ausentes, pero produjo **un PNG**. Se observa **una página A4 vertical**; membrete, identificación, fechas, tabla, etiquetas canónicas **`Cerrada Válida`** y **`Regularizada por Dirección`**, totales y ambas áreas de firma legibles. Sin clipping, superposición, cortes rotos ni salida en blanco. **Layout T1 y etiquetas S3 aceptados visualmente para este hash exacto**; no se transfiere la aceptación entre hashes.

**`Turno / Espacio` permanece ausente y explícitamente pendiente**, porque no existe relación histórica autoritativa; no se infieren datos ni joins. **`auto_pdf_redirect=PASS`**, sin PDF productivo persistido: el archivo retenido es exclusivamente diagnóstico. S2 conserva su PASS funcional acotado; S3 continúa parcial. La observación paterna no sustituye revisión independiente aplicable, disposición ni handoff S5/T3. M5 sigue OPEN/parcial, sin cierre CU16/CU17/BM-012/BM-030 ni despliegue inferido. Se preserva el historial anterior; esta unidad solo actualiza documentación, sin ejecutar pruebas, DB o render, ni cambiar fuentes/artefacto, commit o push.
