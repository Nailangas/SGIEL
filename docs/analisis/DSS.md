# Diagramas de Secuencia del Sistema (DSS) — S.G.I.E.L.

> **Fase:** 2 — Análisis (Caja Negra `:Sistema`)  
> **Entrada:** [`Casos de Uso Extendidos.md`](../requisitos/Casos%20de%20Uso%20Extendidos.md) y [`database/schema.sql`](../../database/schema.sql)  
> **Cobertura:** 56 Casos de Uso (`CU-01` a `CU-56`) con firmas canónicas sincronizadas 1:1 con [`Contratos.md`](Contratos.md) y [`DSD.md`](../dise%C3%B1o/DSD.md).

---

## Módulo MOD-F-01: Seguridad, RBAC, Parámetros y Auditoría Inmutable

### DSS CU-01: Iniciar sesión
- **Actor:** Usuario (`Directora` / `Auxiliar de Sala`) → `:Sistema`
- **Operación:** `iniciarSesion(username, password, csrfToken)`
```mermaid
sequenceDiagram
    actor Usuario
    participant S as :Sistema
    Usuario->>S: iniciarSesion(username, password, csrfToken)
    alt Credenciales válidas y activo == 1
        S-->>Usuario: sesionIniciada(id_usuario, nombre_rol, debe_cambiar_password)
    else Credenciales inválidas o usuario inactivo
        S-->>Usuario: errorAutenticacion("Credenciales inválidas")
    end
```

### DSS CU-02: Cerrar sesión
- **Actor:** Usuario autenticado → `:Sistema`
- **Operación:** `cerrarSesion(id_usuario, csrfToken)`
1. `Usuario -> :Sistema`: `cerrarSesion(id_usuario, csrfToken)`
2. **alt** `[csrfToken válido]`
   - `:Sistema` registra `logout` en `log_auditoria`, destruye sesión y retorna `redirigir('/login')`.
3. **else** `[csrfToken inválido]`
   - `:Sistema` retorna `errorHTTP(403)`.

### DSS CU-03: Recuperar contraseña de acceso web
- **Actor:** Usuario → `:Sistema`
- **Operaciones:** `solicitarRecuperacionPassword(dni, ip_origen)` / `restablecerPasswordConOtp(dni, otp, nueva_password)`
```mermaid
sequenceDiagram
    actor Usuario
    participant S as :Sistema
    Usuario->>S: solicitarRecuperacionPassword(dni, ip_origen)
    alt Cuota permitida y usuario encontrado
        S-->>Usuario: avisoGenerico("Si el DNI existe, se envió el código OTP")
        Usuario->>S: restablecerPasswordConOtp(dni, otp, nueva_password)
        alt OTP vigente y attempts < 5
            S-->>Usuario: confirmacionRestablecimiento(true)
        else OTP inválido o vencido
            S-->>Usuario: errorOtp("Código inválido o expirado")
        end
    else Cuota excedida o DNI inexistente
        S-->>Usuario: avisoGenerico("Si el DNI existe, se envió el código OTP")
    end
```

### DSS CU-04: Configurar parámetros del sistema
- **Actor:** Directora → `:Sistema`
- **Operación:** `actualizarParametrosSistema(version, datosParametros, id_usuario)`
1. `Directora -> :Sistema`: `actualizarParametrosSistema(version, datosParametros, id_usuario)`
2. **alt** `[version == parametro_sistema.version && rangos válidos]`
   - `:Sistema` actualiza `parametro_sistema` (`version + 1`), audita antes/después y retorna `parametrosActualizados(nuevaVersion)`.
3. **else** `[Conflicto CAS o rango inválido]`
   - `:Sistema` retorna `errorConflictoCas("Parámetros desactualizados o fuera de rango")`.

### DSS CU-05: Consultar historial de auditoría
- **Actor:** Directora → `:Sistema`
- **Operación:** `consultarAuditoria(fecha_desde, fecha_hasta, tabla_afectada, accion, pagina)`
1. `Directora -> :Sistema`: `consultarAuditoria(fecha_desde, fecha_hasta, tabla_afectada, accion, pagina)`
2. **opt** `[Existen registros coincidentes]`
   - `:Sistema` retorna `listaLogs(registros, totalPaginas)` (y habilita PDF).

### DSS CU-45: Restablecer PIN de fichaje
- **Actor:** Directora → `:Sistema`
- **Operación:** `restablecerPinFichaje(id_voluntario, nuevo_pin, id_usuario)`
1. `Directora -> :Sistema`: `restablecerPinFichaje(id_voluntario, nuevo_pin, id_usuario)`
2. **alt** `[nuevo_pin tiene 4 dígitos numéricos]`
   - `:Sistema` guarda hash `bcrypt` en `personal_voluntario.pin_fichaje`, audita y retorna `confirmacion(true)`.
3. **else**
   - `:Sistema` retorna `errorValidacion("PIN debe ser de 4 dígitos")`.

