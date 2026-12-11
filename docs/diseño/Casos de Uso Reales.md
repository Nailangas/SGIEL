# Casos de Uso Reales (Diseño UI/UX y Navegación) — S.G.I.E.L.

> **Fase:** 3 — Diseño  
> **Entradas:** [`Casos de Uso Extendidos.md`](../requisitos/Casos%20de%20Uso%20Extendidos.md), [`config/routes.php`](../../config/routes.php), [`views/`](../../views/), [`design/system.md`](../../design/system.md) y [`database/schema.sql`](../../database/schema.sql)  
> **Cobertura:** Esquema de Navegación Global por Rol + 56 Casos de Uso Reales (`CU-01` a `CU-56`).

---

## 1. Esquema de Navegación Global

### 1.1. Lineamientos Transversales de UI/UX
- **Layout compartido:** [`views/layout/header.php`](../../views/layout/header.php), [`views/layout/nav.php`](../../views/layout/nav.php), [`views/layout/modal.php`](../../views/layout/modal.php), [`views/layout/footer.php`](../../views/layout/footer.php).
- **Tema Dual Persistente:** Modo Claro / Modo Oscuro sincronizado vía `public/theme.js` (`sgiel-theme`).
- **Previsualización PDF Unificada:** Modal embebido antes de descarga para auditoría, padrón, liquidación, comedor y memoria anual.
- **Seguridad en Formularios:** Todo formulario `POST` incluye campo oculto `_csrf` validado en servidor.

### 1.2. Menús de Acceso y Rutas por Rol

| Rol / Contexto | Menús / Secciones | Rutas Principales (`config/routes.php`) |
| :--- | :--- | :--- |
| **Directora (`SuperAdmin`)** | Inicio, Personal y Custodia, Infantes y Matrículas, Comedor, Seguros EBY, Alertas, Redactor Asistente, Administración | `/`, `/personal`, `/disponibilidad` (solo lectura/tablero), `/asignaciones`, `/jornadas/historial`, `/jornadas/inconclusas`, `/presencias`, `/liquidacion`, `/salas`, `/tutores/alta`, `/infantes`, `/infantes/alta`, `/infantes/matricular`, `/infantes/espera`, `/infantes/lote`, `/asistencia`, `/comedor`, `/seguros`, `/alertas`, `/redactor-asistente`, `/configuracion`, `/auditoria`, `/terminal` |
| **Auxiliar de Sala (`Personal Pedagogico`)** | Inicio, Mi Disponibilidad y Ausencias, Infantes y Asistencia, Salud Preventiva, Terminal | `/`, `/disponibilidad`, `/ausencias`, `/infantes`, `/infantes/espera`, `/infantes/lote`, `/infantes/baja`, `/infantes/legajo`, `/infantes/observaciones`, `/asistencia`, `/salud-preventiva`, `/terminal`, `/cambiar-contrasena` |
| **Personal Voluntario (Kiosco)** | Terminal Táctil de Fichaje | `/fichaje`, `/fichaje/solicitar-codigo`, `/fichaje/fichar-con-codigo`, `/fichaje/verificar`, `/fichaje/confirmar-celular` |
| **Tutor Responsable (Externo)** | Respuesta a Vacante FIFO | `/vacante/responder` (token público temporal) |
| **Público / Recuperación** | Acceso y Recuperación OTP | `/login`, `/recuperar-contrasena`, `/recuperar-contrasena/restablecer` |

---

## 2. Casos de Uso Reales (MOD-F-01 a MOD-F-06)

### MOD-F-01: Seguridad, RBAC, Parámetros y Auditoría Inmutable

