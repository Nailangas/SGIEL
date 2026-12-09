# Diagramas de Secuencia del Diseño (DSD) — S.G.I.E.L.

> **Fase:** 3 — Diseño (Realización Interna MVC + GRASP)  
> **Entradas:** [`Contratos.md`](../analisis/Contratos.md), [`controllers/`](../../controllers/), [`models/`](../../models/), [`services/`](../../services/) y [`database/schema.sql`](../../database/schema.sql)  
> **Trazabilidad:** Cada firma `nombreOperacion(params)` coincide carácter por carácter con `DSS.md` y `Contratos.md`.

---

## Módulo MOD-F-01: Seguridad, RBAC, Parámetros y Auditoría Inmutable

### DSD iniciarSesion(username, password, csrfToken) | CU-01: Iniciar sesión
* **Actores:** Directora / Auxiliar de Sala
* **Objetos / Instancias participantes:**
  * `:AuthController` (Controlador)
  * `usuarioRepo : Usuario` (Repositorio SQL `usuario` + `rol`)
  * `auditoria : LogAuditoria` (Auditoría inmutable)
* **Flujo de interacción:**
  1. El actor invoca `iniciarSesion(username, password, csrfToken)` en `:AuthController`.
  2. `:AuthController` valida `csrfToken` y solicita `u = usuarioRepo.findByUsername(username)`.
  3. **Bloque Alternativo (`alt`)** `[u != null && u.activo == 1 && password_verify(password, u.password_hash)]`:
     * `:AuthController` inicializa `$_SESSION` (`id_usuario`, `id_rol`, `nombre_rol`).
     * `:AuthController` invoca `auditoria.registrar(u.id_usuario, 'login', 'usuario', u.id_usuario, ...)`.
     * `:AuthController` retorna redirección a `/` (o `/cambiar-contrasena` si `debe_cambiar_password == 1`).
  4. **Bloque Alternativo (`else`)**:
     * `:AuthController` invoca `auditoria.registrar(null, 'login_failed', 'usuario', null, ...)` y retorna error genérico.

### DSD cerrarSesion(id_usuario, csrfToken) | CU-02: Cerrar sesión
* **Actores:** Directora / Auxiliar de Sala
* **Objetos participantes:** `:AuthController`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:AuthController` recibe `cerrarSesion(id_usuario, csrfToken)`.
  2. **alt** `[csrfToken válido]`: invoca `auditoria.registrar(id_usuario, 'logout', 'usuario', id_usuario, ...)`, destruye sesión y redirige a `/login`.
  3. **else**: retorna HTTP 403.

### DSD solicitarRecuperacionPassword(dni, ip_origen) | CU-03: Recuperar contraseña de acceso web
* **Actores:** Directora / Auxiliar de Sala
* **Objetos participantes:** `:PasswordRecoveryController`, `recoveryRepo : PasswordRecovery`, `mailer : MailTransport`
* **Flujo de interacción:**
  1. `:PasswordRecoveryController` recibe `solicitarRecuperacionPassword(dni, ip_origen)`.
  2. `recoveryRepo` verifica cuotas en `password_recovery_quota` y `password_recovery_request`.
  3. **alt** `[Cuota permitida && usuario encontrado por dni]`:
     * `recoveryRepo` genera OTP de 6 dígitos, guarda `hash('sha256', otp)` en `usuario.token_recuperacion` y actualiza `password_recovery_state`.
     * `mailer.send(...)` despacha el correo (SMTP o `storage/mail_outbox/`).
  4. Retorna aviso genérico constante.

### DSD restablecerPasswordConOtp(dni, otp, nueva_password) | CU-03: Recuperar contraseña de acceso web
* **Actores:** Directora / Auxiliar de Sala
* **Objetos participantes:** `:PasswordRecoveryController`, `recoveryRepo : PasswordRecovery`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:PasswordRecoveryController` recibe `restablecerPasswordConOtp(dni, otp, nueva_password)`.
  2. `recoveryRepo` verifica `password_recovery_state.attempts < 5`, `expiracion_token > NOW()` y `hash_equals(token_recuperacion, hash('sha256', otp))`.
  3. **alt** `[OTP válido]`: actualiza `usuario.password_hash` (`bcrypt`), limpia `token_recuperacion`, incrementa `revision` y audita en `auditoria`.
  4. **else**: incrementa `attempts` y retorna error genérico.

