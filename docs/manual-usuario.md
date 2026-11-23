# Manual de usuario de SGIEL

**Buscá tu tarea, revisá a quién corresponde y seguí sus pasos.** SGIEL reúne información del personal, infantes, salas, asistencia y documentos de la institución. No necesitás saber programación para usar esta guía.

> **Antes de empezar:** guardar, confirmar, emitir, aprobar o fichar puede modificar datos reales. Este manual no es una invitación a practicar con personas reales. No incluye cuentas de demostración, contraseñas ni PIN de ejemplo. Para capacitación, pedí un entorno autorizado separado.

## 1. Empezar en cinco minutos

Este es un recorrido de lectura; no garantiza instalación ni acceso en cinco minutos.

1. Pedí a la Directora la dirección institucional de SGIEL y tu acceso personal. No uses direcciones o cuentas que recibas de desconocidos.
2. Reconocé la pantalla **Iniciar sesión**: tiene **Usuario**, **Contraseña** e **Ingresar**.
3. Identificá tu función en la tabla siguiente. No todas las personas usan el mismo menú.
4. Elegí una tarea del índice. Para una primera lectura, no presiones botones que guardan datos.
5. Localizá **Cerrar sesión**, al pie de las pantallas compartidas. Usalo al terminar.

**Resultado esperado:** sabés dónde entrar, qué tarea te corresponde y cómo salir. Si no reconocés la pantalla o tu usuario, detenete y pedí ayuda a la Directora.

### Elegí tu recorrido

| Quiero… | Leer |
| --- | --- |
| Entrar, cambiar la contraseña o salir | Sección 3 |
| Recuperar mi acceso o PIN | Sección 4 |
| Buscar o registrar personal | Sección 5 |
| Informar disponibilidad, ausencia o reemplazo | Sección 6 |
| Fichar entrada o salida | Sección 7 |
| Gestionar salas, tutores, infantes y matrículas | Sección 8 |
| Consultar legajo, custodia y salud | Sección 9 |
| Tomar asistencia o consultar comedor | Sección 10 |
| Gestionar seguros, horas y recibos | Sección 11 |
| Revisar alertas o la memoria anual | Sección 12 |
| Cambiar parámetros o consultar auditoría | Sección 13 |
| Resolver un error sin arriesgar datos | Sección 14 |

## 2. Qué puede hacer cada persona

| Persona | Recorrido habitual | Límite importante |
| --- | --- | --- |
| Directora | Personal, salas, asignaciones, infantes, seguros, liquidación, memoria y parámetros | Algunas operaciones exigen además una vinculación activa como Directora. |
| Auxiliar de Sala | Mi disponibilidad, Avisos de inasistencia, Asistencia; consultas autorizadas de legajo, observaciones y comedor | Guardar asistencia requiere la sala y custodia asignadas. No administra cuentas ni matrículas. |
| Personal que ficha, por ejemplo cocina o mantenimiento | Terminal de fichaje con DNI y PIN | El PIN no da acceso al sitio administrativo. |
| Tutor responsable | Sus datos se registran para el vínculo con el infante | Este manual no describe un portal ni una cuenta de tutor: no hay ese acceso en las rutas examinadas. |

**Un menú visible no garantiza permiso.** El sitio distingue el perfil de acceso (`SuperAdmin` o `Personal Pedagogico`) de la función real del personal. En varios flujos se verifica que la cuenta esté vinculada a una persona activa cuya función sea **Directora**. Esa comprobación se llama `DirectorPolicy` en el sistema.

Por ejemplo, habilitar terminal, restablecer cuentas, gestionar tutores, editar infantes o aplicar lotes exige esa vinculación; algunos flujos también exigen el perfil `SuperAdmin`. Otros, como auditoría, asignaciones, liquidación y memoria anual, tienen entrada por perfil `SuperAdmin`, sin que eso equivalga a comprobar `DirectorPolicy`. No intentes corregir un rechazo cambiando de cuenta con otra persona: pedí revisar tu autorización.

### Cómo orientarte

- **Inicio** vuelve al panel principal. Los enlaces cambian según el perfil.
- La Directora ve enlaces como **Personal**, **Custodia y Salas (CU-12)**, **Salas y Cupos**, **Infantes**, **Parámetros** y **Auditoría**.
- La auxiliar ve **Asistencia**, **Mi disponibilidad** y **Avisos de inasistencia**. En Inicio también está **Tablero Comedor (CU-36)**.
- Cuando esta guía indique una ruta, como `/terminal`, es una pantalla dentro de la misma dirección institucional. Conservá el prefijo que use tu instalación. No es un botón nuevo ni un permiso adicional.
- Podés usar Tab para recorrer controles y Enter para activar el seleccionado. En tablas anchas, desplazá la tabla horizontalmente. **Ir al contenido** salta la cabecera donde está disponible.

## 3. Entrar y salir

### 3.1 Quiero iniciar sesión

1. Abrí la dirección institucional de acceso, terminada en `/login`.
2. Escribí tu **Usuario** y **Contraseña** personales.
3. Presioná **Ingresar** una vez.

**Resultado esperado:** aparece Inicio o el cambio obligatorio de contraseña. **Si falla:** `Credenciales inválidas.` no confirma si el usuario existe. Revisá lo escrito sin compartir la clave; si sigue fallando, pedí ayuda. **¿Olvidaste tu contraseña? (CU-03)** abre el flujo de la sección 17. La instalación debe tener esquema y transporte preparados; el correo local y el institucional se consultan por canales distintos.

### 3.2 Quiero cambiar mi contraseña: voluntaria u obligatoria

