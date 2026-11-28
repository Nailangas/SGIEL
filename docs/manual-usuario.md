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
- **Parámetros del Sistema (`/configuracion`):** Panel exclusivo de la Directora activa para ajustar **en tiempo real** los umbrales operativos en `parametro_sistema` (nunca constantes fijas en el código): ventana de confirmación FIFO (**120 horas** por defecto), anticipación de alerta de pólizas EBY (**15 días** por defecto), umbral de inasistencias reiteradas (**3 faltas** por defecto), hora de corte de comedor (**13:00 hs** por defecto), modelo local de IA (**autodetección automática** desde `http://127.0.0.1:11434/api/tags` con lista de modelos instalados como `qwen2.5:7b`, `llama3.1:8b`, `llama3.2:3b` y catálogo compatible de respaldo con `mistral:7b`, predeterminado `llama3.1:8b`), timeout de Ollama (**15 s** por defecto), anticipación de disponibilidad (`HH:MM`), duración de token de terminal (30 días), horarios de turno, tarifa horaria y paginación. Cada guardado valida el control de concurrencia optimista CAS (`version`: si hubo otra modificación concurrente responde conflicto `409` para recargar) y registra automáticamente los valores antes/después en `log_auditoria`.
- **Auditoría Inmutable (`/auditoria`):** Visualización del historial inmutable de acciones del sistema. Incluye botón **Descargar Auditoría en PDF A4** (`/auditoria/pdf`). Cualquier intento de borrado o alteración es bloqueado a nivel del motor MySQL (`trg_log_auditoria_no_delete` y `trg_inmutabilidad_log_auditoria`).
- **Cambiar Contraseña (`/cambiar-contrasena`):** Actualización de clave web personal.
- **Vista Previa de Rol (`/vista-rol`):** Permite a la Directora previsualizar la interfaz con el rol de Auxiliar de Sala sin otorgar privilegios a terceros.

### 2.3 Menú 2. Personal y Fichaje (M2–M5)
- **Padrón de Personal (`/personal`):** Alta (`/personal/alta`), edición (`/personal/editar`), baja lógica (`/personal/baja`), consulta de legajo (`/personal/ficha`), restablecimiento de cuenta web (`/personal/restablecer-cuenta`), exportación CSV/PDF y blanqueo directivo de PIN de 4 dígitos (`/personal/pin`). Todo PIN se almacena exclusivamente como hash `bcrypt` en `personal_voluntario.pin_fichaje`.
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
- **Lista de Espera FIFO (`/infantes/espera`):** Visualización de la cola FIFO ordenada cronológicamente por inscripción. Permite asignar vacantes manuales o confirmar vacantes notificadas dentro de la ventana dinámica configurada en `vacante_horas` (120 horas por defecto).
- **Asistencia Móvil UI-03 (`/asistencia`):** Relevamiento de presentismo diario, registro de retiros anticipados (`retiro_infante` / `/asistencia/retiro`) y anulación auditada exclusiva de Dirección con motivo obligatorio (`/asistencia/retiro/anular`).

### 2.5 Menú 4. Salud y Comedor (M8–M9)
- **Tablero Comedor UI-04 (`/comedor`):** Pantalla exclusiva de la Directora (`SuperAdmin`) que sincroniza en tiempo real infantes presentes vs restricciones alimentarias registradas según la hora de corte `comedor_corte_turno_hora` (`13:00` hs por defecto). Permite emitir la Orden de Comedor del día/turno y exportar PDF (`/comedor/pdf`).
- **Fichas Médicas 3FN (`/infantes`):** Acceso al padrón para consultar y editar el expediente clínico atómico de cada infante (Ficha basal, Vacunas, Alergias alimentarias, Apto físico con vista `certificado_apto_fisico` y ECG cardiológico).

