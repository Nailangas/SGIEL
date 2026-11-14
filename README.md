# SGIEL

### Restablecimiento administrativo de cuenta web

La Directora activa puede restablecer cuentas web activas vinculadas a personal activo desde la ficha. Se emite una contraseña temporal una sola vez, se exige su cambio y se invalidan las sesiones previas. No hay rotación anual automática. Ver [funcionamiento y despliegue](docs/evidencias/restablecimiento-cuenta-web.md); la migración 006 está preparada, no aplicada.

### CU03 — regeneración administrativa de PIN (parcial)

La Directora activa con rol SuperAdmin puede abrir `GET /personal/pin?id=...` desde la ficha de personal activo y confirmar por `POST /personal/pin` con CSRF un PIN de cuatro dígitos ASCII ingresado o generado explícitamente. Se muestra solo en la respuesta exitosa sin caché; no se guarda en sesión ni auditoría. Se almacena con `password_hash(PASSWORD_DEFAULT)`, compatible con la verificación del fichaje; actualización y auditoría son atómicas. PIN o modalidad inválidos responden 422; CSRF inválido 403; identificador inválido 400, personal inexistente 404 e inactivo 409. Fallos de servicio responden 503 genérico. El restablecimiento de contraseña por correo queda pendiente.

Antes de desplegar se requiere que un administrador verifique y, si corresponde, aplique la migración existente `database/migrations/002_personnel_pin_hash.sql`: el esquema legado `CHAR(4)` no admite hashes. No se ejecutó la migración ni se verificaron escrituras o concurrencia en MySQL.

### CU25 — observaciones pedagógicas

Desde el legajo, `/infantes/observaciones?id=...` permite leer y registrar observaciones a la Directora activa y a auxiliares de sala activas vinculadas como tales; otros usuarios no tienen acceso. El POST requiere CSRF y usa el autor de la sesión y fecha de la base. El texto admite párrafos y tabulaciones, UTF-8 válido, hasta 2000 caracteres (límite técnico); texto vacío o con controles no admitidos responde 422 `Observación inválida.`. ID inválido responde 400 y el infante inexistente 404. El historial se pagina en orden cronológico; no hay rutas para editar o eliminar. La auditoría registra identificadores, no el texto.

La migración aditiva `database/migrations/004_observacion_pedagogica.sql` debe aplicarse manualmente solo después de verificar respaldo y permisos efectivos; no fue aplicada ni se verificó MySQL. No se afirma disponibilidad de la tabla en el despliegue actual.

### CU25 — modificación de infantes (parcial)

Desde la búsqueda CU18, la Directora activa puede acceder a `/infantes/editar?id=...` y modificar DNI, nombre, apellido, fecha de nacimiento, escuela de contraturno y tutor existente. El POST a `/infantes/editar` requiere CSRF; valida datos y DNI único y registra los cambios antes/después en auditoría de forma transaccional. Datos inválidos o DNI duplicado responden 422 (`Datos inválidos o DNI ya registrado. Revisá los campos.`); identificador inválido 400 y registro inexistente 404. No modifica estado, matrícula ni datos médicos. Las observaciones pedagógicas quedan pendientes de una decisión sobre almacenamiento aprobado; CU25 no está completo.


### Registro de sala o taller (CU-21)

La Directora activa vinculada puede listar y registrar espacios en `GET/POST /salas/alta`; POST exige CSRF. Nombre obligatorio de hasta 80 caracteres sin controles, tipo Salita Maternal, Apoyo Escolar o Taller Comunitario, turno Mañana o Tarde y cupo entero de 1 a 2147483647. El formulario ayuda con esas restricciones y el servidor las valida; datos inválidos devuelven 422 «Datos inválidos. Revisá los campos.», CSRF inválido 403 «Solicitud inválida.». Apoyo Escolar se guarda como `Taller Apoyo Escolar`, y Mañana como `Manana`, según el esquema físico. El cupo disponible inicial iguala al máximo; el alta y la auditoría `RegistrarSala` se confirman o revierten juntas. No se impone unicidad ni se registran edades adicionales. El acceso requiere SuperAdmin y Directora activa. Requiere permisos mínimos SELECT/INSERT en las columnas de `espacio_formativo` utilizadas e INSERT de auditoría; no se han verificado escrituras MySQL ni permisos en producción.

### CU20 — modificación de tutor (parcial)