| CU | Ruta(s) HTTP | Vista Real | Componentes UI y Campos SQL | Acciones / Botones |
| :--- | :--- | :--- | :--- | :--- |
| **CU-01** | `GET/POST /login` | `views/auth/login.php` | `[inputUsername]` (`usuario.username`), `[inputPassword]` (`password_hash`), `[hiddenCsrf]` | `[btnIngresar]`, enlace `[lnkRecuperar]` |
| **CU-02** | `POST /logout` | `views/layout/nav.php` | Formulario `POST` oculto con `[hiddenCsrf]` | `[btnCerrarSesion]` |
| **CU-03** | `GET/POST /recuperar-contrasena`<br>`GET/POST /recuperar-contrasena/restablecer` | `views/auth/password_recovery.php`<br>`views/auth/password_recovery_reset.php` | `[inputDni]` (`personal_voluntario.dni`), `[inputOtp]` (`token_recuperacion`), `[inputNuevaPassword]` (`password_hash`) | `[btnSolicitarOtp]`, `[btnRestablecer]` |
| **CU-04** | `GET/POST /configuracion` | `views/settings/index.php` | `[hiddenVersion]` (`version`), `[inputVacanteHoras]`, `[inputDispHoras]`, `[inputFaltasLimite]`, `[inputTarifaHora]`, `[inputAlertaSeguroDias]`, `[inputComedorCorte]`, `[inputKioscoDias]`, `[selectIaModelo]` (autodetección `/api/tags`), `[inputIaTimeout]`, `[inputPaginacion]` | `[btnGuardarConfiguracion]` |
| **CU-05** | `GET /auditoria`<br>`GET /auditoria/pdf` | `views/audit/index.php`<br>`views/audit/pdf.php` | Filtros `[inputFechaDesde]`, `[inputFechaHasta]`, `[inputTabla]` (`tabla_afectada`), `[inputAccion]`, `[selectUsuario]`, grilla paginada | `[btnFiltrar]`, `[btnVistaPreviaPdf]` |
| **CU-45** | `GET/POST /personal/pin` | `views/personnel/pin.php` | `[selectVoluntario]` (`id_voluntario`), `[inputPin]` (4 dígitos → `pin_fichaje`) | `[btnActualizarPin]` |
| **CU-56** | `GET/POST /personal/restablecer-cuenta`<br>`GET/POST /cambiar-contrasena` | `views/personnel/reset_web.php`<br>`views/auth/change_password.php` | `[selectUsuario]` (`id_usuario`), `[strong#temp-web-password]` (8 dígitos) / `[inputPasswordActual]`, `[inputPasswordNueva]` | `[btnGenerarClaveTemp]`, `[btnCambiarPassword]` |

### MOD-F-02: Padrón de Personal Voluntario

| CU | Ruta(s) HTTP | Vista Real | Componentes UI y Campos SQL | Acciones / Botones |
| :--- | :--- | :--- | :--- | :--- |
| **CU-06** | `GET /personal`, `/personal/ficha`, `/personal/exportar`, `/personal/exportar-pdf`, `/personal/ficha-pdf`, `/personal/plantilla-pdf` | `views/personnel/index.php`<br>`views/personnel/pdf_list.php`<br>`views/personnel/pdf_registration_template.php` | `[inputFiltro]` (`dni`, `nombre`, `apellido`), `[selectFuncion]`, `[selectEstado]`, cabeceras ordenables por DNI/Nombre | `[btnBuscar]`, `[btnExportarCsv]`, `[btnExportarPdf]`, `[btnVerFicha]` |
| **CU-07** | `GET/POST /personal/alta` | `views/personnel/create.php` | `[inputDni]`, `[inputNombre]`, `[inputApellido]`, `[inputWhatsapp]`, `[selectFuncion]` (`funcion_operativa`), `[inputValorHora]`, `[inputFechaNac]`, `[inputFechaIngreso]`, `[inputPin]`, bloque opcional cuenta web (`username`, `email`, `id_rol`) y `especialidad_pedagogica` | `[btnRegistrarVoluntario]` |
| **CU-08** | `GET/POST /personal/editar` | `views/personnel/edit.php` | Campos precargados de `personal_voluntario`, `auxiliar_sala` y `usuario.email` | `[btnGuardarCambios]` |
| **CU-09** | `GET/POST /personal/baja`, `/personal/reactivar`, `POST /personal/reactivar-lote` | `views/personnel/deactivate.php`, `reactivate.php`, `reactivate-batch.php` | `[selectVoluntario]` / checkboxes `[chkVoluntario[]]` (`id_voluntario`) | `[btnConfirmarBaja]`, `[btnReactivar]`, `[btnReactivarLote]` |

### MOD-F-03: Disponibilidad, Inasistencias y Custodia Ex-Ante

