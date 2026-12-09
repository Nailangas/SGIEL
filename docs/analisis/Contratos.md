# Contratos de Operaciones del Sistema — S.G.I.E.L.

> **Fase:** 2 — Análisis  
> **Entrada:** [`DSS.md`](DSS.md) y [`database/schema.sql`](../../database/schema.sql)  
> **Regla de Trazabilidad:** Cada firma `nombreOperacion(params)` coincide carácter por carácter con `DSS.md` y `DSD.md`, y sus postcondiciones refieren exclusivamente a tablas, columnas y claves foráneas del esquema SQL.

---

## Módulo MOD-F-01: Seguridad, RBAC, Parámetros y Auditoría Inmutable

### iniciarSesion(username, password, csrfToken)
- **Responsabilidades**: Validar CSRF, autenticar credenciales contra `usuario.password_hash` (`bcrypt`), inicializar sesión y registrar auditoría.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-01: Iniciar sesión.
- **Notas**: Redirige al flujo de cambio obligatorio si `debe_cambiar_password = 1`.
- **Excepciones**: Token CSRF inválido; usuario inexistente; `activo = 0`; contraseña incorrecta.
- **Salida**: Estado de sesión autenticada (`id_usuario`, `id_rol`, `nombre_rol`).
- **Precondiciones**: Existe registro en `usuario` con `username` y `id_rol` válido en `rol`.
- **Postcondiciones**: Se creó una instancia en `log_auditoria` con `accion = 'login'` (o intento fallido), `tabla_afectada = 'usuario'` e `id_usuario` asociado.

### cerrarSesion(id_usuario, csrfToken)
- **Responsabilidades**: Validar CSRF, auditar cierre de sesión y destruir la sesión HTTP activa.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-02: Cerrar sesión.
- **Notas**: Solo acepta método HTTP `POST`.
- **Excepciones**: Token CSRF inválido (HTTP 403).
- **Salida**: Booleano de confirmación / redirección a `/login`.
- **Precondiciones**: Sesión activa para `id_usuario` en `usuario`.
- **Postcondiciones**: Se creó una instancia en `log_auditoria` con `accion = 'logout'`, `tabla_afectada = 'usuario'` e `id_usuario` asociado.

### solicitarRecuperacionPassword(dni, ip_origen)
- **Responsabilidades**: Verificar cuotas en `password_recovery_quota` / `password_recovery_request`, generar OTP de 6 dígitos (SHA-256) y despachar correo.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-03: Recuperar contraseña de acceso web.
- **Notas**: Respuesta siempre genérica para evitar enumeración de cuentas.
- **Excepciones**: Cuota excedida; DNI sin cuenta asociada (silencioso al usuario).
- **Salida**: Aviso genérico de envío.
- **Precondiciones**: Tablas `personal_voluntario`, `usuario` y `password_recovery_*` disponibles.
- **Postcondiciones**: Se actualizó `usuario.token_recuperacion` y `usuario.expiracion_token`; se creó/actualizó instancia en `password_recovery_state` y `password_recovery_request`.

### restablecerPasswordConOtp(dni, otp, nueva_password)
- **Responsabilidades**: Verificar OTP vigente (`attempts < 5`), actualizar `password_hash` y limpiar tokens de recuperación.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-03: Recuperar contraseña de acceso web.
- **Notas**: Máximo 5 intentos inválidos; longitud máxima 72 bytes para `bcrypt`.
- **Excepciones**: OTP incorrecto, expirado o intentos agotados.
- **Salida**: Booleano de confirmación.
- **Precondiciones**: Existe `usuario` vinculado a `personal_voluntario.dni` con `token_recuperacion IS NOT NULL`.
- **Postcondiciones**: Se actualizó `usuario.password_hash`, se limpió `usuario.token_recuperacion = NULL`, `expiracion_token = NULL`, `debe_cambiar_password = 0`, se incrementó `password_recovery_state.revision` y se creó instancia en `log_auditoria`.

### actualizarParametrosSistema(version, datosParametros, id_usuario)
- **Responsabilidades**: Validar rangos de configuración, verificar versión CAS y persistir `parametro_sistema`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-04: Configurar parámetros del sistema.
- **Notas**: Registra valores anteriores y posteriores en `log_auditoria`.
- **Excepciones**: Conflicto de versión CAS (`version != parametro_sistema.version`); violación de rangos `CHECK`.
- **Salida**: Nueva `version` entera.
- **Precondiciones**: Existe `parametro_sistema` con `id = 1`; `id_usuario` pertenece a `SuperAdmin`.
- **Postcondiciones**: Se actualizó la fila `parametro_sistema` (`id = 1`) incrementando `version = version + 1` y se creó una instancia en `log_auditoria` con `tabla_afectada = 'parametro_sistema'`.

### consultarAuditoria(fecha_desde, fecha_hasta, tabla_afectada, accion, pagina)
- **Responsabilidades**: Consultar y paginar `log_auditoria` unido a `usuario` según `parametro_sistema.paginacion_filas`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-05: Consultar historial de auditoría.
- **Notas**: Solo lectura; protegido por triggers de inmutabilidad.
- **Excepciones**: Rango de fechas inválido.
- **Salida**: Lista paginada de registros de `log_auditoria`.
- **Precondiciones**: Actor autenticado con rol `SuperAdmin`.
- **Postcondiciones**: Sin modificaciones en base de datos (consulta pura).

