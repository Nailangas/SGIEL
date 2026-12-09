# Casos de Uso Extendidos — S.G.I.E.L.

> **Fase:** 1 — Requisitos (Especificación funcional de caja negra)  
> **Entrada:** [`Nota de presentación.md`](../nota_presentacion/Nota%20de%20presentaci%C3%B3n.md)  
> **Ancla Canónica de Datos:** [`database/schema.sql`](../../database/schema.sql) + migraciones `001`–`048`  
> **Cobertura:** 56 Casos de Uso (`CU-01` a `CU-56`) agrupados en 12 Módulos Funcionales (`MOD-F-01` a `MOD-F-12`).

---

## Módulo MOD-F-01: Seguridad, RBAC, Parámetros y Auditoría Inmutable

### CU-01: Iniciar sesión
- **Objetivo(s) asociado(s)**: OBJ-02, OBJ-04
- **Requisito(s) de información asociado(s)**: RI-01
- **Módulo**: MOD-F-01: Seguridad, RBAC, Parámetros y Auditoría Inmutable
- **Actor(es)**: Directora (`SuperAdmin`), Auxiliar de Sala (`Personal Pedagogico`)
- **Descripción**: Autentica al usuario en el sistema web mediante sus credenciales y habilita la sesión según su rol.
- **Precondición(es)**: El usuario posee una cuenta activa (`usuario.activo = 1`) con rol asignado en `rol`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el actor solicita ingresar al sistema. |
| 2 | El sistema solicita `username` y contraseña (`password`). |
| 3 | El actor ingresa sus credenciales y envía la solicitud. |
| 4 | El sistema valida el token CSRF, busca el registro en `usuario` por `username`, verifica `activo = 1` y contrasta la contraseña contra `password_hash` (`bcrypt`). |
| 5 | El sistema inicializa la sesión autenticada con `id_usuario` e `id_rol`, registra el evento en `log_auditoria` y redirige al tablero principal (o al cambio obligatorio si `debe_cambiar_password = 1`). |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Credenciales inválidas o usuario inactivo:
    - 4.a.1. El sistema registra el intento fallido en `log_auditoria` e informa error genérico de autenticación.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Sesión iniciada y registro en `log_auditoria`.
- **Frecuencia**: Alta
- **Estabilidad**: Alta
- **Comentarios**: Las cookies de sesión utilizan `HttpOnly` y `SameSite=Lax`.

---

### CU-02: Cerrar sesión
- **Objetivo(s) asociado(s)**: OBJ-04
- **Requisito(s) de información asociado(s)**: RI-01
- **Módulo**: MOD-F-01: Seguridad, RBAC, Parámetros y Auditoría Inmutable
- **Actor(es)**: Directora, Auxiliar de Sala
- **Descripción**: Finaliza de manera segura la sesión activa del usuario autenticado.
- **Precondición(es)**: El actor posee una sesión autenticada vigente.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el actor solicita cerrar su sesión. |
| 2 | El sistema valida la solicitud (`POST` con token CSRF). |
| 3 | El sistema registra el cierre de sesión en `log_auditoria`, destruye los datos de sesión y redirige al formulario de acceso. |
| 4 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 2.a** Token CSRF inválido:
    - 2.a.1. El sistema rechaza la petición con error HTTP 403.
    - 2.a.2. Fin del caso de uso.
- **Salida**: Sesión invalidada y evento registrado en `log_auditoria`.
- **Frecuencia**: Alta
- **Estabilidad**: Alta
- **Comentarios**: El cierre de sesión debe ejecutarse vía `POST` para prevenir CSRF de logout.

---

### CU-03: Recuperar contraseña de acceso web
- **Objetivo(s) asociado(s)**: OBJ-04
- **Requisito(s) de información asociado(s)**: RI-01
- **Módulo**: MOD-F-01: Seguridad, RBAC, Parámetros y Auditoría Inmutable
- **Actor(es)**: Directora, Auxiliar de Sala
- **Descripción**: Permite restablecer la contraseña web mediante un código OTP de 6 dígitos enviado por correo electrónico.
- **Precondición(es)**: El actor conoce su `dni` (8 dígitos) asociado en `personal_voluntario` y `usuario`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el actor solicita recuperar su contraseña. |
| 2 | El sistema solicita el `dni` de 8 dígitos. |
| 3 | El actor ingresa su `dni` y confirma el envío. |
| 4 | El sistema verifica cuotas en `password_recovery_quota` y `password_recovery_request`, genera un OTP de 6 dígitos (vigencia 15 min, máx. 5 intentos), guarda su hash SHA-256 en `usuario.token_recuperacion` / `expiracion_token` y `password_recovery_state`, y envía el correo. |
| 5 | El sistema muestra un aviso genérico y solicita `dni`, código OTP y nueva contraseña (`password`). |
| 6 | El actor ingresa el OTP y la nueva contraseña. |
| 7 | El sistema valida el OTP vigente, actualiza `usuario.password_hash`, limpia `token_recuperacion` y `debe_cambiar_password`, e incrementa `password_recovery_state.revision`. |
| 8 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Cuota excedida o usuario inexistente:
    - 4.a.1. El sistema muestra un mensaje genérico sin revelar existencia de cuenta ni correo.
    - 4.a.2. Fin del caso de uso.
  - **Paso 7.a** OTP inválido o vencido (>= 5 intentos):
    - 7.a.1. El sistema incrementa `password_recovery_state.attempts` e informa que el código es inválido o expiró.
    - 7.a.2. Fin del caso de uso.
- **Salida**: Contraseña actualizada en `usuario.password_hash` y auditoría registrada.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: El correo nunca incluye enlaces con el OTP ni JavaScript.

---

### CU-04: Configurar parámetros del sistema
- **Objetivo(s) asociado(s)**: OBJ-01, OBJ-02
- **Requisito(s) de información asociado(s)**: RI-02, RI-01
- **Módulo**: MOD-F-01: Seguridad, RBAC, Parámetros y Auditoría Inmutable
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Permite modificar en tiempo real los umbrales operativos del sistema protegidos por concurrencia optimista (CAS).
- **Precondición(es)**: Directora autenticada. Existe la fila única `parametro_sistema.id = 1`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita configurar los parámetros del sistema. |
| 2 | El sistema recupera `parametro_sistema` (`version`, `vacante_horas`, `disponibilidad_horas`, `manana_inicio`, `manana_fin`, `tarde_inicio`, `tarde_fin`, `faltas_limite`, `tarifa_hora`, `alerta_seguro_dias`, `comedor_corte_turno_hora`, `kiosco_token_dias`, `ia_modelo`, `ia_timeout_segundos`, `paginacion_filas`) y consulta modelos Ollama disponibles. |
| 3 | La Directora edita los valores deseados y confirma el guardado. |
| 4 | El sistema valida los rangos (`CHECK` de dominio) y verifica que `version` coincida con la versión leída (CAS). |
| 5 | El sistema actualiza `parametro_sistema`, incrementa `version = version + 1`, registra el antes/después en `log_auditoria` y confirma la operación. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Conflicto de versión CAS o valor fuera de rango:
    - 4.a.1. El sistema rechaza la actualización e informa el conflicto o el campo inválido.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Fila `parametro_sistema` (`id = 1`) actualizada con nueva `version` y evento en `log_auditoria`.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Ninguna constante operativa debe quedar rígida en código.

---

### CU-05: Consultar historial de auditoría
- **Objetivo(s) asociado(s)**: OBJ-02, OBJ-04
- **Requisito(s) de información asociado(s)**: RI-01
- **Módulo**: MOD-F-01: Seguridad, RBAC, Parámetros y Auditoría Inmutable
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Permite visualizar, filtrar, paginar y exportar a PDF la bitácora inmutable de eventos del sistema.
- **Precondición(es)**: Directora autenticada.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita consultar la auditoría. |
| 2 | El sistema solicita criterios opcionales de filtrado (`fecha_desde`, `fecha_hasta`, `tabla_afectada`, `accion`, `id_usuario`) y página. |
| 3 | La Directora ingresa filtros o solicita la vista general. |
| 4 | El sistema consulta `log_auditoria` unido a `usuario` aplicando `parametro_sistema.paginacion_filas`. |
| 5 | El sistema muestra el listado cronológico (`id_log`, `fecha_hora`, `username`, `accion`, `tabla_afectada`, `id_registro_afectado`, `detalle_cambio`, `ip_origen`) y habilita la exportación PDF. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Sin registros para los filtros ingresados:
    - 4.a.1. El sistema informa que no hay eventos coincidentes.
    - 4.a.2. Fin del caso de uso.
- **Salida**: Listado paginado o documento PDF de `log_auditoria`.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: Los triggers `trg_inmutabilidad_log_auditoria` y `trg_log_auditoria_no_delete` impiden modificar o borrar registros.

---

### CU-45: Restablecer PIN de fichaje
- **Objetivo(s) asociado(s)**: OBJ-05
- **Requisito(s) de información asociado(s)**: RI-03, RI-01
- **Módulo**: MOD-F-02: Padrón de Personal Voluntario *(gobernanza compartida con MOD-F-01)*
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Permite generar o asignar un nuevo PIN de 4 dígitos para un miembro del personal voluntario.
- **Precondición(es)**: Directora autenticada. El voluntario existe en `personal_voluntario`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita restablecer el PIN de fichaje de un voluntario. |
| 2 | El sistema solicita seleccionar el voluntario (`id_voluntario`) e ingresar o confirmar el nuevo PIN de 4 dígitos. |
| 3 | La Directora confirma la operación. |
| 4 | El sistema valida el formato de 4 dígitos, calcula el hash `bcrypt` y actualiza `personal_voluntario.pin_fichaje`. |
| 5 | El sistema registra el cambio en `log_auditoria` (sin almacenar el PIN en claro) y muestra confirmación. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Formato de PIN inválido:
    - 4.a.1. El sistema informa que el PIN debe contener exactamente 4 dígitos numéricos.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: `personal_voluntario.pin_fichaje` actualizado con hash `bcrypt`.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: El PIN en texto plano nunca se persiste ni se audita.

---

### CU-56: Restablecer administrativamente cuenta web de personal
- **Objetivo(s) asociado(s)**: OBJ-04, OBJ-05
- **Requisito(s) de información asociado(s)**: RI-01, RI-03
- **Módulo**: MOD-F-01: Seguridad, RBAC, Parámetros y Auditoría Inmutable
- **Actor(es)**: Directora (`SuperAdmin`), Usuario autenticado (cambio de contraseña propio)
- **Descripción**: Permite a la Directora emitir una contraseña temporal para la cuenta web de un voluntario marcando el cambio obligatorio al próximo ingreso, o al usuario cambiar su contraseña actual.
- **Precondición(es)**: Actor autenticado con permisos sobre la cuenta objetivo.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el actor solicita restablecer la cuenta web de un personal (`id_usuario`). |
| 2 | El sistema solicita confirmar la generación de contraseña temporal (o ingresar nueva contraseña si es cambio propio). |
| 3 | El actor confirma la operación. |
| 4 | El sistema genera la clave temporal (8 dígitos), actualiza `usuario.password_hash`, establece `debe_cambiar_password = 1` (en reset administrativo) y registra el evento en `log_auditoria`. |
| 5 | El sistema exhibe por única vez la credencial temporal generada para su entrega segura. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Usuario objetivo inexistente o sin permisos:
    - 4.a.1. El sistema deniega la operación (HTTP 403/404).
    - 4.a.2. Fin del caso de uso.
