# Documento de Arquitectura y Diseño de Software (SAD) — S.G.I.E.L.

> **Fichaje actual:** solicitud por DNI y validación de DNI + PIN temporal en terminal autorizada; sin QR ni fichaje móvil en el flujo nuevo. Consumo, jornada y auditoría son atómicos. Véanse [manual](manual-usuario.md) y [correo](email-integration.md).
**Sistema de Gestión Integral "Esperanza de Luz"**  
**Cátedra:** Proyecto de Software / Trabajo Final de Grado (FCEQyN - UNaM)  
**Metodología:** Proceso Unificado (Unified Process - UP)  
**Versión de Especificación:** 2.0 (Certificada sobre Código Fuente y Esquema MySQL 8.4 Vivo)  
**Fecha de Emisión:** Noviembre 2026  

---

## 1. Resumen Ejecutivo y Metodología UP

El presente artefacto constituye la especificación canónica de arquitectura y diseño del **Sistema de Gestión Integral "Esperanza de Luz" (S.G.I.E.L.)**, desarrollado para la Fundación Social y Educativa "Esperanza de Luz" (Jardín Maternal Rayito de Luz y Talleres Agroecológicos/Comunitarios de Posadas, Misiones). 

Enmarcado en las fases de **Construcción y Transición del Proceso Unificado (UP)**, este documento describe la estructura y comportamiento real del software implementado en el repositorio, la totalidad de los componentes MVC (PHP 8.2), la base de datos relacional MySQL 8.4 bajo Tercera Forma Normal (3FN), las interfaces de usuario seguras y la integración de microservicios locales (PDF y LLM Ollama).

---

## 2. Puntos de Vista de Arquitectura y Stack Tecnológico Real

S.G.I.E.L. adopta una arquitectura desacoplada monolítica modular bajo el patrón arquitectónico **Modelo-Vista-Controlador (MVC)**, complementada con un pipeline de automatizaciones CLI (*cronjobs*) e integraciones estrictamente locales (*offline-first*):

```mermaid
flowchart TD
    subgraph Cliente["Capa de Presentación (Frontend)"]
        Nav["Navegador Web (Directora / Auxiliares)"]
        Kiosk["Terminal Kiosco Táctil UI-01 (DNI + PIN temporal por correo)"]
    end

    subgraph Servidor["Capa de Aplicación y Dominio (PHP 8.2 MVC)"]
        Router["Front Controller (index.php) + Router (config/routes.php)"]
        AuthMid["Middleware de Autenticación, RBAC y CSRF"]
        Controllers["Controladores Especializados (controllers/*.php)"]
        Models["Modelos de Dominio y Transacciones (models/*.php)"]
        Views["Vistas PHP con Plantillas y Gráficos SVG (views/*.php)"]
        PdfServ["Servicio de Generación PDF A4 (services/PdfService.php - Dompdf 3.0)"]
    end

    subgraph Batch["Capa de Automatización Asíncrona"]
        CronCli["bin/cron.php (CLI SAPI)"]
        CronAuto["CronAutomations (CU-38, CU-39, CU-40, CU-41, CU-50, CU-51)"]
    end

    subgraph Persistencia["Capa de Datos y Reglas de Negocio en Motor (MySQL 8.4)"]
        DB[(MySQL 8.4 InnoDB 3FN<br>50 Tablas Base / 1 Vista / 1 Proc. / 22 Triggers)]
    end

    subgraph Integraciones["Microservicios Locales"]
        OllamaLocal["Ollama Local (http://127.0.0.1:11434 - /api/tags multi-modelo / ia_timeout_segundos)"]
    end

    Nav --> Router
    Kiosk --> Router
    Router --> AuthMid --> Controllers
    Controllers --> Models --> DB
    Controllers --> Views --> Nav
    Controllers --> PdfServ --> Nav
    CronCli --> CronAuto --> DB
    Models -. "Borrador Memoria Anual (Human-in-the-loop)" .-> OllamaLocal
```

### Stack Técnico Real Implementado