### DSD actualizarParametrosSistema(version, datosParametros, id_usuario) | CU-04: Configurar parámetros del sistema
* **Actores:** Directora
* **Objetos participantes:** `:SettingsController`, `paramRepo : ParametroSistema`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:SettingsController` recibe `actualizarParametrosSistema(version, datosParametros, id_usuario)`.
  2. `paramRepo` valida rangos (`vacante_horas`, `alerta_seguro_dias`, `ia_timeout_segundos`, `comedor_corte_turno_hora`, etc.).
  3. `paramRepo` ejecuta `UPDATE parametro_sistema SET ..., version = version + 1 WHERE id = 1 AND version = :version`.
  4. **alt** `[rowCount == 1]`:
     * `auditoria.registrar(id_usuario, 'update_settings', 'parametro_sistema', 1, jsonAntesDespues)`.
     * Retorna nueva `version`.
  5. **else**: retorna error de conflicto CAS.

### DSD consultarAuditoria(fecha_desde, fecha_hasta, tabla_afectada, accion, pagina) | CU-05: Consultar historial de auditoría
* **Actores:** Directora
* **Objetos participantes:** `:AuditController`, `auditoria : LogAuditoria`, `paramRepo : ParametroSistema`, `pdf : PdfService`
* **Flujo de interacción:**
  1. `:AuditController` lee `paginacion_filas` desde `paramRepo.get()`.
  2. Invoca `auditoria.search(fecha_desde, fecha_hasta, tabla_afectada, accion, pagina, limit)`.
  3. Renderiza `views/audit/index.php` (o `pdf.render(...)` en `/auditoria/pdf`).

### DSD restablecerPinFichaje(id_voluntario, nuevo_pin, id_usuario) | CU-45: Restablecer PIN de fichaje
* **Actores:** Directora
* **Objetos participantes:** `:PersonnelPinResetController`, `pinModel : PersonnelPinReset`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:PersonnelPinResetController` valida que `nuevo_pin` cumpla `/^\d{4}$/`.
  2. `pinModel.resetPin(id_voluntario, password_hash(nuevo_pin, PASSWORD_BCRYPT))` actualiza `personal_voluntario.pin_fichaje`.
  3. `auditoria.registrar(id_usuario, 'reset_pin', 'personal_voluntario', id_voluntario, ...)` sin exponer el PIN.

### DSD restablecerCuentaWeb(id_usuario_objetivo, id_usuario_actor) | CU-56: Restablecer administrativamente cuenta web de personal
* **Actores:** Directora
* **Objetos participantes:** `:PersonnelWebAccountResetController`, `webReset : PersonnelWebAccountReset`, `creds : PersonnelWebCredentials`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:PersonnelWebAccountResetController` invoca `creds.generateTemporaryPassword(8)`.
  2. `webReset.resetAccount(id_usuario_objetivo, hashBcrypt)` actualiza `usuario.password_hash` y `debe_cambiar_password = 1`.
  3. `auditoria.registrar(id_usuario_actor, 'reset_web_account', 'usuario', id_usuario_objetivo, ...)`.
  4. Retorna la clave temporal para visualización única.

---

## Módulo MOD-F-02: Padrón de Personal Voluntario

### DSD buscarPersonalVoluntario(filtroTexto, funcion_operativa, activo, orden, pagina) | CU-06: Buscar personal voluntario
* **Actores:** Directora
* **Objetos participantes:** `:PersonnelController`, `volRepo : PersonalVoluntario`, `pdf : PdfService`
* **Flujo de interacción:**
  1. `:PersonnelController` invoca `volRepo.search(filtroTexto, funcion_operativa, activo, orden, pagina)`.
  2. Retorna registros paginados a `views/personnel/index.php` (o exporta CSV/PDF).

### DSD registrarPersonalVoluntario(datosVoluntario, datosCuentaWeb, id_usuario) | CU-07: Registrar personal voluntario
* **Actores:** Directora
* **Objetos participantes:** `:PersonnelRegistrationController`, `regModel : PersonnelRegistration`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:PersonnelRegistrationController` valida campos y unicidad de `dni` / `username`.
  2. `regModel` inicia transacción PDO: inserta `usuario` (si aplica), `personal_voluntario` (`pin_fichaje` bcrypt) y `auxiliar_sala` (si `funcion_operativa == 'Auxiliar de Sala'`).
  3. `auditoria.registrar(id_usuario, 'create_personnel', 'personal_voluntario', id_voluntario, ...)`.
  4. Confirma transacción y retorna `id_voluntario`.

