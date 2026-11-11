# MVP Infant Matriculation and Unified Dossier — CU-24, CU-28
Matriculación oficial de infantes en salitas con control transaccional de cupo disponible, prevención de doble matrícula activa, promoción si provenía de lista de espera, vinculación con la cadena de custodia ex-ante, y vista integral del legajo infantil (CU-28).
Base c171cf2; feature branch, local commits only.

## Specs
S1. "continua trabajando en el Mvp ahorrando tokens y guardando en la memoria lo que dejas para programar despues de terminar de armar el \"esqueleto\"...Si hay, resuelve los Fallos y Advertencia existentes...Acepto tus sugerencias y te doy la autorizacion. recuerda: reutilizar herramientas,materiales,etc, de la web para ahorrar trabajo y tokens..aplicar las funcionalidades de git... tienes la autorizacion de detectar mejoras fuera de la documentacion original base @\"Documentacion en Proceso S.I.G.L. .md\" ... quiero un codigo bien organizado y limpio"
S2. Precondiciones y Reglas de Negocio CU-24:
    - Actor: Directora (`SuperAdmin`).
    - Parámetros: `id_infante`, `id_espacio`, `ciclo_lectivo` (año actual o configurable).
    - Verificación de cupo: La salita seleccionada debe contar con vacantes libres (`cupo_disponible >= 1`). Si el cupo está agotado, bloquea la matriculación directa con código 409 y sugiere derivar a Lista de Espera FIFO (CU-22).
    - Prevención de superposición: El infante no debe poseer ya una matrícula activa (`estado_matricula = 'Vigente'`) en el mismo ciclo lectivo.
    - Transacción atómica:
      1. Inserta en `matricula` (`id_infante`, `id_espacio`, `ciclo_lectivo`, `fecha_alta = CURRENT_DATE`, `estado_matricula = 'Vigente'`).
      2. Descuenta 1 vacante en `espacio_formativo` (`cupo_disponible = cupo_disponible - 1`).
      3. Actualiza el estado en `infante` (`estado_expediente = 'Activo'`).
      4. Si el menor figuraba en `lista_espera` para esa salita con estado `'En Cola FIFO'`, actualiza su solicitud a `'Confirmada'`.
      5. Asienta en `log_auditoria` (`accion = 'Matricular Infante'`).
S3. CU-28 Legajo integral de infante:
    - Ruta `/infantes/legajo?id=N`.
    - Accesible a Directora (`SuperAdmin`) y Auxiliares (`Personal Pedagogico`).
    - Presenta en pantalla la ficha unificada:
      - Datos filiatorios del niño (DNI, nombre, apellido, fecha de nacimiento, edad, estado).
      - Datos del tutor responsable (nombre, parentesco, teléfono WhatsApp con enlace wa.me, domicilio).
      - Matrícula vigente (salita actual, cupo, ciclo lectivo).
      - Resumen de asignación de custodia: auxiliar a cargo de la salita hoy (CU-12).
S4. Permisos mínimos de runtime:
    - SELECT, INSERT, UPDATE en `matricula`.
    - UPDATE (cupo_disponible) en `espacio_formativo`.
    - UPDATE (estado_expediente) en `infante`.
    - UPDATE (estado_espera) en `lista_espera`.
    - SELECT en `tutor_responsable`, `auxiliar_sala`, `personal_voluntario`, `asignacion_sala_turno`.
    - INSERT en `log_auditoria`.
    - Sin DELETE.
S5. Pruebas y verificación:
    - Pruebas HTTP sintéticas en `tests/http.php`.
    - Pruebas MySQL scratch para validar la atomicidad del descuento de cupo y el cambio de estado de lista de espera.
    - Documentación en ledger y commit local.

## Tasks
T1 | S2 | parent | done | InfantMatriculation model y MatriculationController para /infantes/matricular (CU-24). Descuento atómico de cupo y promoción de lista de espera.
T2 | S3 | parent | done | Vista y método para legajo unificado del infante /infantes/legajo (CU-28) con datos filiatorios, tutor, sala y custodia activa de hoy (CU-12).
T3 | S4-S5 | parent | done | 170 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. Permisos mínimos aplicados con verificación negativa. Ledger, backlog y commits locales.
