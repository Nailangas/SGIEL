# Plan de Pruebas y Evidencias de Verificación (QA) — S.G.I.E.L.
**Sistema de Gestión Integral "Esperanza de Luz"**  
**Cátedra:** Proyecto de Software / Trabajo Final de Grado (FCEQyN - UNaM)  
**Metodología:** Proceso Unificado (Unified Process - UP) &bull; Fase de Transición  
**Versión:** 2.0 (registro histórico; no certificación integral vigente)  
**Fecha de Emisión:** Noviembre 2026  

---

## 1. Alcance y Estrategia de Aseguramiento de Calidad (QA)

El presente artefacto documenta la estrategia, diseño, ejecución y evidencias de la batería de pruebas automatizadas del sistema **S.G.I.E.L.** bajo la metodología del Proceso Unificado (UP). La metodología vigente de la Pirámide de Testing y Modelo V se detalla en [`metodologia.md`](metodologia.md), y el inventario consolidado con métricas reales de `PHPUnit` + `Xdebug` consta en [`inventario.md`](inventario.md). El estado de defensa y límites operativos consta en el [diagnóstico urgente](../evidencias/urgent-defense-comparison.md).

### Niveles de Prueba Implementados

```mermaid
flowchart TD
    subgraph Niveles["Pirámide de Pruebas Automatizadas de SGIEL"]
        Unit["1. Pruebas Unitarias y de Dominio (Modelos puros, DNI, Cálculos de Raciones)"]
        Integ["2. Pruebas de Integración MySQL (Transacciones, Triggers, Concurrencia, Bloqueos CAS)"]
        Sec["3. Pruebas de Seguridad y Privacidad (CSRF, RBAC, Ley 25.326, Inmutabilidad de Auditoría)"]
        Accept["4. Pruebas de Aceptación por Rol y HTTP (Directora, Auxiliar, Kiosco, Dompdf, Cron)"]
    end
    Unit --> Integ --> Sec --> Accept
```

1. **Pruebas Unitarias de Dominio:** Aislamiento de lógica de negocio, validación de DNI argentino, validación de fechas de nacimiento, cálculo de presentismo y transformaciones de datos.
2. **Pruebas de Integración sobre MySQL 8.4:** Pruebas contra el motor relacional que comprueban `FOREIGN KEY`, `CHECK constraints`, transacciones atómicas `BEGIN...COMMIT/ROLLBACK` y **disparo de triggers**.
3. **Pruebas de Seguridad y Privacidad (Ley N° 25.326):**
   - Verificación del trigger `trg_log_auditoria_no_delete` que aborta cualquier intento de `DELETE` con `SQLSTATE 45000`.
   - Verificación de hash bcrypt en `personal_voluntario.pin_fichaje`.
   - Comprobación de que la vista de cocina (`views/kitchen/index.php`) no expone diagnósticos ni historias clínicas.
   - Validación de tokens CSRF y cabeceras de sesión `HttpOnly`.
4. **Pruebas de Aceptación por Rol:** Simulación de peticiones HTTP/CGI verificando respuestas `200 OK`, `303 Redirect` o `403 Forbidden` según los roles `SuperAdmin`, `Personal Pedagogico` o no autenticado.

---

## 2. Matriz de Batería de Pruebas Críticas Ejecutadas por Módulo

La tabla siguiente y su nomenclatura de módulos son históricas, no certificación vigente ni correspondencia actual M1–M12. Ver el mapeo del diagnóstico urgente:

| Módulo Operativo | Archivo de Prueba | Tipo de Prueba | Verificaciones Clave | Resultado |
| :--- | :--- | :---: | :--- | :---: |
| **M1: Seguridad y Auditoría** | `tests/access-module-acceptance.php` | Integración / RBAC | Validación de login, rotación de sesión, bloqueo de rutas no autorizadas. | **PASS** |
| **M1: Parámetros del Sistema** | `tests/settings-mvp-acceptance.php` | Integración MySQL | Control de concurrencia optimista (CAS) y validación de rangos numéricos. | **PASS** |
| **M1: Inmutabilidad Auditoría** | `scratch/test_trigger_delete.php` | Motor MySQL | Verificación de que el trigger `trg_log_auditoria_no_delete` aborta el borrado con `SQLSTATE 45000`. | **PASS** |
| **M1: Concurrencia de Procesos** | `tests/concurrency.php` | Procesos Concurrentes | Dos workers concurrentes sobre MySQL InnoDB: uno guarda y el otro detecta conflicto CAS (versión 2). | **PASS** |
| **M2: Personal Voluntario** | `tests/account-reset-actor-transaction.php` | Transaccional | Blanqueo de cuenta web y verificación de auditoría atómica. | **PASS** |
| **M3: Disponibilidad y Avisos** | `tests/absence-notice.php` | Dominio / Negocio | Preaviso con ventana de 12 hs y anulación por el auxiliar. | **PASS** |
| **M3: Revisión de Ausencias** | `tests/absence-notice-review.php` | Integración / RBAC | Revisión directiva de justificaciones con registro en auditoría. | **PASS** |
| **M3: Disponibilidad Horaria** | `tests/availability.php` | Unitario / Formato | Declaración semanal por turnos del auxiliar. | **PASS** |
| **M4: Terminal de Fichaje** | `tests/kiosk-terminal.php` | Seguridad / Kiosco | Contrato histórico del PIN clásico y token `SGIEL_KIOSK`; no describe el flujo temporal vigente. | **PASS histórico** |
| **M4: Regularización Jornadas** | `tests/jornada-regularization-contract.php` | Negocio / Auditoría | Regularización de jornadas cerradas como inconclusas. | **PASS** |
| **M5: Liquidación y Recibos** | `tests/liquidation-module-acceptance.php` | Integración / PDF | Bloqueo por inconclusas, congelamiento de tarifa y recibo PDF. | **PASS** |
| **M6: Espacios y Cupos** | `tests/space-capacity.php` | Integración MySQL | Control de cupos máximos y disponibles en salitas y talleres. | **PASS** |
| **M6: Fechas de Nacimiento** | `tests/infant-birth-date.php` | Dominio / Input | Validación de fecha no futura y cálculo determinístico en cualquier año. | **PASS** |
| **M7: Vacantes FIFO 120 hs** | `tests/vacancy-72-hours.php` | Negocio / Cron | Cola FIFO y caducidad automática de vacantes notificadas. | **PASS** |
| **M7: Asistencia y Custodia** | `tests/infant-attendance.php` | Integración | Bloqueo de toma de asistencia si no existe custodia activa ex-ante. | **PASS** |
| **M8: Alergias Alimentarias** | `tests/allergy.php` | 3FN / Dominio | Registro atómico de alérgenos y dietas sustitutas. | **PASS** |
| **M8: Carnet de Vacunas** | `tests/vaccine.php` | 3FN / Dominio | Registro atómico de dosis aplicadas y sugerencias de calendario. | **PASS** |
| **M8: Estudio Cardiológico** | `tests/cardiogram.php` | 3FN / Dominio | Registro confidencial de ECG bajo secreto profesional. | **PASS** |
| **M8: Aptos Médicos Vencidos** | `tests/expired-medical-alert.php` | Dominio / Alertas | Detección de certificados caducados desde el día hábil posterior. | **PASS** |
| **M9: Comedor y Alérgenos** | `tests/kitchen-diet-presentation.php` | Presentación / Ley | Disociación bromatológica: raciones comunes vs especiales sin revelar clínica. | **PASS** |
| **M10: Versionado Pólizas** | `tests/insurance-policy-versions.php` | Integración MySQL | Versionado inmutable de seguros en `poliza_seguro_version` con respaldo JSON. | **PASS** |
| **M10: HTTP Pólizas de Seguro** | `tests/insurance-policy-http.php` | HTTP / RBAC | Alta, renovación y alertas de pólizas EBY a 15 días. | **PASS** |
| **M11: WhatsApp Inasistencias** | `tests/repeated-absence-contract.php` | Integración / URI | Parámetro `:limite` en HAVING y generación de URL `wa.me` no punitiva. | **PASS** |
| **M11: Omisión de Asistencia** | `tests/room-attendance-omission-alert.php` | Negocio / Cron | Detección automática de salas cubiertas sin registro de presentismo. | **PASS** |
| **M12: Dashboards y Memoria IA**| `scratch/test_render_dashboard.php` | Presentación / SVG | 5 KPIs en vivo, gráficos SVG offline (afluencia, donut menús, voluntariado). | **PASS** |

---

### Límites compartidos de imágenes de evidencia

`tests/protected-evidence.php` y `tests/report-attachment.php` usan SQLite en memoria y comprueban originales PDF/JPEG/PNG, límite de 5 MiB y rechazos sin cambios de estado. Las dimensiones declaradas de imágenes están limitadas a 12.000 por lado y 64.000.000 píxeles. Las pruebas sintéticas modifican solo cabeceras: no son imágenes completamente decodificables a las dimensiones declaradas y no asignan imágenes gigantes. Se prueba el límite exacto 8.000 × 8.000 y el mínimo producto representable superior, 7.262 × 8.813 = 64.000.006. El total 64.000.001 no es representable con ambos lados hasta 12.000: sus pares de factores son 1 × 64.000.001, 13 × 4.923.077, 401 × 159.601 y 5.213 × 12.277. El caso 8.001 × 8.000 aumenta un lado en uno, no el total en un píxel. Son controles de metadatos, no una validación integral ni prueba de explotación, seguridad HTTP o MySQL.