### DSS CU-56: Restablecer administrativamente cuenta web de personal
- **Actor:** Directora / Usuario → `:Sistema`
- **Operación:** `restablecerCuentaWeb(id_usuario_objetivo, id_usuario_actor)`
1. `Directora -> :Sistema`: `restablecerCuentaWeb(id_usuario_objetivo, id_usuario_actor)`
2. **alt** `[Usuario objetivo existe y actor autorizado]`
   - `:Sistema` genera clave temporal, actualiza `password_hash` y `debe_cambiar_password = 1`, audita y retorna `credencialTemporal(clave_temporal)`.
3. **else**
   - `:Sistema` retorna `errorAcceso(403/404)`.

---

## Módulo MOD-F-02: Padrón de Personal Voluntario

### DSS CU-06: Buscar personal voluntario
- **Actor:** Directora → `:Sistema`
- **Operación:** `buscarPersonalVoluntario(filtroTexto, funcion_operativa, activo, orden, pagina)`
1. `Directora -> :Sistema`: `buscarPersonalVoluntario(filtroTexto, funcion_operativa, activo, orden, pagina)`
2. `:Sistema` retorna `listaVoluntarios(registros, paginacion)`.

### DSS CU-07: Registrar personal voluntario
- **Actor:** Directora → `:Sistema`
- **Operación:** `registrarPersonalVoluntario(datosVoluntario, datosCuentaWeb, id_usuario)`
1. `Directora -> :Sistema`: `registrarPersonalVoluntario(datosVoluntario, datosCuentaWeb, id_usuario)`
2. **alt** `[DNI único && username único && valor_hora >= 0]`
   - `:Sistema` crea `usuario` (opt), `personal_voluntario` y `auxiliar_sala` (opt), audita y retorna `voluntarioCreado(id_voluntario)`.
3. **else**
   - `:Sistema` revierte y retorna `errorValidacion(detalle)`.

### DSS CU-08: Modificar personal voluntario
- **Actor:** Directora → `:Sistema`
- **Operación:** `modificarPersonalVoluntario(id_voluntario, datosVoluntario, id_usuario)`
1. `Directora -> :Sistema`: `modificarPersonalVoluntario(id_voluntario, datosVoluntario, id_usuario)`
2. **alt** `[Datos válidos && voluntario existe]`
   - `:Sistema` actualiza `personal_voluntario`, `auxiliar_sala` y `usuario`, audita y retorna `voluntarioActualizado(true)`.
3. **else**
   - `:Sistema` retorna `errorValidacion(detalle)`.

### DSS CU-09: Dar de baja personal voluntario
- **Actor:** Directora → `:Sistema`
- **Operación:** `cambiarEstadoPersonalVoluntario(id_voluntario, activo, id_usuario)`
1. `Directora -> :Sistema`: `cambiarEstadoPersonalVoluntario(id_voluntario, activo, id_usuario)`
2. **loop** `[Por cada id_voluntario en lote o individual]`
   - `:Sistema` actualiza `activo`, `fecha_baja`/`estado` y `usuario.activo`, y audita en `log_auditoria`.
3. `:Sistema` retorna `resultadoCambioEstado(cantidadActualizada)`.

---

## Módulo MOD-F-03: Disponibilidad, Inasistencias y Custodia Ex-Ante

### DSS CU-10: Registrar disponibilidad de auxiliar
- **Actor:** Auxiliar de Sala → `:Sistema`
- **Operación:** `guardarDisponibilidadAuxiliar(id_auxiliar, bloquesDisponibilidad, id_usuario)`
1. `Auxiliar -> :Sistema`: `guardarDisponibilidadAuxiliar(id_auxiliar, bloquesDisponibilidad, id_usuario)`
2. **alt** `[Cumple preaviso disponibilidad_horas]`
   - **loop** `[Por cada bloque (dia_semana, turno, disponible)]`
     - `:Sistema` inserta/actualiza `disponibilidad_auxiliar`.
   - `:Sistema` retorna `disponibilidadGuardada(true)`.
3. **else**
   - `:Sistema` retorna `errorPreaviso("Ventana mínima incumplida")`.

### DSS CU-11: Informar inasistencia de auxiliar
- **Actor:** Auxiliar de Sala / Directora → `:Sistema`
- **Operación:** `informarInasistenciaAuxiliar(id_auxiliar, fecha_ausencia, turno, tipo_novedad, motivo, observacion, id_usuario)`
1. `Auxiliar -> :Sistema`: `informarInasistenciaAuxiliar(id_auxiliar, fecha_ausencia, turno, tipo_novedad, motivo, observacion, id_usuario)`
2. `:Sistema` inserta en `aviso_inasistencia` (`estado = 'Vigente'`).
3. **opt** `[Existe asignación activa para esa fecha y turno]`
   - `:Sistema` marca `asignacion_sala_turno.estado_cobertura = 'Requiere Suplente'` y crea `alerta_sistema` (`'Sala Descubierta'`).