La Directora activa abre `GET /tutores/editar?id=N` desde el padrón y envía `POST /tutores/editar` con id y CSRF para modificar DNI, nombre, apellido, parentesco, WhatsApp y domicilio. El DNI requiere entre 1 y 15 dígitos ASCII y debe ser único; datos inválidos o DNI duplicado devuelven 422 «Datos inválidos o DNI ya registrado. Revisá los campos.». La corrección conserva la identidad y los vínculos de infantes, sin fusionar tutores. Identificador inválido devuelve 400, tutor inexistente 404 y CSRF inválido 403; fallo de servicio 503. Los cambios y su auditoría antes/después son atómicos; una operación sin cambios no agrega auditoría. Escrituras MySQL y diferencial histórico de búsqueda no verificados.

### Registro de tutor responsable (CU-19)

La Directora activa vinculada a su cuenta puede listar y buscar por DNI tutores en `GET /tutores/alta`, y registrarlos mediante `POST /tutores/alta` con CSRF. Se requieren DNI, nombre, apellido, parentesco, WhatsApp válido y domicilio o barrio. El DNI duplicado o los datos inválidos reciben HTTP 422: «Datos inválidos o DNI ya registrado. Revisá los campos.»; no se modifica el tutor existente. El alta y su auditoría son atómicas. El alta no vincula automáticamente infantes ni crea una cuenta de acceso; un mismo tutor puede reutilizarse para hermanos en los flujos existentes.

### Consulta de custodia (CU-29, parcial)

Desde la búsqueda de infantes, la Directora activa vinculada a su cuenta puede consultar una fecha y turno. La consulta se registra en auditoría. Las matrículas inactivas del ciclo también se consideran: no existe fecha de baja y no se puede probar que estuvieran vigentes ese día. La asignación es la actualmente registrada para esa fecha y turno y puede haber sido reemplazada; no es un historial inmutable. Las jornadas se muestran por fecha, sin atribuirlas a un turno. El registro de asistencia no identifica al usuario que la cargó; se muestra «No consta en los registros disponibles». Por estas limitaciones la consulta no satisface íntegramente la trazabilidad histórica de CU-29. — Sprint 1

Native PHP MVC application: front controller, web login/logout, and role-based access.
Requires PHP 8.2+ with PDO MySQL and sessions, MySQL 8.0+, and Apache with mod_rewrite/AllowOverride All, or the PHP development server.

## Post-Esqueleto: Dompdf, Cronjobs nocturnos y Memoria Anual con IA (Ollama)

- **Generador PDF descargable (`Dompdf`, CU-17 y CU-43)**: Servicio nativo `PdfService` que emite documentos PDF en formato A4 vertical con descarga directa (`application/pdf`).
- **Cronjob nocturno automatizado (`bin/cron.php`, CU-38, CU-39, CU-40, CU-41)**:
  - CU-40: Marca automáticamente a las 23:59 hs como `'Inconclusa'` toda jornada que haya quedado abierta sin fichaje de salida.
  - CU-38: Emite alertas preventivas de `'Vencimiento Seguro EBY'` para pólizas y certificados a 7 días de vencer.
  - CU-39: Emite alerta de `'Inasistencia Reiterada Infante'` para niños con ausencias acumuladas según el límite configurado en `parametro_sistema`.
  - CU-41: Controla expiración de vacantes en lista de espera (72 horas) y dispara el efecto dominó FIFO hacia el siguiente aspirante.
- **Memoria Anual con IA Local Ollama (`GET /memoria-anual`, CU-42 y CU-43)**: Recopila métricas estadísticas del año y genera el borrador mediante la API local de Ollama en `http://127.0.0.1:11434/api/generate` (con fallback de alta fidelidad si el servicio no está corriendo). La Directora revisa y corrige manualmente el borrador y debe marcar la declaración jurada de validación humana; solo esa afirmación explícita sella el documento en estado `'Aprobado Oficial'` y habilita su descarga en PDF foliado.

## CU-31 a CU-35 Ficha médica infantil en 3FN y CU-37 Pólizas de seguro EBY

