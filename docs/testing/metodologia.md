# Metodología de Aseguramiento de Calidad (QA) — S.G.I.E.L.

**Proyecto:** Sistema de Gestión Integral "Esperanza de Luz" (S.G.I.E.L.)  
**Metodología:** Proceso Unificado (UP) — Fase de Transición  
**Entorno:** PHP 8.2+ (MVC nativo), MySQL 8.4.3, Laragon (Windows), PHPUnit 11.5.58, Xdebug 3.5.3, PHPStan Nivel 5, Playwright  

---

## 1. Pirámide de Testing y Modelo V Aplicados a S.G.I.E.L.

La estrategia de verificación de S.G.I.E.L. articula el **Modelo V** (correspondencia biunívoca entre fases de especificación/diseño y niveles de prueba) con la **Pirámide de Testing** automatizada, garantizando aislamiento estricto respecto de la base de datos productiva `sgiel` y de la tabla inmutable `log_auditoria`.

```mermaid
flowchart TD
    subgraph Piramide["Pirámide de Testing — S.G.I.E.L."]
        N1["Nivel 1: Análisis Estático y Sintaxis (PHPStan Nivel 5 + php -l)"]
        N2["Nivel 2: Pruebas Unitarias e Integración (PHPUnit 11.5 + Xdebug 3.5 + SQLite/PDO + run-all unit)"]
        N3["Nivel 3: Pruebas HTTP, RBAC, PDF y E2E Autónomas (run-all http: e2e-autonomous-flow, Dompdf, RBAC)"]
        N4["Nivel 4: Interfaz Responsive y Motor MySQL Aislado (Playwright .cjs + mysqld desechable)"]
    end
    N1 --> N2 --> N3 --> N4
```

### Correspondencia con el Modelo V

| Fase UP / Especificación | Artefacto de Diseño | Nivel de Verificación | Herramienta / Suite |
| :--- | :--- | :--- | :--- |
| **Codificación y Contratos de Tipos** | `controllers/`, `models/`, `services/`, `middleware/` | Análisis estático (Nivel 5) y sintaxis | `composer analyse` (`phpstan.neon`) y `php -l` |
| **Diseño de Dominio (Reglas de Negocio)** | `WeeklyLiquidation`, `Dni`, `VacancyReservations`, `InsurancePolicy`, `AnnualReportAI` | Pruebas Unitarias puras | `vendor/bin/phpunit --testsuite Unit` y `tests/run-all.php --level=unit` |
| **Diseño de Persistencia y Seguridad** | `DirectorPolicy`, `Usuario`, `InfantAttendance`, `log_auditoria`, Ley N° 25.326 | Pruebas de Integración PDO (SQLite en memoria / MySQL) | `vendor/bin/phpunit --testsuite Integration` y `tests/run-all.php --level=mysql` |
| **Casos de Uso y Flujos HTTP/RBAC** | `config/routes.php` (78 rutas), PDFs Dompdf, Kiosco | Pruebas de Aceptación HTTP y E2E autónomas | `tests/run-all.php --level=http` (`e2e-autonomous-flow.php`) |
| **Diseño de Interfaz y Accesibilidad** | `views/` (320px, 768px, 1440px, tema claro/oscuro) | Pruebas E2E de Navegador y Responsive | `Playwright` (`tests/run-all.php --level=browser`) |

### Reglas de Dominio S.G.I.E.L. Verificadas