4. `:Sistema` retorna `avisoRegistrado(id_aviso)`.

### DSS CU-12: Asignar auxiliar a sala y turno
- **Actor:** Directora → `:Sistema`
- **Operación:** `asignarAuxiliarSalaTurno(id_auxiliar, id_espacio, fecha_asignacion, turno, es_habitual, id_usuario_directora)`
```mermaid
sequenceDiagram
    actor Directora
    participant S as :Sistema
    Directora->>S: asignarAuxiliarSalaTurno(id_auxiliar, id_espacio, fecha_asignacion, turno, es_habitual, id_usuario_directora)
    alt Auxiliar y espacio activos
        S-->>Directora: asignacionConfirmada(id_asignacion, version)
    else Conflicto o entidad inactiva
        S-->>Directora: errorAsignacion(motivo)
    end
```

---

## Módulo MOD-F-04: Terminal de Fichaje y Jornadas

### DSS CU-13: Registrar entrada de personal
- **Actor:** Personal Voluntario → `:Sistema`
- **Operación:** `registrarEntradaTerminal(dni, codigo_verificacion, token_terminal)`
1. `Voluntario -> :Sistema`: `registrarEntradaTerminal(dni, codigo_verificacion, token_terminal)`
2. **alt** `[Terminal vigente && token verificación válido && sin jornada abierta]`
   - `:Sistema` marca `fichaje_verificacion_token.used_at`, inserta `jornada` (`estado_jornada = 'Abierta'`) y retorna `entradaRegistrada(id_jornada, hora_entrada)`.
3. **else**
   - `:Sistema` retorna `errorFichaje(motivo)`.

### DSS CU-14: Registrar salida de personal
- **Actor:** Personal Voluntario → `:Sistema`
- **Operación:** `registrarSalidaTerminal(dni, codigo_verificacion, token_terminal)`
1. `Voluntario -> :Sistema`: `registrarSalidaTerminal(dni, codigo_verificacion, token_terminal)`
2. **alt** `[Terminal vigente && token válido && existe jornada 'Abierta']`
   - `:Sistema` actualiza `hora_salida`, `horas_trabajadas`, `estado_jornada = 'Cerrada'` y retorna `salidaRegistrada(id_jornada, horas_trabajadas)`.
3. **else**
   - `:Sistema` retorna `errorFichaje("Sin jornada abierta o código inválido")`.

### DSS CU-15: Resolver jornada laboral inconclusa
- **Actor:** Directora → `:Sistema`
- **Operación:** `resolverJornadaInconclusa(id_jornada, nuevo_estado, hora_salida, justificacion_directora, id_usuario)`
1. `Directora -> :Sistema`: `resolverJornadaInconclusa(id_jornada, nuevo_estado, hora_salida, justificacion_directora, id_usuario)`
2. **alt** `[Justificación válida && (nuevo_estado == 'Anulada' || hora_salida > hora_entrada)]`
   - `:Sistema` actualiza `jornada`, marca alerta leída, audita y retorna `jornadaResuelta(true)`.
3. **else**
   - `:Sistema` retorna `errorValidacion(motivo)`.

### DSS CU-40: Cerrar entradas de personal sin salida
- **Actor:** Cron (`bin/cron.php`) → `:Sistema`
- **Operación:** `cerrarJornadasSinSalidaCron(fecha_corte)`
1. `Cron -> :Sistema`: `cerrarJornadasSinSalidaCron(fecha_corte)`
2. **loop** `[Por cada jornada con estado_jornada == 'Abierta' y fecha < fecha_corte]`
   - `:Sistema` cambia `estado_jornada = 'Inconclusa'` e inserta `alerta_sistema` (`'Jornada Inconclusa'`).
3. `:Sistema` retorna `totalCerradas(cantidad)`.

---

## Módulo MOD-F-05: Liquidación Semanal y Recibo PDF

### DSS CU-16: Liquidar honorarios semanales
- **Actor:** Directora → `:Sistema`
- **Operación:** `liquidarHonorariosSemanales(id_voluntario, fecha_desde, fecha_hasta, ajuste_monto, ajuste_concepto, id_usuario)`
```mermaid
sequenceDiagram
    actor Directora
    participant S as :Sistema
    Directora->>S: liquidarHonorariosSemanales(id_voluntario, fecha_desde, fecha_hasta, ajuste_monto, ajuste_concepto, id_usuario)
    alt Sin jornadas inconclusas y con jornadas cerradas/regularizadas disponibles
        S-->>Directora: liquidacionEmitida(id_liquidacion, monto_total, tarifa_hora_congelada)
    else Jornadas inconclusas o período sin horas liquidables
        S-->>Directora: errorLiquidacion(409/422, motivo)
    end
```

