# Relevamiento y Especificación de Requisitos de Software (SRS) — S.G.I.E.L.

> **Evolución de implementación:** el flujo actual usa DNI y PIN temporal en terminal autorizada, sin QR ni fichaje móvil; consulte el [manual](manual-usuario.md). Las declaraciones originales de requisitos se preservan como historia.
**Sistema de Gestión Integral "Esperanza de Luz"**  
**Cátedra:** Proyecto de Software / Trabajo Final de Grado (FCEQyN - UNaM)  
**Metodología:** Proceso Unificado (Unified Process - UP)  
**Versión de Especificación:** 2.1 (Actualizada sobre Código Fuente y Esquema MySQL 8.4 Vivo tras migraciones `001`–`048`)  
**Fecha de Emisión:** Diciembre 2026  

---

## 1. Introducción y Propósito

El presente documento de **Especificación de Requisitos de Software (SRS)** consolida las necesidades funcionales, no funcionales y reglas de negocio del Sistema S.G.I.E.L., desarrollado para la Fundación Social y Educativa "Esperanza de Luz" (Posadas, Misiones). Define el alcance completo de los **6 Subsistemas**, **12 Módulos Operativos** y **56 Casos de Uso (CU)** certificados y verificados en código.

---

## 2. Organización en 6 Subsistemas y 12 Módulos Operativos

```mermaid
classDiagram
    class S1_Seguridad_Gobernanza {
        +M1: Acceso, RBAC, Auditoría y Parámetros
        +M2: Padrón de Personal Voluntario
    }
    class S2_Talento_Humano_Asistencia {
        +M3: Disponibilidad, Inasistencias y Custodia Ex-Ante
        +M4: Terminal de Fichaje y Jornadas
    }
    class S3_Liquidacion_Familias {
        +M5: Liquidación Semanal y Recibo PDF
        +M6: Tutores 1:N, Infantes y Espacios
    }
    class S4_Matriculas_Salud {
        +M7: Espera FIFO, Matrículas y Asistencia
        +M8: Expediente Clínico 3FN Ley 25.326
    }
    class S5_Nutricion_MarcoLegal {
        +M9: Tablero Bromatológico Comedor
        +M10: Pólizas Seguro Convenio EBY
    }
    class S6_Inteligencia_Direccion {
        +M11: Alertas Preventivas y WhatsApp Directo
        +M12: Dashboards Estadísticos y Memoria IA
    }
```

### Detalle por Subsistema

### S1: Subsistema de Seguridad y Gobernanza
- **M1: Seguridad, RBAC, Parámetros y Auditoría Inmutable**
  - *Casos de Uso:* CU01 (Iniciar sesión), CU02 (Cerrar sesión), CU03 (Recuperar contraseña web), CU04 (Configurar parámetros del sistema), CU05 (Consultar auditoría inmutable), CU56 (Restablecer administrativamente cuenta web).
  - *Reglas Críticas:* Control de concurrencia optimista (CAS mediante columna `version`) y registro obligatorio antes/después en `log_auditoria` al modificar parámetros desde `/configuracion`; autodetección dinámica de modelos locales de Ollama consultando `http://127.0.0.1:11434/api/tags` (timeout de 2 s) con catálogo base compatible de respaldo (`llama3.1:8b`, `qwen2.5:7b`, `llama3.2:3b`, `mistral:7b`) en `parametro_sistema.ia_modelo`; auditoría append-only física con aborto en motor MySQL (`trg_log_auditoria_no_delete` y `trg_inmutabilidad_log_auditoria`).
- **M2: Padrón de Personal Voluntario**
  - *Casos de Uso:* CU06 (Buscar personal voluntario), CU07 (Registrar personal voluntario), CU08 (Modificar personal voluntario), CU09 (Dar de baja personal voluntario), CU45 (Restablecer PIN de fichaje).
  - *Reglas Críticas:* Separación funcional docente vs operativa; los PINs de 4 dígitos se almacenan exclusivamente como hash `bcrypt` (60 caracteres, nunca en texto plano) en `personal_voluntario.pin_fichaje`.

### S2: Subsistema de Talento Humano y Asistencia
- **M3: Disponibilidad, Inasistencias y Custodia Ex-Ante**
  - *Casos de Uso:* CU10 (Registrar disponibilidad de auxiliar), CU11 (Informar inasistencia con justificación), CU12 (Asignar auxiliar a sala y turno — Tablero UI-02).
  - *Reglas Críticas (RN-02 / RN-03):* Guarda física condicionada a asignación previa registrada de auxiliar de sala titular o suplente.
