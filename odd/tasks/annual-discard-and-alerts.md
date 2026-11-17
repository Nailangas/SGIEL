# Descarte anual y alertas para Dirección
Plan autorizado: 3 tareas; T1/CU54 activa como preparación prioritaria, T2/CU50 y T3/CU51 pendientes. Esta unidad solo crea este documento; no implementa ni cierra módulos.

## Specs

Las siguientes son citas exactas de la **propuesta del padre aceptada por el humano** mediante «si apruebo». No son la formulación original del usuario. Las intervenciones humanas literales recibidas se conservan en el Log.

- **S1.** «Descartar borrador anual: conservarlo como “Descartado”, con fecha, responsable y motivo. No borrarlo ni permitir descartar uno aprobado.»
- **S2.** «Apto físico vencido: alertar a Dirección desde el día siguiente al vencimiento, sin mostrar información clínica innecesaria y sin duplicar la alerta pendiente.»
- **S3.** «Asistencia de sala sin registrar: alertar a Dirección al terminar el turno si falta la carga. No marcar automáticamente a los infantes como ausentes.»

## Prioridad y límites

La excepción humana transmitida por el padre permite priorizar este trabajo de M12 sin cerrar M1 ni M2 ni esperar el cierre secuencial de los módulos anteriores. No es un permiso general para saltar módulos. Se preservan [el plan secuencial y sus pendientes](modules-sequential-completion.md): M1 pausado/abierto, con correo y seguridad pendientes; M2 abierto/parcial, con independiente aplicable, revisión/disposición y entrega pendientes. No se altera ese archivo ni el [backlog maestro](../../docs/backlog-maestro.md), que sigue siendo canónico para estados CU/BM y cierre integrado.

La autorización actual es **solo planificación y lectura estática**. No se modifican producto, pruebas, esquema ni migraciones; no se ejecutan runtime, PHP, servidores, conexiones, DDL/DML, llamadas IA, instalaciones ni red. Sin configuración privada, credenciales, datos reales, limpieza de archivos ajenos, stage ni commit. Una tarea activa no concede ejecución: el padre debe delimitar superficies, ejecutor, presupuesto y comandos exactos antes de la futura implementación. Revisión, disposición y operaciones Git pertenecen al padre.

## T1: alcance futuro comprobado y preparado

### Superficies candidatas, no autorización actual de escritura

| Ruta exacta | Cambio futuro acotado |
| --- | --- |
| `config/routes.php` | Incorporar la acción POST de descarte en el grupo anual restringido a `SuperAdmin`; verificar su despacho real antes de editar y detenerse si requiere otra superficie. |
| `controllers/AnnualReportController.php` | Entrada pública de descarte con CSRF, validación de datos, mensajes y redirección coherentes con el flujo anual. |
| `models/AnnualReportAI.php` | Transición atómica de borrador a `Descartado`, control de estado/snapshot, auditoría y rollback; preservar contenido e identidad del registro. |
| `views/reports/annual.php` | Sustituir exclusivamente la indisponibilidad de CU54 por el flujo autorizado; mostrar estado, fecha, responsable y motivo escapados, sin habilitar aprobación de descartados. CU53 continúa fuera de alcance. |
| `database/schema.sql` | Reflejar el contrato canónico del descarte sin eliminar columnas, filas ni estados existentes. |
| `database/migrations/023_memoria_anual_descarte.sql` | Preparar solamente migración aditiva de metadatos y ampliación del enum; nunca aplicarla en esta unidad. |
| `tests/annual-report-discard.php` | Nuevo archivo enfocado de pruebas de interfaz pública, rechazo sin efectos y preservación. |
| `docs/evidencias/descarte-memoria-anual.md` | Documentar operación, límites y evidencia realmente observada; no declarar pruebas o despliegue aún no ejecutados. |

La lista del directorio `database/migrations/` termina actualmente en `022_liquidacion_jornadas.sql`: el siguiente número observado es **023**, sin colisión de prefijo en esa lectura. Revalidar inmediatamente antes de crear la migración; este plan no reserva el número ni autoriza renumerar archivos ajenos. Los dos archivos futuros de prueba/evidencia no existen en las búsquedas acotadas realizadas.

### Datos y atomicidad

Preparar en `memoria_anual_ia` campos nullable para fecha/hora del descarte, actor responsable y motivo; ampliar `estado_documento` con el literal `Descartado`, conservando los valores anteriores y sus restricciones válidas. Mantener compatibilidad con registros previos sin inventar responsables, fechas ni motivos históricos. Alinear esquema canónico y migración preparada, con validación del layout esperado antes de cualquier aplicación futura expresamente autorizada. **No borrar filas, no backfill, no aplicar migración ni efectuar operación sobre una base real.**