| Regla / Marco Normativo | Implementación en S.G.I.E.L. | Mecanismo de Verificación |
| :--- | :--- | :--- |
| **RBAC y Custodia** | Roles (`SuperAdmin`, `Personal Pedagogico`, `Personal Cocina`, `Gabinete Profesional`), `AuthMiddleware`, `DirectorPolicy` | `RbacAccessControlTest`, `tests/rbac-infants-clinical-http.php`, `tests/access-module-acceptance.php` |
| **Modelo Relacional 3FN** | `database/schema.sql` (38 tablas de dominio / 40 tablas base en `sgiel`, 1 vista, 18 triggers) | `tests/database-contract.php`, `tests/run-all.php --level=mysql` |
| **Ley N° 25.326 (Privacidad y Auditoría)** | Disociación clínica en Comedor (`orden_comedor`), sanitización PII para IA, `trg_log_auditoria_no_delete` | `ClinicalDissociationLey25326Test`, `AnnualReportAnonymizationTest`, `tests/audit-pdf.php` |
| **Ventana FIFO de 120 horas** | `parametro_sistema.vacante_horas = 120`, `VacancyReservations`, `CronAutomations` | `VacancyFifo120HoursTest`, `tests/cron-mvp-acceptance.php` |
| **Alerta Seguros Convenio EBY (15 días)** | `parametro_sistema.alerta_seguro_dias = 15`, `InsurancePolicy`, `poliza_seguro_version` | `EbyInsuranceExpiry15DaysTest`, `IntegrityAndPdoIsolationTest` |
| **Timeout IA (15 s) y *Human-in-the-loop*** | `parametro_sistema.ia_timeout_segundos = 15`, `AnnualReportAI` (fallback offline, `declaracion_revision_humana`) | `AnnualReportAnonymizationTest`, `tests/annual-report-save-draft.php`, `tests/annual-report-nivel1-contract.php` |

---

## 2. Cobertura de Código Bajo Demanda (`Xdebug`)

Para medir la cobertura real de los componentes del núcleo MVC (`controllers/`, `models/`, `services/`, `middleware/`) sin penalizar el rendimiento de Apache en Laragon:

- **Extensión:** `php_xdebug.dll` (Xdebug v3.5.3 para PHP NTS VS17 x64) instalada en `ext/`.
- **Configuración en `php.ini`:**
  ```ini
  [xdebug]
  zend_extension=php_xdebug.dll
  xdebug.mode=coverage
  xdebug.start_with_request=no
  ```
- **Filtros de `phpunit.xml`:** El bloque `<source>` incluye exclusivamente `controllers/`, `models/`, `services/` y `middleware/`, excluyendo `vendor/`, `tests/` y `storage/`.
- **Salidas:** Resumen porcentual en consola (`php://stdout`) y reporte navegable en HTML dentro de `storage/coverage-report/` (ignorado en `.gitignore`).

---

## 3. Procedimiento Reproducible de Verificación (Sin Alterar Producción)

Todos los comandos se ejecutan desde la raíz del proyecto (`C:\laragon\www\SGIEL`) sin modificar la base productiva `sgiel` ni `log_auditoria`:

1. **Análisis estático (PHPStan Nivel 5):**
   ```powershell
   php vendor/bin/phpstan analyse --no-progress --memory-limit=256M
   ```
2. **Pruebas formales PHPUnit (Unit + Integration) con cobertura Xdebug (HTML + consola):**
   ```powershell
   php vendor/bin/phpunit
   ```
   Para ejecutar únicamente unitarias o integración:
   ```powershell
   php vendor/bin/phpunit --testsuite Unit
   php vendor/bin/phpunit --testsuite Integration
   ```
3. **Batería rápida consolidada (19 unitarias + 10 HTTP/RBAC/PDF/E2E):**
   ```powershell
   $env:XDEBUG_MODE="off"; php tests/run-all.php --level=fast
   ```
   *(Se desactiva Xdebug en el subproceso HTTP de `run-all.php` para evitar sobrecarga de instrumentación en la generación de PDFs Dompdf como `audit-pdf.php`).*
4. **Recorrido E2E autónomo aislado:**
   ```powershell
   php tests/e2e-autonomous-flow.php
   ```
5. **Pruebas de interfaz/responsive con Playwright y motor MySQL 8.4 desechable:**
   ```powershell
   php tests/run-all.php --level=browser
   php tests/run-all.php --level=mysql
   ```