### DSS CU-17: Generar recibo de liquidación
- **Actor:** Directora → `:Sistema`
- **Operación:** `generarReciboLiquidacionPdf(id_liquidacion, id_usuario)`
1. `Directora -> :Sistema`: `generarReciboLiquidacionPdf(id_liquidacion, id_usuario)`
2. **alt** `[Liquidación existe]`
   - `:Sistema` genera PDF A4 con Dompdf desde `liquidacion` + `liquidacion_jornada` y retorna `archivoPdf(stream)`.
3. **else**
   - `:Sistema` retorna `errorHTTP(404)`.

---

## Módulo MOD-F-06: Tutores 1:N, Infantes y Espacios Formativos

### DSS CU-18: Buscar infante
- **Actor:** Directora / Auxiliar → `:Sistema`
- **Operación:** `buscarInfantes(filtroTexto, estado_expediente, id_espacio, orden)`
1. `Actor -> :Sistema`: `buscarInfantes(filtroTexto, estado_expediente, id_espacio, orden)`
2. `:Sistema` retorna `listaInfantes(registros)`.

### DSS CU-19: Registrar tutor responsable
- **Actor:** Directora → `:Sistema`
- **Operación:** `registrarTutorResponsable(datosTutor, id_usuario)`
1. `Directora -> :Sistema`: `registrarTutorResponsable(datosTutor, id_usuario)`
2. **alt** `[DNI único && teléfono válido]`
   - `:Sistema` inserta en `tutor_responsable`, audita y retorna `tutorCreado(id_tutor)`.
3. **else**
   - `:Sistema` retorna `errorValidacion(detalle)`.

### DSS CU-20: Modificar tutor responsable
- **Actor:** Directora → `:Sistema`
- **Operación:** `modificarTutorResponsable(id_tutor, datosTutor, id_usuario)`
1. `Directora -> :Sistema`: `modificarTutorResponsable(id_tutor, datosTutor, id_usuario)`
2. **alt** `[Tutor existe && datos válidos]`
   - `:Sistema` actualiza `tutor_responsable`, audita y retorna `tutorActualizado(true)`.
3. **else**
   - `:Sistema` retorna `errorValidacion(detalle)`.

### DSS CU-21: Registrar sala o taller
- **Actor:** Directora → `:Sistema`
- **Operación:** `registrarEspacioFormativo(datosEspacio, id_usuario)`
1. `Directora -> :Sistema`: `registrarEspacioFormativo(datosEspacio, id_usuario)`
2. **alt** `[cupo_maximo > 0 && datos válidos]`
   - `:Sistema` inserta en `espacio_formativo` (`cupo_disponible = cupo_maximo`), audita y retorna `espacioCreado(id_espacio)`.
3. **else**
   - `:Sistema` retorna `errorValidacion(detalle)`.


---

## Módulo MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia

### DSS CU-22: Inscribir aspirante en lista de espera
- **Actor:** Directora / Auxiliar → `:Sistema`
- **Operación:** `inscribirListaEsperaFifo(id_infante, id_espacio_solicitado, id_usuario)`
1. `Actor -> :Sistema`: `inscribirListaEsperaFifo(id_infante, id_espacio_solicitado, id_usuario)`
2. **alt** `[Sin matrícula vigente ni espera activa en ese espacio]`
   - `:Sistema` inserta en `lista_espera` (`'En Cola FIFO'`), audita y retorna `esperaRegistrada(id_espera)`.
3. **else**
   - `:Sistema` retorna `errorDuplicidad("Ya existe solicitud o matrícula activa")`.

### DSS CU-23: Confirmar vacante asignada
- **Actor:** Directora / Auxiliar / Tutor → `:Sistema`
- **Operación:** `responderVacanteAsignada(id_espera_o_token, decision)`
1. `Actor -> :Sistema`: `responderVacanteAsignada(id_espera_o_token, decision)`
2. **alt** `[Oferta vigente y no expirada]`
   - `:Sistema` actualiza `estado_espera` (`'Confirmada'` o `'Rechazada'`), audita y retorna `resultadoDecision(estado_espera)`.
3. **else**
   - `:Sistema` retorna `errorExpiracion("Oferta vencida o inválida")`.

### DSS CU-24: Matricular infante en sala
- **Actor:** Directora → `:Sistema`
- **Operación:** `matricularInfanteEnSala(id_infante, id_espacio, ciclo_lectivo, fecha_alta, id_usuario)`
1. `Directora -> :Sistema`: `matricularInfanteEnSala(id_infante, id_espacio, ciclo_lectivo, fecha_alta, id_usuario)`
2. **alt** `[cupo_disponible > 0]`
   - `:Sistema` inserta `matricula` (`'Vigente'`), actualiza `infante.estado_expediente = 'Activo'`, decrementa `cupo_disponible` y retorna `matriculaCreada(id_matricula)`.
3. **else**
   - `:Sistema` retorna `errorSinCupo("Espacio sin cupos disponibles")`.

