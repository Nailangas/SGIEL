# Nota de Presentación del Proyecto — S.G.I.E.L.

> **Sistema:** Sistema de Gestión Integral "Esperanza de Luz" (S.G.I.E.L.)  
> **Institución Beneficiaria:** Fundación Social y Educativa "Esperanza de Luz" (Barrio A-4, Posadas, Misiones)  
> **Metodología:** Proceso Unificado (Unified Process) — Documentación Encadenada  
> **Fuente de Verdad de Datos:** [`database/schema.sql`](../../database/schema.sql) + migraciones `001`–`048` (MySQL 8.4, 3FN)

---

## 1. Introducción y Justificación

La **Fundación Social y Educativa "Esperanza de Luz"** brinda contención integral a infantes en situación de vulnerabilidad social en el Barrio A-4 de Posadas, Misiones, operando un Jardín Maternal (*"Rayito de Luz"*) y talleres formativos/comunitarios bajo convenio con la **Entidad Binacional Yacyretá (EBY)** y fiscalización de la **Dirección General de Personas Jurídicas y Registro Público (DGPJRP)** de Misiones.

### Problemática Abordada
Antes de la sistematización, la gestión cotidiana presentaba cuellos de botella críticos:
1. **Fragmentación operativa:** Legajos infantiles, fichas médicas, planillas de asistencia, disponibilidad de voluntarios y pólizas de seguro convivían en registros en papel o planillas aisladas sin integridad referencial.
2. **Riesgo en la cadena de custodia:** La asignación de auxiliares a salas y turnos carecía de trazabilidad inmutable previa a la toma de asistencia o al retiro anticipado de infantes.
3. **Exposición de datos sensibles:** El personal operativo y de cocina necesitaba conocer alertas alimentarias (alergias/menús sustitutos) sin acceder a diagnósticos clínicos confidenciales amparados por la **Ley N.º 25.326** (Protección de Datos Personales) y la **Ley N.º 26.529** (Derechos del Paciente).
4. **Carga administrativa y cumplimiento legal:** La elaboración de informes mensuales EBY, la Memoria Anual DGPJRP (Disposición N.º 25/2025 y ODS Agenda 2030 Disposición N.º 664/2022) y la liquidación semanal de horas de voluntariado demandaban horas de consolidación manual propensas a error.

### Valor Diferencial de S.G.I.E.L.
- **Trazabilidad Ex-Ante e Inmutabilidad:** Triggers MySQL y tablas de eventos/versiones append-only (`log_auditoria`, `asistencia_evento`, `retiro_evento`, `asignacion_custodia_version`, `poliza_seguro_version`, `liquidacion_jornada`, `annual_report_reopenings`) garantizan no repudio.
- **Arquitectura Offline-First y Privacidad por Diseño:** Opera en red local (LAN) con PHP 8.2+ nativo y MySQL 8.4 sin dependencias externas obligatorias, anonimizando toda información personal (cero PII) antes de consultar modelos de IA local (**Ollama**) con fallback determinístico offline y supervisión humana obligatoria (*Human-in-the-loop*).
- **Parametrización Dinámica en Tiempo Real:** Los umbrales institucionales (`parametro_sistema`) se ajustan desde la interfaz web con control de concurrencia optimista (CAS) sin modificar código fuente.

---

## 2. Objetivos del Proyecto

### Objetivos Generales
- **OBJ-01:** Centralizar y digitalizar la gestión integral de personal voluntario, infantes, tutores, asistencia, salud preventiva, comedor y marco legal de la Fundación "Esperanza de Luz" sobre un modelo relacional normalizado en Tercera Forma Normal (3FN).
- **OBJ-02:** Garantizar la trazabilidad jurídica, sanitaria y administrativa de cada operación institucional mediante controles de acceso basados en roles (RBAC), cadena de custodia ex-ante y registros históricos inmutables.
- **OBJ-03:** Automatizar los controles preventivos no punitivos y asistir a la Dirección en la redacción de documentación oficial (EBY / DGPJRP) manteniendo supervisión humana obligatoria y cumplimiento estricto de la Ley N.º 25.326.

