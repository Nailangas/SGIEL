# Post-cut acceptance
Baseline: `f5efbb4` · HEAD: `c78627097b0a7b79b567b6e2d65c9db02e9928df` · Technical cut ready; human acceptance pending. Prior published cut remains done within its documented scope.

## Specs

- S1: «si a todo :1. Descargas y EXIF: contrastar el aviso del revisor sobre la interceptación de URLs del test y completar la prueba efectiva de descarga, lectura de metadatos y
    agrupación semanal.
 2. Privacidad del historial: definir si los roles autorizados deben ver todos los retiros o sólo los de sus salas. Hoy el comportamiento es global.
 3. Dictado con micrófono real: probar permisos del navegador, reconocimiento y recuperación ante errores. Lo automatizado usó reconocimiento simulado.
 4. Cron en Windows: validar el instalador en el entorno de destino e instalar la tarea si corresponde. No se instaló.
 5. Aceptación visual y operativa integral: recorrido manual de los módulos en escritorio y móvil. Las pruebas focalizadas no reemplazan esa aceptación.»
- S2: «superadmin=directora , personal pedagogico = auxiliar. ambos roles deben ver y saber donde esta el niño y que le sucedio/sucede»
- S3: «no, no funciona el dictado,en chrome, talvez tenga que ver con algo de seguridad? no me dice cual es el problema, o talvez mientras hablo, no escribe.. no visualizo.. cuestion, es como si no hiciera nada. y si lo abro en Brave :No se pudo usar el micrófono (network). .... ni me deja intentarlo». Correct the existing speech dictation behavior and its error feedback; this does not authorize a new API or backend. A Chrome security cause is a question, not a confirmed diagnosis.

## Tasks

Record evidence and scoped commits when available; remaining commit routing belongs to the orchestrator.

- **T1 — Privacy and read visibility (first)** · S1, S2 · Implemented and committed as `7d1962e72139598d56788859cabbef8455a127fe`; independent checks 53/45 PASS. Native review `review-643c6a946422f05b` closed ACK. The native advisory R3-directora-custody-access CRITICAL claim «El rol Directora queda excluido de la consulta de custodia aunque el candidato lo incorpora como rol autorizado en otras rutas y pruebas.» was refuted by role normalization; no correction needed.
- **T2 — Windows cron** · S1 · `377c66ed161fb4be6eea61e39279dc326b90334c`: 27 stub checks independently PASS; native `review-37bd7bb69ca0b708` CLOSED ACK. Informational advisory R4-query-failure-path: query failure treated as absence; no `/F` safe-overwrite guard. Human chose «Instalar deshabilitada, sin ejecutar cron»: actual `SGIEL-Cron-Nocturno`, verified State Disabled, Enabled false, PHP 8.5.12, current Interactive/Limited identity; never run, no DB touched.
- **T3 — Download and EXIF** · S1 · Eight real download responses hashed plus ten hashes from the old interceptor refute the prior advisory; EXIF grouping PASS.
- **T4 — Real microphone** · S1, S3 · Human acceptance FAILED before the fix: Chrome showed no transcription or explanation, Brave reported `No se pudo usar el micrófono (network).` `c786270` fixes interim states, timeout and retry; 43 PASS. Real human retest pending; no assumed network or Chrome security cause, no real acceptance PASS. Live preview job 22 `http://127.0.0.1:62568/sgiel/memoria-anual`: fresh source, no-store, real ASR without fake; POST 405 is synthetic only.
- **T5 — Desktop and mobile acceptance** · S1 · Six desktop/mobile viewports and GET/POST smoke PASS; blocked on human visual and operational walkthrough, not replaced by automation.
- **T6 — Review, documentation and delivery** · S1, S2, S3 · Technical cut ready, not global completion. `c786270` assessed medium, reviewDue=false, independent verification not required; no extra ceremonial review. Three new commits are local and not yet pushed; parent may separately publish the technically verified cut within authorized scope, with microphone and visual acceptance still pending.

## Boundaries

Tracking only at creation: no application, test or OS changes. No real database, private configuration or private data reads; no repeat of the old one-shot PDF, migration or space checks. Installation and real-database execution require their own safe, approved follow-up. Preserve the prior published cut and its scoped completion; it is not global acceptance.

## Log

Original request: «si a todo :1. Descargas y EXIF: contrastar el aviso del revisor sobre la interceptación de URLs del test y completar la prueba efectiva de descarga, lectura de metadatos y
    agrupación semanal.
 2. Privacidad del historial: definir si los roles autorizados deben ver todos los retiros o sólo los de sus salas. Hoy el comportamiento es global.
 3. Dictado con micrófono real: probar permisos del navegador, reconocimiento y recuperación ante errores. Lo automatizado usó reconocimiento simulado.
 4. Cron en Windows: validar el instalador en el entorno de destino e instalar la tarea si corresponde. No se instaló.
 5. Aceptación visual y operativa integral: recorrido manual de los módulos en escritorio y móvil. Las pruebas focalizadas no reemplazan esa aceptación.»

Prior request: «superadmin=directora , personal pedagogico = auxiliar. ambos roles deben ver y saber donde esta el niño y que le sucedio/sucede»

T4 human acceptance failed and the task is reopened for correction and real retest. Human report: «no, no funciona el dictado,en chrome, talvez tenga que ver con algo de seguridad? no me dice cual es el problema, o talvez mientras hablo, no escribe.. no visualizo.. cuestion, es como si no hiciera nada. y si lo abro en Brave :No se pudo usar el micrófono (network). .... ni me deja intentarlo»
