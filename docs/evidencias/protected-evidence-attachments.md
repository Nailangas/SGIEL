# Evidencia de planificación: adjuntos protegidos

## Actualización local de migraciones

El reporte humano externo indica aplicación local de 041–046; la auditoría posterior de metadatos del responsable pasó con operador. Solo se cierra ese prerrequisito local, incluidos 041–044; las afirmaciones inferiores de migraciones sin aplicar describen cortes anteriores, no el estado local actual. No acredita aceptación completa, despliegue ni aprobación nativa. Respaldo, límites y fallos previos: [preflight local](local-migration-preflight.md). 025 y 039 no se verificaron en este alcance.

Estado: T1/T2 implementados y verificados localmente; T3 parcial y T4 parcial por cobertura independiente. Verificación y entrega bloqueadas; migraciones sin aplicar en DB real y sin despliegue verificado. Sin envío a IA.

La nueva política administrativa está aplicada a informes y la guarda de evidencia está alineada. La integración PDF no demuestra paridad clínica; S1 de paridad no está completo. La evidencia y sus límites figuran en `docs/evidencias/admin-role-parity.md`.

## Punto de control actual

PDF actual 28 PASS e independiente 28 PASS (job parent 113); anteriormente PDF 25, HTML 29, modelo 44 y paridad 27, exit 0. Comparación legacy actual 28 completada por writer e independiente. No hay certificado visual ni migraciones 041–044 aplicadas en DB real.

Para subida/selección de modelo y HTTP, la cobertura independiente quedó parcialmente montada; HTTP directo no disponible y sin reintento. MySQL job 109: directo y política GREEN, limpieza posterior, tras corregir el bug real del token vinculado a época. Las secciones históricas inferiores no sustituyen estos resultados actuales.

ASSESS nativo fue unassessable por declaración explícita de untracked; INSPECT exclude ready no inició por candidato incompleto que mezclaba clínica y omitía untracked. La revisión vinculada 4e6a91 mantiene STATUS correction_required, scope_changed y acción recover manual. El forecast más reciente permite binding de la selección untracked prevista, pero no se presentó selección, no existe autoridad de mutación ni se ejecutó recuperación; no hay nuevo resultado de revisión. Presupuesto original 125 líneas cambiadas, corrección lógica 63 restantes.

## Inspección acotada

- `database/schema.sql:528`: `poliza_seguro.id_poliza` es `int NOT NULL AUTO_INCREMENT`. `models/InsurancePolicy.php` devuelve el ID al insertar; el controlador lista pólizas y guarda/actualiza mediante el modelo. `views/insurance/index.php` utiliza el ID por fila y el formulario de alta. El catálogo orientativo ya presente en la vista es trabajo previo, no parte de adjuntos.
- `database/schema.sql:438`: `memoria_anual_ia.id_memoria` es `int NOT NULL AUTO_INCREMENT`. `AnnualReportController::show` resuelve documento por año, plantilla y mes usando `AnnualReportAI::getDocument`; el modelo también dispone de `getDocumentById`. Un informe aún no guardado puede no tener ID: no inventar uno para adjuntar.
- `config/routes.php:66` y `:79`: rutas de memoria y seguros asignadas a `SuperAdmin`; `InsuranceController` valida CSRF en cambios. La futura autorización debe comprobar también el registro de origen y acceso a cada archivo, no solo ocultar enlaces.
- `index.php:38` sirve algunos assets explícitos; eso no prueba que Apache u otro servidor no sirva directamente una ruta existente. `storage/.htaccess` contiene `Require all denied`, dependiente de configuración Apache y no aplicable por sí solo al servidor PHP integrado. No está verificada una ubicación de archivo protegida en despliegue.
- Última migración observada: `database/migrations/040_espacio_horarios.sql`; candidata siguiente `database/migrations/041_protected_evidence_attachments.sql`, sujeta a reconfirmar disponibilidad. No consultar ni aplicar en DB de producción.

## Primera unidad: almacenamiento en base de datos