### DSS CU-25: Modificar datos de infante
- **Actor:** Directora → `:Sistema`
- **Operación:** `modificarDatosInfante(id_infante, datosInfante, id_usuario)`
1. `Directora -> :Sistema`: `modificarDatosInfante(id_infante, datosInfante, id_usuario)`
2. **alt** `[Datos válidos && DNI único]`
   - `:Sistema` actualiza `infante`, audita y retorna `infanteActualizado(true)`.
3. **else**
   - `:Sistema` retorna `errorValidacion(detalle)`.

### DSS CU-26: Dar de baja infante
- **Actor:** Directora / Auxiliar → `:Sistema`
- **Operación:** `darDeBajaInfante(id_infante, motivo_baja, id_usuario)`
1. `Actor -> :Sistema`: `darDeBajaInfante(id_infante, motivo_baja, id_usuario)`
2. **alt** `[motivo_baja no vacío]`
   - `:Sistema` actualiza `infante.estado_expediente = 'Baja Logica'`, inactiva `matricula`, libera `cupo_disponible`, audita y retorna `bajaConfirmada(true)`.
3. **else**
   - `:Sistema` retorna `errorValidacion("Motivo obligatorio")`.

### DSS CU-27: Trasladar infantes de sala o turno en lote
- **Actor:** Directora / Auxiliar → `:Sistema`
- **Operación:** `trasladarInfantesEnLote(ids_matricula, id_espacio_destino, id_usuario)`
1. `Actor -> :Sistema`: `trasladarInfantesEnLote(ids_matricula, id_espacio_destino, id_usuario)`
2. **alt** `[cupo_disponible_destino >= count(ids_matricula)]`
   - **loop** `[Por cada matrícula en ids_matricula]`
     - `:Sistema` actualiza `matricula.id_espacio`, ajusta cupos origen/destino y audita.
   - `:Sistema` retorna `trasladoConfirmado(cantidad)`.
3. **else**
   - `:Sistema` revierte y retorna `errorSinCupo("Cupo insuficiente en destino")`.

### DSS CU-28: Consultar legajo de infante
- **Actor:** Directora / Auxiliar → `:Sistema`
- **Operación:** `consultarLegajoInfante(id_infante, nombre_rol)`
1. `Actor -> :Sistema`: `consultarLegajoInfante(id_infante, nombre_rol)`
2. `:Sistema` retorna `legajoProyectado(datosInfante, tutor, matriculas, observaciones, resumenClinicoFiltradoPorRol)`.

### DSS CU-29: Consultar responsable a cargo de infante
- **Actor:** Directora → `:Sistema`
- **Operación:** `consultarCustodiaHistoricaInfante(id_infante, fecha_desde, fecha_hasta)`
1. `Directora -> :Sistema`: `consultarCustodiaHistoricaInfante(id_infante, fecha_desde, fecha_hasta)`
2. `:Sistema` retorna `cronologiaCustodia(eventosCustodia)`.

### DSS CU-30: Tomar asistencia de infantes (y retiros anticipados)
- **Actor:** Auxiliar / Directora → `:Sistema`
- **Operaciones:** `registrarAsistenciaSala(id_espacio, fecha, turno, registrosPresentismo, id_usuario)` / `registrarRetiroAnticipado(id_asistencia, id_asignacion, id_usuario)`
```mermaid
sequenceDiagram
    actor Auxiliar
    participant S as :Sistema
    Auxiliar->>S: registrarAsistenciaSala(id_espacio, fecha, turno, registrosPresentismo, id_usuario)
    alt Existe asignacion_sala_turno activa (custodia ex-ante)
        loop Por cada infante matriculado
            S->>S: persistir asistencia_infante + asistencia_evento
        end
        S-->>Auxiliar: asistenciaGuardada(cantidad)
    else Sin custodia asignada
        S-->>Auxiliar: errorCustodia("Sala sin auxiliar asignado")
    end
```

### DSS CU-41: Vencer vacante no confirmada
- **Actor:** Cron (`bin/cron.php`) → `:Sistema`
- **Operación:** `vencerVacantesExpiradasCron(fecha_hora_actual)`
1. `Cron -> :Sistema`: `vencerVacantesExpiradasCron(fecha_hora_actual)`
2. **loop** `[Por cada oferta vencida en lista_espera]`
   - `:Sistema` marca `'Expirada'`, promueve siguiente `'En Cola FIFO'` con nuevo `fecha_hora_vencimiento`, crea `alerta_sistema` y audita.
3. `:Sistema` retorna `totalExpiradas(cantidad)`.

### DSS CU-46: Dar de baja infantes en lote
- **Actor:** Directora / Auxiliar → `:Sistema`
- **Operación:** `darDeBajaInfantesEnLote(ids_infante, motivo_baja, id_usuario)`
1. `Actor -> :Sistema`: `darDeBajaInfantesEnLote(ids_infante, motivo_baja, id_usuario)`
2. **loop** `[Por cada id_infante en ids_infante]`
   - `:Sistema` aplica baja lógica y libera cupo.