### Objetivos Específicos
- **OBJ-04:** Implementar autenticación segura (`bcrypt`), gestión de sesiones, protección CSRF, recuperación de contraseña por OTP de un solo uso y auditoría inmutable consultable y exportable a PDF.
- **OBJ-05:** Gestionar el ciclo de vida del personal voluntario (alta, baja lógica, reactivación, disponibilidad, avisos de inasistencia, asignación a salas/turnos, fichaje en terminal autorizada con PIN temporal/bcrypt, regularización de jornadas y liquidación semanal con tarifa congelada en recibo PDF A4).
- **OBJ-06:** Administrar el padrón de tutores responsables (1:N), espacios formativos con control de cupos, lista de espera FIFO con vencimiento automático de vacantes, matrículas, movimientos en lote, legajo integral y observaciones pedagógicas append-only.
- **OBJ-07:** Registrar la asistencia diaria de infantes vinculada a una custodia activa, los retiros anticipados auditados y la emisión de órdenes de comedor con separación de raciones estándar y especiales por alergia sin exponer diagnósticos reservados.
- **OBJ-08:** Mantener el expediente clínico infantil descompuesto en 5 entidades 3FN (ficha médica basal, vacunas por dosis, alergias, aptos físicos y cardiogramas) y el ciclo completo de pólizas de seguro EBY (versionado, adjuntos probatorios e incidencias).
- **OBJ-09:** Ejecutar controles preventivos automáticos (seguros por vencer, inasistencias reiteradas, omisión de asistencia, aptos vencidos, cierre nocturno de jornadas, vencimiento FIFO) y asistir mediante IA local (Ollama) / plantillas legales la generación, edición, aprobación, reapertura auditada y exportación PDF foliada de documentos institucionales.

---

## 3. Requisitos de Información

| ID | Requisito de Información | Entidades SQL Principales |
| :--- | :--- | :--- |
| **RI-01** | Identidad, credenciales web, roles, recuperación de cuenta y bitácora inmutable de acciones. | `usuario`, `rol`, `password_recovery_quota`, `password_recovery_state`, `password_recovery_request`, `log_auditoria` |
| **RI-02** | Parámetros operativos configurables con control de versión optimista (CAS) y parámetros auxiliares. | `parametro_sistema`, `parametro_operativo_extra` |
| **RI-03** | Padrón de personal voluntario, especialidades de auxiliares, disponibilidad semanal, avisos de inasistencia y asignaciones de custodia (habituales y versionadas). | `personal_voluntario`, `auxiliar_sala`, `disponibilidad_auxiliar`, `aviso_inasistencia`, `asignacion_sala_turno`, `asignacion_habitual_sala`, `asignacion_custodia_version` |
| **RI-04** | Terminales habilitadas de fichaje, tokens temporales de verificación, jornadas laborales y liquidaciones semanales con detalle congelado. | `dispositivo_fichaje`, `fichaje_verificacion_token`, `jornada`, `liquidacion`, `liquidacion_jornada` |
| **RI-05** | Tutores responsables, infantes, espacios formativos, lista de espera FIFO, matrículas y observaciones pedagógicas. | `tutor_responsable`, `infante`, `espacio_formativo`, `lista_espera`, `matricula`, `observacion_pedagogica` |
| **RI-06** | Asistencia diaria de infantes con proveniencia de custodia, retiros anticipados y órdenes de comedor. | `asistencia_infante`, `asistencia_evento`, `retiro_infante`, `retiro_evento`, `orden_comedor` |
| **RI-07** | Expediente clínico infantil 3FN: ficha basal, vacunas, alergias, aptos físicos (y vista derivada) y cardiogramas. | `ficha_medica`, `vacuna_infante`, `alergia_infante`, `apto_fisico`, `certificado_apto_fisico` (vista), `estudio_cardiograma` |
| **RI-08** | Pólizas de seguro EBY, histórico versionado, adjuntos probatorios inmutables e incidencias/reclamos. | `poliza_seguro`, `poliza_seguro_version`, `insurance_policy_attachment`, `insurance_incident` |
| **RI-09** | Alertas preventivas del sistema, borradores/documentos de Memoria Anual e informes EBY/DGPJRP, reaperturas auditadas, adjuntos y selecciones de evidencia. | `alerta_sistema`, `memoria_anual_ia`, `annual_report_reopenings`, `report_attachment`, `report_attachment_selection`, `report_evidence`, `report_incident_selection` |