- **Ficha médica fraccionada (`GET /infantes/medica?id=N`)**:
  - `ficha_medica` (CU-31): Grupo sanguíneo, factor RH, peso, talla, derivaciones al CAPS Nº 23 o Escuela Especial Nº 45.
  - `vacuna_infante` (CU-32): Carnet de vacunación digital (dosis y estado de aplicación).
  - `alergia_infante` (CU-33): Alérgenos prohibidos, nivel de gravedad y dietas sustitutas, sincronizadas en tiempo real con el comedor escolar (CU-36).
  - `apto_fisico` (CU-34): Certificados de aptitud física anuales con fechas de vigencia y profesionales firmantes.
  - `estudio_cardiograma` (CU-35): Electrocardiograma obligatorio con resultado diagnóstico. Valida obligatoriedad de indicaciones médicas si el diagnóstico es `Patologico`.
- **Pólizas de seguro institucional (`GET /seguros`, `POST /seguros/guardar`, CU-37)**: Administración de pólizas de seguro edilicio EBY, responsabilidad civil y accidentes personales requeridas por convenio con la Entidad Binacional Yacyretá.

## CU-30, CU-36 Infant attendance and kitchen allergy alerts

- **Toma de asistencia diaria (`GET/POST /asistencia`)**: Accesible a la Auxiliar de Sala (`Personal Pedagogico`) asignada a la salita y turno en la fecha actual (CU-12) o a la Directora (`SuperAdmin`). Permite marcar `Presente`, `Ausente` o `Justificado` con insignias preventivas de alergia médica.
- **Cruzamiento en tiempo real con cocina (`GET /comedor`, CU-36)**: Genera y actualiza automáticamente `orden_comedor`. Totaliza presentes, menús comunes y raciones especiales por alergia alimentaria. Emite alertas bromatológicas nominales detallando niño, sala y dieta sustituta requerida, resguardando el secreto clínico en estricto cumplimiento de la Ley N° 25.326.

## CU-24, CU-28 Infant matriculation and unified dossier

- **Matriculación oficial (`GET/POST /infantes/matricular`)**: Exclusivo Directora (`SuperAdmin`). Inscribe a un infante en una salita/taller para el ciclo lectivo activo validando cupo disponible (`cupo_disponible >= 1`). Bloquea con código 409 si el cupo está agotado o si el niño ya posee matrícula vigente en el ciclo. Descuenta 1 vacante, actualiza el estado del menor a `'Activo'`, cierra solicitudes activas en lista de espera a `'Confirmada'` y asienta en `log_auditoria`.
- **Legajo integral de infante (`GET /infantes/legajo?id=N`)**: Accesible para Directora (`SuperAdmin`) y Auxiliares (`Personal Pedagogico`). Presenta datos filiatorios, edad, contacto directo de WhatsApp con el tutor responsable, salita/turno actual y auxiliar a cargo según la cadena de custodia directiva activa de hoy (CU-12).

## CU-18, CU-22 Infant registry and FIFO waitlist

- **Padrón institucional (`GET /infantes`)**: Buscador base reutilizable (`<<include>>`) accesible a Directora (`SuperAdmin`) y Auxiliares (`Personal Pedagogico`). Permite filtros combinados por DNI de infante, DNI o apellido de tutor responsable (mostrando hermanos agrupados en 3FN), nombre, salita, turno y estado de expediente.
- **Lista de espera dinámica FIFO (`GET /infantes/espera`, `POST /infantes/espera/encolar`)**: Exclusivo Directora. Permite encolar postulantes únicamente cuando la salita solicitada tiene cupo agotado (`cupo_disponible = 0`). Sella timestamp estricto de prelación FIFO, calcula el orden en la fila y asienta en `log_auditoria`. Si hay vacantes libres, bloquea el encolamiento (409) para derivar a matrícula directa (CU-24).

## CU-16, CU-17 Weekly honorarium liquidation and printable receipt

- **Pre-liquidación y emisión (`GET /liquidacion`, `POST /liquidacion/emitir`)**: Exclusivo Directora (`SuperAdmin`). Selecciona período (desde/hasta) y colaborador activo.
- **Bloqueo preventivo excluyente (RN-03)**: Si el colaborador posee jornadas en estado `'Inconclusa'` en el período, la liquidación queda bloqueada (409) instruyendo regularizar previamente en CU-15.
- **Congelamiento de tarifa**: Suma las horas trabajadas de jornadas `'Cerrada'` y `'Regularizada'` no liquidadas previamente, congela la tarifa horaria en `tarifa_hora_congelada` y calcula `monto_total`.
- **Comprobante interno no fiscal (RN-08, `GET /liquidacion/recibo?id=N`)**: Comprobante imprimible (A4 vertical) con membrete de la Fundación "Esperanza de Luz" (Posadas, Misiones), desglose diario de servicios, totales y firmas.