1. **Cambio voluntario:** con tu sesión abierta, ingresá a `/cambiar-contrasena`. Debe aparecer **Cambiar contraseña institucional**; completá **Contraseña actual**. **Cambio obligatorio:** después de ingresar con una clave temporal, aparece **Cambiar contraseña obligatoriamente**; completá **Contraseña temporal** conservando sus ocho dígitos.
2. Escribí una **Nueva contraseña** no vacía y distinta de la actual y repetila en **Confirmar nueva contraseña**.
3. Presioná **Cambiar**. El máximo es 72 bytes: letras con acentos y otros símbolos pueden ocupar más de un byte. El mínimo de ocho del flujo de recuperación CU03 no debe confundirse con la validación de este formulario autenticado.

**Resultado esperado:** se abre Inicio y la nueva clave rige para los próximos accesos. El cambio obligatorio no se puede omitir; **Salir** cierra la sesión sin completarlo. En el voluntario, **Cancelar / Volver al Inicio** permite salir sin cambiar. **Si falla:** `Contraseña inválida o confirmación incorrecta.`; revisá coincidencia, longitud y clave actual sin compartirlas.

### 3.3 Quiero cerrar sesión

1. Volvé a una pantalla con el pie compartido, por ejemplo Inicio.
2. Presioná **Cerrar sesión**. En el cambio obligatorio, usá **Salir**.
3. Comprobá que aparece el acceso antes de dejar el equipo.

**Resultado esperado:** tu sesión queda cerrada. Cerrar una pestaña no sustituye este paso. Si aparece un error de servicio al salir, no des por seguro que seguís conectado: el flujo revoca la sesión aun si falla su registro de auditoría. Abrí el acceso de nuevo y comunicá la incidencia.

## 4. Recuperar acceso sin compartir secretos

### 4.1 Directora: restablecer una cuenta web

1. En **Personal**, buscá a la persona y abrí **Ver ficha**.
2. Elegí **Restablecer cuenta web**. Verificá la identidad antes de marcar **Confirmo el restablecimiento**.
3. Presioná **Restablecer** solo si corresponde. Entregá la contraseña temporal por un medio seguro autorizado.

**Resultado esperado:** la contraseña temporal tiene **exactamente 8 dígitos**, puede empezar con cero y aparece **una sola vez**. Seleccioná el texto y copialo conservando los ocho dígitos; no se incluye en enlaces de envío ni se recupera al volver a la pantalla. La persona debe cambiarla al ingresar; sus sesiones anteriores dejan de ser válidas en la próxima solicitud. La cuenta y el personal vinculado deben estar activos. Esta operación no crea una cuenta web ni cambia el PIN.

**Si falla:** detenete si la persona no tiene cuenta vinculada, está inactiva o hay un rechazo. No crees registros duplicados ni modifiques datos para forzar el acceso. Si se perdió la contraseña temporal, consultá con la Directora antes de otro restablecimiento.

### 4.2 Directora: regenerar el PIN de fichaje

1. Desde la ficha elegí **Regenerar PIN de fichaje**.
2. Seleccioná **Ingresar PIN** y completá cuatro dígitos, o elegí **Generar PIN aleatorio**.
3. Marcá **Confirmo la regeneración** y presioná **Regenerar PIN de fichaje**.

**Resultado esperado:** el nuevo PIN se muestra una sola vez. Entregalo en privado; no lo captures ni lo anotes en incidencias. **Si falla:** revisá modalidad, cuatro dígitos y estado activo con la Directora. No solicites el PIN anterior para verificarlo.

**Separación importante:** CU03 recupera acceso con DNI y OTP de seis dígitos; CU56 emite una clave temporal de ocho dígitos; CU45 regenera el PIN de cuatro dígitos. Deben utilizarse como procedimientos distintos. La rotación anual automática no está disponible.

## 5. Personal: buscar, registrar y corregir

### 5.1 Quiero encontrar a una persona

1. Directora: entrá en **Personal** o **Buscar Personal** desde Inicio.
2. Completá los filtros necesarios: **DNI exacto**, **Nombre o apellido**, función, turno o estado. El DNI de la pantalla requiere ocho dígitos sin puntos.
3. Presioná **Buscar** y abrí **Ver ficha**. Usá **Limpiar filtros** para volver al listado habitual.

**Resultado esperado:** personas que coinciden con todos los filtros. DNI exacto: ocho dígitos ASCII, sin puntos ni espacios y conservando ceros iniciales; puede dejarse vacío. Nombre o apellido busca una parte literal de cualquiera de esos campos (no un nombre completo combinado); las sugerencias existentes provienen solo de las filas de la página actual, no de todo el padrón. Función y turno se eligen de sus opciones; estado Activo es el predeterminado. El turno de disponibilidad no garantiza que estén libres para asignar.

**Páginas:** **Anterior / Siguiente** conserva los filtros. El tamaño real se muestra como **Filas por página** y se administra en **Configuración / Parámetros** (5–100, predeterminado 20); no existe un override local «Ver todas». El orden es apellido, nombre e identificador para mantener páginas estables. Filtros o páginas inválidos se rechazan, no se corrigen silenciosamente. **Si no hay filas:** revisá filtros y estado; no registres de nuevo sin confirmar que no existe.

**Descargas:** **Descargar Reporte PDF (A4)** y **Exportar CSV** usan los filtros. Guardá los archivos solo en lugares autorizados: contienen datos personales. Si el resultado es demasiado grande, acotá la búsqueda. El CSV no es el PDF institucional. Abrir el enlace WhatsApp no envía un mensaje automáticamente.

### 5.2 Quiero registrar personal

1. En Personal elegí **+ Registrar personal**.
2. Completá DNI, nombre, apellido, WhatsApp, función, valor por hora y PIN de cuatro dígitos. Usá documentación autorizada; revisá cada dato.
3. Presioná **Registrar Personal** una vez.

**Resultado esperado:** ficha del personal activo. No se crea cuenta web y el PIN del alta no se vuelve a mostrar. **Si falla:** revisá formato y posible DNI existente. No uses un DNI alternativo para evitar un duplicado.

### 5.3 Quiero corregir datos o dar una baja