- **M4: Terminal de Fichaje y Jornadas**
  - *Casos de Uso:* CU13 (Registrar entrada en terminal UI-01), CU14 (Registrar salida en terminal UI-01), CU15 (Resolver jornada inconclusa), CU40 (Cierre nocturno automático de jornadas).
  - *Reglas Críticas:* Autenticación DNI + PIN 4 dígitos en terminal táctil; reseteo visual en 3 s; cierre automático a las 23:59 hs por `bin/cron.php`.

### S3: Subsistema de Liquidación y Familias
- **M5: Liquidación Semanal y Recibo PDF**
  - *Casos de Uso:* CU16 (Liquidar honorarios semanales), CU17 (Generar recibo de liquidación en PDF A4).
  - *Reglas Críticas:* Bloqueo estricto por jornadas inconclusas; congelamiento histórico de la tarifa horaria en `liquidacion_jornada.tarifa_aplicada`; comprobante no fiscal A4 emitido con Dompdf 3.0.
- **M6: Tutores 1:N, Infantes y Espacios Formativos**
  - *Casos de Uso:* CU18 (Buscar infante), CU19 (Registrar tutor responsable), CU20 (Modificar tutor responsable), CU21 (Registrar sala o taller formativo).
  - *Reglas Críticas:* Relación 1:N Tutor-Infante sin duplicaciones (`domicilio_barrio`); gestión de cupos protegidos en motor.

### S4: Subsistema de Matrículas y Salud Integral
- **M7: Lista de Espera FIFO, Matrículas, Lotes, Asistencia y Retiros Anticipados**
  - *Casos de Uso:* CU22 (Inscribir en lista de espera), CU23 (Confirmar vacante asignada), CU24 (Matricular infante en sala), CU26 (Dar de baja infante), CU27 (Trasladar en lote), CU30 (Toma de asistencia móvil UI-03), CU41 (Vencer vacante no confirmada según `vacante_horas`), CU46 (Baja en lote), CU47 (Reactivar matrículas).
  - *Reglas Críticas:* Cola FIFO con ventana de confirmación dinámica desde `parametro_sistema.vacante_horas` (120 horas por defecto); toma de asistencia bloqueada a sala/turno con custodia activa; registro de retiros anticipados y su eventual anulación por Dirección con trazabilidad inmutable en `retiro_infante` y `retiro_evento` (migración `033`).
- **M8: Expediente Clínico en 5 Entidades 3FN (Ley N° 25.326)**
  - *Casos de Uso:* CU28 (Consultar legajo), CU29 (Consultar responsable a cargo), CU31 (Datos basales de ficha médica), CU32 (Registrar vacuna), CU33 (Registrar alergia alimentaria), CU34 (Registrar apto físico), CU35 (Registrar estudio cardiológico), CU50 (Alerta de apto vencido), CU55 (Observaciones pedagógicas normalizadas).
  - *Reglas Críticas:* Descomposición atómica 3FN en 5 tablas independientes más la vista derivada `certificado_apto_fisico`; diagnósticos clínicos reservados a la Dirección (el Auxiliar accede únicamente a vistas preventivas disociadas en `/salud-preventiva`).

### S5: Subsistema de Nutrición y Marco Legal
- **M9: Tablero Bromatológico y Orden de Comedor**
  - *Casos de Uso:* CU36 (Emitir orden de comedor con alertas alimentarias), CU52 (Consultar tablero de comedor UI-04).
  - *Reglas Críticas (Ley N° 25.326):* Cálculo de raciones estándar vs especiales gobernado por `parametro_sistema.comedor_corte_turno_hora` (`13:00` hs por defecto); tablero `/comedor` restringido a la Directora activa sin exponer diagnósticos clínicos reservados en alertas alimentarias.
- **M10: Pólizas de Seguro Convenio EBY, Adjuntos Probatorios e Incidencias**
  - *Casos de Uso:* CU37 (Registrar póliza de seguro), CU48 (Modificar póliza), CU49 (Renovar póliza), más gestión documental probatoria (`/seguros/adjuntos`) e incidencias/reclamos (`/seguros/incidencias`).
  - *Reglas Críticas:* Versionado histórico inmutable en `poliza_seguro_version`; detección preventiva calibrada dinámicamente mediante `parametro_sistema.alerta_seguro_dias` (15 días por defecto); adjuntos probatorios inmutables en `insurance_policy_attachment` (máximo 10 por póliza, PDF/PNG/JPEG, hasta 5 MiB, triggers `BEFORE UPDATE`/`BEFORE DELETE`); registro de incidentes, reclamos y novedades administrativas en `insurance_incident` (`created_at`/`updated_at` auditados).
  - Las imágenes PNG/JPEG de pólizas y adjuntos directos de informes admiten hasta 12.000 píxeles por lado y 64.000.000 píxeles en total; PDF no tiene este límite. Se inspeccionan metadatos, se conserva el original sin recodificación y no se garantiza la integridad completa de la imagen. El presupuesto permite imágenes habituales de documentos móviles (por ejemplo, 8.000 × 8.000) y limita la superficie declarada para procesamiento posterior; no demuestra una vulnerabilidad ni garantiza memoria suficiente para decodificar. Una imagen RGBA de 64 millones de píxeles podría requerir aproximadamente 244 MiB solo para píxeles, sin contar otros gastos; la validación actual no realiza esa asignación.