3. `:Sistema` retorna `bajasProcesadas(cantidad)`.

### DSS CU-47: Reactivar matrículas en lote
- **Actor:** Directora / Auxiliar → `:Sistema`
- **Operación:** `reactivarMatriculasEnLote(ids_infante, id_espacio, ciclo_lectivo, id_usuario)`
1. `Actor -> :Sistema`: `reactivarMatriculasEnLote(ids_infante, id_espacio, ciclo_lectivo, id_usuario)`
2. **alt** `[cupo_disponible >= count(ids_infante)]`
   - **loop** `[Por cada id_infante]`
     - `:Sistema` reactiva `infante` y `matricula` y decrementa cupo.
   - `:Sistema` retorna `reactivacionesProcesadas(cantidad)`.
3. **else**
   - `:Sistema` retorna `errorSinCupo("Cupo insuficiente")`.

### DSS CU-55: Registrar observaciones pedagógicas de infante
- **Actor:** Directora / Auxiliar → `:Sistema`
- **Operación:** `registrarObservacionPedagogica(id_infante, observacion, id_usuario)`
1. `Actor -> :Sistema`: `registrarObservacionPedagogica(id_infante, observacion, id_usuario)`
2. **alt** `[observacion no vacía]`
   - `:Sistema` inserta en `observacion_pedagogica`, audita y retorna `observacionGuardada(id_observacion)`.
3. **else**
   - `:Sistema` retorna `errorValidacion("Observación requerida")`.

---

## Módulo MOD-F-08: Expediente Clínico 3FN (Ley N.º 25.326)

### DSS CU-31: Registrar datos básicos de ficha médica
- **Actor:** Directora → `:Sistema`
- **Operación:** `guardarFichaMedicaBasica(id_infante, datosFicha, id_usuario)`
1. `Directora -> :Sistema`: `guardarFichaMedicaBasica(id_infante, datosFicha, id_usuario)`
2. **alt** `[peso_kg > 0 && talla_cm > 0]`
   - `:Sistema` inserta/actualiza `ficha_medica`, audita y retorna `fichaGuardada(id_ficha)`.
3. **else**
   - `:Sistema` retorna `errorValidacion(detalle)`.

### DSS CU-32: Registrar vacuna de infante
- **Actor:** Directora → `:Sistema`
- **Operación:** `registrarVacunaInfante(id_ficha, datosVacuna, id_usuario)`
1. `Directora -> :Sistema`: `registrarVacunaInfante(id_ficha, datosVacuna, id_usuario)`
2. **alt** `[Coherencia estado/fecha && dosis no duplicada]`
   - `:Sistema` inserta en `vacuna_infante` (y `alerta_sistema` si `'Pendiente'`), audita y retorna `vacunaRegistrada(id_vacuna)`.
3. **else**
   - `:Sistema` retorna `errorValidacion(detalle)`.

### DSS CU-33: Registrar alergia alimentaria
- **Actor:** Directora → `:Sistema`
- **Operación:** `registrarAlergiaInfante(id_ficha, datosAlergia, id_usuario)`
1. `Directora -> :Sistema`: `registrarAlergiaInfante(id_ficha, datosAlergia, id_usuario)`
2. **alt** `[menu_sustituto_indicado no vacío]`
   - `:Sistema` inserta en `alergia_infante`, audita y retorna `alergiaRegistrada(id_alergia)`.
3. **else**
   - `:Sistema` retorna `errorValidacion("Menú sustituto obligatorio")`.

### DSS CU-34: Registrar apto físico
- **Actor:** Directora → `:Sistema`
- **Operación:** `registrarAptoFisico(id_ficha, datosApto, id_usuario)`
1. `Directora -> :Sistema`: `registrarAptoFisico(id_ficha, datosApto, id_usuario)`
2. **alt** `[fecha_vencimiento >= fecha_emision]`
   - `:Sistema` inserta en `apto_fisico`, resuelve alertas de apto vencido, audita y retorna `aptoRegistrado(id_apto)`.
3. **else**
   - `:Sistema` retorna `errorValidacion("Vigencia inválida")`.

### DSS CU-35: Registrar estudio de cardiograma
- **Actor:** Directora → `:Sistema`
- **Operación:** `registrarEstudioCardiograma(id_ficha, datosCardiograma, id_usuario)`
1. `Directora -> :Sistema`: `registrarEstudioCardiograma(id_ficha, datosCardiograma, id_usuario)`
2. **alt** `[resultado_diagnostico == 'Normal' || indicaciones_cuidado no vacío]`
   - `:Sistema` inserta en `estudio_cardiograma`, audita y retorna `cardiogramaRegistrado(id_cardiograma)`.
