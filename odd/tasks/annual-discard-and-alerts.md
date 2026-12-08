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
| T3 | S3; CU51 / BM-025 | Alerta por omisión al terminar turno, sin ausencias automáticas; evidencia en `docs/evidencias/omision-asistencia-cu51.md`. | done — S3 satisfecho en alcance acotado de revisión de código del padre y prueba sintética | Implementación `fc6f1c7`, pruebas `c945d1b`; migración 025 no aplicada. Sin aceptación de despliegue, concurrencia MySQL ni scheduler. |

## T4: guardado manual CU53 autorizado

Objetivo transmitido por el padre: completar módulos con autorización humana, mediante unidades acotadas; esta continuación autoriza guardar explícitamente la edición anual sin aprobar, separada de la cola asíncrona. No cierra módulos ni amplía T1–T3. La autorización de implementación T4 sustituye únicamente para esta unidad el límite histórico de planificación.

### Specs adicionales

- **S4.** Fuente canónica, no palabras atribuidas al usuario: `docs/project-specification.md:1107`, secuencia normal paso 2: «La Directora lee el informe, realiza las correcciones, agregados o ajustes de redacción pertinentes y presiona "Guardar Cambios del Borrador".» Respuesta canónica: «El sistema actualiza la versión del texto en MemoriaAnualIA conservando la trazabilidad de la edición humana.»
- **S5.** Contrato delegado por el padre: POST `/memoria-anual/guardar`, SuperAdmin y Directora activa revalidada bajo bloqueos como descarte, CSRF, identidad/año/snapshot y estado Borrador Preliminar. Guardar texto no vacío UTF-8 conservando su contenido exacto en `texto_final_editado`, sin aprobación ni declaración requerida; preservar original IA y todos los metadatos. Transacción y auditoría mínima sin texto ni metadatos sensibles, rollback total y no-op sin auditoría adicional. Recarga escapada. No cambiar generación, tiempos, cola ni protección CU54.

| ID | Specs / vínculo | Resultado y ruta | Estado | Riesgo / commit |
| --- | --- | --- | --- | --- |
| T4 | S4/S5; CU53 / BM-026 | Guardado manual, prueba pública aislada y evidencia `docs/evidencias/memoria-guardar-borrador-cu53.md`; manual con edición localizada. | done — implementación/pruebas/documentación acotadas; S4/S5 MET independiente (55 + diferencial 63/11 casos), no cierre de M12 | 2 autorización, 3 contratos anuales compartidos, 4 transacción; commit padre pendiente. |

Superficies exactas: `models/AnnualReportAI.php`, `controllers/AnnualReportController.php`, `views/reports/annual.php`, `config/routes.php`, `index.php`, `tests/annual-report-save-draft.php`, `docs/evidencias/memoria-guardar-borrador-cu53.md`, `docs/manual-usuario.md`, este documento. Runner único: `php -d max_execution_time=30 tests/annual-report-save-draft.php`, un RED antes de producto y un GREEN después, timeout 30 s cada uno; detener ante GREEN fallido sin reintentos. Sin bootstrap privado, DB real, migraciones, red, instalaciones, suites anuales previas, stage ni commit. Revisor independiente posterior y disposición pertenecen al padre.

## Log

L8. T3/S3: el padre revisó `models/RoomAttendanceOmissionAlert.php`; explorador `mxevdoj4` comprobó implementación `fc6f1c7`, evidencia y criterio de prueba. Su ejecución actual de `php -d max_execution_time=30 tests/room-attendance-omission-alert.php` en checkpoint `c945d1b` salió 0, stdout exacto `OK 19 assertions\n`, stderr vacío. Criterio S3 satisfecho únicamente para revisión paterna de código y prueba sintética; no acredita despliegue, concurrencia MySQL ni scheduler. Migración 025 no aplicada. Se preserva L4 como resultado histórico de 14, no como contador actual. Esta unidad documental no ejecutó pruebas ni modificó producto; la política compartida `AdminAccessPolicy` permanece sin cambios. No se cierra BM-025 ni se alteran las demás tareas.

L6. Resultado vigente T4 comunicado por el padre: independiente `mwkly8np-6a-puj5`, preparador Git válido con launcher Node nativo, primera invocación exit 0, scratch baseline `a929961`. Runner CU53 55 aserciones, exit 0 y stderr vacío; diferencial PRESERVE 63 aserciones/11 casos, exit 0 y stderr vacío, baseline y candidato exactamente iguales. S4/S5 MET, sin hallazgos severos. Supera los bloqueos históricos y el diferencial pendiente registrados en L5, sin borrarlos. Documentación final acotada completada; commit pendiente del padre. SQLite no certifica concurrencia MySQL, runtime integrado ni producción. No se cierra M12, BM-026, cola asíncrona ni se cambian T1–T3. Esta continuación solo modifica documentación e inventario, sin ejecutar producto ni pruebas.