- **Salida**: `usuario.password_hash` y `debe_cambiar_password` actualizados.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: El sistema nunca registra la contraseña temporal en `log_auditoria`.

---

## Módulo MOD-F-02: Padrón de Personal Voluntario

### CU-06: Buscar personal voluntario
- **Objetivo(s) asociado(s)**: OBJ-05
- **Requisito(s) de información asociado(s)**: RI-03
- **Módulo**: MOD-F-02: Padrón de Personal Voluntario
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Permite consultar, filtrar, ordenar y exportar (CSV/PDF) el padrón de personal voluntario y su legajo.
- **Precondición(es)**: Directora autenticada.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora accede al padrón de personal. |
| 2 | El sistema solicita criterios opcionales (`dni`, `nombre`, `apellido`, `funcion_operativa`, `activo`, ordenamiento por DNI/Nombre). |
| 3 | La Directora ingresa los filtros o selecciona una ficha individual (`id_voluntario`). |
| 4 | El sistema consulta `personal_voluntario` (y `auxiliar_sala` / `usuario` vinculados) respetando `paginacion_filas`. |
| 5 | El sistema lista los voluntarios o muestra la ficha detallada con opción de exportar a CSV o PDF. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Sin coincidencias:
    - 4.a.1. El sistema muestra la grilla vacía con mensaje informativo.
    - 4.a.2. Fin del caso de uso.
- **Salida**: Listado paginado, ficha individual o archivo CSV/PDF del padrón.
- **Frecuencia**: Alta
- **Estabilidad**: Alta
- **Comentarios**: Incluye acceso a plantilla PDF vacía de registro.

---

### CU-07: Registrar personal voluntario
- **Objetivo(s) asociado(s)**: OBJ-05
- **Requisito(s) de información asociado(s)**: RI-03, RI-01
- **Módulo**: MOD-F-02: Padrón de Personal Voluntario
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Da de alta un nuevo miembro del personal voluntario, su perfil de auxiliar (si corresponde) y opcionalmente su cuenta web.
- **Precondición(es)**: Directora autenticada. El `dni` no debe existir previamente en `personal_voluntario`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita registrar un nuevo voluntario. |
| 2 | El sistema solicita `dni`, `nombre`, `apellido`, `telefono_whatsapp`, `funcion_operativa`, `valor_hora`, `fecha_nacimiento`, `fecha_ingreso`, PIN de 4 dígitos y datos opcionales de `usuario` (`username`, `email`, `id_rol`) y `especialidad_pedagogica`. |
| 3 | La Directora ingresa los datos y confirma el alta. |
| 4 | El sistema valida unicidad de `dni` y `username`, `valor_hora >= 0`, y crea los registros en `usuario` (si aplica), `personal_voluntario` (`pin_fichaje` en `bcrypt`, `activo = 1`) y `auxiliar_sala` (si `funcion_operativa = 'Auxiliar de Sala'`). |
| 5 | El sistema registra la operación en `log_auditoria` y confirma el alta. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** DNI o username duplicado, o `valor_hora < 0`:
    - 4.a.1. El sistema revierte la transacción e informa el error de validación.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Nuevo registro en `personal_voluntario` (y opcionalmente `usuario` y `auxiliar_sala`).
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: Si se crea usuario web, `debe_cambiar_password = 1`.

---

### CU-08: Modificar personal voluntario
- **Objetivo(s) asociado(s)**: OBJ-05
- **Requisito(s) de información asociado(s)**: RI-03, RI-01
- **Módulo**: MOD-F-02: Padrón de Personal Voluntario
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Actualiza los datos personales, función operativa, valor hora y datos de cuenta web sincronizados de un voluntario existente.
- **Precondición(es)**: Directora autenticada. El voluntario (`id_voluntario`) existe.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita editar un voluntario. |
| 2 | El sistema muestra los datos actuales de `personal_voluntario`, `auxiliar_sala` y `usuario`. |
| 3 | La Directora modifica los campos permitidos (`nombre`, `apellido`, `telefono_whatsapp`, `funcion_operativa`, `valor_hora`, `fecha_nacimiento`, `fecha_ingreso`, `especialidad_pedagogica`, `email`) y guarda. |
| 4 | El sistema valida restricciones de dominio (`valor_hora >= 0`, formato teléfono/email) y actualiza las tablas correspondientes dentro de una transacción. |
| 5 | El sistema registra los cambios en `log_auditoria` y muestra confirmación. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Datos inválidos:
    - 4.a.1. El sistema informa los errores de validación sin persistir cambios.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Registro actualizado en `personal_voluntario` (y `auxiliar_sala`/`usuario`).
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: El cambio de `valor_hora` no altera liquidaciones ya emitidas (congeladas en `liquidacion`).

---

### CU-09: Dar de baja personal voluntario (y reactivación)
- **Objetivo(s) asociado(s)**: OBJ-05
- **Requisito(s) de información asociado(s)**: RI-03, RI-01
- **Módulo**: MOD-F-02: Padrón de Personal Voluntario
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Realiza la baja lógica de un voluntario (`activo = 0`, `fecha_baja`) y permite su reactivación individual o en lote.
- **Precondición(es)**: Directora autenticada. El voluntario existe en `personal_voluntario`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita dar de baja (o reactivar) a uno o más voluntarios. |
| 2 | El sistema solicita confirmar la acción sobre el/los `id_voluntario` seleccionado(s). |
| 3 | La Directora confirma la baja lógica (o reactivación). |
| 4 | El sistema actualiza `personal_voluntario.activo = 0`, `fecha_baja = CURDATE()`, `estado = 'Inactivo'` (o `activo = 1`, `estado = 'Activo'` en reactivación) y desactiva/reactiva su `usuario.activo` vinculado. |
| 5 | El sistema registra la operación en `log_auditoria` y confirma el cambio de estado. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Voluntario ya en el estado destino:
    - 4.a.1. El sistema informa que no requiere cambios.
    - 4.a.2. Fin del caso de uso.
- **Salida**: Estado lógico actualizado en `personal_voluntario` y `usuario`.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Nunca se ejecuta borrado físico sobre `personal_voluntario` para preservar integridad histórica de jornadas y liquidaciones.

---

## Módulo MOD-F-03: Disponibilidad, Inasistencias y Custodia Ex-Ante

### CU-10: Registrar disponibilidad de auxiliar
- **Objetivo(s) asociado(s)**: OBJ-05
- **Requisito(s) de información asociado(s)**: RI-03
- **Módulo**: MOD-F-03: Disponibilidad, Inasistencias y Custodia Ex-Ante
- **Actor(es)**: Auxiliar de Sala (`Personal Pedagogico`)
- **Descripción**: Permite al auxiliar declarar sus días y turnos de disponibilidad semanal para cobertura de salas.
- **Precondición(es)**: Auxiliar autenticado con registro activo en `auxiliar_sala`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el Auxiliar solicita gestionar su disponibilidad. |
| 2 | El sistema recupera la grilla actual de `disponibilidad_auxiliar` (`dia_semana`: Lunes a Viernes, `turno`: `Manana`/`Tarde`, `disponible`). |
| 3 | El Auxiliar marca o desmarca sus bloques disponibles y envía el formulario. |
| 4 | El sistema valida la regla de preaviso (`parametro_sistema.disponibilidad_horas`) si aplica y actualiza/inserta en `disponibilidad_auxiliar` respetando `uk_auxiliar_dia_turno`. |
| 5 | El sistema registra el cambio en `log_auditoria` y confirma la actualización. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Violación de ventana de preaviso o dato inválido:
    - 4.a.1. El sistema informa la restricción vigente.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Registros actualizados en `disponibilidad_auxiliar`.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: La disponibilidad sirve de insumo para el tablero de asignaciones (CU-12).

---

### CU-11: Informar inasistencia de auxiliar
- **Objetivo(s) asociado(s)**: OBJ-05, OBJ-02
- **Requisito(s) de información asociado(s)**: RI-03, RI-09
- **Módulo**: MOD-F-03: Disponibilidad, Inasistencias y Custodia Ex-Ante
- **Actor(es)**: Auxiliar de Sala (emisión/anulación), Directora (revisión)
- **Descripción**: Permite al auxiliar notificar una inasistencia total o llegada tardía, generando alerta de cobertura si tenía sala asignada, y a la Directora revisar solicitudes de cancelación.
- **Precondición(es)**: Actor autenticado. El auxiliar posee registro en `auxiliar_sala`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el Auxiliar solicita informar una inasistencia o novedad. |
| 2 | El sistema solicita `fecha_ausencia`, `turno` (`Manana`/`Tarde`), `tipo_novedad` (`Inasistencia Total`/`Llegada Tardía`), `motivo` y `observacion`. |
| 3 | El Auxiliar ingresa los datos y envía el aviso. |
| 4 | El sistema inserta el registro en `aviso_inasistencia` (`estado = 'Vigente'`). Si existía una asignación activa en `asignacion_sala_turno` para esa fecha/turno, cambia `estado_cobertura = 'Requiere Suplente'` y crea una `alerta_sistema` de tipo `'Sala Descubierta'`. |
| 5 | El sistema registra en `log_auditoria` y confirma la recepción del aviso. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 3.a** El Auxiliar solicita anular un aviso vigente:
    - 3.a.1. El sistema marca `aviso_inasistencia.estado = 'Cancelación Pendiente de Revisión'` para que la Directora confirme (`'Cancelado Confirmado'`).
    - 3.a.2. Fin del caso de uso.
- **Salida**: Registro en `aviso_inasistencia` y eventual alerta `'Sala Descubierta'` en `alerta_sistema`.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: Evita salas sin custodia mediante actualización inmediata del estado de cobertura.

---

