# Cuentas de personal, interfaz y estado de infantes

Seguimiento documental de la cola ya autorizada por la persona solicitante; no constituye una solicitud de permiso futuro.
Cortes de fuente comprometidos; estado global parcial y verificación independiente no disponible. No modificar datos productivos.

## Specs

Las citas S1–S3 reproducen literalmente los bloques correspondientes de la solicitud completa conservada en L1.

**S1. Cuentas y restablecimiento**

> Te añado mas tareas a la cola :  Actúa como Desarrollador PHP Full-Stack Senior. En `C:\laragon\www\SGIEL`, mejora el alta y gestión de cuentas web del personal voluntario (`controllers/PersonnelController.php`, `models/PersonnelRegistry.php`, `views/personnel/create.php`, `views/personnel/edit.php` y `views/personnel/show.php` o ficha de detalle) cumpliendo estrictamente la lógica de S.G.I.E.L. y sin tocar datos productivos existentes:
>
> ### 1. Desglose Automático de Credenciales Web según el Rol (`views/personnel/create.php` y `edit.php`)
> - En el formulario de **Nuevo / Editar Personal Voluntario**:
>   - Agrega un bloque **"Credenciales de Acceso Web (Solo Directora y Auxiliar de Sala)"** que se muestre dinámicamente con JavaScript (y accesible sin JS) **únicamente** cuando la función/rol seleccionado sea **`Directora`** o **`Auxiliar de Sala`**, y se oculte para `Cocina y Comedor`, `Mantenimiento y Limpieza` o `Gabinete Profesional`.
>   - **Autocompletado por defecto `nombre.apellido`:** Al escribir `Nombre` y `Apellido`, autocompleta automáticamente el campo `username` con formato `nombre.apellido` en minúsculas, sin tildes ni caracteres especiales (ej. `andrea.motta`), permitiendo editarlo si se desea. Si el `username` ya existe en `usuario`, el backend agrega un sufijo numérico (`andrea.motta2`).
>   - Incluye campos para **Correo electrónico** (para recuperación OTP `CU-03`) y **Contraseña inicial** (con botón de "Generar clave segura" o ingreso manual mínimo 8 caracteres).
>   - En `PersonnelController` / `PersonnelRegistry`, guarda en una transacción atómica el registro en `personal_voluntario` y, si corresponde al rol, crea el registro en `usuario` (`password_hash` con `PASSWORD_DEFAULT`), vincula `personal_voluntario.id_usuario`, y registra la acción en `log_auditoria`.
>
> ### 2. Activar y Completar el Botón `Restablecer cuenta web` en la Ficha de Personal
> - En la vista de ficha de personal (`image_ac953a.jpg`), haz que el botón **`Restablecer cuenta web`** funcione en ambos escenarios:
>   1. **Si el colaborador tiene rol `Directora` o `Auxiliar de Sala` y aún no tiene cuenta web (`id_usuario IS NULL`):** Al pulsar `Restablecer cuenta web` (o desde un modal de confirmación), crea automáticamente su cuenta `nombre.apellido`, genera una contraseña temporal segura, la vincula a `personal_voluntario.id_usuario`, registra en `log_auditoria` y muestra un banner claro en pantalla con el **Usuario (`nombre.apellido`)** y la **Contraseña temporal** para entregársela.
>   2. **Si ya tiene cuenta web (`id_usuario IS NOT NULL`):** Genera una nueva contraseña temporal, actualiza `usuario.password_hash`, registra el blanqueo administrativo (`CU-03`) en `log_auditoria` y muestra en pantalla el usuario y la nueva contraseña temporal.
>   3. **Si su función es operativa (`Cocina y Comedor`, `Mantenimiento y Limpieza`):** Oculta el botón `Restablecer cuenta web` (ya que esos perfiles operan únicamente con `Regenerar PIN de fichaje` en la terminal táctil).
> - Muestra en la tarjeta de la ficha de personal el **Usuario web asignado** (ej. `@andrea.motta` o `Sin cuenta web asignada`) junto a su función.
>
> ### Verificación Final
> - Ejecuta `php -l` en todos los archivos PHP modificados y comprueba que no haya errores de sintaxis. Lista los archivos modificados y cómo quedó el flujo para `Motta, Andrea`.

**S2. Interfaz de personal**

