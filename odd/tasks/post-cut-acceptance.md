# Post-cut acceptance
Baseline: `f5efbb4` · HEAD local informado: `b909657`, limpio y un commit por delante del remoto `9b9c943` antes de esta actualización documental. Chrome humano PASS; Brave y aceptación visual humana pendientes. El corte publicado previo sigue completo solo en su alcance.

## Specs

- S1: «si a todo :1. Descargas y EXIF: contrastar el aviso del revisor sobre la interceptación de URLs del test y completar la prueba efectiva de descarga, lectura de metadatos y
    agrupación semanal.
 2. Privacidad del historial: definir si los roles autorizados deben ver todos los retiros o sólo los de sus salas. Hoy el comportamiento es global.
 3. Dictado con micrófono real: probar permisos del navegador, reconocimiento y recuperación ante errores. Lo automatizado usó reconocimiento simulado.
 4. Cron en Windows: validar el instalador en el entorno de destino e instalar la tarea si corresponde. No se instaló.
 5. Aceptación visual y operativa integral: recorrido manual de los módulos en escritorio y móvil. Las pruebas focalizadas no reemplazan esa aceptación.»
- S2: «superadmin=directora , personal pedagogico = auxiliar. ambos roles deben ver y saber donde esta el niño y que le sucedio/sucede»
- S3: «no, no funciona el dictado,en chrome, talvez tenga que ver con algo de seguridad? no me dice cual es el problema, o talvez mientras hablo, no escribe.. no visualizo.. cuestion, es como si no hiciera nada. y si lo abro en Brave :No se pudo usar el micrófono (network). .... ni me deja intentarlo». Latest human message: «si, no es el problema mio, es el problema del codigo,». Correct the existing speech dictation behavior and its error feedback; this does not authorize a new API or backend. A Chrome security cause is a question, not a confirmed diagnosis.

- S4: «uso Brave por defecto, asi que me serviria que funcione ahi. en chrome ya funciona»

## Tasks

Record evidence and scoped commits when available; remaining commit routing belongs to the orchestrator.

- **T1 — Privacy and read visibility (first)** · S1, S2 · Implemented and committed as `7d1962e72139598d56788859cabbef8455a127fe`; independent checks 53/45 PASS. Native review `review-643c6a946422f05b` closed ACK. The native advisory R3-directora-custody-access CRITICAL claim «El rol Directora queda excluido de la consulta de custodia aunque el candidato lo incorpora como rol autorizado en otras rutas y pruebas.» was refuted by role normalization; no correction needed.
- **T2 — Windows cron** · S1 · `377c66ed161fb4be6eea61e39279dc326b90334c`: 27 stub checks independently PASS; native `review-37bd7bb69ca0b708` CLOSED ACK. Informational advisory R4-query-failure-path: query failure treated as absence; no `/F` safe-overwrite guard. Human chose «Instalar deshabilitada, sin ejecutar cron»: actual `SGIEL-Cron-Nocturno`, verified State Disabled, Enabled false, PHP 8.5.12, current Interactive/Limited identity; never run, no DB touched.
- **T3 — Download and EXIF** · S1 · Eight real download responses hashed plus ten hashes from the old interceptor refute the prior advisory; EXIF grouping PASS.
- **T4 — Real microphone** · S1, S3, S4 · EN PROGRESO: implementación por detección de capacidades locales, sin esperar la versión real para comenzar.  Chrome physical acceptance **PASS**; **REOPENED** for the human's required default browser Brave: «uso Brave por defecto, asi que me serviria que funcione ahi. en chrome ya funciona». Brave es-AR: permission `granted`, `network` after audio at +250ms; service and root cause unknown, not a Brave fix or proof of Internet or permission failure. Diagnostic trace: 50 synthetic PASS without audio or spoken words, not proof of service privacy or transcript handling. Next: research Brave on-device `SpeechRecognition.available`/`install`/`processLocally`, version-dependent multilingual es-ES/es-US issue https://github.com/brave/brave-browser/issues/61674; upstream informa soporte multilingüe es-ES/es-US en beta 1.102 probada en Windows; la versión real de Brave es desconocida y no se garantiza soporte ni se afirma incompatibilidad universal. Sin descargas automáticas de modelos, cambios de flags, proveedor cloud ni backend nuevo. Solo si el navegador lo ofrece, una solicitud de modelo del propio navegador puede presentarse mediante gesto y consentimiento explícito del usuario; actualmente no está instalado.
- **T5 — Desktop and mobile acceptance** · S1 · Six desktop/mobile viewports and GET/POST smoke PASS; blocked on human visual and operational walkthrough, not replaced by automation.
- **T6 — Review, documentation and delivery** · S1–S4 · Diagnóstico guardado localmente en `b909657`, fuera del remoto `9b9c943`. Revisión nativa `review-1f802bd11f52d03b` cerrada ACK sin bloqueantes; no reabrir. Su informativo R3-001 menciona el FAILED histórico anterior, no el estado actual: Chrome humano PASS, Brave pendiente. NO PUSH hasta terminar toda la funcionalidad y verificar Brave, según la condición explícita del usuario. T5 visual y operativo humano pendiente; no hay aceptación global.

## Boundaries

Tracking only at creation: no application, test or OS changes. No real database, private configuration or private data reads; no repeat of the old one-shot PDF, migration or space checks. Installation and real-database execution require their own safe, approved follow-up. Preserve the prior published cut and its scoped completion; it is not global acceptance.

## Log

Latest human requests, verbatim: «puedes guardar todo en local?» followed by «luego cuando se termine,y funcione todo este funcionamiento, subelo a la nube». Browser requirement: «uso Brave por defecto, asi que me serviria que funcione ahi. en chrome ya funciona».

Original request: «si a todo :1. Descargas y EXIF: contrastar el aviso del revisor sobre la interceptación de URLs del test y completar la prueba efectiva de descarga, lectura de metadatos y
    agrupación semanal.
 2. Privacidad del historial: definir si los roles autorizados deben ver todos los retiros o sólo los de sus salas. Hoy el comportamiento es global.
 3. Dictado con micrófono real: probar permisos del navegador, reconocimiento y recuperación ante errores. Lo automatizado usó reconocimiento simulado.
 4. Cron en Windows: validar el instalador en el entorno de destino e instalar la tarea si corresponde. No se instaló.
 5. Aceptación visual y operativa integral: recorrido manual de los módulos en escritorio y móvil. Las pruebas focalizadas no reemplazan esa aceptación.»

Prior request: «superadmin=directora , personal pedagogico = auxiliar. ambos roles deben ver y saber donde esta el niño y que le sucedio/sucede»

Historical human message: «si, no es el problema mio, es el problema del codigo,». En ese momento la aceptación física permanecía FAILED y se preparaba una traza local; ese estado histórico de Chrome fue superado por el PASS humano posterior. Brave sigue pendiente, sin causa establecida.

Historical: T4 human acceptance failed and the task was reopened for correction and real retest; Chrome subsequently passed, while Brave remains pending. Human report: «no, no funciona el dictado,en chrome, talvez tenga que ver con algo de seguridad? no me dice cual es el problema, o talvez mientras hablo, no escribe.. no visualizo.. cuestion, es como si no hiciera nada. y si lo abro en Brave :No se pudo usar el micrófono (network). .... ni me deja intentarlo»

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
