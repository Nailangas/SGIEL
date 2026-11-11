# MVP Infant Attendance and Kitchen Allergy Alert — CU-30, CU-36
Toma de asistencia diaria de infantes en salitas por parte del auxiliar responsable asignado (CU-12), con cruzamiento automático en tiempo real hacia el Tablero de Comedor (CU-36) para computar raciones estándar, raciones especiales y emitir alertas de menú sustituto preservando la confidencialidad médica (Ley N° 25.326).
Base 64ee46b; feature branch, local commits only.

## Specs
S1. "el sistema tiene el modo claro modo oscuro? continua trabajando en el Mvp ahorrando tokens y guardando en la memoria lo que dejas para programar despues de terminar de armar el \"esqueleto\"...Si hay, resuelve los Fallos y Advertencia existentes...Acepto tus sugerencias y te doy la autorizacion. recuerda: reutilizar herramientas,materiales,etc, de la web para ahorrar trabajo y tokens..aplicar las funcionalidades de git... tienes la autorizacion de detectar mejoras fuera de la documentacion original base @\"Documentacion en Proceso S.I.G.E.L. .md\" ... quiero un codigo bien organizado y limpio"
S2. Modo Claro / Modo Oscuro:
    - Estado actual: El sistema usa estilos CSS limpios y directos en modo claro para máxima legibilidad y rendimiento.
    - Decisión: Se difiere la implementación completa de un switch dinámico de temas (modo oscuro/claro con `prefers-color-scheme` o variable persistente) a la etapa de pulido visual post-esqueleto para priorizar la funcionalidad nuclear del MVP y ahorrar tokens.
S3. Precondiciones y Reglas de Negocio CU-30 (Asistencia):
    - Actor: Auxiliar de Sala (`Personal Pedagogico`) o Directora (`SuperAdmin`).
    - Validación de Custodia: Para tomar asistencia en una salita y turno en la fecha actual, debe existir una asignación de custodia activa (`asignacion_sala_turno.estado_cobertura = 'Activa'`) donde el auxiliar asignado coincida con el usuario actuante (o Directora con override directivo).
    - Estados de presentismo: `'Presente'`, `'Ausente'`, `'Justificado'` por cada infante con matrícula vigente en esa sala.
    - Restricción de duplicidad: `uk_matricula_fecha` en `asistencia_infante` asegura 1 registro por infante por día; permite rectificación dentro del turno (ej. niño que llega tarde cambia de Ausente a Presente).
S4. Precondiciones y Reglas de Negocio CU-36 (Alerta de Comedor):
    - Se dispara automáticamente al confirmar la asistencia en CU-30, o se consulta en el tablero `GET /comedor`.
    - Totaliza:
      - `total_presentes`: infantes marcados como `'Presente'` hoy.
      - `raciones_especiales_alergia`: presentes con restricciones registradas en `alergia_infante`.
      - `raciones_estandar`: `total_presentes - raciones_especiales_alergia`.
    - Tarjetas de alerta de cocina: sólo exponen nombre del niño, salita y dieta sustituta obligatoria, ocultando cualquier diagnóstico clínico o detalle médico sensible (Ley N° 25.326).
    - Persiste en `orden_comedor` (`fecha = CURRENT_DATE`, `turno`).
S5. Permisos mínimos y pruebas:
    - SELECT, INSERT, UPDATE en `asistencia_infante`.
    - SELECT, INSERT, UPDATE en `orden_comedor`.
    - SELECT en `alergia_infante`, `ficha_medica`, `matricula`, `infante`, `asignacion_sala_turno`.
    - INSERT en `log_auditoria`.
    - Pruebas HTTP sintéticas en `tests/http.php`, pruebas en MySQL, revisión y commits.

## Tasks
T1 | S3 | parent | done | InfantAttendance model y AttendanceController para toma de asistencia en /asistencia (CU-30). Valida custodia directiva ex-ante activa.
T2 | S4 | parent | done | Cruzamiento relacional en tiempo real con cocina en /comedor (CU-36), persistencia en orden_comedor y resguardo de confidencialidad clínica (Ley 25.326).
T3 | S5 | parent | done | 174 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. Permisos mínimos aplicados con verificación negativa. Ledger, backlog y commits locales.