> Actúa como Desarrollador Frontend Senior y Especialista UI/UX. Mejora la interfaz del módulo de Personal Voluntario (`views/personnel/index.php`, `public/assets/css/style.css` y el modal de ficha en `controllers/PersonnelController.php` / `views/personnel/`) en `C:\laragon\www\SGIEL`, manteniendo intactas las rutas, formularios POST y tokens CSRF:
>
> ### 1. Mini-Calendario de "Disponibilidad semanal" y Botones de Filtro por Día (`views/personnel/index.php`)
> - **Barra de botones rápidos de día:** Encima de la tabla (junto al contador `Total: N`), agrega una barra de píldoras clicables (`Todos`, `Lunes`, `Martes`, `Miércoles`, `Jueves`, `Viernes`) que envíen el filtro `dia` al listado para filtrar rápidamente quién puede cubrir un día específico.
> - **Insignias visuales tipo calendario en cada fila:** Reemplaza el texto corrido de la columna `Disponibilidad semanal` por una grilla horizontal compacta de 5 píldoras (`L`, `M`, `X`, `J`, `V`):
>   - Si la persona tiene disponibilidad ese día, resalta la píldora en verde institucional (`#E8F5E9` / borde `#2E7D32` en claro; `#143322` / borde `#34D399` en oscuro) mostrando el turno (`M`, `T` o `M·T`) y el detalle completo en el atributo `title`.
>   - Si no tiene disponibilidad ese día, muéstrala tenue/inactiva.
>   - Si no tiene ningún día cargado, conserva la insignia `No cargada`.
>
> ### 2. Unificar Columna "Acciones" en Una Sola Línea con Iconos Simbólicos (`views/personnel/index.php` y `style.css`)
> - Evita que los botones se partan en letras verticales (`word-break` / ancho insuficiente).
> - En la columna `Acciones`, aplica `white-space: nowrap; display: flex; align-items: center; gap: 0.4rem; justify-content: flex-end;` y deja únicamente 3 controles limpios:
>   1. Botón compacto **`Ver ficha`** (con icono de ojo, sin salto de línea) que abre el modal completo del colaborador.
>   2. Botón de icono simbólico **`Editar`** (icono lápiz, `width: 34px; height: 34px;`, `title="Editar datos"`).
>   3. Botón de icono simbólico **`Dar de baja`** (icono usuario-menos, `width: 34px; height: 34px;`, `title="Dar de baja"`).
>
> ### 3. Enriquecer el Modal "Ficha del Colaborador"
> - Dentro del modal de Ficha del Colaborador:
>   - Agrega el campo **Usuario Web** (mostrando `@username` si tiene cuenta vinculada en `usuario`, o `Sin cuenta web` si no corresponde/no está creada).
>   - Muestra la **Disponibilidad Semanal** usando las mismas 5 píldoras visuales (`L`, `M`, `X`, `J`, `V` con sus turnos `Mañana` / `Tarde`).
>   - Agrega el botón **`Editar datos`** en el pie del modal junto a **`Regenerar PIN`**, **`Restablecer cuenta web`** (visible solo para `Directora` y `Auxiliar de Sala`) y **`Cerrar`**.
>
> Ejecuta `php -l` en todos los archivos PHP modificados y confirma que no haya errores de sintaxis.

**S3. Estado de infantes**

