# Finalización funcional de SGIEL
Seguimiento de los cinco bloques aceptados y del cierre integrado. T1 completada en alcance acotado; iniciativa completa aún pendiente.
Base: `38b2259`, rama original `feat/sprint-1-security`. Rama de seguimiento actual contrastada: `feat/functional-completion`; commit de T1 pendiente del padre.

## Specs

S1. Autorización humana literal: «realiza todos esos, 1,2,3,4,5 tienes la autorizacion».

S2. Propuesta aceptada literal: «1. Matrícula, cupos y FIFO, porque varias operaciones comparten ese estado. 2. Tutor, observaciones y custodia. 3. Ausencias y kiosco. 4. Recuperación de cuentas, seguros y parámetros. 5. IA/reportes; offline después de resolver su diseño.»

S3. Decisión humana literal: «Autorizar cuenta temporal aislada».

S4. Decisión humana literal: «''ahora has rechazo seguro y contingencia manual'', pero quiero que dejes anotado o preparado en una carpeta ''to do'' hacer cuando termine de programar todo el sistema ,'' diseñar registro offline del dispositivo''».

S5. Decisión humana literal: «Cadena sobre rama de seguimiento — recomendado». Estrategia aceptada: deliverystrategy auto-chain, chain_strategy feature-branch-chain; sin push/PR y rama de seguimiento a cargo del padre.

## Alcance y continuidad

Esta iniciativa organiza el trabajo autorizado en S1–S2; no redefine las reglas de producto de los módulos existentes. El bootstrap fue únicamente documental; el cierre acotado de T1 y su evidencia posterior se distinguen debajo de esa preparación histórica. No se afirma cierre global ni despliegue del sistema.

El orden de ejecución se divide en unidades acotadas. La primera unidad conocida es CU23: aceptación/rechazo y guardas FIFO conforme a los contratos existentes. Antes de modificar fuentes, su escritor deberá leer [reservas y vacantes](../../docs/evidencias/reservas-vacantes.md) y [pendientes técnicos](../../docs/evidencias/pendientes-tecnicos.md), contrastar el código vigente y delimitar superficies y validaciones de esa unidad con el padre. Las diferencias entre evidencia histórica y código actual se reconcilian, no se resuelven descartando trabajo válido ni suponiendo cierre.

El estado `pending` significa pendiente en este nuevo plan, no ausencia de código previo. La evidencia histórica conserva su alcance y sus limitaciones. Ninguna tarea nueva reinicia presupuestos de corrección o verificación agotados, concede reintentos ni sustituye las autorizaciones específicas que correspondan.

Offline se separa del resto del quinto bloque. S4 resolvió la decisión: rechazo seguro y contingencia manual como trabajo actual pendiente de T7; diseñar registro offline del dispositivo después de terminar la programación, registrado en [to do](../../to%20do/device-offline-registration.md). No hay bloqueo decisional vigente. No se adopta caché de PIN ni sincronización por inferencia; T1 no implementa T7.

## Tasks

T1 | S1–S2 | Ruta: escritor acotado; CU23 aceptación/rechazo y guardas FIFO, contratos existentes antes de editar | Estado: done — alcance CU23 acotado aceptado tras PASS independiente mwhd9g6e-11-joy5; límites explícitos conservados | Commit: pendiente del padre.
T2 | S1–S2 | Ruta: escritor acotado; CU26/CU27, capacidad compartida y ciclo de vida, continuidad del contrato de T1 | Estado: pending | Commit: ninguno.
T3 | S1–S2 | Ruta: unidades acotadas de tutor, observaciones y custodia; reconciliar implementación y evidencia existentes | Estado: pending | Commit: ninguno.
T4 | S1–S2 | Ruta: unidades acotadas de ausencias y kiosco; conservar contratos existentes y separar offline en T7 | Estado: pending | Commit: ninguno.
T5 | S1–S2 | Ruta: unidades acotadas de recuperación de cuentas, seguros y parámetros; respetar límites históricos de verificación | Estado: pending | Commit: ninguno.
T6 | S1–S2 | Ruta: unidad acotada del pipeline IA/reportes; contrastar implementación y evidencia antes de intervenir | Estado: pending | Commit: ninguno.
T7 | S1–S2,S4 | Ruta: rechazo seguro y contingencia manual ahora; diseño offline diferido hasta terminar la programación, registrado en to do/device-offline-registration.md | Estado: pending — decisión recibida; implementación no iniciada | Commit: ninguno.
T8 | S1–S2 | Ruta: padre; aceptación integrada y cierre documental según resultados efectivos y pendientes explícitos | Estado: pending | Commit: ninguno.

