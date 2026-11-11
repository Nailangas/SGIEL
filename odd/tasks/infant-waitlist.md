# MVP Infant Registry and FIFO Waitlist — CU-18, CU-22
Padrón institucional infantil con buscador base reutilizable (CU-18) filtrando por DNI, tutor (con detección de hermanos en 3FN), salita, turno y estado; e inscripción transparente en Lista de Espera FIFO (CU-22) cuando la salita/taller no posee cupos libres.
Base e077fa7; feature branch, local commits only.

## Specs
S1. "continua trabajando en el Mvp ahorrando tokens y guardando en la memoria lo que dejas para programar despues de terminar de armar el \"esqueleto\"...Si hay, resuelve los Fallos y Advertencia existentes...Acepto tus sugerencias y te doy la autorizacion. recuerda: reutilizar herramientas,materiales,etc, de la web para ahorrar trabajo y tokens..aplicar las funcionalidades de git... tienes la autorizacion de detectar mejoras fuera de la documentacion original base @\"Documentacion en Proceso S.I.G.E.L. .md\" ... quiero un codigo bien organizado y limpio"
S2. CU-18 Buscar infante (Buscador base):
    - Ruta `/infantes` (GET buscador con filtros: `dni`, `nombre`, `dni_tutor`, `id_espacio`, `turno`, `estado`).
    - Accesible para Directora (`SuperAdmin`) y Auxiliar de Sala (`Personal Pedagogico`).
    - Cruza `infante`, `tutor_responsable`, y cuando corresponda `matricula` y `espacio_formativo`.
    - Agrupación familiar: cuando se busca por DNI o apellido de tutor, se muestran los hermanos vinculados al mismo tutor en 3FN.
    - Respeta paginación y límite seguro de resultados.
S3. CU-22 Inscribir aspirante en lista de espera FIFO:
    - Ruta `/infantes/espera` (GET formulario y lista FIFO actual, POST encolar aspirante). Exclusivo Directora (`SuperAdmin`).
    - Valida que el tutor exista (o carga tutor básico con DNI/nombre/teléfono).
    - Valida que la salita/espacio solicitado no tenga cupo disponible (`cupo_disponible = 0`). Si hay vacantes disponibles, bloquea el encolamiento con código 409 y sugiere matricular directamente (CU-24).
    - Valida que el infante no esté ya matriculado ni en espera activa para la misma salita.
    - Sella marca temporal estricta de prelación FIFO (`fecha_hora_inscripcion = CURRENT_TIMESTAMP`, `estado_espera = 'En Cola FIFO'`).
    - Informa posición/número de orden en la cola y asienta en `log_auditoria`.
S4. Permisos mínimos de runtime:
    - SELECT, INSERT, UPDATE en `infante`.
    - SELECT, INSERT en `tutor_responsable`.
    - SELECT en `espacio_formativo`.
    - SELECT, INSERT en `lista_espera`.
    - INSERT en `log_auditoria`.
    - Sin DELETE en ninguna tabla.
S5. Pruebas y verificación:
    - Pruebas sintéticas en `tests/http.php`.
    - Pruebas transaccionales en MySQL scratch.
    - Revisión, documentación en ledger/backlog/memoria y commit local.

## Tasks
T1 | S2 | parent | done | InfantRegistry model y InfantController en /infantes (CU-18) con filtros combinables y grupos de hermanos en 3FN.
T2 | S3 | parent | done | Encolamiento FIFO en /infantes/espera (CU-22) con validación estricta de cupo_disponible=0 y orden de llegada.
T3 | S4-S5 | parent | done | 162 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. Permisos mínimos aplicados con verificación negativa. Ledger, backlog y commits locales.
