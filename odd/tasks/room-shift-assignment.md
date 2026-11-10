# MVP room and shift assignment — CU-12
Mandato directivo de asignación de salas y turnos (Cadena de Custodia ex-ante). SuperAdmin/Directora designa qué Auxiliar de Sala (titular o suplente) está a cargo de cada espacio formativo en una fecha y turno determinado.
Base 956ff0c; feature branch, local commits only.

## Specs
S1. "continua trabajando en el Mvp ahorrando tokens y guardando en la memoria lo que dejas para programar despues de terminar de armar el \"esqueleto\"...Si hay, resuelve los Fallos y Advertencia existentes...Acepto tus sugerencias y te doy la autorizacion. recuerda: reutilizar herramientas,materiales,etc, de la web para ahorrar trabajo y tokens..aplicar las funcionalidades de git... tienes la autorizacion de detectar mejoras fuera de la documentacion original base @\"Documentacion en Proceso S.I.G.E.L. .md\" ... quiero un codigo bien organizado y limpio"
S2. CU-12 scope: GET /asignaciones (Tablero de asignaciones por fecha y turno) y POST /asignaciones/asignar (Asignación directiva). SuperAdmin only, CSRF en POST.
S3. Reglas de negocio e invariantes:
    - Precondición: Espacio formativo activo existente, fecha válida (formato YYYY-MM-DD), turno ('Manana' o 'Tarde'), auxiliar activa con funcion_operativa = 'Auxiliar de Sala' y personal_voluntario.activo = 1.
    - Validación de colisión horaria: Una auxiliar no puede tener dos asignaciones 'Activa' en la misma fecha y turno en salitas diferentes (error 409 o confirmación de reubicación).
    - Salita no duplicada: Una salita no puede tener dos asignaciones 'Activa' para la misma fecha y turno (reemplaza o pasa la anterior a 'Finalizada' / 'Requiere Suplente').
    - Disponibilidad: Si la auxiliar no tiene disponibilidad marcada (disponible = 1) para ese día de la semana y turno, se advierte y se permite forzar con flag `forzar_disponibilidad=1`.
    - Resolución de alertas: Si existían alertas 'Sala Descubierta' para ese espacio, fecha y turno, se marcan como leídas (`leida = 1`).
    - Atómico: Asignación en `asignacion_sala_turno` (`estado_cobertura = 'Activa'`), actualización de alertas y registro en `log_auditoria` (`accion = 'Asignar Auxiliar Sala'`).
S4. Permisos mínimos de runtime: SELECT/INSERT/UPDATE en `asignacion_sala_turno`, UPDATE en `alerta_sistema`, SELECT en `espacio_formativo`, `auxiliar_sala`, `personal_voluntario`, `disponibilidad_auxiliar`. Sin SELECT en `pin_fichaje`, sin DELETE.
S5. Pruebas y verificación: pruebas sintéticas en `tests/http.php`, pruebas transaccionales en MySQL scratch, verificación independiente, revisión nativa, documentación y commits locales.

## Tasks
T1 | S2-S4 | parent | done | Implementación completa de RoomShiftAssignment model, AssignmentController, vista tablero en views/assignments/index.php, rutas /asignaciones y /asignaciones/asignar.
T2 | S3-S5 | parent | done | 130 checks HTTP, pruebas de disponibilidad, MySQL scratch y 19 checks Apache PASS. Permisos mínimos aplicados con verificación negativa.
T3 | S1-S5 | parent | done | Documentación en ledger/backlog/memoria y commit local realizado.

## Log
L1. Requerimiento original del usuario en S1.
L2. Delimitación de CU-12: Institución ex-ante de custodia infantil. Mapeo físico exacto `estado_cobertura = 'Activa'`, resolución de alerta `leida = 1`.