## Ruta de ejecución y control

- Primera unidad prevista: T1. Unidades en ejecución al iniciar este documento: 0. T1 done acotada, T2 próxima pending; 0 unidades en ejecución. Commits de tareas de esta iniciativa: ninguno, commit cohesivo de T1 pendiente del padre.
- Cada unidad de implementación tendrá su propia delimitación, clasificación de riesgo y contrato de validación; este seguimiento no autoriza comandos de prueba ni cambios de base real por sí solo.
- Los ítems de riesgo 2, 3 y 4 aplican como referencia general de la iniciativa; no se adjudican automáticamente todos a cada unidad. El padre clasifica cada unidad antes de ejecutarla.
- Previsión de entrega: más de 400 líneas cambiadas en el conjunto de la iniciativa, no en este bootstrap ni como cuota de implementación.
- Estrategia de entrega confirmada S5: `auto-chain`, `feature-branch-chain`, sobre `feat/functional-completion`. El padre conserva la revisión, las decisiones de commit y la interacción con el usuario. No hay autoridad de PR ni push.
- El cierre integrado de T8 debe distinguir implementación acotada, evidencia disponible, aceptación y pendientes; no trasladar resultados antiguos como si fueran verificaciones nuevas.

## Referencias históricas de solo lectura

Estos documentos mantienen su historia, estados, límites y evidencia. Este archivo es una entrada de continuidad, no una sustitución ni un reinicio de sus tareas.

- [Seguimiento post-esqueleto](post-skeleton-completion.md): autorizaciones y resultados históricos, incluidos presupuestos y verificaciones pendientes.
- [Lista de espera infantil](infant-waitlist.md): antecedente de padrón y FIFO.
- [Reserva de vacantes: alcance parcial](../../docs/evidencias/reservas-vacantes.md): contrato compartido y límites de la prueba de reservas.
- [Dependencias técnicas pendientes](../../docs/evidencias/pendientes-tecnicos.md): referencias para CU23, CU26/CU27, cuentas y parámetros; no equivale a inventario completo ni cierre.

## Cierre actual de T1

S1–S2 cubiertas en la unidad CU23 manual y guardas de cola, no en todos los frentes de la iniciativa. Padre informa PASS independiente `mwhd9g6e-11-joy5`: 52 HTTP de fixture, 27 regresión y diferencial contra base; inspección de evidencia del escritor de 27 controles nativos y 8 de index/login reales. No se afirma reejecución independiente nativa. Spot del padre: 52 PASS. Rechazo exitoso y snapshots completos mediante index real permanecen limitación explícita no bloqueante del alcance aceptado, sin defecto observado; no se agregan pruebas ni correcciones.

Limpieza comunicada por padre exit0: DROP USER cu23_26ddf9ed625309f3@127.0.0.1 y DROP DATABASE sgiel_cu23_verify_23fad681c2405fe3; archivo vacío propio tests/vacancy-reservations.php.tmp retirado por padre. No reejecutar modos mutantes contra artefactos eliminados. No consta limpieza del residual temporal exterior anterior. Presupuestos agotados negocio2/2 y harness1/1, sin reinicio. T2 próxima pendiente; sin CU26/CU27, T7 ni cierre global acreditados.