### CU-12: Asignar auxiliar a sala y turno
- **Objetivo(s) asociado(s)**: OBJ-02, OBJ-05
- **Requisito(s) de información asociado(s)**: RI-03
- **Módulo**: MOD-F-03: Disponibilidad, Inasistencias y Custodia Ex-Ante
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Asigna formalmente un auxiliar a un espacio formativo para una fecha y turno (o como asignación habitual), registrando historial versionado inmutable de custodia.
- **Precondición(es)**: Directora autenticada. El espacio (`espacio_formativo.activo = 1`) y el auxiliar existen.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora abre el tablero de asignaciones. |
| 2 | El sistema muestra espacios activos, disponibilidad de auxiliares, avisos vigentes y asignaciones actuales (`asignacion_sala_turno` y `asignacion_habitual_sala`). |
| 3 | La Directora selecciona `id_espacio`, `id_auxiliar`, `fecha_asignacion` y `turno` (o configura asignación habitual) y confirma. |
| 4 | El sistema crea o actualiza `asignacion_sala_turno` (`estado_cobertura = 'Activa'`, `asignado_por_directora`), inserta un snapshot JSON inmutable en `asignacion_custodia_version` y registra en `log_auditoria`. |
| 5 | El sistema actualiza el tablero confirmando la custodia activa. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Auxiliar inactivo o conflicto de datos:
    - 4.a.1. El sistema rechaza la asignación e informa el motivo.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Registro en `asignacion_sala_turno` y versión inmutable en `asignacion_custodia_version`.
- **Frecuencia**: Alta
- **Estabilidad**: Alta
- **Comentarios**: Precondición obligatoria (cadena de custodia ex-ante) para la toma de asistencia infantil (CU-30).

---

## Módulo MOD-F-04: Terminal de Fichaje y Jornadas

### CU-13: Registrar entrada de personal
- **Objetivo(s) asociado(s)**: OBJ-05
- **Requisito(s) de información asociado(s)**: RI-04
- **Módulo**: MOD-F-04: Terminal de Fichaje y Jornadas
- **Actor(es)**: Personal Voluntario (en terminal autorizada)
- **Descripción**: Registra el inicio de la jornada laboral de un voluntario en una terminal habilitada (`dispositivo_fichaje`) mediante DNI y verificación por PIN temporal.
- **Precondición(es)**: Terminal autorizada con cookie/token vigente en `dispositivo_fichaje` (`revocado_en IS NULL` y `vence_en > NOW()`). Voluntario activo sin jornada `'Abierta'` en curso.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el voluntario se presenta en la terminal de fichaje. |
| 2 | El sistema solicita su `dni`. |
| 3 | El voluntario ingresa su `dni` y solicita código temporal (o confirma con PIN). |
| 4 | El sistema genera un OTP temporal (`fichaje_verificacion_token`) con vigencia `fichaje_codigo_vigencia_minutos`, lo envía al correo del voluntario y solicita el código de verificación. |
| 5 | El voluntario ingresa el código recibido. |
| 6 | El sistema valida el token en `fichaje_verificacion_token` (`used_at IS NULL`, no expirado, `attempts` dentro del límite), marca `used_at`, inserta una nueva fila en `jornada` (`estado_jornada = 'Abierta'`, `hora_entrada = CURTIME()`, `fecha = CURDATE()`) y registra en `log_auditoria`. |
| 7 | El sistema muestra confirmación visual de entrada y reinicia la pantalla tras 3 segundos. |
| 8 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 6.a** Código incorrecto, expirado o jornada ya abierta:
    - 6.a.1. El sistema incrementa `attempts` o informa el bloqueo correspondiente.
    - 6.a.2. Vuelve al paso 2.
- **Salida**: Nueva fila en `jornada` con `estado_jornada = 'Abierta'`.
- **Frecuencia**: Alta
- **Estabilidad**: Alta
- **Comentarios**: También admite confirmación móvil en `/fichaje/confirmar-celular` vinculada al `magic_token_hash`.

---

### CU-14: Registrar salida de personal
- **Objetivo(s) asociado(s)**: OBJ-05
- **Requisito(s) de información asociado(s)**: RI-04
- **Módulo**: MOD-F-04: Terminal de Fichaje y Jornadas
- **Actor(es)**: Personal Voluntario (en terminal autorizada)
- **Descripción**: Registra la finalización de la jornada laboral abierta del voluntario, calculando las horas trabajadas.
- **Precondición(es)**: Terminal autorizada vigente. El voluntario posee una fila en `jornada` con `estado_jornada = 'Abierta'` para la fecha actual.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el voluntario solicita registrar su salida en la terminal. |
| 2 | El sistema solicita `dni` y verificación por código temporal / PIN. |
| 3 | El voluntario completa la verificación. |
| 4 | El sistema valida el token/PIN, localiza la `jornada` abierta, registra `hora_salida = CURTIME()`, calcula `horas_trabajadas`, cambia `estado_jornada = 'Cerrada'` y audita en `log_auditoria`. |
| 5 | El sistema muestra el resumen de horas trabajadas y reinicia la terminal tras 3 segundos. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** No existe jornada abierta:
    - 4.a.1. El sistema informa que debe registrar primero su entrada o regularizar con Dirección.
    - 4.a.2. Fin del caso de uso.
- **Salida**: Fila en `jornada` actualizada a `estado_jornada = 'Cerrada'` con `hora_salida` y `horas_trabajadas`.
- **Frecuencia**: Alta
- **Estabilidad**: Alta
- **Comentarios**: Las jornadas cerradas quedan habilitadas para liquidación (CU-16).

---

### CU-15: Resolver jornada laboral inconclusa
- **Objetivo(s) asociado(s)**: OBJ-05, OBJ-02
- **Requisito(s) de información asociado(s)**: RI-04, RI-01
- **Módulo**: MOD-F-04: Terminal de Fichaje y Jornadas
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Permite a la Directora regularizar o anular jornadas que quedaron en estado `'Inconclusa'` tras el cierre nocturno automático.
- **Precondición(es)**: Directora autenticada. Existen registros en `jornada` con `estado_jornada = 'Inconclusa'`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora accede al listado de jornadas inconclusas. |
| 2 | El sistema lista las jornadas pendientes (`id_jornada`, voluntario, `fecha`, `hora_entrada`). |
| 3 | La Directora selecciona una jornada, indica resolución (`Regularizada` con `hora_salida`, o `Anulada`) e ingresa `justificacion_directora`. |
| 4 | El sistema valida que `hora_salida > hora_entrada` (si se regulariza), recalcula `horas_trabajadas`, actualiza `estado_jornada` y `justificacion_directora`, marca como leída la `alerta_sistema` asociada (`id_jornada`) y registra en `log_auditoria`. |
| 5 | El sistema confirma la regularización. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Justificación vacía o `hora_salida <= hora_entrada`:
    - 4.a.1. El sistema rechaza la regularización e informa el error.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: `jornada` actualizada a `'Regularizada'` o `'Anulada'` y alerta resuelta.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Mientras exista una jornada inconclusa en el período, el trigger `trg_validar_y_congelar_liquidacion` bloquea la liquidación (CU-16).

---

### CU-40: Cerrar entradas de personal sin salida
- **Objetivo(s) asociado(s)**: OBJ-05, OBJ-09
- **Requisito(s) de información asociado(s)**: RI-04, RI-09
- **Módulo**: MOD-F-04: Terminal de Fichaje y Jornadas
- **Actor(es)**: Sistema / Cron (`bin/cron.php`)
- **Descripción**: Proceso automático nocturno que detecta jornadas abiertas de fechas pasadas (o al cierre del día), las marca como `'Inconclusa'` y genera la alerta correspondiente.
- **Precondición(es)**: Ejecución programada de `CronAutomations`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia al ejecutarse el job automático de cierre nocturno. |
| 2 | El sistema consulta `jornada` buscando registros con `estado_jornada = 'Abierta'` y `fecha < CURDATE()` (o corte nocturno). |
| 3 | Para cada jornada detectada, el sistema actualiza `estado_jornada = 'Inconclusa'` e inserta una `alerta_sistema` (`tipo_alerta = 'Jornada Inconclusa'`, `prioridad = 'Media'`, `id_jornada`). |
| 4 | El sistema registra el resumen de ejecución en `log_auditoria`. |
| 5 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 2.a** No existen jornadas abiertas pendientes:
    - 2.a.1. El proceso finaliza sin modificaciones.
    - 2.a.2. Fin del caso de uso.
- **Salida**: Jornadas pasadas en estado `'Inconclusa'` y alertas creadas en `alerta_sistema`.
- **Frecuencia**: Alta (diaria)
- **Estabilidad**: Alta
- **Comentarios**: Garantiza la integridad de `liquidacion` mediante `uk_alerta_jornada`.

---

## Módulo MOD-F-05: Liquidación Semanal y Recibo PDF

### CU-16: Liquidar honorarios semanales
- **Objetivo(s) asociado(s)**: OBJ-05, OBJ-02
- **Requisito(s) de información asociado(s)**: RI-04
- **Módulo**: MOD-F-05: Liquidación Semanal y Recibo PDF
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Calcula y emite la liquidación de honorarios de un voluntario para un período (`fecha_desde` a `fecha_hasta`), congelando la tarifa horaria vigente y las jornadas incluidas.
- **Precondición(es)**: Directora autenticada. El voluntario no posee jornadas `'Inconclusa'` ni jornadas ya liquidadas en el período.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora accede al módulo de liquidación. |
| 2 | El sistema solicita `id_voluntario`, `fecha_desde`, `fecha_hasta` y opcionalmente `ajuste_monto` y `ajuste_concepto`. |
| 3 | La Directora selecciona los parámetros y confirma la emisión. |
| 4 | El sistema verifica ausencia de jornadas `'Inconclusa'` y suma `horas_trabajadas` de las jornadas `'Cerrada'`/`'Regularizada'` no liquidadas aún. |
| 5 | El sistema inserta en `liquidacion` (donde el trigger `trg_validar_y_congelar_liquidacion` congela `tarifa_hora_congelada` y calcula `monto_total`), inserta los snapshots inmutables en `liquidacion_jornada` y registra en `log_auditoria`. |
| 6 | El sistema muestra la liquidación emitida y habilita la descarga del recibo PDF (CU-17). |
| 7 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Existen jornadas inconclusas o ya liquidadas (`uq_liquidacion_jornada`):
    - 4.a.1. El sistema aborta la transacción e informa el bloqueo (HTTP 409/422).
    - 4.a.2. Fin del caso de uso.
- **Salida**: Registro en `liquidacion` y filas inmutables en `liquidacion_jornada`.
- **Frecuencia**: Media (semanal)
- **Estabilidad**: Alta
- **Comentarios**: Los triggers `liquidacion_jornada_no_update` y `liquidacion_jornada_no_delete` impiden alterar las jornadas liquidadas.

---