Se eligió BLOB en la base de datos: no se crean archivos ni rutas públicas en disco. Esto aumenta el tamaño de la base, copias y restauraciones; comprobar límites de paquetes y recursos del servidor antes del despliegue. Cada archivo se limita a 5 MiB y a 10 por póliza. El modelo bloquea la fila padre en MySQL y usa BEGIN IMMEDIATE en SQLite; rechaza transacciones anidadas. La concurrencia MySQL requiere prueba aislada y no se garantiza sin ella. La migración 041 está preparada, no aplicada. No se ha probado MySQL.

El modelo valida MIME mediante finfo, firmas y dimensiones de imágenes, no malware. La subida comprueba errores, campos escalares e `is_uploaded_file`; el modelo solo recibe bytes. La descarga vuelve a autorizar actor y póliza y usa Content-Disposition attachment y X-Content-Type-Options nosniff. No enviar adjuntos a IA.

Superficies identificadas durante la planificación original:

- `database/migrations/041_protected_evidence_attachments.sql`: migración nueva, tras reconfirmar numeración.
- `database/schema.sql`: reflejar esquema nuevo si se sigue la convención existente; tipos de claves padre INT compatibles.
- `models/ProtectedEvidence.php`: metadatos, asociación a padre confirmado y gestión coherente de persistencia.
- `controllers/ProtectedEvidenceController.php`: autorización, validación y respuestas protegidas.
- `config/routes.php`, `index.php`: rutas y despacho autenticados; preservar cambios anteriores.
- `tests/protected-evidence.php`, `tests/protected-evidence-http.php`, `tests/fixtures/protected-evidence-router.php`: pruebas aisladas de rechazo, autorización, acceso directo y efectos; runners exactos pendientes de autorización.
- `storage/.htaccess`: únicamente si una configuración Apache comprobada lo requiere; nunca considerarlo solución portable suficiente. Puede necesitarse configuración del servidor fuera de estas superficies; informar antes de proceder.

T2 integraría `controllers/InsuranceController.php` y `views/insurance/index.php`; T3 `controllers/AnnualReportController.php`, `models/AnnualReportAI.php` y `views/reports/annual.php`. Estas rutas son candidatas posteriores, no permiso actual. Preservar los cambios preexistentes de rutas, despacho, navegación, guía de seguros y trabajo T3 de presencia.

## Fase HTTP RED

El arnés `tests/protected-evidence-http.php` usa servidor PHP loopback y SQLite sintético fuera del árbol; consulta `config/routes.php` y ejecuta `AuthMiddleware` real con sesión sintética. Su despachador es un fixture, no `index.php` ni bootstrap de producción: no demuestra el cableado real. RED inicial: ruta ausente 404. Tras implementar T2, el arnés pasa subida multipart, descarga y rechazos sintéticos; quedan pendientes pruebas de límite PHP, tabla ausente y despacho real. MySQL no está probado y la migración 041 sigue sin aplicar. T3 continúa pendiente.

## Evidencia adicional T2 (parcial)

HTTP sintético con `post_max_size=2K`: PDF pequeño aceptado y multipart superior rechazado con 413 sin cambios de filas, auditoría ni contadores. Sin tabla, listado, descarga y subida devuelven 503 genérico sin migración automática. Una traza PDO comprueba la proyección SQL de metadatos (incluye LENGTH, no bytes BLOB); la inspección estructural de `index.php` no ejecuta bootstrap ni despacho de producción. PHP puede registrar su advertencia de tamaño en el log del servidor; no se expone en la respuesta del fixture. El PDF se verifica por MIME y firma, no con un analizador completo ni antivirus. No se ha probado MySQL ni aplicado la migración; queda revisión independiente y validación real de despliegue.

## T3: fase de modelo preparada

