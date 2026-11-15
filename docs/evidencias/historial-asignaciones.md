# Historial de asignaciones — primer slice CU12 (T3, S14/S21)

Candidato acotado: creación/reemplazo en `RoomShiftAssignment::assign`.
No completa T3b, CU29 ni el historial de todos los propietarios de mutación.

## API y contrato

`AssignmentHistory(PDO $db)` usa la conexión existente. `append(?array $before,
array $after, int $actor): void` exige transacción abierta; no inicia, confirma ni
revierte transacciones. El llamador debe autorizar al actor y bloquear la fila
actual antes de modificarla. CU12 reutiliza `DirectorPolicy::isDirector` dentro
de su transacción. No se sustituye la autorización web ni se crea una Directora.

`versions(int $assignmentId): array` devuelve eventos ordenados por versión;
una lista vacía significa procedencia desconocida, no ausencia histórica probada.
Esta API de modelo no es una ruta pública ni agrega permisos de consulta CU29.

Cada cambio efectivo agrega versión secuencial, actor real y fecha de captura
actual. Los JSON estrictos contienen exclusivamente ID de asignación, auxiliar,
espacio, fecha, turno, cobertura y el ID directivo registrado. No incorporan
nombres, teléfonos, motivos ni IP. La auditoría anterior conserva su contrato
preexistente sin añadir información personal nueva al evento.

- Creación: anterior null, origen `Inexistente`.
- Primera modificación del legado: snapshot anterior capturado ahora, origen
  `Desconocido`; su ID directivo es un valor de la fila, no prueba del autor ni
  de la fecha histórica. No hay backfill.
- Modificación con historia: origen `Observado`; no afirma cobertura de los
  demás propietarios todavía no integrados.
- Igualdad de todos los campos del snapshot: sin evento; conserva UPDATE,
  resolución de alertas y auditoría anteriores. Cambiar el ID directivo
  registrado sí cambia el snapshot, aunque no cambie la auxiliar.

Fila actual, evento, alertas y auditoría se confirman juntos. Fallo de inserción,
ausencia de la tabla o fallo de auditoría propagan error y revierten la mutación
completa; no hay captura best-effort. El helper no oculta errores SQL.

## Migración preparada, no aplicada

`database/migrations/021_asignacion_custodia_versiones.sql` estaba libre al
iniciar. Prepara tabla InnoDB con JSON, unicidad asignación/versión, FK sin
cascada y triggers anti-UPDATE/DELETE. No se ejecutó el DDL en ninguna base
nativa ni se modificó schema.sql. Despliegue requiere autorización separada;
la aplicación de este código antes de021 rechazará las mutaciones efectivas.

## Prueba sintética

`php tests/assignment-history.php` usa el modelo público real y su board, sin
bootstrap/config privada, servidor, red ni base previa. SQLite nueva vive en
un temporal del sistema y se retira en finally. Solo se cargan explícitamente
RoomShiftAssignment, DirectorPolicy y AssignmentHistory. Además de las salidas
públicas, snapshots de todas las tablas y sqlite_sequence prueban preservación
integral en rechazos y rollback. La equivalencia SQLite de triggers/FK no
acredita el DDL MySQL.

RED observado antes de implementar: exit255 tras1 PASS, falta evento de creación.
Ese intento dejó warnings de teardown por PDO retenido; el modelo/helper ahora
se liberan antes del cierre. El temporal de ese primer fallo permanece para
limpieza del padre, no se toca en este slice. GREEN inicial30 PASS exit0 sin
warnings; validación final31 PASS exit0, stdout termina `CHECKS: 31`, sin
stderr ni warnings. Incluye comprobación completa del éxito de reemplazo y
alerta pendiente durante rollback. Lints de los tres PHP y `git diff --check`
exit0. Presupuesto conservador:1/2 corrección agrupada usada por teardown del
RED;1 restante, sin reiniciar presupuestos históricos.

Se preservan creación con disponibilidad, reemplazo forzado, no-op con auditoría
exacta, mensajes de colisión/disponibilidad/salita/auxiliar/fecha/turno, alertas
y estados ajenos. Actor inactivo o no Directora se rechaza sin efectos. No se
inventa un RED histórico para cada guarda preexistente.