### CU-17: Generar recibo de liquidación
- **Objetivo(s) asociado(s)**: OBJ-05
- **Requisito(s) de información asociado(s)**: RI-04
- **Módulo**: MOD-F-05: Liquidación Semanal y Recibo PDF
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Genera y descarga el comprobante no fiscal en formato PDF A4 correspondiente a una liquidación emitida.
- **Precondición(es)**: Directora autenticada. Existe el registro `id_liquidacion` en `liquidacion` y su detalle en `liquidacion_jornada`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita el recibo PDF de una liquidación (`id_liquidacion`). |
| 2 | El sistema consulta `liquidacion`, `personal_voluntario` y el detalle snapshot en `liquidacion_jornada`. |
| 3 | El sistema renderiza la plantilla HTML del comprobante no fiscal A4 mediante `PdfService` (Dompdf), guarda/actualiza `ruta_recibo_pdf` si corresponde y registra en `log_auditoria`. |
| 4 | El sistema entrega el archivo PDF al navegador. |
| 5 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 2.a** Liquidación inexistente:
    - 2.a.1. El sistema retorna error HTTP 404.
    - 2.a.2. Fin del caso de uso.
- **Salida**: Archivo PDF A4 descargable con el detalle congelado de horas, tarifa, ajuste y monto total.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: El recibo refleja exclusivamente los datos congelados al momento de liquidar.


---

## Módulo MOD-F-06: Tutores 1:N, Infantes y Espacios Formativos

### CU-18: Buscar infante
- **Objetivo(s) asociado(s)**: OBJ-06
- **Requisito(s) de información asociado(s)**: RI-05
- **Módulo**: MOD-F-06: Tutores 1:N, Infantes y Espacios Formativos
- **Actor(es)**: Directora, Auxiliar de Sala
- **Descripción**: Permite buscar, filtrar y ordenar el padrón de infantes, así como descargar su ficha o plantilla de alta en PDF.
- **Precondición(es)**: Usuario autenticado (`SuperAdmin` o `Personal Pedagogico`).
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el actor accede al buscador de infantes. |
| 2 | El sistema solicita criterios opcionales (`dni`, `nombre`, `apellido`, `estado_expediente`, `id_espacio`, ordenamiento por DNI/Nombre). |
| 3 | El actor ingresa los filtros. |
| 4 | El sistema consulta `infante` unido a `tutor_responsable` y `matricula` vigente. |
| 5 | El sistema lista los infantes coincidentes con acceso a su legajo (CU-28) o exportación PDF. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Sin coincidencias:
    - 4.a.1. El sistema informa que no se encontraron infantes.
    - 4.a.2. Fin del caso de uso.
- **Salida**: Listado de infantes o PDF de ficha/plantilla.
- **Frecuencia**: Alta
- **Estabilidad**: Alta
- **Comentarios**: El Auxiliar de Sala solo visualiza datos operativos y nunca diagnósticos clínicos reservados.

---

### CU-19: Registrar tutor responsable
- **Objetivo(s) asociado(s)**: OBJ-06
- **Requisito(s) de información asociado(s)**: RI-05
- **Módulo**: MOD-F-06: Tutores 1:N, Infantes y Espacios Formativos
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Da de alta un tutor responsable en `tutor_responsable` para vincularlo a uno o más infantes (relación 1:N).
- **Precondición(es)**: Directora autenticada. El `dni` del tutor no debe existir en `tutor_responsable`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita registrar un tutor. |
| 2 | El sistema solicita `dni`, `nombre`, `apellido`, `parentesco`, `telefono_whatsapp`, `domicilio_barrio`, `domicilio`, `email` y `observaciones`. |
| 3 | La Directora completa los datos y guarda. |
| 4 | El sistema valida formato de `dni`, teléfono WhatsApp y unicidad de `dni`, inserta en `tutor_responsable` y registra en `log_auditoria`. |
| 5 | El sistema confirma el alta del tutor. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** DNI duplicado o teléfono inválido:
    - 4.a.1. El sistema informa el error sin persistir.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Nuevo registro en `tutor_responsable`.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: Permite asociar múltiples infantes a un mismo `id_tutor` sin duplicar domicilio.

---

### CU-20: Modificar tutor responsable
- **Objetivo(s) asociado(s)**: OBJ-06
- **Requisito(s) de información asociado(s)**: RI-05
- **Módulo**: MOD-F-06: Tutores 1:N, Infantes y Espacios Formativos
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Actualiza los datos de contacto, domicilio y observaciones de un tutor responsable existente.
- **Precondición(es)**: Directora autenticada. El tutor (`id_tutor`) existe en `tutor_responsable`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita editar un tutor. |
| 2 | El sistema muestra los datos actuales del registro en `tutor_responsable`. |
| 3 | La Directora modifica los campos y confirma. |
| 4 | El sistema valida los campos (incluyendo teléfono WhatsApp y `email`), actualiza `tutor_responsable` y registra en `log_auditoria`. |
| 5 | El sistema confirma la actualización. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Datos inválidos o DNI duplicado:
    - 4.a.1. El sistema rechaza la modificación e informa el detalle.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Registro actualizado en `tutor_responsable`.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Los cambios se reflejan automáticamente en todos los infantes vinculados (1:N).

---

### CU-21: Registrar sala o taller
- **Objetivo(s) asociado(s)**: OBJ-06
- **Requisito(s) de información asociado(s)**: RI-05
- **Módulo**: MOD-F-06: Tutores 1:N, Infantes y Espacios Formativos
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Crea o configura un espacio formativo (`Salita Maternal`, `Taller Apoyo Escolar`, `Taller Comunitario`) con su turno, cupo máximo, ratio de auxiliares y horarios.
- **Precondición(es)**: Directora autenticada.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora accede a la gestión de salas y talleres. |
| 2 | El sistema solicita `nombre_espacio`, `descripcion`, `tipo_espacio`, `turno`, `dias_semana`, `horario_inicio`, `horario_fin`, `duracion_horas`, `cupo_maximo` y `ratio_recomendado_auxiliar`. |
| 3 | La Directora ingresa los datos y guarda. |
| 4 | El sistema valida `cupo_maximo > 0`, inicializa `cupo_disponible = cupo_maximo` (`chk_cupo_coherente`), inserta en `espacio_formativo` y registra en `log_auditoria`. |
| 5 | El sistema lista el nuevo espacio formativo disponible. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Cupo inválido o horario incoherente:
    - 4.a.1. El sistema informa el error de validación.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Nuevo registro en `espacio_formativo`.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: El motor garantiza `0 <= cupo_disponible <= cupo_maximo`.

---

## Módulo MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia

### CU-22: Inscribir aspirante en lista de espera
- **Objetivo(s) asociado(s)**: OBJ-06
- **Requisito(s) de información asociado(s)**: RI-05
- **Módulo**: MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia
- **Actor(es)**: Directora, Auxiliar de Sala
- **Descripción**: Registra a un infante aspirante en la cola FIFO de un espacio formativo solicitado.
- **Precondición(es)**: Actor autenticado. El infante y el espacio formativo existen.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el actor solicita inscribir un aspirante en lista de espera. |
| 2 | El sistema solicita `id_infante` (o alta rápida de aspirante) e `id_espacio_solicitado`. |
| 3 | El actor selecciona los datos y confirma. |
| 4 | El sistema inserta en `lista_espera` con `estado_espera = 'En Cola FIFO'` y `fecha_hora_inscripcion = CURRENT_TIMESTAMP`, y registra en `log_auditoria`. |
| 5 | El sistema confirma la posición en cola FIFO. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** El infante ya tiene matrícula vigente o solicitud activa en ese espacio:
    - 4.a.1. El sistema informa la duplicidad e impide el encolado redundante.
    - 4.a.2. Fin del caso de uso.
- **Salida**: Registro en `lista_espera` en estado `'En Cola FIFO'`.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: El orden de atención respeta estrictamente `fecha_hora_inscripcion` ASC.

---

### CU-23: Confirmar vacante asignada
- **Objetivo(s) asociado(s)**: OBJ-06
- **Requisito(s) de información asociado(s)**: RI-05
- **Módulo**: MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia
- **Actor(es)**: Directora, Auxiliar de Sala, Tutor Responsable (vía token)
- **Descripción**: Permite confirmar o rechazar una vacante notificada desde la lista de espera FIFO antes de su vencimiento (`vacante_horas`).
- **Precondición(es)**: Existe un registro en `lista_espera` con `estado_espera = 'Vacante Notificada'` y `fecha_hora_vencimiento > NOW()`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el actor (o el Tutor vía `token_confirmacion_tutor`) responde a una vacante notificada. |
| 2 | El sistema verifica la vigencia del token/registro y muestra los datos de la vacante (`espacio_formativo`, `infante`, `fecha_hora_vencimiento`). |
| 3 | El actor selecciona confirmar (o rechazar) la vacante. |
| 4 | El sistema actualiza `lista_espera.estado_espera = 'Confirmada'` (o `'Rechazada'`, liberando la vacante al siguiente en cola FIFO) y registra en `log_auditoria`. |
| 5 | El sistema muestra el resultado de la confirmación. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 2.a** Token inválido o plazo `fecha_hora_vencimiento` expirado:
    - 2.a.1. El sistema informa que la oferta expiró.
    - 2.a.2. Fin del caso de uso.
- **Salida**: Estado actualizado en `lista_espera`.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: Al confirmar, el infante queda listo para matricularse (CU-24).

---

### CU-24: Matricular infante en sala
- **Objetivo(s) asociado(s)**: OBJ-06
- **Requisito(s) de información asociado(s)**: RI-05
- **Módulo**: MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Formaliza la matrícula de un infante en un espacio formativo, decrementando el cupo disponible.
- **Precondición(es)**: Directora autenticada. El espacio posee `cupo_disponible > 0` y el infante no posee otra matrícula `'Vigente'` en el mismo espacio/ciclo.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita matricular un infante. |
| 2 | El sistema solicita `id_infante`, `id_espacio`, `ciclo_lectivo` y `fecha_alta`. |
| 3 | La Directora selecciona los datos y confirma. |
| 4 | El sistema ejecuta una transacción: inserta en `matricula` (`estado_matricula = 'Vigente'`), actualiza `infante.estado_expediente = 'Activo'`, decrementa `espacio_formativo.cupo_disponible` y registra en `log_auditoria`. |
| 5 | El sistema confirma la matriculación. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Sin cupo disponible (`cupo_disponible = 0`):
    - 4.a.1. El sistema revierte la transacción y sugiere inscribir en lista de espera (CU-22).
    - 4.a.2. Fin del caso de uso.
- **Salida**: Registro `'Vigente'` en `matricula` y decremento en `espacio_formativo.cupo_disponible`.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: El constraint `chk_cupo_coherente` protege contra sobrecupo en motor.

---

