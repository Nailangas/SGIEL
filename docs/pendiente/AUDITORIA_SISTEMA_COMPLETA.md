# Auditoría Cruzada Completa del Sistema — S.G.I.E.L.

> **Fase:** 4 — Pendiente & Auditoría  
> **Alcance Auditado:** Fases 0 a 3 (`Nota de presentación.md`, `Casos de Uso Extendidos.md`, `Aspectos técnicos modelo dominio.md`, `DSS.md`, `Contratos.md`, `Casos de Uso Reales.md`, `DSD.md`) frente a [`database/schema.sql`](../../database/schema.sql), migraciones `001`–`048`, [`config/routes.php`](../../config/routes.php) y [`controllers/`](../../controllers/).

---

## 1. Métricas de Cobertura y Trazabilidad

| Dimensión Auditada | Total Esperado | Total Verificado | Cobertura |
| :--- | :---: | :---: | :---: |
| **Casos de Uso en Requisitos (`CU-01`..`CU-56`)** | 56 | 56 | **100%** |
| **Casos de Uso en Análisis (`DSS.md` + `Contratos.md`)** | 56 | 56 | **100%** |
| **Casos de Uso en Diseño (`Casos de Uso Reales.md` + `DSD.md`)** | 56 | 56 | **100%** |
| **Coincidencia exacta de firmas (`DSS` ↔ `Contratos` ↔ `DSD`)** | 58 operaciones | 58 operaciones | **100%** |
| **Entidades SQL documentadas (`schema.sql` + `037`..`048`)** | 47 tablas + 1 vista | 47 tablas + 1 vista | **100%** |

> *Nota:* Dos casos de uso compuestos (`CU-03` y `CU-30`) desagregan 2 operaciones canónicas cada uno (`solicitarRecuperacionPassword` / `restablecerPasswordConOtp` en `CU-03`; `registrarAsistenciaSala` / `registrarRetiroAnticipado` en `CU-30`), totalizando 58 contratos y 58 DSDs trazados 1:1.

---

## 2. Hallazgos de Auditoría Cruzada y Gaps Detectados

### 2.1. Relación entre `database/schema.sql` y Migraciones `037`–`048` (Prioridad: Media)
- **Observación:** `database/schema.sql` contiene las tablas base y migraciones hasta `033`/`041`–`046` y finaliza con el bloque `022` (`liquidacion_jornada`), el cual es verificado byte a byte por [`tests/liquidation-module-acceptance.php`](../../tests/liquidation-module-acceptance.php) (`str_ends_with`). Las tablas y columnas de las migraciones `037`, `039`, `040`, `047` y `048` (`fichaje_verificacion_token`, `parametro_operativo_extra`, `asignacion_habitual_sala`, `schema_migrations`, `liquidacion.ajuste_monto`/`ajuste_concepto`, `espacio_formativo.dias_semana`/`horario_inicio`/`horario_fin`/`duracion_horas`, `insurance_incident.created_at`/`updated_at` e índices compuestos) se aplican de forma incremental.
- **Impacto:** No debe modificarse el final de `database/schema.sql` sin actualizar el contrato de prueba; en despliegues limpios debe importarse `schema.sql` seguido de las migraciones incrementales correspondientes.

### 2.2. Atributos / Estados Preparados en SQL con Alcance Diferido (Prioridad: Media)
1. **Deep links JWT en `auxiliar_sala` (Implementado en capa de servicio):** Las columnas `token_deeplink_jwt` y `expiracion_jwt` cuentan ahora con [`services/AuxiliaryDeepLinkService.php`](../../services/AuxiliaryDeepLinkService.php) (`issue`, `verifyAndResolve`, `revoke` con firma `HS256`, TTL configurable y verificación contra BD); el flujo web operativo de CU-10/CU-13 continúa usando sesión web y PIN temporal en `/fichaje`.
2. **Cola asíncrona en `memoria_anual_ia` (Implementado):** El estado `'En Cola Asincrona'` cuenta ahora con [`AnnualReportAI::enqueueAsyncGeneration`](../../models/AnnualReportAI.php), [`AnnualReportAI::processAsyncQueue`](../../models/AnnualReportAI.php), soporte opcional `modo_asincrono=1` en [`AnnualReportController::generate`](../../controllers/AnnualReportController.php) y drenado automático en [`CronAutomations::processAnnualReportQueue`](../../models/CronAutomations.php), manteniendo la ejecución síncrona con fallback determinístico como comportamiento por defecto.
3. **Columnas de compatibilidad heredadas:** `alergia_infante` conserva `menu_sustituto_obligatorio`/`gravedad` junto a `menu_sustituto_indicado`/`severidad`; `apto_fisico` conserva `resultado`/`medico_firmante` (proyectados por la vista `certificado_apto_fisico`); `vacuna_infante` conserva `vacuna`/`efector`/`estado`.