### restablecerPinFichaje(id_voluntario, nuevo_pin, id_usuario)
- **Responsabilidades**: Validar formato de 4 dígitos, calcular hash `bcrypt` y actualizar `personal_voluntario.pin_fichaje`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-45: Restablecer PIN de fichaje.
- **Notas**: El PIN en claro nunca se almacena en `log_auditoria`.
- **Excepciones**: `nuevo_pin` no cumple 4 dígitos; voluntario inexistente.
- **Salida**: Booleano de confirmación.
- **Precondiciones**: Existe `personal_voluntario` con `id_voluntario`.
- **Postcondiciones**: Se actualizó `personal_voluntario.pin_fichaje` y se creó una instancia en `log_auditoria` con `tabla_afectada = 'personal_voluntario'`.

### restablecerCuentaWeb(id_usuario_objetivo, id_usuario_actor)
- **Responsabilidades**: Generar clave temporal de 8 dígitos, actualizar `password_hash` y exigir cambio en próximo login.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-56: Restablecer administrativamente cuenta web de personal.
- **Notas**: La clave temporal se muestra una sola vez en pantalla.
- **Excepciones**: Usuario objetivo inexistente; actor sin privilegios.
- **Salida**: Cadena con la contraseña temporal generada.
- **Precondiciones**: Existe `usuario` con `id_usuario = id_usuario_objetivo`.
- **Postcondiciones**: Se actualizó `usuario.password_hash` y `usuario.debe_cambiar_password = 1`, y se creó una instancia en `log_auditoria`.

---

## Módulo MOD-F-02: Padrón de Personal Voluntario

### buscarPersonalVoluntario(filtroTexto, funcion_operativa, activo, orden, pagina)
- **Responsabilidades**: Filtrar, ordenar y paginar el padrón de `personal_voluntario`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-06: Buscar personal voluntario.
- **Notas**: Soporta exportación CSV y PDF.
- **Excepciones**: Ninguna.
- **Salida**: Lista paginada de voluntarios.
- **Precondiciones**: Actor autenticado como `SuperAdmin`.
- **Postcondiciones**: Sin modificaciones en base de datos.

### registrarPersonalVoluntario(datosVoluntario, datosCuentaWeb, id_usuario)
- **Responsabilidades**: Crear registro en `personal_voluntario` y opcionalmente en `usuario` y `auxiliar_sala` en transacción.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-07: Registrar personal voluntario.
- **Notas**: Si `funcion_operativa = 'Auxiliar de Sala'`, crea registro en `auxiliar_sala`.
- **Excepciones**: `dni` o `username` duplicado (`UNIQUE`); `valor_hora < 0`.
- **Salida**: `id_voluntario` creado.
- **Precondiciones**: Actor `SuperAdmin`; `dni` inexistente en `personal_voluntario`.
- **Postcondiciones**: Se creó una instancia en `personal_voluntario` (`activo = 1`), opcionalmente en `usuario` (`id_rol` asociado) y `auxiliar_sala` (`id_voluntario` asociado), y una instancia en `log_auditoria`.

### modificarPersonalVoluntario(id_voluntario, datosVoluntario, id_usuario)
- **Responsabilidades**: Actualizar atributos personales, laborales y de cuenta web sincronizados.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-08: Modificar personal voluntario.
- **Notas**: No altera tarifas ya congeladas en `liquidacion`.
- **Excepciones**: Voluntario inexistente; `valor_hora < 0`; datos inválidos.
- **Salida**: Booleano de confirmación.
- **Precondiciones**: Existe `personal_voluntario` con `id_voluntario`.
- **Postcondiciones**: Se actualizó `personal_voluntario` (y `auxiliar_sala`/`usuario` si corresponde) y se creó una instancia en `log_auditoria`.

### cambiarEstadoPersonalVoluntario(id_voluntario, activo, id_usuario)
- **Responsabilidades**: Aplicar baja lógica (`activo = 0`) o reactivación individual/en lote en `personal_voluntario` y `usuario`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-09: Dar de baja personal voluntario.
- **Notas**: Nunca ejecuta `DELETE` físico.
- **Excepciones**: Voluntario inexistente.
- **Salida**: Cantidad de registros actualizados.
- **Precondiciones**: Existen los `id_voluntario` en `personal_voluntario`.
- **Postcondiciones**: Se actualizó `personal_voluntario.activo`, `fecha_baja`/`estado`, `usuario.activo` vinculado y se creó instancia en `log_auditoria`.

---

## Módulo MOD-F-03: Disponibilidad, Inasistencias y Custodia Ex-Ante

### guardarDisponibilidadAuxiliar(id_auxiliar, bloquesDisponibilidad, id_usuario)
- **Responsabilidades**: Persistir la disponibilidad semanal por día y turno en `disponibilidad_auxiliar`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-10: Registrar disponibilidad de auxiliar.
- **Notas**: Respeta índice único `uk_auxiliar_dia_turno`.
- **Excepciones**: Auxiliar inexistente; incumplimiento de `disponibilidad_horas`.
- **Salida**: Booleano de confirmación.
- **Precondiciones**: Existe `auxiliar_sala` con `id_auxiliar`.
- **Postcondiciones**: Se crearon/actualizaron instancias en `disponibilidad_auxiliar` asociadas a `id_auxiliar` y se registró en `log_auditoria`.

### informarInasistenciaAuxiliar(id_auxiliar, fecha_ausencia, turno, tipo_novedad, motivo, observacion, id_usuario)
- **Responsabilidades**: Registrar aviso en `aviso_inasistencia` y actualizar cobertura de sala asignada si corresponde.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-11: Informar inasistencia de auxiliar.
- **Notas**: Dispara alerta `'Sala Descubierta'` si existía asignación activa.
- **Excepciones**: Auxiliar inexistente; motivo vacío.
- **Salida**: `id_aviso` creado.
- **Precondiciones**: Existe `auxiliar_sala` con `id_auxiliar`.
- **Postcondiciones**: Se creó instancia en `aviso_inasistencia` (`estado = 'Vigente'`), se actualizó `asignacion_sala_turno.estado_cobertura = 'Requiere Suplente'` (si aplicaba), se creó `alerta_sistema` y se registró en `log_auditoria`.