1. Abrí la ficha correcta y elegí **Editar datos** para corregir identificación, contacto, función o valor por hora.
2. Revisá y presioná **Guardar cambios**; o **Cancelar y volver a la ficha** para no guardar.
3. Para una desvinculación autorizada, usá **Dar de Baja**, leé salas y horas pendientes, indicá motivo y confirmá **Confirmar Baja Lógica**. **Cancelar** no confirma la baja.

**Resultado esperado:** la edición conserva el legajo; la baja conserva historial y deshabilita el acceso asociado y la elegibilidad para fichar. No cierra ni liquida horas automáticamente. **Si falla:** una ficha desactualizada o asignaciones vigentes pueden impedir cambios. Recargá y revisá con la Directora; no fuerces una baja de tu propia cuenta ni del último administrador activo.

## 6. Disponibilidad y cobertura de salas

### 6.1 Auxiliar: quiero actualizar mi disponibilidad

1. Abrí **Mi disponibilidad**. Revisá tu nombre y la anticipación mínima que muestra la pantalla.
2. Marcá los turnos semanales en los que estás disponible; desmarcá solo los que debas retirar.
3. Revisá **Salas y turnos asignados** y presioná **Guardar disponibilidad**.

**Resultado esperado:** se actualiza la disponibilidad recurrente. Retirar un turno asignado, cuando está permitido, puede dejar cobertura **Requiere Suplente** y generar alerta. **Si falla por poca anticipación:** informá la ausencia a Dirección y usá el aviso siguiente. No cambies otros turnos como alternativa. Si faltan horarios configurados, debe resolverlo Dirección.

### 6.2 Auxiliar: quiero avisar una falta o demora

1. Entrá en **Avisos de inasistencia**.
2. Elegí tipo, fecha de hoy o futura, turno y motivo. Agregá una observación breve solo si es necesaria; no incluyas diagnósticos ni detalles privados innecesarios.
3. Confirmá y presioná **Enviar aviso**. Revisá **Mis avisos**.

**Resultado esperado:** aviso registrado y, si hay asignación activa vinculada, pedido de suplencia. Si ya había aviso de ese turno, se actualizan motivo y observación, no el tipo original.

**Para cancelar:** **Anular y solicitar revisión** no borra el aviso ni restaura la cobertura por sí solo. Queda pendiente de la Directora. Ante fecha o turno equivocados, informá el error; no supongas que otro envío deshace el anterior.

### 6.3 Directora: quiero asignar una auxiliar o revisar una cancelación

1. Abrí **Custodia y Salas (CU-12)**. Elegí fecha y turno y presioná **Ver tablero**.
2. En la sala correcta, elegí **Asignar / Reubicar auxiliar** y presioná **Asignar**. No marques **Forzar si no está disponible** sin verificar y decidir expresamente esa excepción.
3. Comprobá responsable y cobertura. **Actualizar tablero** refresca manualmente; no hay seguimiento automático.

**Resultado esperado:** cobertura activa para esa fecha y turno. **Si falla:** revisá personal activo, disponibilidad y choques con otra sala. Forzar disponibilidad no permite asignar dos salas simultáneas.

Para cancelaciones, la Directora activa puede abrir `/ausencias/revision`: elegí **Restaurar cobertura original** o **Continuar con el reemplazo** después de revisar el caso. Restaurar solo procede si la asignación todavía conserva las condiciones necesarias; no debe sobrescribir un reemplazo ya establecido.

## 7. Fichaje: entrada y salida del personal

### 7.1 Directora: quiero habilitar el equipo institucional

1. En el navegador institucional destinado al fichaje, iniciá tu sesión y abrí `/terminal`.
2. Leé las advertencias. Presioná **Habilitar Esta Terminal Ahora**; o **Cancelar y volver al panel** si no corresponde.
3. Comprobá que aparece la pantalla de fichaje y que tu sesión administrativa se cerró automáticamente.

**Resultado esperado:** queda habilitado ese navegador. Abrir **Terminal Fichaje** no basta para habilitarlo. Para uso institucional se requiere HTTPS; no desactives controles ni copies permisos de otro equipo.

**Atención:** el texto de la pantalla menciona 30 días, pero la duración efectiva se toma de **Duración habilitación de terminal (días)** en Parámetros. No supongas un plazo fijo. Si se venció o perdió la habilitación, debe renovarla la Directora mediante este flujo.

### 7.2 Personal: quiero fichar una sola vez

1. En la terminal habilitada, ingresá tu DNI de ocho dígitos sin puntos y tu PIN de cuatro dígitos.
2. Presioná una sola vez el botón de fichaje.
3. Leé la confirmación **ENTRADA REGISTRADA** o **SALIDA REGISTRADA** antes de retirarte.

**Importante:** **FICHAR ENTRADA (CU-13)** y **FICHAR SALIDA (CU-14)** envían el mismo registro automático. El sistema decide según la jornada: primera marca, entrada; jornada abierta, salida. El nombre del botón **no fuerza** el movimiento.

**Resultado esperado:** confirmación del movimiento realmente registrado. Una jornada ya cerrada no se abre otra vez ese día. El reloj visible es una referencia local, no prueba de asignación ni de aceptación.

**Si falla:** `Credenciales de fichaje incorrectas.` requiere revisar con la Directora sin revelar PIN. `Terminal no habilitada.` requiere habilitación. Si no hubo respuesta, el resultado es **desconocido**: no repitas, no recargues el envío y no pruebes el otro botón. Seguí la [contingencia manual del kiosco](contingencia-manual-kiosco.md).

## 8. Salas, tutores, infantes y matrículas

### 8.1 Directora activa: quiero gestionar salas y cupos

1. Abrí **Salas y Cupos**. Para crear, completá nombre, tipo, turno, cupo máximo y **Niños por persona**.
2. Revisá y presioná **Registrar Espacio**.
3. Para ajustar una sala existente, modificá cupo, ratio o estado en su fila y usá **Guardar cupos y estado**.

