# Implementation ledger for the next specification revision

This ledger complements, but does not replace, `project-specification.md`. Preserve the original baseline until a deliberate documentation revision. Record verified outcomes, deviations, decisions, checks and commit references; never describe pending features as implemented.

> **Registro histórico, no agenda vigente.** Estado, prioridades, diferidos y handoff únicamente en el [maestro](backlog-maestro.md). Las menciones de «actual», «pendiente» o «próximo slice» de abajo pertenecen a sus cortes; alertas por dosis, Dompdf y borrador inválido ya tienen resultados posteriores allí. No reiniciar ciclos ni inferir despliegue desde este ledger.

## Reconciliación histórica y límites

Git comprobado antes de esta preparación documental: HEAD `99b452991f59201748b8809da7e88efb0d252ee5`, rama `feat/sprint-1-security`, índice/versionados limpios; solo `odd/scratch/kitchen-b986bb3b23e4/` sin seguimiento, conservado. Ver [estado vigente en el maestro](backlog-maestro.md) y [seguimiento de reanudación](../odd/tasks/cleanup-and-resume.md).

El padre aportó consulta `Database::getConexion` exit 0: MySQL 8.4.3, base `sgiel`, 25 BASE TABLES; servicio SGIELMySQL Running. No acredita paridad ni cierre de módulos; contradice 28 tablas/paridad completa. Este escritor no consultó la base. Las entregas de abajo son evidencia histórica atribuida, no verificación actual de todos los CU ni certificación legal.

El canónico conserva resultados posteriores acotados: T36/L104, 254 controles independientes en dos intentos; T42/L98, 170; T43/L109, 344; T44/L110, 204 del padre. No sumar corridas como cobertura independiente. Alertas por dosis pendiente S1–S4 siguen sin implementar como unidad: falta vínculo persistido y creación/resolución. Preparación documental de T3, no entrega de comportamiento.

## Corte M1 — 2026-11-17

[Handoff técnico](evidencias/cierre-tecnico-modulo-1.md): **M1 OPEN/parcial, bloqueado operativamente**, no entregado en producción. Las afirmaciones iniciales de este ledger son cortes históricos; el maestro manda sobre ellas.

| Entrega | Commit real comprobado por metadatos Git | Evidencia y pendiente |
| --- | --- | --- |
| CU03 dominio | `ef9c098` | Independiente SQLite53; OTP15 min, tres solicitudes/15 min por cuenta e IP, cinco intentos |
| Factory MySQL Windows | `e74d2d9` | Guardas28 + identidad/parada/cleanup nativo; no limpieza histórica |
| CU03 persistencia y026 | `940fe3b` | Independiente MySQL41 con migración real aislada;026 no aplicada live en esta unidad, sincronización schema reservada M4 |
| CU03 web | `c476c56` | Independiente HTTP73 offline, nueve diferenciales autenticados incluidos; SMTP/recepción/despliegue pendientes |
| CU04/kiosco | `8d514d8` | Independiente25 runtime; cuatro familias consumidoras verificadas;70 anteriores históricos, seguros/IA no recorridos |
| Acceso/auditoría y CU56 | `49c3ceb` | Independiente135 MySQL; CU56 público revoca sesión previa en siguiente solicitud. Actor SQLite43 independiente resuelto; sin concurrencia/CAS completa |

No sumar comprobaciones como cobertura. CU03 pasa a Parcial funcional implementado/verificado offline en el maestro, no Completado desplegado. Responsable de correo debe realizar el diagnóstico manual público; operador explícito, inventario, respaldo/restauración y ventana preceden cualquier aplicación. Manual intacto. Revisión nativa previamente indisponible no equivale a aprobación; disposición del padre. Esta unidad solo documenta, sin runtime ni acceso privado.

## Entregas y afirmaciones históricas (alcance limitado)

| Delivery | Implementation / decision | Git evidence | Detailed evidence |
| --- | --- | --- | --- |
| Security foundation | Native PHP MVC, login/logout, CSRF, current-account RBAC, audit, dedicated runtime DB credentials; existing records preserved | `22a1043`, `05edee9` | `../odd/tasks/sprint-1-security.md` |
| CU-05 | SuperAdmin read-only audit filters and pagination | `24b4398`, `fd7de4c` | `../odd/tasks/audit-history.md` |
| CU-04 | Versioned settings, atomic audit, additive migration; documented vacancy window72h and availability12h | `b3f3864`, `5b53efd` | `../odd/tasks/system-settings.md` |
| CU-06 | Protected personnel search/detail, active default, filters, pagination, no secret fields | `a18c3fb`, `4a054da` | `../odd/tasks/personnel-search.md` |
| Reused libraries | Composer lock/autoload, phone-lite WhatsApp links, PHPStan dev-only; Playwright already available | `8c9cdbd`, `06e7192` | `reusable-libraries.md`, `../odd/tasks/reusable-libraries.md` |
| Administrative CSV and private licensing | Filtered personnel export, formula-prefix escaping,1000-row cap; private academic proprietary notice without a fee or invented owner | `7f1795d`, `be619b9` | `../odd/tasks/personnel-csv.md`, `../LICENSE.md` |