### DSD modificarPersonalVoluntario(id_voluntario, datosVoluntario, id_usuario) | CU-08: Modificar personal voluntario
* **Actores:** Directora
* **Objetos participantes:** `:PersonnelEditingController`, `editModel : PersonnelEditing`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:PersonnelEditingController` invoca `editModel.update(id_voluntario, datosVoluntario)` en transacción (`personal_voluntario`, `auxiliar_sala`, `usuario.email`).
  2. `auditoria.registrar(id_usuario, 'update_personnel', 'personal_voluntario', id_voluntario, ...)`.

### DSD cambiarEstadoPersonalVoluntario(id_voluntario, activo, id_usuario) | CU-09: Dar de baja personal voluntario
* **Actores:** Directora
* **Objetos participantes:** `:PersonnelDeactivationController` / `:PersonnelReactivationController`, `deactModel : PersonnelDeactivation`, `reactModel : PersonnelReactivation`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. **loop** `[Por cada id_voluntario]`:
     * Actualiza `personal_voluntario.activo`, `fecha_baja`/`estado` y `usuario.activo`.
     * `auditoria.registrar(...)`.
  2. Retorna cantidad actualizada.

---

## Módulo MOD-F-03: Disponibilidad, Inasistencias y Custodia Ex-Ante

### DSD guardarDisponibilidadAuxiliar(id_auxiliar, bloquesDisponibilidad, id_usuario) | CU-10: Registrar disponibilidad de auxiliar
* **Actores:** Auxiliar de Sala
* **Objetos participantes:** `:AvailabilityController`, `dispModel : AuxiliaryAvailability`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:AvailabilityController` verifica ventana `disponibilidad_horas` en `ParametroSistema`.
  2. **loop** `[Por cada bloque en bloquesDisponibilidad]`:
     * `dispModel.upsert(id_auxiliar, dia_semana, turno, disponible)`.
  3. `auditoria.registrar(...)` y retorna confirmación.

### DSD informarInasistenciaAuxiliar(id_auxiliar, fecha_ausencia, turno, tipo_novedad, motivo, observacion, id_usuario) | CU-11: Informar inasistencia de auxiliar
* **Actores:** Auxiliar de Sala
* **Objetos participantes:** `:NoticeOfAbsenceController`, `avisoModel : NoticeOfAbsence`, `asigModel : RoomShiftAssignment`, `alertaModel : SystemAlert`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `avisoModel.create(...)` inserta en `aviso_inasistencia` (`estado = 'Vigente'`).
  2. **opt** `[asigModel.findActive(id_auxiliar, fecha_ausencia, turno) != null]`:
     * `asigModel.markRequiresSubstitute(id_asignacion)`.
     * `alertaModel.create('Sala Descubierta', 'Critica', ...)`.
  3. `auditoria.registrar(...)` y retorna `id_aviso`.

### DSD asignarAuxiliarSalaTurno(id_auxiliar, id_espacio, fecha_asignacion, turno, es_habitual, id_usuario_directora) | CU-12: Asignar auxiliar a sala y turno
* **Actores:** Directora
* **Objetos participantes:** `:AssignmentController`, `asigModel : RoomShiftAssignment`, `histModel : AssignmentHistory`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:AssignmentController` valida que `auxiliar_sala` y `espacio_formativo` estén activos.
  2. `asigModel.assign(...)` crea/actualiza `asignacion_sala_turno` (o `asignacion_habitual_sala`).
  3. `histModel.recordVersion(id_asignacion, id_usuario_directora, anteriorJson, posteriorJson)` inserta en `asignacion_custodia_version`.
  4. `auditoria.registrar(...)` y retorna `(id_asignacion, version)`.

---

## Módulo MOD-F-04: Terminal de Fichaje y Jornadas

### DSD registrarEntradaTerminal(dni, codigo_verificacion, token_terminal) | CU-13: Registrar entrada de personal
* **Actores:** Personal Voluntario
* **Objetos participantes:** `:KioskController`, `termModel : KioskTerminal`, `kioskModel : KioskAttendance`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:KioskController` verifica cookie de terminal vía `termModel.verifyToken(token_terminal)`.
  2. `kioskModel.verifyCodeAndOpenShift(dni, codigo_verificacion)` valida `fichaje_verificacion_token`, marca `used_at` e inserta `jornada` (`Abierta`).
  3. `auditoria.registrar(...)` y retorna `(id_jornada, hora_entrada)`.

