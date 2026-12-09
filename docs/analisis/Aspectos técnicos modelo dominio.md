# Aspectos Técnicos del Modelo de Dominio — S.G.I.E.L.

> **Fase:** 2 — Análisis  
> **Fuente Canónica:** [`database/schema.sql`](../../database/schema.sql) + migraciones `001`–`048` (MySQL 8.4, InnoDB, `utf8mb4_0900_ai_ci`, 3FN)  
> **Propósito:** Traducir el esquema físico relacional a conceptos de dominio, documentar criterios transversales de diseño e inventariar tablas, atributos, nulabilidad y claves foráneas (`FK`).

---

## 1. Criterios Transversales de Diseño

### 1.1. Tercera Forma Normal (3FN) y Descomposición Clínica
- **Tutores e Infantes (`1:N`):** Los datos de domicilio y contacto residen exclusivamente en `tutor_responsable` y se referencian por `infante.id_tutor`, evitando redundancias entre hermanos.
- **Expediente Clínico en 5 Entidades:** En lugar de una tabla ancha con columnas repetitivas, la salud infantil se normaliza en `ficha_medica` (1:1 con `infante`) y cuatro entidades satélite 1:N (`vacuna_infante`, `alergia_infante`, `apto_fisico`, `estudio_cardiograma`).

### 1.2. Atributos Derivados y Vistas
- **No almacenamiento de edad:** Se persiste `fecha_nacimiento` (`DATE`) en `infante` y `personal_voluntario`; la edad se calcula en tiempo de consulta.
- **Columnas generadas (`STORED`) para unicidad condicional:** `alerta_sistema` define `alerta_omision_pendiente` y `apto_pendiente` como columnas `GENERATED ALWAYS AS (...) STORED` con índices `UNIQUE`, impidiendo alertas duplicadas activas sin lógica frágil en aplicación.
- **Vista de compatibilidad:** `certificado_apto_fisico` proyecta dinámicamente `apto_fisico` unificando `resultado`/`observaciones` y `medico_firmante`.
- **Congelamiento histórico en snapshots:** En `liquidacion` y `liquidacion_jornada`, `tarifa_hora_congelada` y `monto_total` son calculados y congelados en `BEFORE INSERT` (`trg_validar_y_congelar_liquidacion`) para que cambios posteriores de `personal_voluntario.valor_hora` no alteren recibos históricos.

### 1.3. Borrado Lógico vs. Inmutabilidad Física
- **Borrado lógico obligatorio:**
  - `personal_voluntario.activo` (`TINYINT(1)`), `fecha_baja`, `estado` y `usuario.activo`.
  - `infante.estado_expediente` (`'Aspirante' | 'Activo' | 'Baja Logica'`), `fecha_baja`, `motivo_baja` y `matricula.estado_matricula` (`'Vigente' | 'Suspendida' | 'Inactiva'`).
  - `espacio_formativo.activo` (`TINYINT(1)`).
  - `alergia_infante.activa` (`TINYINT(1)`).
  - `retiro_infante.activo` (`TINYINT`, `1` o `NULL` para anulación manteniendo unicidad `uk_retiro_activo`).
- **Prohibición física mediante Triggers MySQL (`SIGNAL SQLSTATE '45000'`):**
  - `infante`: `trg_impedir_delete_infante` (Ley N.º 26.529).
  - `log_auditoria`: `trg_inmutabilidad_log_auditoria` y `trg_log_auditoria_no_delete` (Ley N.º 25.326).
  - Tablas append-only / snapshots con triggers `BEFORE UPDATE` y `BEFORE DELETE`: `asistencia_evento`, `retiro_evento`, `poliza_seguro_version`, `asignacion_custodia_version`, `annual_report_reopenings`, `insurance_policy_attachment`, `report_attachment`, `liquidacion_jornada`.
  - `retiro_infante`: `retiro_no_delete` y `retiro_no_rewrite` (solo permite actualizar `activo` a `NULL` al anular).