## CU-13, CU-14, CU-15 Kiosk attendance and inconclusive shift resolution

- **Terminal web rápida (`GET/POST /fichaje`)**: Pantalla táctil pública para registro de entrada y salida mediante DNI y PIN numérico bajo hash (`password_verify`). Valida voluntario activo. Alterna automáticamente Entrada (crea jornada 'Abierta') y Salida (cierra jornada calculando horas netas trabajadas).
- **Módulo de regularización (`GET /jornadas/inconclusas`, `POST /jornadas/regularizar`)**: Exclusivo Directora (`SuperAdmin`). Permite auditar fichajes nocturnos sin salida, cargar hora real de egreso o anular con cómputo de 0 horas, con justificación obligatoria grabada en `log_auditoria`, desbloqueando la liquidación semanal (CU-16).

## CU-12 room and shift assignment

Directora/SuperAdmin manages room and shift assignment board at `GET /asignaciones` and direct assignment at `POST /asignaciones/asignar`. Enforces:
- Inactive personnel rejection (must be active `Auxiliar de Sala`).
- Weekly availability inspection: unchecking blocks assignment unless explicit direct force flag (`forzar=1`) is confirmed by Directora.
- Hourly collision protection: an auxiliary cannot be assigned to two different rooms simultaneously on the same date and shift.
- Atomic updates: creates or updates assignment in `asignacion_sala_turno`, sets `estado_cobertura = 'Activa'`, marks matching `alerta_sistema` ('Sala Descubierta') as resolved (`leida = 1`), and writes audit entry to `log_auditoria`.
- Access restricted exclusively to `SuperAdmin`.

## CU-11 aviso de inasistencia — T3b1 (creación y actualización)

La Auxiliar de Sala con legajo activo vinculado puede abrir `GET /ausencias` y enviar `POST /ausencias` con tipo (`Inasistencia Total` o `Llegada Tardía`), fecha actual o futura, turno, motivo tipificado y observación breve. El formulario usa `required` y fecha mínima como ayuda de navegador; el modelo repite toda la validación en el servidor. Si ya existe un aviso de la misma auxiliar, fecha y turno, responde con `Ya existe una notificación cargada para este turno` y actualiza el motivo y la observación sin borrar el historial ni cambiar el tipo originalmente registrado.

Al crear un aviso para una asignación activa, una transacción PDO preparada conserva la asignación original, cambia su cobertura a `Requiere Suplente`, crea una alerta crítica enlazada y audita tanto el aviso como la transición con usuario y fecha/hora del registro de auditoría. La auxiliar propietaria puede solicitar `POST /ausencias/anular`: el aviso pasa a `Cancelación Pendiente de Revisión`, sin borrar su historial, alterar la cobertura ni cerrar alertas. Solo una Directora activa vinculada en `personal_voluntario` puede abrir `GET /ausencias/revision` y confirmar por `POST /ausencias/revision/confirmar`; un SuperAdmin sin esa función no puede hacerlo. La Directora puede restaurar la cobertura original únicamente si la asignación enlazada aún corresponde a la auxiliar original y sigue en `Requiere Suplente`; de otro modo, o si selecciona continuar, conserva el reemplazo/cobertura existente. Cada transición se audita dentro de la misma transacción.

Esta implementación T3b2 está pendiente de verificación independiente. No hay prueba aislada de migración MySQL ni afirmación de preparación para despliegue; la prueba SQLite no sustituye ese requisito.

Para instalaciones existentes, un administrador debe aplicar `database/migrations/003_aviso_inasistencia.sql` después de un respaldo privado verificado. La migración es aditiva y no añade una restricción única, por lo que preserva avisos heredados duplicados y deja su tipo/procedencia como datos históricos no inferidos. No se ejecuta desde la aplicación web.