| CU | Ruta(s) HTTP | Vista Real | Componentes UI y Campos SQL | Acciones / Botones |
| :--- | :--- | :--- | :--- | :--- |
| **CU-10** | `GET/POST /disponibilidad` | `views/availability/index.php` | Matriz Lunes–Viernes × `Manana`/`Tarde` (`disponibilidad_auxiliar.disponible`) | `[btnGuardarDisponibilidad]` |
| **CU-11** | `GET/POST /ausencias`, `POST /ausencias/anular`, `GET /ausencias/revision`, `POST /ausencias/revision/confirmar` | `views/absences/form.php`<br>`views/absences/review.php` | `[inputFechaAusencia]`, `[selectTurno]`, `[selectTipoNovedad]`, `[inputMotivo]`, `[textareaObservacion]` (`aviso_inasistencia`) | `[btnInformarInasistencia]`, `[btnSolicitarAnulacion]`, `[btnConfirmarRevision]` |
| **CU-12** | `GET /asignaciones`, `POST /asignaciones/asignar`, `POST /asignaciones/habitual` | `views/assignments/index.php` | Tablero UI-02: `[selectEspacio]`, `[selectAuxiliar]`, `[inputFechaAsignacion]`, `[selectTurno]`, grilla habitual | `[btnAsignarCustodia]`, `[btnGuardarHabitual]` |

### MOD-F-04: Terminal de Fichaje y Jornadas

| CU | Ruta(s) HTTP | Vista Real | Componentes UI y Campos SQL | Acciones / Botones |
| :--- | :--- | :--- | :--- | :--- |
| **CU-13** | `GET /terminal`, `POST /terminal`<br>`GET/POST /fichaje`, `/fichaje/solicitar-codigo`, `/fichaje/fichar-con-codigo`, `/fichaje/verificar`, `/fichaje/confirmar-celular` | `views/kiosk/terminal.php`<br>`views/kiosk/index.php`<br>`views/kiosk/confirm_mobile.php` | Kiosco UI-01 con tema claro/oscuro, `[inputDni]`, `[inputCodigoOtp]` (`fichaje_verificacion_token`), temporizador de reseteo 3s | `[btnHabilitarTerminal]`, `[btnSolicitarCodigo]`, `[btnFicharEntrada]` |
| **CU-14** | `POST /fichaje`, `/fichaje/fichar-con-codigo` | `views/kiosk/index.php`<br>`views/kiosk/status.php` | `[inputDni]`, `[inputCodigoOtp]` sobre `jornada` abierta | `[btnFicharSalida]` |
| **CU-15** | `GET /jornadas/inconclusas`, `POST /jornadas/regularizar` | `views/jornadas/inconclusas.php` | Tabla de `jornada` (`Inconclusa`), `[selectEstado]` (`Regularizada`/`Anulada`), `[inputHoraSalida]`, `[inputJustificacion]` (`justificacion_directora`) | `[btnRegularizarJornada]` |
| **CU-40** | CLI `bin/cron.php` (`CronAutomations`) | N/A (Proceso batch) | Procesa `jornada` (`Abierta` → `Inconclusa`) y crea `alerta_sistema` | Ejecución programada nocturna |

### MOD-F-05: Liquidación Semanal y Recibo PDF

| CU | Ruta(s) HTTP | Vista Real | Componentes UI y Campos SQL | Acciones / Botones |
| :--- | :--- | :--- | :--- | :--- |
| **CU-16** | `GET /liquidacion`, `GET/POST /liquidacion/emitir` | `views/liquidation/index.php` | `[selectVoluntario]`, `[inputFechaDesde]`, `[inputFechaHasta]`, `[inputAjusteMonto]`, `[inputAjusteConcepto]` | `[btnEmitirLiquidacion]` |
| **CU-17** | `GET /liquidacion/recibo` | `views/liquidation/receipt.php` | Comprobante A4 con `tarifa_hora_congelada`, `total_horas_liquidadas`, `ajuste_monto`, `monto_total` y detalle `liquidacion_jornada` | `[btnDescargarReciboPdf]` |

### MOD-F-06: Tutores 1:N, Infantes y Espacios Formativos