### DSD registrarSalidaTerminal(dni, codigo_verificacion, token_terminal) | CU-14: Registrar salida de personal
* **Actores:** Personal Voluntario
* **Objetos participantes:** `:KioskController`, `termModel : KioskTerminal`, `kioskModel : KioskAttendance`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:KioskController` valida terminal y token vía `kioskModel.verifyCodeAndCloseShift(dni, codigo_verificacion)`.
  2. Calcula `horas_trabajadas`, actualiza `jornada` (`Cerrada`) y registra en `auditoria`.

### DSD resolverJornadaInconclusa(id_jornada, nuevo_estado, hora_salida, justificacion_directora, id_usuario) | CU-15: Resolver jornada laboral inconclusa
* **Actores:** Directora
* **Objetos participantes:** `:JornadaController`, `jornadaRepo : AttendanceHistory`, `alertaModel : SystemAlert`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:JornadaController` valida `justificacion_directora` y `hora_salida > hora_entrada` (si `Regularizada`).
  2. Actualiza `jornada`, marca `alerta_sistema.leida = 1` y audita.

### DSD cerrarJornadasSinSalidaCron(fecha_corte) | CU-40: Cerrar entradas de personal sin salida
* **Actores:** Cron (`bin/cron.php`)
* **Objetos participantes:** `:CronAutomations`, `alertaModel : SystemAlert`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. **loop** `[Por cada jornada 'Abierta' con fecha < fecha_corte]`:
     * Actualiza `jornada.estado_jornada = 'Inconclusa'`.
     * Inserta `alerta_sistema` (`'Jornada Inconclusa'`).
  2. `auditoria.registrar(null, 'cron_close_shifts', 'jornada', null, ...)`.

---

## Módulo MOD-F-05: Liquidación Semanal y Recibo PDF