### CU-25: Modificar datos de infante
- **Objetivo(s) asociado(s)**: OBJ-06
- **Requisito(s) de información asociado(s)**: RI-05
- **Módulo**: MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Actualiza los datos filiatorios, escolares y de autorizados de retiro de un infante.
- **Precondición(es)**: Directora autenticada. El infante (`id_infante`) existe.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita editar un infante. |
| 2 | El sistema muestra los datos actuales (`dni`, `nombre`, `apellido`, `fecha_nacimiento`, `id_tutor`, `escuela_contra_turno`, `autorizados_retiro`). |
| 3 | La Directora modifica los campos necesarios y guarda. |
| 4 | El sistema valida unicidad de `dni` y fecha de nacimiento válida, actualiza `infante` y registra en `log_auditoria`. |
| 5 | El sistema confirma la actualización. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** DNI duplicado o fecha futura:
    - 4.a.1. El sistema informa el error de validación.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Registro actualizado en `infante`.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: Preserva intactos el historial clínico y de asistencia.

---

### CU-26: Dar de baja infante
- **Objetivo(s) asociado(s)**: OBJ-06, OBJ-02
- **Requisito(s) de información asociado(s)**: RI-05
- **Módulo**: MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia
- **Actor(es)**: Directora, Auxiliar de Sala
- **Descripción**: Registra la baja lógica de un infante y su matrícula vigente con motivo obligatorio, liberando el cupo en el espacio formativo.
- **Precondición(es)**: Actor autenticado. El infante se encuentra `'Activo'`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el actor solicita dar de baja a un infante. |
| 2 | El sistema solicita confirmar `id_infante` e ingresar `motivo_baja`. |
| 3 | El actor ingresa el motivo y confirma. |
| 4 | El sistema actualiza `infante.estado_expediente = 'Baja Logica'`, `fecha_baja = CURDATE()`, `motivo_baja`, marca `matricula.estado_matricula = 'Inactiva'` con `motivo_baja`, incrementa `espacio_formativo.cupo_disponible` y audita en `log_auditoria`. |
| 5 | El sistema confirma el archivo lógico del expediente. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Motivo vacío:
    - 4.a.1. El sistema exige ingresar el motivo de baja.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Expediente en `'Baja Logica'` y cupo liberado en `espacio_formativo`.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: El trigger `trg_impedir_delete_infante` prohíbe el borrado físico (Ley N.º 26.529).

---

### CU-27: Trasladar infantes de sala o turno en lote
- **Objetivo(s) asociado(s)**: OBJ-06
- **Requisito(s) de información asociado(s)**: RI-05
- **Módulo**: MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia
- **Actor(es)**: Directora, Auxiliar de Sala
- **Descripción**: Permite trasladar múltiples infantes matriculados desde un espacio origen hacia un espacio destino en una sola operación atómica.
- **Precondición(es)**: Actor autenticado. El espacio destino posee `cupo_disponible >= cantidad_seleccionada`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el actor accede a la gestión en lote de infantes. |
| 2 | El sistema solicita seleccionar los `id_matricula` / `id_infante` y el `id_espacio` destino. |
| 3 | El actor selecciona el lote y confirma el traslado. |
| 4 | El sistema verifica cupo suficiente en destino, actualiza las matrículas en transacción, ajusta `cupo_disponible` en origen (+) y destino (-), y registra en `log_auditoria`. |
| 5 | El sistema confirma el traslado del lote. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Cupo insuficiente en destino:
    - 4.a.1. El sistema revierte toda la transacción e informa el faltante de cupos.
    - 4.a.2. Fin del caso de uso.
- **Salida**: Matrículas reasignadas y cupos actualizados atómicamente.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Mantiene consistencia estricta entre `matricula` y `espacio_formativo`.

---

### CU-28: Consultar legajo de infante
- **Objetivo(s) asociado(s)**: OBJ-06, OBJ-08
- **Requisito(s) de información asociado(s)**: RI-05, RI-07
- **Módulo**: MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia
- **Actor(es)**: Directora, Auxiliar de Sala
- **Descripción**: Muestra el legajo integral del infante (datos personales, tutor, matrícula, observaciones pedagógicas y proyección clínica según rol).
- **Precondición(es)**: Actor autenticado. El infante (`id_infante`) existe.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el actor solicita abrir el legajo de un infante. |
| 2 | El sistema recupera datos de `infante`, `tutor_responsable`, `matricula`, `observacion_pedagogica` y resumen clínico. |
| 3 | El sistema filtra la información clínica según rol: la Directora accede al detalle completo; el Auxiliar visualiza solo alertas preventivas operativas. |
| 4 | El sistema presenta el legajo integral. |
| 5 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 2.a** Infante inexistente:
    - 2.a.1. El sistema retorna error HTTP 404.
    - 2.a.2. Fin del caso de uso.
- **Salida**: Vista consolidada del legajo respetando secreto profesional (Ley N.º 25.326).
- **Frecuencia**: Alta
- **Estabilidad**: Alta
- **Comentarios**: Proyección clínica diferenciada por rol.

---

### CU-29: Consultar responsable a cargo de infante
- **Objetivo(s) asociado(s)**: OBJ-02, OBJ-06
- **Requisito(s) de información asociado(s)**: RI-03, RI-06
- **Módulo**: MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Permite consultar la trazabilidad histórica de qué auxiliar tuvo a cargo la custodia de un infante en una fecha y turno determinados.
- **Precondición(es)**: Directora autenticada.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora consulta la custodia histórica de un infante. |
| 2 | El sistema solicita `id_infante` y rango de fechas opcional. |
| 3 | La Directora ejecuta la consulta. |
| 4 | El sistema cruza `asistencia_infante`, `asistencia_evento`, `asignacion_sala_turno` y `asignacion_custodia_version` para reconstruir la cadena de custodia. |
| 5 | El sistema exhibe la cronología de responsables a cargo y eventos asociados. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Sin eventos registrados en el período:
    - 4.a.1. El sistema informa que no hay registros de custodia para los criterios indicados.
    - 4.a.2. Fin del caso de uso.
- **Salida**: Reporte cronológico de custodia ex-ante.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Apoya auditorías legales y de responsabilidad civil.

---

### CU-30: Tomar asistencia de infantes (y retiros anticipados)
- **Objetivo(s) asociado(s)**: OBJ-02, OBJ-07
- **Requisito(s) de información asociado(s)**: RI-06, RI-03
- **Módulo**: MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia
- **Actor(es)**: Auxiliar de Sala, Directora
- **Descripción**: Registra el presentismo diario (`Presente`, `Ausente`, `Justificado`) de los infantes matriculados en una sala con custodia activa, y permite registrar o anular retiros anticipados.
- **Precondición(es)**: Actor autenticado. Existe una asignación activa en `asignacion_sala_turno` para la sala, fecha y turno (cadena de custodia ex-ante).
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el actor accede a la toma de asistencia de su sala/turno. |
| 2 | El sistema verifica custodia activa en `asignacion_sala_turno` y lista los infantes con `matricula.estado_matricula = 'Vigente'`. |
| 3 | El actor marca `estado_presentismo` por cada infante (o registra un retiro anticipado) y envía. |
| 4 | El sistema inserta/actualiza `asistencia_infante` (`id_asignacion_custodia`, `fecha`, `hora_registro`), inserta el evento inmutable en `asistencia_evento` (o `retiro_infante` / `retiro_evento` para retiros) y registra en `log_auditoria`. |
| 5 | El sistema confirma la carga de asistencia. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 2.a** Sala sin auxiliar asignado en `asignacion_sala_turno`:
    - 2.a.1. El sistema bloquea la toma de asistencia exigiendo asignación previa (CU-12).
    - 2.a.2. Fin del caso de uso.
- **Salida**: Registros en `asistencia_infante` y eventos inmutables en `asistencia_evento` / `retiro_infante` / `retiro_evento`.
- **Frecuencia**: Alta (diaria)
- **Estabilidad**: Alta
- **Comentarios**: Los triggers `asistencia_evento_no_update`/`no_delete` y `retiro_evento_no_update`/`no_delete` garantizan inmutabilidad.

---

### CU-41: Vencer vacante no confirmada
- **Objetivo(s) asociado(s)**: OBJ-06, OBJ-09
- **Requisito(s) de información asociado(s)**: RI-05, RI-02
- **Módulo**: MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia
- **Actor(es)**: Sistema / Cron (`bin/cron.php`)
- **Descripción**: Proceso automático que expira ofertas de vacante en `lista_espera` cuyo plazo (`vacante_horas`) haya vencido y promueve al siguiente aspirante FIFO.
- **Precondición(es)**: Ejecución programada de `CronAutomations`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia al ejecutarse el job automático de vacantes. |
| 2 | El sistema busca filas en `lista_espera` con `estado_espera = 'Vacante Notificada'` y `fecha_hora_vencimiento <= NOW()`. |
| 3 | El sistema cambia su estado a `'Expirada'`, notifica al siguiente aspirante `'En Cola FIFO'` del mismo espacio asignando nuevo `fecha_hora_vencimiento` (`NOW() + vacante_horas`) y crea `alerta_sistema` (`'Vacante FIFO Expirada'`). |
| 4 | El sistema registra en `log_auditoria`. |
| 5 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 2.a** Sin vacantes vencidas:
    - 2.a.1. Finaliza sin cambios.
    - 2.a.2. Fin del caso de uso.
- **Salida**: Vacantes expiradas y siguientes aspirantes promovidos en `lista_espera`.
- **Frecuencia**: Alta
- **Estabilidad**: Alta
- **Comentarios**: El plazo `vacante_horas` se lee dinámicamente de `parametro_sistema`.

---

### CU-46: Dar de baja infantes en lote
- **Objetivo(s) asociado(s)**: OBJ-06
- **Requisito(s) de información asociado(s)**: RI-05
- **Módulo**: MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia
- **Actor(es)**: Directora, Auxiliar de Sala
- **Descripción**: Permite dar de baja lógica simultáneamente a un conjunto de infantes/matrículas seleccionados con un motivo común.
- **Precondición(es)**: Actor autenticado. Infantes con matrícula vigente.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia desde la pantalla de gestión en lote. |
| 2 | El actor selecciona los infantes, elige la acción de baja en lote e ingresa `motivo_baja`. |
| 3 | El sistema ejecuta en transacción la baja lógica de cada `matricula` e `infante`, incrementa `espacio_formativo.cupo_disponible` y registra en `log_auditoria`. |
| 4 | El sistema informa la cantidad de bajas procesadas. |
| 5 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 3.a** Selección vacía o sin motivo:
    - 3.a.1. El sistema rechaza la operación sin modificar registros.
    - 3.a.2. Fin del caso de uso.
- **Salida**: Bajas lógicas aplicadas en lote y cupos liberados.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Útil al cierre de ciclo lectivo.

---

