# Post-cut acceptance
Baseline: `f5efbb4` · HEAD local informado: `041d8d9`, dos commits por delante del remoto antes de esta actualización documental. Chrome humano PASS; Brave diferido a futuro y aceptación visual humana pendiente. El corte publicado previo sigue completo solo en su alcance.

Latest scope pointer: garden simulation planning and pending work are tracked in `odd/tasks/garden-simulation.md`; this pointer does not complete or alter any task below.

## Specs

- S1: «si a todo :1. Descargas y EXIF: contrastar el aviso del revisor sobre la interceptación de URLs del test y completar la prueba efectiva de descarga, lectura de metadatos y
    agrupación semanal.
 2. Privacidad del historial: definir si los roles autorizados deben ver todos los retiros o sólo los de sus salas. Hoy el comportamiento es global.
 3. Dictado con micrófono real: probar permisos del navegador, reconocimiento y recuperación ante errores. Lo automatizado usó reconocimiento simulado.
 4. Cron en Windows: validar el instalador en el entorno de destino e instalar la tarea si corresponde. No se instaló.
 5. Aceptación visual y operativa integral: recorrido manual de los módulos en escritorio y móvil. Las pruebas focalizadas no reemplazan esa aceptación.»
- S2: «superadmin=directora , personal pedagogico = auxiliar. ambos roles deben ver y saber donde esta el niño y que le sucedio/sucede»
- S3: «no, no funciona el dictado,en chrome, talvez tenga que ver con algo de seguridad? no me dice cual es el problema, o talvez mientras hablo, no escribe.. no visualizo.. cuestion, es como si no hiciera nada. y si lo abro en Brave :No se pudo usar el micrófono (network). .... ni me deja intentarlo». Latest human message: «si, no es el problema mio, es el problema del codigo,». Correct the existing speech dictation behavior and its error feedback; this does not authorize a new API or backend. A Chrome security cause is a question, not a confirmed diagnosis.

- S4: «uso Brave por defecto, asi que me serviria que funcione ahi. en chrome ya funciona». Requisito histórico superado por «bueno, almenos funciona, talvez en un futuro haga q funcione en Brave. lo de las imagenes ya se soluciono? que queda por ahcer»: Brave queda para el futuro, sin bloquear la entrega. «habilitalo, y continua con las tareas» autoriza habilitar el cron y sus futuras escrituras programadas.

- S5: «Utiliza las credenciales de la directora=superadmin AndreMotte tiene los permisos, asi de paso tus movimientos quedan registrados y realmente se ve si funciona en el sistema real e2e, recuerda que todos los datos son ficticios asi que no tengo problemas en que los modifiques, pero no toques al usuario mio:nailalesiw». Corrección humana posterior: persona Andrea Motte, usuario `andrea.motte`. Corrección humana literal: «mi usuario es naila.lesiw , por las dudas te corrijo». Usuario protegido canónico `naila.lesiw`; proteger también la grafía histórica `nailalesiw`. Esta autorización para datos operativos ficticios en el sistema real sustituye la restricción anterior de no usar DB real, no autoriza exponer credenciales ni modificar las cuentas protegidas. La primera etapa solicitada es solo lectura, salvo sesión y auditorías de acceso/consulta.

## Tasks

Record evidence and scoped commits when available; remaining commit routing belongs to the orchestrator.

- **T1 — Privacy and read visibility (first)** · S1, S2 · Implemented and committed as `7d1962e72139598d56788859cabbef8455a127fe`; independent checks 53/45 PASS. Native review `review-643c6a946422f05b` closed ACK. The native advisory R3-directora-custody-access CRITICAL claim «El rol Directora queda excluido de la consulta de custodia aunque el candidato lo incorpora como rol autorizado en otras rutas y pruebas.» was refuted by role normalization; no correction needed.
- **T2 — Windows cron** · S1 · `377c66ed161fb4be6eea61e39279dc326b90334c`: 27 stub checks independently PASS; native `review-37bd7bb69ca0b708` CLOSED ACK. Advisory R4: query failure treated as absence; no `/F` safe-overwrite guard. Histórico: «Instalar deshabilitada, sin ejecutar cron», State Disabled, Enabled false; superado por «habilitalo, y continua con las tareas». El responsable verificó `SGIEL-Cron-Nocturno` habilitada: State Ready, Enabled true, diario 00:15, Interactive/Limited actual, PHP 8.5.12 y misma ruta de cron. Sin ejecución manual ni acceso a DB; sesión interactiva requerida, sin garantía con sesión cerrada o equipo dormido.
- **T3 — Download and EXIF** · S1 · Eight real download responses hashed plus ten hashes from the old interceptor refute the prior advisory; EXIF grouping PASS.
- **T4 — Real microphone** · S1, S3, S4 · **DONE** para Chrome: aceptación humana física PASS. Brave **DROPPED**, diferido a futuro, no bloqueante; no se afirma reparado. En el intento observado es-AR: permiso `granted`, `network` tras audio a +250ms; servicio y causa desconocidos. Diagnóstico: 50 PASS sintéticos sin audio ni palabras, sin probar privacidad ni transcripciones. El modo local existente es opcional; en Chrome usar el predeterminado del navegador. Sin descargas automáticas de modelos, flags, proveedor cloud, backend nuevo ni permisos nuevos.
- **T5 — Desktop and mobile acceptance** · S1 · Six desktop/mobile viewports and GET/POST smoke PASS; falta recorrido visual y operativo humano integral. En una ejecución anterior, con la cuenta autorizada `andrea.motte`, dashboard, asistencia e infantes en escritorio PASS, pero memoria anual informó `ROUTE_MEMORIA JAVASCRIPT_ERROR`; el contador acumulativo no permite identificar la ruta de origen. El diagnóstico sintético posterior con layout real no reprodujo el error, pero no prueba controlador de producción, autenticación, DB real ni navegación precedente. Calendario real: MySQL `42000`, driver `1142`; el usuario eligió resolución humana por administrador, sin reintento SQL ni cambio de permisos. Pendiente: diagnóstico manual en la sesión humana, buscando el primer error de consola y su ruta de origen, y aceptación visual y operativa de escritorio y móvil. Sin nuevo login automático, captura de transcripción/audio/DOM personal ni credenciales. No hay aceptación global ni T5 completo; detalle en `docs/evidencias/post-cut-ngrok-e2e.md`.
- **T6 — Review, documentation and delivery** · S1–S4 · Revisión `review-1f802bd11f52d03b` cerrada ACK sin bloqueantes; no reabrir. R3-001 refiere al FAILED histórico de Chrome, superado por PASS humano. Publicación pendiente tras comprobaciones de presentación; NO PUSH antes, conforme a la condición humana de funcionalidad completa. Brave ya no bloquea; T5 humano pendiente, sin afirmar verificación global.