### 1.4. Tablas Catálogo vs. `ENUM` y Flags Booleanos
- **Tabla catálogo (`rol`):** Modela perfiles extensibles (`SuperAdmin`, `Personal Pedagogico`, etc.) referenciados por `usuario.id_rol`.
- **`ENUM` de dominio cerrado:** Estados con máquina de estados estricta (`estado_jornada`, `estado_espera`, `estado_matricula`, `estado_poliza`, `estado_documento`, `tipo_alerta`, `severidad`, `resultado_diagnostico`, `turno`, `dia_semana`).
- **Flags booleanos (`TINYINT(1)`):** Indicadores binarios con `CHECK` explícito (`activo`, `disponible`, `derivacion_caps23`, `leida`, `declaracion_revision_humana`, `incluir_ddjj_polizas`, `incluir_cuadros_estadisticos`, `generado_fallback`).

### 1.5. Concurrencia Optimista (CAS)
- `parametro_sistema` (`id = 1` singleton) incluye `version INT NOT NULL DEFAULT 1` (`CHECK (version > 0)`). Toda actualización exige `WHERE id = 1 AND version = :version_leida` incrementando `version = version + 1`.

---

## 2. Catálogo Completo de Entidades del Dominio (SQL Canónico)

### 2.1. Subsistema S1: Seguridad, Gobernanza y Parámetros

| Tabla | Columna | Tipo SQL | Null | Restricción / Descripción Funcional |
| :--- | :--- | :--- | :---: | :--- |
| **`rol`** | `id_rol` | `INT AUTO_INCREMENT` | NO | PK. Identificador del rol. |
| | `nombre_rol` | `VARCHAR(50)` | NO | UNIQUE. Nombre del perfil (`SuperAdmin`, `Personal Pedagogico`). |
| | `descripcion` | `VARCHAR(255)` | NO | Alcance descriptivo del rol. |
| **`usuario`** | `id_usuario` | `INT AUTO_INCREMENT` | NO | PK. Cuenta web del sistema. |
| | `id_rol` | `INT` | NO | **FK → `rol(id_rol)`**: Define permisos RBAC del usuario. |
| | `username` | `VARCHAR(50)` | NO | UNIQUE. Identificador de inicio de sesión. |
| | `email` | `VARCHAR(100)` | NO | INDEX. Correo institucional/personal para recuperación OTP. |
| | `password_hash` | `VARCHAR(255)` | NO | Hash `bcrypt` de la contraseña web. |
| | `token_recuperacion` | `VARCHAR(255)` | SÍ | Hash SHA-256 del OTP de recuperación (CU-03). |
| | `expiracion_token` | `DATETIME` | SÍ | Fecha/hora límite de vigencia del OTP. |
| | `activo` | `TINYINT(1)` | NO | Default `1`. Estado lógico de acceso web. |
| | `creado_en` | `DATETIME` | NO | Timestamp de creación. |
| | `debe_cambiar_password` | `TINYINT(1)` | NO | Default `0`. Fuerza cambio de clave al ingresar (CU-56). |
| **`parametro_sistema`** | `id` | `INT` | NO | PK, `CHECK (id = 1)`. Fila única de configuración global. |
| | `version` | `INT` | NO | Default `1`, `CHECK (version > 0)`. Token CAS optimista. |
| | `vacante_horas` | `INT` | NO | Default `120` (`1..9999`). Plazo de confirmación FIFO. |
| | `disponibilidad_horas` | `INT` | NO | Default `12` (`1..9999`). Preaviso de disponibilidad. |
| | `manana_inicio` / `manana_fin` | `VARCHAR(5)` | SÍ | Horarios de control turno mañana (`HH:MM`). |
| | `tarde_inicio` / `tarde_fin` | `VARCHAR(5)` | SÍ | Horarios de control turno tarde (`HH:MM`). |
| | `faltas_limite` | `INT` | SÍ | Umbral de inasistencias reiteradas (CU-39). |
| | `tarifa_hora` | `DECIMAL(10,2)` | SÍ | Tarifa horaria base de referencia (`> 0`). |
| | `alerta_seguro_dias` | `INT` | NO | Default `15` (`1..365`). Anticipación alerta pólizas EBY. |
| | `comedor_corte_turno_hora` | `VARCHAR(5)` | NO | Default `'13:00'` (`HH:MM`). Corte almuerzo/merienda. |
| | `kiosco_token_dias` | `INT` | NO | Default `30` (`1..365`). Vigencia de terminal autorizada. |
| | `ia_modelo` | `VARCHAR(100)` | NO | Default `'llama3.1:8b'`. Modelo Ollama seleccionado. |
| | `ia_timeout_segundos` | `INT` | NO | Default `45` (`1..300`). Timeout HTTP hacia Ollama. |
| | `paginacion_filas` | `INT` | NO | Default `20` (`5..100`). Filas por página en grillas. |
| **`parametro_operativo_extra`** *(037)* | `clave` | `VARCHAR(64)` | NO | PK. Clave de parámetro extendido (ej. `fichaje_codigo_vigencia_minutos`). |
| | `valor` | `VARCHAR(64)` | NO | Valor serializado del parámetro. |
| **`log_auditoria`** | `id_log` | `BIGINT AUTO_INCREMENT` | NO | PK. Secuencia inmutable de auditoría. |
| | `id_usuario` | `INT` | SÍ | **FK → `usuario(id_usuario)`**: Actor que ejecutó la acción (`NULL` si cron/kiosco/anónimo). |
| | `accion` | `VARCHAR(100)` | NO | Nombre de la operación ejecutada. |
| | `tabla_afectada` | `VARCHAR(60)` | NO | Entidad SQL impactada. |
| | `id_registro_afectado` | `INT` | SÍ | ID de la fila afectada. |
| | `detalle_cambio` | `TEXT` | NO | Descripción/JSON antes-después del cambio. |
| | `ip_origen` | `VARCHAR(45)` | NO | Dirección IPv4/IPv6 del cliente. |
| | `fecha_hora` | `DATETIME` | NO | Timestamp del evento. |
| **`password_recovery_quota`** | `scope`, `quota_key` | `CHAR(1)`, `CHAR(64)` | NO | PK compuesta (`scope IN ('a','i')`). Control de tasa por cuenta/IP. |
| **`password_recovery_state`** | `id_usuario` | `INT` | NO | PK y **FK → `usuario(id_usuario)`**. `revision`, `password_snapshot`, `attempts (0..5)`. |
| **`password_recovery_request`** | `id` | `BIGINT AUTO_INCREMENT` | NO | PK. Ventana temporal (`account_key`, `ip_key`, `requested_at`). |