S3–S5 están presentes literalmente en el archivo actual: una referencia de verificador que solo mencione S1–S2 no representa su contenido vigente. S4/T7 pending por implementación, no por decisión. Backlog offline diferido preservado. Rama observada feat/functional-completion; commit pendiente del padre, sin push/PR.

## Verificación del bootstrap (historia)

Cambio documental pasivo: no corresponde RED/GREEN funcional porque no cambia comportamiento ejecutable. La comprobación de esta unidad se limita a estructura del documento, enlaces locales, diff y conservación del estado ajeno. No se ejecutan pruebas, runtime ni base de datos.

Las validaciones futuras se fijarán en cada delegación; aquí no se presentan comandos ni resultados funcionales nuevos. Tampoco se declara superado ningún bloqueo de verificación histórico.

## Log

L13. Cierre documental T1/S1–S2 por instrucción del padre: independiente mwhd9g6e-11-joy5 PASS 52 HTTP/27 regresión/diferencial; inspeccionó evidencia nativa27/index8, sin afirmar nueva ejecución independiente nativa; padre spot52 PASS. Límite no bloqueante aceptado: rechazo exitoso y snapshots completos por index real no ejecutados, sin defecto observado. T1 done acotada, T2 pending, cero escrituras fuente en este cierre. Rama feat/functional-completion contrastada. Padre comunica limpieza exit0 de cuenta cu23_26ddf9ed625309f3@127.0.0.1, DB sgiel_cu23_verify_23fad681c2405fe3 y tmp vacío; no reejecución mutante. S3–S5 vigentes y T7 decisión resuelta, trabajo pendiente; to do offline posterior conservado. Negocio2/2 y harness1/1 agotados; commit pendiente del padre, sin cierre de iniciativa.

L11. Tras retirada exacta del trigger por padre, `php tests/vacancy-offers-http.php --integration` exit0, 8 PASS con index/AuthMiddleware/login reales y cuenta fixture no-root: guest303, login200/303, vista200, CSRF403 exacto, aceptar200 exacto, decisión contraria409 exacta, Directora operativa inactiva403 exacto. Cuenta retenida para padre cu23_26ddf9ed625309f3@127.0.0.1, SELECT/INSERT/UPDATE solo sgiel_cu23_verify_23fad681c2405fe3; secreto solo runtime. Sin rechazo exitoso real ni snapshots HTTP de efectos en esta ejecución: pendientes explícitos.

L12. --native-existing usa exclusivamente fixture existente. Primera ejecución exit255: tras aceptación/matrícula la fixture no aisló la matrícula vigente y el rechazo siguiente recibió oferta vencida; defecto del harness, no código de negocio. Única corrección harness consumida: marcar matrículas anteriores Inactiva entre escenarios y desactivar caché de estadísticas information_schema para observar contadores reales. Segunda ejecución `php tests/vacancy-reservations.php --native-existing` exit0, 27 PASS. Solapamiento InnoDB acreditado en tres pares: aceptar/matricular (una matrícula/debito físico, reserva no doble), rechazar/cron (un sucesor, cron0 expiradas, 2 auditorías), rechazar/encolar (rechazook, encolar denegado por cupo físico existente, 1 auditoría). Workers exit0 stderr0; contadores observados sin exigir rollback: matrícula2→3/auditoría7→8, luego auditoría8→10→11, lista4 constante. Hash conteos vivos antes/después igual 0cc11e15308678b61b5934389063e29a8827f651156918466478cf568cdc31be. Sin nueva DB, limpieza ni source fixes. Negocio2/2 y harness1/1 agotados. T1 awaiting_verification; falta independiente de nuevas pruebas y HTTP rechazo exitoso/efectos completos, no se afirma cierre.