| CU | Ruta(s) HTTP | Vista Real | Componentes UI y Campos SQL | Acciones / Botones |
| :--- | :--- | :--- | :--- | :--- |
| **CU-18** | `GET /infantes`, `/infantes/ficha-pdf`, `/infantes/plantilla-pdf` | `views/infants/index.php`, `pdf_registration_template.php` | `[inputFiltro]`, `[selectEstado]`, `[selectEspacio]`, ordenamiento DNI/Nombre | `[btnBuscarInfante]`, `[btnVerLegajo]`, `[btnExportarPdf]` |
| **CU-19** | `GET/POST /tutores/alta` | `views/tutors/create.php` | `[inputDni]`, `[inputNombre]`, `[inputApellido]`, `[inputParentesco]`, `[inputWhatsapp]`, `[inputBarrio]`, `[inputDomicilio]`, `[inputEmail]`, `[textareaObs]` | `[btnRegistrarTutor]` |
| **CU-20** | `GET/POST /tutores/editar`, `POST /tutores/notificar-correo` | `views/tutors/edit.php` | Campos precargados de `tutor_responsable` | `[btnGuardarTutor]`, `[btnNotificarCorreo]` |
| **CU-21** | `GET/POST /salas`, `GET/POST /salas/alta` | `views/spaces/create.php` | `[inputNombreEspacio]`, `[inputDescripcion]`, `[selectTipo]`, `[selectTurno]`, `[inputDias]`, `[inputHoraInicio]`, `[inputHoraFin]`, `[inputDuracion]`, `[inputCupoMax]`, `[inputRatio]` | `[btnGuardarEspacio]` |


---

## 3. Casos de Uso Reales (MOD-F-07 a MOD-F-12)

### MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia

| CU | Ruta(s) HTTP | Vista Real | Componentes UI y Campos SQL | Acciones / Botones |
| :--- | :--- | :--- | :--- | :--- |
| **CU-22** | `GET /infantes/espera`, `POST /infantes/espera/encolar` | `views/infants/waitlist.php` | `[selectInfante]` (`id_infante`), `[selectEspacio]` (`id_espacio_solicitado`), tabla ordenada FIFO | `[btnInscribirFifo]` |
| **CU-23** | `POST /infantes/espera/aceptar`, `POST /infantes/espera/rechazar`, `GET/POST /vacante/responder` | `views/infants/waitlist.php`<br>`views/infants/vacancy_response.php` | `[hiddenToken]` (`token_confirmacion_tutor`), datos de vacante y vencimiento | `[btnAceptarVacante]`, `[btnRechazarVacante]` |
| **CU-24** | `GET/POST /infantes/matricular` | `views/infants/matriculate.php` | `[selectInfante]` (`id_infante`), `[selectEspacio]` (`id_espacio`), `[inputCiclo]` (`ciclo_lectivo`), `[inputFechaAlta]` (`fecha_alta`) | `[btnMatricular]` |
| **CU-25** | `GET/POST /infantes/editar` | `views/infants/edit.php` | `[inputDni]`, `[inputNombre]`, `[inputApellido]`, `[inputFechaNac]`, `[selectTutor]`, `[inputEscuela]`, `[textareaAutorizados]` | `[btnGuardarInfante]` |
| **CU-26** | `GET/POST /infantes/baja` | `views/infants/archive.php` | `[selectInfante]` (`id_infante`), `[inputMotivoBaja]` (`motivo_baja`) | `[btnConfirmarBajaInfante]` |
| **CU-27** | `GET/POST /infantes/lote` | `views/infants/batch.php` | Checkboxes `[chkMatricula[]]`, `[selectAccion=trasladar]`, `[selectEspacioDestino]` | `[btnEjecutarLote]` |
| **CU-28** | `GET /infantes/legajo` | `views/infants/dossier.php` | Pestañas: Filiación, Tutor, Matrículas, Observaciones, Resumen Clínico (filtrado por rol) | Enlaces a edición y PDF |
| **CU-29** | `GET /infantes/custodia` | `views/infants/custody.php` | `[selectInfante]`, `[inputFechaDesde]`, `[inputFechaHasta]`, línea de tiempo de custodia | `[btnConsultarCustodia]` |
| **CU-30** | `GET /asistencia`, `POST /asistencia/guardar`, `POST /asistencia/retiro`, `POST /asistencia/retiro/anular` | `views/attendance/index.php` | UI-03 móvil: `[selectEspacio]`, `[selectTurno]`, radio buttons `Presente`/`Ausente`/`Justificado`, modal retiro anticipado | `[btnGuardarAsistencia]`, `[btnRegistrarRetiro]`, `[btnAnularRetiro]` |
| **CU-41** | CLI `bin/cron.php` (`CronAutomations`) | N/A (Proceso batch) | Evalúa `lista_espera.fecha_hora_vencimiento <= NOW()` | Ejecución programada |
| **CU-46** | `GET/POST /infantes/lote` | `views/infants/batch.php` | Checkboxes `[chkInfante[]]`, `[selectAccion=baja]`, `[inputMotivoBaja]` | `[btnEjecutarLote]` |
| **CU-47** | `GET/POST /infantes/lote` | `views/infants/batch.php` | Checkboxes `[chkInfante[]]`, `[selectAccion=reactivar]`, `[selectEspacioDestino]`, `[inputCiclo]` | `[btnEjecutarLote]` |
| **CU-55** | `GET/POST /infantes/observaciones` | `views/infants/observations.php` | `[textareaObservacion]` (`observacion_pedagogica.observacion`), lista cronológica | `[btnAgregarObservacion]` |

