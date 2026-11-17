# Cierre acotado del módulo operativo 5 — Liquidación y recibos
Sesión pausada por solicitud humana posterior de guardado y cierre (L2); M5 conserva el foco de reanudación por excepción al orden secuencial, sin ejecución activa ni cierre de módulo;  BM-012 / CU16–CU17 siguen **OPEN/parcial**. «100%» describe implementación comunicada, no aceptación integral ni cierre de los dos CU. Este módulo operativo 5 no es el subsistema M5 del maestro: CU16/17 pertenecen a M2 en el catálogo canónico. Unidad actual exclusivamente documental; ejecución, revisión/disposición y Git terminal corresponden al padre.

## Specs

S1. Solicitud humana exacta: «Guarda toto lo que has hecho y enfocate en el modulo 5 que esta al 100% pero esta en estado parcial». Sustituye el foco anterior M1 por M5 operativo, no sus criterios de aceptación. Conservar implementación y evidencia válidas, sin repetir pruebas por continuidad ni declarar guardado mediante commit que no se ejecutó. M1 permanece abierto y bloqueado operativamente; IA al final. [Plan secuencial](modules-sequential-completion.md), [maestro BM-012](../../docs/backlog-maestro.md#bm-012) y BM-030 conservan IDs y propietarios; no cambiar estados canónicos en esta unidad.

S2. Contrato canónico de [project-specification](../../docs/project-specification.md), catálogo §2.4.2, citas literales:

> Caso de uso independiente que calcula el pago semanal de un voluntario multiplicando sus horas válidas trabajadas en la semana por su tarifa horaria vigente congelada. Exige como precondición que el voluntario no tenga jornadas inconclusas sin resolver en esa semana, e incluye obligatoriamente al CU-17: Generar recibo de liquidación.

> Emite automáticamente el comprobante interno en formato PDF con el cronograma detallado día por día de los horarios cumplidos y el monto total liquidado. Es incluido obligatoriamente (include) al confirmar el CU-16.

CU16 extendido, precondición literal:

> La Directora debe haber iniciado sesión en el sistema.  El colaborador a liquidar no debe poseer ninguna jornada en estado "Inconclusa" dentro del rango semanal seleccionado.  Deben existir jornadas cerradas válidas no liquidadas previamente en dicho período.

Contrato 08, campo Nombre literal (el título no sustituye esta firma):

> liquidarHonorariosSemanales(idVoluntario entero, unaFechaDesde fecha, unaFechaHasta fecha)

No inventar límites de semana, política de redondeo, firmas de operación ni requisitos financieros nuevos. Confrontar cualquier diferencia entre canon y comportamiento con el padre antes de ampliar alcance; la pertenencia/snapshots existentes no se reemplazan por reconstrucción histórica ni cambios de estado inferidos.

S3. PDF-01, §4.5.2, cita literal del bloque de totales:

> **Bloque de Totales e Inmutabilidad Tarifaria:** Sumatoria de *Total de Horas Trabajadas en la Semana*, *Tarifa Horaria Vigente Congelada (tarifaHoraCongelada)* y *Monto Total Liquidado en Pesos (\$)*, acompañado de los espacios de firma de conformidad del Voluntario y de la Directora.

Y del desglose:

> **Tabla de Desglose Diario de Jornadas:** Columnas para *Fecha*, *Turno / Espacio*, *Hora de Entrada*, *Hora de Salida*, *Estado de Jornada* (*Cerrada Válida* o *Regularizada por Dirección*) y *Subtotal de Horas Netas*.

Aceptar visualmente membrete, identificación, período, no fiscalidad, desglose, totales congelados, espacios de ambas firmas, cortes y legibilidad sin clipping ni superposición. No suponer cantidad de páginas. Primero inspeccionar el PDF sintético retenido `storage/receipt-presentation-diagnostic/synthetic-eb5bb10ac653bddb.pdf` y los metadatos de su fuente/procedencia, sin generar otro render. El antecedente [PDF-01](../../docs/evidencias/pdf01-recibo.md) registra dos páginas; el corte posterior `3f46133` comunica corrección del conteo por objetos de página y una A4. Son antecedentes distintos, no prueba de la paginación ni de la apariencia del artefacto retenido actual. Registrar lo observado y reconciliar procedencia antes de concluir.

S4. Preservar [contrato de recibo](../../docs/evidencias/liquidacion-recibo-contrato.md) y [nativo022](../../docs/evidencias/mysql-liquidacion-022.md): snapshots exactos nuevos, tarifa/montos congelados, legado solo agregados con «Detalle histórico no disponible.», sin backfill/rangos inferidos y auditoría transaccional existente. Evidencia histórica recibida, no reejecutada: contrato26, HTTP7 y nativo022 aislado79; no sumar conteos ni presentarlos como autenticación integrada. HTTP7 usa actor/CSRF de fixture y HTML/catch503: NO acredita descarga binaria autenticada por index/login reales. La nueva aceptación debe distinguir esa frontera de la del servicio PDF directo y de preservación de otros consumidores.

S5. Cierre sujeto a evidencia funcional y visual independiente aplicable, con autor, padre, independiente, artefacto/candidato y límites identificados; revisión/disposición del candidato del padre y handoff operativo explícito. No inferir despliegue ni aplicación viva de022 a partir de prueba aislada. Mientras falte aceptación o entrega, registrar el pendiente, sin convertir «100% implementado» en dos CU completados. BM-030 sigue siendo dueño del cierre integrado.

## Tasks

IDs locales de este documento; no sustituyen T5 secuencial ni tareas históricas de functional-completion.

| ID | Specs | Resultado y aceptación restante | Estado / alcance |
| --- | --- | --- | --- |
| T1 | S1–S3 | Inspeccionar visualmente el PDF sintético retenido y su procedencia/metadatos primero, sin nuevo render; registrar paginación real, formato, ambas firmas, cortes, desglose y legibilidad, reconciliando antecedentes. Solo si se demuestra defecto visual, proponer corrección mínima de `views/liquidation/receipt.php` con evidencia del defecto y autorización paterna separada; si no, cero cambios de fuentes. | pending — aceptación visual no obtenida; artefacto retenido con hash verificado en el handoff, una A4 y visual en blanco comunicados, no aceptados. La vista es superficie futura condicional, NO autorizada en esta unidad documental. |
| T2 | S2,S4 | Delimitar y obtener aceptación pública HTTP autenticada por login/index/rutas/middleware reales: preliquidación, confirmación, recibo y descarga binaria. Comprobar PDF completo, contenido/totales y cabeceras reales (tipo, disposición, privacidad/caché), Directora y rechazos de sesión/rol/CSRF según contrato vigente; comparar efectos, auditoría y ausencia de escrituras indebidas en rechazos. Distinguir inclusión obligatoria CU17 de un mero enlace disponible. Preservar snapshots/legado sin volver a ejecutar contrato26, HTTP7 ni nativo022 histórico. | pending proof — worker reporta 155 PASS/0 fallos en evidencia versionada en `5f6a0d4`; terminó con error de cuota y artefacto parcial. Sin ejecución paterna ni independiente: resultado comunicado solamente, no aceptación. CU17 automático persistido no demostrado; sin DB viva ni nueva ejecución implícita. |
| T3 | S1,S5 | Obtener evidencia funcional y visual independiente aplicable sobre el alcance/candidato aceptado de T1/T2; consolidar trazabilidad CU16/17→BM-012/BM-030, límites y handoff operativo. Separar resultado técnico de despliegue: operador, permisos, respaldo/restauración y022 viva pendientes hasta aceptación/autorización específica. Revisión/disposición y Git terminal del padre; estados canónicos solo tras evidencia suficiente. | pending — no cierre, entrega ni despliegue inferidos. |

## Límites de esta unidad

Unidad documental de cierre: `odd/tasks/module5-completion.md`, `odd/tasks/modules-sequential-completion.md` y `docs/evidencias/cierre-sesion-2026-11-17.md`. Sin render, tests, runtime, DB, privados, red, migraciones, cambios de fuentes ni commit. La futura inspección de T1 no se acredita por este plan. Ninguna superficie de prueba/implementación adicional queda autorizada; hallazgos requieren delimitación del padre, no expansión silenciosa.

## Log

L2. Última solicitud humana exacta: «guarda todo, recuerda actualizar la documentacion. y dime cuando puedo cerrar esta sesion sin perder nada». Pausa de sesión, no cierre de módulo. Checkpoint principal `5f6a0d4` en `feat/functional-completion`, anterior M1 `600712a`; tracked previo limpio. [Handoff de sesión](../../docs/evidencias/cierre-sesion-2026-11-17.md) registra preservación y condiciones de cierre tras commit documental paterno. Worker M5 terminó con error de cuota: [artefacto documental parcial](../../docs/evidencias/liquidacion-modulo-integracion.md) reporta 155 PASS/0 fallos, sin ejecución paterna ni independiente; T2 queda pendiente de prueba, no GREEN observado por esta unidad. T1 sigue pendiente de aceptación visual: PDF retenido SHA-256 `67d2501d3ca49948b8d047068293580863f0b4412a862ab57447547738193ab0`, una A4 y visual en blanco comunicados, no aceptados; aquí solo se verifica hash, sin render. Canon S3 exige Turno/Espacio y etiquetas literales no presentes en la vista actual; CU17 PDF automático persistido no demostrado. No se decide solución ni se cambian fuentes financieras. T3 pendiente de evidencia independiente, disposición y operación. Sin tests, runtime, red, stage ni commit; presupuestos/correcciones previos intactos e IA al final.

L1. Solicitud humana exacta recibida del padre: «Guarda toto lo que has hecho y enfocate en el modulo 5 que esta al 100% pero esta en estado parcial». Se prepara plan de tres tareas, preservando evidencia y estados existentes; M5 operativo pasa a foco por excepción, M1 sigue OPEN/parcial con bloqueo operativo e IA al final. Base comunicada por el padre `600712a`, tracked limpio; inspección `git status --short` confirma únicamente untracked ajenos, preservados sin lectura ni limpieza. Lectura documental de canon y antecedentes, no ejecución de sus pruebas. La discrepancia histórica de paginación queda explícitamente pendiente de inspección del artefacto retenido y metadatos de fuente; no se elige un conteo por inferencia. Esta unidad no guarda cambios mediante commit, no inspecciona visualmente el PDF y no declara módulo/CU/BM completado. Revisión, disposición, validación funcional futura y acciones Git terminal pertenecen al padre.