**Requisitos administrativos pendientes:** antes de desplegar, un administrador independiente debe probar la migración en un esquema desechable, aplicarla de manera controlada y revisar los permisos mínimos de ejecución para CU-11. El código requiere SELECT/INSERT/UPDATE sobre las columnas usadas de `aviso_inasistencia`, SELECT sobre las columnas consultadas de `personal_voluntario`, `auxiliar_sala` y `asignacion_sala_turno`, UPDATE de `asignacion_sala_turno.estado_cobertura`, SELECT/INSERT de las columnas usadas de `alerta_sistema` e INSERT en `log_auditoria` (además de los permisos de autenticación existentes). La cuenta de ejecución actual tiene restricciones por tabla/columna y carece de CREATE, ALTER, DROP y GRANT OPTION; no debe ampliarse a privilegios de esquema ni DELETE. No se han aplicado ni verificado estos permisos nuevos.

## CU-10 availability management

Authenticated `Personal Pedagogico` manages their recurring weekly availability at `GET/POST /disponibilidad`. Grid covers Monday–Friday (morning/afternoon). Unchecking an assigned room releases the assignment to `Requiere Suplente` and emits a `Sala Descubierta` alert if anticipation is greater than or equal to `disponibilidad_horas`. If anticipation is less than the configured hours, modification is blocked with a 409 conflict and asks for absence notice. If shift times are unconfigured, release is blocked until configured in system settings.

## Windows startup

See [boot services, Engram task and verification limits](docs/windows-startup.md). MySQL is an automatic LocalService Windows service; Engram runs through a boot-trigger S4U task. Apache service registration exists but its transition is pending a clean stop from Laragon. A real reboot/pre-login check has NOT been performed. Do not launch duplicate Laragon processes or promise connectivity through power loss.

## CU-09 logical deactivation

Active personnel detail offers **Dar de Baja** (`GET/POST /personal/baja`; POST id, CSRF, preview snapshot, motivo and confirmar=1). SuperAdmin only. Review escaped room/shift warnings and current-week open/unliquidated hours; cancel without writes or confirm keeping historical hours. Required reason up to500 characters, no controls. Stale preview, own account, last active administrator or inactive record returns409; malformed ID400, missing404, invalid reason/confirmation422, CSRF403. Success redirects303 and displays “El colaborador ha sido dado de baja correctamente conservando su historial”. Personal/account active flags, assignment Requiere Suplente, critical Sala Descubierta alerts and audit are atomic. No physical delete, PIN rewriting, automatic jornada closure or liquidation. Future kiosk must reject inactive personnel.

Minimum additional grants: SELECT personal_voluntario(id_usuario), jornada and liquidacion; UPDATE personal_voluntario(activo), usuario(activo), asignacion_sala_turno(estado_cobertura); INSERT alerta_sistema. PIN SELECT/UPDATE and DELETE remain denied. Tests never deactivate real personnel.

## CU-08 personnel editing

From an active personnel detail, choose **Editar datos** (`GET/POST /personal/editar?id=N`; POST sends `id`). SuperAdmin and valid CSRF are required. DNI correction preserves the internal legajo and history; format/uniqueness and existing registration limits apply. PIN, linked account and active state cannot be edited here. Changes audit before/after; unchanged submissions do not audit. Stale snapshots or changing away from auxiliary with active current/future assignments return409; invalid/duplicate data422, invalid ID400, missing404, inactive409. Cancel returns to detail without writes. Auxiliary specialization/history rows are retained.

Runtime additionally requires column-scoped SELECT(valor_hora) and UPDATE(dni,nombre,apellido,telefono_whatsapp,funcion_operativa,valor_hora) on personal_voluntario. Never grant PIN access, active/account UPDATE or DELETE for this module. Tests use synthetic state; no live personnel edit is part of verification. CU-09 deactivation remains separate.

## Run locally

From this directory, using PowerShell:

```powershell
$php = 'C:/laragon/bin/php/php-8.3.36-Win32-vs16-x64/php.exe'
& $php -S 127.0.0.1:8080 -t . index.php
```

Open `http://127.0.0.1:8080/login`. For Laragon/Apache, open `/SGIEL/login` or `/login` under a virtual host targeting this directory. The router must be enabled; never run the development server without `index.php` as its router. Do not expose the development server on a public interface.

The root Laragon landing page at `../index.php` is not changed. `SGIEL/index.php` replaces only the project's old connection probe.

## PHP dependencies

Install locked packages before starting the app: `composer install --no-interaction --prefer-dist --no-plugins --no-scripts`. Run `composer test:phone`, `composer analyse` and `composer audit`. Production uses `--no-dev`; do not copy development tooling publicly. See [reused components, versions, sources and limits](docs/reusable-libraries.md). The application is currently a private academic project (`proprietary`), with no software-license fee. See [license notice](LICENSE.md); third-party packages retain their licenses. No public distribution rights or ownership were invented.