### 2.3. Rutas Auxiliares y Funcionales Adicionales en `config/routes.php` (Prioridad: Baja)
- Existen rutas de soporte probatorio en M10/M12 (`/seguros/adjuntos`, `/seguros/incidencias`, `/redactor-asistente/evidencias`, `/redactor-asistente/incidencias`, `/redactor-asistente/reabrir`, `/vista-rol`) que operan como extensiones documentadas dentro de `CU-37`, `CU-42`, `CU-43`, `CU-44` y `CU-53`.
- Asimismo, las rutas de **Pagos de Liquidaciones** (`/liquidacion/pagos`, `/liquidacion/pagos/registrar`, `/liquidacion/pagos/anular` con tablas `liquidation_payment` y `liquidation_payment_cancellation`, reservadas al rol nativo `SuperAdmin`) operan como extensión financiera de `CU-16`/`CU-17`, y el **Consultor Asistente** (`/consultor`) como extensión de consulta operativa en M12.

---

## 3. Deuda Técnica y Pendientes Priorizados

| Prioridad | Ítem | Descripción y Referencia |
| :---: | :--- | :--- |
| **Alta** | Cierre de auditoría UX S8/T12 y revisión PDF | Validación visual de los 5 PDFs principales con Dompdf (`receipt`, `kitchen`, `personnel`, `audit`, `annual`) verificada página por página (`2026-12-31`, `urgent-defense-pdfs.php` `20/20 PASS`) y flujo interactivo `/liquidacion/pagos` (registro + anulación + responsive `1366px`/`390px`) verificado en Chromium aislado junto con `e2e-browser-walkthrough.cjs` (`18 rutas + Dark Mode`). Queda únicamente la validación operativa humana final sobre instancia Apache/MySQL viva (ver [`evidencias/ux-current-checkpoint.md`](../evidencias/ux-current-checkpoint.md)). |
| **Resuelto** | SMTP institucional y cron en este equipo | Envío SMTP real verificado vía `smtp.gmail.com` (`2026-12-16`). Tarea `\SGIEL-Cron-Nocturno` (`bin/cron.php`) **Habilitada y Listo** en este host (última ejecución `16/12/2026 00:15:01`, resultado `0`); **solo requiere reprogramación si se migra a otro servidor o hosting** (ver [`cron-windows.md`](../cron-windows.md)). |
| **Resuelto** | MySQL nativo (`sgiel_app` + `049`/`050`) y `pdftotext` | Usuario dedicado `sgiel_app@127.0.0.1` configurado en `config/local.php`; tablas `049` y `050` presentes y registradas en `schema_migrations`; pruebas PDF (`28/28`, `10/10`, `44/44`) verificadas con `pdftotext.exe` de Laragon. |
| **Resuelto** | Análisis estático PHPStan Nivel 5 | Ejecución verificada el 2026-12-16 (`composer analyse`) incluyendo `models/`, `controllers/`, `services/`, `middleware/` y `lib/`: **`[OK] No errors`** (exit 0). |
| **Resuelto** | Suite unitaria PHPUnit 11.5.58 | Ejecución verificada el 2026-12-16 (`phpunit --no-coverage`): **`OK (22 tests, 144 assertions)`**. |
| **Resuelto** | Endurecimiento Kiosco, vistas de error y desacoplamiento JS/CSS | Corregidos token mágico inicial de 24 bytes y validación de host en Kiosco, CSRF en formularios de Kiosco, retiro de `/prototipo` público, creación de `views/errors/404.php` y `500.php`, y extracción de JS/CSS inline de pantallas principales a `public/`. |
| **Resuelto** | Evolución Fase 2 M12 | Dictado por voz `es-AR` (`public/annual-report-ui.js` / `views/reports/annual.php`), galería semanal EXIF (Semanas 1–5) y adaptador multi-proveedor IA ([`services/AiProviderAdapter.php`](../../services/AiProviderAdapter.php) integrado en [`AnnualReportAI`](../../models/AnnualReportAI.php), verificado en `AiProviderAdapterTest` `4/4 PASS`). |

---

## 4. Plan de Trabajo para Cierre Total (Módulo por Módulo)