### 2.6 Menú 5. Seguros EBY (M10)
- **Seguros EBY (`/seguros`):** Registro de pólizas vigentes (Responsabilidad Civil, Accidentes Personales y Edilicio EBY). Permite actualizar montos, renovar pólizas y consultar el versionado histórico inmutable en `poliza_seguro_version`.

### 2.7 Menú 6. Alertas e IA (M11–M12)
- **Bandeja General de Alertas (`/alertas`):** Centro unificado de monitoreo preventivo. Presenta alertas clasificadas por tipo (Inasistencias reiteradas según umbral dinámico `faltas_limite`, omisión de asistencia, aptos vencidos, seguros por expirar según `alerta_seguro_dias`) con semáforo de prioridad, botón directo **"Notificar por WhatsApp"** y botón **"Marcar como Resuelta"** con validación CSRF.
- **Aptos Médicos Vencidos (`/alertas/aptos-vencidos`):** Subpanel directivo para supervisar certificados de salud caducados desde el día hábil posterior a su vencimiento.
- **Asistencia Incompleta (`/alertas/asistencia-incompleta`):** Avisos preventivos si una sala con custodia no relevó asistencia dentro del horario fijado.
- **Secretario Administrativo Institucional IA Local — Nivel 1 (`/memoria-anual`):**
  1. **Selección de Período y Plantilla Legal:** seleccione año, mes (para informes mensuales) y una de las **6 plantillas oficiales**: Informe Mensual Convenio EBY Jardín Maternal *"Rayito de Luz"*, Informe Mensual Convenio EBY Cooperación Mutua (Desmalezamiento y Limpieza), Memoria Anual Institucional (DGPJRP Misiones / EBY con sección **ODS Agenda 2030 — Disposición N° 664/2022**), Acta de Convocatoria del Consejo, Circular de Notificación y Acta de Reunión Anual Especial (**Art. 9°, Disposición N° 25/2025 DGPJRP**, recordando los 15 días hábiles previos/posteriores en Portal Web a distancia).
  2. **Volcado Crudo, Glosario y Bloques Opcionales:** cargue las **Notas Crudas / Relato Libre del Período** (evitando ingresar nombres propios o DNI; el sistema anonimiza DNIs/nombres antes de consultar Ollama y expande abreviaturas mediante el Glosario Comunitario del Barrio A-4: `CAPS N° 23`, `Escuela Especial N° 45`, `INTA`, `NENI 2007`, `Escuela N° 809`, `EBY`). Active o desactive según corresponda la **DDJJ de Indemnidad y estado real de las 3 pólizas EBY (M10)** y los **Cuadros Estadísticos Operativos (Opcional)**, y revise el **Checklist Legal Preventivo** ante vencimientos o plazos próximos.
  3. **Generación y Salida Unificada:** al presionar generar, SGIEL envía el modelo configurado en `/configuracion` (`llama3.1:8b`, `qwen2.5:7b`, etc.) con el timeout parametrizado; si Ollama está apagado, genera un borrador determinístico offline sin error. Dispone de barra unificada con **Guardar Borrador**, **Ver en Modal**, **Imprimir A4** y **Aprobar y Descargar PDF** (habilitado únicamente tras marcar la declaración jurada *Human-in-the-loop*). El PDF A4 oficial (`/memoria-anual/pdf`) incluye membrete institucional, sello de revisión humana, nota Ley N° 25.326 y foliado.
  4. **Reapertura Auditada y Fase 2:** si el documento está en estado *Aprobado Oficial*, la edición directa se bloquea y aparece el botón **Reabrir documento aprobado**, que solicita motivo obligatorio y confirmación explícita en ventana modal (`/memoria-anual/reabrir`), preservando la copia anterior en `annual_report_reopenings` (`/memoria-anual/version/pdf`). En pantalla también figuran los controles preparados para Fase 2 (**Dictado por voz `es-AR`**, **Evidencia Fotográfica Semanal EXIF** e indicador multi-proveedor).