CU-07 delivered in `09b1931`: protected registration, native PIN hashes, atomic specialization/audit, no web account. Migration002 widened PIN storage preserving legacy values; private backup restored/validated before live DDL. Independent85 HTTP19 Apache4 config8 phone/MySQL/lint passed; separately authorized corrected PHPStan exit0 covers phone service only. Prior static invocation failures127 and1 remain recorded. Four-lens review `review-81dfae41d2d5a866` approved and exact acknowledgement burned before staging. See `../odd/tasks/personnel-registration.md` and `engram-compatibility.md`.

CU-08 delivered in `79e4945`: active personnel edit, user-approved audited DNI correction, PIN/account/state excluded, stale409, atomic audit and auxiliary assignment guard.100 HTTP,19 Apache,4 config,8 phone/MySQL/lint/PHPStan passed; PHPStan scope remains phone service only. Independent verifier and native4lens review approved/acknowledged before staging. No simultaneous race, authenticated browser journey or baseline differential executed; auxiliary creation transition source-verified only. See `../odd/tasks/personnel-edit.md`. Engram restored with explicit clean-start consent: Core3.7.0, doctor10/10 and successful new-memory save; no previous memories imported, no OS boot autostart configured.

CU-09 delivered in `1a38855`: logical personnel/account deactivation, explicit reason/impact confirmation, own-account and last-admin guards, assignment replacement/critical alerts and atomic audit.109 HTTP and19 Apache passed; narrow grants/PIN-DELETE denial passed without live-row mutation. Independently authorized MySQL pass covers legacy/hash preservation, repeated request, last-admin rejection and second-connection lock timeout1205. Prior missing fixture and cursor probe failures corrected and retained in task log. Four-lens native review approved/acknowledged before staging. Future assignment writer must still check inactive eligibility; no full future-module race proof or authenticated browser claim. Windows status documented separately: MySQL/Engram startup configuration observed running, Apache transition and actual pre-login reboot unverified.

CU-10 implementado localmente: grilla recurrente de disponibilidad para Auxiliar de Sala vinculada a la sesión (`GET/POST /disponibilidad`), regla de anticipación configurable (`parametro_sistema.disponibilidad_horas`) que libera asignaciones a `Requiere Suplente` y genera alerta `Sala Descubierta`. Exigencia de horarios configurados para liberar turnos asignados (sin inventar horas por defecto). Pruebas deterministas de umbrales exactos y desfase temporal aprobadas (120 checks HTTP + pruebas MySQL scratch). La revisión nativa automatizada (`review-risk`) reportó límite de cuota temporal en el proveedor upstream de revisión (`codex-auto-review` cooldown). Esa sesión informó código y pruebas funcionales dentro de su alcance; no demuestra verificación completa actual ni despliegue integral.

CU-12 implementado: tablero directivo de asignación de salas y turnos (`GET /asignaciones`) y asignación directiva (`POST /asignaciones/asignar`). Validación de estado activo de la auxiliar, control estricto de colisión horaria (misma auxiliar en 2 salas el mismo turno/fecha), advertencia configurable de disponibilidad con posibilidad de forzado directivo excepcional (`forzar=1`), y resolución atómica de alertas de sala descubierta junto con auditoría. 130 checks HTTP, pruebas MySQL scratch y Apache PASS. Próximo slice: CU-13/14/15 Fichaje Kiosk (entrada/salida y resolución de jornada inconclusa).

CU-13, CU-14 y CU-15 implementados: Terminal de fichaje rápido en `/fichaje` para captura alternada de entrada y salida mediante DNI y PIN hasheado con cómputo de horas, y módulo `/jornadas/inconclusas` para regularización directiva auditada de fichajes inconclusos con justificación obligatoria. 144 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. Próximo slice: CU-16 y CU-17 Liquidación semanal de honorarios y recibo de liquidación.

CU-16 y CU-17 implementados: Liquidación semanal de honorarios con bloqueo preventivo por jornadas inconclusas (RN-03 y trigger MySQL), congelamiento histórico de tarifa horaria e informe imprimible A4 no fiscal de control interno (RN-08). 153 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. La declaración histórica de módulo completo no queda acreditada de extremo a extremo; conservar el resultado acotado informado. Próximo slice: Padrón y gestión de infantes (CU-18 Buscar infante, CU-22 Lista de espera FIFO).