**Resultado esperado:** sala registrada o ajustada. La dotación recomendada orienta; no asigna personal automáticamente. Editar no cambia nombre, tipo ni turno; inactivar no borra matrículas ni asignaciones. **Si falla:** revisá enteros positivos y ocupación actual con Dirección. Para salir sin guardar, volvé a Inicio.

### 8.2 Directora activa: quiero registrar o corregir un tutor

1. En **Infantes**, elegí **Tutores responsables**. Buscá primero por DNI.
2. Si no existe, completá DNI, nombre, apellido, parentesco, WhatsApp y domicilio o barrio; presioná **Registrar Tutor**.
3. Si existe y corresponde corregirlo, elegí **Modificar**, revisá y presioná **Guardar**. **Tutores** permite volver sin guardar.

**Resultado esperado:** tutor registrado o corregido, conservando los vínculos existentes. Registrar tutor no crea acceso web ni vincula por sí solo un infante. **Si falla por DNI duplicado:** buscá el existente; no dupliques ni mezcles personas. Los formularios actuales piden ocho dígitos sin puntos.

### 8.3 Quiero buscar un infante

1. Abrí **Infantes** o **Buscar Infante / Tutor**. La auxiliar autorizada puede acceder al padrón en `/infantes`, aunque no tenga ese enlace en su menú.
2. Filtrá por DNI, nombre, tutor, sala, turno o estado. Los cambios pueden aplicar filtros automáticamente; también podés presionar **Buscar**.
3. En la fila correcta abrí **Acciones** y elegí **Ver Legajo / Custodia** o **Ficha Médica**, según tu autorización.

**Resultado esperado:** listado acotado y persona identificada. **Si no aparece:** usá **Limpiar filtros**, revisá estado y datos con Dirección. No confundas falta de resultados con autorización para un alta.

### 8.4 Directora: quiero dar de alta y matricular

1. En Infantes elegí **+ Registrar Nuevo Infante**.
2. Completá identificación y nacimiento. Elegí un tutor ya registrado o completá los datos del nuevo; verificá los valores prellenados, incluido domicilio.
3. Si corresponde, elegí sala con vacante y ciclo. La asignación de sala es opcional en el alta. Presioná **Confirmar Alta del Infante y Expediente** una vez.

**Resultado esperado:** expediente con ficha médica inicial; si elegiste sala y ciclo válidos, también matrícula. Una ficha inicial no acredita datos médicos verdaderos: no tomes valores por defecto como información clínica comprobada.

Para un infante existente: **Acciones → Matricular / Cambiar Sala**, elegí ciclo y sala y presioná **Confirmar Matrícula Oficial**. El título del enlace no garantiza un traslado: este formulario puede rechazar otra matrícula vigente. Para traslados, usá el lote autorizado siguiente.

**Si falla:** revisá DNI duplicado, fecha no futura, tutor, cupo y matrícula vigente. No elijas otra identidad ni otro ciclo para eludir un conflicto. **Padrón de Infantes** permite volver sin confirmar.

### 8.5 Directora activa: quiero gestionar lista de espera

1. En Infantes elegí **Lista de Espera FIFO**. FIFO significa respetar el orden de inscripción.
2. Completá datos del aspirante, nacimiento, tutor y sala solicitada. Solo corresponde encolar si la sala tiene **0 vacantes**.
3. Presioná **Verificar y Encolar Aspirante** y revisá estado y posición.

**Resultado esperado:** aspirante en cola. Si hay vacantes, revisá la matrícula directa; no fuerces la espera.

En **Ofertas de vacante**, registrá la respuesta real del tutor con **Aceptar vacante** o **Rechazar vacante**. Aceptar reserva pendiente de matrícula: no matricula ni descuenta por sí solo el cupo físico. Rechazar permite promover al siguiente elegible. Revisá vencimiento; no supongas que cambiar el plazo general modifica una oferta existente ni que se envió un mensaje automático al tutor.

### 8.6 Directora activa: quiero aplicar una acción en lote

1. Desde el padrón abrí **Gestión Múltiple de Infantes en Lote (solo Directora activa)**.
2. Filtrá y seleccioná **una matrícula explícita por infante**, hasta 100 infantes. Revisá identidades y ciclos, incluso al usar **Seleccionar todos**.
3. Elegí **Cambiar de Salita/Turno**, **Dar de Baja en Lote** o **Reactivar Matrícula en Sala**. Completá destino y turno para traslado/reactivación; nuevo ciclo para reactivación; motivo sin datos clínicos para baja.
4. Leé el resumen, marcá la confirmación y presioná **Aplicar lote** una sola vez.

**Resultado esperado:** mensaje con cantidad de expedientes actualizados. No se procesa parcialmente el lote. Traslado y reactivación crean matrícula nueva y conservan las anteriores. **Si falla:** revisá cupo, selección, ciclo y estado con Dirección. No reenvíes un lote ya procesado; **Volver al padrón** permite salir antes de confirmar.

### 8.7 Directora activa: quiero corregir datos o dar de baja una matrícula

1. Para datos filiatorios, usá **Acciones → Editar Infante**; corregí los campos y tutor y presioná **Guardar**.
2. Para una baja individual, desde el legajo elegí **Dar de baja matrícula** y seleccioná la matrícula exacta.
3. Marcá la confirmación y presioná **Dar de baja**; o **Volver al legajo** sin confirmar.

**Resultado esperado:** la edición no cambia salud ni matrícula; la baja archiva la matrícula sin eliminar legajo e historial. **Si falla:** verificá persona y matrícula vigente con Dirección; no intentes borrar datos históricos.

## 9. Legajo, custodia y salud

### 9.1 Quiero consultar el legajo o registrar una observación

1. Desde el padrón abrí **Ver Legajo / Custodia**. Revisá filiación, tutor, sala y responsable de hoy.
2. Directora o auxiliar activa autorizada: elegí **Observaciones pedagógicas**.
3. Escribí hechos necesarios, hasta 2000 caracteres, y presioná **Registrar Observación**. Para solo consultar, no envíes el formulario.