## Pendientes explícitos

La reserva original de InfantAttendance, AuxiliaryAvailability,
NoticeOfAbsence y PersonnelDeactivation se implementa en T3b2 debajo;
consulta/vista CU29 permanece posterior.
Prueba nativa021 de JSON/FK/triggers, locks y concurrencia, index/login HTTP,
verificación independiente y aceptación del padre pendientes. No se ejecutó
la suite HTTP ambiental. `tests/absence-notice-review.php` fue identificada e
inspeccionada, pero su ejecución requiere aprobación y aislamiento revisado:
copia dependencias dinámicas del bootstrap y enlaza el vendor del árbol original.
No existe comando diferencial autorizado para este runner; no se leyó Git history.
No cierre global ni aplicación productiva.

## T3b2 — cuatro propietarios restantes (S14/S21)

Integración candidata mediante AssignmentHistory existente, sin cambiar helper,
021 ni CU12. Cada UPDATE captura su fila completa antes/después bajo el límite
transaccional ya existente: disponibilidad y baja recorren todas las asignaciones
activas afectadas; aviso captura la asignación que efectivamente libera y la
confirmación captura únicamente restauración efectiva. No se amplía el número
de asignaciones que el aviso modifica: su contrato previo selecciona una sola.
Filas ya descubiertas y cancelación `continuar` no inventan cambios ni versiones.
Actor proviene del contexto entero público: auxiliar en disponibilidad/aviso;
director en confirmación; actor recibido en baja y creación de custodia.
Guardas/autorización preexistentes se conservan, sin nuevas políticas inferidas.

`ensureDirectoraCustody` antes escribía en autocommit y su controlador lo llama
fuera de transacción. Ahora abre/confirma/revierte solo si es propietario; si ya
hay transacción, participa sin commit ni rollback propio y propaga errores al
llamador, que debe revertir. Bloquea la sala antes de buscar/crear en MySQL.
Incluye la creación auxiliar de fallback en el mismo límite. Conserva null por
sala inexistente y la asignación existente sin evento ni auditoría nueva.

### Evidencia del escritor

`php tests/assignment-history-consumers.php`: RED observado antes de fuentes,
exit1, `CHECKS: 4; FAILURES: 15`; faltaban snapshots en los cinco recorridos
(creación, disponibilidad, aviso, restauración, baja), fallo de evento y tabla
inexistente no revertían; cuatro fallos de auditoría ya tenían rollback correcto.
Sin stderr observado. GREEN inicial98, ampliación121 y final124 controles,
exit0, `CHECKS: 124; FAILURES: 0`, sin stderr/warnings. No se fabricó RED para
preservaciones existentes. Preservación `php tests/assignment-history.php` exit0,
31 PASS, `CHECKS: 31`, sin stderr observado. Sin corrección tras GREEN;
presupuesto agregado permanece1/2 consumido, UNA corrección restante.

Runner nuevo: manifest explícito de seis modelos públicos, SQLite nueva en
memoria (sin scratch, DB previa, bootstrap, vendor, config, red ni servidor).
Interfaces públicas y versions son oráculos, más todas las tablas/secuencias
para rollback y contadores exactos de éxito. Cubre dos filas liberadas en
baja/disponibilidad, fallo en segundo evento que revierte primero/alerta, fallo
de auditoría posterior al evento, tabla ausente para todos, cadena aviso/restauración
con primer evento inmutable, UPDATE/DELETE rechazados, no-op/duplicado/rechazos
y transacción de custodia heredada. Mantiene cobertura inactiva y alertas previas.
No prueba el DDL MySQL ni atribuye responsabilidad histórica al legado.

### Antecedente — preservaciones condicionadas no ejecutadas en T3b2

- `php tests/infant-attendance.php`: runner/router leídos; ejecuta desde árbol
  original y extrae helpers del bootstrap, sin copia allowlist hermética completa.
  No cumple la condición de aislamiento impuesta para esta continuación.