---

## 4. Arquitectura Modular (Módulos Funcionales y No Funcionales)

### Módulos Funcionales (`MOD-F-xx`)
El sistema se organiza en **6 Subsistemas** y **12 Módulos Operativos Funcionales**:

| Código | Subsistema | Nombre del Módulo | Casos de Uso Asociados |
| :--- | :--- | :--- | :--- |
| **MOD-F-01** | S1: Seguridad y Gobernanza | Seguridad, RBAC, Parámetros y Auditoría Inmutable | CU-01, CU-02, CU-03, CU-04, CU-05, CU-56 |
| **MOD-F-02** | S1: Seguridad y Gobernanza | Padrón de Personal Voluntario | CU-06, CU-07, CU-08, CU-09, CU-45 |
| **MOD-F-03** | S2: Talento Humano y Asistencia | Disponibilidad, Inasistencias y Custodia Ex-Ante | CU-10, CU-11, CU-12 |
| **MOD-F-04** | S2: Talento Humano y Asistencia | Terminal de Fichaje y Jornadas | CU-13, CU-14, CU-15, CU-40 |
| **MOD-F-05** | S3: Liquidación y Familias | Liquidación Semanal y Recibo PDF | CU-16, CU-17 |
| **MOD-F-06** | S3: Liquidación y Familias | Tutores 1:N, Infantes y Espacios Formativos | CU-18, CU-19, CU-20, CU-21 |
| **MOD-F-07** | S4: Matrículas y Salud Integral | Lista de Espera FIFO, Matrículas, Lotes y Asistencia | CU-22, CU-23, CU-24, CU-25, CU-26, CU-27, CU-28, CU-29, CU-30, CU-41, CU-46, CU-47, CU-55 |
| **MOD-F-08** | S4: Matrículas y Salud Integral | Expediente Clínico 3FN (Ley N.º 25.326) | CU-31, CU-32, CU-33, CU-34, CU-35, CU-50 |
| **MOD-F-09** | S5: Nutrición y Marco Legal | Tablero Bromatológico y Orden de Comedor | CU-36, CU-52 |
| **MOD-F-10** | S5: Nutrición y Marco Legal | Pólizas de Seguro Convenio EBY, Adjuntos e Incidencias | CU-37, CU-48, CU-49 |
| **MOD-F-11** | S6: Inteligencia y Dirección | Motor de Alertas Preventivas y WhatsApp Directo | CU-38, CU-39, CU-51 |
| **MOD-F-12** | S6: Inteligencia y Dirección | Dashboards Estadísticos y Secretario IA Local (Nivel 1) | CU-42, CU-43, CU-44, CU-53, CU-54 |

### Módulos No Funcionales / Transversales (`MOD-NF-xx`)

| Código | Nombre | Responsabilidad Transversal |
| :--- | :--- | :--- |
| **MOD-NF-01** | Seguridad, Criptografía y Control de Acceso | Sesiones `HttpOnly`/`SameSite=Lax`, middleware RBAC (`AuthMiddleware`, `AdminAccessPolicy`, `DirectorPolicy`), tokens CSRF, hashes `bcrypt` y `SHA-256`. |
| **MOD-NF-02** | Integridad, Inmutabilidad y Concurrencia | Triggers MySQL anti-borrado/anti-modificación, restricciones `CHECK`/`UNIQUE`/`FK`, concurrencia optimista CAS (`parametro_sistema.version`) y ledger `schema_migrations`. |
| **MOD-NF-03** | Generación Documental, Correo y Offline-First | Renderizado PDF A4 con Dompdf (`PdfService`, `EvidenceAppendix`), transporte SMTP/outbox (`MailTransport`), gráficos SVG nativos y fallback determinístico offline de IA. |
| **MOD-NF-04** | Automatización CLI y Calidad Continua | Tareas programadas (`bin/cron.php` / `CronAutomations`), pruebas automatizadas (48 suites + PHPUnit 11 + Playwright) y análisis estático PHPStan Nivel 5. |