**Resultado esperado:** observación con autor y fecha en el historial. No hay acciones para editarla o eliminarla. **Si falla o detectás un error guardado:** consultá a Dirección antes de agregar una aclaración; no inventes hechos ni incluyas datos clínicos innecesarios. **Volver al legajo** sale sin registrar.

El resumen del legajo puede variar por autorización: completo, preventivo o no disponible. **Sin registros** o **esquema incompleto** no significa ausencia de problemas de salud. No deduzcas permisos clínicos por ver un enlace.

### 9.2 Directora activa: quiero consultar custodia por fecha

1. En **Acciones**, elegí **Consultar custodia por fecha y turno**.
2. Indicá fecha y turno; presioná **Consultar Custodia**.
3. Leé las advertencias junto al resultado antes de atribuir responsabilidad.

**Resultado esperado:** registros disponibles de asignación, jornada y asistencia; la consulta deja auditoría. No es una reconstrucción infalible del pasado: puede incluir matrículas posibles sin fecha de baja, asignación actual reemplazable y fichajes del día completo. Si hay versiones o eventos históricos, son capturas persistidas, no prueba automática de responsabilidad en cualquier instante. **No consta** o historia no disponible requiere revisión; no inventes autorías.

### 9.3 Directora activa: quiero actualizar información médica documentada

1. Abrí **Ficha Médica** o **Ficha Médica y Vacunas** desde la persona correcta. Usá solo documentación e indicaciones autorizadas del equipo de salud.
2. Para datos básicos, verificá grupo, RH, peso y talla positivos, derivación y seguimiento antes de **Actualizar Datos Basales**. No confirmes valores por defecto sin respaldo.
3. Con ficha inicializada, elegí el formulario necesario en la tabla. Guardá uno por vez y verificá su mensaje e historial.

| Necesito registrar… | Datos a revisar | Botón real |
| --- | --- | --- |
| Vacuna | Nombre y dosis del carnet; Aplicada con fecha válida no anterior al nacimiento, o Pendiente sin fecha; lote y centro opcionales | **+ Agregar Vacuna** |
| Restricción alimentaria | Texto registrado, dieta sustituta obligatoria y gravedad documentada | **+ Registrar Alergia Comedor** |
| Apto físico | Profesional, matrícula, emisión, vencimiento y observaciones si corresponden | **+ Registrar Apto Físico** |
| Cardiograma | Fecha, profesional, matrícula, resultado e indicaciones; todo resultado distinto de Normal exige indicaciones | **+ Registrar Estudio Cardiológico** |

**Resultado esperado:** dato registrado y visible; registrar una dosis pendiente puede crear alerta de seguimiento. Las sugerencias de vacunas no son calendario ni prescripción. Una dosis ya aplicada puede rechazarse como duplicada; no cambies su nombre para saltar el control.

**Si falla:** leé el mensaje; puede faltar dato, ficha inicializada o permiso de Directora activa. Aunque se vea el formulario básico, una auxiliar no puede guardarlo. Si hay información incorrecta o ausencia de acciones de corrección, escalá a Dirección y al responsable sanitario; no cargues un diagnóstico nuevo para compensarla. **Ver Legajo Completo** permite volver.

## 10. Asistencia y comedor

### 10.1 Quiero tomar asistencia de hoy

1. Entrá en **Asistencia** o **Asistencia Diaria**. Dirección elige turno y sala con **Ver grilla**; la auxiliar necesita custodia activa asignada.
2. Revisá fecha, sala e identidad de cada infante. Marcá **Presente**, **Ausente** o **Justificado** según lo comprobado. Algunos controles empiezan en Presente: revisalos todos.
3. Presioná **Guardar Asistencia y Sincronizar Comedor (CU-36)** y leé el resultado.

**Resultado esperado:** asistencia guardada y totales de comedor informados. Ver la grilla no guarda. Sin custodia activa, Dirección puede consultar pero no guardar. **Si falla:** no modifiques la dirección ni uses otra cuenta para eludir la asignación; pedí a Dirección revisar sala, turno y cobertura.

### 10.2 Quiero revisar raciones y restricciones

1. Abrí **Comedor (CU-36)** o **Tablero Comedor (CU-36)**.
2. Elegí **Fecha** y **Turno**; presioná **Consultar Raciones**. Revisá presentes, menús comunes y especiales.
3. Leé cada tarjeta de **RESTRICCIÓN ALIMENTARIA REGISTRADA** y **DIETA SUSTITUTA**. Para persistir la orden, personal activo vinculado como Directora o Auxiliar de Sala usa **Emitir Orden de Comedor**.

**Resultado esperado:** la consulta muestra una vista calculada; emitir es una acción diferente que guarda la orden. **Imprimir / Guardar en PDF A4** abre la impresión del navegador; no equivale a emitir.

**Sobre celiaquía:** SGIEL muestra literalmente la restricción ya registrada para los infantes presentes de la fecha y turno consultados. Si aparece “Celíaco”, es texto registrado, **no un diagnóstico del sistema**. No detecta celiaquía por síntomas, nombres, menús ni otras inferencias. Las restricciones activas y la asistencia determinan qué se muestra.

**Si no aparecen restricciones:** no concluyas que todos pueden comer cualquier alimento. Puede faltar asistencia o información registrada. Ante una duda o contradicción, detené la decisión alimentaria y consultá a Dirección y al responsable sanitario conforme al procedimiento institucional. No inventes dietas ni diagnósticos. El listado es sensible: no lo expongas al público ni compartas el historial clínico con cocina.

## 11. Seguros, horas y recibos

### 11.1 Directora: quiero registrar, actualizar o renovar un seguro

1. Abrí **Seguros EBY**. Para alta, completá número de póliza, compañía, cobertura y fechas reales; verificá las fechas prellenadas.
2. Presioná **Registrar Póliza Oficial**. Para una existente, elegí **Actualizar / historial** o **Renovar**.
3. Revisá y usá **Guardar actualización** o **Renovar póliza**. En renovación, el nuevo vencimiento debe ser posterior al actual.