### 2.2. Subsistema S2 y S3: Personal Voluntario, Custodia, Fichaje y Liquidación

| Tabla | Columna | Tipo SQL | Null | Restricción / Descripción Funcional |
| :--- | :--- | :--- | :---: | :--- |
| **`personal_voluntario`** | `id_voluntario` | `INT AUTO_INCREMENT` | NO | PK. |
| | `id_usuario` | `INT` | SÍ | UNIQUE, **FK → `usuario(id_usuario)`**: Vinculación opcional a cuenta web. |
| | `dni` | `VARCHAR(15)` | NO | UNIQUE. Documento nacional de identidad. |
| | `nombre`, `apellido` | `VARCHAR(80)` | NO | Identificación nominal. |
| | `telefono_whatsapp` | `VARCHAR(25)` | NO | Contacto directo. |
| | `funcion_operativa` | `ENUM` | NO | `'Directora'`, `'Auxiliar de Sala'`, `'Cocina y Comedor'`, `'Mantenimiento y Limpieza'`, `'Gabinete Profesional'`. |
| | `pin_fichaje` | `VARCHAR(255)` | NO | Hash `bcrypt` del PIN de 4 dígitos. |
| | `valor_hora` | `DECIMAL(10,2)` | NO | Default `0.00`, `CHECK (valor_hora >= 0)`. |
| | `activo`, `estado` | `TINYINT(1)`, `VARCHAR(20)` | NO/SÍ | Baja lógica (`1`/`0`, `'Activo'`/`'Inactivo'`). |
| | `fecha_nacimiento`, `fecha_ingreso`, `fecha_baja` | `DATE` | SÍ | Fechas del legajo laboral. |
| **`auxiliar_sala`** | `id_auxiliar` | `INT AUTO_INCREMENT` | NO | PK. Subtipo operativo para auxiliares. |
| | `id_voluntario` | `INT` | NO | UNIQUE, **FK → `personal_voluntario(id_voluntario)`**: Relación 1:1. |
| | `especialidad_pedagogica` | `VARCHAR(100)` | SÍ | Perfil pedagógico. |
| | `token_deeplink_jwt`, `expiracion_jwt` | `VARCHAR(255)`, `DATETIME` | SÍ | Campos reservados para deep links JWT (diferido). |
| **`disponibilidad_auxiliar`** | `id_disponibilidad` | `INT AUTO_INCREMENT` | NO | PK. |
| | `id_auxiliar` | `INT` | NO | **FK → `auxiliar_sala(id_auxiliar)`**. UNIQUE con `(dia_semana, turno)`. |
| | `dia_semana`, `turno`, `disponible` | `ENUM`, `ENUM`, `TINYINT(1)` | NO | Bloque semanal (`Lunes..Viernes`, `Manana/Tarde`). |
| **`aviso_inasistencia`** | `id_aviso` | `INT AUTO_INCREMENT` | NO | PK. |
| | `id_auxiliar` | `INT` | NO | **FK → `auxiliar_sala(id_auxiliar)`**. |
| | `fecha_ausencia`, `turno`, `motivo`, `tipo_novedad`, `observacion`, `estado` | Varios | NO/SÍ | Novedad y flujo de cancelación (`Vigente`, `Cancelación Pendiente de Revisión`, `Cancelado Confirmado`). |
| | `id_asignacion_original`, `id_auxiliar_original`, `id_alerta_cobertura` | `INT` | SÍ | **FKs (048)** → `asignacion_sala_turno`, `auxiliar_sala`, `alerta_sistema`. |
| **`asignacion_sala_turno`** | `id_asignacion` | `INT AUTO_INCREMENT` | NO | PK. Custodia formal de sala. |
| | `id_auxiliar` | `INT` | NO | **FK → `auxiliar_sala(id_auxiliar)`**: Auxiliar custodio. |
| | `id_espacio` | `INT` | NO | **FK → `espacio_formativo(id_espacio)`**: Sala o taller cubierto. |
| | `fecha_asignacion`, `turno`, `estado_cobertura` | `DATE`, `ENUM`, `ENUM` | NO | `'Activa'`, `'Requiere Suplente'`, `'Finalizada'`. |
| | `asignado_por_directora` | `INT` | NO | **FK → `usuario(id_usuario)`**: Autoridad que asigna. |
| **`asignacion_habitual_sala`** *(037)* | `id_habitual` | `INT AUTO_INCREMENT` | NO | PK. Plantilla habitual por `(id_espacio, turno)` UNIQUE. |
| | `id_espacio`, `id_auxiliar`, `actualizado_por` | `INT` | NO | **FKs (048)** → `espacio_formativo`, `auxiliar_sala`, `usuario`. |
| **`asignacion_custodia_version`** | `id_version` | `INT AUTO_INCREMENT` | NO | PK. Snapshot JSON inmutable de cambios de custodia. |
| | `id_asignacion`, `id_usuario` | `INT` | NO | **FKs** → `asignacion_sala_turno`, `usuario`. |
| | `version`, `origen_anterior`, `anterior`, `posterior`, `capturado_en` | Varios | NO/SÍ | Auditoría histórica de custodia. |
| **`dispositivo_fichaje`** | `id_dispositivo` | `INT AUTO_INCREMENT` | NO | PK. Terminal habilitada (kiosco). |
| | `id_usuario` | `INT` | NO | **FK → `usuario(id_usuario)`**: Directora que autorizó la terminal. |
| | `token_hash`, `vence_en`, `revocado_en` | `CHAR(64)`, `BIGINT` | NO/SÍ | UNIQUE `token_hash`. |
| **`fichaje_verificacion_token`** *(037)* | `id_token` | `INT AUTO_INCREMENT` | NO | PK. OTP y magic link temporal de fichaje. |
| | `id_voluntario`, `created_by_director` | `INT` | NO/SÍ | **FKs (048)** → `personal_voluntario`, `usuario`. |
| | `otp_hash`, `magic_token_hash`, `source_mode`, `expires_at`, `attempts`, `used_at`, `created_at` | Varios | NO/SÍ | Verificación temporal de entrada/salida. |
| **`jornada`** | `id_jornada` | `INT AUTO_INCREMENT` | NO | PK. |
| | `id_voluntario` | `INT` | NO | **FK → `personal_voluntario(id_voluntario)`**. |
| | `fecha`, `hora_entrada`, `hora_salida`, `horas_trabajadas`, `estado_jornada`, `justificacion_directora` | Varios | NO/SÍ | `'Abierta'`, `'Cerrada'`, `'Inconclusa'`, `'Regularizada'`, `'Anulada'`. |
| **`liquidacion`** | `id_liquidacion` | `INT AUTO_INCREMENT` | NO | PK. |
| | `id_voluntario` | `INT` | NO | **FK → `personal_voluntario(id_voluntario)`**. |
| | `fecha_desde`, `fecha_hasta`, `total_horas_liquidadas`, `tarifa_hora_congelada`, `ajuste_monto` *(039)*, `ajuste_concepto` *(039)*, `monto_total`, `ruta_recibo_pdf`, `fecha_emision` | Varios | NO/SÍ | Monto y tarifa congelados por trigger. |
| **`liquidacion_jornada`** | `id_liquidacion`, `id_jornada` | `INT` | NO | PK compuesta y **FKs** → `liquidacion`, `jornada`. UNIQUE(`id_jornada`). Inmutable. |
| | `fecha`, `hora_entrada`, `hora_salida`, `horas_trabajadas`, `estado_jornada` | Varios | NO/SÍ | Snapshot exacto de cada jornada liquidada. |