## Boundaries

Restricciones históricas de creación superadas en cuanto a DB real por S5, únicamente para el conjunto operativo ficticio mediante la interfaz pública y la cuenta autorizada. La primera etapa es de lectura, salvo sesión y auditorías de acceso/consulta; no modificar cuentas protegidas. No repetir PDF one-shot, migraciones ni comprobaciones de espacio. Preservar el corte publicado y no afirmar aceptación global.

## Log

Permiso humano S5, literal: «Utiliza las credenciales de la directora=superadmin AndreMotte tiene los permisos, asi de paso tus movimientos quedan registrados y realmente se ve si funciona en el sistema real e2e, recuerda que todos los datos son ficticios asi que no tengo problemas en que los modifiques, pero no toques al usuario mio:nailalesiw». Posteriormente se aclaró Andrea Motte y el usuario `andrea.motte`. Corrección humana literal: «mi usuario es naila.lesiw , por las dudas te corrijo»: `naila.lesiw` es el usuario protegido canónico y también se protege la grafía histórica `nailalesiw`. Prueba autenticada preparada y pendiente de ejecución por el responsable; no se ha realizado login ni hay PASS autenticado.

Latest human requests, verbatim: «bueno, almenos funciona, talvez en un futuro haga q funcione en Brave. lo de las imagenes ya se soluciono? que queda por ahcer»; «habilitalo, y continua con las tareas». Superseden el bloqueo Brave y el estado cron deshabilitado, respectivamente. Solicitudes previas: «puedes guardar todo en local?» y «luego cuando se termine,y funcione todo este funcionamiento, subelo a la nube». Requisito histórico de navegador: «uso Brave por defecto, asi que me serviria que funcione ahi. en chrome ya funciona».

Original request: «si a todo :1. Descargas y EXIF: contrastar el aviso del revisor sobre la interceptación de URLs del test y completar la prueba efectiva de descarga, lectura de metadatos y
    agrupación semanal.
 2. Privacidad del historial: definir si los roles autorizados deben ver todos los retiros o sólo los de sus salas. Hoy el comportamiento es global.
 3. Dictado con micrófono real: probar permisos del navegador, reconocimiento y recuperación ante errores. Lo automatizado usó reconocimiento simulado.
 4. Cron en Windows: validar el instalador en el entorno de destino e instalar la tarea si corresponde. No se instaló.
 5. Aceptación visual y operativa integral: recorrido manual de los módulos en escritorio y móvil. Las pruebas focalizadas no reemplazan esa aceptación.»

Prior request: «superadmin=directora , personal pedagogico = auxiliar. ambos roles deben ver y saber donde esta el niño y que le sucedio/sucede»

Historical human message: «si, no es el problema mio, es el problema del codigo,». En ese momento la aceptación física permanecía FAILED y se preparaba una traza local; ese estado histórico de Chrome fue superado por el PASS humano posterior. Brave quedó diferido a futuro, sin causa establecida.

Historical: T4 human acceptance failed and the task was reopened for correction and real retest; Chrome subsequently passed; Brave was later deferred to the future. Human report: «no, no funciona el dictado,en chrome, talvez tenga que ver con algo de seguridad? no me dice cual es el problema, o talvez mientras hablo, no escribe.. no visualizo.. cuestion, es como si no hiciera nada. y si lo abro en Brave :No se pudo usar el micrófono (network). .... ni me deja intentarlo»

Later human result, superseding the Chrome failure only: «en brave me dice:API disponible: sí
Contexto seguro: sí
Idioma: es-AR
processLocally efectivo: false
Permiso micrófono: granted
Servicio de reconocimiento: desconocido
2026-12-10T18:38:53.513Z +0ms startattempt
2026-12-10T18:38:53.543Z +30ms start
2026-12-10T18:38:53.637Z +124ms audiostart
2026-12-10T18:38:53.763Z +250ms audioend
2026-12-10T18:38:53.763Z +250ms error code=network
2026-12-10T18:38:53.763Z +250ms end    en chrome funciona genial»