> Actúa como Desarrollador PHP Full-Stack Senior y Especialista UI/UX. Realiza las siguientes mejoras en el módulo de Gestión de Infantes (`controllers/InfantController.php`, `views/infantes/index.php` y `public/assets/css/style.css`) en `C:\laragon\www\SGIEL`, manteniendo intactos el borrado lógico (Ley N° 26.529), los triggers de integridad, el registro en `log_auditoria` y la protección CSRF:
>
> ### 1. Eliminar Pantalla Blanca tras Actualizar Estado / Baja (`controllers/InfantController.php`)
> - Localiza el método que responde `"Se actualizaron 1 expedientes exitosamente."` en texto plano (`echo` / salida cruda sin layout).
> - Reemplázalo por una redirección limpia (`header('Location: ...')` con `exit`) de vuelta a `/infantes` (o a la URL de retorno preservando filtros), enviando el mensaje de confirmación mediante la sesión flash del sistema (`$_SESSION['flash_success']`) para que se muestre dentro del diseño institucional con alerta verde.
>
> ### 2. Nuevo Modal Individual de Baja Lógica / Reactivación de Infante (`CU-26`)
> - Agrega un modal limpio y accesible (**"Gestionar Estado / Baja Lógica del Expediente"**) que permita a la Directora (`SuperAdmin`) dar de baja lógica o reactivar a **un infante individual** sin depender de la barra de operaciones en lote (`CU-27`):
>   - **Disparadores del modal:**
>     1. Un botón directo de acción rápida en cada fila de la tabla de infantes (`title="Dar de baja / Cambiar estado"`).
>     2. Un botón **`Baja Lógica`** (o **`Reactivar`** si ya está inactivo) en la barra de acciones inferior del modal **"Ficha preventiva - Padrón de infantes"** (junto a *Abrir Legajo*, *Ficha Médica*, *Editar* y *Matricular*).
>   - **Contenido del modal individual:**
>     - Muestra el nombre completo del infante, su DNI y su salita/turno actual.
>     - Advierte brevemente que la baja es **lógica (no destructiva)** conforme a la Ley N° 26.529, conserva su historial clínico y libera automáticamente su cupo en la salita actual.
>     - Incluye un campo de **Motivo institucional** (ej. *Egreso / Cambio de domicilio / Solicitud del tutor*) que se graba en `log_auditoria` al confirmar.
>   - Mantiene oculto este botón/modal cuando el rol activo sea `Auxiliar de Sala`.
>
> ### 3. Limpiar Botones de la Columna "Acciones" en `views/infantes/index.php`
> - Evita que las palabras de los botones de acción se partan en dos renglones (`Fi-cha`, `Mé-dica`, `Edi-tar`, `Cus-todia`).
> - Aplica `white-space: nowrap; display: flex; align-items: center; gap: 0.35rem;` y reemplaza las etiquetas partidas por botones compactos con icono simbólico y `title` descriptivo en una sola línea:
>   - **`👁 Ficha`** (abre el modal de Ficha preventiva)
>   - **`🩺`** (`title="Ficha Médica 3FN"`, solo Directora)
>   - **`✏️`** (`title="Editar expediente"`, solo Directora)
>   - **`🛡️`** (`title="Consultar custodia"`, solo Directora)
>   - **`🚫` / `♻️`** (`title="Baja lógica / Reactivar"`, abre el nuevo modal individual, solo Directora)
>
> Ejecuta `php -l` en todos los archivos PHP modificados y confirma que no existan errores de sintaxis.

## Tasks

| ID | Alcance | Estado |
|---|---|---|
| T1 | S1: credenciales, creación y restablecimiento de cuentas de personal. | Parcial: commit `42a5917398e0829da442cf0074dca5da094f3343`, revisión nativa aprobada con acuse; subsisten límites de sufijos, carga de helper y verificación integral. |
| T2 | S2: filtros, disponibilidad, acciones y ficha de personal; coordinar con T1. | Parcial: commit `9f3338281f4cca7edd6c7686439a5b3424d98a9d`, revisión nativa aprobada con acuse; subsisten dudas de elegibilidad duplicada y disponibilidad malformada. |
| T3 | S3: redirección, gestión individual de estado y acciones de infantes; coordinar CSS compartido con T2. | Parcial: sucesor `review-34e716f2f92819fa` aprobado con acuse y autoridad consumida; la parada anterior es histórica. Pendiente navegación de filtros en navegador y verificación independiente e integral. |
| T4 | S1, S2 y S3: verificación funcional y `php -l` de todos los PHP modificados; listar archivos y flujo de Motta, Andrea. | Parcial: pruebas frescas y lint informados por el padre; verificador independiente indisponible sin reintento, integración y concurrencia sin verificar. |

## Log

L19. T3/S3: recuperación nativa autorizada por `naila.lesiw` del linaje `review-8dfa2e51f53eb7dc` al sucesor `review-34e716f2f92819fa`; candidato congelado `sha256:362bfe484081e55391681956688031b40ad576ed99b67f3d63ad912a61b89f9a`, rango `9f3338281f4cca7edd6c7686439a5b3424d98a9d`–`8e3f86d`, aprobado con acuse y autoridad consumida, revisión `28f4e2e3eec4d534ba739c902d9ab930e5c684b1f4970d35ca36ce00a1058a03`. La parada de L18 queda histórica. Observaciones no bloqueantes sin corrección ofrecida: validación de motivo duplicada y navegación PRG que no aplica filtros en navegador; detalle literal en `docs/evidencias/review-slices-status.md`. No se autoriza corregirlas ahora. Verificador independiente indisponible; producción y concurrencia MySQL no certificadas; estado global parcial.