L10. Harness --integration preparado en tests/vacancy-offers-http.php para cuenta temporal restringida e index/login reales. php -l exit0; ejecución única exit2 en guarda previa: fixture_audit_failure retenido impide auditoría legítima de login. Sin cuenta creada, sin secreto emitido, sin pruebas HTTP ni mutación fixture en esta ejecución. Padre debe retirar ese trigger exclusivamente de sgiel_cu23_verify_23fad681c2405fe3 antes de ejecutar el harness; escritor no realiza limpieza prohibida. Harness no certificado de extremo a extremo; matriz concurrente adicional pendiente. Correcciones negocio 2/2 agotadas, corrección nueva harness 0/1 utilizada; no retry. T1 awaiting_verification. S3–S5 y backlog S4 documentados; sin implementación T7 ni mutación Git.

L9. Decisiones humanas exactas incorporadas como S3–S5, sin alterar S1–S2. Cuenta temporal aislada autorizada únicamente para fixture; secreto aleatorio solo runtime. T7 pasa de decisión pendiente a trabajo pendiente de rechazo seguro/contingencia manual; diseño offline posterior separado en carpeta literal to do, sin código offline aquí. Estrategia feature-branch-chain/auto-chain, sin push/PR; padre crea rama y realiza commits. Presupuestos CU23 2/2 agotado, harness una corrección restante, sin reinicio.

L8. Padre informa independiente mwhbu9pr-x-ok1o PASS 52 HTTP/27 regresión/diferencial. Autorización nueva solo harness de verificación, sin cambio de negocio ni reinicio (2/2 agotado). Implementado --native opt-in en tests/vacancy-reservations.php, sin config/credenciales productivas. Ejecución única exit 0: 10 PASS nativos, dos procesos respond(false) concurrentes acreditados por data_lock_waits mientras barrera retiene espacio; workers exit0 stderr0, una promoción/auditoría sin débito físico y rollback íntegro ante fallo auditoría. Fixture retenida sgiel_cu23_verify_23fad681c2405fe3, DDL SHA256 32895de1f5cc4bc392930cb484e6965a9b0e9950a77bb5dc8dd1161c1657e9b1. Conteos vivos antes/después mismo hash 0cc11e15308678b61b5934389063e29a8827f651156918466478cf568cdc31be. php -l harness exit0; regresión normal 27 PASS exit0. Sin interleavings cron/matrícula/encolar ni prueba contadores InnoDB. Index real sin prueba: Database exige cuenta MySQL no-root con contraseña, sin inyección SQLite; root fixture autorizado no satisface guarda y crear grants/usuarios no está autorizado. No se leyó local.php. T1 awaiting_verification; sin reintento nativo, corrección harness consumida 0/1; limpieza DB y tmp anteriores por padre. Sin source behavior edits/commits/review.

L7. Corrección final T1/S1–S2 tras hallazgo independiente mwhbf2p0-v-e8dd, contrastado con docs/project-specification.md:887–897: rechazar exige dominó FIFO. RED público exit 255 en `FAIL rejection promotes next FIFO with fresh deadline/token and one audit without physical decrement`. Única corrección restante: respond(false) reutiliza promoteAvailable(space,1) antes de auditoría/commit, bajo bloqueo de actor/espacio; no consume cupo físico. GREEN `php tests/vacancy-offers-http.php`: 52 PASS exit 0, stderr no observado; incluye idempotencia sin segunda promoción, fechas/token nuevos, una auditoría, FIFO fecha/ID omitiendo matriculados y rollback completo ante fallo de promoción/auditoría; vencidos sin mutación. `php tests/vacancy-reservations.php`: 27 PASS exit 0. Diferencial con base completa 38b2259f167c1a57028d1e80b83e28dc6efdd8eb: exit 0, base/candidato exit 0 stdout 1378 bytes idénticos stderr 0, efectos públicos previos iguales. Presupuesto 2/2 consumido, ninguna corrección automática restante; T1 sigue awaiting_verification, pendiente revalidación independiente y prueba MySQL aislada futura autorizada por padre. Sin limpieza del tmp accidental ni residual exterior, sin base productiva/commit/review. La promoción inmediata sustituye la interpretación incorrecta anterior, no los hechos históricos de sus pruebas.