- `php tests/infant-custody.php`: manifest público leído anteriormente; no incluye
  AssignmentHistory.php requerido ahora transitivamente por modelos copiados.
  Cierre de dependencias incompleto; no ejecutar a ciegas ni modificar fuera de
  superficies. Corrección del manifest pertenece a otra unidad autorizada.

No comando diferencial autorizado; no Git history. Permanecen verificación
independiente, preservaciones HTTP acondicionadas, prueba nativa019/020/021,
concurrencia y CU29. No T3b/T3/MVP done ni despliegue. Sin artefactos temporales
nuevos en T3b2; residual histórico del RED CU12 no se inspecciona ni se retira aquí.

## Continuación de preparación/preservación HTTP (S14/S21)

Padre comunica independiente `mwidq8ii-1e-yjv1`:124 PASS,0 fallos, stderr
vacío, preparación aislada8 archivos públicos/80168 bytes, tar0/0; spot del
padre124 también. Evidencia atribuida, no ejecución independiente de este escritor.

Una corrección agrupada de fixtures completa el cierre de dependencias sin
editar modelos/helper/migración. Presupuesto agregado2/2 consumido, cero
restantes; no reinicia historia. Custody agrega AssignmentHistory a su manifest
público explícito y ambos runners cargan el mismo esquema021 SQLite sintético
nuevo (`tests/fixtures/assignment-history-schema.sql`), con JSON/FK/unicidad y
triggers inmutables; no es DDL de despliegue ni carga historia inferida.

Attendance ahora copia seis fuentes públicas explícitas al temporal del sistema:
bootstrap (solo para extraer las funciones reales sin ejecutar sus eager loads),
InfantAttendance, AssignmentHistory, AttendanceController, router y esquema de
fixture. El servidor usa únicamente esa copia, sin runtime del árbol original,
config privada, vendor ni datos existentes. No necesita teléfono/polyfill.
Custody conserva index/rutas/bootstrap/AuthMiddleware/Usuario/login reales y
su manifest explícito de teléfono AR/polyfill/licencias. No se sustituyen guardas,
CSRF, controlador ni rutas; la autenticación sintética del router attendance
sigue siendo su limitación histórica explícita. Se conservan todas las aserciones.
El estado de attendance ahora incluye todas las tablas y contadores, no solo
asistencia/orden/auditoría; ambos runners rechazan diagnósticos PHP del servidor.

RED ejecutado antes de corregir: `php tests/infant-custody.php` exit255,
0 PASS, stdout diagnóstico `Fatal error: Uncaught RuntimeException: Missing CSRF`
en login. Falta estática confirmada: manifest omitía AssignmentHistory requerido
por modelos copiados; la falla HTTP observable fue Missing CSRF, no se afirma
que se capturó el stderr interno del servidor con el mensaje de require.
Attendance no se ejecutó antes del arreglo: excepción RED por aislamiento
insuficiente (runtime desde árbol original), no se inventa RED histórico ni
fallo de tabla observado.

GREEN, una ejecución por runner tras corrección:
- `php tests/infant-attendance.php`: exit0,16 PASS, stdout `CHECKS: 16`, stderr
  vacío observado; incluye CSRF/rechazos/rollback completo y versiones previas.
- `php tests/infant-custody.php`: exit0,13 PASS, stdout `CHECKS: 13`, stderr
  vacío observado; conserva legado desconocido, denegaciones, auditoría y filtros.
- Preservación `php tests/assignment-history.php`: exit0,31 PASS, stdout
  `CHECKS: 31`, stderr vacío observado.
- Preservación `php tests/assignment-history-consumers.php`: exit0,124 PASS,
  stdout `CHECKS: 124; FAILURES: 0`, stderr vacío observado.

No retry, timeout ni segunda corrección. Los temporales de estas ejecuciones
se retiraron mediante finally sin warnings; no se inspeccionaron ni limpiaron
residuales anteriores. Preparación nueva requiere prueba independiente propia;
prueba nativa019/020/021 y CU29 continúan pendientes. No cierre T3/MVP ni
migración productiva.