**Resultado esperado:** póliza visible con su estado; al modificar se conservan versiones. El número identifica el contrato y no cambia aquí. La primera captura de una fila anterior no prueba su autor o fecha originales. **Si falla:** revisá datos y recargá ante cambios de otra persona. **Volver a pólizas** sale sin guardar; no dupliques una póliza para evitar un conflicto.

### 11.2 Directora: quiero resolver una jornada inconclusa

1. Abrí `/jornadas/inconclusas`. Solo lista jornadas **Inconclusa**.
2. Contrastá la jornada con evidencia autorizada. Completá **Salida real**, posterior a la entrada, y **Justificación** de hasta 255 caracteres.
3. Presioná **Regularizar**. Dejá salida vacía únicamente para anular un fichaje por error, con horas cero y justificación.

**Resultado esperado:** regularización auditada. No crea entradas pasadas ni reabre cualquier jornada. **Si falta certeza:** mantené pendiente y seguí la [contingencia manual](contingencia-manual-kiosco.md). Una lista vacía no demuestra que una marca desconocida no se guardó.

### 11.3 Directora: quiero liquidar y obtener un recibo

1. En **Liquidación** o **Liquidación y Recibos**, elegí colaborador y fechas **Desde / Hasta**; presioná **Calcular Haberes**.
2. Revisá jornadas, horas, tarifa y monto. Solo si corresponde, presioná **Confirmar y Emitir Liquidación**.
3. Al confirmar correctamente, el sistema solicita automáticamente el PDF autenticado del recibo; el navegador puede abrirlo o descargarlo según su configuración. No hace falta otro clic para generarlo. Si consultás la vista HTML del recibo, siguen disponibles **Descargar PDF Oficial (A4)**, **Imprimir** y **Volver a liquidaciones**.

**Resultado esperado:** liquidación de horas elegibles no liquidadas, con tarifa congelada. El recibo es **comprobante interno no fiscal**, aunque el botón diga PDF Oficial. No acredita por sí solo un pago externo.

**Si falla:** jornadas inconclusas bloquean la liquidación; deben revisarse por el flujo anterior, no omitirse cambiando fechas para ocultarlas. Si no hay horas pendientes, verificá período y persona; no emitas otra vez para probar. **Detalle histórico no disponible** indica información faltante, no permiso para reconstruirla de memoria.

## 12. Alertas y memoria anual

### 12.1 Quiero entender una alerta

1. Leé el contexto: cobertura en asignaciones, avisos de ausencia, prevención en legajo, o estado de póliza en seguros.
2. Revisá la fuente con la Directora antes de actuar. Una alerta es un pedido de revisión, no un diagnóstico ni prueba completa de un hecho.
3. Corregí solo mediante la tarea autorizada correspondiente. No hay aquí un botón universal para borrar alertas.

**Resultado esperado:** incidencia identificada y responsable informado. Existen rutinas previstas para jornadas abiertas al cierre del día, vencimientos de seguros, ausencias reiteradas y ofertas de vacante vencidas. **Este manual no comprueba que esas rutinas estén programadas o funcionando en la instalación.** Si falta una alerta esperada, avisá; no asumas que no existe riesgo.

### 12.1.1 Directora activa: revisar aptos físicos vencidos (CU50)

Con el esquema CU50 desplegado, abrí **Aptos vencidos (Dirección)** en el menú o `/alertas/aptos-vencidos`. La cuenta necesita perfil SuperAdmin y vinculación activa como Directora; otro perfil o función no habilita la consulta.

La lista **Requiere atención** muestra solo identificador, nombre y vencimiento para expedientes activos con matrícula vigente y alerta pendiente. El día del vencimiento no genera alerta: empieza al día siguiente, cuando se ejecuta el proceso nocturno. Se considera el mayor vencimiento registrado, por lo que una renovación vigente evita mostrar el apto antiguo. Sin apto registrado no se inventa uno vencido.

Contrastá la documentación con el responsable sanitario. Consultar no cambia el estado del infante ni marca alertas como leídas; tampoco hay envío automático al tutor ni botón de resolución en esta pantalla. No compartas la lista con auxiliares ni incluyas observaciones clínicas en incidencias. Una lista vacía no acredita aptitud médica ni que el proceso nocturno esté instalado o haya corrido. Si falta una alerta esperada, informá a soporte sin ejecutar procesos manualmente sobre datos reales.

### 12.2 Directora: quiero preparar y aprobar la memoria anual

1. Abrí **Memoria Anual IA**. Elegí **Ejercicio / Año** y presioná **Consultar Ejercicio**.
2. Revisá las métricas y, si corresponde, **Generar Borrador Preliminar con Ollama**. **Regenerar Borrador con Ollama** puede sustituir el borrador: no lo uses como guardado.
3. Leé y corregí todo el texto. Contrastá afirmaciones y cifras con registros autorizados. Puede existir texto de respaldo si no responde la IA local; obtener un borrador no prueba que la IA respondió ni que el contenido es cierto. Para conservar correcciones sin aprobar, Dirección activa con perfil SuperAdmin usa **Edición del borrador sin aprobación → Guardar Borrador (CU-53)**: no requiere declaración jurada. Solo admite **Borrador Preliminar**; conserva el original IA, estado y metadatos, y registra una auditoría mínima sin copiar el texto. Guardar el mismo contenido no agrega otra auditoría.
4. Después de guardar, comprobá el texto recargado. El formulario de aprobación es independiente: solo después de revisar su contenido, marcá la declaración de validación humana y presioná **Aprobar Oficialmente y Sellar Memoria Anual**.
5. Con estado **Aprobado Oficial**, usá **Descargar Memoria Oficial en PDF Foliado**.

**Resultado esperado:** guardar muestra confirmación sin aprobar ni habilitar PDF; aprobar es otra operación y habilita la descarga. No apruebes solo para guardar. Salir sin **Guardar Borrador (CU-53)** puede perder las correcciones. No se promete reapertura o reversión de una aprobación desde la pantalla.