L6. Continuación T1, mismo presupuesto: `php tests/vacancy-reservations.php --differential 38b2259` exit 0, base y candidato exit 0/stdout 1378 bytes idénticos/stderr 0; 27 checks por lado y efectos públicos idénticos de cron, FIFO, reserva, matrícula y duplicado. Scratch temporal propio con solo cinco modelos vía git show y runner, limpiado en teardown; suite normal sin dependencia de historia Git. Guardas nuevas son deltas intencionales. `php tests/vacancy-offers-http.php` final 45 PASS, exit 0 sin stderr observado; vista real/formularios POST CSRF/IDs sin tokens y despacho index estructural (no certificación HTTP de autenticación real). `php tests/vacancy-reservations.php` 27 PASS exit 0; nueve lints PHP exit 0. Sin corrección funcional adicional: sigue 1/2 disponible; corregido conteo declarado del runner (45, no 43). No se retiró scratch residual exterior anterior. Incidente: se creó accidentalmente archivo vacío fuera de superficie `tests/vacancy-reservations.php.tmp`; se conserva para retirada por padre, no autoriza ampliar superficie ni borrar. T1 awaiting_verification, faltan independiente y prueba MySQL/concurrencia, sin cierre ni base real.

L5. T1/S1–S2: implementado candidato manual CU23 con rutas POST/CSRF, política Directora activa también en transacción, aceptación Confirmada sin matrícula ni descuento físico, rechazo idempotente, auditoría mínima atómica, vista sin tokens, orden fecha/ID y guardas contra matrícula previa. RED `php tests/vacancy-offers-http.php` exit 255 `FAIL public acceptance`; RED posteriores antes de cada guarda nueva. GREEN final del mismo comando: 34 PASS, exit 0, sin stderr; `php tests/vacancy-reservations.php`: 27 PASS, exit 0, sin stderr. Una corrección lógica consumida (teardown retenía PDO y dejó scratch SQLite); 1/2 restantes, sin reiniciar historia. Pruebas HTTP con router aislado y modelos reales SQLite; snapshots internos no equivalen a lecturas públicas ni contadores MySQL. Falta diferencial contra base: no comando exacto delegado para su script/copia aislada; falta HTTP del index completo, vista, autenticación y concurrencia MySQL. Padre debe verificar independientemente antes de declarar T1 done. Sin base real, commits, staging, revisión ni instalación. Tamaño menor que previsión inicial; no se minificaron ni omitieron verificaciones para alcanzar una cuota.

L4. T1: selección humana exacta `approve_cu23_index_surface`: «Autorizar index.php para CU23». Se agrega únicamente el despacho de aceptar/rechazar a las diez superficies originales. Aceptar significa Confirmada pendiente de matrícula, sin consumir cupo físico. Flujo anónimo por token diferido. L65 y L68–L70 históricos conservados: nueva conducta acotada autorizada, no reinicio de ciclos; presupuesto local 0/2 correcciones. Sin acceso a base real. Previsión inicial: aproximadamente 450–600 líneas nuevas entre implementación, fixture HTTP y pruebas de seguridad/estado; se separan por responsabilidades sin omitir comprobaciones.

L1. Autorización humana literal: «realiza todos esos, 1,2,3,4,5 tienes la autorizacion».

L2. Propuesta aceptada literal: «1. Matrícula, cupos y FIFO, porque varias operaciones comparten ese estado. 2. Tutor, observaciones y custodia. 3. Ausencias y kiosco. 4. Recuperación de cuentas, seguros y parámetros. 5. IA/reportes; offline después de resolver su diseño.»

L3. Bootstrap documental: base `38b2259`, rama `feat/sprint-1-security`; el estado observado antes de escribir solo mostraba el directorio ajeno sin seguimiento `odd/scratch/kitchen-b986bb3b23e4/`, conservado sin cambios. Se crea únicamente este archivo; T1–T6 y T8 pendientes, T7 bloqueada por decisión de producto, 0 unidades en ejecución y ningún commit de tarea. Sin implementación ni verificación funcional nueva; no se reinician presupuestos históricos.