L18. Usuario: «continua». Continuación real y disposición de los cinco cortes, pruebas frescas y parada nativa de infantes registradas en `docs/evidencias/review-slices-status.md`. S1–S3 y T4 no se declaran completos.

L17. Contexto documental para cortes menores T2/S2 y T3/S3: `docs/evidencias/personnel-calendar-slice.md` y `docs/evidencias/infant-state-slice.md`. Los commits anuales `5759093` y visual `8319a85` fueron aprobados; cuentas `42a5917` fue aprobado en `review-ed167ab90d32316e` con observaciones, sin activar corrección. El verificador independiente sigue indisponible y no se reintenta; se mantiene la parada del candidato original y solo se continúa mediante commits menores. La evidencia y la tarea global siguen parciales.

L16. Continuación humana autorizada mediante división en unidades menores; siguiente candidato pendiente: cuentas web T1 S1, documentado en `docs/evidencias/personnel-web-accounts-slice.md`. Los commits anuales `5759093` y `8319a85` fueron revisados y aprobados. Se mantiene la parada del candidato original sobredimensionado, sin reintento; T1 y la tarea global siguen parciales, sin declaración de finalización.

L15. Cierre documental T4 S1–S3: estado global PARCIAL, no aprobado. Verificador independiente `mx1e1ybl-z-3ji2` agotó 30 minutos esperando acceso fuera del worktree, sin veredicto; no reintentar. Native START rechazó `lens_context_budget_exceeded` antes de crear autoridad para el candidato SHA-256 `82c9a39e680a730c9b6f31c3c559d0f1f14d631ad791fc0c99559813b0b03084`: sin linaje ni aprobación. Parada explícita del candidato original; continuación solo mediante commits más pequeños. HEAD `410ad20`, ningún commit ni publicación. Ver evidencia para pruebas, límites y lista de fuentes.

L14. T2 S2 parcial: corregida especificidad frente a `.operational-shell .btn` (44px); navegador real RED 34×44, GREEN 34×34 y tres temas, modal y filtros; prueba estructural 18/18 y lint PHP sin errores. Persisten límites de fixture, filas inactivas y revisión; ver evidencia.

L13. T3 S3.2 parcial: reactivación individual HTTP y repetición obsoleta en SQLite sintético; `php tests/infant-archival-http.php` exit 0, CHECKS 46; lint de test y fixture exit 0. Matrícula, cupo, auditoría, historial, redirect y rechazo sin cambios comprobados; faltan negativas adicionales, carreras y revisión. Ver evidencia.

L12. T1 S1 parcial: HTTP aislado GET y POST de creación de cuenta faltante, sesión y CSRF reales; 6 comprobaciones y lint de test/fixture exit 0. Controlador inyectado, no front controller ni autenticación real; no demuestra cobertura completa. Ver evidencia.

L11. T3 S3.2 parcial: HTTP individual Directora y Auxiliar agregados; `php tests/infant-archival-http.php` exit 0, CHECKS 44; lint de prueba y router exit 0. Motivo auditado, cupo liberado, redirect y rechazo sin cambios comprobados en SQLite temporal; faltan reactivación, negativas adicionales, carreras y revisión. Ver evidencia.

L10. T2 S2: calendario reutilizado en tabla/modal, filtros de día y acciones compactas. Prueba de vista real RED 1 fallo y GREEN 18/18; regresiones 57/57 y 142/142, lint PHP sin errores. Sin prueba visual de navegador; controles de baja/edición siguen ocultos en filas inactivas como antes. Ver evidencia.

L9. T3 parcial S3.2–3: modal y acciones compactas; RED/GREEN vista sintética 2 fallos/5 y 5/5; regresiones SQLite archival 4, HTTP 42, batch 63, defensa 31. Faltan pruebas públicas del nuevo flujo, escape, carreras y diferencial; ver evidencia.

