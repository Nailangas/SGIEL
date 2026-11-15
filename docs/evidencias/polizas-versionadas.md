# CU37: versiones del contrato de seguro (T5a)

Alcance S1–S2/S20 de [finalización funcional](../../odd/tasks/functional-completion.md): T5a API pública del modelo y DDL preparado; T5b integración UI. T5b agrega pantalla/rutas/controlador de actualización y renovación sobre este modelo; T5 no está completo y requiere verificación independiente. Se respeta el rol real de `/seguros`: SuperAdmin activo, no se agrega un requisito de ficha de Directora.

## Contrato del modelo

- `save(array $data, int $userId): int` y `list(): array` conservan campos, validaciones, auditoría y retorno existentes. Crear no escribe versiones ni exige la tabla020. No se cambia el contrato de sus consumidores ni se vuelve transaccional el alta en esta unidad.
- `revision(int $id): string` entrega una huella opaca de TODOS los campos actuales y los IDs de eventos de la póliza. `versions(int $id): array` consulta eventos ordenados por versión. Estas dos consultas nuevas requieren020; para presentar un formulario futuro, leer la revisión antes de leer los datos evita asociar datos viejos con una revisión nueva.
- `update(int $id, array $data, int $actor, string $expectedRevision): int` y `renew(...)` reciben los cinco campos del alta y devuelven el número de versión creado. Actor obligatorio, usuario existente/activo y rol SuperAdmin consultados dentro de la transacción con bloqueo MySQL. No confían en el controlador.
- Se bloquea la póliza con `FOR UPDATE` en MySQL. La huella debe coincidir con el estado bloqueado; también detecta cambios de estado hechos por cron. Una revisión obsoleta lanza `DomainException('La póliza cambió. Recargue e intente nuevamente.')`; T5b la traduce a HTTP409, sin redirect de éxito.
- Número e ID no cambian: `El número de póliza no puede cambiar.`. Compañía y cobertura pueden editarse; se reutiliza la validación del alta y, en las operaciones nuevas, se comprueban fechas de calendario reales. Datos incompletos/tipo inválido: `Datos de póliza incompletos o tipo inválido.`; fechas inválidas o desordenadas: `Rango de fechas de vigencia inválido.`.
- Renovar exige vencimiento estrictamente posterior al actual: `La renovación debe extender el vencimiento actual.`. Restablece estado `Vigente`; editar conserva estado actual del cron. No se exige continuidad sin intervalos ni se inventa exclusividad de cobertura, prohibición de solapamientos o cambio de número.
- Actor inválido: `UnexpectedValueException('Acceso denegado.')`; póliza inexistente: `OutOfBoundsException('Póliza no encontrada.')`. T5a no agregó respuestas HTTP; T5b las integra según se detalla debajo.

## Historia y procedencia

Cada cambio inserta UN evento con snapshot completo `anterior` y `posterior`, operación, secuencia por póliza, actor del cambio y `capturado_en` actual. El primer anterior se marca `Baseline`: es la fila existente observada AHORA, no la fecha original del contrato ni el autor de su creación. Los anteriores posteriores se marcan `Observado`; se capturan nuevamente de la fila real, no se supone que el cron no la haya modificado. Los eventos no reconstruyen cambios antiguos ni cada ejecución del cron.

Fila actual, evento y auditoría `Actualizar Poliza Seguro`/`Renovar Poliza Seguro` se confirman juntos o se revierten juntos. Auditoría enlaza `version` e `id_version`; no modifica el registro original del alta. Una edición sin diferencias igualmente registra la operación explícita y avanza la revisión.

020 agrega solo `poliza_seguro_version`, FK sin cascadas hacia póliza/actor, unicidad `(id_poliza, version)`, versión positiva y triggers anti-UPDATE/DELETE. Mantiene la unicidad existente del número. DDL preparado únicamente: NO aplicado a MySQL ni producción. Las FK y triggers se prueban mediante equivalentes SQLite sintéticos; esto NO acredita sintaxis, JSON ni bloqueo/concurrencia nativos MySQL.018/019 se conservan sin cambios.

## Evidencia del escritor

`php tests/insurance-policy-versions.php`: RED exit255 después de2 PASS por método público `revision()` ausente; GREEN exit0,32 PASS, sin diagnósticos stderr observados. Fixture SQLite en memoria, sin bootstrap, configuración privada, DB existente, correo, archivos temporales ni servidor. Las pruebas consultan las APIs públicas para fila/historia y observan tablas sintéticas completas/auditoría/secuencias para verificar efectos. Rechazos comparan clase y mensaje exactos y todo el estado, incluidos contadores. Inyección de fallos en UPDATE, evento y auditoría prueba rollback. Incluye actor no autorizado/inactivo/inexistente, identidad estable, fechas/coberturas, renovación igual/menor, revisión obsoleta, snapshots completos, historia inmutable y FK.

`php tests/insurance-alert-parameters.php`: exit0,16 PASS; inspeccionado antes de ejecutar, usa solo SQLite en memoria, sin correo ni lectura de DB real. Conserva límites/defaults de alertas y compatibilidad anterior. Alta/listado/auditoría originales también se prueban en la suite nueva.

Excepción de diferencial del consumidor `save`: se extrajo su validación existente sin cambiarla para reutilizarla en las operaciones nuevas; no hay comando diferencial exacto autorizado ni soporte en este runner. No se inventó un runner contra historia Git ni se afirma diferencial ejecutado. La prueba de preservación verifica fila y auditoría completas. Runtime independiente, HTTP/UI, aplicación020 y concurrencia nativa pendientes del padre. Sin correcciones posteriores al primer GREEN (0/2 consumidas); no reinicia presupuestos ajenos.