### asignarAuxiliarSalaTurno(id_auxiliar, id_espacio, fecha_asignacion, turno, es_habitual, id_usuario_directora)
- **Responsabilidades**: Crear/actualizar asignación de custodia en `asignacion_sala_turno` (o `asignacion_habitual_sala`) y guardar snapshot inmutable.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-12: Asignar auxiliar a sala y turno.
- **Notas**: Habilita la cadena de custodia ex-ante para CU-30.
- **Excepciones**: Auxiliar o espacio inactivo/inexistente.
- **Salida**: `id_asignacion` y `version` de custodia.
- **Precondiciones**: Existen `auxiliar_sala`, `espacio_formativo` (`activo = 1`) y `usuario` directora.
- **Postcondiciones**: Se creó/actualizó `asignacion_sala_turno` (`estado_cobertura = 'Activa'`), se creó instancia inmutable en `asignacion_custodia_version` (con `id_asignacion` e `id_usuario` asociados) y se registró en `log_auditoria`.

---

## Módulo MOD-F-04: Terminal de Fichaje y Jornadas

### registrarEntradaTerminal(dni, codigo_verificacion, token_terminal)
- **Responsabilidades**: Validar terminal en `dispositivo_fichaje`, verificar `fichaje_verificacion_token` y abrir `jornada`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-13: Registrar entrada de personal.
- **Notas**: Reinicia vista de terminal tras 3 segundos.
- **Excepciones**: Terminal revocada/vencida; código inválido/expirado; ya existe jornada `'Abierta'`.
- **Salida**: `id_jornada` y `hora_entrada`.
- **Precondiciones**: Existe `dispositivo_fichaje` vigente y `personal_voluntario` activo sin jornada `'Abierta'`.
- **Postcondiciones**: Se actualizó `fichaje_verificacion_token.used_at`, se creó instancia en `jornada` (`estado_jornada = 'Abierta'`, `id_voluntario` asociado) y se registró en `log_auditoria`.

### registrarSalidaTerminal(dni, codigo_verificacion, token_terminal)
- **Responsabilidades**: Validar terminal y token, cerrar la jornada `'Abierta'` y calcular `horas_trabajadas`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-14: Registrar salida de personal.
- **Notas**: El cálculo de horas alimenta `liquidacion`.
- **Excepciones**: Sin jornada `'Abierta'`; código inválido/expirado.
- **Salida**: `id_jornada` y `horas_trabajadas`.
- **Precondiciones**: Existe `jornada` con `estado_jornada = 'Abierta'` para `id_voluntario`.
- **Postcondiciones**: Se actualizó `jornada.hora_salida`, `horas_trabajadas`, `estado_jornada = 'Cerrada'`, se marcó `used_at` y se creó instancia en `log_auditoria`.

### resolverJornadaInconclusa(id_jornada, nuevo_estado, hora_salida, justificacion_directora, id_usuario)
- **Responsabilidades**: Regularizar o anular una jornada `'Inconclusa'` con justificación obligatoria de Dirección.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-15: Resolver jornada laboral inconclusa.
- **Notas**: Destraba la liquidación del voluntario en CU-16.
- **Excepciones**: Justificación vacía; `hora_salida <= hora_entrada`; jornada no está `'Inconclusa'`.
- **Salida**: Booleano de confirmación.
- **Precondiciones**: Existe `jornada` con `estado_jornada = 'Inconclusa'`.
- **Postcondiciones**: Se actualizó `jornada.estado_jornada` (`'Regularizada'` o `'Anulada'`), `hora_salida`, `horas_trabajadas`, `justificacion_directora`; se marcó `alerta_sistema.leida = 1` y se registró en `log_auditoria`.

### cerrarJornadasSinSalidaCron(fecha_corte)
- **Responsabilidades**: Marcar como `'Inconclusa'` todas las jornadas `'Abierta'` previas a `fecha_corte` y emitir alertas.
- **Tipo**: Sistema (Cron).
- **Referencias cruzadas**: CU-40: Cerrar entradas de personal sin salida.
- **Notas**: Ejecutado por `bin/cron.php`.
- **Excepciones**: Ninguna.
- **Salida**: Cantidad de jornadas cerradas como inconclusas.
- **Precondiciones**: Ejecución de tarea programada.
- **Postcondiciones**: Se actualizaron filas en `jornada` a `estado_jornada = 'Inconclusa'`, se crearon instancias en `alerta_sistema` (`tipo_alerta = 'Jornada Inconclusa'`, `id_jornada` asociado) y se registró en `log_auditoria`.

---

## Módulo MOD-F-05: Liquidación Semanal y Recibo PDF

### liquidarHonorariosSemanales(id_voluntario, fecha_desde, fecha_hasta, ajuste_monto, ajuste_concepto, id_usuario)
- **Responsabilidades**: Validar ausencia de jornadas inconclusas, congelar tarifa y jornadas en `liquidacion` y `liquidacion_jornada`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-16: Liquidar honorarios semanales.
- **Notas**: Trigger `trg_validar_y_congelar_liquidacion` congela `tarifa_hora_congelada` y calcula `monto_total`.
- **Excepciones**: Existen jornadas `'Inconclusa'` (HTTP 409); sin jornadas liquidables (HTTP 422); jornada ya liquidada (`uq_liquidacion_jornada`).
- **Salida**: `id_liquidacion`, `monto_total`, `tarifa_hora_congelada`.
- **Precondiciones**: Existe `personal_voluntario`; no hay jornadas `'Inconclusa'` entre `fecha_desde` y `fecha_hasta`.
- **Postcondiciones**: Se creó instancia en `liquidacion` (`id_voluntario` asociado), se crearon instancias inmutables en `liquidacion_jornada` (`id_liquidacion` e `id_jornada` asociados) y se registró en `log_auditoria`.