**Si falla:** revisá año y texto no vacío; la declaración solo es necesaria para aprobar. Si el borrador cambió, recargá y compará antes de reenviar: no se sobrescribe una versión desactualizada. Un error de guardado no confirma una edición parcial. Si las cifras o afirmaciones no son comprobables, detené la aprobación y pedí revisión a Dirección. No agregues nombres, DNI ni información clínica innecesaria al texto.

### 12.3 Directora: descartar un borrador anual (CU-54)

Con el esquema CU54 desplegado, solo Dirección activa puede usar **Descartar Borrador (CU-54)** en un **Borrador Preliminar**. Indicá un motivo de 1 a 255 caracteres y enviá el formulario. Si el documento cambió, volvé a consultar el ejercicio antes de intentarlo nuevamente. La pantalla muestra la confirmación o el error real.

Se conserva el registro, sus textos almacenados y metadatos de aprobación; las correcciones todavía no aprobadas del otro formulario no se guardan al descartar. El estado **Descartado** muestra fecha, identificador del responsable y motivo, con un evento de auditoría. No permite aprobar ni regenerar, tampoco descartar una memoria aprobada. No existe reapertura ni generación de otra versión después del descarte: esa continuación requiere una decisión funcional futura. El descarte no envía correo ni invoca IA.

## 13. Parámetros y auditoría

### 13.1 Directora activa: quiero ajustar parámetros

1. Abrí **Parámetros**. Revisá con Dirección qué ajuste necesita cambiar y por qué.
2. Modificá únicamente los campos acordados. Hay plazos de vacante, terminal, seguros y disponibilidad; horarios y corte del comedor; faltas; tarifa; filas por página y opciones de IA.
3. Presioná **Guardar parámetros** y revisá los valores al volver.

**Resultado esperado:** valores guardados para sus usos futuros, no una reescritura de registros anteriores. Respetá los límites del formulario: filas 5–100, tiempo IA 1–300 segundos, terminal y seguro 1–365 días, anticipación de disponibilidad 1–9999 horas. Los horarios deben ser coherentes y no superponerse. No borres campos obligatorios: el aviso general sobre campos vacíos no los vuelve opcionales.

**Si falla:** `Parámetros inválidos. Revisá los valores y los horarios.` pide revisar los campos. `Los parámetros cambiaron. Recargá la página antes de guardar.` exige recargar y comparar, no sobrescribir a ciegas. Para salir sin guardar, usá Inicio. Cambiar un plazo no prueba que todos sus procesos automáticos estén activos.

### 13.2 Quiero consultar quién hizo un cambio

1. Con acceso de Dirección, abrí **Auditoría**.
2. Indicá **Usuario exacto**, **Acción exacta** o fechas **Desde / Hasta**; presioná **Filtrar**.
3. Elegí **Filas por página** (10, 20, 25, 50 o 100) y presioná **Filtrar**. Sin selección explícita se usa la configuración si coincide con esas opciones; en otro caso, 20. **Anterior / Siguiente** conserva filtros y tamaño; **Limpiar filtros** conserva solo el tamaño.
4. **Exportar PDF** descarga todo el conjunto filtrado, no solo la página, ordenado por fecha e identificador más recientes primero. Límite seguro: 1000 registros; si se supera, se rechaza sin truncar y debés acotar los filtros. El PDF A4 vertical es confidencial, de solo lectura y exclusivo del perfil SuperAdmin; protegé la descarga.

**Resultado esperado:** historial de eventos registrados. Es de consulta: no hay edición ni borrado. **Si no hay filas:** revisá escritura exacta y fechas; no concluyas que el hecho no ocurrió. Si faltan datos, escalá con la fecha y operación mínima necesarias, sin copiar información sensible de toda la tabla.

## 14. Si algo falla: detenerse, revisar y pedir ayuda

| Veo… | Qué hago sin arriesgar datos |
| --- | --- |
| `Solicitud inválida.` | Puede ser un formulario o sesión vencidos. Volvé a abrir la pantalla. Antes de reenviar una operación cuyo resultado desconocés, pedí comprobar si quedó guardada. |
| Acceso denegado o error 403 | Consultá a la Directora por función, estado y vínculo de la cuenta. No compartas usuarios ni cambies permisos por tu cuenta. |
| Conflicto o error 409 | Leé el mensaje: puede ser duplicado, cambio simultáneo, cupo, estado o regla de la tarea. Revisá los datos actuales antes de repetir. |
| Datos inválidos, error 400 o 422 | Revisá el campo señalado, DNI sin puntos, fechas y selección. No inventes valores para que acepte. |
| Página o registro no encontrado, error 404 | Volvé por Inicio o el padrón. Si sigue, informá la ruta sin datos personales; no pruebes identificadores de otras personas. |
| `Servicio temporalmente no disponible. Intentá nuevamente más tarde.` o error 500/503 | Detené escrituras. Avisá a Dirección o al soporte técnico designado por la institución. No se garantiza que una pantalla anterior refleje el estado actual. |
| Tiempo de espera agotado o conexión cortada después de confirmar | Resultado desconocido: **no repitas a ciegas**. Para fichaje, usá la contingencia; para otros guardados, pedí confirmar el estado antes de otro envío. |

**Para pedir ayuda:** comunicá tarea, hora aproximada, mensaje visible y si recibiste confirmación. Compartí solo la identificación mínima por un canal autorizado. No mandes contraseña, PIN, códigos de sesión, copia completa del legajo ni capturas con datos de terceros.

### Cuidar la información y reconocer lo pendiente