El descarte debe conservar el borrador y sus demás contenidos, registrar fecha/responsable/motivo válidos y producir una sola auditoría en la misma transacción. Reutilizar los mecanismos existentes de autorización, CSRF, validación, lectura y auditoría, preservando sus invariantes; comprobar el estado y snapshot bajo protección transaccional. Un aprobado no es descartable. Un duplicado, snapshot obsoleto, motivo inválido o fallo de auditoría no debe dejar cambios parciales. La identificación precisa del registro debe respetar el esquema actual; no asumir unicidad por año que el esquema no declara.

### Interacción pendiente: regeneración e historia

La lectura de `AnnualReportAI::generateDraftWithOllama()` muestra un upsert por año que **actualiza cualquier estado encontrado** a `Borrador Preliminar` y reemplaza prompt/borrador sin comprobar el estado anterior. Ocultar botones en la vista no protege la llamada directa. `approve()` también actualiza por año sin guardia de estado, y la vista ofrece aprobación a todo estado distinto de `Aprobado Oficial`.

La futura implementación debe impedir que esos caminos sobrescriban silenciosamente la historia descartada prometida en S1 o aprueben un descartado. **La política de regenerar después de descartar no está resuelta por S1.** Antes de cambiar ese comportamiento, detenerse y reportarlo al padre para decisión humana acotada: bloquear la regeneración sobre el descartado conservándolo, o diferir esa continuación manteniendo CU54 sin aceptación completa. No implementar ninguna de esas opciones por inferencia, ni inventar un modelo de versiones anuales, otra fila por año o recuperación del descarte. Si el humano requiere regeneración conservando versiones, el padre debe delimitar otra propuesta y superficies antes de escribir. La tarea queda activa como coordinación, no implementada ni cerrada mientras falte esa decisión/protección.

### Prueba y aceptación futuras

Aplicar RED → GREEN por interfaces públicas una vez autorizados los comandos y superficies. Preparar cobertura del éxito autorizado y de cada rechazo: documento aprobado, rol/actor no autorizado, CSRF inválido, motivo ausente/vacío/inválido, descarte duplicado y snapshot obsoleto. Comprobar fallo de auditoría con rollback completo. Para cada caso, observar respuesta/estado HTTP o exit, stdout/stderr y mensajes exactos que se acuerden, filas completas y contadores sin cambios indebidos; en éxito, contenido conservado, metadatos correctos y exactamente una auditoría. No fijar aquí textos de error nuevos como si fueran requisitos humanos.

Preservar generación válida de borradores, aprobación con declaración humana y descarga exclusiva de aprobados. Incluir rechazo de aprobación de descartado y protección de historia frente a generación directa cuando la política pendiente haya sido resuelta. Si se toca código compartido con flujos no solicitados, preparar el diferencial exigible con baseline y temporal OS propio; no ejecutarlo ni crear scratch en esta planificación. Pruebas sintéticas no prueban concurrencia MySQL ni despliegue: la aceptación y evidencia nativa/integrada aplicables se delimitan por el padre, sin abrir automáticamente otra ejecución.

## T2 y T3: continuación delimitada

- **T2/CU50 → S2, BM-025:** día de vencimiento sin alerta; desde el siguiente, aviso mínimo a Dirección y ninguna duplicación mientras siga pendiente. Antes de implementar, confrontar automatizaciones y creación/resolución existentes de alertas; delimitar identidad, repetición/resolución y alcance de aptos vigentes sin inventar reglas clínicas. Preparar pruebas de frontera temporal, privacidad y repetición. No confundir con CU34 ni alertas por dosis.
- **T3/CU51 → S3, BM-025:** al terminar el turno, distinguir falta de carga de ausencia física. Preparar pruebas de antes/al terminar el turno, carga existente/faltante y preservación de todas las asistencias sin inserciones automáticas de `Ausente`. Delimitar cierre de turno, salas elegibles y manejo de repetición con el padre; S3 no decide esas políticas adicionales. No autorizar scheduler ni valores horarios nuevos por inferencia.

T2 recibió posteriormente autorización acotada de implementación por continuación humana transmitida por el padre; véase Log L3 y evidencia CU50. T3 sigue pendiente y no recibe autorización de esta unidad. No se cambian los límites históricos ni el estado de T1 mediante esta continuación.

## Tasks

Tres tareas funcionales locales; no sustituyen las filas del maestro. Cada unidad futura tendrá commit propio selectivo a cargo del padre, una vez revisada y verificada; no hay commits efectuados ni autorización de commit aquí.