- [x] **Fase 0 — Entorno y base local:** usuario MySQL `sgiel_app` en `config/local.php`, migraciones `049`/`050` registradas en `schema_migrations`, `pdftotext` verificado y árbol Git limpio en `feat/simulacion-integral`.
- [x] **M1 (Acceso, RBAC, Parámetros y Auditoría):** recuperación real por SMTP verificada (`smtp.gmail.com` confirmado en bandeja el 2026-12-16), `/auditoria/pdf` limitado a `300` registros y probado en vivo (`200 OK`, `%PDF-`), y `password-recovery-http.php` (`155/155 PASS`).
- [x] **M2 (Personal Voluntario):** rutas `/personal`, `/personal/alta`, `/personal/editar`, `/personal/baja`, `/personal/pin`, `/personal/restablecer-cuenta` y `/personal/exportar-pdf` verificadas en vivo (`200 OK`, desktop/móvil, `pdftotext` limpio) y `personnel-account-lifecycle-acceptance.php` (`24/24 PASS`).
- [x] **M3 (Disponibilidad, Ausencias y Custodia):** rutas `/ausencias/revision`, `/asignaciones`, y `/disponibilidad` + `/ausencias` (vía `/vista-rol` con `Directora` vinculada a `auxiliar_sala`, corregido en `AuxiliaryAvailability` y `NoticeOfAbsence`) verificadas en vivo (`200 OK`, desktop/móvil, `0` errores JS).
- [x] **M4 (Terminal de Fichaje y Jornadas):** `/terminal`, `/jornadas/inconclusas` (`200 OK`, desktop/móvil, `0` errores JS), `/fichaje` sin terminal (`403` limpio), y suites `kiosk-email-verification` (`13/13`), `kiosk-temporary-pin` (`41/41`), `ui01-markup` (`50/50`), `cron-mvp-acceptance` (`38/38`) y `jornada-regularization-contract` (`86/86`) en verde.
- [x] **M5 (Liquidación, Recibo PDF y Pagos):** `/liquidacion`, `/liquidacion/recibo?id=45` (`200 OK`), `/liquidacion/recibo?id=45&pdf=1` (`200 OK`, `%PDF-`), `/liquidacion/pagos` (`403` esperado para `Directora`), `pdf01-receipt.php` (`10/10 PASS`) y `liquidation-payment-routing.php` (`PASS`). *(Prueba interactiva de `/liquidacion/pagos` con `SuperAdmin` `naila.lesiw` disponible en sesión propia).*
- [x] **M6 (Tutores, Infantes, Espacios y Calendario):** definición física confirmada (`Sala 1–6` y `Huerta`), rutas `/tutores/alta`, `/infantes`, `/salas` y `/calendario-infantil` verificadas en vivo (`200 OK`, sin desbordamiento ni errores JS) y contratos aislados M6 en verde.
- [x] **M7 (Espera FIFO, Matrículas y Asistencia):** `/infantes/espera` y `/asistencia` verificados en vivo en escritorio y móvil (`390px`, `200 OK`, `overflow=false`, `0` errores JS) junto con `urgent-defense-ui` (`38/38`), `infant-batch-navigation` y `attendance-departure-browser` en verde.
- [x] **M8 (Expediente Clínico 3FN):** corregido alias de rol `Auxiliar de Sala` ↔ `Personal Pedagogico` en `AuthMiddleware`, `PreventiveHealthController` y `AttendanceController`; verificado en vivo aislamiento Ley N° 25.326 (`403` en `POST /infantes/medica/basica` para auxiliar, `200` en `/salud-preventiva` y `/infantes/observaciones`, `200` en `/infantes/medica` para directora).
- [x] **M9 (Comedor):** `/comedor` (`200 OK`) y `/comedor/pdf` (`200 OK`, `%PDF-`, 8807 bytes) verificados en vivo y suites de comedor/PDF en verde.
- [x] **M10 (Seguros, Adjuntos e Incidencias):** `/seguros` (escritorio y móvil `390px`), `/seguros/incidencias?id=1` y contratos de adjuntos/pólizas verificados en verde sin errores JS.
- [x] **M11 (Alertas Preventivas y WhatsApp):** `/alertas` (`200 OK`) y ejecución directa de `php bin/cron.php` sobre la base local verificada con salida limpia (`exit 0`).
- [x] **M12 (Dashboards, Redactor Asistente y Consultor):** `/redactor-asistente` (`200 OK`) y `POST /consultor-asistente/consultar` con Ollama activo (`llama3.1:8b`, `200 OK`) verificados en vivo, junto con `annual-preview-visual` y `annual-report-pdf` en verde.
- [x] **Cierre Global:** cadena completa `001`–`050` + backup/restore (`mysql-full-chain-restore`) y `mysql-fresh-install` en verde (`CLEANUP=yes`); batería completa `composer analyse` / PHPStan (`0` errores), PHPUnit (`22 tests, 144 assertions`), `php tests/run-all.php --level=all` (`49/49 PASS`), `test:e2e-browser` (`18 rutas + Dark Mode`) y `test:browser` en verde sobre `main`.