## Database configuration

`config/Database.php` reads `SGIEL_DB_HOST`, `SGIEL_DB_PORT`, `SGIEL_DB_NAME`, `SGIEL_DB_USER`, and `SGIEL_DB_PASSWORD` from the process environment. Missing environment values fall back to an optional ignored `config/local.php` returning an array with the same keys. Explicit environment values take precedence, including empty values. Host/port/database default to `127.0.0.1`/`3306`/`SGIEL`; credentials have no defaults. Missing users, root, and empty passwords are rejected before connecting. Configuration exceptions never contain credentials.

For this local installation, a separate password-protected runtime account has been provisioned, with credentials stored only in ignored `config/local.php`. It has SELECT on `SGIEL.usuario` and `SGIEL.rol`, and SELECT/INSERT on `SGIEL.log_auditoria`; no DELETE or schema privileges. CU-04 additionally grants SELECT/UPDATE only on `SGIEL.parametro_sistema`; CU-06 additionally has column-scoped SELECT on `personal_voluntario(id_voluntario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,activo)` and SELECT on `auxiliar_sala`, `disponibilidad_auxiliar`, `asignacion_sala_turno`, `espacio_formativo`. PIN SELECT remains denied; other tables remain inaccessible. Never commit or display the local password. For another installation, an administrator must create a dedicated account with those table-scoped grants and configure credentials privately; no default account/password is shipped. Adding business modules requires explicitly reviewing their minimum grants, not granting access to the whole database. In production use HTTPS, secure filesystem permissions, and environment-managed secrets.

The existing database already contains 25 tables and an account. Its data and password hashes are preserved. No default password or account is created. Use the credentials already associated with that account; do not edit hashes manually.

The application deliberately targets the existing physical schema rather than renaming columns and risking data loss:

- `usuario`: `id_usuario`, `id_rol`, `username`, `password_hash`, `activo`.
- `rol`: `id_rol`, `nombre_rol`.
- `log_auditoria`: `id_usuario`, `accion`, `tabla_afectada`, `id_registro_afectado`, `detalle_cambio`, `ip_origen`, plus automatic ID/date.
- `Directora` maps to the `SuperAdmin` permission profile; `Auxiliar de Sala` maps to `Personal Pedagogico`. Canonical role names are also accepted. Other roles, including `Personal Voluntario`, cannot authenticate to the administrative website.

`database/schema.sql` is a structure-only export of the existing full database, including foreign keys and triggers. It is for an **empty database**, not an upgrade script. Never import it over existing tables. It contains no accounts or seed passwords. Provision an initial account through a separately reviewed administrative procedure when installing elsewhere.

A private pre-change backup is retained in `storage/backups/`, with the two original PHP files. These backups contain sensitive data: they are Git-ignored and HTTP-blocked. Keep them private; move them outside the web root for production. Restore only into a separate empty database and verify it before considering a recovery. No production data migration was needed for Sprint 1.

## Routes and security

| Method | Path | Access |
| --- | --- | --- |
| GET | `/login` | Public form |
| POST | `/login` | Credentials and CSRF |
| GET | `/` | Active web account |
| GET | `/admin` | SuperAdmin only; minimal verification page |
| POST | `/logout` | Active account and CSRF |
| GET | `/auditoria` | SuperAdmin only; read-only history |
| GET / POST | `/configuracion` | SuperAdmin only; POST requires CSRF |
| GET | `/personal`, `/personal/ficha?id=N` | SuperAdmin only; read-only search/detail |

There is no GET logout. Unknown paths return 404; unsupported methods return 405. Every protected request reloads account state and role from the database. Sessions use strict mode, HttpOnly and SameSite cookies, Secure under real HTTPS, session ID rotation at login, and complete local revocation at logout. Login requires a successful audit insert; logout revokes the session even when audit storage fails and returns a generic 503. The login form remains accessible during a database outage.

No JWT, persistent login, password recovery, PIN, or business modules are implemented. Rate limiting and production deployment hardening remain necessary before internet exposure. The admin page is an access-control probe, not a complete administration module.

## Audit history (CU-05)