L8. T3 parcial S3.1: respuesta de lote ahora PRG 303 con flash; filtros locales permitidos, alerta consumida una vez. HTTP SQLite aislado 63 comprobaciones; RED previo por respuesta cruda. Faltan modal individual y acciones S3.2–3; ver evidencia.

L7. T1 parcial: corregido falso positivo XSS del test de edición, 57/57; pruebas sintéticas y regresiones pasan. UI usa Chromium real con DOM sintético; CSRF antes de selección de función confirmado por inspección solamente. Falta crear y ejecutar fixture HTTP real y cubrir los flujos públicos; ver evidencia. No cerrar T1.

L6. T1 parcial: formularios y generador JS integrados; RED/GREEN navegador observado. Falta prueba HTTP pública, cobertura sin JS y resolución de regresión de edición: test existente rechaza el nuevo script externo. MySQL único sin verificar. Ver evidencia; no cerrar T1.

L5. T1 parcial: fixture actor corregido conforme al esquema canónico, 43/43; edición de credenciales RED 1/12, GREEN 12/12 para actualización y hash preservado. Falta integración de formulario y pruebas completas de edición; no cerrar T1.

L4. T1 restablecimiento parcial: controlador y formulario integrados, roles elegibles y usuario visible en modal; prueba sintética del controlador RED 3 fallos, GREEN 8 comprobaciones. La regresión actor falla 5/43: fixture usa rol no canónico `Auxiliar` y carece de `username`; queda fuera de las superficies autorizadas. Falta prueba pública HTTP completa y edición; no cerrar T1.

L3. T1 parcial: creación de cuenta faltante agregada al modelo de restablecimiento usando email suministrado y helper compartido; RED sintético 1 fallo, GREEN 2 comprobaciones. Falta integrar controlador y formularios, edición, visibilidad por rol y pruebas públicas negativas/atómicas. No cerrar T1.

L2. T1 alta web: implementación parcial en revisión; no cerrar T1. Prueba sintética inicial RED (sin cuenta vinculada), luego GREEN (1 comprobación). Falta cobertura pública de validación, rollback, concurrencia, roles canónicos y formulario; también revisar colisiones bajo MySQL y compatibilidad de `PersonnelRegistration::create`. Edición/restablecimiento quedan para unidades posteriores. Baseline previa comunicada: `urgent-defense-http.php` comprobaciones 30/31 fallaron por igualdad exacta de HTML tras solicitudes denegadas; no se reejecutó ni modificó en esta unidad.

L1. Solicitud completa literal:

Te añado mas tareas a la cola :  Actúa como Desarrollador PHP Full-Stack Senior. En `C:\laragon\www\SGIEL`, mejora el alta y gestión de cuentas web del personal voluntario (`controllers/PersonnelController.php`, `models/PersonnelRegistry.php`, `views/personnel/create.php`, `views/personnel/edit.php` y `views/personnel/show.php` o ficha de detalle) cumpliendo estrictamente la lógica de S.G.I.E.L. y sin tocar datos productivos existentes:

### 1. Desglose Automático de Credenciales Web según el Rol (`views/personnel/create.php` y `edit.php`)
- En el formulario de **Nuevo / Editar Personal Voluntario**:
  - Agrega un bloque **"Credenciales de Acceso Web (Solo Directora y Auxiliar de Sala)"** que se muestre dinámicamente con JavaScript (y accesible sin JS) **únicamente** cuando la función/rol seleccionado sea **`Directora`** o **`Auxiliar de Sala`**, y se oculte para `Cocina y Comedor`, `Mantenimiento y Limpieza` o `Gabinete Profesional`.
  - **Autocompletado por defecto `nombre.apellido`:** Al escribir `Nombre` y `Apellido`, autocompleta automáticamente el campo `username` con formato `nombre.apellido` en minúsculas, sin tildes ni caracteres especiales (ej. `andrea.motta`), permitiendo editarlo si se desea. Si el `username` ya existe en `usuario`, el backend agrega un sufijo numérico (`andrea.motta2`).
  - Incluye campos para **Correo electrónico** (para recuperación OTP `CU-03`) y **Contraseña inicial** (con botón de "Generar clave segura" o ingreso manual mínimo 8 caracteres).
  - En `PersonnelController` / `PersonnelRegistry`, guarda en una transacción atómica el registro en `personal_voluntario` y, si corresponde al rol, crea el registro en `usuario` (`password_hash` con `PASSWORD_DEFAULT`), vincula `personal_voluntario.id_usuario`, y registra la acción en `log_auditoria`.