3. **else**
   - `:Sistema` retorna `errorValidacion("Indicaciones de cuidado obligatorias")`.

### DSS CU-50: Emitir alerta por vencimiento de apto físico
- **Actor:** Cron (`bin/cron.php`) / Directora → `:Sistema`
- **Operación:** `emitirAlertasAptosVencidos(fecha_referencia)`
1. `Actor -> :Sistema`: `emitirAlertasAptosVencidos(fecha_referencia)`
2. **loop** `[Por cada infante activo con apto vencido sin alerta pendiente]`
   - `:Sistema` inserta `alerta_sistema` (`'Apto Fisico Vencido'`) con `enlace_whatsapp_uri`.
3. `:Sistema` retorna `alertasEmitidas(cantidad)`.

---

## Módulo MOD-F-09: Tablero Bromatológico y Orden de Comedor

### DSS CU-36: Emitir orden de comedor con alertas alimentarias
- **Actor:** Directora → `:Sistema`
- **Operación:** `emitirOrdenComedor(fecha, turno_opcional, id_usuario)`
1. `Directora -> :Sistema`: `emitirOrdenComedor(fecha, turno_opcional, id_usuario)`
2. `:Sistema` lee `comedor_corte_turno_hora`, calcula presentes sin retiro y cruza `alergia_infante` (`activa = 1`).
3. `:Sistema` inserta en `orden_comedor`, audita y retorna `ordenEmitida(id_orden, raciones_estandar, raciones_especiales_alergia)`.

### DSS CU-52: Consultar tablero de comedor
- **Actor:** Directora → `:Sistema`
- **Operación:** `consultarTableroComedor(fecha, id_usuario)`
1. `Directora -> :Sistema`: `consultarTableroComedor(fecha, id_usuario)`
2. `:Sistema` retorna `tableroComedor(resumenTurno, alertasAlimentarias, historialOrdenes)`.

---

## Módulo MOD-F-10: Pólizas de Seguro Convenio EBY

### DSS CU-37: Registrar póliza de seguro
- **Actor:** Directora → `:Sistema`
- **Operación:** `registrarPolizaSeguro(datosPoliza, id_usuario)`
1. `Directora -> :Sistema`: `registrarPolizaSeguro(datosPoliza, id_usuario)`
2. **alt** `[numero_poliza único && fecha_vencimiento > fecha_vigencia_desde]`
   - `:Sistema` inserta en `poliza_seguro`, audita y retorna `polizaCreada(id_poliza)`.
3. **else**
   - `:Sistema` retorna `errorValidacion(detalle)`.

### DSS CU-48: Modificar póliza de seguro
- **Actor:** Directora → `:Sistema`
- **Operación:** `modificarPolizaSeguro(id_poliza, datosPoliza, id_usuario)`
1. `Directora -> :Sistema`: `modificarPolizaSeguro(id_poliza, datosPoliza, id_usuario)`
2. **alt** `[Póliza existe && datos válidos]`
   - `:Sistema` actualiza `poliza_seguro`, inserta snapshot `'Actualizar'` en `poliza_seguro_version`, audita y retorna `polizaActualizada(version)`.
3. **else**
   - `:Sistema` retorna `errorValidacion(detalle)`.

### DSS CU-49: Renovar póliza de seguro
- **Actor:** Directora → `:Sistema`
- **Operación:** `renovarPolizaSeguro(id_poliza, fecha_vigencia_desde, fecha_vencimiento, numero_poliza_opcional, id_usuario)`
1. `Directora -> :Sistema`: `renovarPolizaSeguro(id_poliza, fecha_vigencia_desde, fecha_vencimiento, numero_poliza_opcional, id_usuario)`
2. **alt** `[fecha_vencimiento > fecha_vigencia_desde]`
   - `:Sistema` actualiza `poliza_seguro`, inserta snapshot `'Renovar'` en `poliza_seguro_version`, audita y retorna `polizaRenovada(version)`.
3. **else**
   - `:Sistema` retorna `errorValidacion("Fechas de renovación inválidas")`.

---

## Módulo MOD-F-11: Motor de Alertas Preventivas y WhatsApp Directo

### DSS CU-38: Emitir alerta por vencimiento de seguros
- **Actor:** Cron (`bin/cron.php`) / Directora → `:Sistema`
- **Operación:** `emitirAlertasSegurosPorVencer(fecha_referencia)`
1. `Actor -> :Sistema`: `emitirAlertasSegurosPorVencer(fecha_referencia)`
2. **loop** `[Por cada póliza dentro de alerta_seguro_dias o vencida]`
   - `:Sistema` actualiza `estado_poliza` e inserta `alerta_sistema` (`'Vencimiento Seguro EBY'`).
3. `:Sistema` retorna `alertasSeguros(cantidad)`.