### MOD-F-08: Expediente Clínico 3FN (Ley N.º 25.326)

| CU | Ruta(s) HTTP | Vista Real | Componentes UI y Campos SQL | Acciones / Botones |
| :--- | :--- | :--- | :--- | :--- |
| **CU-31** | `GET /infantes/medica`, `POST /infantes/medica/basica` | `views/medical/index.php` | `[selectGrupo]`, `[selectRh]`, `[inputPeso]`, `[inputTalla]`, `[chkCaps23]`, `[textareaEscuela45]`, `[textareaConfidencial]` (`ficha_medica`) | `[btnGuardarFichaBasica]` |
| **CU-32** | `POST /infantes/medica/componente` (`tipo=vacuna`) | `views/medical/index.php` | `[inputVacuna]`, `[inputDosis]`, `[selectEstadoVac]`, `[inputFechaAplicacion]`, `[inputLote]`, `[inputEfector]` (`vacuna_infante`) | `[btnAgregarVacuna]` |
| **CU-33** | `POST /infantes/medica/componente` (`tipo=alergia`) | `views/medical/index.php`<br>`views/medical/preventive-list.php` | `[inputAlergeno]`, `[selectSeveridad]`, `[inputMenuSustituto]`, `[textareaProtocolo]` (`alergia_infante`) | `[btnAgregarAlergia]` |
| **CU-34** | `POST /infantes/medica/componente` (`tipo=apto`) | `views/medical/index.php` | `[inputProfesional]`, `[inputMatricula]`, `[inputFechaEmision]`, `[inputFechaVencimiento]`, `[inputResultado]` (`apto_fisico`) | `[btnAgregarApto]` |
| **CU-35** | `POST /infantes/medica/componente` (`tipo=cardiograma`) | `views/medical/index.php` | `[inputFechaEstudio]`, `[inputCardiologo]`, `[inputMatricula]`, `[selectDiagnostico]`, `[inputIndicaciones]` (`estudio_cardiograma`) | `[btnAgregarCardiograma]` |
| **CU-50** | `GET /alertas/aptos-vencidos` + `bin/cron.php` | `views/alerts/expired-medicals.php` | Grilla de infantes con apto vencido y enlace `https://wa.me/...` | `[btnEjecutarControlAptos]` |

### MOD-F-09: Tablero Bromatológico y Orden de Comedor

| CU | Ruta(s) HTTP | Vista Real | Componentes UI y Campos SQL | Acciones / Botones |
| :--- | :--- | :--- | :--- | :--- |
| **CU-36** | `POST /comedor/emitir`, `GET /comedor/pdf` | `views/kitchen/index.php`<br>`views/kitchen/pdf.php` | `[inputFecha]`, `[selectTurno]`, totales calculados (`raciones_estandar`, `raciones_especiales_alergia`) | `[btnEmitirOrdenComedor]`, `[btnDescargarComedorPdf]` |
| **CU-52** | `GET /comedor` | `views/kitchen/index.php` | UI-04: Tarjetas de presentes por turno, alertas alimentarias nominales e historial `orden_comedor` | `[btnEmitirOrdenComedor]` |