---

## 3. Manual Operativo para el Auxiliar de Sala (Personal Pedagógico)

### 3.1 Declaración de Disponibilidad y Aviso de Ausencias
1. **Mi Disponibilidad (`/disponibilidad`):** El auxiliar declara los días y turnos de la semana en los que puede prestar servicio formativo.
2. **Avisos de Inasistencia (`/ausencias`):** Si el auxiliar no podrá concurrir, debe generar el aviso respetando la antelación configurada en `disponibilidad_horas` (12 horas por defecto), seleccionando fecha, turno y motivo para permitir suplencia oportuna. Puede anular avisos pendientes o solicitar justificación médica.

### 3.2 Toma de Asistencia Móvil y Retiros (UI-03)
1. Ingrese a **Asistencia Diaria** (`/asistencia`) desde el teléfono celular o tablet en sala.
2. Seleccione la fecha y su salita asignada.
3. **Control de Seguridad Ex-Ante:** Si la Directora no designó previamente la custodia en el Tablero UI-02, el sistema no permitirá marcar presentes y solicitará contactar a Dirección.
4. Marque cada infante como **Presente**, **Ausente** o **Justificado** y presione **"Guardar Asistencia"**.
5. Si un infante presente es retirado anticipadamente durante su turno, registre el **Retiro** (`/asistencia/retiro`) sobre la asistencia vigente de su sala; el evento queda auditado en `retiro_infante` y `retiro_evento` (solo la Directora puede anularlo con motivo).

### 3.3 Consulta Preventiva Alimentaria (`/salud-preventiva`)
Por privacidad (Ley N.º 25.326), el tablero global `/comedor` está reservado a la Dirección. El auxiliar consulta `/salud-preventiva` y el resumen operativo en sala para verificar restricciones alimentarias, alergias activas y alertas indispensables de los infantes bajo su custodia sin acceso a diagnósticos ni historia clínica reservada.

### 3.4 Observaciones Pedagógicas
Desde `/infantes/observaciones` o la ficha del infante, el auxiliar registra anotaciones cualitativas sobre el desarrollo evolutivo del menor, quedando firmadas digitalmente con su usuario y fecha.

---

## 4. Manual Operativo para la Terminal de Fichaje (UI-01)

La terminal táctil de fichaje (`/fichaje`) funciona en una pantalla exclusiva ubicada en el ingreso del establecimiento.

### 4.1 Fichaje de Ingreso y Egreso
1. El colaborador visualiza la pantalla institucional con reloj digital y teclado numérico táctil en pantalla.
2. Ingresa su número de **DNI** (7 u 8 dígitos).
3. Ingresa su **PIN personal de 4 dígitos** (validado mediante `password_verify` contra el hash `bcrypt` almacenado en `personal_voluntario.pin_fichaje`; los dígitos se muestran ocultos).
4. Presiona el botón verde **"Fichar Entrada / Salida"** o tecla *Enter*.
5. **Respuesta del Sistema:**
   - Si no tenía jornada abierta: se registra la **Entrada** con marca horaria exacta y nombre del voluntario.
   - Si ya tenía entrada registrada: se registra la **Salida**, computando las horas trabajadas en el día.
6. **Seguridad y Privacidad:** La pantalla muestra un mensaje de confirmación con fondo contrastado y **se reinicia automáticamente a los 3 segundos**, borrando cualquier dato ingresado para preservar la privacidad frente al siguiente usuario en la fila.

### 4.2 Contingencias y Olvido de PIN
Si un colaborador olvida su PIN o requiere reemisión, debe solicitar a la Directora la regeneración de PIN en `/personal/pin`. El PIN de 4 dígitos nunca se comparte ni se almacena en texto plano en la base de datos: únicamente persiste su hash `bcrypt` en `pin_fichaje`. Ante corte de luz o red, aplicar [contingencia manual](contingencia-manual-kiosco.md).
