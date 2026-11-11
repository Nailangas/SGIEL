# MVP Kiosk Attendance and Inconclusive Shift Resolution — CU-13, CU-14, CU-15
Kiosk terminal de fichaje rápido (DNI + PIN de 4 dígitos) para registro de Entrada (CU-13) y Salida (CU-14) con cálculo de horas, y panel directivo para resolución de jornadas inconclusas (CU-15).
Base 35c00c4; feature branch, local commits only.

## Specs
S1. "continua trabajando en el Mvp ahorrando tokens y guardando en la memoria lo que dejas para programar despues de terminar de armar el \"esqueleto\"...Si hay, resuelve los Fallos y Advertencia existentes...Acepto tus sugerencias y te doy la autorizacion. recuerda: reutilizar herramientas,materiales,etc, de la web para ahorrar trabajo y tokens..aplicar las funcionalidades de git... tienes la autorizacion de detectar mejoras fuera de la documentacion original base @\"Documentacion en Proceso S.I.G.E.L. .md\" ... quiero un codigo bien organizado y limpio"
S2. CU-13 / CU-14 Kiosk rápido (UI-01):
    - Ruta pública accesible para la terminal en `/fichaje` (GET formulario rápido, POST procesar fichaje con DNI + PIN).
    - Rate limit o CSRF básico sin requerir login previo (kiosk táctil).
    - Valida DNI y verifica hash de PIN de 4 dígitos (`password_verify`).
    - Colaborador debe estar activo (`activo = 1`).
    - Lógica de alternancia Entrada / Salida:
      - Si no tiene jornada abierta hoy: registra Entrada (`hora_entrada = CURRENT_TIME`, `estado_jornada = 'Abierta'`).
      - Si ya tiene jornada abierta hoy: registra Salida (`hora_salida = CURRENT_TIME`, `horas_trabajadas = round((salida - entrada)/3600, 2)`, `estado_jornada = 'Cerrada'`).
      - Si ya fichó entrada y salida en el mismo turno/día, se informa que su jornada ya está cerrada.
    - No expone credenciales ni datos sensibles; respuesta limpia con mensaje visual ("Entrada registrada a las HH:MM" o "Salida registrada a las HH:MM. Horas: X.XX").
S3. CU-15 Regularización de jornadas inconclusas:
    - Ruta `/jornadas/inconclusas` (GET listado) y POST `/jornadas/regularizar`. Exclusivo Directora (`SuperAdmin`).
    - Permite a la Directora:
      - Completar hora de salida real (`hora_salida > hora_entrada`, recalcular horas, estado `Regularizada`).
      - O anular fichaje por error (`estado_jornada = 'Regularizada'`, horas = 0.00).
      - Justificación obligatoria (`justificacion_directora` no vacía, máx 255 chars).
    - Desactiva cualquier alerta asociada y asienta en `log_auditoria`.
S4. Permisos mínimos:
    - SELECT, INSERT, UPDATE en `jornada`.
    - SELECT (id_voluntario, dni, nombre, apellido, pin_fichaje, activo) en `personal_voluntario`.
    - INSERT en `log_auditoria`.
    - Sin DELETE en ninguna tabla.
S5. Pruebas y verificación: pruebas sintéticas en `tests/http.php`, pruebas en MySQL scratch, verificación de cálculos de horas y rechazo de PINs incorrectos, documentación en ledger y commit local.

## Tasks
T1 | S2 | parent | done | KioskAttendance model y KioskController en /fichaje (CU-13/14). Alternancia entrada/salida y cálculo de horas netas.
T2 | S3 | parent | done | Módulo JornadaController y vista /jornadas/inconclusas (CU-15). Regularización manual con hora de egreso o anulación por error con justificación obligatoria.
T3 | S4-S5 | parent | done | 144 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. Permisos mínimos aplicados con verificación negativa. Ledger, backlog y commits locales.