### CU-47: Reactivar matrículas en lote
- **Objetivo(s) asociado(s)**: OBJ-06
- **Requisito(s) de información asociado(s)**: RI-05
- **Módulo**: MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia
- **Actor(es)**: Directora, Auxiliar de Sala
- **Descripción**: Reactiva en lote matrículas inactivas/suspendidas hacia un espacio formativo con cupo disponible.
- **Precondición(es)**: Actor autenticado. El espacio destino cuenta con `cupo_disponible >= cantidad`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el actor selecciona infantes dados de baja para reactivación en lote. |
| 2 | El sistema solicita el `id_espacio` destino y `ciclo_lectivo`. |
| 3 | El actor confirma la reactivación. |
| 4 | El sistema valida cupos, reactiva `infante.estado_expediente = 'Activo'` y `matricula.estado_matricula = 'Vigente'`, decrementa `cupo_disponible` y audita en `log_auditoria`. |
| 5 | El sistema confirma la reactivación masiva. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Cupo insuficiente en el espacio destino:
    - 4.a.1. El sistema aborta la transacción e informa el límite de cupo.
    - 4.a.2. Fin del caso de uso.
- **Salida**: Matrículas reactivadas y cupos actualizados.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Respeta `chk_cupo_coherente`.

---

### CU-55: Registrar observaciones pedagógicas de infante
- **Objetivo(s) asociado(s)**: OBJ-06, OBJ-02
- **Requisito(s) de información asociado(s)**: RI-05
- **Módulo**: MOD-F-07: Lista de Espera FIFO, Matrículas, Lotes y Asistencia
- **Actor(es)**: Directora, Auxiliar de Sala
- **Descripción**: Agrega una observación pedagógica cronológica (append-only) al historial del infante.
- **Precondición(es)**: Actor autenticado. El infante existe.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando el actor accede al módulo de observaciones de un infante. |
| 2 | El sistema muestra el historial previo de `observacion_pedagogica` y solicita el texto de la nueva observación. |
| 3 | El actor redacta `observacion` y envía. |
| 4 | El sistema inserta en `observacion_pedagogica` (`id_infante`, `id_usuario`, `observacion`, `fecha_hora`) y registra en `log_auditoria`. |
| 5 | El sistema actualiza el historial en pantalla. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Texto vacío:
    - 4.a.1. El sistema solicita ingresar contenido válido.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Nueva fila append-only en `observacion_pedagogica`.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: Las observaciones registradas no se sobrescriben para conservar la evolución pedagógica.

---

## Módulo MOD-F-08: Expediente Clínico 3FN (Ley N.º 25.326)

### CU-31: Registrar datos básicos de ficha médica
- **Objetivo(s) asociado(s)**: OBJ-08
- **Requisito(s) de información asociado(s)**: RI-07
- **Módulo**: MOD-F-08: Expediente Clínico 3FN (Ley N.º 25.326)
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Crea o actualiza los datos clínicos basales de un infante en `ficha_medica` (relación 1:1 con `infante`).
- **Precondición(es)**: Directora autenticada. El infante existe.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora accede a la ficha médica de un infante. |
| 2 | El sistema solicita `grupo_sanguineo`, `factor_rh`, `peso_kg`, `talla_cm`, `derivacion_caps23`, `seguimiento_escuela45`, `obs_psicopedagogica_confidencial` y `ultima_actualizacion`. |
| 3 | La Directora ingresa o actualiza los datos y guarda. |
| 4 | El sistema valida los tipos numéricos y enums, inserta/actualiza `ficha_medica` (respetando `UNIQUE(id_infante)`) y registra en `log_auditoria`. |
| 5 | El sistema confirma el guardado de la ficha basal. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Valores inválidos (`peso_kg <= 0`, `talla_cm <= 0`):
    - 4.a.1. El sistema informa el error de validación.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Registro en `ficha_medica`.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: Campo `obs_psicopedagogica_confidencial` reservado exclusivamente a Dirección.

---

### CU-32: Registrar vacuna de infante
- **Objetivo(s) asociado(s)**: OBJ-08
- **Requisito(s) de información asociado(s)**: RI-07
- **Módulo**: MOD-F-08: Expediente Clínico 3FN (Ley N.º 25.326)
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Registra una dosis de vacuna (`Aplicada` o `Pendiente`) en `vacuna_infante`.
- **Precondición(es)**: Directora autenticada. Existe `ficha_medica` para el infante.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora agrega una vacuna al expediente clínico. |
| 2 | El sistema solicita `nombre_vacuna`, `dosis`, `estado_vacunacion` (`Aplicada`/`Pendiente`), `fecha_aplicacion`, `lote` y `centro_salud_efector`. |
| 3 | La Directora completa los datos y envía. |
| 4 | El sistema valida `chk_vacuna_estado_fecha` (`Aplicada` requiere `fecha_aplicacion`; `Pendiente` requiere `fecha_aplicacion IS NULL`) y unicidad `uk_ficha_vacuna_dosis`, inserta en `vacuna_infante` y genera alerta `'Dosis Pendiente'` si aplica. |
| 5 | El sistema registra en `log_auditoria` y actualiza la tabla de vacunas. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Dosis duplicada o inconsistencia estado/fecha:
    - 4.a.1. El sistema rechaza la inserción e informa la regla incumplida.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Registro en `vacuna_infante`.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: Mantiene trazabilidad por dosis según calendario nacional.

---

### CU-33: Registrar alergia alimentaria
- **Objetivo(s) asociado(s)**: OBJ-08, OBJ-07
- **Requisito(s) de información asociado(s)**: RI-07
- **Módulo**: MOD-F-08: Expediente Clínico 3FN (Ley N.º 25.326)
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Registra una alergia alimentaria o médica en `alergia_infante` con su menú sustituto obligatorio.
- **Precondición(es)**: Directora autenticada. Existe `ficha_medica` para el infante.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora registra una alergia en la ficha médica. |
| 2 | El sistema solicita `alergeno`, `severidad` (`Leve`, `Moderada`, `Severa Anafilaxia`, `Severa`), `menu_sustituto_indicado`, `protocolo_emergencia` y `activa`. |
| 3 | La Directora ingresa los datos y guarda. |
| 4 | El sistema valida `chk_menu_sustituto_obligatorio` (no vacío), inserta en `alergia_infante` y registra en `log_auditoria`. |
| 5 | El sistema confirma el registro e impacta automáticamente en las alertas alimentarias de comedor (CU-36/CU-52). |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Menú sustituto vacío:
    - 4.a.1. El sistema exige indicar el menú sustituto obligatorio.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Registro en `alergia_infante`.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Alimenta `/salud-preventiva` y `/comedor` sin exponer diagnósticos reservados.

---

### CU-34: Registrar apto físico
- **Objetivo(s) asociado(s)**: OBJ-08
- **Requisito(s) de información asociado(s)**: RI-07
- **Módulo**: MOD-F-08: Expediente Clínico 3FN (Ley N.º 25.326)
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Registra un certificado de apto físico médico con su fecha de emisión, vencimiento y profesional firmante.
- **Precondición(es)**: Directora autenticada. Existe `ficha_medica` para el infante.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora carga un apto físico. |
| 2 | El sistema solicita `profesional_firmante`, `matricula_profesional`, `fecha_emision`, `fecha_vencimiento`, `resultado` y `observaciones`. |
| 3 | La Directora ingresa los datos y guarda. |
| 4 | El sistema valida `fecha_vencimiento >= fecha_emision`, inserta en `apto_fisico`, resuelve alertas previas de apto vencido si corresponde y registra en `log_auditoria`. |
| 5 | El sistema confirma el registro (disponible también vía vista `certificado_apto_fisico`). |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Fecha de vencimiento anterior a la de emisión:
    - 4.a.1. El sistema informa el error de fechas.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Registro en `apto_fisico`.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: Monitoreado automáticamente por CU-50.

---

### CU-35: Registrar estudio de cardiograma
- **Objetivo(s) asociado(s)**: OBJ-08
- **Requisito(s) de información asociado(s)**: RI-07
- **Módulo**: MOD-F-08: Expediente Clínico 3FN (Ley N.º 25.326)
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Registra el resultado de un estudio cardiológico infantil en `estudio_cardiograma`.
- **Precondición(es)**: Directora autenticada. Existe `ficha_medica` para el infante.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora registra un estudio cardiológico. |
| 2 | El sistema solicita `fecha_estudio`, `cardiologo_firmante`, `matricula_profesional`, `resultado_diagnostico` (`Normal`, `Requiere Seguimiento`, `Patologia Detectada`) e `indicaciones_cuidado`. |
| 3 | La Directora completa el formulario y guarda. |
| 4 | El sistema valida `chk_indicaciones_cardiologicas_obligatorias` (si `resultado_diagnostico != 'Normal'`, `indicaciones_cuidado` es obligatorio), inserta en `estudio_cardiograma` y registra en `log_auditoria`. |
| 5 | El sistema confirma el registro. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Diagnóstico no normal sin indicaciones de cuidado:
    - 4.a.1. El sistema rechaza el registro e indica que las indicaciones son obligatorias.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Registro en `estudio_cardiograma`.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Información estrictamente confidencial de Dirección.

---

### CU-50: Emitir alerta por vencimiento de apto físico
- **Objetivo(s) asociado(s)**: OBJ-08, OBJ-09
- **Requisito(s) de información asociado(s)**: RI-07, RI-09
- **Módulo**: MOD-F-08: Expediente Clínico 3FN (Ley N.º 25.326)
- **Actor(es)**: Sistema / Cron (`bin/cron.php`), Directora
- **Descripción**: Detecta infantes activos cuyo último apto físico está vencido (o ausente) y genera una alerta preventiva única por infante.
- **Precondición(es)**: Ejecución de `CronAutomations` o control manual desde `/alertas/aptos-vencidos`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia al ejecutarse el control de aptos físicos vencidos. |
| 2 | El sistema evalúa `infante` activos y la fecha máxima de `apto_fisico.fecha_vencimiento`. |
| 3 | Para cada infante con apto vencido sin alerta pendiente (`uk_alerta_apto_pendiente`), inserta en `alerta_sistema` (`tipo_alerta = 'Apto Fisico Vencido'`, `prioridad = 'Critica'`, `id_infante_apto`, `enlace_whatsapp_uri`). |
| 4 | El sistema registra en `log_auditoria`. |
| 5 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 3.a** Alerta ya existente no leída para ese infante:
    - 3.a.1. La restricción `uk_alerta_apto_pendiente` evita duplicados.
    - 3.a.2. Fin del caso de uso.
- **Salida**: Alertas preventivas en `alerta_sistema` con enlace WhatsApp al tutor.
- **Frecuencia**: Alta (diaria)
- **Estabilidad**: Alta
- **Comentarios**: Alerta no punitiva orientada a la renovación sanitaria.


---

## Módulo MOD-F-09: Tablero Bromatológico y Orden de Comedor

