# Autocompletado de aspirantes y retiros anticipados

IMPLEMENTATIONAUTHORIZED para estas dos funciones reales; este corte es exclusivamente documental, sin implementación ni cierre.

## Specs

S1. «En el formulario de Lista de Espera FIFO, agregar un selector/buscador por DNI de infantes ya existentes en estado Aspirante para autocompletar sus datos y los de su tutor sin reescribirlos.»

S2. «Agregar en el listado de asistencia diaria un botón de "Registrar Retiro / Salida anticipada" con hora exacta para saber exactamente qué niños siguen físicamente presentes en la fundación en cada momento.»

S3. «Custodia activa y Directora — recomendado» / «Auxiliar solo en su sala asignada; Directora activa puede intervenir con actor registrado.»

S4. «Hora automática y corrección auditada — recomendado» / «Usar hora del servidor; doble envío no duplica. Solo Directora puede anular un registro erróneo con motivo, conservando el historial; sin reingreso automático.»

S5. «Solo presencia actual — recomendado» / «Conservar el presentismo diario y las órdenes de comedor; el retiro solo descuenta del indicador de presencia física.»

S6. «Preparar migración — recomendado» / «Implementar persistencia y pruebas sintéticas; la aplicación real queda pendiente de una operación separada autorizada.»

## Tasks

| Unidad | Specs | Trabajo | Estado | Commit |
|---|---|---|---|---|
| T1 | S1 | Una unidad de comportamiento: modelo, controlador, interfaz y prueba del buscador/autocompletado. | verified_independent_review_due | pendiente |
| T2 | S2–S6 | Núcleo de retiros y esquema/migración preparada, sin aplicación real. | pendiente | pendiente |
| T3 | S2–S5 | Controlador, interfaz y prueba pública de retiros; depende de T2. | pendiente | pendiente |
| T4 | S1–S6 | Verificación y cierre con evidencia, sujeto a resultados y revisión correspondientes; depende de T1–T3. | pendiente | pendiente |

### Restricciones técnicas

- Conservar la política de roles existente y CSRF; DNI como cadenas de 8 dígitos.
- Sin configuración privada, bootstrap completo, base de datos real, cron, IA, dependencias ni push; no aplicar migraciones ni tocar datos reales.
- Preservar todos los ciclos anteriores agotados sin reiniciarlos; unidades de trabajo de aproximadamente 400 líneas.
- La autorización real sustituye el alcance solo visual únicamente para estas dos funciones. Comedor permanece diferido al final y no constituye alcance nuevo.

## Log

L2. T1/S1: verificación independiente `mwxteo5o` informa S1 cumplida, runner 15 PASS con stderr vacío, lints y prueba compuesta aislada de capacidad, FIFO y duplicado sin cambios; el padre confirma runner 15 PASS/OK/salida 0 y diff check satisfactorio. Evidencia y límites en `docs/evidencias/aspirant-lookup-contract.md`. Revisión nativa y commit pendientes; siguiente unidad T2 pendiente. Sin prueba de navegador, sustitución directa de ID oculto, autenticación/index reales ni MySQL. Temporal del verificador retenido: `/tmp/tmp.jUf2N5fR1a`.

L1. Solicitud humana exacta: «resuelve todos los pendientes». Selección: «Sí: autocompletado y retiro reales» / «Autoriza backend, interfaz y pruebas aisladas para ambas funciones; sin aplicar migraciones ni tocar datos reales. Si aparece una política de retiro sin definir, la resolveremos antes de implementarla.» Decisiones: «Custodia activa y Directora — recomendado» / «Auxiliar solo en su sala asignada; Directora activa puede intervenir con actor registrado.»; «Hora automática y corrección auditada — recomendado» / «Usar hora del servidor; doble envío no duplica. Solo Directora puede anular un registro erróneo con motivo, conservando el historial; sin reingreso automático.»; «Solo presencia actual — recomendado» / «Conservar el presentismo diario y las órdenes de comedor; el retiro solo descuenta del indicador de presencia física.»; «Preparar migración — recomendado» / «Implementar persistencia y pruebas sintéticas; la aplicación real queda pendiente de una operación separada autorizada.»
