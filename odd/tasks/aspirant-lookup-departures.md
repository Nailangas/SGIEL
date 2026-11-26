# Autocompletado de aspirantes y retiros anticipados

IMPLEMENTATIONAUTHORIZED para estas dos funciones reales; este corte es exclusivamente documental, sin implementación ni cierre.

## Specs

S1. «En el formulario de Lista de Espera FIFO, agregar un selector/buscador por DNI de infantes ya existentes en estado Aspirante para autocompletar sus datos y los de su tutor sin reescribirlos.»

S2. «Agregar en el listado de asistencia diaria un botón de "Registrar Retiro / Salida anticipada" con hora exacta para saber exactamente qué niños siguen físicamente presentes en la fundación en cada momento.»

S3. «Custodia activa y Directora — recomendado» / «Auxiliar solo en su sala asignada; Directora activa puede intervenir con actor registrado.»

S4. «Hora automática y corrección auditada — recomendado» / «Usar hora del servidor; doble envío no duplica. Solo Directora puede anular un registro erróneo con motivo, conservando el historial; sin reingreso automático.»

S5. «Solo presencia actual — recomendado» / «Conservar el presentismo diario y las órdenes de comedor; el retiro solo descuenta del indicador de presencia física.»

S6. «Preparar migración — recomendado» / «Implementar persistencia y pruebas sintéticas; la aplicación real queda pendiente de una operación separada autorizada.»

S7. «Permitir la salida posterior — recomendado» / «Conservar el retiro erróneo, su anulación y la salida posterior como registros auditados; solo una salida vigente a la vez.»

## Tasks

| Unidad | Specs | Trabajo | Estado | Commit |
|---|---|---|---|---|
| T1 | S1 | Una unidad de comportamiento: modelo, controlador, interfaz y prueba del buscador/autocompletado. | done_scoped | e4213f7 |
| T2a | S2–S6 | Registro, presencia y esquema/migración preparada, sin aplicación real. | done_scoped | d65b236 |
| T2b | S4, S7 | Anulación auditada y salida posterior con historial. | pendiente | pendiente |
| T3 | S2–S5 | Controlador, interfaz y prueba pública de retiros; depende de T2a y T2b. | pendiente | pendiente |
| T4 | S1–S7 | Verificación y cierre con evidencia, sujeto a resultados y revisión correspondientes; depende de T1–T3. | pendiente | pendiente |

### Restricciones técnicas

- Conservar la política de roles existente y CSRF; DNI como cadenas de 8 dígitos.
- Sin configuración privada, bootstrap completo, base de datos real, cron, IA, dependencias ni push; no aplicar migraciones ni tocar datos reales.
- Preservar todos los ciclos anteriores agotados sin reiniciarlos; unidades de trabajo de aproximadamente 400 líneas.
- La autorización real sustituye el alcance solo visual únicamente para estas dos funciones. Comedor permanece diferido al final y no constituye alcance nuevo.

## Log

L6. T2a: commit acotado `d65b236`, revisión nativa `review-6115eace4007a607` APPROVED ACK, autoridad consumida. El verificador `mwxx5a9r` aclaró S3 MET/FIXED por unión canónica estática y GREEN 24 observado; el RED adicional no solicitado falló al preparar por Python ausente (255), preservado en L5 pero sin brecha S3 restante. Sin rerun para esta conciliación; corrección T2a 1/1 agotada. No implica cierre global.

L5. T2a: seguimiento independiente observó GREEN 24 PASS, stderr vacío y salida 0, y verificó estáticamente la unión de custodia canónica; no pudo certificar S3 porque la preparación de su RED adicional falló por Python ausente (salida 255). El padre observó el runner 24 PASS/salida 0 y diff check satisfactorio. Corrección agrupada agotada 1/1; revisión pendiente, sin nuevo intento. T2b y T3 pendientes. DDL nativo y concurrencia sin probar; evidencia y límites en `docs/evidencias/infant-departure-contract.md`.

L4. Decisión humana: «Permitir la salida posterior — recomendado» / «Conservar el retiro erróneo, su anulación y la salida posterior como registros auditados; solo una salida vigente a la vez.» La anulación corrige un error y no representa un reingreso físico.

L3. T1/S1: commit acotado `e4213f7`; revisión nativa `review-440b5e375928156a` APPROVED ACK CLOSED (autoridad consumida). Verificación independiente y del padre: 15 PASS. Se mantienen los límites de L2; no implica cierre global.

L2. T1/S1: verificación independiente `mwxteo5o` informa S1 cumplida, runner 15 PASS con stderr vacío, lints y prueba compuesta aislada de capacidad, FIFO y duplicado sin cambios; el padre confirma runner 15 PASS/OK/salida 0 y diff check satisfactorio. Evidencia y límites en `docs/evidencias/aspirant-lookup-contract.md`. Revisión nativa y commit pendientes; siguiente unidad T2 pendiente. Sin prueba de navegador, sustitución directa de ID oculto, autenticación/index reales ni MySQL. Temporal del verificador retenido: `/tmp/tmp.jUf2N5fR1a`.

L1. Solicitud humana exacta: «resuelve todos los pendientes». Selección: «Sí: autocompletado y retiro reales» / «Autoriza backend, interfaz y pruebas aisladas para ambas funciones; sin aplicar migraciones ni tocar datos reales. Si aparece una política de retiro sin definir, la resolveremos antes de implementarla.» Decisiones: «Custodia activa y Directora — recomendado» / «Auxiliar solo en su sala asignada; Directora activa puede intervenir con actor registrado.»; «Hora automática y corrección auditada — recomendado» / «Usar hora del servidor; doble envío no duplica. Solo Directora puede anular un registro erróneo con motivo, conservando el historial; sin reingreso automático.»; «Solo presencia actual — recomendado» / «Conservar el presentismo diario y las órdenes de comedor; el retiro solo descuenta del indicador de presencia física.»; «Preparar migración — recomendado» / «Implementar persistencia y pruebas sintéticas; la aplicación real queda pendiente de una operación separada autorizada.»
