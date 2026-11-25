# Manual de Usuario y Guía Operativa de SGIEL
**Sistema de Gestión Integral "Esperanza de Luz"**  
**Cátedra:** Proyecto de Software / Trabajo Final de Grado (FCEQyN - UNaM)  
**Versión:** 2.0 (Certificada sobre Rutas, Vistas y Menús Reales del Frontend)  
**Fecha de Emisión:** Noviembre 2026  

---

## 1. Introducción y Acceso al Sistema

SGIEL es la plataforma web de gestión institucional de la Fundación Social y Educativa "Esperanza de Luz". El acceso está diferenciado según el rol asignado a cada usuario en el sistema:
1. **Directora (SuperAdmin):** Control total directivo, pedagógico, financiero, administrativo y legal.
2. **Auxiliar de Sala (Personal Pedagógico):** Gestión del cuidado diario en salitas, toma de asistencia móvil, consulta bromatológica y registro de observaciones formativas.
3. **Personal Voluntario y Docente (Fichaje en Terminal Kiosco):** Registro de asistencia laboral (ingreso/egreso) en terminal táctil mediante DNI y PIN personal.

---

## 2. Manual Operativo para la Directora (SuperAdmin)

### 2.1 Tablero de Control Principal (Dashboard M12)
Al iniciar sesión con perfil de Directora, el sistema presenta el **Panel de Gestión y Dirección** (`/`):
- **Barra de Filtros Parametrizables:** Permite filtrar todas las métricas por rango de fechas (**Desde / Hasta**) y por **Turno** (Todos, Mañana, Tarde).
- **Tarjetas KPI en Vivo:**
  - *Infantes Matriculados:* Conteo en tiempo real de infantes activos en salitas maternales y talleres.
  - *Espera FIFO (120h):* Número de aspirantes en cola esperando asignación de vacante.
  - *Personal Voluntario:* Colaboradores pedagógicos y de apoyo activos en el padrón.
  - *Raciones Emitidas:* Sumatoria de raciones computadas en el período filtrado.
  - *Alertas Pendientes:* Contador de notificaciones críticas sin resolver con enlace directo a `/alertas`.
- **Dashboard 1 — Afluencia, Presentismo y Ocupación por Espacio:**
  - Grilla visual por salita y taller formativo.
  - Barras SVG nativas que comparan cupo máximo vs vacantes cubiertas y porcentaje de asistencia del período (presentes vs ausentes).
- **Dashboard 2 — Distribución Bromatológica y Horas de Voluntariado:**
  - Gráfico Donut SVG interactivo con desglose de raciones estándar vs dietas especiales por alérgenos (Ley N° 25.326).
  - Gráfico de Barras SVG con la evolución diaria de horas cumplidas por el voluntariado y distribución por rol operativo.

### 2.2 Menú 1. Seguridad (M1)
- **Parámetros del Sistema (`/configuracion`):** Permite calibrar los umbrales institucionales (Horas de confirmación de vacante FIFO = 120, Días de anticipación de alerta de seguro EBY = 15, Timeout de IA Ollama = 15 s, Límite de inasistencias para alerta = 3).
- **Auditoría Inmutable (`/auditoria`):** Visualización del historial inmutable de acciones del sistema. Incluye botón **Descargar Auditoría en PDF A4** (`/auditoria/pdf`). Cualquier intento de borrado es bloqueado a nivel del motor MySQL.
- **Cambiar Contraseña (`/cambiar-contrasena`):** Actualización de clave web personal.

