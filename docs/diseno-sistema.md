# Documento de Arquitectura y Diseño de Software (SAD) — S.G.I.E.L.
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
        Kiosk["Terminal Kiosco Táctil UI-01 (DNI + PIN 4 dígitos)"]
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
        DB[(MySQL 8.4 InnoDB 3FN<br>38 Tablas App + 1 Vista / 18 Triggers)]
    end

    subgraph Integraciones["Microservicios Locales"]
        OllamaLocal["Ollama Local (http://127.0.0.1:11434 - Llama 3 / 15s Timeout)"]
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
| **Motor de Base de Datos** | **MySQL 8.4.3 LTS (InnoDB)** | Integridad transaccional ACID, Tercera Forma Normal (3FN), 49 claves foráneas nombradas, 23 `CHECK` constraints y **18 Triggers de auditoría e inmutabilidad** que aseguran que las reglas residan en el motor (propiedad de los datos por la institución). |
| **Acceso a Datos** | **PHP PDO (Prepared Statements)** | Prevención absoluta de inyecciones SQL (SQLi) mediante parámetros ligados fuertemente tipados (`PDO::PARAM_INT`, `PDO::PARAM_STR`). |
| **Frontend y Estilizado** | **HTML5 + TailwindCSS + CSS Variables** | Diseño responsivo adaptado a dispositivos móviles (asistencia en sala) y terminales táctiles institucionales. Paleta corporativa "Fotosíntesis" (#1E4D2B y #4A235A). |
| **Visualización Gráfica** | **SVG Puro Nativo (Offline-First)** | Dashboards estadísticos interactivos generados en SVG/HTML puro sin dependencia de librerías ni CDNs externos, asegurando operatividad total sin conexión a Internet. |
| **Motor de Documentos PDF** | **Dompdf 3.0** (`dompdf/dompdf ^3.0`) | Generación local de recibos de liquidación semanal y memorias anuales institucionales en formato vectorial A4 con paginación (`Página {PAGE_NUM} de {PAGE_COUNT}`). |
| **Inteligencia Artificial Local** | **Ollama Local (Llama 3)** | Asistente de redacción para la Memoria Anual mediante petición HTTP a loopback (`127.0.0.1:11434`), con timeout estricto de 15 s, validación humana obligatoria (*Human-in-the-loop*) y texto alternativo local ante desconexión. |
| **Automatización Programada** | **CLI Script (`bin/cron.php`)** | Procesamiento por lotes nocturno (23:59 hs): cierre de jornadas huérfanas, caducidad de vacantes FIFO a 120 hs, alertas de seguros a 15 días y cálculo de inasistencias reiteradas. |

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
- **M1: Seguridad, RBAC, Parámetros y Auditoría Inmutable (CU01–CU05, CU56):**
  - *Rutas:* `/login`, `/logout`, `/cambiar-contrasena`, `/configuracion`, `/auditoria`, `/auditoria/pdf`.
  - *Controladores y Modelos:* `AuthController`, `SettingsController`, `AuditLog`, `ParametroSistema`.
  - *Reglas en Motor:* Trigger `trg_log_auditoria_no_delete` (BEFORE DELETE aborta con `SQLSTATE 45000`) y `trg_inmutabilidad_log_auditoria` (BEFORE UPDATE aborta). Control de concurrencia optimista (CAS) mediante columna `version`.
- **M2: Padrón de Personal Voluntario (CU06–CU09, CU45):**
  - *Rutas:* `/personal`, `/personal/alta`, `/personal/editar`, `/personal/pin`, `/personal/ficha`.
  - *Controladores y Modelos:* `PersonnelController`, `PersonnelRegistrationController`, `PersonnelPinResetController`, `PersonalVoluntario`.
  - *Seguridad:* Autenticación en terminal desacoplada de cuenta web. PIN de 4 dígitos persistido exclusivamente mediante `password_hash` (bcrypt, 60 caracteres) en la columna `personal_voluntario.pin_fichaje`.

#### S2: Talento Humano y Asistencia
- **M3: Disponibilidad, Inasistencias y Custodia Ex-Ante (CU10–CU12):**
  - *Rutas:* `/disponibilidad`, `/ausencias`, `/ausencias/revision`, `/asignaciones`.
  - *Controladores y Modelos:* `AvailabilityController`, `NoticeOfAbsenceController`, `AssignmentController`, `RoomShiftAssignment`.
  - *Regla Crítica (RN-02 / RN-03):* Registro de asignación previo en `asignacion_sala_turno` y snapshot inmutable en `asignacion_custodia_version` antes de admitir toma de presentismo. Badge dinámico en menú para revisión de ausencias por Dirección.
- **M4: Terminal de Fichaje y Jornadas (CU13–CU15, CU40):**
  - *Rutas:* `/terminal`, `/fichaje`, `/jornadas/inconclusas`, `/jornadas/regularizar`.
  - *Controladores y Modelos:* `KioskController`, `JornadaController`, `KioskAttendance`, `KioskTerminal`.
  - *Mecanismo:* Cookie de sesión de terminal exclusiva `SGIEL_KIOSK` validada criptográficamente en base de datos. Pantalla táctil con reseteo de seguridad a los 3 segundos. Cierre de jornadas abiertas por `bin/cron.php` a las 23:59 hs (`estado_jornada = 'Inconclusa'`) y regularización directiva auditada.

#### S3: Liquidación y Familias
- **M5: Liquidación Semanal y Recibo PDF (CU16–CU17):**
  - *Rutas:* `/liquidacion`, `/liquidacion/emitir`, `/liquidacion/recibo`.
  - *Controladores y Modelos:* `LiquidationController`, `WeeklyLiquidation`, `services/PdfService`.
  - *Regla en Motor:* Trigger `trg_validar_y_congelar_liquidacion` y tabla de congelamiento `liquidacion_jornada`. Bloqueo absoluto de emisión si existen jornadas inconclusas en el período. Comprobante A4 institucional no fiscal generado con Dompdf 3.0.
- **M6: Tutores 1:N, Infantes y Espacios Formativos (CU18–CU21):**
  - *Rutas:* `/infantes`, `/tutores/alta`, `/tutores/editar`, `/salas`.
  - *Controladores y Modelos:* `InfantController`, `TutorController`, `SpaceController`, `InfantRegistry`.
  - *Esquema 3FN:* Un tutor puede registrar múltiples infantes a cargo sin duplicidad física (`domicilio_barrio`). Salas maternales y talleres con cupo máximo y disponible gestionado en `espacio_formativo`.

#### S4: Matrículas y Salud Integral
- **M7: Lista de Espera FIFO, Matrículas, Lotes y Asistencia (CU22–CU27, CU30, CU41, CU46–CU47):**
  - *Rutas:* `/infantes/espera`, `/infantes/matricular`, `/infantes/lote`, `/asistencia`.
  - *Controladores y Modelos:* `WaitingListController`, `MatriculationController`, `AttendanceController`, `BatchInfantManagementController`.
  - *Regla de Negocio:* Ventana parametrizable calibrada a **120 horas** (`parametro_sistema.vacante_horas = 120`). Expiración automatizada y promoción FIFO por `bin/cron.php`. Asistencia móvil bloqueada si no hay custodia activa asignada (RN-02).
- **M8: Expediente Clínico en 5 Entidades 3FN bajo Ley N° 25.326 (CU28–CU29, CU31–CU35, CU50, CU55):**
  - *Rutas:* `/infantes/legajo`, `/infantes/medica`, `/alertas/aptos-vencidos`, `/infantes/observaciones`.
  - *Controladores y Modelos:* `MedicalDossierController`, `ExpiredMedicalAlertController`, `PedagogicalObservationController`, `MedicalDossier`.
  - *Blindaje Legal:* Descomposición atómica en 5 tablas: `ficha_medica`, `vacuna_infante`, `alergia_infante`, `apto_fisico`, `estudio_cardiograma`. Observaciones pedagógicas normalizadas en `observacion_pedagogica`. Ocultamiento de diagnósticos e historias clínicas a perfiles docentes y de cocina.

#### S5: Nutrición y Marco Legal
- **M9: Tablero Bromatológico y Orden de Comedor (CU36, CU52):**
  - *Rutas:* `/comedor`, `/comedor/emitir`.
  - *Controladores y Modelos:* `DiningDashboardController`, `DiningDashboard`.
  - *Disociación Bromatológica (Ley N° 25.326):* Cálculo de raciones estándar vs dietas especiales para infantes presentes en el turno. La vista de cocina (`views/kitchen/index.php`) expone exclusivamente alérgenos registrados y dietas sustitutas sin revelar diagnósticos ni identidades familiares reservadas.
- **M10: Pólizas de Seguro Convenio EBY (CU37, CU48–CU49):**
  - *Rutas:* `/seguros`, `/seguros/guardar`, `/seguros/editar`.
  - *Controladores y Modelos:* `InsuranceController`, `InsurancePolicy`.
  - *Versionado:* Tabla `poliza_seguro_version` con respaldo JSON inmutable (triggers `BEFORE UPDATE` y `BEFORE DELETE`). Detección preventiva de vencimientos calibrada a **15 días** (`parametro_sistema.alerta_seguro_dias = 15`).

#### S6: Inteligencia Preventiva y Dirección
- **M11: Motor de Alertas Preventivas y WhatsApp Directo (CU38–CU41, CU50–CU51):**
  - *Rutas:* `/alertas`, `/alertas/resolver`.
  - *Controladores y Modelos:* `AlertController`, `SystemAlert`, `CronAutomations`, `WhatsAppContact`.
  - *Operación:* Bandeja centralizada de alertas con semáforos de criticidad, botón de resolución con token CSRF y registro en auditoría. Generación de enlaces preventivos de WhatsApp (`https://wa.me/...`) con mensajes cordiales, de acompañamiento y no punitivos.
- **M12: Dashboards Estadísticos Parametrizables y Memoria Anual con IA (CU42–CU44, CU53–CU54):**
  - *Rutas:* `/` (Dashboard Principal), `/memoria-anual`, `/memoria-anual/generar`, `/memoria-anual/aprobar`, `/memoria-anual/pdf`.
  - *Controladores y Modelos:* `DashboardController`, `AnnualReportController`, `AnnualReport`, `AnnualReportAI`.
  - *Características:* Filtros por rango de fechas y turno. 5 KPIs en vivo. **Dashboard 1:** Afluencia y cupos por espacio con barras SVG. **Dashboard 2:** Donut chart SVG de menús y gráfico de evolución horaria de voluntariado. Generación de informe institucional asistida por Ollama local (timeout 15s) con supervisión humana obligatoria (*Human-in-the-loop*) y descarte justificado.

---

## 4. Diccionario de Datos y Modelo Relacional MySQL (3FN)

El motor de base de datos **MySQL 8.4** cuenta en [database/schema.sql](../database/schema.sql) con **38 tablas físicas de aplicación** (40 en la base local incluyendo `seed_run`/`seed_owned` de semilla), **1 vista** (`certificado_apto_fisico`), **18 Triggers de integridad** y **23 `CHECK` constraints**:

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

### Tablas Críticas y Columnas Canónicas

```
parametro_sistema (id, version, vacante_horas=120, disponibilidad_horas=12, manana_inicio, manana_fin, tarde_inicio, tarde_fin, faltas_limite=3, tarifa_hora, alerta_seguro_dias=15, comedor_corte_turno_hora, kiosco_token_dias=30, ia_modelo='llama3', ia_timeout_segundos=15, paginacion_filas=20)
personal_voluntario (id_voluntario, id_usuario, dni, nombre, apellido, funcion_operativa, pin_fichaje [bcrypt VARCHAR(255)], activo, tarifa_hora)
tutor_responsable (id_tutor, dni, nombre, apellido, parentesco, telefono_whatsapp, domicilio_barrio)
infante (id_infante, id_tutor, dni, nombre, apellido, fecha_nacimiento, estado_expediente ['Aspirante','Activo','Baja Logica'], escuela_contra_turno)
espacio_formativo (id_espacio, nombre_espacio, turno ['Manana','Tarde'], cupo_maximo, cupo_disponible, activo)
matricula (id_matricula, id_infante, id_espacio, ciclo_lectivo, fecha_alta, estado_matricula ['Vigente','Baja','Egresado'])
asistencia_infante (id_asistencia, id_matricula, id_asignacion_custodia, fecha, estado_presentismo ['Presente','Ausente','Justificado'], hora_registro)
jornada (id_jornada, id_voluntario, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada ['Abierta','Cerrada','Inconclusa','Regularizada','Anulada'])
alerta_sistema (id_alerta, tipo_alerta, prioridad ['Baja','Media','Alta'], mensaje, enlace_whatsapp_uri, leida, fecha_creacion)
ficha_medica (id_ficha, id_infante, grupo_sanguineo, factor_rh, peso_kg, talla_cm, derivacion_caps23, ultima_actualizacion)
alergia_infante (id_alergia, id_ficha, alergeno, severidad, menu_sustituto_indicado, activa)
apto_fisico (id_apto, id_ficha, fecha_emision, fecha_vencimiento, observaciones)
estudio_cardiograma (id_estudio, id_ficha, fecha_estudio, informe_resumido, profesional_interviniente)
observacion_pedagogica (id_observacion, id_infante, id_usuario, observacion, fecha_hora)
```

---

## 5. Matriz de Trazabilidad de Requisitos (Requisitos vs Componentes)

| Req. | Descripción | Módulo | Rutas / Vistas | Modelos / Triggers MySQL |
| :--- | :--- | :---: | :--- | :--- |
| **RF-01** | Control FIFO y caducidad de vacantes | M7 | `/infantes/espera` | `WaitingList`, `VacancyReservations` (120 hs) |
| **RF-02** | Fichaje DNI+PIN en pantalla táctil | M4 | `/fichaje`, `/terminal` | `KioskAttendance`, `KioskTerminal` (PIN bcrypt) |
| **RF-03** | Regularización y cierre de jornadas | M4 | `/jornadas/inconclusas` | `bin/cron.php`, `JornadaController` |
| **RF-04** | Liquidación con tarifa congelada | M5 | `/liquidacion` | `trg_validar_y_congelar_liquidacion`, `WeeklyLiquidation` |
| **RF-05** | Control de pólizas seguro Convenio EBY | M10 | `/seguros` | `poliza_seguro_version`, `InsurancePolicy` (15 días) |
| **RF-06** | Generación de Memoria Anual con IA | M12 | `/memoria-anual` | `AnnualReportAI`, Ollama local (timeout 15s) |
| **RF-07** | Supervisión humana obligatoria (*Human-in-the-loop*) | M12 | `/memoria-anual/aprobar` | `AnnualReport::approve()`, descarte justificado |
| **RF-08** | Inmutabilidad de auditoría (Ley 25.326) | M1 | `/auditoria`, `/auditoria/pdf` | `trg_log_auditoria_no_delete`, `trg_inmutabilidad_log_auditoria` |
| **RF-09** | Custodia docente previa (*Ex-ante*) | M3 | `/asignaciones` | `RoomShiftAssignment`, `asignacion_custodia_version` |
| **RF-10** | Disociación bromatológica comedor | M9 | `/comedor` | `DiningDashboard`, `views/kitchen/index.php` |

---

## 6. Verificación y Aprobación de Arquitectura

El diseño arquitectónico aquí documentado ha sido contrastado contra la totalidad de las 47 rutas de [config/routes.php](../config/routes.php), las 38 tablas de [database/schema.sql](../database/schema.sql) y respaldado por la ejecución exitosa de la batería de pruebas automatizadas certificada en [storage/test_plan_evidence.json](../storage/test_plan_evidence.json).