Directora/SuperAdmin can open `/auditoria` from the dashboard. Optional exact `usuario` and `accion` filters and inclusive `desde`/`hasta` dates (`YYYY-MM-DD`) combine with AND. Results show 20 entries per page, newest timestamp/ID first; `pagina` is a positive integer (maximum 1000000). Invalid dates, reversed ranges, arrays or oversized filters return 400. The view escapes all event fields and preserves filters in pagination links. There are no edit/delete actions; POST returns 405, pedagogical accounts get 403, and guests redirect to login. Reading does not add audit rows.

The runtime account additionally needs SELECT on `SGIEL.log_auditoria`; INSERT remains for login/logout. UPDATE and DELETE remain denied. This grant is applied locally; no schema migration or stored-record rewrite is required.

## System settings (CU-04)

Apply `database/migrations/001_system_settings.sql` with an administrative database connection after a verified private backup. It adds one singleton settings table and initializes only documented defaults (72-hour vacancy window, 12-hour availability notice); rerunning it preserves existing values. Fresh installs import `database/schema.sql` first, then migrations in numeric order. The local installation already has migration 001 applied. Runtime needs SELECT and UPDATE on `SGIEL.parametro_sistema`, not DELETE/INSERT/schema privileges.

Directora can open `/configuracion`, edit the two hour windows, morning/afternoon start/end, consecutive-absence threshold and global hourly rate. Optional empty fields mean unconfigured. Integer values are 1–9999; rates must be positive plain decimals with at most two places and maximum 99999999.99. Times use HH:MM, start precedes end, shifts cannot overlap. POST with bad CSRF returns403, invalid values422, stale form version409. Reload a stale form rather than overwriting someone else's change. Updates and their before/after audit entry commit together or both roll back; unchanged submissions produce no audit/version change. These settings do not retroactively modify existing records, individual rates or unimplemented business modules.

The old waitlist column names referring to120 hours contradict the documented72-hour policy. They are not renamed in this additive migration; resolve their contract in the future waitlist unit.

## Personnel search (CU-06)

`/personal` lists active personnel alphabetically by surname/name/ID, 20 per page. Combine exact numeric `dni`, literal partial `nombre` (name or surname), exact `rol`, `turno=Manana|Tarde` and `estado=1|0`; pagination uses `pagina=1..1000000`. Turn matches declared weekly availability, not guaranteed unassigned capacity. The list shows today's active room assignments and weekly available slots. `/personal/ficha?id=N` identifies one record, including inactive personnel; missing records return404. Invalid inputs return400, POST405. Guests redirect to login; pedagogical accounts receive403. Valid phone numbers receive an explicit WhatsApp contact link via libphonenumber (AR default; international supported); invalid values remain escaped text. No message is sent automatically, and original data is unchanged. No PIN, password, JWT, rate or account linkage is fetched into the view. Queries and rejected requests do not write records or audit entries. The empty-state message is `No se encontraron voluntarios con los criterios especificados`.

Use **Exportar CSV** to download the entire filtered result (not only the selected page) through `/personal/exportar`. Directora/SuperAdmin only. League CSV writes UTF-8 BOM, semicolon delimiters and spreadsheet formula-prefix escaping. The file includes ID, DNI, surname/name, role, telephone, current room/shift, availability and state; no PIN, JWT, account linkage or rate. Empty results produce a header-only file. Above 1000 matching rows returns413: apply narrower filters; no silent truncation. Invalid filters400, POST405. CSV is an administrative convenience, not an official PDF report. Exported files contain personal data: store and share only with authorization. Formula escaping reduces risk but cannot guarantee safety in every spreadsheet import configuration.

## Personnel registration (CU-07 MVP)

Directora/SuperAdmin opens `/personal/alta` (GET/POST). DNI is1–15 ASCII digits and unique; name/surname are required up to80 characters; WhatsApp must be valid via the existing phone library and at most25 bytes; choose an existing operational role. Enter the hourly rate explicitly (0..99999999.99, up to2 decimals) and a4-digit PIN. CSRF403, invalid/duplicate422, success303 to the new detail. Invalid submissions never echo the PIN. Personnel, auxiliary specialization (only Auxiliar de Sala) and a credential-free audit entry commit atomically; audit failure rolls back. No web account is created. Edit/deactivation and kiosk authentication remain pending.