### S6: Subsistema de Inteligencia Preventiva y Dirección
- **M11: Motor de Alertas Preventivas y WhatsApp Directo**
  - *Casos de Uso:* CU38 (Alerta por seguro por vencer), CU39 (Alerta por inasistencias reiteradas según `faltas_limite`), CU51 (Alerta por omisión de asistencia de sala).
  - *Reglas Críticas:* Notificaciones no punitivas con generación de enlace WhatsApp (`https://wa.me/...`); bandeja centralizada `/alertas` con filtros y resolución auditada por CSRF.
- **M12: Dashboards Estadísticos Parametrizables y Redactor Asistente (Nivel 1)**
  - *Casos de Uso:* CU42 (Generar borrador institucional con IA local y plantillas legales), CU43 (Aprobar documento oficial con supervisión humana), CU44 (Descargar documento oficial en PDF A4 foliado), CU53 (Revisar y editar borrador), CU54 (Descartar borrador justificado), más reapertura auditada T11 (`/redactor-asistente/reabrir`).
  - *Reglas Críticas:*
    1. Dashboards estadísticos parametrizables con gráficos SVG nativos offline (afluencia, cupos, raciones y horas de voluntariado).
    2. **6 Plantillas Legales Oficiales** (migración `034`): informes mensuales EBY Jardín Maternal *"Rayito de Luz"* y Cooperación Mutua (desmalezamiento y limpieza, desglose Semanas 1–5); Memoria Anual Institucional DGPJRP Misiones / EBY con apartado obligatorio de **ODS Agenda 2030 (Disposición N° 664/2022)**; Acta de Convocatoria del Consejo, Circular de Notificación y Acta de Reunión Anual Especial conforme al **Art. 9° de la Disposición N° 25/2025 DGPJRP Misiones** (plazos de 15 días hábiles previos/posteriores mediante Portal Web a distancia).
    3. **Volcado Crudo + Glosario Comunitario + Cero PII (Ley N° 25.326):** expansión semántica automática de notas libres de Dirección utilizando el Glosario Comunitario de Barrio A-4 (`CAPS N° 23`, `Escuela Especial N° 45`, `INTA`, `NENI 2007`, `Escuela N° 809`, `EBY` Personería Jurídica `A-3288`), redactando DNIs y nombres propios de infantes/tutores/personal antes de invocar Ollama (`ia_modelo` completo con tag e `ia_timeout_segundos` dinámico, 15s por defecto) y activando fallback determinístico offline sin HTTP 500 si Ollama no responde.
    4. **Interruptores opcionales y Checklist Legal Preventivo:** inclusión seleccionable de DDJJ de Indemnidad y estado real de las 3 pólizas EBY (`poliza_seguro` / `poliza_seguro_version`, M10) y cuadros estadísticos operativos opcionales; alertas preventivas no bloqueantes sobre pólizas vencidas/por vencer, notas mensuales vacías o fechas de reunión DGPJRP a menos de 15 días hábiles.
    5. **Reapertura auditada (`annual_report_reopenings`, migración `032`), Evidencias/Incidencias (`041`–`046`) y ganchos Nivel 2:** bloqueo de edición directa en `Aprobado Oficial`, reapertura modal con motivo obligatorio, selección explícita por época de evidencias de póliza (`report_evidence`), adjuntos directos inmutables (`report_attachment` + `report_attachment_selection`) e incidencias ordenadas (`report_incident_selection`) para anexos PDF foliados (`EvidenceAppendix`), y 3 ganchos visuales preparados para Fase 2 (**RNF-04**: dictado por voz `es-AR`, galería semanal EXIF Semanas 1–5 y adaptador multi-proveedor).

---

## 3. Parametrización Dinámica en Tiempo Real (`parametro_sistema`)

