# Relevamiento y Especificación de Requisitos de Software (SRS) — S.G.I.E.L.
**Sistema de Gestión Integral "Esperanza de Luz"**  
**Cátedra:** Proyecto de Software / Trabajo Final de Grado (FCEQyN - UNaM)  
**Metodología:** Proceso Unificado (Unified Process - UP)  
**Versión de Especificación:** 2.0 (Certificada sobre Código Fuente y Esquema MySQL 8.4 Vivo)  
**Fecha de Emisión:** Noviembre 2026  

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
  - *Reglas Críticas:* Control de concurrencia optimista (CAS) en parámetros; auditoría append-only física con aborto en motor MySQL (`trg_log_auditoria_no_delete` y `trg_inmutabilidad_log_auditoria`).
- **M2: Padrón de Personal Voluntario**
  - *Casos de Uso:* CU06 (Buscar personal voluntario), CU07 (Registrar personal voluntario), CU08 (Modificar personal voluntario), CU09 (Dar de baja personal voluntario), CU45 (Restablecer PIN de fichaje).
  - *Reglas Críticas:* Separación funcional docente vs operativa; PIN de 4 dígitos encriptado en bcrypt (`pin_fichaje`, 60 caracteres).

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
- **M7: Lista de Espera FIFO, Matrículas, Lotes y Asistencia**
  - *Casos de Uso:* CU22 (Inscribir en lista de espera), CU23 (Confirmar vacante asignada), CU24 (Matricular infante en sala), CU26 (Dar de baja infante), CU27 (Trasladar en lote), CU30 (Toma de asistencia móvil UI-03), CU41 (Vencer vacante no confirmada a las 120 hs), CU46 (Baja en lote), CU47 (Reactivar matrículas).
  - *Reglas Críticas:* Cola FIFO con expiración a 120 horas (`parametro_sistema.vacante_horas = 120`); toma de asistencia bloqueada a sala/turno con custodia activa.
- **M8: Expediente Clínico en 5 Entidades 3FN (Ley N° 25.326)**
  - *Casos de Uso:* CU28 (Consultar legajo), CU29 (Consultar responsable a cargo), CU31 (Datos basales de ficha médica), CU32 (Registrar vacuna), CU33 (Registrar alergia alimentaria), CU34 (Registrar apto físico), CU35 (Registrar estudio cardiológico), CU50 (Alerta de apto vencido), CU55 (Observaciones pedagógicas normalizadas).
  - *Reglas Críticas:* Descomposición atómica 3FN en 5 tablas independientes; diagnósticos clínicos reservados a la Dirección.

### S5: Subsistema de Nutrición y Marco Legal
- **M9: Tablero Bromatológico y Orden de Comedor**
  - *Casos de Uso:* CU36 (Emitir orden de comedor con alertas alimentarias), CU52 (Consultar tablero de comedor UI-04).
  - *Reglas Críticas (Ley N° 25.326):* Cálculo de raciones estándar vs especiales; personal de cocina visualiza solo alérgenos y dietas sustitutas sin acceso a expedientes clínicos.
- **M10: Pólizas de Seguro Convenio EBY**
  - *Casos de Uso:* CU37 (Registrar póliza de seguro), CU48 (Modificar póliza), CU49 (Renovar póliza).
  - *Reglas Críticas:* Versionado histórico inmutable en `poliza_seguro_version`; detección de vencimientos calibrada a 15 días (`alerta_seguro_dias = 15`).

### S6: Subsistema de Inteligencia Preventiva y Dirección
- **M11: Motor de Alertas Preventivas y WhatsApp Directo**
  - *Casos de Uso:* CU38 (Alerta por seguro por vencer), CU39 (Alerta por inasistencias reiteradas &ge; 3 faltas), CU51 (Alerta por omisión de asistencia de sala).
  - *Reglas Críticas:* Notificaciones no punitivas con generación de enlace WhatsApp (`https://wa.me/...`); bandeja centralizada `/alertas` con filtros y resolución auditada por CSRF.
- **M12: Dashboards Estadísticos Parametrizables y Memoria Anual con IA**
  - *Casos de Uso:* CU42 (Generar borrador de memoria con IA local), CU43 (Aprobar memoria anual), CU44 (Descargar memoria anual en PDF A4), CU53 (Revisar y editar borrador), CU54 (Descartar borrador justificado).
  - *Reglas Críticas:* Dashboards estadísticos parametrizables con gráficos SVG nativos offline (afluencia, cupos, raciones y horas de voluntariado); microservicio local Ollama (Llama 3, timeout 15s, Human-in-the-loop y fallback local).

---

## 3. Calibración de Parámetros Oficiales del Sistema

En la tabla `parametro_sistema` (`id = 1`) residen los parámetros calibrados y verificados:

| Parámetro | Valor Calibrado | Justificación Operativa |
| :--- | :---: | :--- |
| `vacante_horas` | **120 horas** (5 días) | Tiempo máximo otorgado al tutor para confirmar la vacante antes de la promoción automática FIFO por el cronjob. |
| `alerta_seguro_dias` | **15 días** | Antelación con la que se emite la alerta preventiva de vencimiento de póliza EBY a la Directora. |
| `ia_timeout_segundos` | **15 segundos** | Tiempo máximo de espera para la respuesta del microservicio Ollama local antes de conmutar al generador de contingencia. |
| `faltas_limite` | **3 inasistencias** | Umbral de ausencias consecutivas que dispara la alerta institucional y la generación del enlace WhatsApp para contacto familiar. |
| `disponibilidad_horas`| **12 horas** | Ventana mínima de preaviso para comunicar inasistencias de personal pedagógico. |
| `kiosco_token_dias` | **30 días** | Vigencia de la cookie criptográfica de terminal habilitada. |

---

## 4. Matriz de Requisitos No Funcionales (RNF)

- **RNF-01 (Seguridad y Criptografía):** Almacenamiento de contraseñas y PIN de fichaje mediante algoritmos de derivación de claves robustos (bcrypt). Cookies de sesión con atributos `HttpOnly`, `SameSite=Lax` y tokens CSRF aleatorios criptográficos en cada formulario `POST`.
- **RNF-02 (Offline-First / Independencia Externa):** El sistema opera en red local (LAN) sin requerir conexión a Internet para el funcionamiento de los tableros estadísticos (SVG puro), fichaje, liquidación ni generación de documentos PDF (Dompdf local).
- **RNF-03 (Rendimiento Transaccional):** Consultas preparadas PDO optimizadas con índices relacionales en claves foráneas y compuestas. Tiempos de respuesta inferiores a 200 ms en operaciones concurrentes de terminal y consulta.
- **RNF-04 (Trazabilidad e Inmutabilidad):** Cumplimiento estricto del principio de no repudio mediante `log_auditoria` blindado por triggers en motor MySQL que impiden cualquier alteración o borrado de pistas de auditoría.
- **RNF-05 (Privacidad y Ley N° 25.326):** Disociación absoluta de información médica sensible en vistas operativas y resguardo exclusivo para la autoridad directiva.