After a validated private backup, apply `database/migrations/002_personnel_pin_hash.sql` with an administrator. It widens `pin_fichaje` to VARCHAR(255), rerunnable without rewriting values. New records store PHP native password hashes; legacy values are preserved, not automatically accepted by any future kiosk. The physical column name differs from the specification's hash name to preserve existing contracts. The local backup was restored into a disposable database before live application; personnel digests matched before/after. Runtime additionally needs column-scoped INSERT on personal_voluntario(dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,valor_hora,activo) and auxiliar_sala(id_voluntario). SELECT PIN and personnel UPDATE/DELETE remain denied. Never use `database/schema.sql` to upgrade existing data. `tests/personnel-mysql.php` uses only a random synthetic scratch database to test the original table definitions, migration twice and registration; requires local administrative test access.

Memory compatibility investigation is recorded in [Engram incident](docs/engram-compatibility.md). Local versioned continuity remains active; memory restoration is not claimed.

## Browser and concurrency verification

Node.js tooling is development-only. Run `npm ci`, then set `PLAYWRIGHT_BROWSERS_PATH` to this repository's ignored `storage/playwright-browsers` directory and run `npx playwright install chromium`. Run `npm run test:browser` against local Apache. The browser smoke checks guest redirects, login controls, CSRF presence and scoped cookies; it deliberately does not enter real credentials or modify live data. Authenticated flows remain covered by disposable HTTP/Apache fixtures. Browser binaries and node_modules are not committed.

`tests/concurrency.php` is a CLI-only local MySQL integration probe requiring administrative scratch-database access (local root with empty password, development only). It creates a randomly named database, runs two independent PHP saves against one settings version, asserts one save/one conflict/version2/one audit, and drops the scratch DB. It never targets the SGIEL database. Invoke with an absolute script path when the runner uses a different working directory; do not copy the entire web root to run it.

## Verify

```powershell
& $php tests/database.php
& $php tests/http.php
# With Laragon Apache running at http://127.0.0.1:
$env:SGIEL_TEST_WEB_ROOT = 'C:/laragon/www'
& $php tests/apache.php
Get-ChildItem -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch '[\\/]storage[\\/]' } | ForEach-Object { & $php -l $_.FullName }
```

The HTTP suite requires cURL, PDO SQLite, and process execution. It copies the application into temporary isolated state and substitutes only that copy's database adapter. It exercises real HTTP requests, session rotation/replay, account/role revocation, CSRF, audit failures, and private path rejection. It does not create or modify production users. Do not deploy tests or backups publicly.

`tests/apache.php` validates the real Apache subdirectory mount with disposable director and pedagogical accounts: login, scoped cookies, session rotation, dashboard/admin permissions, logout, replay rejection, and four audit entries. It creates a randomly named sibling directory under the local web root, restricts it with `Require local`, copies only application files, and uses SQLite instead of live MySQL. It removes that copy on success or failure. It requires Apache rewrite support and PDO SQLite in both CLI and Apache PHP. Set `SGIEL_TEST_WEB_ROOT` to the actual Apache document root, especially when running the source from an isolated scratch copy; it defaults to the application's parent directory. The source location and served document root need not be the same. Both HTTP fixture copiers exclude `local.php` and `.env` to avoid copying live credentials. Run only in a local development environment. This proves Apache HTTP/session behavior, not a live MySQL authenticated journey. PHP cURL handles are released automatically, avoiding PHP 8.5 deprecated `curl_close()` calls.

`tests/database.php` checks missing credentials, root rejection, and blank passwords through `Database::getConexion()` in disposable CLI processes. Rejections must happen before any database connection. Live local provisioning was separately checked using the real adapter: permitted reads succeeded; DELETE audit, UPDATE users, and SELECT unrelated tables were denied. No live records were changed by these permission checks.

PHP 8.5.12 has been added to the Windows user PATH on this workstation; open a new terminal to use `php` directly. The explicit `$php` path above remains suitable for installations using PHP 8.3.

## Layout

- `index.php`: HTTP boundary and dispatcher.
- `config/`: PDO connection, bootstrap, route allowlist.
- `controllers/`: login/logout and minimal dashboard actions.
- `models/`: prepared user queries and audit inserts.
- `middleware/`: current-account and role authorization.
- `views/`: escaped PHP templates.
- `public/`: explicitly served static assets.
- `database/`: reproducible structure-only SQL.
- `tests/`: isolated HTTP regression tests.
- `storage/`: private, ignored local backups.
- `odd/tasks/`: implementation and verification evidence.