| Capa / Componente | Tecnología Seleccionada | Justificación Técnica y Criterio de Cátedra |
| :--- | :--- | :--- |
| **Backend Runtime** | **PHP 8.2.14 (Nativo)** | Tipado estricto (`declare(strict_types=1)`), manejo robusto de excepciones de dominio, funciones criptográficas (`password_hash`, `random_bytes`) y cero sobrecarga de frameworks externos pesados. |
| **Motor de Base de Datos** | **MySQL 8.4.3 LTS (InnoDB)** | Integridad transaccional ACID, Tercera Forma Normal (3FN): **50 tablas base** (`47` de dominio + `seed_run`/`seed_owned` + `schema_migrations`), **1 vista** (`certificado_apto_fisico`), **1 procedimiento** (`sgiel_migrate_018`), **69 claves foráneas**, **27 `UNIQUE`**, **31 `CHECK` constraints** (migraciones `001`–`048`) y **22 Triggers** de integridad e inmutabilidad. |
| **Acceso a Datos** | **PHP PDO (Prepared Statements)** | Prevención absoluta de inyecciones SQL (SQLi) mediante parámetros ligados fuertemente tipados (`PDO::PARAM_INT`, `PDO::PARAM_STR`). |
| **Frontend y Estilizado** | **HTML5 + TailwindCSS + CSS Variables** | Diseño responsivo adaptado a dispositivos móviles (asistencia en sala) y terminales táctiles institucionales. Paleta corporativa "Fotosíntesis" (#1E4D2B y #4A235A). |
| **Visualización Gráfica** | **SVG Puro Nativo (Offline-First)** | Dashboards estadísticos interactivos generados en SVG/HTML puro sin dependencia de librerías ni CDNs externos, asegurando operatividad total sin conexión a Internet. |
| **Motor de Documentos PDF** | **Dompdf 3.0** (`dompdf/dompdf ^3.0`) | Generación local de recibos de liquidación semanal y documentos institucionales A4 foliados (`renderInstitutionalDocument`: membrete Fundación "Esperanza de Luz", Personería Jurídica A-3288, sello de revisión humana, aviso Ley N° 25.326 y paginación `Página {PAGE_NUM} de {PAGE_COUNT}`). |
| **Frontend Modular (`public/`)** | **JS/CSS desacoplados (`public/*-ui.js`, `public/dashboard-ui.css`)** | Scripts de interacción de pantallas principales (`dashboard-ui`, `personnel-ui`, `spaces-ui`, `infants-ui`, `insurance-ui`, `liquidation-ui`, `annual-report-ui`, `kiosk-ui`, `consultant`, `evidence-upload`, `dni-display`) externos con configuración vía `data-config`, además de vistas de error dedicadas (`views/errors/403.php`, `404.php`, `500.php`). |
| **Migraciones Incrementales Recientes** | **Migraciones `049` y `050`** | `049_calendario_actividad_infantil.sql` (calendario infantil editable `/calendario-infantil`) y `050_liquidation_payments.sql` (`liquidation_payment` y `liquidation_payment_cancellation` para `/liquidacion/pagos`). |
| **Inteligencia Artificial Local** | **Ollama Local Multi-Modelo (`/api/tags`)** | Autodetección dinámica en `/configuracion` sobre `127.0.0.1:11434/api/tags` (timeout 2 s) con catálogo compatible 16 GB RAM (`llama3.1:8b`, `qwen2.5:7b`, `llama3.2:3b`, `mistral:7b`) persistido en `parametro_sistema.ia_modelo` sin recortar tags. M12 Redactor Asistente usa `ia_timeout_segundos` dinámico (15 s por defecto), 6 plantillas EBY/DGPJRP, anonimización Ley N° 25.326, fallback determinístico offline y reapertura auditada (`annual_report_reopenings`). |
| **Automatización Programada** | **CLI Script (`bin/cron.php`)** | Procesamiento por lotes nocturno (23:59 hs): cierre de jornadas huérfanas y lectura dinámica desde `parametro_sistema` para vacantes FIFO (`vacante_horas`), pólizas EBY (`alerta_seguro_dias`), inasistencias reiteradas (`faltas_limite`), omisiones por turno (`manana_fin`/`tarde_fin`) y aptos vencidos. |

---

## 3. Descomposición por Subsistemas y Módulos Operativos (S1 a S6 / M1 a M12)

La solución se estructura en **6 Subsistemas**, conteniendo **12 Módulos Operativos** y dando cobertura a los **56 Casos de Uso (CU)** definidos en el proceso:

```mermaid
flowchart LR
    subgraph S1["S1: Seguridad y Gobernanza"]
        M1["M1: Acceso, RBAC, Auditoría y Parámetros"]
        M2["M2: Padrón de Personal Voluntario"]
    end
    subgraph S2["S2: Talento Humano y Asistencia"]
        M3["M3: Disponibilidad, Ausencias y Custodia Ex-Ante"]
        M4["M4: Terminal de Fichaje y Jornadas"]
    end
    subgraph S3["S3: Liquidación y Familias"]
        M5["M5: Liquidación Semanal y Recibo PDF"]
        M6["M6: Tutores 1:N, Infantes y Espacios"]
    end
    subgraph S4["S4: Matrículas y Salud Integral"]
        M7["M7: Espera FIFO, Matrículas y Asistencia"]
        M8["M8: Expediente Clínico 3FN Ley 25.326"]
    end
    subgraph S5["S5: Nutrición y Marco Legal"]
        M9["M9: Tablero Bromatológico Comedor"]
        M10["M10: Pólizas Seguro Convenio EBY"]
    end
    subgraph S6["S6: Inteligencia Preventiva"]
        M11["M11: Motor Alertas y WhatsApp Directo"]
        M12["M12: Dashboards Estadísticos y Memoria IA"]
    end

    S1 --> S2 --> S3 --> S4 --> S5 --> S6
```

### Detalle Arquitectónico Módulo por Módulo

#### S1: Seguridad y Gobernanza
- **M1: Seguridad, RBAC, Parámetros Dinámicos y Auditoría Inmutable (CU01–CU05, CU56):**
  - *Rutas:* `/login`, `/logout`, `/cambiar-contrasena`, `/recuperar-contrasena`, `/configuracion`, `/auditoria`, `/auditoria/pdf`, `/vista-rol`.
  - *Controladores y Modelos:* `AuthController`, `PasswordRecoveryController`, `SettingsController`, `AuditController`, `RolePreviewController`, `LogAuditoria`, `ParametroSistema`, `PasswordRecovery`. En `/configuracion`, `SettingsController::show()` invoca `ParametroSistema::detectOllamaModels()` para consultar `/api/tags` (timeout 2 s) y combinar los modelos locales instalados con el catálogo base compatible (`llama3.1:8b`, `qwen2.5:7b`, `llama3.2:3b`, `mistral:7b`).
  - *Reglas en Motor:* Trigger `trg_log_auditoria_no_delete` (BEFORE DELETE aborta con `SQLSTATE 45000`) y `trg_inmutabilidad_log_auditoria` (BEFORE UPDATE aborta). Todos los parámetros operativos se editan dinámicamente desde `/configuracion` por la Directora activa mediante control de concurrencia optimista (CAS, columna `version`) y registro obligatorio antes/después en `log_auditoria`.
- **M2: Padrón de Personal Voluntario (CU06–CU09, CU45):**
  - *Rutas:* `/personal`, `/personal/alta`, `/personal/editar`, `/personal/baja`, `/personal/pin`, `/personal/restablecer-cuenta`, `/personal/ficha`, `/personal/exportar`, `/personal/exportar-pdf`.
  - *Controladores y Modelos:* `PersonnelController`, `PersonnelRegistrationController`, `PersonnelEditingController`, `PersonnelDeactivationController`, `PersonnelPinResetController`, `PersonnelWebAccountResetController`, `PersonalVoluntario`, `PersonnelPinReset`.
  - *Seguridad:* El flujo nuevo de terminal usa PIN temporal por correo, desacoplado de cuenta web. El PIN clásico de 4 dígitos se conserva como compatibilidad y se persiste como hash `bcrypt` (`password_hash`, 60 caracteres) en la columna `personal_voluntario.pin_fichaje`.

#### S2: Talento Humano y Asistencia
- **M3: Disponibilidad, Inasistencias y Custodia Ex-Ante (CU10–CU12):**
  - *Rutas:* `/disponibilidad`, `/ausencias`, `/ausencias/anular`, `/ausencias/revision`, `/ausencias/revision/confirmar`, `/asignaciones`, `/asignaciones/asignar`.
  - *Controladores y Modelos:* `AvailabilityController`, `NoticeOfAbsenceController`, `AssignmentController`, `AuxiliaryAvailability`, `NoticeOfAbsence`, `RoomShiftAssignment`, `AssignmentHistory`.
  - *Regla Crítica (RN-02 / RN-03):* Registro de asignación previo en `asignacion_sala_turno` y snapshot inmutable en `asignacion_custodia_version` antes de admitir toma de presentismo. Ventana de preaviso configurable (`disponibilidad_horas`).
- **M4: Terminal de Fichaje y Jornadas (CU13–CU15, CU40):**
  - *Rutas:* `/terminal`, `/fichaje`, `/jornadas/inconclusas`, `/jornadas/regularizar`.
  - *Controladores y Modelos:* `KioskController`, `JornadaController`, `KioskAttendance`, `KioskTerminal`.
  - *Mecanismo:* El DNI solicita un PIN temporal de seis dígitos por correo, que se valida en la terminal autorizada sin QR ni fichaje móvil. Cookie de sesión de terminal exclusiva `SGIEL_KIOSK` validada criptográficamente en `dispositivo_fichaje` (vigencia parametrizable `kiosco_token_dias`, 30 días por defecto). Pantalla táctil con reseteo de seguridad a los 3 segundos. Cierre de jornadas abiertas por `bin/cron.php` a las 23:59 hs (`estado_jornada = 'Inconclusa'`) y regularización directiva auditada.

#### S3: Liquidación y Familias
- **M5: Liquidación Semanal y Recibo PDF (CU16–CU17):**
  - *Rutas:* `/liquidacion`, `/liquidacion/emitir`, `/liquidacion/recibo`.
  - *Controladores y Modelos:* `LiquidationController`, `WeeklyLiquidation`, `services/PdfService`.
  - *Regla en Motor:* Trigger `trg_validar_y_congelar_liquidacion` y tabla de congelamiento `liquidacion_jornada`. Bloqueo absoluto de emisión si existen jornadas inconclusas en el período. Comprobante A4 institucional no fiscal generado con Dompdf 3.0.
- **M6: Tutores 1:N, Infantes y Espacios Formativos (CU18–CU21):**
  - *Rutas:* `/infantes`, `/infantes/alta`, `/infantes/editar`, `/tutores/alta`, `/tutores/editar`, `/salas`, `/salas/alta`.
  - *Controladores y Modelos:* `InfantController`, `InfantEditingController`, `TutorController`, `TutorEditingController`, `SpaceController`, `InfantRegistry`, `TutorRegistry`, `SpaceRegistry`.
  - *Esquema 3FN:* Un tutor puede registrar múltiples infantes a cargo sin duplicidad física (`domicilio_barrio`). Salas maternales y talleres con cupo máximo y disponible gestionado en `espacio_formativo`.

#### S4: Matrículas y Salud Integral
- **M7: Lista de Espera FIFO, Matrículas, Lotes, Asistencia y Retiros (CU22–CU27, CU30, CU41, CU46–CU47):**
  - *Rutas:* `/infantes/espera`, `/infantes/espera/encolar`, `/infantes/espera/aceptar`, `/infantes/espera/rechazar`, `/infantes/matricular`, `/infantes/lote`, `/infantes/baja`, `/asistencia`, `/asistencia/guardar`, `/asistencia/retiro`, `/asistencia/retiro/anular`.
  - *Controladores y Modelos:* `InfantController`, `MatriculationController`, `InfantBatchController`, `InfantArchivalController`, `AttendanceController`, `VacancyReservations`, `InfantMatriculation`, `InfantBatch`, `InfantAttendance`, `InfantDeparture`.
  - *Regla de Negocio:* Ventana dinámica leída de `parametro_sistema.vacante_horas` (120 horas por defecto). Expiración automatizada y promoción FIFO por `bin/cron.php`. Asistencia móvil bloqueada si no hay custodia activa asignada (RN-02); retiros anticipados y anulaciones directivas auditados en `retiro_infante` y `retiro_evento` (migración `033`).
- **M8: Expediente Clínico en 5 Entidades 3FN bajo Ley N° 25.326 (CU28–CU29, CU31–CU35, CU50, CU55):**
  - *Rutas:* `/infantes/legajo`, `/infantes/custodia`, `/infantes/medica`, `/infantes/medica/basica`, `/infantes/medica/componente`, `/salud-preventiva`, `/alertas/aptos-vencidos`, `/infantes/observaciones`.
  - *Controladores y Modelos:* `InfantController`, `InfantCustodyController`, `MedicalController`, `PreventiveHealthController`, `ExpiredMedicalAlertController`, `PedagogicalObservationController`, `MedicalRecord`, `ExpiredMedicalAlert`, `PedagogicalObservation`.
  - *Blindaje Legal:* Descomposición atómica en 5 tablas (`ficha_medica`, `vacuna_infante`, `alergia_infante`, `apto_fisico`, `estudio_cardiograma`) más la vista `certificado_apto_fisico`. Observaciones pedagógicas en `observacion_pedagogica`. Ocultamiento de diagnósticos a perfiles docentes (consulta disociada en `/salud-preventiva`).

#### S5: Nutrición y Marco Legal
- **M9: Tablero Bromatológico y Orden de Comedor (CU36, CU52):**
  - *Rutas:* `/comedor`, `/comedor/emitir`, `/comedor/pdf` (exclusivas de `SuperAdmin` / Directora activa).
  - *Controladores y Modelos:* `AttendanceController`, `InfantAttendance`, `services/PdfService`.
  - *Disociación Bromatológica (Ley N° 25.326):* Cálculo de raciones estándar vs dietas especiales para infantes presentes según `parametro_sistema.comedor_corte_turno_hora` (`13:00` hs por defecto). La vista de cocina (`views/kitchen/index.php`) expone exclusivamente alérgenos registrados y dietas sustitutas sin revelar diagnósticos reservados.
- **M10: Pólizas de Seguro Convenio EBY, Adjuntos Probatorios e Incidencias (CU37, CU48–CU49):**
  - *Rutas:* `/seguros`, `/seguros/guardar`, `/seguros/editar`, `/seguros/adjuntos`, `/seguros/adjuntos/descargar`, `/seguros/incidencias`.
  - *Controladores y Modelos:* `InsuranceController`, `ProtectedEvidenceController`, `InsuranceIncidentController`, `InsurancePolicy`, `ProtectedEvidence`, `InsuranceIncident`.
  - *Versionado y Trazabilidad:* Tabla `poliza_seguro_version` con respaldo JSON inmutable (triggers `BEFORE UPDATE` y `BEFORE DELETE`); adjuntos probatorios inmutables en `insurance_policy_attachment` (`041`); incidentes, reclamos y novedades administrativas en `insurance_incident` (`045`, con `created_at`/`updated_at` de `048`). Detección preventiva leída dinámicamente de `parametro_sistema.alerta_seguro_dias` (15 días por defecto).

#### S6: Inteligencia Preventiva y Dirección
- **M11: Motor de Alertas Preventivas y WhatsApp Directo (CU38–CU41, CU50–CU51):**
  - *Rutas:* `/alertas`, `/alertas/resolver`, `/alertas/aptos-vencidos`, `/alertas/asistencia-incompleta`.
  - *Controladores y Modelos:* `AlertController`, `ExpiredMedicalAlertController`, `RoomAttendanceOmissionAlertController`, `SystemAlert`, `CronAutomations`, `WhatsAppContact`.
  - *Operación:* Bandeja centralizada de alertas con semáforos de criticidad, botón de resolución con token CSRF y registro en auditoría. Generación de enlaces preventivos de WhatsApp (`https://wa.me/...`) según `faltas_limite` (3 por defecto).
- **M12: Dashboards Estadísticos Parametrizables y Redactor Asistente — Nivel 1 (CU42–CU44, CU53–CU54):**
  - *Rutas:* `/` (Dashboard Principal), `/redactor-asistente`, `/redactor-asistente/generar`, `/redactor-asistente/guardar`, `/redactor-asistente/aprobar`, `/redactor-asistente/descartar`, `/redactor-asistente/pdf`, `/redactor-asistente/reabrir`, `/redactor-asistente/version/pdf`, `/redactor-asistente/evidencias`, `/redactor-asistente/evidencias/adjuntar`, `/redactor-asistente/evidencias/descargar`, `/redactor-asistente/incidencias`.
  - *Controladores, Modelos y Servicios:* `DashboardController`, `AnnualReportController`, `ReportEvidenceController`, `ReportAttachmentController`, `ReportIncidentController`, `AnnualReportAI`, `ReportEvidence`, `ReportAttachment`, `ReportIncidentSelection`, `EvidenceAppendix`, `PdfService`.
  - *Características Nivel 1:* Filtros por rango de fechas y turno con 5 KPIs y gráficos SVG offline; selector de **6 plantillas legales oficiales** (informes mensuales EBY Jardín y Cooperación Mutua Semanas 1–5; Memoria Anual DGPJRP con apartado **ODS Agenda 2030 — Disposición N° 664/2022**; Acta de Convocatoria, Circular de Notificación y Acta de Reunión Anual Especial bajo **Art. 9°, Disposición N° 25/2025 DGPJRP Misiones**); entrada **Volcado Crudo** (`notas_crudas`) enriquecida con Glosario Comunitario de Barrio A-4 (`CAPS N° 23`, `Escuela Especial N° 45`, `INTA`, `NENI 2007`, `Escuela N° 809`, `EBY`) y sanitización de DNIs/nombres propios (Ley N° 25.326); interruptores de DDJJ de pólizas M10 y cuadros estadísticos opcionales; **Checklist Legal Preventivo** no bloqueante; barra unificada de 4 acciones (**Guardar Borrador**, **Ver en Modal**, **Imprimir A4**, **Aprobar y Descargar PDF**); reapertura auditada vía `window.SGIELModal` (`annual_report_reopenings`); y 3 ganchos visuales RNF-04 para Fase 2 (dictado por voz `es-AR`, galería semanal EXIF y adaptador multi-proveedor).

---

## 4. Diccionario de Datos y Modelo Relacional MySQL (3FN)

El motor de base de datos **MySQL 8.4** (`sgiel`) cuenta con **50 tablas base** (**47** tablas físicas de dominio tras las migraciones `001`–`048`, **2** tablas de control de semilla `seed_run`/`seed_owned` y **1** tabla ledger `schema_migrations`), **1 vista** (`certificado_apto_fisico`), **1 procedimiento almacenado** (`sgiel_migrate_018`), **69 claves foráneas**, **27 restricciones `UNIQUE`**, **31 `CHECK` constraints** y **22 Triggers de integridad**:

### Catálogo de Triggers en el Motor

| Nombre del Trigger | Tabla Afectada | Momento y Evento | Función de Negocio e Integridad |
| :--- | :--- | :--- | :--- |
| `trg_log_auditoria_no_delete` | `log_auditoria` | `BEFORE DELETE` | **RF-08 (Ley 25.326):** Aborta cualquier intento de eliminación física de auditoría con `SQLSTATE 45000`. |
| `trg_inmutabilidad_log_auditoria`| `log_auditoria` | `BEFORE UPDATE` | Impide la modificación o alteración de registros de auditoría existentes. |
| `trg_validar_y_congelar_liquidacion` | `liquidacion` | `BEFORE INSERT` | Congela la tarifa horaria histórica de la persona y valida ausencia de jornadas inconclusas. |
| `liquidacion_jornada_no_update` | `liquidacion_jornada` | `BEFORE UPDATE` | Garantiza la inmutabilidad del desglose histórico de horas de la liquidación. |
| `liquidacion_jornada_no_delete` | `liquidacion_jornada` | `BEFORE DELETE` | Impide la supresión de ítems de jornadas liquidadas. |
| `asignacion_version_no_update` | `asignacion_custodia_version` | `BEFORE UPDATE` | Garantiza inmutabilidad histórica de custodias docentes asignadas. |
| `asignacion_version_no_delete` | `asignacion_custodia_version` | `BEFORE DELETE` | Impide supresión de versiones de custodia. |
| `asistencia_evento_no_update` | `asistencia_evento` | `BEFORE UPDATE` | Registra de forma inmutable el evento de toma de asistencia y actor interviniente. |
| `asistencia_evento_no_delete` | `asistencia_evento` | `BEFORE DELETE` | Impide el borrado de evidencias de presentismo. |
| `poliza_version_no_update` | `poliza_seguro_version` | `BEFORE UPDATE` | Inmutabilidad de versiones históricas de seguros. |
| `poliza_version_no_delete` | `poliza_seguro_version` | `BEFORE DELETE` | Impide eliminación de historial de pólizas EBY. |
| `trg_impedir_delete_infante` | `infante` | `BEFORE DELETE` | Prohíbe borrado físico de infantes (obliga baja lógica con trazabilidad). |
| `annual_report_reopenings_no_update` | `annual_report_reopenings` | `BEFORE UPDATE` | Inmutabilidad de instantáneas oficiales previas a una reapertura de memoria anual (`032`). |
| `annual_report_reopenings_no_delete` | `annual_report_reopenings` | `BEFORE DELETE` | Impide la eliminación de historial de reaperturas de memoria anual (`032`). |
| `retiro_evento_no_update` | `retiro_evento` | `BEFORE UPDATE` | Inmutabilidad de eventos de registro y anulación de retiros anticipados (`033`). |
| `retiro_evento_no_delete` | `retiro_evento` | `BEFORE DELETE` | Impide la eliminación de eventos de retiro (`033`). |
| `retiro_no_delete` | `retiro_infante` | `BEFORE DELETE` | Impide el borrado físico de retiros anticipados (`033`). |
| `retiro_no_rewrite` | `retiro_infante` | `BEFORE UPDATE` | Preserva los campos de origen (`id_asistencia`, `id_asignacion`, `id_usuario`, `registrado_en`) ante anulación lógica (`033`). |
| `attachment_no_update` | `insurance_policy_attachment` | `BEFORE UPDATE` | Garantiza inmutabilidad de adjuntos probatorios de pólizas (`041`). |
| `attachment_no_delete` | `insurance_policy_attachment` | `BEFORE DELETE` | Impide la eliminación física de adjuntos probatorios de pólizas (`041`). |
| `report_attachment_no_update` | `report_attachment` | `BEFORE UPDATE` | Garantiza inmutabilidad de adjuntos directos de memoria anual (`043`). |
| `report_attachment_no_delete` | `report_attachment` | `BEFORE DELETE` | Impide la eliminación física de adjuntos directos de memoria anual (`043`). |

### Tablas Críticas y Columnas Canónicas

```
parametro_sistema (id, version, vacante_horas=120 [dinámico CAS], disponibilidad_horas=12, manana_inicio, manana_fin, tarde_inicio, tarde_fin, faltas_limite=3, tarifa_hora, alerta_seguro_dias=15, comedor_corte_turno_hora='13:00', kiosco_token_dias=30, ia_modelo='llama3.1:8b', ia_timeout_segundos=15, paginacion_filas=20)
memoria_anual_ia (id_memoria, anio_ejercicio, tipo_plantilla, periodo_mes, periodo_etiqueta, prompt_metricas_anonimas, notas_crudas, incluir_ddjj_polizas, incluir_cuadros_estadisticos, datos_complementarios_json, generado_fallback, borrador_generado_ollama, texto_final_editado, estado_documento, declaracion_revision_humana, aprobado_por_directora, fecha_hora_aprobacion, ruta_memoria_pdf, fecha_hora_descarte, descartado_por_directora, motivo_descarte)
personal_voluntario (id_voluntario, id_usuario, dni, nombre, apellido, funcion_operativa, pin_fichaje [bcrypt VARCHAR(255)], activo, tarifa_hora)
tutor_responsable (id_tutor, dni, nombre, apellido, parentesco, telefono_whatsapp, domicilio_barrio)
infante (id_infante, id_tutor, dni, nombre, apellido, fecha_nacimiento, estado_expediente ['Aspirante','Activo','Baja Logica'], escuela_contra_turno)
espacio_formativo (id_espacio, nombre_espacio, turno ['Manana','Tarde'], cupo_maximo, cupo_disponible, activo)
matricula (id_matricula, id_infante, id_espacio, ciclo_lectivo, fecha_alta, estado_matricula ['Vigente','Baja','Egresado'])
asistencia_infante (id_asistencia, id_matricula, id_asignacion_custodia, fecha, estado_presentismo ['Presente','Ausente','Justificado'], hora_registro)
retiro_infante (id_retiro, id_asistencia, id_asignacion, id_usuario, registrado_en, activo)
retiro_evento (id_evento, id_retiro, id_usuario, tipo ['Registro','Anulacion'], registrado_en, motivo)
annual_report_reopenings (id, report_id, year, version, report_json, reason, actor_id, reopened_at)
password_recovery_quota / password_recovery_state / password_recovery_request (control de recuperación web CU-03)
seed_run / seed_owned (control idempotente de carga local de semillas en sgiel)
jornada (id_jornada, id_voluntario, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada ['Abierta','Cerrada','Inconclusa','Regularizada','Anulada'], justificacion_directora)
alerta_sistema (id_alerta, tipo_alerta, prioridad ['Baja','Media','Critica'], mensaje, enlace_whatsapp_uri, leida, fecha_creacion)
ficha_medica (id_ficha, id_infante, grupo_sanguineo, factor_rh, peso_kg, talla_cm, derivacion_caps23, ultima_actualizacion)
alergia_infante (id_alergia, id_ficha, alergeno, severidad, menu_sustituto_indicado, activa)
apto_fisico (id_apto, id_ficha, profesional_firmante, matricula_profesional, fecha_emision, fecha_vencimiento, observaciones)
estudio_cardiograma (id_cardiograma, id_ficha, fecha_estudio, cardiologo_firmante, matricula_profesional, resultado_diagnostico, indicaciones_cuidado)
observacion_pedagogica (id_observacion, id_infante, id_usuario, observacion, fecha_hora)
certificado_apto_fisico [VISTA] (id_infante, nombre_completo, fecha_vencimiento, vigente)
```

---

## 5. Matriz de Trazabilidad de Requisitos (Requisitos vs Componentes)

| Req. | Descripción | Módulo | Rutas / Vistas | Modelos / Triggers MySQL |
| :--- | :--- | :---: | :--- | :--- |
| **RF-01** | Control FIFO y caducidad de vacantes | M7 | `/infantes/espera` | `VacancyReservations`, `parametro_sistema.vacante_horas` (120 hs def.) |
| **RF-02** | Fichaje DNI+PIN en pantalla táctil | M4 | `/fichaje`, `/terminal` | `KioskAttendance`, `KioskTerminal` (PIN temporal; PIN clásico bcrypt en compatibilidad) |
| **RF-03** | Regularización y cierre de jornadas | M4 | `/jornadas/inconclusas` | `bin/cron.php`, `JornadaController` |
| **RF-04** | Liquidación con tarifa congelada | M5 | `/liquidacion` | `trg_validar_y_congelar_liquidacion`, `WeeklyLiquidation` |
| **RF-05** | Control de pólizas seguro Convenio EBY | M10 | `/seguros` | `poliza_seguro_version`, `InsurancePolicy` (`alerta_seguro_dias` 15d def.) |
| **RF-06** | Generación de Memoria Anual con IA | M12 | `/redactor-asistente` | `AnnualReportAI`, Ollama (`ia_timeout_segundos` 15s def.) |
| **RF-07** | Supervisión humana obligatoria (*Human-in-the-loop*) | M12 | `/redactor-asistente/aprobar`, `/redactor-asistente/reabrir` | `AnnualReportAI`, `annual_report_reopenings` |
| **RF-08** | Inmutabilidad de auditoría (Ley 25.326) | M1 | `/auditoria`, `/auditoria/pdf` | `trg_log_auditoria_no_delete`, `trg_inmutabilidad_log_auditoria` |
| **RF-09** | Custodia docente previa y retiros auditados | M3/M7 | `/asignaciones`, `/asistencia/retiro` | `RoomShiftAssignment`, `asignacion_custodia_version`, `InfantDeparture` |
| **RF-10** | Disociación bromatológica comedor y salud preventiva | M8/M9 | `/comedor`, `/salud-preventiva` | `InfantAttendance`, `PreventiveHealthController` |

---

## 6. Verificación y Aprobación de Arquitectura

El diseño arquitectónico aquí documentado ha sido contrastado contra la totalidad de las **78 rutas** declaradas en [config/routes.php](../config/routes.php), las **38 tablas de dominio** de [database/schema.sql](../database/schema.sql) (y las **40 tablas base, 1 vista, 1 procedimiento `sgiel_migrate_018` y 18 triggers** de la base MySQL `sgiel`), el validador de diagramas (`node docs/diagramas/validar.mjs`) y la batería de pruebas automatizadas del repositorio.

### Verificación Multicapa (Modelo V y Pirámide de Testing)

- **Análisis estático:** `PHPStan` Nivel 5 (`phpstan.neon`) y verificación sintáctica `php -l`.
- **Pruebas formales (`PHPUnit` 11.5.58 + `Xdebug` 3.5.3):** 7 suites unitarias (`tests/phpunit/Unit/`) y 4 de integración (`tests/phpunit/Integration/`) con **22 tests y 131 assertions (100% PASS)**, midiendo cobertura exclusivamente sobre `controllers/`, `models/`, `services/` y `middleware/` ([`phpunit.xml`](../phpunit.xml)).
- **Corredor maestro aislado ([`tests/run-all.php`](../tests/run-all.php)):** 48 suites consolidadas tras el saneamiento de 37 archivos redundantes (`19 unit`, `10 http`, `16 browser` Playwright, `3 mysql` desechable) sin alterar la base productiva `sgiel` ni `log_auditoria`. Ver [`docs/testing/metodologia.md`](testing/metodologia.md) y [`docs/testing/inventario.md`](testing/inventario.md).