### 2.3. Subsistema S3 y S4: Familias, Infantes, Matrículas y Asistencia

| Tabla | Columna | Tipo SQL | Null | Restricción / Descripción Funcional |
| :--- | :--- | :--- | :---: | :--- |
| **`tutor_responsable`** | `id_tutor` | `INT AUTO_INCREMENT` | NO | PK. |
| | `dni` | `VARCHAR(15)` | NO | UNIQUE. |
| | `nombre`, `apellido`, `parentesco`, `telefono_whatsapp`, `domicilio_barrio`, `domicilio`, `email`, `observaciones` | Varios | NO/SÍ | Entidad padre 1:N de `infante`. |
| **`infante`** | `id_infante` | `INT AUTO_INCREMENT` | NO | PK. Protegida contra `DELETE` físico. |
| | `id_tutor` | `INT` | NO | **FK → `tutor_responsable(id_tutor)`**. |
| | `dni` | `VARCHAR(15)` | NO | UNIQUE. |
| | `nombre`, `apellido`, `fecha_nacimiento`, `escuela_contra_turno`, `estado_expediente`, `fecha_alta`, `fecha_baja`, `motivo_baja`, `autorizados_retiro`, `observaciones_pedagogicas`, `estado` | Varios | NO/SÍ | `'Aspirante'`, `'Activo'`, `'Baja Logica'`. |
| **`espacio_formativo`** | `id_espacio` | `INT AUTO_INCREMENT` | NO | PK. `chk_cupo_coherente` (`0 <= cupo_disponible <= cupo_maximo`). |
| | `nombre_espacio`, `descripcion`, `tipo_espacio`, `turno`, `dias_semana` *(040)*, `horario_inicio` *(040)*, `horario_fin` *(040)*, `duracion_horas` *(040)*, `cupo_maximo`, `cupo_disponible`, `ratio_recomendado_auxiliar`, `activo` | Varios | NO/SÍ | Salas maternales y talleres. |
| **`lista_espera`** | `id_espera` | `INT AUTO_INCREMENT` | NO | PK. |
| | `id_infante`, `id_espacio_solicitado` | `INT` | NO | **FKs** → `infante`, `espacio_formativo`. |
| | `fecha_hora_inscripcion`, `estado_espera`, `fecha_hora_notificacion`, `fecha_hora_vencimiento`, `token_confirmacion_tutor` | Varios | NO/SÍ | Cola FIFO (`'En Cola FIFO'`, `'Vacante Notificada'`, `'Confirmada'`, `'Expirada'`, `'Rechazada'`). |
| **`matricula`** | `id_matricula` | `INT AUTO_INCREMENT` | NO | PK. |
| | `id_infante`, `id_espacio` | `INT` | NO | **FKs** → `infante`, `espacio_formativo`. |
| | `ciclo_lectivo`, `fecha_alta`, `estado_matricula`, `motivo_baja` | Varios | NO/SÍ | `'Vigente'`, `'Suspendida'`, `'Inactiva'`. |
| **`observacion_pedagogica`** | `id_observacion` | `INT AUTO_INCREMENT` | NO | PK. Registro append-only. |
| | `id_infante`, `id_usuario` | `INT` | NO | **FKs** → `infante`, `usuario`. |
| | `observacion`, `fecha_hora` | `TEXT`, `DATETIME` | NO | Evolución pedagógica cronológica. |
| **`asistencia_infante`** | `id_asistencia` | `INT AUTO_INCREMENT` | NO | PK. UNIQUE(`id_matricula`, `fecha`). |
| | `id_matricula`, `id_asignacion_custodia` | `INT` | NO | **FKs** → `matricula`, `asignacion_sala_turno` (custodia ex-ante). |
| | `fecha`, `estado_presentismo`, `hora_registro` | Varios | NO | `'Presente'`, `'Ausente'`, `'Justificado'`. |
| **`asistencia_evento`** | `id_evento` | `INT AUTO_INCREMENT` | NO | PK. Log inmutable de proveniencia de toma de asistencia. |
| | `id_asistencia`, `id_usuario`, `id_asignacion`, `id_auxiliar`, `id_espacio` | `INT` | NO | **FKs** → `asistencia_infante`, `usuario`, `asignacion_sala_turno`, `auxiliar_sala`, `espacio_formativo`. |
| **`retiro_infante`** | `id_retiro` | `INT AUTO_INCREMENT` | NO | PK. UNIQUE(`id_asistencia`, `activo`). |
| | `id_asistencia`, `id_asignacion`, `id_usuario` | `INT` | NO | **FKs** → `asistencia_infante`, `asignacion_sala_turno`, `usuario`. |
| **`retiro_evento`** | `id_evento` | `INT AUTO_INCREMENT` | NO | PK. Historial inmutable (`'Registro'` / `'Anulacion'`). |
| | `id_retiro`, `id_usuario` | `INT` | NO | **FKs** → `retiro_infante`, `usuario`. |