L5. T4/S4–S5: RED del runner nuevo exit 1 por método público inexistente; GREEN exit 0, `OK 51 assertions; isolated CU53 public interfaces.`, timeout 30 s cada uno, sin reintentos. Guardado transaccional sin aprobación, snapshot y políticas activas, no-op sin auditoría y vista escapada. Manual modificado solo en 12.2 (4 líneas por 4). Evidencia en `docs/evidencias/memoria-guardar-borrador-cu53.md`. Diferencial baseline del helper compartido no autorizado/ejecutado; revisión independiente y aceptación integrada pendientes del padre. Sin DB real/bootstrap privado/red/migraciones/instalaciones/suites previas/stage/commit; cambios y scratch ajenos preservados.

L3. Continuación T2/S2 autorizada por el padre con superficies exactas y runner único `php -d max_execution_time=30 tests/expired-medical-alert.php`, un RED y un GREEN, timeout 30 s cada uno. RED observado exit 1 por método inexistente; GREEN exit 0, `OK 22 assertions`, sin stderr. Tipo dedicado conforme a enum `Apto Fisico Vencido`, identidad de infante y unicidad SQL pendiente, máximo vencimiento registrado; ruta GET exclusiva SuperAdmin + Directora activa, sin proyección pública/auxiliar. No hay cambios automáticos de expediente ni resolución por lectura. Migración 024 aditiva preparada, no aplicada. Evidencia detallada en `docs/evidencias/apto-vencido-cu50.md`; manual actualizado. Auditoría estática de lectores operativos no encontró feed global que exponga el nuevo tipo. Sin DB real/bootstrap/red/instalación/otros suites/stage/commit. Revisión, aceptación integrada y entrega pendientes del padre; no se cierra módulo ni BM-025, T3 no implementada. Cambios y scratch ajenos M1 preservados.

L1. Contexto literal recibido del padre: intervención humana original «continua.»; aceptación humana posterior «si apruebo». Las tres citas S1–S3 pertenecen a la propuesta del padre aceptada por esa respuesta, no a un mensaje original redactado por el usuario. El padre comunica excepción humana para priorizar M12; M1/M2 y sus bloqueos/pendientes permanecen abiertos, sin cierre ni cambio del maestro.

L2. Unidad exclusivamente documental: lectura de rutas, controlador, modelo, vista anual, esquema canónico, listado de migraciones y planes/backlog existentes. Observados botón CU54 deshabilitado, ausencia de ruta dedicada y upsert que reinicia cualquier estado; interacción de historia/regeneración registrada antes de una futura implementación. Siguiente migración observada 023, tres tareas locales (T1 activa, T2/T3 pendientes). Sin producto/tests/SQL escritos, runtime, DB, red, configuración privada, stage ni commit. Cambios previos y scratch ajenos preservados; validación funcional no ejecutada ni reclamada.

L4. Continuación T3/S3 limitada a pruebas y documentación, autorizada por el padre después de comunicar validación independiente previa `OK` sin contador y sin hallazgos severos tras aclaración. Se preservan las seis aserciones previas y se añaden fin NULL en sala elegible asignada en la misma fecha antes de alertar, estados registrados `Ausente`/`Justificado` conforme al enum real y snapshots completos de filas/contadores salvo la alerta esperada. Única ejecución nueva `php -d max_execution_time=30 tests/room-attendance-omission-alert.php`, timeout 30 s: exit 0, `OK 14 assertions`, sin stderr observado. Sin cambios de producto ni otras suites; sin DB privada/bootstrap/red/instalación/stage/commit. Evidencia ampliada en `docs/evidencias/omision-asistencia-cu51.md`; concurrencia MySQL sin verificar, migración 025 no aplicada. Revisión/disposición y entrega continúan a cargo del padre.

L7. Continuación documental autorizada por el padre: planificación de CU42 en [annual-ai-queue.md](annual-ai-queue.md), con infraestructura de cola separada e integración web posterior que conserva el límite canónico de 15 segundos. Este puntero no cambia los estados anteriores, no marca cola ni módulos cerrados y no concede ejecución, migración, activación o commit.