## Reconciliación comunicada por el padre

Spot del padre: `php tests/insurance-policy-versions.php` exit0,32 PASS; `php -l models/InsurancePolicy.php`, `php -l tests/insurance-policy-versions.php` y `git diff --check` exit0. No reejecutados en esta actualización documental.

Independiente `mwi5qkng-2l-1zmp`: inspección estática sin defectos confirmados, correspondencia estática entre schema.sql y migración020 confirmada; lints propios del modelo/test y diff acotado exit0. NO ejecutó runtime funcional ni preservación por el bloqueo de privacidad del preparador configurado. Los16 PASS de alertas siguen siendo exclusivamente del escritor. El comportamiento nativo del estado del cron, no solicitado en esta unidad, no quedó plenamente verificado; esa ausencia de prueba no se clasifica como bug.

Estado actual: T5a código consistente, awaiting_independent_runtime/native020;018/019/020 preparados y no aplicados a producción. En esa reconciliación UI/controlador/rutas seguían pendientes; su implementación posterior T5b se documenta debajo. Sin cierre de T5, commit ni reinicio de presupuesto T5a:0/2 permanece.

## T5b: integración UI candidata

Desde `/seguros`, «Actualizar / historial» y «Renovar» abren GET `/seguros/editar?id=…&accion=actualizar|renovar`. El formulario mantiene el número readonly, fechas originales incluso vencidas, CSRF real y revisión opaca del modelo. Renovar no inventa fechas: el operador indica el nuevo rango y vencimiento posterior. El historial muestra campos contractuales escapados antes/después, actor del cambio, captura y significado de Baseline; no muestra JSON crudo ni atribuye procedencia histórica desconocida.

POST `/seguros/editar` valida ID positivo hasta2147483647, acción cerrada, revisión hexadecimal64 y campos escalares. Guarda mediante update/renew existente, sin modificar modelo/esquema. Middleware real exige usuario activo y rol autorizado; modelo vuelve a validar SuperAdmin activo dentro de TX. Éxito303 a `/seguros`; solicitud incompleta400, CSRF403, inexistente404, obsoleta409, validación422. Fallo inesperado503 con mensaje genérico, nunca SQL/stack. Alta existente y mensajes permanecen intactos. No cambia exclusividad de coberturas ni política del cron.

RED `php tests/insurance-policy-http.php` exit255: ruta GET pública ausente (`FAIL GET edit public route read-only`). También detectó deprecación curl_close en PHP8.5 y referencia PDO retenida en teardown; una corrección de preparación retiró curl_close y liberó closures antes de cerrar PDO. GREEN inicial53 y final56 PASS exit0 sin diagnósticos PHP; se agregaron tres denegaciones de historial ya existente, no un fix de negocio. Presupuesto UI consumido conservadoramente1/2 por preparación; T5a0/2 intacto.

Runner nuevo copia exclusivamente rutas, modelo de póliza/usuario, middleware, controlador, vistas de seguro y router sintético enumerados; extrae declaraciones de helpers reales de bootstrap sin ejecutar imports. No copia directorios ni DB existentes, `.env`, configuración local, vendor o storage. Autenticación de sesión explícitamente sintética, Usuario/AuthMiddleware reales; no prueba login de producción. Router despacha las acciones de rutas reales; index se contrasta estáticamente, no se ejecuta en esta fixture. Layout no se copia: prueba fallback real de las vistas, no aceptación visual del layout integrado.

HTTP56 comprueba formularios/escape, fechas vencidas intactas, creación conservada, actualización/renovación con filas completas, versiones/auditoría/secuencias, historial preservado, rechazo409 y errores exactos sin efectos, rol/inactividad/CSRF/IDs/acción/campos inválidos y rollback de fallo de auditoría. Servidor stdout vacío y stderr solo transporte. Preservación nueva: `php tests/insurance-policy-versions.php` exit0,32 PASS; `php tests/insurance-alert-parameters.php` exit0,16 PASS; `php tests/http.php --annual-report-only` exit0,30 PASS. Sin suite amplia ni diferencial: consumidores existentes intactos, sin cambio de helpers/parsers compartidos.

Temporal del primer RED retenido por bloqueo Windows: `C:/Users/naila/AppData/Local/Temp/gpki92b9/gaxeuuEU/sgiel-insurance-f6677a29cf6e26bb/`; no limpieza posterior por el escritor. Ejecuciones GREEN retiraron sus propios temporales mediante finally. Pendientes: runtime independiente T5a/b, native020/concurrencia, index/login real y aceptación visual; sin commit ni cierre T5.

### Estado consolidado comunicado por el padre

Spot del padre: `php tests/insurance-policy-http.php` exit0,56 PASS, sin diagnósticos PHP. Independiente `mwi63a9i-2o-2v8t`: contraste estático consistente, sin hallazgos accionables; lints de controlador/modelo/dos vistas/router/test y diff check exit0. No ejecutó runtime funcional, native020 ni index/login reales. No se reejecutan esos comandos en esta unidad documental. Se distinguen de los resultados anteriores del escritor: HTTP56, modelo32, alertas16 y reportes enfocados30 PASS.

T5a/b tienen implementación candidata completa; aceptación bloqueada por runtime independiente/native020. S20 conserva ID/número y versiones con Baseline observado AHORA, sin autor/fecha histórica inventados. Recuperación de cuentas y demás prueba funcional de T5 siguen incompletas: no T5 done. UI1/2 consumido conservadoramente y T5a0/2 permanecen, sin reinicios. Según lo comunicado, escritor/padre no ejecutaron018/019/020 en producción; no se afirma contraste independiente de metadata productiva020.