### 2. Activar y Completar el Botón `Restablecer cuenta web` en la Ficha de Personal
- En la vista de ficha de personal (`image_ac953a.jpg`), haz que el botón **`Restablecer cuenta web`** funcione en ambos escenarios:
  1. **Si el colaborador tiene rol `Directora` o `Auxiliar de Sala` y aún no tiene cuenta web (`id_usuario IS NULL`):** Al pulsar `Restablecer cuenta web` (o desde un modal de confirmación), crea automáticamente su cuenta `nombre.apellido`, genera una contraseña temporal segura, la vincula a `personal_voluntario.id_usuario`, registra en `log_auditoria` y muestra un banner claro en pantalla con el **Usuario (`nombre.apellido`)** y la **Contraseña temporal** para entregársela.
  2. **Si ya tiene cuenta web (`id_usuario IS NOT NULL`):** Genera una nueva contraseña temporal, actualiza `usuario.password_hash`, registra el blanqueo administrativo (`CU-03`) en `log_auditoria` y muestra en pantalla el usuario y la nueva contraseña temporal.
  3. **Si su función es operativa (`Cocina y Comedor`, `Mantenimiento y Limpieza`):** Oculta el botón `Restablecer cuenta web` (ya que esos perfiles operan únicamente con `Regenerar PIN de fichaje` en la terminal táctil).
- Muestra en la tarjeta de la ficha de personal el **Usuario web asignado** (ej. `@andrea.motta` o `Sin cuenta web asignada`) junto a su función.

### Verificación Final
- Ejecuta `php -l` en todos los archivos PHP modificados y comprueba que no haya errores de sintaxis. Lista los archivos modificados y cómo quedó el flujo para `Motta, Andrea`.;Actúa como Desarrollador Frontend Senior y Especialista UI/UX. Mejora la interfaz del módulo de Personal Voluntario (`views/personnel/index.php`, `public/assets/css/style.css` y el modal de ficha en `controllers/PersonnelController.php` / `views/personnel/`) en `C:\laragon\www\SGIEL`, manteniendo intactas las rutas, formularios POST y tokens CSRF:

### 1. Mini-Calendario de "Disponibilidad semanal" y Botones de Filtro por Día (`views/personnel/index.php`)
- **Barra de botones rápidos de día:** Encima de la tabla (junto al contador `Total: N`), agrega una barra de píldoras clicables (`Todos`, `Lunes`, `Martes`, `Miércoles`, `Jueves`, `Viernes`) que envíen el filtro `dia` al listado para filtrar rápidamente quién puede cubrir un día específico.
- **Insignias visuales tipo calendario en cada fila:** Reemplaza el texto corrido de la columna `Disponibilidad semanal` por una grilla horizontal compacta de 5 píldoras (`L`, `M`, `X`, `J`, `V`):
  - Si la persona tiene disponibilidad ese día, resalta la píldora en verde institucional (`#E8F5E9` / borde `#2E7D32` en claro; `#143322` / borde `#34D399` en oscuro) mostrando el turno (`M`, `T` o `M·T`) y el detalle completo en el atributo `title`.
  - Si no tiene disponibilidad ese día, muéstrala tenue/inactiva.
  - Si no tiene ningún día cargado, conserva la insignia `No cargada`.

### 2. Unificar Columna "Acciones" en Una Sola Línea con Iconos Simbólicos (`views/personnel/index.php` y `style.css`)
- Evita que los botones se partan en letras verticales (`word-break` / ancho insuficiente).
- En la columna `Acciones`, aplica `white-space: nowrap; display: flex; align-items: center; gap: 0.4rem; justify-content: flex-end;` y deja únicamente 3 controles limpios:
  1. Botón compacto **`Ver ficha`** (con icono de ojo, sin salto de línea) que abre el modal completo del colaborador.
  2. Botón de icono simbólico **`Editar`** (icono lápiz, `width: 34px; height: 34px;`, `title="Editar datos"`).
  3. Botón de icono simbólico **`Dar de baja`** (icono usuario-menos, `width: 34px; height: 34px;`, `title="Dar de baja"`).