### generarReciboLiquidacionPdf(id_liquidacion, id_usuario)
- **Responsabilidades**: Compilar el comprobante no fiscal A4 desde los snapshots congelados y generar PDF con Dompdf.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-17: Generar recibo de liquidación.
- **Notas**: No recalcula tarifa ni horas actuales.
- **Excepciones**: `id_liquidacion` inexistente (HTTP 404).
- **Salida**: Stream binario PDF A4.
- **Precondiciones**: Existe `liquidacion` y sus filas en `liquidacion_jornada`.
- **Postcondiciones**: Se actualizó opcionalmente `liquidacion.ruta_recibo_pdf` y se creó instancia en `log_auditoria`.

---

## Módulo MOD-F-06: Tutores 1:N, Infantes y Espacios Formativos

### buscarInfantes(filtroTexto, estado_expediente, id_espacio, orden)
- **Responsabilidades**: Buscar y ordenar infantes con su tutor y matrícula vigente.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-18: Buscar infante.
- **Notas**: Respeta separación de datos clínicos según rol.
- **Excepciones**: Ninguna.
- **Salida**: Lista de registros de `infante`.
- **Precondiciones**: Usuario autenticado.
- **Postcondiciones**: Sin modificaciones en base de datos.

### registrarTutorResponsable(datosTutor, id_usuario)
- **Responsabilidades**: Validar unicidad de DNI y formato de teléfono, e insertar en `tutor_responsable`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-19: Registrar tutor responsable.
- **Notas**: Entidad padre 1:N de `infante`.
- **Excepciones**: `dni` duplicado; teléfono WhatsApp inválido.
- **Salida**: `id_tutor` creado.
- **Precondiciones**: Actor `SuperAdmin`.
- **Postcondiciones**: Se creó instancia en `tutor_responsable` y se registró en `log_auditoria`.

### modificarTutorResponsable(id_tutor, datosTutor, id_usuario)
- **Responsabilidades**: Actualizar datos de contacto y domicilio en `tutor_responsable`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-20: Modificar tutor responsable.
- **Notas**: Impacta en todos los infantes vinculados al tutor.
- **Excepciones**: Tutor inexistente; `dni` duplicado; datos inválidos.
- **Salida**: Booleano de confirmación.
- **Precondiciones**: Existe `tutor_responsable` con `id_tutor`.
- **Postcondiciones**: Se actualizó `tutor_responsable` y se creó instancia en `log_auditoria`.

### registrarEspacioFormativo(datosEspacio, id_usuario)
- **Responsabilidades**: Crear sala o taller en `espacio_formativo` inicializando `cupo_disponible = cupo_maximo`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-21: Registrar sala o taller.
- **Notas**: Cumple `chk_cupo_coherente`.
- **Excepciones**: `cupo_maximo <= 0`; horarios inválidos.
- **Salida**: `id_espacio` creado.
- **Precondiciones**: Actor `SuperAdmin`.
- **Postcondiciones**: Se creó instancia en `espacio_formativo` (`activo = 1`) y se registró en `log_auditoria`.


---

## Módulo MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia

### inscribirListaEsperaFifo(id_infante, id_espacio_solicitado, id_usuario)
- **Responsabilidades**: Registrar solicitud en `lista_espera` respetando orden FIFO (`fecha_hora_inscripcion`).
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-22: Inscribir aspirante en lista de espera.
- **Notas**: Evita inscripciones duplicadas activas para el mismo espacio.
- **Excepciones**: Infante ya matriculado o en espera activa en ese espacio.
- **Salida**: `id_espera` creado.
- **Precondiciones**: Existen `infante` y `espacio_formativo`.
- **Postcondiciones**: Se creó instancia en `lista_espera` (`estado_espera = 'En Cola FIFO'`, `id_infante` e `id_espacio_solicitado` asociados) y se registró en `log_auditoria`.

### responderVacanteAsignada(id_espera_o_token, decision)
- **Responsabilidades**: Registrar confirmación o rechazo de una vacante notificada dentro del plazo vigente.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-23: Confirmar vacante asignada.
- **Notas**: Si rechaza, habilita promoción del siguiente en cola FIFO.
- **Excepciones**: Token inválido; `fecha_hora_vencimiento <= NOW()`; estado distinto de `'Vacante Notificada'`.
- **Salida**: Nuevo `estado_espera` (`'Confirmada'` o `'Rechazada'`).
- **Precondiciones**: Existe `lista_espera` en `'Vacante Notificada'`.
- **Postcondiciones**: Se actualizó `lista_espera.estado_espera` y se creó instancia en `log_auditoria`.

### matricularInfanteEnSala(id_infante, id_espacio, ciclo_lectivo, fecha_alta, id_usuario)
- **Responsabilidades**: Crear matrícula `'Vigente'`, activar expediente infantil y decrementar cupo disponible en transacción.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-24: Matricular infante en sala.
- **Notas**: Protegido por `chk_cupo_coherente`.
- **Excepciones**: `cupo_disponible = 0`; matrícula vigente duplicada.
- **Salida**: `id_matricula` creado.
- **Precondiciones**: `espacio_formativo.cupo_disponible > 0` y existe `infante`.
- **Postcondiciones**: Se creó instancia en `matricula` (`estado_matricula = 'Vigente'`, `id_infante` e `id_espacio` asociados), se actualizó `infante.estado_expediente = 'Activo'`, se decrementó `espacio_formativo.cupo_disponible` y se registró en `log_auditoria`.