### MOD-F-10: Pólizas de Seguro Convenio EBY

| CU | Ruta(s) HTTP | Vista Real | Componentes UI y Campos SQL | Acciones / Botones |
| :--- | :--- | :--- | :--- | :--- |
| **CU-37** | `GET /seguros`, `POST /seguros/guardar` | `views/insurance/index.php`<br>`attachments.php`, `incidents.php` | `[inputNumeroPoliza]`, `[inputCompania]`, `[selectCobertura]`, `[inputDesde]`, `[inputVencimiento]` (`poliza_seguro`) | `[btnRegistrarPoliza]`, enlaces a adjuntos e incidencias |
| **CU-48** | `GET/POST /seguros/editar` (`operacion=Actualizar`) | `views/insurance/edit.php` | Campos precargados de `poliza_seguro` + tabla de versiones `poliza_seguro_version` | `[btnGuardarCambiosPoliza]` |
| **CU-49** | `GET/POST /seguros/editar` (`operacion=Renovar`) | `views/insurance/edit.php` | `[inputNuevaVigenciaDesde]`, `[inputNuevoVencimiento]` | `[btnRenovarPoliza]` |

### MOD-F-11: Motor de Alertas Preventivas y WhatsApp Directo

| CU | Ruta(s) HTTP | Vista Real | Componentes UI y Campos SQL | Acciones / Botones |
| :--- | :--- | :--- | :--- | :--- |
| **CU-38** | `GET /alertas`, `POST /alertas/ejecutar`, `POST /alertas/resolver` | `views/alerts/index.php` | Filtros por `tipo_alerta` (`Vencimiento Seguro EBY`), `prioridad`, `leida` | `[btnEjecutarControles]`, `[btnMarcarResuelta]` |
| **CU-39** | `GET /alertas`, `POST /alertas/ejecutar` | `views/alerts/index.php` | Tarjetas de `Inasistencia Reiterada Infante` con botón `[btnWhatsAppTutor]` (`enlace_whatsapp_uri`) | `[btnMarcarResuelta]` |
| **CU-51** | `GET /alertas/asistencia-incompleta` | `views/alerts/room-attendance-omissions.php` | Lista de salas con `Carga de asistencia incompleta` (`id_espacio_alerta`, `fecha_alerta`, `turno_alerta`) | `[btnMarcarResuelta]` |

### MOD-F-12: Dashboards Estadísticos y Redactor Asistente (Nivel 1)

| CU | Ruta(s) HTTP | Vista Real | Componentes UI y Campos SQL | Acciones / Botones |
| :--- | :--- | :--- | :--- | :--- |
| **CU-42** | `GET /redactor-asistente`, `POST /redactor-asistente/generar` | `views/reports/annual.php` | `[inputAnio]`, `[selectPlantilla]` (6 plantillas), `[selectMes]`, `[textareaNotasCrudas]`, `[chkIncluirDdjj]`, `[chkIncluirCuadros]`, Checklist Legal Preventivo | `[btnGenerarBorradorIA]` |
| **CU-43** | `POST /redactor-asistente/aprobar` | `views/reports/annual.php` | `[chkDeclaracionHumana]` (`declaracion_revision_humana = 1`) | `[btnAprobarOficial]` |
| **CU-44** | `GET /redactor-asistente/pdf`, `GET /redactor-asistente/version/pdf` | `views/reports/annual.php` | Vista previa A4 blanca (`#FFFFFF`/`#111827`) y descarga foliada con anexos (`evidence.php`, `incidents.php`) | `[btnDescargarPdfOficial]` |
| **CU-53** | `POST /redactor-asistente/guardar` | `views/reports/annual.php` | `[textareaTextoFinal]` (`texto_final_editado`), modal reapertura `/redactor-asistente/reabrir` | `[btnGuardarBorrador]`, `[btnReabrirAuditado]` |
| **CU-54** | `POST /redactor-asistente/descartar` | `views/reports/annual.php` | `[inputMotivoDescarte]` (`motivo_descarte`) en modal de confirmación | `[btnConfirmarDescarte]` |
