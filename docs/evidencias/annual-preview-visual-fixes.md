# T1 — diagnóstico acotado de reapertura

## Continuación «continua» — estado vigente

El detalle vigente de commits, acuses, pruebas frescas comunicadas por el padre, advertencias y parada obligatoria está en `docs/evidencias/review-slices-status.md`. El historial inferior es fechado por su posición y no describe el estado actual. Los cortes de fuente están comprometidos; permanecen sin commit los cuatro archivos urgentes originales y documentos de seguimiento/evidencia. `docs/GUION_VIDEO_DEFENSA.md` permanece intacto. No se realizaron pruebas en este cierre documental.


## T2 — bloqueo del modal generado

El modal global se inserta fuera de `#sgiel-m12-root`; sus colores inline no recibían las reglas oscuras de la vista. Se usan clases propias y reglas para ambos selectores oscuros, sin modificar la hoja A4 aprobada. RED `php tests/annual-preview-visual-contract.php`: exit 1, 5/6; `node tests/annual-preview-visual-browser.cjs`: exit 1, modal abierto sin clases esperadas. GREEN: contrato exit 0, 6/6; navegador exit 0, 12 combinaciones y 4 aperturas de modal, ambos selectores y roles, texto principal `rgb(248, 250, 252)`, ayuda `rgb(203, 213, 225)`, fondo `rgb(51, 65, 85)`. Hoja aprobada blanca y texto `rgb(17, 24, 39)` preservados. Capturas generadas en temporal y eliminadas por la prueba, no inspeccionadas.

Ejecutable existente usado: `C:\laragon\www\SGIEL\storage\playwright-browsers\chromium-1254\chrome-win64\chrome.exe`; el verificador puede pasar esa ruta mediante `SGIEL_BROWSER_EXECUTABLE`, o usar la resolución relativa al repositorio. `php tests/role-preview-ui.php`: exit 0, 20/20; `php tests/urgent-defense-http.php`: exit 0, 31/31; `php -l views/reports/annual.php`, `php -l tests/annual-preview-visual-contract.php`, `php -l tests/fixtures/annual-preview-visual.php`: exit 0. No se repitió la barrida T2public ni se accedió a datos productivos. Esta comprobación no demuestra cobertura integral S2.


## Seguimiento S1 — diagnóstico accionable

En SQLite aislado se distingue la tabla `annual_report_reopenings` ausente mediante metadatos de la conexión inyectada; se solicita a administración revisar y desplegar la migración 032, sin ejecutarla. Otros fallos mantienen el mensaje genérico y rollback. Se preserva historial y auditoría. El formulario usa el ID real `id_memoria`, CSRF y `motivo`; el controlador conserva el motivo explícito y asigna `Reapertura solicitada por Dirección` si está vacío, guardándolo en historial y auditoría. La comprobación del formulario es inspección estática, no navegación de navegador.

La prueba de compatibilidad pasa 9 comprobaciones: motivo explícito y por defecto, ID, auditoría, rollback y diagnóstico, y agregados sintéticos de 2026 (44, 61.0, 4, 3). RED `php tests/annual-report-reopening-compatibility.php`: exit 1, `actionable missing history diagnostic`; GREEN final: exit 0, 9 checks. En corrección intermedia el contrato núcleo falló por clase de excepción no reconocida; al mantener compatibilidad con PDOException pasó 31/31. Guardado 55/55 y descarte 46/46; los cuatro PHP autorizados superan `php -l`.

El incidente real sigue sin causa confirmada; una migración ausente es solo candidata y su despliegue queda pendiente de administración. No se verificaron datos reales, regeneración ni navegación HTTP; no se repitió la barrida T2public. No se afirma S1 completo.


No se accedió a MySQL ni a datos productivos. La excepción concreta del incidente reportado no está disponible; por tanto su causa real no está demostrada. `AnnualReportController::reopen` captura cualquier `Throwable` con el mismo mensaje, sin conservar aquí el detalle. No se atribuye el incidente a una columna ni a la migración sin evidencia del entorno afectado.

Reproducción sintética SQLite: sin `annual_report_reopenings`, la consulta `SELECT COALESCE(MAX(version), 0) FROM annual_report_reopenings WHERE year = ?` falla con `SQLSTATE[HY000]: General error: 1 no such table: annual_report_reopenings`. Se conserva el registro aprobado, no se inserta auditoría y se revierte la transacción. La migración preparada `database/migrations/032_annual_report_reopenings.sql` define historial y triggers; no fue aplicada. Si un operador autorizado confirma que falta, debe revisar el estado y el procedimiento seguro de migraciones, sin omitir historial ni ejecutar DDL como parte de este diagnóstico. La vista ya oculta el botón cuando la consulta de historial falla.

La prueba sintética también confirma éxito sin columna `motivo_reapertura`: estado editable, instantánea anterior y motivo en historial y auditoría para el ID 7. No reproduce un defecto de columna opcional; no se cambió el modelo sobre esa hipótesis.

Comandos observados (salida mostrada completa; stderr vacío salvo el fallo indicado):

- `php tests/annual-report-reopening-core-contract.php`: exit 0, stdout `OK: 31 checks; synthetic SQLite core.`
- `php tests/annual-report-save-draft.php`: exit 0, stdout `OK 55 assertions; isolated CU53 public interfaces.`
- `php tests/annual-report-discard.php`: exit 0, stdout `OK: 46 checks; isolated CU54 public controller/model.`
- `php tests/annual-report-reopening-compatibility.php`: primer intento exit 1, stderr `PDOException: SQLSTATE[HY000]: General error: 1 no such column: u.username` por columna faltante del fixture; corregido el fixture. Segundo intento exit 0, stdout `Missing history diagnostic: SQLSTATE[HY000]: General error: 1 no such table: annual_report_reopenings` y `OK: 5 checks; synthetic optional reason column and missing history.`
- `php -l tests/annual-report-reopening-compatibility.php`: exit 0, stdout `No syntax errors detected in tests/annual-report-reopening-compatibility.php`.