La migración 042 está preparada, no aplicada. La selección usa ID de informe y último ID de reapertura de ese informe (cero inicial); una reapertura empieza vacía y conserva las referencias anteriores. Se validan tokens separados de informe y selección ordenada, se autoriza la póliza de origen y la auditoría se guarda en la misma transacción. Las pruebas SQLite comprueban conflictos secuenciales de tokens y rollback, no concurrencia real ni MySQL. Se prepararon rutas y una interfaz de selección; las pruebas HTTP sintéticas cubren listado, guardado, rechazos sin efectos y recuperación de selección ante 422/409. La reapertura en el fixture se simula mediante datos, no ejecuta el contrato real de aprobación. Sigue pendiente validación independiente y concurrencia MySQL; no hay anexo ni envío a IA y S2 no está completado.

## T3: primera fase HTTP directa

Se preparó la subida directa al informe persistido en borrador y la descarga protegida por informe y época; los metadatos indican que el archivo subido no está incluido. La selección de estos archivos, el anexo PDF y su uso por IA no están implementados. El fixture HTTP aislado comprueba PDF, PNG y JPG multipart, descarga exacta y rechazos de autorización, límites y época. Un conflicto muestra el nombre escapado y solicita volver a seleccionar el archivo; el navegador no puede restaurar la selección local. La validación del nombre precede al conflicto y solo admite letras, números, espacios, guion, guion bajo y punto: los metacaracteres HTML no alcanzan esa respuesta y se rechazan con 422 sin efectos. El despacho de producción solo se comprueba estructuralmente, no se ejecuta su bootstrap. No se aplicó migración ni se probó despliegue.

## T3: selección directa manual

Se preparó una selección independiente para archivos directos, inicialmente vacía, con tokens separados de los de póliza y recuperación explícita ante conflictos. Los archivos PDF seleccionados son documentos para un futuro inventario de anexo, sin concatenación de bytes; el PDF actual no incorpora estos archivos ni se envían a IA. Las pruebas HTTP usan fixture SQLite y el despacho de producción se inspecciona estructuralmente. La migración 044 está preparada, no aplicada; el anexo, la verificación independiente y la concurrencia MySQL siguen pendientes.

## Corrección de token de época

El job MySQL 108 reprodujo una subida obsoleta aceptada con la misma fila de informe tras reapertura: el token anterior solo reflejaba la fila, aunque cambió la época. El token de evidencia ahora vincula dominio, ID, época y snapshot existente, sin modificar el contrato global de reapertura ni aceptar tokens anteriores. SQLite reproduce y verifica el rechazo sin efectos; MySQL posterior y revisión nativa quedan pendientes. La propiedad transaccional del contexto sigue siendo un aviso pendiente, sin nueva guarda.

## T3: servicio de anexo aislado

El servicio genera HTML desde referencias seleccionadas y autorizadas, con épocas históricas y presupuesto de 4 millones de píxeles por imagen y 12 millones en total; si se excede, conserva el elemento con aviso. PDF solo figura en inventario, no se fusiona ni se analiza como malware. SQLite sintético comprueba casos actuales e históricos; no demuestra concurrencia MySQL ni renderizado Dompdf. No hay integración al PDF existente y T3 permanece pendiente.

## T3: integración PDF local

Los PDF actual aprobado e histórico usan el anexo autorizado y la época correspondiente; sin selección se conserva la ruta anterior. SQLite sintético y middleware real verifican PDF Dompdf, texto, objetos de imagen PNG/JPEG, inventario PDF, límite de imagen y 503 genérico ante tabla ausente. La inspección de objetos no certifica presentación visual; el fixture no ejecuta bootstrap de producción. Migraciones 041–044 no aplicadas, sin despliegue ni verificación en DB real. Revisión independiente y evaluación nativa pendientes.

## Pruebas y privacidad pendientes

Comprobar subida PDF/JPG/PNG válida, límites y contenido real, rechazo sin cambios de datos ni contadores, CSRF, usuarios no autorizados, IDs inexistentes o ajenos, nombres inseguros, descarga protegida y URLs directas; usar datos sintéticos y almacenamiento temporal fuera del árbol. Verificar además selección explícita y reutilización sin enviar adjuntos a IA. El consentimiento para publicar externamente o utilizar fotografías de menores no se infiere de la selección. Otros registros solo después de comprobar que existen; no crear módulos para alojar archivos.