### 2.4. Subsistema S4 y S5: Expediente Clínico 3FN, Comedor y Seguros EBY

| Tabla | Columna | Tipo SQL | Null | Restricción / Descripción Funcional |
| :--- | :--- | :--- | :---: | :--- |
| **`ficha_medica`** | `id_ficha` | `INT AUTO_INCREMENT` | NO | PK. |
| | `id_infante` | `INT` | NO | UNIQUE, **FK → `infante(id_infante)`** (relación 1:1). |
| | `grupo_sanguineo`, `factor_rh`, `peso_kg`, `talla_cm`, `derivacion_caps23`, `seguimiento_escuela45`, `ultima_actualizacion`, `obs_psicopedagogica_confidencial`, `derivacion` | Varios | NO/SÍ | Datos clínicos basales reservados a Dirección. |
| **`vacuna_infante`** | `id_vacuna` | `INT AUTO_INCREMENT` | NO | PK. UNIQUE(`id_ficha`, `nombre_vacuna`, `dosis`). |
| | `id_ficha`, `id_alerta_pendiente` | `INT` | NO/SÍ | **FKs** → `ficha_medica`, `alerta_sistema`. `chk_vacuna_estado_fecha`. |
| **`alergia_infante`** | `id_alergia` | `INT AUTO_INCREMENT` | NO | PK. |
| | `id_ficha` | `INT` | NO | **FK → `ficha_medica(id_ficha)`**. `chk_menu_sustituto_obligatorio`. |
| **`apto_fisico`** | `id_apto` | `INT AUTO_INCREMENT` | NO | PK. |
| | `id_ficha` | `INT` | NO | **FK → `ficha_medica(id_ficha)`**. Proyectada en vista `certificado_apto_fisico`. |
| **`estudio_cardiograma`** | `id_cardiograma` | `INT AUTO_INCREMENT` | NO | PK. |
| | `id_ficha` | `INT` | NO | **FK → `ficha_medica(id_ficha)`**. `chk_indicaciones_cardiologicas_obligatorias`. |
| **`orden_comedor`** | `id_orden` | `INT AUTO_INCREMENT` | NO | PK. Raciones diarias (`total_presentes`, `raciones_estandar`, `raciones_especiales_alergia`, `detalle_alertas_nominales`). |
| **`poliza_seguro`** | `id_poliza` | `INT AUTO_INCREMENT` | NO | PK. UNIQUE(`numero_poliza`). |
| **`poliza_seguro_version`** | `id_version` | `INT AUTO_INCREMENT` | NO | PK. Snapshots JSON inmutables. **FKs** → `poliza_seguro`, `usuario`. |
| **`insurance_policy_attachment`** | `id` | `INT AUTO_INCREMENT` | NO | PK. Adjuntos `MEDIUMBLOB` inmutables. **FKs** → `poliza_seguro`, `usuario`. |
| **`insurance_incident`** | `id` | `INT AUTO_INCREMENT` | NO | PK. Incidencias/reclamos (`created_at`/`updated_at` en 048). **FKs** → `poliza_seguro`, `usuario`. |