### modificarDatosInfante(id_infante, datosInfante, id_usuario)
- **Responsabilidades**: Actualizar datos filiatorios y autorizados de retiro en `infante`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-25: Modificar datos de infante.
- **Notas**: Mantiene intacto el historial clínico y de asistencia.
- **Excepciones**: Infante inexistente; `dni` duplicado; `fecha_nacimiento` inválida.
- **Salida**: Booleano de confirmación.
- **Precondiciones**: Existe `infante` con `id_infante`.
- **Postcondiciones**: Se actualizó `infante` y se creó instancia en `log_auditoria`.

### darDeBajaInfante(id_infante, motivo_baja, id_usuario)
- **Responsabilidades**: Ejecutar baja lógica de `infante` y su `matricula` vigente, liberando el cupo en `espacio_formativo`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-26: Dar de baja infante.
- **Notas**: Trigger `trg_impedir_delete_infante` impide `DELETE`.
- **Excepciones**: `motivo_baja` vacío; infante inexistente.
- **Salida**: Booleano de confirmación.
- **Precondiciones**: Existe `infante` en estado `'Activo'`.
- **Postcondiciones**: Se actualizó `infante.estado_expediente = 'Baja Logica'`, `fecha_baja`, `motivo_baja`, `matricula.estado_matricula = 'Inactiva'`, se incrementó `espacio_formativo.cupo_disponible` y se registró en `log_auditoria`.

### trasladarInfantesEnLote(ids_matricula, id_espacio_destino, id_usuario)
- **Responsabilidades**: Reasignar múltiples matrículas vigentes al espacio destino ajustando cupos origen y destino atómicamente.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-27: Trasladar infantes de sala o turno en lote.
- **Notas**: Transacción todo-o-nada.
- **Excepciones**: `cupo_disponible` insuficiente en destino.
- **Salida**: Cantidad de matrículas trasladadas.
- **Precondiciones**: Existen las matrículas y el espacio destino tiene cupo suficiente.
- **Postcondiciones**: Se actualizó `matricula.id_espacio` para cada elemento, se ajustó `espacio_formativo.cupo_disponible` en origen y destino y se registró en `log_auditoria`.

### consultarLegajoInfante(id_infante, nombre_rol)
- **Responsabilidades**: Consolidar legajo del infante aplicando proyección clínica diferenciada según `nombre_rol`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-28: Consultar legajo de infante.
- **Notas**: El rol `Personal Pedagogico` no recibe diagnósticos confidenciales.
- **Excepciones**: Infante inexistente (HTTP 404).
- **Salida**: Estructura proyectada del legajo.
- **Precondiciones**: Existe `infante` con `id_infante`.
- **Postcondiciones**: Sin modificaciones en base de datos.

### consultarCustodiaHistoricaInfante(id_infante, fecha_desde, fecha_hasta)
- **Responsabilidades**: Reconstruir la cadena de custodia histórica cruzando asistencia, eventos y versiones de asignación.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-29: Consultar responsable a cargo de infante.
- **Notas**: Solo lectura para `SuperAdmin`.
- **Excepciones**: Infante inexistente.
- **Salida**: Lista cronológica de responsables a cargo.
- **Precondiciones**: Directora autenticada.
- **Postcondiciones**: Sin modificaciones en base de datos.

### registrarAsistenciaSala(id_espacio, fecha, turno, registrosPresentismo, id_usuario)
- **Responsabilidades**: Verificar custodia ex-ante en `asignacion_sala_turno` y persistir presentismo diario más evento inmutable.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-30: Tomar asistencia de infantes.
- **Notas**: Bloqueado si la sala no tiene auxiliar asignado.
- **Excepciones**: Sin `asignacion_sala_turno` activa para `(id_espacio, fecha, turno)`.
- **Salida**: Cantidad de asistencias registradas.
- **Precondiciones**: Existe `asignacion_sala_turno` activa y matrículas vigentes.
- **Postcondiciones**: Se crearon/actualizaron filas en `asistencia_infante` (`id_matricula` e `id_asignacion_custodia` asociados), se crearon instancias inmutables en `asistencia_evento` y se registró en `log_auditoria`.

### registrarRetiroAnticipado(id_asistencia, id_asignacion, id_usuario)
- **Responsabilidades**: Registrar retiro anticipado sobre una asistencia `'Presente'` del día y su evento inmutable.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-30: Tomar asistencia de infantes (y retiros anticipados).
- **Notas**: Impacta en el conteo de raciones de comedor (`orden_comedor`).
- **Excepciones**: Ya existe retiro activo (`uk_retiro_activo`).
- **Salida**: `id_retiro` creado.
- **Precondiciones**: Existe `asistencia_infante` y `asignacion_sala_turno` vigente.
- **Postcondiciones**: Se creó instancia en `retiro_infante` (`activo = 1`), instancia inmutable en `retiro_evento` (`tipo = 'Registro'`) y registro en `log_auditoria`.

### vencerVacantesExpiradasCron(fecha_hora_actual)
- **Responsabilidades**: Expirar ofertas vencidas en `lista_espera`, promover al siguiente en cola FIFO y emitir alerta.
- **Tipo**: Sistema (Cron).
- **Referencias cruzadas**: CU-41: Vencer vacante no confirmada.
- **Notas**: Usa `parametro_sistema.vacante_horas`.
- **Excepciones**: Ninguna.
- **Salida**: Cantidad de vacantes expiradas.
- **Precondiciones**: Ejecución de `CronAutomations`.
- **Postcondiciones**: Se actualizó `lista_espera.estado_espera = 'Expirada'` y del siguiente aspirante a `'Vacante Notificada'`, se creó `alerta_sistema` (`'Vacante FIFO Expirada'`) y se registró en `log_auditoria`.