### CU-36: Emitir orden de comedor con alertas alimentarias
- **Objetivo(s) asociado(s)**: OBJ-07
- **Requisito(s) de información asociado(s)**: RI-06, RI-07, RI-02
- **Módulo**: MOD-F-09: Tablero Bromatológico y Orden de Comedor
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Calcula y persiste la orden diaria de raciones estándar y especiales por alergia alimentaria según la asistencia presente y el corte horario configurado, generando opcionalmente su PDF.
- **Precondición(es)**: Directora autenticada. Existen registros de asistencia del día.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita emitir la orden de comedor. |
| 2 | El sistema lee `parametro_sistema.comedor_corte_turno_hora` (`13:00` por defecto), determina el turno (`Manana`/`Tarde`) y contabiliza infantes `Presente` sin retiro anticipado activo. |
| 3 | El sistema cruza los presentes con `alergia_infante` (`activa = 1`) calculando `raciones_estandar`, `raciones_especiales_alergia` y `detalle_alertas_nominales` (sin diagnósticos clínicos reservados). |
| 4 | La Directora confirma la emisión. |
| 5 | El sistema inserta en `orden_comedor` (`fecha`, `turno`, `total_presentes`, `raciones_estandar`, `raciones_especiales_alergia`, `detalle_alertas_nominales`, `generado_en`) y registra en `log_auditoria`. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 2.a** Sin infantes presentes en el turno:
    - 2.a.1. El sistema emite la orden con conteos en 0 o informa ausencia de comensales.
    - 2.a.2. Fin del caso de uso.
- **Salida**: Registro en `orden_comedor` y descarga PDF opcional.
- **Frecuencia**: Alta (diaria)
- **Estabilidad**: Alta
- **Comentarios**: Cumple Ley N.º 25.326 al omitir diagnósticos médicos confidenciales.

---

### CU-52: Consultar tablero de comedor
- **Objetivo(s) asociado(s)**: OBJ-07
- **Requisito(s) de información asociado(s)**: RI-06, RI-07
- **Módulo**: MOD-F-09: Tablero Bromatológico y Orden de Comedor
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Presenta en tiempo real el tablero bromatológico del comedor con totales de presentes, raciones especiales, alertas alimentarias activas e historial de órdenes emitidas.
- **Precondición(es)**: Directora autenticada.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora ingresa al tablero `/comedor`. |
| 2 | El sistema consulta `asistencia_infante` del día, `retiro_infante` (`activo = 1`), `alergia_infante` (`activa = 1`) y las órdenes previas en `orden_comedor`. |
| 3 | El sistema muestra el resumen en vivo de comensales, menús sustitutos obligatorios y el historial de órdenes emitidas con acceso a PDF. |
| 4 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 1.a** Usuario con rol Auxiliar intenta acceder a `/comedor`:
    - 1.a.1. El sistema deniega el acceso (HTTP 403) y lo redirige/orienta a `/salud-preventiva`.
    - 1.a.2. Fin del caso de uso.
- **Salida**: Tablero operativo de comedor en pantalla.
- **Frecuencia**: Alta (diaria)
- **Estabilidad**: Alta
- **Comentarios**: Separación estricta entre tablero directivo (`/comedor`) y vista preventiva de sala (`/salud-preventiva`).

---

## Módulo MOD-F-10: Pólizas de Seguro Convenio EBY, Adjuntos e Incidencias

### CU-37: Registrar póliza de seguro
- **Objetivo(s) asociado(s)**: OBJ-08, OBJ-02
- **Requisito(s) de información asociado(s)**: RI-08
- **Módulo**: MOD-F-10: Pólizas de Seguro Convenio EBY, Adjuntos e Incidencias
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Registra una nueva póliza de seguro institucional bajo convenio EBY (`Edilicio EBY`, `Responsabilidad Civil`, `Accidentes Personales Voluntariado`) con su vigencia y soporte de adjuntos/incidencias.
- **Precondición(es)**: Directora autenticada. `numero_poliza` no existe en `poliza_seguro`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita registrar una póliza de seguro. |
| 2 | El sistema solicita `numero_poliza`, `compania_aseguradora`, `tipo_cobertura`, `fecha_vigencia_desde` y `fecha_vencimiento`. |
| 3 | La Directora ingresa los datos y guarda. |
| 4 | El sistema valida unicidad de `numero_poliza` y `fecha_vencimiento > fecha_vigencia_desde`, calcula `estado_poliza` (`Vigente`, `Proxima a Vencer`, `Vencida`) según `alerta_seguro_dias`, inserta en `poliza_seguro` y registra en `log_auditoria`. |
| 5 | El sistema confirma el alta de la póliza. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Número de póliza duplicado o fechas incoherentes:
    - 4.a.1. El sistema informa el error sin persistir.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Nuevo registro en `poliza_seguro`.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Permite adjuntar evidencia inmutable en `insurance_policy_attachment` e incidencias en `insurance_incident`.

---

### CU-48: Modificar póliza de seguro
- **Objetivo(s) asociado(s)**: OBJ-08, OBJ-02
- **Requisito(s) de información asociado(s)**: RI-08
- **Módulo**: MOD-F-10: Pólizas de Seguro Convenio EBY, Adjuntos e Incidencias
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Actualiza los datos de una póliza existente generando automáticamente un snapshot histórico inmutable en `poliza_seguro_version`.
- **Precondición(es)**: Directora autenticada. La póliza (`id_poliza`) existe.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita editar una póliza. |
| 2 | El sistema muestra los datos actuales de `poliza_seguro`. |
| 3 | La Directora modifica los campos requeridos y guarda. |
| 4 | El sistema valida los datos, actualiza `poliza_seguro`, inserta un registro inmutable en `poliza_seguro_version` (`operacion = 'Actualizar'`, JSON `anterior` y `posterior`) y registra en `log_auditoria`. |
| 5 | El sistema confirma la actualización versionada. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Error de validación o conflicto de número de póliza:
    - 4.a.1. El sistema revierte la transacción e informa el error.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Póliza actualizada y nueva versión en `poliza_seguro_version`.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Triggers `poliza_version_no_update`/`no_delete` protegen el historial.

---

### CU-49: Renovar póliza de seguro
- **Objetivo(s) asociado(s)**: OBJ-08, OBJ-02
- **Requisito(s) de información asociado(s)**: RI-08
- **Módulo**: MOD-F-10: Pólizas de Seguro Convenio EBY, Adjuntos e Incidencias
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Extiende la vigencia de una póliza existente mediante operación formal de renovación, registrando snapshot inmutable en `poliza_seguro_version`.
- **Precondición(es)**: Directora autenticada. La póliza existe.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora selecciona renovar una póliza. |
| 2 | El sistema solicita las nuevas fechas (`fecha_vigencia_desde`, `fecha_vencimiento`) y eventual actualización de `numero_poliza` / `compania_aseguradora`. |
| 3 | La Directora confirma la renovación. |
| 4 | El sistema actualiza `poliza_seguro` recalculando `estado_poliza = 'Vigente'`, inserta en `poliza_seguro_version` (`operacion = 'Renovar'`, JSON `anterior` y `posterior`), resuelve alertas previas de vencimiento y audita en `log_auditoria`. |
| 5 | El sistema confirma la renovación. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Nueva fecha de vencimiento no posterior a la fecha de inicio:
    - 4.a.1. El sistema informa el error de vigencia.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Póliza renovada y versión histórica en `poliza_seguro_version`.
- **Frecuencia**: Baja (anual)
- **Estabilidad**: Alta
- **Comentarios**: Mantiene la continuidad del historial de cobertura ante auditorías EBY.

---

## Módulo MOD-F-11: Motor de Alertas Preventivas y WhatsApp Directo

### CU-38: Emitir alerta por vencimiento de seguros
- **Objetivo(s) asociado(s)**: OBJ-09
- **Requisito(s) de información asociado(s)**: RI-08, RI-09, RI-02
- **Módulo**: MOD-F-11: Motor de Alertas Preventivas y WhatsApp Directo
- **Actor(es)**: Sistema / Cron (`bin/cron.php`), Directora
- **Descripción**: Detecta pólizas de seguro próximas a vencer (según `parametro_sistema.alerta_seguro_dias`) o vencidas, actualiza `estado_poliza` y genera alertas en `alerta_sistema`.
- **Precondición(es)**: Ejecución programada o manual de `CronAutomations`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia al ejecutarse el control preventivo de pólizas. |
| 2 | El sistema lee `parametro_sistema.alerta_seguro_dias` y evalúa `poliza_seguro.fecha_vencimiento`. |
| 3 | Actualiza `estado_poliza` (`Proxima a Vencer` o `Vencida`) e inserta alertas `'Vencimiento Seguro EBY'` (`prioridad = 'Critica'`) en `alerta_sistema` si no existen pendientes. |
| 4 | Registra la ejecución en `log_auditoria`. |
| 5 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 2.a** Todas las pólizas vigentes fuera de ventana de alerta:
    - 2.a.1. Finaliza sin emitir nuevas alertas.
    - 2.a.2. Fin del caso de uso.
- **Salida**: Estados de póliza actualizados y alertas en `alerta_sistema`.
- **Frecuencia**: Alta (diaria)
- **Estabilidad**: Alta
- **Comentarios**: Alimenta también el Checklist Legal Preventivo de M12.

---

### CU-39: Emitir alerta por inasistencias reiteradas
- **Objetivo(s) asociado(s)**: OBJ-09
- **Requisito(s) de información asociado(s)**: RI-06, RI-09, RI-02
- **Módulo**: MOD-F-11: Motor de Alertas Preventivas y WhatsApp Directo
- **Actor(es)**: Sistema / Cron (`bin/cron.php`), Directora
- **Descripción**: Detecta infantes con cantidad de ausencias injustificadas mayor o igual a `parametro_sistema.faltas_limite` y genera una alerta preventiva con enlace WhatsApp al tutor.
- **Precondición(es)**: `parametro_sistema.faltas_limite` configurado (no nulo).
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia al ejecutarse el control de inasistencias reiteradas. |
| 2 | El sistema agrupa `asistencia_infante` (`estado_presentismo = 'Ausente'`) filtrando `HAVING total_faltas >= :limite`. |
| 3 | Para cada infante alcanzado, construye `enlace_whatsapp_uri` (`https://wa.me/...`) con el teléfono de `tutor_responsable` e inserta una `alerta_sistema` (`tipo_alerta = 'Inasistencia Reiterada Infante'`, `prioridad = 'Media'`). |
| 4 | El sistema registra en `log_auditoria`. |
| 5 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 2.a** `faltas_limite IS NULL` o sin casos que superen el umbral:
    - 2.a.1. El control finaliza sin emitir alertas.
    - 2.a.2. Fin del caso de uso.