### DSS CU-39: Emitir alerta por inasistencias reiteradas
- **Actor:** Cron (`bin/cron.php`) / Directora → `:Sistema`
- **Operación:** `emitirAlertasInasistenciasReiteradas(fecha_referencia)`
1. `Actor -> :Sistema`: `emitirAlertasInasistenciasReiteradas(fecha_referencia)`
2. **opt** `[parametro_sistema.faltas_limite IS NOT NULL]`
   - **loop** `[Por cada infante con ausencias >= faltas_limite]`
     - `:Sistema` genera `enlace_whatsapp_uri` e inserta `alerta_sistema` (`'Inasistencia Reiterada Infante'`).
3. `:Sistema` retorna `alertasInasistencias(cantidad)`.

### DSS CU-51: Emitir alerta por omisión de asistencia de sala
- **Actor:** Cron (`bin/cron.php`) / Directora → `:Sistema`
- **Operación:** `emitirAlertasOmisionAsistencia(fecha_referencia)`
1. `Actor -> :Sistema`: `emitirAlertasOmisionAsistencia(fecha_referencia)`
2. **loop** `[Por cada sala activa sin asistencia cargada tras fin de franja]`
   - `:Sistema` inserta `alerta_sistema` (`'Carga de asistencia incompleta'`).
3. `:Sistema` retorna `alertasOmision(cantidad)`.

---

## Módulo MOD-F-12: Dashboards Estadísticos y Secretario IA Local (Nivel 1)

### DSS CU-42: Generar borrador de memoria anual con IA
- **Actor:** Directora → `:Sistema`
- **Operación:** `generarBorradorMemoriaIA(anio_ejercicio, tipo_plantilla, periodo_mes, notas_crudas, opciones, id_usuario)`
```mermaid
sequenceDiagram
    actor Directora
    participant S as :Sistema
    Directora->>S: generarBorradorMemoriaIA(anio_ejercicio, tipo_plantilla, periodo_mes, notas_crudas, opciones, id_usuario)
    S->>S: anonimizarMetricasYGlosarioBarrioA4()
    alt Ollama responde dentro de ia_timeout_segundos
        S-->>Directora: borradorCreado(id_memoria, generado_fallback=0)
    else Timeout o Ollama caído
        S-->>Directora: borradorCreado(id_memoria, generado_fallback=1)
    end
```

### DSS CU-43: Aprobar memoria anual
- **Actor:** Directora → `:Sistema`
- **Operación:** `aprobarMemoriaAnual(id_memoria, declaracion_revision_humana, id_usuario)`
1. `Directora -> :Sistema`: `aprobarMemoriaAnual(id_memoria, declaracion_revision_humana, id_usuario)`
2. **alt** `[declaracion_revision_humana == true && estado_documento == 'Borrador Preliminar']`
   - `:Sistema` actualiza `memoria_anual_ia` (`'Aprobado Oficial'`), audita y retorna `memoriaAprobada(true)`.
3. **else**
   - `:Sistema` retorna `errorValidacion("Requiere declaración de revisión humana")`.

### DSS CU-44: Descargar memoria anual aprobada en PDF
- **Actor:** Directora → `:Sistema`
- **Operación:** `descargarMemoriaAnualPdf(id_memoria, version_reapertura_opcional, id_usuario)`
1. `Directora -> :Sistema`: `descargarMemoriaAnualPdf(id_memoria, version_reapertura_opcional, id_usuario)`
2. **alt** `[Documento aprobado o versión histórica existente]`
   - `:Sistema` compila texto + anexos (`EvidenceAppendix` + Dompdf) y retorna `archivoPdf(stream)`.
3. **else**
   - `:Sistema` retorna `errorEstado("Documento no aprobado")`.

### DSS CU-53: Revisar y editar borrador de memoria anual
- **Actor:** Directora → `:Sistema`
- **Operación:** `editarBorradorMemoriaAnual(id_memoria, texto_final_editado, id_usuario)`
1. `Directora -> :Sistema`: `editarBorradorMemoriaAnual(id_memoria, texto_final_editado, id_usuario)`
2. **alt** `[estado_documento == 'Borrador Preliminar']`
   - `:Sistema` actualiza `texto_final_editado`, audita y retorna `borradorActualizado(true)`.
3. **else**
   - `:Sistema` retorna `errorEstado("Documento bloqueado; requiere reapertura auditada")`.

### DSS CU-54: Descartar borrador de memoria anual
- **Actor:** Directora → `:Sistema`
- **Operación:** `descartarBorradorMemoriaAnual(id_memoria, motivo_descarte, id_usuario)`
1. `Directora -> :Sistema`: `descartarBorradorMemoriaAnual(id_memoria, motivo_descarte, id_usuario)`
2. **alt** `[motivo_descarte no vacío && estado_documento == 'Borrador Preliminar']`
   - `:Sistema` actualiza a `'Descartado'`, audita y retorna `borradorDescartado(true)`.
3. **else**
   - `:Sistema` retorna `errorValidacion("Motivo obligatorio o estado inválido")`.