### 2.3 Menú 2. Personal y Fichaje (M2–M5)
- **Padrón de Personal (`/personal`):** Alta (`/personal/alta`), edición, baja lógica, consulta de legajo y blanqueo directivo de PIN de 4 dígitos (encriptado en bcrypt).
- **Custodia y Salas UI-02 (`/asignaciones`):** Tablero obligatorio donde la Directora asigna qué Auxiliar está formalmente a cargo de cada sala y turno antes de habilitar la asistencia infantil (Cadena de Custodia Ex-Ante RN-02).
- **Revisar Inasistencias (`/ausencias/revision`):** Bandeja con badge numérico dinámico donde la Directora evalúa las solicitudes de baja o preavisos de ausencia comunicados por auxiliares, aprobando o rechazando la justificación con registro en auditoría.
- **Habilitar Terminal Única (`/terminal`):** Genera la credencial criptográfica institucional en el dispositivo designado para el fichaje táctil, cerrando cualquier terminal previa (Terminal Activa Única RN-08).
- **Terminal Fichaje UI-01 (`/fichaje`):** Enlace directo para abrir la pantalla táctil de fichaje en pestaña independiente.
- **Liquidación y Recibos (`/liquidacion`):** Emisión de la liquidación semanal. Bloquea si existen jornadas inconclusas en la semana. Congela históricamente la tarifa horaria y genera el comprobante interno no fiscal en PDF A4 estructurado (`/liquidacion/recibo`).
- **Jornadas Inconclusas (`/jornadas/inconclusas`):** Bandeja para regularizar administrativamente las entradas de personal que no registraron salida a las 23:59 hs.

### 2.4 Menú 3. Infantes y Sala (M6–M7)
- **Nómina de Infantes (`/infantes`):** Consulta del padrón, legajo individual (`/infantes/legajo?id=N`), alta integral con tutor (`/infantes/alta`) y matriculación manual de salita por Dirección.
- **Gestión Múltiple en Lote (`/infantes/lote`):** Operaciones masivas mediante checkboxes (traslado de sala o turno, bajas y reactivaciones con confirmación expresa).
- **Tutores Responsables (`/tutores/alta`):** Alta y edición de tutores familiares (`/tutores/editar?id=N`) en relación 1:N sin duplicaciones, validando domicilio barrial y WhatsApp.
- **Salas y Cupos (`/salas`):** ABM de espacios formativos (Salitas Maternales Rayito de Sol, Semillitas, Talleres de Apoyo y Huerta Agroecológica INTA) con cupos controlados por base de datos.
- **Lista de Espera FIFO (`/infantes/espera`):** Visualización de la cola FIFO ordenada cronológicamente por inscripción. Permite asignar vacantes manuales o confirmar vacantes notificadas dentro del plazo de 120 horas.
- **Asistencia Móvil UI-03 (`/asistencia`):** Relevamiento de presentismo diario.

### 2.5 Menú 4. Salud y Comedor (M8–M9)
- **Tablero Comedor UI-04 (`/comedor`):** Sincronización en tiempo real de infantes presentes vs restricciones alimentarias registradas. Permite emitir la Orden de Comedor del día y turno.
- **Fichas Médicas 3FN (`/infantes`):** Acceso al padrón para consultar y editar el expediente clínico atómico de cada infante (Ficha basal, Vacunas, Alergias alimentarias, Apto físico y ECG cardiológico).

### 2.6 Menú 5. Seguros EBY (M10)
- **Seguros EBY (`/seguros`):** Registro de pólizas vigentes (Responsabilidad Civil, Accidentes Personales y Edilicio EBY). Permite actualizar montos, renovar pólizas y consultar el versionado histórico inmutable en `poliza_seguro_version`.