## 3. Resumen Cuantitativo de Ejecución

```
======================================================================
RESUMEN HISTÓRICO (NO REEJECUTADO NI CERTIFICACIÓN ACTUAL):
Total de suites críticas ejecutadas: 25
Suites Aprobadas:                    25 (100.0%)
Suites Fallidas:                     0 (0.0%)
Aserciones Individuales Superadas:   > 350 checks
Estado histórico declarado:          VERDE (alcance histórico)
======================================================================
```

La evidencia completa con sellado de tiempo de ejecución se encuentra archivada en [storage/test_plan_evidence.json](../../storage/test_plan_evidence.json).

---

## 4. Pruebas Especiales históricas de Seguridad y Marco Normativo

### A. Verificación del Trigger de Inmutabilidad de Auditoría (Ley 25.326 / RF-08)
Se ejecutó un script de ataque que intentó ejecutar `DELETE FROM log_auditoria WHERE id_log = 1` utilizando una conexión activa a la base de datos `sgiel`.
- **Resultado Observado:**
  ```sql
  SQLSTATE[45000]: 1644 Violación RF-08 (Ley 25.326): Prohibido eliminar registros de auditoría.
  ```
  El motor MySQL abortó la transacción inmediatamente, preservando la totalidad de los registros de auditoría y garantizando la propiedad de los datos por la institución.

### B. Verificación de Autenticación Segura en Terminal de Fichaje (M4)
Se comprobó que la terminal de fichaje (`/fichaje`):
1. No acepta PINs en texto plano.
2. Compara el PIN ingresado exclusivamente mediante `password_verify()` contra la columna `pin_fichaje` (bcrypt con coste criptográfico 12).
3. No expone mensajes de error diferenciados que permitan enumerar DNI de voluntarios registrados.
4. Resetea la interfaz visual tras 3 segundos de exhibir la confirmación horaria.

---

## 5. Dictamen histórico de Calidad de Software (no vigente)

Tras solventar los casos borde en las pruebas de fechas relativas, el manejo de procesos concurrentes en entorno Windows y la parametrización SQL completa, se registró históricamente una declaración de certificación de calidad y aprobación de pruebas para la defensa académica del Trabajo Final de Grado.

---

## 6. Actualización QA Vigente: PHPUnit 11.5 + Xdebug 3.5 + Corredor `run-all.php` (Diciembre 2026)

1. **Saneamiento de Contratos:** Se alinearon las 4 suites unitarias pendientes (`tests/dni-contract.php`, `tests/ghibli-local-import.php`, `tests/password-minimum-contract.php` y `tests/annual-report-save-draft.php`) con los contratos vigentes de controladores y vistas, alcanzando **19/19 PASS** en `--level=unit`.
2. **Suite Formal `PHPUnit` (`tests/phpunit/`):** Se incorporaron 11 clases de prueba (`7 Unit/` y `4 Integration/`) configuradas en [`phpunit.xml`](../../phpunit.xml), ejecutadas el **2026-12-09** sobre PHP 8.5.12 y Xdebug 3.5.3 con resultado **OK (22 tests, 144 assertions)**, más `tests/phone.php` (**8 casos PASS**).
3. **Análisis Estático (`PHPStan` nivel 5):** Configurado en [`phpstan.neon`](../../phpstan.neon) (incluyendo `lib` en `scanDirectories`), ejecutado el **2026-12-09** con resultado **`[OK] No errors`** (exit `0`).
4. **Suites de Incidencias, Evidencias y Adjuntos (`041`–`046`):** Ejecutadas el **2026-12-09** sobre 12 suites unitarias/HTTP: **12/12 PASS** (`insurance-incident`, `insurance-incident-http`, `report-incident-selection`, `report-incident-selection-http`, `protected-evidence`, `protected-evidence-http`, `report-attachment`, `report-attachment-http`, `report-evidence`, `report-evidence-http`, `evidence-appendix`, `evidence-appendix-pdf`), tras alinear `actor 4` (`Directora`) en `tests/protected-evidence-http.php` con `admin-role-parity`.
5. **Cobertura y Trazabilidad:** Reporte HTML generado en `storage/coverage-report/` (ignorado en `.gitignore`), con cobertura medida sobre PHPUnit de **11.65% líneas (1144/9820)** y **8.55% métodos (53/620)** sobre el núcleo ampliado (`controllers/`, `models/`, `services/`, `middleware/`), destacando `100%` en `AdminAccessPolicy`, `DirectorPolicy`, `Dni` y `RolePreview`, `76.16%` en `MailTransport`, `71.95%` en `PdfService`, `70.59%` en `Usuario`, `56.81%` en `WeeklyLiquidation` y `52.08%` en `AnnualReportAI`. Ver detalle histórico en [`inventario.md`](inventario.md) y procedimiento en [`metodologia.md`](metodologia.md).