### 3. Enriquecer el Modal "Ficha del Colaborador"
- Dentro del modal de Ficha del Colaborador:
  - Agrega el campo **Usuario Web** (mostrando `@username` si tiene cuenta vinculada en `usuario`, o `Sin cuenta web` si no corresponde/no está creada).
  - Muestra la **Disponibilidad Semanal** usando las mismas 5 píldoras visuales (`L`, `M`, `X`, `J`, `V` con sus turnos `Mañana` / `Tarde`).
  - Agrega el botón **`Editar datos`** en el pie del modal junto a **`Regenerar PIN`**, **`Restablecer cuenta web`** (visible solo para `Directora` y `Auxiliar de Sala`) y **`Cerrar`**.

Ejecuta `php -l` en todos los archivos PHP modificados y confirma que no haya errores de sintaxis.;Actúa como Desarrollador PHP Full-Stack Senior y Especialista UI/UX. Realiza las siguientes mejoras en el módulo de Gestión de Infantes (`controllers/InfantController.php`, `views/infantes/index.php` y `public/assets/css/style.css`) en `C:\laragon\www\SGIEL`, manteniendo intactos el borrado lógico (Ley N° 26.529), los triggers de integridad, el registro en `log_auditoria` y la protección CSRF:

### 1. Eliminar Pantalla Blanca tras Actualizar Estado / Baja (`controllers/InfantController.php`)
- Localiza el método que responde `"Se actualizaron 1 expedientes exitosamente."` en texto plano (`echo` / salida cruda sin layout).
- Reemplázalo por una redirección limpia (`header('Location: ...')` con `exit`) de vuelta a `/infantes` (o a la URL de retorno preservando filtros), enviando el mensaje de confirmación mediante la sesión flash del sistema (`$_SESSION['flash_success']`) para que se muestre dentro del diseño institucional con alerta verde.

### 2. Nuevo Modal Individual de Baja Lógica / Reactivación de Infante (`CU-26`)
- Agrega un modal limpio y accesible (**"Gestionar Estado / Baja Lógica del Expediente"**) que permita a la Directora (`SuperAdmin`) dar de baja lógica o reactivar a **un infante individual** sin depender de la barra de operaciones en lote (`CU-27`):
  - **Disparadores del modal:**
    1. Un botón directo de acción rápida en cada fila de la tabla de infantes (`title="Dar de baja / Cambiar estado"`).
    2. Un botón **`Baja Lógica`** (o **`Reactivar`** si ya está inactivo) en la barra de acciones inferior del modal **"Ficha preventiva - Padrón de infantes"** (junto a *Abrir Legajo*, *Ficha Médica*, *Editar* y *Matricular*).
  - **Contenido del modal individual:**
    - Muestra el nombre completo del infante, su DNI y su salita/turno actual.
    - Advierte brevemente que la baja es **lógica (no destructiva)** conforme a la Ley N° 26.529, conserva su historial clínico y libera automáticamente su cupo en la salita actual.
    - Incluye un campo de **Motivo institucional** (ej. *Egreso / Cambio de domicilio / Solicitud del tutor*) que se graba en `log_auditoria` al confirmar.
  - Mantiene oculto este botón/modal cuando el rol activo sea `Auxiliar de Sala`.

### 3. Limpiar Botones de la Columna "Acciones" en `views/infantes/index.php`
- Evita que las palabras de los botones de acción se partan en dos renglones (`Fi-cha`, `Mé-dica`, `Edi-tar`, `Cus-todia`).
- Aplica `white-space: nowrap; display: flex; align-items: center; gap: 0.35rem;` y reemplaza las etiquetas partidas por botones compactos con icono simbólico y `title` descriptivo en una sola línea:
  - **`👁 Ficha`** (abre el modal de Ficha preventiva)
  - **`🩺`** (`title="Ficha Médica 3FN"`, solo Directora)
  - **`✏️`** (`title="Editar expediente"`, solo Directora)
  - **`🛡️`** (`title="Consultar custodia"`, solo Directora)
  - **`🚫` / `♻️`** (`title="Baja lógica / Reactivar"`, abre el nuevo modal individual, solo Directora)

Ejecuta `php -l` en todos los archivos PHP modificados y confirma que no existan errores de sintaxis.;