CU-18 y CU-22 implementados: Buscador base del padrón de infantes (`GET /infantes`) con filtros combinados y visualización de grupos de hermanos en 3FN, y módulo de lista de espera dinámica FIFO (`GET /infantes/espera`, `POST /infantes/espera/encolar`) con validación de cupo agotado (cupo=0), orden de prelación estricto y auditoría. 162 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. Próximo slice: CU-24 Matricular infante en sala y CU-28 Consultar legajo integral de infante.

CU-24 y CU-28 implementados: Matriculación oficial en sala y turno con descuento atómico de vacante física, promoción de lista de espera a confirmada y bloqueo de sobrecupo (409), junto con la vista integral de legajo del infante (`GET /infantes/legajo?id=N`) cruzada con la cadena de custodia directiva activa de hoy. 170 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. Próximo slice: Asistencia diaria de infantes y alerta de cocina (CU-30 y CU-36).

CU-30 y CU-36 implementados: Toma de asistencia diaria en salitas y turnos bajo asignación directiva activa previa (CU-12), con cruzamiento automático en tiempo real hacia la cocina (`GET /comedor`), emisión de partes en `orden_comedor`, cálculo de raciones comunes y especiales, y alertas bromatológicas con dietas sustitutas cumpliendo la Ley N° 25.326. 174 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. Próximo slice: Componentes atómicos de Ficha Médica (CU-31 a CU-35).

CU-31 a CU-35 y CU-37 implementados: Ficha médica infantil fraccionada en 3FN (datos clínicos basales, carnet digital de vacunas, alergias con dieta sustituta para cocina, apto físico y electrocardiograma con validación estricta de indicaciones ante patologías) y administración de pólizas de seguro institucional (convenio EBY). 186 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. La declaración histórica de «MVP completado al 100%» no está sustentada como estado actual; la matriz de cierre mantiene brechas funcionales, de integración y despliegue.

Puntos 2, 3 y 4 post-esqueleto implementados:
- Punto 2: Motor Dompdf instalado vía Composer; servicio `PdfService` para descarga de PDFs binarios A4.
- Punto 3: Cronjob nocturno automatizado (`bin/cron.php`) cubriendo CU-40 (cierre a inconclusas a las 23:59), CU-38 (vencimiento de seguros EBY a 7 días), CU-39 (inasistencias reiteradas por parámetro institucional) y CU-41 (expiración de vacantes a 72hs y efecto dominó FIFO).
- Punto 4: Memoria anual institucional con IA local Ollama (`GET/POST /memoria-anual`, CU-42 y CU-43) con métricas cuantitativas del ejercicio, supervisión y sellado oficial humano (*Human-in-the-loop*) y descarga en PDF foliado.
195 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. La afirmación histórica de «100% de los 43 Casos de Uso» no acredita cierre actual: hay funciones pendientes y evidencia parcial; no inferir porcentaje de estos conteos.

## Changes to reconcile into the next specification

- Administrative CSV is an explicitly accepted extension, not a replacement for institutional PDF reports. Preserve access restrictions, permitted fields, limits and spreadsheet-import caveat.
- Contact links use validated phone metadata and do not send messages automatically or establish WhatsApp membership.
- The authoritative vacancy deadline is72h. Legacy physical identifiers mentioning120h remain unchanged until the waitlist module coordinates a safe migration.
- Settings do not retroactively rewrite individual personnel rates or existing business records.
- Private academic licensing and third-party notices are now explicit. University ownership/submission rules still need confirmation by the human; no publication permission is implied.
- Migration002 widened PIN storage to VARCHAR(255); new registrations use native hashes. Legacy values remain unchanged. Kiosk transition/reset remains unresolved; no legacy authentication fallback was added.

## Evidence and limitations

Latest CSV unit:72 HTTP,18 Apache,4 configuration,8 phone checks passed; PHPStan passed on the configured phone service only. Composer strict validation, platform checks and audit passed. Six differential public queries matched prior behavior except authorized export UI/formatting. Four-lens native review approved and acknowledged before staging. No live-record rewrites or push.

Authenticated HTTP/Apache tests use synthetic isolated accounts/state. Existing browser smoke covers guests; do not claim an authenticated real-browser journey. Historical initial-review authority incident remains preserved, not repaired. Engram runtime contract is incompatible; versioned files provide continuity, not a claim of successful Engram persistence.

## Update rule

For every subsequent delivery, add one row with its actual commit and task evidence. Record scope changes and unresolved decisions immediately. Update relevant help/README alongside behavior. Before revising the original document, reconcile this historical ledger with task logs and the master backlog, identify implementation vs proposal, then synchronize both baseline copies intentionally. Never include credentials, private backups, personal rows or raw tokens.