### 2.7 Menú 6. Alertas e IA (M11–M12)
- **Bandeja General de Alertas (`/alertas`):** Centro unificado de monitoreo preventivo. Presenta alertas clasificadas por tipo (Inasistencias reiteradas &ge; 3 faltas, omisión de asistencia, aptos vencidos, seguros por expirar) con semáforo de prioridad, botón directo **"Notificar por WhatsApp"** y botón **"Marcar como Resuelta"** con validación CSRF.
- **Aptos Médicos Vencidos (`/alertas/aptos-vencidos`):** Subpanel directivo para supervisar certificados de salud caducados desde el día hábil posterior a su vencimiento.
- **Asistencia Incompleta (`/alertas/asistencia-incompleta`):** Avisos preventivos si una sala con custodia no relevó asistencia dentro del horario fijado.
- **Memoria Anual IA UI-05 (`/memoria-anual`):** Interfaz para generar el borrador anual asistido por el microservicio local Ollama (Llama 3, timeout 15s). Permite editar el texto generado por la IA en un editor enriquecido, aprobar formalmente la memoria (*Human-in-the-loop*) o descartarla con justificación obligatoria, y descargar el informe final en PDF A4 oficial (`/memoria-anual/pdf`).

---

## 3. Manual Operativo para el Auxiliar de Sala (Personal Pedagógico)

### 3.1 Declaración de Disponibilidad y Aviso de Ausencias
1. **Mi Disponibilidad (`/disponibilidad`):** El auxiliar declara los días y turnos de la semana en los que puede prestar servicio formativo.
2. **Avisos de Inasistencia (`/ausencias`):** Si el auxiliar no podrá concurrir, debe generar el aviso con al menos 12 horas de anticipación seleccionando fecha, turno y motivo, permitiendo a la Directora designar un reemplazante con tiempo suficiente. Puede anular avisos pendientes o solicitar justificación médica.

### 3.2 Toma de Asistencia Móvil (UI-03)
1. Ingrese a **Asistencia Diaria** (`/asistencia`) desde el teléfono celular o tablet en sala.
2. Seleccione la fecha y su salita asignada.
3. **Control de Seguridad Ex-Ante:** Si la Directora no designó previamente la custodia en el Tablero UI-02, el sistema no permitirá marcar presentes y solicitará contactar a Dirección.
4. Marque cada infante como **Presente**, **Ausente** o **Justificado**.
5. Presione **"Guardar Asistencia"**. Los datos se sincronizan de inmediato con el Tablero Bromatológico del Comedor.

### 3.3 Consulta Bromatológica en Comedor (UI-04)
El auxiliar puede consultar `/comedor` para verificar las raciones requeridas en su sala y constatar qué infantes requieren menú especial (sin acceso a detalles clínicos confidenciales).

### 3.4 Observaciones Pedagógicas
Desde `/infantes/observaciones` o la ficha del infante, el auxiliar registra anotaciones cualitativas sobre el desarrollo evolutivo del menor, quedando firmadas digitalmente con su usuario y fecha.

---

## 4. Manual Operativo para la Terminal de Fichaje (UI-01)

La terminal táctil de fichaje (`/fichaje`) funciona en una pantalla exclusiva ubicada en el ingreso del establecimiento.

### 4.1 Fichaje de Ingreso y Egreso
1. El colaborador visualiza la pantalla institucional con reloj digital y teclado numérico táctil en pantalla.
2. Ingresa su número de **DNI** (7 u 8 dígitos).
3. Ingresa su **PIN personal de 4 dígitos** (los dígitos se muestran protegidos con asteriscos `****`).
4. Presiona el botón verde **"Fichar Entrada / Salida"** o tecla *Enter*.
5. **Respuesta del Sistema:**
   - Si no tenía jornada abierta: se registra la **Entrada** con marca horaria exacta y nombre del voluntario.
   - Si ya tenía entrada registrada: se registra la **Salida**, computando las horas trabajadas en el día.
6. **Seguridad y Privacidad:** La pantalla muestra un mensaje de confirmación con fondo contrastado y **se reinicia automáticamente a los 3 segundos**, borrando cualquier dato ingresado para preservar la privacidad frente al siguiente usuario en la fila.

### 4.2 Contingencias y Olvido de PIN
Si un colaborador ingresa su PIN erróneamente tres veces o no lo recuerda, debe solicitar a la Directora la regeneración de PIN en `/personal/pin`. El PIN nunca se comparte ni se almacena en texto plano en la institución.