Todos los umbrales operativos residen en la tabla `parametro_sistema` (`id = 1`) y **no son constantes rígidas en el código**. La Directora activa puede modificarlos en tiempo real desde la interfaz web (`/configuracion`), protegidos por validación estricta de rangos, **control de concurrencia optimista CAS** (columna `version`) y registro obligatorio del estado anterior y posterior en `log_auditoria`:

| Parámetro | Valor por Defecto | Rango / Formato Válido | Función Operativa Dinámica |
| :--- | :---: | :---: | :--- |
| `vacante_horas` | **120 horas** (5 días) | Entero `1`–`9999` | Ventana de confirmación de vacante para tutores antes de la expiración y promoción automática FIFO (`VacancyReservations` / `bin/cron.php`). |
| `alerta_seguro_dias` | **15 días** | Entero `1`–`365` | Días de anticipación con los que `CronAutomations` emite alerta crítica por vencimiento de póliza EBY. |
| `faltas_limite` | **3 inasistencias** | Nulo o entero `1`–`9999` | Umbral de ausencias injustificadas (`HAVING total_faltas >= :limite`) que dispara la alerta preventiva CU39 y el enlace WhatsApp familiar. |
| `comedor_corte_turno_hora` | **13:00 hs** | `HH:MM` (24 h) | Hora de corte que separa las comandas de almuerzo (turno mañana) de las de merienda/tarde en el tablero de comedor. |
| `ia_modelo` | **`llama3.1:8b`** | Autodetectado vía `/api/tags` + catálogo base | Selector dinámico en `/configuracion` poblado con modelos reales instalados en Ollama (`qwen2.5:7b`, `llama3.1:8b`, `llama3.2:3b`, etc.) y catálogo compatible 16 GB RAM (`llama3.1:8b`, `qwen2.5:7b`, `llama3.2:3b`, `mistral:7b`). Enviado sin recortar tag a Ollama. |
| `ia_timeout_segundos` | **15 segundos** | Entero `1`–`300` | Tiempo límite de espera por petición HTTP a Ollama local (`ia_modelo` configurado dinámicamente) antes de activar el generador determinístico offline de contingencia. |
| `disponibilidad_horas` | **12 horas** *(dinámico)* | Entero `1`–`9999` (`HH:MM` en UI) | Preaviso mínimo requerido a auxiliares para modificar su disponibilidad o informar novedades. |
| `kiosco_token_dias` | **30 días** | Entero `1`–`365` | Vigencia del token criptográfico de habilitación de la terminal táctil (`dispositivo_fichaje`). |
| `paginacion_filas` | **20 filas** | Entero `5`–`100` | Cantidad de registros por página en grillas administrativas (auditoría y padrón). |
| `manana_*` / `tarde_*` / `tarifa_hora` | Configurable | `HH:MM` / Decimal `> 0` | Franjas horarias de control de omisión de asistencia (CU51) y tarifa horaria base congelada al liquidar (CU16). |

---

## 4. Matriz de Requisitos No Funcionales (RNF)

- **RNF-01 (Seguridad y Criptografía):** Almacenamiento exclusivo de contraseñas web y PINs de 4 dígitos como hash `bcrypt` (`pin_fichaje`, nunca texto plano) mediante `password_hash`/`password_verify`. Cookies de sesión con atributos `HttpOnly`, `SameSite=Lax` y tokens CSRF criptográficos en cada formulario `POST`.
- **RNF-02 (Offline-First / Independencia Externa):** El sistema opera en red local (LAN) sin requerir conexión a Internet para el funcionamiento de los tableros estadísticos (SVG puro), fichaje, liquidación ni generación de documentos PDF (Dompdf local).
- **RNF-03 (Rendimiento Transaccional):** Consultas preparadas PDO optimizadas con índices relacionales en claves foráneas y compuestas (`40` tablas base en `sgiel`, `50` FK, `27` `CHECK` tras migraciones `001`–`035`, vista `certificado_apto_fisico` y procedimiento `sgiel_migrate_018`).
- **RNF-04 (Trazabilidad, Inmutabilidad y Escalabilidad Modular):** Cumplimiento estricto del principio de no repudio mediante `log_auditoria` y tablas de versiones/eventos blindadas por **18 triggers** en motor MySQL que impiden borrados o reescrituras de pistas históricas; arquitectura modular en M12 preparada con ganchos visuales no intrusivos para Fase 2 (dictado por voz `es-AR`, galería semanal EXIF y adaptador multi-proveedor IA).
- **RNF-05 (Privacidad y Ley N° 25.326):** Disociación absoluta de información médica sensible en vistas operativas y resguardo exclusivo para la autoridad directiva.