### 2.5. Subsistema S6: Alertas, Memoria Anual IA, Anexos y Control de Migraciones

| Tabla | Columna | Tipo SQL | Null | Restricción / Descripción Funcional |
| :--- | :--- | :--- | :---: | :--- |
| **`alerta_sistema`** | `id_alerta` | `INT AUTO_INCREMENT` | NO | PK. 9 tipos de alerta, prioridad, `enlace_whatsapp_uri`, `leida`. **FK → `jornada(id_jornada)`**. |
| **`memoria_anual_ia`** | `id_memoria` | `INT AUTO_INCREMENT` | NO | PK. `chk_human_in_the_loop_aprobacion`. **FKs** → `usuario` (`aprobado_por_directora`, `descartado_por_directora`). |
| **`annual_report_reopenings`** | `id` | `BIGINT AUTO_INCREMENT` | NO | PK. Snapshots JSON de reapertura. **FKs** → `memoria_anual_ia`, `usuario`. |
| **`report_attachment`** | `id` | `INT AUTO_INCREMENT` | NO | PK. Adjuntos directos inmutables por época. **FKs** → `memoria_anual_ia`, `usuario`. |
| **`report_attachment_selection`** | `report_id`, `epoch`, `attachment_id` | `INT`, `BIGINT`, `INT` | NO | PK compuesta. **FK compuesta → `report_attachment(report_id, epoch, id)`**. |
| **`report_evidence`** | `report_id`, `epoch`, `attachment_id` | `INT`, `BIGINT`, `INT` | NO | PK compuesta. **FKs** → `memoria_anual_ia`, `insurance_policy_attachment`. |
| **`report_incident_selection`** | `report_id`, `epoch`, `incident_id` | `INT`, `BIGINT`, `INT` | NO | PK compuesta. **FKs** → `memoria_anual_ia`, `insurance_incident`. |
| **`schema_migrations`** *(047)* | `version`, `checksum`, `applied_at` | `VARCHAR(120)`, `CHAR(64)`, `DATETIME` | NO | PK `version`. Ledger determinístico de migraciones aplicadas. |