| ID | Specs / vínculo | Resultado y ruta | Estado | Riesgo / commit |
| --- | --- | --- | --- | --- |
| T1 | S1; CU54 / BM-029, interacción BM-026/027/028 | Preparar y luego implementar descarte conservador con pruebas/evidencia, mediante escritor acotado y verificación independiente aplicable; decisión de regeneración y autorización de ejecución previas. | active — planificación; implementación y aceptación pendientes | Ítems 2/3/4: autorización/privacidad, flujo público y consistencia transaccional/auditoría. Además ítem 1 de alto riesgo por esquema/enum y migración aditiva preparada, **sin aplicar**. Commit propio pending, padre. |
| T2 | S2; CU50 / BM-025 | Implementación acotada autorizada por continuación humana: alerta tipada, listado exclusivo de Directora activa, máximo vencimiento y unicidad pendiente; evidencia en `docs/evidencias/apto-vencido-cu50.md`. | active — implementación y prueba sintética realizadas; revisión/disposición y aceptación integrada pendientes | Esquema/enum aditivo 024 preparado sin aplicar; autorización, privacidad y consistencia. Commit propio pending, padre. |
| T3 | S3; CU51 / BM-025 | Delimitar e implementar alerta por omisión al terminar turno después de T2, sin ausencias automáticas. | implementation complete — synthetic test and evidence pending parent review | Neutral message, active infant + Vigente enrollment + assigned room/shift, configured cutoff, pending room/date/shift deduplication; no attendance writes. |

## Log

L3. Continuación T2/S2 autorizada por el padre con superficies exactas y runner único `php -d max_execution_time=30 tests/expired-medical-alert.php`, un RED y un GREEN, timeout 30 s cada uno. RED observado exit 1 por método inexistente; GREEN exit 0, `OK 22 assertions`, sin stderr. Tipo dedicado conforme a enum `Apto Fisico Vencido`, identidad de infante y unicidad SQL pendiente, máximo vencimiento registrado; ruta GET exclusiva SuperAdmin + Directora activa, sin proyección pública/auxiliar. No hay cambios automáticos de expediente ni resolución por lectura. Migración 024 aditiva preparada, no aplicada. Evidencia detallada en `docs/evidencias/apto-vencido-cu50.md`; manual actualizado. Auditoría estática de lectores operativos no encontró feed global que exponga el nuevo tipo. Sin DB real/bootstrap/red/instalación/otros suites/stage/commit. Revisión, aceptación integrada y entrega pendientes del padre; no se cierra módulo ni BM-025, T3 no implementada. Cambios y scratch ajenos M1 preservados.

L1. Contexto literal recibido del padre: intervención humana original «continua.»; aceptación humana posterior «si apruebo». Las tres citas S1–S3 pertenecen a la propuesta del padre aceptada por esa respuesta, no a un mensaje original redactado por el usuario. El padre comunica excepción humana para priorizar M12; M1/M2 y sus bloqueos/pendientes permanecen abiertos, sin cierre ni cambio del maestro.

L2. Unidad exclusivamente documental: lectura de rutas, controlador, modelo, vista anual, esquema canónico, listado de migraciones y planes/backlog existentes. Observados botón CU54 deshabilitado, ausencia de ruta dedicada y upsert que reinicia cualquier estado; interacción de historia/regeneración registrada antes de una futura implementación. Siguiente migración observada 023, tres tareas locales (T1 activa, T2/T3 pendientes). Sin producto/tests/SQL escritos, runtime, DB, red, configuración privada, stage ni commit. Cambios previos y scratch ajenos preservados; validación funcional no ejecutada ni reclamada.

L4. Continuación T3/S3 limitada a pruebas y documentación, autorizada por el padre después de comunicar validación independiente previa `OK` sin contador y sin hallazgos severos tras aclaración. Se preservan las seis aserciones previas y se añaden fin NULL en sala elegible asignada en la misma fecha antes de alertar, estados registrados `Ausente`/`Justificado` conforme al enum real y snapshots completos de filas/contadores salvo la alerta esperada. Única ejecución nueva `php -d max_execution_time=30 tests/room-attendance-omission-alert.php`, timeout 30 s: exit 0, `OK 14 assertions`, sin stderr observado. Sin cambios de producto ni otras suites; sin DB privada/bootstrap/red/instalación/stage/commit. Evidencia ampliada en `docs/evidencias/omision-asistencia-cu51.md`; concurrencia MySQL sin verificar, migración 025 no aplicada. Revisión/disposición y entrega continúan a cargo del padre.