### darDeBajaInfantesEnLote(ids_infante, motivo_baja, id_usuario)
- **Responsabilidades**: Aplicar baja lógica masiva de infantes y matrículas liberando cupos.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-46: Dar de baja infantes en lote.
- **Notas**: Transacción atómica.
- **Excepciones**: `motivo_baja` vacío; lista vacía.
- **Salida**: Cantidad de bajas procesadas.
- **Precondiciones**: Existen los `id_infante`.
- **Postcondiciones**: Se actualizaron `infante`, `matricula` y `espacio_formativo.cupo_disponible`, y se registró en `log_auditoria`.

### reactivarMatriculasEnLote(ids_infante, id_espacio, ciclo_lectivo, id_usuario)
- **Responsabilidades**: Reactivar en lote infantes dados de baja matriculándolos en `id_espacio` con control de cupo.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-47: Reactivar matrículas en lote.
- **Notas**: Protegido por `chk_cupo_coherente`.
- **Excepciones**: Cupo insuficiente en `id_espacio`.
- **Salida**: Cantidad de reactivaciones procesadas.
- **Precondiciones**: `espacio_formativo.cupo_disponible >= count(ids_infante)`.
- **Postcondiciones**: Se actualizó `infante.estado_expediente = 'Activo'`, se crearon/reactivaron filas en `matricula`, se decrementó `cupo_disponible` y se registró en `log_auditoria`.

### registrarObservacionPedagogica(id_infante, observacion, id_usuario)
- **Responsabilidades**: Insertar nota pedagógica cronológica append-only en `observacion_pedagogica`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-55: Registrar observaciones pedagógicas de infante.
- **Notas**: No sobrescribe observaciones previas.
- **Excepciones**: `observacion` vacía.
- **Salida**: `id_observacion` creado.
- **Precondiciones**: Existen `infante` y `usuario`.
- **Postcondiciones**: Se creó instancia en `observacion_pedagogica` (`id_infante` e `id_usuario` asociados) y se registró en `log_auditoria`.

---

## Módulo MOD-F-08: Expediente Clínico 3FN (Ley N.º 25.326)

### guardarFichaMedicaBasica(id_infante, datosFicha, id_usuario)
- **Responsabilidades**: Crear o actualizar datos basales en `ficha_medica` (relación 1:1).
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-31: Registrar datos básicos de ficha médica.
- **Notas**: Reservado a `SuperAdmin`.
- **Excepciones**: `peso_kg <= 0` o `talla_cm <= 0`.
- **Salida**: `id_ficha`.
- **Precondiciones**: Existe `infante` con `id_infante`.
- **Postcondiciones**: Se creó o actualizó instancia en `ficha_medica` (`id_infante` asociado) y se registró en `log_auditoria`.

### registrarVacunaInfante(id_ficha, datosVacuna, id_usuario)
- **Responsabilidades**: Registrar dosis de vacuna validando coherencia estado/fecha y unicidad por dosis.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-32: Registrar vacuna de infante.
- **Notas**: Si `estado_vacunacion = 'Pendiente'`, vincula alerta `'Dosis Pendiente'`.
- **Excepciones**: Violación de `chk_vacuna_estado_fecha` o `uk_ficha_vacuna_dosis`.
- **Salida**: `id_vacuna` creado.
- **Precondiciones**: Existe `ficha_medica` con `id_ficha`.
- **Postcondiciones**: Se creó instancia en `vacuna_infante` (`id_ficha` asociado), opcionalmente en `alerta_sistema`, y se registró en `log_auditoria`.

### registrarAlergiaInfante(id_ficha, datosAlergia, id_usuario)
- **Responsabilidades**: Registrar alergia alimentaria con menú sustituto obligatorio en `alergia_infante`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-33: Registrar alergia alimentaria.
- **Notas**: Impacta inmediatamente en `/comedor` y `/salud-preventiva`.
- **Excepciones**: `menu_sustituto_indicado` vacío (`chk_menu_sustituto_obligatorio`).
- **Salida**: `id_alergia` creado.
- **Precondiciones**: Existe `ficha_medica` con `id_ficha`.
- **Postcondiciones**: Se creó instancia en `alergia_infante` (`id_ficha` asociado, `activa = 1`) y se registró en `log_auditoria`.

### registrarAptoFisico(id_ficha, datosApto, id_usuario)
- **Responsabilidades**: Registrar certificado de apto físico y cerrar alertas de apto vencido del infante.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-34: Registrar apto físico.
- **Notas**: Proyectado en vista `certificado_apto_fisico`.
- **Excepciones**: `fecha_vencimiento < fecha_emision`.
- **Salida**: `id_apto` creado.
- **Precondiciones**: Existe `ficha_medica` con `id_ficha`.
- **Postcondiciones**: Se creó instancia en `apto_fisico` (`id_ficha` asociado), se actualizaron alertas previas a `leida = 1` y se registró en `log_auditoria`.

### registrarEstudioCardiograma(id_ficha, datosCardiograma, id_usuario)
- **Responsabilidades**: Registrar estudio cardiológico exigiendo indicaciones cuando el diagnóstico no es `'Normal'`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-35: Registrar estudio de cardiograma.
- **Notas**: Datos reservados a Dirección.
- **Excepciones**: Violación de `chk_indicaciones_cardiologicas_obligatorias`.
- **Salida**: `id_cardiograma` creado.
- **Precondiciones**: Existe `ficha_medica` con `id_ficha`.
- **Postcondiciones**: Se creó instancia en `estudio_cardiograma` (`id_ficha` asociado) y se registró en `log_auditoria`.