### DSD liquidarHonorariosSemanales(id_voluntario, fecha_desde, fecha_hasta, ajuste_monto, ajuste_concepto, id_usuario) | CU-16: Liquidar honorarios semanales
* **Actores:** Directora
* **Objetos participantes:** `:LiquidationController`, `liqModel : WeeklyLiquidation`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:LiquidationController` invoca `liqModel.emit(...)` dentro de transacción PDO.
  2. `liqModel` verifica 0 jornadas `'Inconclusa'` (retorna HTTP 409 si hay inconclusas) y recolecta jornadas `'Cerrada'`/`'Regularizada'` no liquidadas.
  3. Inserta en `liquidacion` (trigger `trg_validar_y_congelar_liquidacion` congela `tarifa_hora_congelada` y calcula `monto_total`).
  4. **loop** `[Por cada jornada incluida]`: inserta snapshot en `liquidacion_jornada`.
  5. `auditoria.registrar(...)` y retorna `(id_liquidacion, monto_total, tarifa_hora_congelada)`.

### DSD generarReciboLiquidacionPdf(id_liquidacion, id_usuario) | CU-17: Generar recibo de liquidación
* **Actores:** Directora
* **Objetos participantes:** `:LiquidationController`, `liqModel : WeeklyLiquidation`, `pdf : PdfService`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `liqModel.findWithSnapshots(id_liquidacion)` recupera `liquidacion` y `liquidacion_jornada`.
  2. `pdf.render('views/liquidation/receipt.php', datos)` genera el PDF A4 y lo envía al navegador.

---

## Módulo MOD-F-06: Tutores 1:N, Infantes y Espacios Formativos

### DSD buscarInfantes(filtroTexto, estado_expediente, id_espacio, orden) | CU-18: Buscar infante
* **Actores:** Directora / Auxiliar de Sala
* **Objetos participantes:** `:InfantController`, `infRepo : InfantRegistry`
* **Flujo de interacción:**
  1. `:InfantController` invoca `infRepo.search(filtroTexto, estado_expediente, id_espacio, orden)`.
  2. Retorna lista proyectada a `views/infants/index.php`.

### DSD registrarTutorResponsable(datosTutor, id_usuario) | CU-19: Registrar tutor responsable
* **Actores:** Directora
* **Objetos participantes:** `:TutorController`, `tutorRepo : TutorRegistry`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `:TutorController` valida `dni` único y teléfono vía `WhatsAppContact`.
  2. `tutorRepo.create(datosTutor)` inserta en `tutor_responsable` y `auditoria.registrar(...)`.

### DSD modificarTutorResponsable(id_tutor, datosTutor, id_usuario) | CU-20: Modificar tutor responsable
* **Actores:** Directora
* **Objetos participantes:** `:TutorEditingController`, `editRepo : TutorEditing`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `editRepo.update(id_tutor, datosTutor)` actualiza `tutor_responsable` y `auditoria.registrar(...)`.

### DSD registrarEspacioFormativo(datosEspacio, id_usuario) | CU-21: Registrar sala o taller
* **Actores:** Directora
* **Objetos participantes:** `:SpaceController`, `spaceRepo : SpaceRegistry`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `spaceRepo.create(datosEspacio)` valida `cupo_maximo > 0`, inicializa `cupo_disponible = cupo_maximo` y audita.


---

## Módulo MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia

### DSD inscribirListaEsperaFifo(id_infante, id_espacio_solicitado, id_usuario) | CU-22: Inscribir aspirante en lista de espera
* **Actores:** Directora / Auxiliar de Sala
* **Objetos participantes:** `:InfantController`, `waitModel : VacancyReservations`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `waitModel.enqueue(id_infante, id_espacio_solicitado)` verifica ausencia de matrícula/espera activa e inserta en `lista_espera` (`'En Cola FIFO'`).
  2. `auditoria.registrar(...)` y retorna `id_espera`.

### DSD responderVacanteAsignada(id_espera_o_token, decision) | CU-23: Confirmar vacante asignada
* **Actores:** Directora / Auxiliar / Tutor
* **Objetos participantes:** `:InfantController`, `waitModel : VacancyReservations`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `waitModel.respondOffer(id_espera_o_token, decision)` verifica vigencia (`fecha_hora_vencimiento > NOW()`) y actualiza `estado_espera`.
  2. **opt** `[decision == 'Rechazada']`: promueve automáticamente al siguiente en cola FIFO.
  3. `auditoria.registrar(...)`.

### DSD matricularInfanteEnSala(id_infante, id_espacio, ciclo_lectivo, fecha_alta, id_usuario) | CU-24: Matricular infante en sala
* **Actores:** Directora
* **Objetos participantes:** `:MatriculationController`, `matModel : InfantMatriculation`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `matModel.matriculate(...)` inicia transacción PDO: verifica `cupo_disponible > 0`, inserta `matricula` (`'Vigente'`), actualiza `infante.estado_expediente = 'Activo'` y decrementa `espacio_formativo.cupo_disponible`.
  2. `auditoria.registrar(...)` y retorna `id_matricula`.

### DSD modificarDatosInfante(id_infante, datosInfante, id_usuario) | CU-25: Modificar datos de infante
* **Actores:** Directora
* **Objetos participantes:** `:InfantEditingController`, `editModel : InfantEditing`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `editModel.update(id_infante, datosInfante)` valida `InfantBirthDate` y `Dni`, actualiza `infante` y audita.

### DSD darDeBajaInfante(id_infante, motivo_baja, id_usuario) | CU-26: Dar de baja infante
* **Actores:** Directora / Auxiliar
* **Objetos participantes:** `:InfantArchivalController`, `archModel : InfantArchival`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `archModel.archive(id_infante, motivo_baja)` actualiza `infante` (`'Baja Logica'`), `matricula` (`'Inactiva'`), incrementa `cupo_disponible` y audita.

### DSD trasladarInfantesEnLote(ids_matricula, id_espacio_destino, id_usuario) | CU-27: Trasladar infantes de sala o turno en lote
* **Actores:** Directora / Auxiliar
* **Objetos participantes:** `:InfantBatchController`, `batchModel : InfantBatch`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `batchModel.transferBatch(ids_matricula, id_espacio_destino)` valida cupo en destino y en transacción reasigna cada matrícula ajustando cupos.
  2. `auditoria.registrar(...)`.

### DSD consultarLegajoInfante(id_infante, nombre_rol) | CU-28: Consultar legajo de infante
* **Actores:** Directora / Auxiliar
* **Objetos participantes:** `:InfantController`, `infRepo : InfantRegistry`, `medRepo : MedicalRecord`
* **Flujo de interacción:**
  1. `infRepo.findDossier(id_infante)` recupera datos base, tutor, matrículas y observaciones.
  2. `medRepo.projectForRole(id_infante, nombre_rol)` filtra datos clínicos sensibles si `nombre_rol != 'SuperAdmin'`.

### DSD consultarCustodiaHistoricaInfante(id_infante, fecha_desde, fecha_hasta) | CU-29: Consultar responsable a cargo de infante
* **Actores:** Directora
* **Objetos participantes:** `:InfantCustodyController`, `custodyRepo : InfantCustody`
* **Flujo de interacción:**
  1. `custodyRepo.getTimeline(id_infante, fecha_desde, fecha_hasta)` consulta `asistencia_infante` + `asistencia_evento` + `asignacion_custodia_version`.

### DSD registrarAsistenciaSala(id_espacio, fecha, turno, registrosPresentismo, id_usuario) | CU-30: Tomar asistencia de infantes
* **Actores:** Auxiliar / Directora
* **Objetos participantes:** `:AttendanceController`, `attModel : InfantAttendance`, `asigModel : RoomShiftAssignment`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `asigModel.findActiveForRoom(id_espacio, fecha, turno)` verifica custodia ex-ante.
  2. **loop** `[Por cada registro en registrosPresentismo]`:
     * `attModel.saveAttendanceAndEvent(id_matricula, id_asignacion, estado, id_usuario)` inserta/actualiza `asistencia_infante` e inserta en `asistencia_evento`.
  3. `auditoria.registrar(...)`.

### DSD registrarRetiroAnticipado(id_asistencia, id_asignacion, id_usuario) | CU-30: Tomar asistencia de infantes (retiros)
* **Actores:** Auxiliar / Directora
* **Objetos participantes:** `:AttendanceController`, `depModel : InfantDeparture`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `depModel.register(id_asistencia, id_asignacion, id_usuario)` inserta `retiro_infante` (`activo = 1`) y `retiro_evento` (`'Registro'`).
  2. `auditoria.registrar(...)`.

### DSD vencerVacantesExpiradasCron(fecha_hora_actual) | CU-41: Vencer vacante no confirmada
* **Actores:** Cron (`bin/cron.php`)
* **Objetos participantes:** `:CronAutomations`, `waitModel : VacancyReservations`, `alertaModel : SystemAlert`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `waitModel.expireAndPromote(fecha_hora_actual)` marca vencidas como `'Expirada'`, promueve siguiente FIFO y crea alertas en `alertaModel`.

### DSD darDeBajaInfantesEnLote(ids_infante, motivo_baja, id_usuario) | CU-46: Dar de baja infantes en lote
* **Actores:** Directora / Auxiliar
* **Objetos participantes:** `:InfantBatchController`, `batchModel : InfantBatch`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `batchModel.archiveBatch(ids_infante, motivo_baja)` ejecuta bajas lógicas y libera cupos en transacción.

### DSD reactivarMatriculasEnLote(ids_infante, id_espacio, ciclo_lectivo, id_usuario) | CU-47: Reactivar matrículas en lote
* **Actores:** Directora / Auxiliar
* **Objetos participantes:** `:InfantBatchController`, `batchModel : InfantBatch`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `batchModel.reactivateBatch(ids_infante, id_espacio, ciclo_lectivo)` valida cupos, reactiva infantes/matrículas y audita.

### DSD registrarObservacionPedagogica(id_infante, observacion, id_usuario) | CU-55: Registrar observaciones pedagógicas de infante
* **Actores:** Directora / Auxiliar
* **Objetos participantes:** `:PedagogicalObservationController`, `obsModel : PedagogicalObservation`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `obsModel.append(id_infante, id_usuario, observacion)` inserta en `observacion_pedagogica` y audita.

---

## Módulo MOD-F-08: Expediente Clínico 3FN (Ley N.º 25.326)

### DSD guardarFichaMedicaBasica(id_infante, datosFicha, id_usuario) | CU-31: Registrar datos básicos de ficha médica
* **Actores:** Directora
* **Objetos participantes:** `:MedicalController`, `medRepo : MedicalRecord`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `medRepo.upsertBasic(id_infante, datosFicha)` persiste `ficha_medica` y audita.

### DSD registrarVacunaInfante(id_ficha, datosVacuna, id_usuario) | CU-32: Registrar vacuna de infante
* **Actores:** Directora
* **Objetos participantes:** `:MedicalController`, `medRepo : MedicalRecord`, `alertaModel : SystemAlert`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `medRepo.addVaccine(id_ficha, datosVacuna)` valida `chk_vacuna_estado_fecha`, inserta en `vacuna_infante`, crea alerta `'Dosis Pendiente'` si corresponde y audita.

### DSD registrarAlergiaInfante(id_ficha, datosAlergia, id_usuario) | CU-33: Registrar alergia alimentaria
* **Actores:** Directora
* **Objetos participantes:** `:MedicalController`, `medRepo : MedicalRecord`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `medRepo.addAllergy(id_ficha, datosAlergia)` valida menú sustituto no vacío, inserta en `alergia_infante` y audita.

### DSD registrarAptoFisico(id_ficha, datosApto, id_usuario) | CU-34: Registrar apto físico
* **Actores:** Directora
* **Objetos participantes:** `:MedicalController`, `medRepo : MedicalRecord`, `alertaModel : SystemAlert`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `medRepo.addPhysicalClearance(id_ficha, datosApto)` inserta en `apto_fisico`, cierra alertas previas de apto vencido y audita.

### DSD registrarEstudioCardiograma(id_ficha, datosCardiograma, id_usuario) | CU-35: Registrar estudio de cardiograma
* **Actores:** Directora
* **Objetos participantes:** `:MedicalController`, `medRepo : MedicalRecord`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `medRepo.addCardiogram(id_ficha, datosCardiograma)` valida indicaciones obligatorias si diagnóstico != `'Normal'`, inserta en `estudio_cardiograma` y audita.

### DSD emitirAlertasAptosVencidos(fecha_referencia) | CU-50: Emitir alerta por vencimiento de apto físico
* **Actores:** Cron / Directora
* **Objetos participantes:** `:ExpiredMedicalAlertController` / `:CronAutomations`, `expModel : ExpiredMedicalAlert`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `expModel.detectAndEmit(fecha_referencia)` consulta `apto_fisico` vencidos e inserta en `alerta_sistema` respetando `uk_alerta_apto_pendiente`.

---

## Módulo MOD-F-09: Tablero Bromatológico y Orden de Comedor

### DSD emitirOrdenComedor(fecha, turno_opcional, id_usuario) | CU-36: Emitir orden de comedor con alertas alimentarias
* **Actores:** Directora
* **Objetos participantes:** `:AttendanceController`, `paramRepo : ParametroSistema`, `attModel : InfantAttendance`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. Lee `comedor_corte_turno_hora` de `paramRepo`.
  2. `attModel.emitKitchenOrder(fecha, turno)` contabiliza presentes sin retiro activo, cruza `alergia_infante` (`activa = 1`), inserta en `orden_comedor` y audita.

### DSD consultarTableroComedor(fecha, id_usuario) | CU-52: Consultar tablero de comedor
* **Actores:** Directora
* **Objetos participantes:** `:AttendanceController`, `attModel : InfantAttendance`
* **Flujo de interacción:**
  1. `attModel.getKitchenDashboard(fecha)` retorna comensales, alertas alimentarias sin diagnósticos reservados e historial `orden_comedor`.

---

## Módulo MOD-F-10: Pólizas de Seguro Convenio EBY

### DSD registrarPolizaSeguro(datosPoliza, id_usuario) | CU-37: Registrar póliza de seguro
* **Actores:** Directora
* **Objetos participantes:** `:InsuranceController`, `polModel : InsurancePolicy`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `polModel.create(datosPoliza)` calcula `estado_poliza`, inserta en `poliza_seguro` y audita.

### DSD modificarPolizaSeguro(id_poliza, datosPoliza, id_usuario) | CU-48: Modificar póliza de seguro
* **Actores:** Directora
* **Objetos participantes:** `:InsuranceController`, `polModel : InsurancePolicy`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `polModel.updateWithVersion(id_poliza, datosPoliza, 'Actualizar', id_usuario)` actualiza `poliza_seguro` e inserta snapshot JSON en `poliza_seguro_version`.

### DSD renovarPolizaSeguro(id_poliza, fecha_vigencia_desde, fecha_vencimiento, numero_poliza_opcional, id_usuario) | CU-49: Renovar póliza de seguro
* **Actores:** Directora
* **Objetos participantes:** `:InsuranceController`, `polModel : InsurancePolicy`, `alertaModel : SystemAlert`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `polModel.renewWithVersion(...)` actualiza vigencia, inserta snapshot `'Renovar'` en `poliza_seguro_version`, resuelve alertas previas y audita.

---

## Módulo MOD-F-11: Motor de Alertas Preventivas y WhatsApp Directo

### DSD emitirAlertasSegurosPorVencer(fecha_referencia) | CU-38: Emitir alerta por vencimiento de seguros
* **Actores:** Cron / Directora
* **Objetos participantes:** `:CronAutomations` / `:AlertController`, `polModel : InsurancePolicy`, `alertaModel : SystemAlert`
* **Flujo de interacción:**
  1. Evalúa `alerta_seguro_dias`, actualiza `estado_poliza` y crea alertas `'Vencimiento Seguro EBY'`.

### DSD emitirAlertasInasistenciasReiteradas(fecha_referencia) | CU-39: Emitir alerta por inasistencias reiteradas
* **Actores:** Cron / Directora
* **Objetos participantes:** `:CronAutomations`, `paramRepo : ParametroSistema`, `alertaModel : SystemAlert`
* **Flujo de interacción:**
  1. Si `faltas_limite != null`, agrupa ausencias (`HAVING total_faltas >= :limite`), construye `enlace_whatsapp_uri` e inserta en `alerta_sistema`.

### DSD emitirAlertasOmisionAsistencia(fecha_referencia) | CU-51: Emitir alerta por omisión de asistencia de sala
* **Actores:** Cron / Directora
* **Objetos participantes:** `:RoomAttendanceOmissionAlertController` / `:CronAutomations`, `omissionModel : RoomAttendanceOmissionAlert`
* **Flujo de interacción:**
  1. `omissionModel.detectAndEmit(fecha_referencia)` inserta en `alerta_sistema` respetando `uk_alerta_omision_pendiente`.

---

## Módulo MOD-F-12: Dashboards Estadísticos y Secretario IA Local (Nivel 1)

### DSD generarBorradorMemoriaIA(anio_ejercicio, tipo_plantilla, periodo_mes, notas_crudas, opciones, id_usuario) | CU-42: Generar borrador de memoria anual con IA
* **Actores:** Directora
* **Objetos participantes:** `:AnnualReportController`, `iaModel : AnnualReportAI`, `paramRepo : ParametroSistema`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. `iaModel.buildAnonymizedPrompt(...)` agrega métricas, aplica Glosario Barrio A-4 y redacta PII.
  2. Lee `ia_modelo` e `ia_timeout_segundos` de `paramRepo`.
  3. Invoca HTTP local a Ollama; ante fallo/timeout ejecuta fallback determinístico (`generado_fallback = 1`).
  4. Persiste en `memoria_anual_ia` (`'Borrador Preliminar'`) y audita.

### DSD aprobarMemoriaAnual(id_memoria, declaracion_revision_humana, id_usuario) | CU-43: Aprobar memoria anual
* **Actores:** Directora
* **Objetos participantes:** `:AnnualReportController`, `iaModel : AnnualReportAI`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. Verifica `declaracion_revision_humana == true`, ejecuta `iaModel.approve(id_memoria, id_usuario)` y audita.

### DSD descargarMemoriaAnualPdf(id_memoria, version_reapertura_opcional, id_usuario) | CU-44: Descargar memoria anual aprobada en PDF
* **Actores:** Directora
* **Objetos participantes:** `:AnnualReportController`, `iaModel : AnnualReportAI`, `appendix : EvidenceAppendix`, `pdf : PdfService`
* **Flujo de interacción:**
  1. Recupera texto oficial (o snapshot de `annual_report_reopenings`) y anexos seleccionados (`ReportEvidence`, `ReportAttachment`, `ReportIncidentSelection`).
  2. `appendix.build(...)` + `pdf.render(...)` generan el PDF A4 foliado.

### DSD editarBorradorMemoriaAnual(id_memoria, texto_final_editado, id_usuario) | CU-53: Revisar y editar borrador de memoria anual
* **Actores:** Directora
* **Objetos participantes:** `:AnnualReportController`, `iaModel : AnnualReportAI`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. Verifica estado `'Borrador Preliminar'`, ejecuta `iaModel.saveDraftEdit(id_memoria, texto_final_editado)` y audita.

### DSD descartarBorradorMemoriaAnual(id_memoria, motivo_descarte, id_usuario) | CU-54: Descartar borrador de memoria anual
* **Actores:** Directora
* **Objetos participantes:** `:AnnualReportController`, `iaModel : AnnualReportAI`, `auditoria : LogAuditoria`
* **Flujo de interacción:**
  1. Verifica `motivo_descarte` no vacío y estado `'Borrador Preliminar'`, ejecuta `iaModel.discard(id_memoria, motivo_descarte, id_usuario)` y audita.