No hay RED de comportamiento del producto: la compatibilidad opcional pasó sin cambio de producto y la ausencia de historial ya se rechaza. Quedan sin verificar la excepción real, la navegación HTTP de este incidente y la regeneración con métricas sintéticas 2026; no se afirma corrección ni aprobación. Los cuatro casos HTTP anteriores no se reintentaron.

## Seguimiento — diagnóstico de sesión

La extracción de `HEAD:tests/role-preview-session.php` a un directorio temporal, cambiando solo las rutas raíz, reprodujo exit 255 tras 3 PASS con `FAIL unsafe routes denied`. La política vigente permite GET `/infantes`, y `tests/urgent-defense-http.php` comprueba datos redactados y denegación de escrituras médicas. Se corrigió la expectativa obsoleta sin modificar guardas: la prueba de sesión pasa 32 comprobaciones, incluida denegación de escritura. Las suites HTTP (31/31), UI (20/20) y asistencia (3 PASS) pasaron. El encabezado usa `real_role` y `preview_role` producidos por `RolePreview::effectiveUser`; falta comprobar su geometría en navegador real.

Se buscaron `chrome.exe`, `chrome-headless-shell.exe` y `chromium.exe` bajo `storage`, sin resultados. No se repitió la invocación fallida de navegador sin una resolución concreta. Siguen pendientes la comprobación de métricas sintéticas, el mensaje específico al faltar historial, estados y temas visuales, y el navegador. No se atribuye el incidente real al historial faltante.

## T2–T3 — fixture real, avance parcial

El fixture aislado renderiza `annual.php` y encabezado reales con datos sintéticos; Chromium ejecutó 12 combinaciones de tema, estado y rol. Los controles, incluso select y cápsula, miden 38px y alcanzan como máximo 1326.8125px. Se verificaron muestras de paleta, aviso y papel; no se comprobaron todos los componentes ni el modal de vista previa, y las capturas temporales no fueron inspeccionadas. El fixture no consulta base productiva. Se sustituyeron selectores CSS por clases, pero quedan variantes sin auditar, por lo que T2/T3 siguen parciales.

RED `node tests/annual-preview-visual-browser.cjs`: exit 1, `light/draft/false`, `main:null`, `help:null`, `badge:null`. GREEN: exit 0, 12 PASS. Contrato estructural 5/5; sesión 32 PASS; UI 20/20; asistencia 3 PASS; HTTP 31/31; tres `php -l` exit 0. No se afirma cobertura exhaustiva ni aprobación.

## T2–T3 — seguimiento de cápsula y navegador

Se encontró `storage/playwright-browsers/chromium-1254/chrome-win64/chrome.exe` y se configuró la prueba para usar ese ejecutable existente. `node tests/annual-preview-visual-browser.cjs`: exit 0, dos casos (claro y `body.dark-mode`), fixture sintético y encabezado real; los cuatro enlaces/botones medidos dan 38px, borde derecho 1326.8125px, hoja y texto blanco/negro, selector Auxiliar y aviso oscuro esperado. Las capturas temporales fueron eliminadas por la prueba y no fueron inspeccionadas. No se midieron el select ni la cápsula, no se probó `[data-theme=dark]`, ni se renderizaron los estados reales borrador/aprobado: no es validación visual integral.

El encabezado ya contenía selector y formulario CSRF independiente de regreso; se ajustó su altura y botón compacto. RED estructural 4/5 por ausencia de reglas de tamaño select/regreso; GREEN 5/5. La sustitución de selectores CSS basados en atributos inline por clases anuales no se completó; sigue pendiente revisar todas las variantes y contrastes. T2 y T3 siguen parciales.

Verificaciones adicionales: sesión 32 PASS, UI 20/20, asistencia 3 PASS, HTTP 31/31; los cuatro `php -l` solicitados pasan. Sin instalaciones ni base productiva.

## T2–T3 — avance parcial

Se agregaron reglas de contraste y hoja blanca, y altura y margen del encabezado. El controlador existente ya redirige ambos cambios a `/`, comprueba CSRF y elegibilidad, conserva la identidad y usa middleware con lista explícita; no se reescribió. RED estructural inicial: 0/4; GREEN estructural: 4/4. No sustituye pruebas de estilos computados.

`php tests/role-preview-session.php` terminó con exit 255 tras 3 PASS: `FAIL unsafe routes denied` en línea 38; la expectativa incluye `/infantes` 403, mientras middleware permite GET y la suite HTTP vigente verifica acceso restringido/redactado. No se cambió la autorización ni se debilitó la prueba. `php tests/role-preview-ui.php`: exit 0, 20/20; `php tests/role-preview-attendance-flow.php`: exit 0, 3 PASS; `php tests/urgent-defense-http.php`: exit 0, 31/31. `php tests/annual-preview-visual-contract.php`: exit 0, 4/4. `node tests/annual-preview-visual-browser.cjs`: exit 1, Playwright no encuentra `chromium_headless_shell-1254`; no se instaló. Sin observación visual, geometría ni capturas verificadas. Los siete `php -l` solicitados terminaron exit 0. La prueba estructural y el fixture sintético no cubren todas las variantes anuales, selectores de tema ni el flujo real de inicio; quedan pendientes antes de afirmar S2/S3 completos.