---

## 5. Actores del Sistema y Matriz Preliminar de Alcance

### Actores y Roles

| Actor | Rol Técnico / Contexto | Responsabilidad Principal |
| :--- | :--- | :--- |
| **Directora** | `SuperAdmin` (autenticada) | Gobierno total del sistema: configuración CAS, padrón de personal, asignaciones, liquidaciones, matrículas, legajo clínico completo, comedor, pólizas EBY, alertas, auditoría y aprobación/reapertura de documentos institucionales. |
| **Auxiliar de Sala** | `Personal Pedagogico` (autenticado) | Gestión de su disponibilidad y avisos de inasistencia, consulta de infantes, observaciones pedagógicas, toma de asistencia y retiros anticipados en salas asignadas, y consulta preventiva disociada (`/salud-preventiva`). |
| **Personal Voluntario (Kiosco)** | `Personal Voluntario` en terminal autorizada (`/fichaje`) | Registro de entrada y salida diaria en terminal habilitada mediante DNI y PIN temporal enviado por correo (o confirmación móvil autorizada). |
| **Tutor Responsable (Externo)** | Acceso público acotado por token (`/vacante/responder`) | Confirmación o rechazo de vacante asignada desde lista de espera FIFO mediante enlace/token único temporal. |
| **Sistema / Cron (`bin/cron.php`)** | Actor automático temporal (`CronAutomations`) | Cierre nocturno de jornadas sin salida, expiración de vacantes FIFO, alertas de pólizas por vencer, inasistencias reiteradas, omisión de asistencia y aptos físicos vencidos. |

### Matriz Preliminar de Alcance (56 Casos de Uso)

| Módulo | Casos de Uso | Actores Habilitados |
| :--- | :--- | :--- |
| **MOD-F-01** | CU-01, CU-02, CU-03, CU-04, CU-05, CU-56 | Directora, Auxiliar de Sala (CU-01, CU-02, CU-03, CU-56 propio) |
| **MOD-F-02** | CU-06, CU-07, CU-08, CU-09, CU-45 | Directora |
| **MOD-F-03** | CU-10, CU-11, CU-12 | Auxiliar de Sala (CU-10, CU-11), Directora (CU-11 revisión, CU-12) |
| **MOD-F-04** | CU-13, CU-14, CU-15, CU-40 | Personal Voluntario en Terminal (CU-13, CU-14), Directora (CU-15), Sistema/Cron (CU-40) |
| **MOD-F-05** | CU-16, CU-17 | Directora |
| **MOD-F-06** | CU-18, CU-19, CU-20, CU-21 | Directora, Auxiliar de Sala (CU-18) |
| **MOD-F-07** | CU-22..CU-30, CU-41, CU-46, CU-47, CU-55 | Directora, Auxiliar de Sala (según permisos), Tutor (CU-23 vía token), Sistema/Cron (CU-41) |
| **MOD-F-08** | CU-31, CU-32, CU-33, CU-34, CU-35, CU-50 | Directora (escritura/lectura clínica), Auxiliar (lectura preventiva), Sistema/Cron (CU-50) |
| **MOD-F-09** | CU-36, CU-52 | Directora |
| **MOD-F-10** | CU-37, CU-48, CU-49 | Directora |
| **MOD-F-11** | CU-38, CU-39, CU-51 | Sistema/Cron, Directora |
| **MOD-F-12** | CU-42, CU-43, CU-44, CU-53, CU-54 | Directora |