- **Salida**: Alertas no punitivas con enlace directo WhatsApp en `alerta_sistema`.
- **Frecuencia**: Alta (diaria)
- **Estabilidad**: Alta
- **Comentarios**: Orientado al acompañamiento social familiar.

---

### CU-51: Emitir alerta por omisión de asistencia de sala
- **Objetivo(s) asociado(s)**: OBJ-09
- **Requisito(s) de información asociado(s)**: RI-06, RI-09, RI-02
- **Módulo**: MOD-F-11: Motor de Alertas Preventivas y WhatsApp Directo
- **Actor(es)**: Sistema / Cron (`bin/cron.php`), Directora
- **Descripción**: Detecta salas con matrícula vigente y custodia asignada que no registraron asistencia en su turno tras superada la franja horaria configurada, generando alerta única por sala/fecha/turno.
- **Precondición(es)**: Franjas horarias configuradas en `parametro_sistema` (`manana_fin`, `tarde_fin`).
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia al ejecutarse el control de omisión de asistencia. |
| 2 | El sistema identifica espacios activos con infantes matriculados cuya asistencia del día/turno no fue cargada en `asistencia_infante`. |
| 3 | Inserta en `alerta_sistema` (`tipo_alerta = 'Carga de asistencia incompleta'`, `prioridad = 'Critica'`, `id_espacio_alerta`, `fecha_alerta`, `turno_alerta`), evitando duplicados mediante `uk_alerta_omision_pendiente`. |
| 4 | El sistema registra en `log_auditoria`. |
| 5 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 3.a** Ya existe alerta pendiente para esa sala/fecha/turno:
    - 3.a.1. Se omite la inserción duplicada.
    - 3.a.2. Fin del caso de uso.
- **Salida**: Alerta única en `alerta_sistema`.
- **Frecuencia**: Alta (diaria)
- **Estabilidad**: Alta
- **Comentarios**: La restricción `uk_alerta_omision_pendiente` garantiza idempotencia.

---

## Módulo MOD-F-12: Dashboards Estadísticos y Secretario IA Local (Nivel 1)

### CU-42: Generar borrador de memoria anual con IA
- **Objetivo(s) asociado(s)**: OBJ-03, OBJ-09
- **Requisito(s) de información asociado(s)**: RI-09, RI-02
- **Módulo**: MOD-F-12: Dashboards Estadísticos y Secretario IA Local (Nivel 1)
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Genera un borrador institucional (Memoria Anual DGPJRP/EBY, informes mensuales EBY o actas/circulares Disposición N.º 25/2025) usando métricas anonimizadas (cero PII), Glosario Comunitario Barrio A-4, Ollama local (`ia_modelo`, `ia_timeout_segundos`) y fallback determinístico offline.
- **Precondición(es)**: Directora autenticada.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora accede al Secretario IA (`/memoria-anual`) y selecciona `anio_ejercicio`, `tipo_plantilla`, `periodo_mes`, `notas_crudas`, `incluir_ddjj_polizas`, `incluir_cuadros_estadisticos` y `datos_complementarios_json`. |
| 2 | El sistema agrega métricas operativas anonimizadas, expande siglas comunitarias (Glosario Barrio A-4), redacta cualquier PII (DNIs y nombres propios) y construye `prompt_metricas_anonimas`. |
| 3 | El sistema invoca Ollama local con `ia_modelo` y `ia_timeout_segundos`; si falla o excede el timeout, ejecuta el generador determinístico offline (`generado_fallback = 1`). |
| 4 | El sistema guarda el registro en `memoria_anual_ia` con `estado_documento = 'Borrador Preliminar'`, `declaracion_revision_humana = 0`, y registra en `log_auditoria`. |
| 5 | El sistema presenta el borrador generado y el Checklist Legal Preventivo. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 3.a** Ollama no disponible o timeout superado:
    - 3.a.1. El sistema activa automáticamente el fallback determinístico offline sin error HTTP 500 y marca `generado_fallback = 1`.
    - 3.a.2. Continúa en el paso 4.
- **Salida**: Borrador persistido en `memoria_anual_ia` en estado `'Borrador Preliminar'`.
- **Frecuencia**: Baja (mensual/anual)
- **Estabilidad**: Alta
- **Comentarios**: Ningún dato personal identificable sale hacia el modelo de IA.

---

### CU-43: Aprobar memoria anual
- **Objetivo(s) asociado(s)**: OBJ-03, OBJ-02
- **Requisito(s) de información asociado(s)**: RI-09
- **Módulo**: MOD-F-12: Dashboards Estadísticos y Secretario IA Local (Nivel 1)
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Formaliza la aprobación oficial de un borrador institucional mediante declaración explícita de revisión humana obligatoria (*Human-in-the-loop*).
- **Precondición(es)**: Directora autenticada. El documento existe en `memoria_anual_ia` en estado `'Borrador Preliminar'`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita aprobar oficialmente un borrador (`id_memoria`). |
| 2 | El sistema exige marcar la casilla `declaracion_revision_humana = 1` confirmando la revisión integral del contenido. |
| 3 | La Directora confirma la declaración y envía la aprobación. |
| 4 | El sistema actualiza `memoria_anual_ia` a `estado_documento = 'Aprobado Oficial'`, `declaracion_revision_humana = 1`, `aprobado_por_directora = id_usuario`, `fecha_hora_aprobacion = NOW()` y registra en `log_auditoria`. |
| 5 | El sistema bloquea la edición directa del documento aprobado y habilita la descarga PDF oficial (CU-44) o reapertura auditada (`annual_report_reopenings`). |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** `declaracion_revision_humana` no marcada:
    - 4.a.1. El constraint `chk_human_in_the_loop_aprobacion` y la validación impiden aprobar el documento.
    - 4.a.2. Vuelve al paso 2.
- **Salida**: Documento en estado `'Aprobado Oficial'` en `memoria_anual_ia`.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: La reapertura posterior requiere motivo obligatorio y guarda snapshot JSON inmutable en `annual_report_reopenings`.

---

### CU-44: Descargar memoria anual aprobada en PDF
- **Objetivo(s) asociado(s)**: OBJ-03, OBJ-09
- **Requisito(s) de información asociado(s)**: RI-09
- **Módulo**: MOD-F-12: Dashboards Estadísticos y Secretario IA Local (Nivel 1)
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Compila y descarga el documento oficial en formato PDF A4 foliado, incluyendo anexos de evidencias de pólizas (`report_evidence`), adjuntos directos (`report_attachment_selection`) e incidencias seleccionadas (`report_incident_selection`).
- **Precondición(es)**: Directora autenticada. El documento existe en `memoria_anual_ia` con `estado_documento = 'Aprobado Oficial'` (o versión histórica en `annual_report_reopenings`).
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita descargar el PDF de un documento oficial (`id_memoria`). |
| 2 | El sistema recupera `texto_final_editado` (o `borrador_generado_ollama`), las selecciones de evidencias/adjuntos/incidencias de la época vigente y las firmas institucionales. |
| 3 | El sistema renderiza el PDF A4 foliado mediante `PdfService` y `EvidenceAppendix` (Dompdf), actualiza `ruta_memoria_pdf` y registra en `log_auditoria`. |
| 4 | El sistema entrega el archivo PDF al navegador. |
| 5 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 2.a** Documento en estado `'Borrador Preliminar'` o `'Descartado'`:
    - 2.a.1. El sistema deniega la emisión oficial exigiendo aprobación previa (CU-43).
    - 2.a.2. Fin del caso de uso.
- **Salida**: Archivo PDF A4 oficial foliado con anexos probatorios.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Admite también descarga de versiones históricas snapshot tras reapertura.

---

### CU-53: Revisar y editar borrador de memoria anual
- **Objetivo(s) asociado(s)**: OBJ-03
- **Requisito(s) de información asociado(s)**: RI-09
- **Módulo**: MOD-F-12: Dashboards Estadísticos y Secretario IA Local (Nivel 1)
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Permite a la Directora editar manualmente el contenido redactado de un borrador preliminar (`texto_final_editado`) y gestionar sus anexos probatorios antes de la aprobación.
- **Precondición(es)**: Directora autenticada. Documento en `memoria_anual_ia` con `estado_documento = 'Borrador Preliminar'`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora edita un borrador en pantalla. |
| 2 | El sistema carga `texto_final_editado` (o `borrador_generado_ollama`) y los selectores de `report_evidence`, `report_attachment_selection` y `report_incident_selection`. |
| 3 | La Directora modifica el texto y guarda los cambios. |
| 4 | El sistema actualiza `memoria_anual_ia.texto_final_editado` manteniendo `estado_documento = 'Borrador Preliminar'` y registra en `log_auditoria`. |
| 5 | El sistema confirma el guardado del borrador editado. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Documento ya `'Aprobado Oficial'` o `'Descartado'`:
    - 4.a.1. El sistema bloquea la edición directa (debe reabrirse auditadamente primero).
    - 4.a.2. Fin del caso de uso.
- **Salida**: `texto_final_editado` actualizado en `memoria_anual_ia`.
- **Frecuencia**: Media
- **Estabilidad**: Alta
- **Comentarios**: Garantiza que la IA asiste pero la Directora tiene control total del texto final.

---

### CU-54: Descartar borrador de memoria anual
- **Objetivo(s) asociado(s)**: OBJ-03, OBJ-02
- **Requisito(s) de información asociado(s)**: RI-09
- **Módulo**: MOD-F-12: Dashboards Estadísticos y Secretario IA Local (Nivel 1)
- **Actor(es)**: Directora (`SuperAdmin`)
- **Descripción**: Marca un borrador preliminar como `'Descartado'` con motivo obligatorio, preservándolo en el historial sin eliminarlo físicamente.
- **Precondición(es)**: Directora autenticada. Documento en estado `'Borrador Preliminar'`.
- **Flujo de eventos**:

| Paso | Acción |
|:----:|:-------|
| 1 | El caso de uso inicia cuando la Directora solicita descartar un borrador. |
| 2 | El sistema solicita ingresar `motivo_descarte`. |
| 3 | La Directora ingresa el motivo y confirma el descarte. |
| 4 | El sistema actualiza `estado_documento = 'Descartado'`, `descartado_por_directora = id_usuario`, `fecha_hora_descarte = NOW()`, `motivo_descarte` y registra en `log_auditoria`. |
| 5 | El sistema confirma el descarte del borrador. |
| 6 | Fin del caso de uso. |

- **Flujos Alternativos / Excepciones**:
  - **Paso 4.a** Motivo vacío o documento ya aprobado:
    - 4.a.1. El sistema rechaza el descarte e informa el impedimento.
    - 4.a.2. Fin del caso de uso.
- **Salida**: Borrador en estado `'Descartado'` preservado para trazabilidad.
- **Frecuencia**: Baja
- **Estabilidad**: Alta
- **Comentarios**: Respeta el principio de no eliminación física de documentos institucionales.