### emitirAlertasAptosVencidos(fecha_referencia)
- **Responsabilidades**: Detectar infantes activos con apto vencido y emitir alerta única por infante.
- **Tipo**: Sistema (Cron / Control).
- **Referencias cruzadas**: CU-50: Emitir alerta por vencimiento de apto físico.
- **Notas**: Unicidad garantizada por `uk_alerta_apto_pendiente`.
- **Excepciones**: Ninguna.
- **Salida**: Cantidad de alertas emitidas.
- **Precondiciones**: Tablas `infante`, `ficha_medica`, `apto_fisico` disponibles.
- **Postcondiciones**: Se crearon instancias en `alerta_sistema` (`tipo_alerta = 'Apto Fisico Vencido'`, `id_infante_apto` asociado) y se registró en `log_auditoria`.

---

## Módulo MOD-F-09: Tablero Bromatológico y Orden de Comedor

### emitirOrdenComedor(fecha, turno_opcional, id_usuario)
- **Responsabilidades**: Calcular raciones estándar y especiales según `comedor_corte_turno_hora`, excluyendo retiros activos, y persistir `orden_comedor`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-36: Emitir orden de comedor con alertas alimentarias.
- **Notas**: Omite diagnósticos reservados (Ley N.º 25.326).
- **Excepciones**: Ninguna.
- **Salida**: `id_orden`, `raciones_estandar`, `raciones_especiales_alergia`.
- **Precondiciones**: Actor `SuperAdmin`.
- **Postcondiciones**: Se creó instancia en `orden_comedor` y se registró en `log_auditoria`.

### consultarTableroComedor(fecha, id_usuario)
- **Responsabilidades**: Consultar resumen en vivo de comensales, alergias activas e historial de `orden_comedor`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-52: Consultar tablero de comedor.
- **Notas**: Exclusivo de `SuperAdmin`.
- **Excepciones**: Acceso denegado a otros roles (HTTP 403).
- **Salida**: Datos del tablero de comedor.
- **Precondiciones**: Directora autenticada.
- **Postcondiciones**: Sin modificaciones en base de datos.

---

## Módulo MOD-F-10: Pólizas de Seguro Convenio EBY

### registrarPolizaSeguro(datosPoliza, id_usuario)
- **Responsabilidades**: Registrar nueva póliza EBY validando unicidad de número y vigencia.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-37: Registrar póliza de seguro.
- **Notas**: Calcula `estado_poliza` según `alerta_seguro_dias`.
- **Excepciones**: `numero_poliza` duplicado; `fecha_vencimiento <= fecha_vigencia_desde`.
- **Salida**: `id_poliza` creado.
- **Precondiciones**: Actor `SuperAdmin`.
- **Postcondiciones**: Se creó instancia en `poliza_seguro` y se registró en `log_auditoria`.

### modificarPolizaSeguro(id_poliza, datosPoliza, id_usuario)
- **Responsabilidades**: Actualizar póliza y generar snapshot JSON inmutable en `poliza_seguro_version`.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-48: Modificar póliza de seguro.
- **Notas**: Protegido por triggers de inmutabilidad en `poliza_seguro_version`.
- **Excepciones**: Póliza inexistente; datos inválidos.
- **Salida**: Número de `version` generada.
- **Precondiciones**: Existe `poliza_seguro` con `id_poliza`.
- **Postcondiciones**: Se actualizó `poliza_seguro`, se creó instancia inmutable en `poliza_seguro_version` (`operacion = 'Actualizar'`, `id_poliza` e `id_usuario` asociados) y se registró en `log_auditoria`.

### renovarPolizaSeguro(id_poliza, fecha_vigencia_desde, fecha_vencimiento, numero_poliza_opcional, id_usuario)
- **Responsabilidades**: Renovar vigencia de póliza, registrar snapshot `'Renovar'` y resolver alertas previas.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-49: Renovar póliza de seguro.
- **Notas**: Mantiene continuidad histórica EBY.
- **Excepciones**: Póliza inexistente; `fecha_vencimiento <= fecha_vigencia_desde`.
- **Salida**: Número de `version` generada.
- **Precondiciones**: Existe `poliza_seguro` con `id_poliza`.
- **Postcondiciones**: Se actualizó `poliza_seguro` (`estado_poliza = 'Vigente'`), se creó instancia inmutable en `poliza_seguro_version` (`operacion = 'Renovar'`) y se registró en `log_auditoria`.

---

## Módulo MOD-F-11: Motor de Alertas Preventivas y WhatsApp Directo

### emitirAlertasSegurosPorVencer(fecha_referencia)
- **Responsabilidades**: Actualizar `estado_poliza` según `alerta_seguro_dias` y emitir alertas críticas en `alerta_sistema`.
- **Tipo**: Sistema (Cron / Control).
- **Referencias cruzadas**: CU-38: Emitir alerta por vencimiento de seguros.
- **Notas**: Parámetro dinámico desde `parametro_sistema`.
- **Excepciones**: Ninguna.
- **Salida**: Cantidad de alertas generadas.
- **Precondiciones**: Existen pólizas en `poliza_seguro`.
- **Postcondiciones**: Se actualizó `poliza_seguro.estado_poliza`, se crearon instancias en `alerta_sistema` (`tipo_alerta = 'Vencimiento Seguro EBY'`) y se registró en `log_auditoria`.