- Cerrá sesión y protegé las impresiones y descargas. No uses carpetas compartidas sin autorización ni envíes registros por cuentas personales.
- La leyenda **Red LAN Activa** de la cabecera no es una prueba técnica de conexión: si falla una operación, seguí el procedimiento de error.
- **Maquetas UI / PDF (4.5)** y el prototipo no sustituyen la aplicación ni prueban guardado. No uses una maqueta como constancia de una operación.
- No están disponibles el fichaje sin conexión con sincronización automática, autocompletado de aspirante del diseño, retiro con hora exacta, contador de presencia física ni selector de Desayuno/Almuerzo/Merienda. El total de asistencias no es un contador en vivo de personas presentes en el edificio.
- No se incluyen capturas nuevas ni capturas privadas en este manual. La [evidencia de presentación operativa](evidencias/operational-overview.md) describe capturas sintéticas disponibles y sus límites; no son registros productivos ni instrucciones para reutilizar identidades.

## 15. Alcance de esta guía

El manual describe tareas y resultados esperados del catálogo actual de **6 subsistemas, 12 módulos y 56 CU**. No certifica disponibilidad en toda instalación, aceptación institucional ni cierre global. La [documentación canónica](documentacion-proyecto.md) distingue requisitos, diseño, [estados CU/BM](backlog-maestro.md) y [evidencias](evidencias/README.md).

Cada tarea debe realizarse con permisos, esquema y servicios preparados por el responsable. Si una pantalla falla, solicitá soporte sin intervenir la base ni practicar con datos reales. Los resultados de pruebas, incidentes e historia se consultan en evidencias, no se interpretan como instrucciones de uso.

## 16. Dirección: consultar alertas de asistencia incompleta (CU51)

Al finalizar el horario configurado de cada turno, Dirección puede abrir `/alertas/asistencia-incompleta` para consultar las salas cuya carga de asistencia está incompleta. La alerta es neutral, no muestra infantes ni datos clínicos y nunca marca ausencias automáticamente.

## 17. Recuperar mi contraseña por correo (CU-03)

**Precondición:** usá la dirección institucional y tu DNI vinculado a una cuenta activa con correo registrado. No se ofrece una búsqueda pública que revele cuentas o correos: podés iniciar y restablecer solo con DNI. Las pantallas no piden correo; el sistema utiliza el registrado.

1. En **Iniciar sesión**, elegí **Olvidé mi contraseña** o abrí `/recuperar-contrasena` conservando el prefijo de la instalación (por ejemplo `/SGIEL`). Completá DNI de ocho dígitos sin puntos, incluidos ceros iniciales; presioná **Solicitar Código**.
2. Si el transporte aceptó el mensaje y se activó el código, aparece **Se envió un código al correo** seguido del correo parcialmente oculto, por ejemplo `fu***@example.test` (solo hasta dos caracteres antes de `***`, o uno si el nombre tiene un carácter). No se muestra el correo registrado completo; la aceptación no garantiza llegada a bandeja. En cualquier otro resultado aparece exactamente **Si los datos coinciden con una cuenta activa, recibirá un código en su correo**, sin correo, dominio ni confirmación de cuenta. El formulario conserva tu DNI sin guardarlo en el navegador: revisalo, no hace falta empezar desde cero. Si abrís el canje directamente en `/recuperar-contrasena/restablecer` (alias `/restablecer-contrasena`), completá los campos si están vacíos.
3. Seleccioná y copiá los seis dígitos grandes del correo recibido, incluidos ceros iniciales (también hay versión de texto plano). No hay botón de copiar ni enlace con el código. El restablecimiento pide DNI, código y nueva contraseña, nunca correo. Escribí la nueva contraseña y su confirmación; presioná **Actualizar Contraseña**. El código vale 15 minutos y se usa una sola vez. No compartas códigos ni contraseñas.
4. **Las contraseñas no coinciden** o **Mínimo 8 caracteres** permiten corregir sin consumir el código. Ante **El código ingresado es inválido o ha expirado**, podés elegir **Solicitar Código**. Cinco intentos de código incorrecto lo invalidan.
5. Al completar el cambio volvés a **Iniciar sesión**: no se inicia sesión automáticamente. Las sesiones vinculadas al hash anterior dejan de ser válidas. Este procedimiento no modifica el PIN ni sustituye el restablecimiento administrativo.

Se admiten tres solicitudes por cuenta y por IP cada 15 minutos. El límite, datos desconocidos/inactivos o distintos, fallo de entrega y activación perdida mantienen el aviso genérico sin máscara. Una solicitud posterior puede dejar sin efecto el código anterior; usá el más reciente recibido. Si no recibís correo, esperá y consultá a soporte sin enviar secretos.

### Dónde recibir el código

| Entorno preparado por el responsable | Pasos de la persona usuaria |
| --- | --- |
| Local Laragon, Mailpit/MailCatcher en `127.0.0.1:1025` | Consultá la bandeja local autorizada (Mailpit suele estar en `http://127.0.0.1:8025`) y copiá el código completo. No es la contraseña temporal de ocho dígitos. |
| Local, SMTP no disponible | El transporte intenta guardar el mensaje en `storage/mail_outbox/`. Solo el operador autorizado debe abrir el archivo privado desde el explorador/editor local, nunca mediante URL, y facilitar el código por un canal seguro. No publiques mensajes ni capturas. |
| SMTP institucional real configurado | Revisá tu bandeja y correo no deseado. La aplicación utiliza SMTP autenticado STARTTLS en puerto 587; no debés ingresar credenciales del proveedor en el formulario de recuperación. Ante fallo no hay fallback local de producción. |

El aviso local debe ser constante y no confirmar cuenta, mensaje ni entrega. Tener Mailpit abierto no lo convierte en destino del modo producción: este envía al correo registrado a través del proveedor institucional. Una configuración inválida (incluido el remitente) falla cerrado, sin intentar envío ni fallback de producción; solo el responsable debe revisarla privadamente. Si no hay mensaje o el código no funciona, no revises archivos ajenos ni cambies configuración: pedí ayuda. El responsable debe preparar el esquema y el transporte privado según la [guía de correo](email-integration.md); este manual no autoriza migraciones ni garantiza entrega institucional.
