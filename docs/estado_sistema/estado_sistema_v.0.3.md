# Estado del Sistema — Versión 0.3 (`estado_sistema_v.0.3.md`)

> **Fase:** 5 — Estado del Sistema  
> **Fecha de Corte:** 2026-12-09  
> **Versión Anterior:** [`estado_sistema_v.0.2.md`](estado_sistema_v.0.2.md)  
> **Dataset Maestro de Pruebas:** [`database/datos_prueba_sgiel.txt`](../../database/datos_prueba_sgiel.txt)

---

## 1. Resumen Ejecutivo de la Versión `v.0.3`

En este corte **v.0.3** se consolidaron mejoras funcionales, de UI/UX (Modo Claro / Modo Oscuro), de rutas y de datos de prueba sobre el sistema productivo:

1. **Secretario Redactor IA (`/secretario-redactor`):**
   - Se corrigió el bloqueo `SQLSTATE[42000]: 1142` (`SELECT ... FOR UPDATE` sobre `rol`, `usuario` y `personal_voluntario` bajo la cuenta restringida de aplicación) en [`lib/ReportEvidenceContext.php`](../../lib/ReportEvidenceContext.php), [`models/AnnualReportAI.php`](../../models/AnnualReportAI.php) y [`controllers/AnnualReportController.php`](../../controllers/AnnualReportController.php).
   - Se incorporaron las rutas principales bajo `/secretario-redactor*` en [`config/routes.php`](../../config/routes.php) y [`views/layout/nav.php`](../../views/layout/nav.php) (manteniendo `/memoria-anual*` como alias compatible).
   - Se refinó [`views/reports/annual.php`](../../views/reports/annual.php) y [`views/reports/evidence.php`](../../views/reports/evidence.php) para paridad visual en modo claro y oscuro, reciclando clases `.sgiel-card`, `.alert` y variables CSS.
2. **Completitud Funcional en Módulos Operativos:**
   - **Incidencias de Seguros:** Gestión de estado (`Registrada`, `En Seguimiento`, `Resuelta`, `Cerrada`) en `/seguros/incidencias/estado` y refinamiento visual de [`views/insurance/incidents.php`](../../views/insurance/incidents.php), [`views/insurance/attachments.php`](../../views/insurance/attachments.php) y [`views/reports/incidents.php`](../../views/reports/incidents.php).
   - **Alertas (`/alertas/resolver-lote`):** Resolución en lote de alertas pendientes.
   - **Retiros Anticipados (`/asistencia`):** Consulta histórica filtrada por fecha (`?fecha_retiros=`).
   - **Lista de Espera FIFO (`/infantes/espera/vencer`):** Botón directo para procesar vencimientos y promover la cola.
   - **Jornadas Inconclusas (`/jornadas/inconclusas`):** Filtro por rango de fechas (`desde` / `hasta`).
3. **Dataset Maestro Unificado:**
   - Reemplazados los `.txt` anteriores por [`database/datos_prueba_sgiel.txt`](../../database/datos_prueba_sgiel.txt) y cargado en MySQL `sgiel` mediante [`bin/seed-f1-ghibli40.php`](../../bin/seed-f1-ghibli40.php) preservando `naila.lesiw`.

---

## 2. Resultados Verificados de Pruebas (2026-12-09)

| Suite / Herramienta | Resultado | Observaciones |
| :--- | :--- | :--- |
| **PHPStan Nivel 5** | **`[OK] No errors`** | `0` errores estáticos. |
| **PHPUnit 11.5.58** | **`22 / 22 PASS`** (`144` assertions) | Suite unitaria completa en verde. |
| **`tests/annual-report-*.php`** | **`11 / 11 PASS`** | Incluye `nivel1-contract`, `save-draft`, `discard`, `reopening-*` y `pdf`. |
| **`tests/annual-preview-visual-contract.php`** | **`6 / 6 PASS`** | Contraste claro/oscuro y papel A4 verificados. |
| **`tests/insurance-incident*.php` & `report-incident-selection*.php`** | **`4 / 4 PASS`** | Contratos de incidencias en verde. |
| **`tests/ghibli-*.php` & `seed-native-guards.php`** | **`4 / 4 PASS`** (`109` checks) | Manifiesto, importador y guardas nativas en verde. |
| **`tests/run-all.php`** | **`30 PASS / 0 FAIL`** (`30` total, `CLEANUP=yes`) | Suite unit + HTTP completa en verde (`59s`). |