### emitirAlertasInasistenciasReiteradas(fecha_referencia)
- **Responsabilidades**: Detectar infantes con ausencias `>= faltas_limite` y emitir alerta con enlace WhatsApp al tutor.
- **Tipo**: Sistema (Cron / Control).
- **Referencias cruzadas**: CU-39: Emitir alerta por inasistencias reiteradas.
- **Notas**: No punitiva; inactiva si `faltas_limite IS NULL`.
- **Excepciones**: Ninguna.
- **Salida**: Cantidad de alertas generadas.
- **Precondiciones**: `parametro_sistema.faltas_limite` configurado.
- **Postcondiciones**: Se crearon instancias en `alerta_sistema` (`tipo_alerta = 'Inasistencia Reiterada Infante'`, `enlace_whatsapp_uri`) y se registró en `log_auditoria`.

### emitirAlertasOmisionAsistencia(fecha_referencia)
- **Responsabilidades**: Detectar salas sin carga de asistencia tras fin de franja y emitir alerta única por sala/fecha/turno.
- **Tipo**: Sistema (Cron / Control).
- **Referencias cruzadas**: CU-51: Emitir alerta por omisión de asistencia de sala.
- **Notas**: Unicidad garantizada por `uk_alerta_omision_pendiente`.
- **Excepciones**: Ninguna.
- **Salida**: Cantidad de alertas generadas.
- **Precondiciones**: Franjas configuradas en `parametro_sistema`.
- **Postcondiciones**: Se crearon instancias en `alerta_sistema` (`tipo_alerta = 'Carga de asistencia incompleta'`) y se registró en `log_auditoria`.

---

## Módulo MOD-F-12: Dashboards Estadísticos y Secretario IA Local (Nivel 1)

### generarBorradorMemoriaIA(anio_ejercicio, tipo_plantilla, periodo_mes, notas_crudas, opciones, id_usuario)
- **Responsabilidades**: Agregar métricas anonimizadas (cero PII), expandir Glosario Barrio A-4, invocar Ollama (`ia_modelo`, `ia_timeout_segundos`) con fallback determinístico offline y persistir borrador.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-42: Generar borrador de memoria anual con IA.
- **Notas**: Soporta 6 plantillas oficiales EBY/DGPJRP.
- **Excepciones**: Error de validación en parámetros de entrada (fallback absorbe caída de Ollama).
- **Salida**: `id_memoria` y flag `generado_fallback`.
- **Precondiciones**: Actor `SuperAdmin`.
- **Postcondiciones**: Se creó instancia en `memoria_anual_ia` (`estado_documento = 'Borrador Preliminar'`, `declaracion_revision_humana = 0`) y se registró en `log_auditoria`.

### aprobarMemoriaAnual(id_memoria, declaracion_revision_humana, id_usuario)
- **Responsabilidades**: Validar declaración humana obligatoria y aprobar oficialmente el documento.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-43: Aprobar memoria anual.
- **Notas**: Protegido por `chk_human_in_the_loop_aprobacion`.
- **Excepciones**: `declaracion_revision_humana != 1`; estado no es `'Borrador Preliminar'`.
- **Salida**: Booleano de confirmación.
- **Precondiciones**: Existe `memoria_anual_ia` en `'Borrador Preliminar'`.
- **Postcondiciones**: Se actualizó `memoria_anual_ia.estado_documento = 'Aprobado Oficial'`, `declaracion_revision_humana = 1`, `aprobado_por_directora = id_usuario`, `fecha_hora_aprobacion = NOW()`, y se registró en `log_auditoria`.

### descargarMemoriaAnualPdf(id_memoria, version_reapertura_opcional, id_usuario)
- **Responsabilidades**: Compilar documento oficial y anexos seleccionados (`report_evidence`, `report_attachment_selection`, `report_incident_selection`) en PDF A4 foliado.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-44: Descargar memoria anual aprobada en PDF.
- **Notas**: Usa `PdfService` y `EvidenceAppendix`.
- **Excepciones**: Documento no aprobado ni versión histórica válida.
- **Salida**: Stream binario PDF A4.
- **Precondiciones**: Existe `memoria_anual_ia` aprobada (o snapshot en `annual_report_reopenings`).
- **Postcondiciones**: Se actualizó opcionalmente `memoria_anual_ia.ruta_memoria_pdf` y se registró en `log_auditoria`.

### editarBorradorMemoriaAnual(id_memoria, texto_final_editado, id_usuario)
- **Responsabilidades**: Guardar edición manual de la Directora sobre un borrador preliminar.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-53: Revisar y editar borrador de memoria anual.
- **Notas**: Bloqueado si ya está `'Aprobado Oficial'` (requiere reapertura en `annual_report_reopenings`).
- **Excepciones**: Estado distinto de `'Borrador Preliminar'`.
- **Salida**: Booleano de confirmación.
- **Precondiciones**: Existe `memoria_anual_ia` en `'Borrador Preliminar'`.
- **Postcondiciones**: Se actualizó `memoria_anual_ia.texto_final_editado` y se registró en `log_auditoria`.

### descartarBorradorMemoriaAnual(id_memoria, motivo_descarte, id_usuario)
- **Responsabilidades**: Marcar borrador preliminar como `'Descartado'` con motivo obligatorio sin borrar la fila.
- **Tipo**: Sistema.
- **Referencias cruzadas**: CU-54: Descartar borrador de memoria anual.
- **Notas**: Preserva trazabilidad histórica.
- **Excepciones**: `motivo_descarte` vacío; estado distinto de `'Borrador Preliminar'`.
- **Salida**: Booleano de confirmación.
- **Precondiciones**: Existe `memoria_anual_ia` en `'Borrador Preliminar'`.
- **Postcondiciones**: Se actualizó `memoria_anual_ia.estado_documento = 'Descartado'`, `descartado_por_directora = id_usuario`, `fecha_hora_descarte = NOW()`, `motivo_descarte`, y se registró en `log_auditoria`.
