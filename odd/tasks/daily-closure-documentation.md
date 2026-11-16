# Plan de hoy: documentación completa y cierre secuencial de SGIEL
Estado: D1–D6 completadas en alcance documental; runtime NOT RUN y commit pendiente del padre. M1 sigue bloqueada. Meta: terminar hoy con evidencia real. El plazo es un objetivo, no una garantía ni permiso para declarar módulos cerrados sin pruebas.

## Specs

S1. Solicitud humana exacta: «arma un plan para terminar todos los modulos hoy. a parte necesito hacer documentacion de todos los tesr. siguiendocuna metodologia y 3l manual de usuario. debe ser ultra legible, entendible para cualquier persona».

S2. Solicitud secuencial vigente exacta: «arma un plan . y termina modulo por modulo. trabaja y termina en el modulo 1 y luego al dosny asi consecutivamente». El [plan secuencial](modules-sequential-completion.md) sigue siendo la fuente del orden funcional de las 12 agrupaciones: T1 → T12, sin saltos ni reescritura de sus tareas. El [maestro](../../docs/backlog-maestro.md) conserva los estados canónicos de los 56 CU y seis subsistemas; no confundirlos con estas 12 agrupaciones.

S3. Ampliación humana exacta vigente: «Documentación completa del proyecto (Relevamiento y análisis de requerimientos, diseño, testing, MANUAL DE USUARIO)». Amplía la documentación de S1 sin reemplazar su historia ni el orden funcional de S2.

### Aceptación derivada de las solicitudes y del contexto vigente

Estas condiciones hacen verificables S1–S3; no agregan requisitos funcionales nuevos.

- **Entrada única y fuentes preservadas.** `docs/documentacion-proyecto.md` orienta la lectura; no reemplaza la especificación base ni el backlog maestro. Auditar los documentos existentes como fuentes, no borrarlos ni copiar sus estados a un backlog competidor. Los 56 CU y 33/19/4 permanecen canónicos en el maestro.
- **Relevamiento y análisis.** Separar requisitos documentados, inferencias y preguntas pendientes. Esta unidad no realizó entrevistas: las entrevistas narradas en la especificación son antecedentes atribuidos, no entrevistas nuevas ni validación independiente. Cubrir actores, procesos, alcance/exclusiones, privacidad, criterios de aceptación y trazabilidad a los 56 CU/BM sin inventar respuestas institucionales.
- **Diseño construido (as-built).** Contrastar stack, capas, esquema, roles y flujo de datos con fuentes públicas antes de describirlos como implementados. Separar diseño propuesto y estado real; no inventar DER, diagramas ni funciones por aparecer en una especificación.

- **Hoy es la meta, no una promesa.** Si hay bloqueos reales, informar lo logrado, lo pendiente y la decisión necesaria; nunca fabricar cierre para cumplir el plazo. No inventar horas ni duraciones garantizadas.
- **Orden funcional intacto.** M1/T1 sigue activa/parcial. Ningún módulo posterior puede cerrarse ni activarse funcionalmente hasta cerrar el anterior. Inventariar y redactar documentación transversal ahora no equivale a ejecutar esos módulos.
- **Documentación de todos los tests.** Catalogar todos los scripts de prueba del repositorio, también los situados fuera de `tests/` si se identifican mediante descubrimiento acotado por nombres y referencias. Separar scripts ejecutables, fixtures (datos/apoyos de prueba), workers auxiliares y diagnósticos; explicar duplicaciones o exclusiones. Un conteo de archivos o aserciones no mide cobertura. Esta unidad no ejecuta pruebas ni inventa un resultado por cada aserción.
- **Método trazable.** Inspiración en ISO/IEC/IEEE 29119 para documentación estructurada de pruebas; no afirmar certificación ni cumplimiento integral. Vincular requisitos, objetivos, condiciones, entradas, pasos, esperado, observado, comando, fecha, entorno, salida, evidencia, veredicto y límites. Diferenciar informes históricos de observaciones nuevas.
- **Manual para cualquier persona.** Español claro, frases cortas y acciones numeradas; inicio en cinco minutos como recorrido de lectura, no garantía de instalación. Organizar por rol y tarea, con resultado esperado, errores, ayuda y privacidad; sin jerga técnica ni promesas de funciones pendientes. Capturas solo si existen y son aptas para compartir; sin imágenes, credenciales ni datos personales inventados.
- **Prueba documental antes de entregar.** Verificar enlaces, correspondencia con fuentes y facilidad de uso con lector independiente; registrar lo no comprobado. La revisión editorial independiente fue comunicada por el padre; disposición y commit documental siguen a su cargo y pendientes. La aceptación humana por tareas no se realizó y se registra como limitación. No incluir la corrección de seguridad de M1 como aprobada.

## Ruta rápida de hoy

| Etapa relativa | Acción | Salida honesta |
| --- | --- | --- |
| Primero | D1: contrastar inventario y diagnosticar la falta de prueba de M1 mediante evidencia existente, sin reintentos. | Lista de bloqueos y decisiones; M1 sigue abierta. |
| A continuación | D2: relevamiento/análisis; D3: diseño construido. | Fuentes, contratos y lagunas separados; sin cierre funcional. |
| Después | D4: metodología, catálogo y trazabilidad de testing; D5: manual por rol/tarea. | Evidencia atribuida e instrucciones honestas, sin replay runtime. |
| Antes de entregar | D6: lectura y verificación documental independiente; disposición y commit por el padre. | Solo documentación realmente comprobada y autorizada. |
| Cuando se resuelva M1 | Retomar el plan funcional T1 → T12 con unidades expresamente delimitadas. | Cerrar uno antes de empezar el siguiente; si no alcanza hoy, informar pendientes. |

### Punto de partida y bloqueos

- **M1 sin cierre:** corrección transaccional de seguridad sin commit; 43 comprobaciones del autor y 43 del padre comunicadas en [L4–L5 del plan secuencial](modules-sequential-completion.md#log). Son autocomprobación, no verificación independiente. No se ejecutaron aquí.
- **Independiente pendiente:** el intento nuevo de preparación falló dos veces: `ENOENT` y luego guard de scratch temporal real vacío; **0 probes de producto**. No son tests fallidos ni aprobación. Se conserva este hecho frente a la interpretación inversa del explorador; no autoriza otro intento ni reinicia presupuestos.
- **CU03:** correo/proveedor institucional/OTP pausado hasta decisión expresa; PIN o CU56 no sustituyen esa recuperación. **GitHub:** pospuesto por el humano, sin login ni red en esta unidad.
- **CU04:** prueba nativa, consumidores runtime e integración pendientes. **Migración 006:** estado vivo desconocido; no asumir aplicada ni no aplicada por textos antiguos. Concurrencia MySQL/CAS e integración de M1 siguen sin acreditarse.
- **Conteos preservados:** [recuentos del maestro](../../docs/backlog-maestro.md#recuentos-derivados): 56 CU, **33 Completado / 19 Parcial / 4 Pendiente** en alcance acotado (tabla de totales y resumen documental existentes); no son 33 módulos cerrados ni cobertura global. Este plan no modifica esos estados.
- **Límite actual:** solo este plan y la entrada `docs/documentacion-proyecto.md`. El plan secuencial permanece de solo lectura; no se escribe en su Log en esta unidad. Sin fuentes, tests, privados, runtime, instalaciones, credenciales, DB, retries antiguos, red, stage ni commit. Los cinco documentos entregados son de solo lectura para esta integración; no se amplía la superficie de escritura.

### Corte de metadatos observado (antes de crear la entrada)

Descubrimiento finito por nombres en `docs/`, `tests/`, `bin/` y Markdown de `design/`; sin leer fixtures, capturas ni datos privados. Conteo físico con Node, incluyendo untracked, no solo archivos versionados:

| Superficie | Archivos por extensión | Interpretación |
| --- | --- | --- |
| `docs/` recursivo | 66: 57 `.md`, 9 `.png` | Las imágenes no se inspeccionaron ni se aprobaron para publicar. La entrada agregó un Markdown en L2 (67/58/9); corte actual tras cinco entregables: 72 archivos, 63 Markdown y 9 PNG. |
| `tests/` recursivo | 105: 92 `.php`, 6 `.cjs`, 7 `.sql` | Archivos, NO 105 pruebas autónomas ni cobertura. Incluye el test untracked preexistente. |
| `tests/fixtures/` | 14: 10 `.php`, 4 `.sql` | Subconjunto del total: routers, workers y apoyos; no sumar de nuevo. |
| `tests/` raíz | 91: 82 `.php`, 6 `.cjs`, 3 `.sql` | Incluye cuatro PHP con nombre `fixture`, tres SQL de fixture y tres archivos con nombre `diagnostic` (2 PHP/1 CJS); clasificación final documentada en el inventario D4. |

El [inventario entregado](../../docs/testing/inventario.md) reconcilia 105 archivos: **P78 / D6 / H14 / F7** (pruebas, diagnósticos, helpers/routers/workers y fixtures SQL). Incluye descubrimiento acotado exterior y exclusiones explícitas; no afirma búsqueda exhaustiva de todo el repositorio ni cobertura. La clasificación se atribuye al entregable D4, sin leer ni ejecutar sus scripts en esta integración.

## Tasks

D# son tareas documentales locales, no sustituyen T1–T12. Las salidas D1–D5 están entregadas; D6 completada editorialmente. Nuevas ediciones requieren delimitación paterna. Runtime NOT RUN; commits pendientes.

| ID | Specs | Resultado verificable | Ruta y referencias | Estado | Commit |
| --- | --- | --- | --- | --- | --- |
| D1 | S1–S3 | Inventario de fuentes, metadatos y bloqueos; entrada única con estados y enlaces existentes. Auditoría documental e inventario reconciliados sin declarar M1 cerrada. | Este archivo y [entrada](../../docs/documentacion-proyecto.md); especificación, maestro, seguimiento funcional y plan secuencial como fuentes. | done — comprobación documental | pending |
| D2 | S1–S3 | Relevamiento/análisis: actores, procesos, alcance, RF/RNF/reglas, privacidad, aceptación y trazabilidad a 56 CU/BM; entrevistas solo atribuidas. | [Relevamiento](../../docs/relevamiento-requisitos.md); referencia [especificación base](../../docs/project-specification.md) y maestro, sin duplicar catálogo/estados. | done — comprobación documental | pending |
| D3 | S1–S3 | Diseño as-built: stack, capas, esquema, roles y flujos con referencias públicas; propuesta y construido separados, sin DER ficticio. | [Diseño](../../docs/diseno-sistema.md); contraste estático documentado de stack, esquema, roles y flujos; sin despliegue ni prueba de producto. | done — comprobación documental | pending |
| D4 | S1–S3 | Metodología, catálogo clasificado y trazabilidad requisito/CU/BM → script → evidencia/límite; cubrir 12 agrupaciones sin confundirlas con seis subsistemas. | [Metodología](../../docs/testing/metodologia.md) e [inventario](../../docs/testing/inventario.md); reutilizan [plantilla](../../docs/evidencias/plantilla-resultado.md), [reproducción](../../docs/evidencias/reproduccion.md), [índice](../../docs/evidencias/README.md) y [matriz histórica](../../docs/evidencias/matriz.md). Sin ejecuciones nuevas. | done — comprobación documental | pending |
| D5 | S1–S3 | Manual español por rol/tarea: pasos, resultado, errores, ayuda y privacidad; pendientes/stubs explícitos, nunca descritos como operativos. | [Manual](../../docs/manual-usuario.md): 32 tareas; contraste documental con README, [vista operativa](../../docs/evidencias/operational-overview.md) y [contingencia](../../docs/contingencia-manual-kiosco.md). | done — comprobación documental | pending |
| D6 | S1–S3 | Revisión documental independiente de enlaces, consistencia, atribución y legibilidad; disposición y commit por padre. | D1–D5 revisadas editorialmente; independiente `mwjrfopb-3l-5w4h` comunicado por padre sin bloqueos de contenido. Enlaces/metadatos comprobados; seguridad M1 no aprobada. | done — comprobación documental | pending |

**Migración histórica de tareas (L2):** D1 conservó identidad activa en ese corte; ahora queda done documental. Las antiguas D2 (testing) y D3 (trazabilidad) quedan **dropped — sustituidas por D4**, no done; las antiguas D4 (manual) y D5 (revisión) quedan **dropped — trasladadas a D5/D6**, no done. D2/D3 ahora identifican los entregables nuevos de relevamiento/diseño. Las antiguas propuestas `docs/pruebas/*` quedan dropped sin haberse creado; no mantener dos catálogos paralelos.

### Superficies y reparto preservados

Los escritores entregaron las superficies disjuntas de D2–D5: `docs/relevamiento-requisitos.md`, `docs/diseno-sistema.md`, `docs/testing/metodologia.md`, `docs/testing/inventario.md` y `docs/manual-usuario.md`. Esta integración solo modifica este plan y `docs/documentacion-proyecto.md`. No edita README, maestro, especificación, evidencias históricas, Word/Drawio, fuentes ni tests. El reparto propuesto en L2 queda como antecedente, no como trabajo futuro sin ejecutar.

### D4: ficha mínima y significado del resultado

Reutilizar la plantilla existente como base; documentar cada script a esa granularidad y enlazar casos/aserciones cuando la fuente los identifique, sin inventar que cada uno fue ejecutado.

| Campo | Qué debe permitir entender |
| --- | --- |
| Identidad y trazabilidad | Script, tipo (prueba/apoyo/diagnóstico), agrupación 1–12, CU/BM y requisito enlazado; objetivo en una frase. Un script transversal puede tener varios enlaces, sin duplicar conteos. |
| Preparación | Condiciones previas, entradas sintéticas necesarias, entorno/versiones y restricciones; nunca configuración privada. |
| Procedimiento | Pasos y comando exacto documentado, resultado esperado; no ejecutar por el solo hecho de catalogarlo. |
| Observación | Resultado realmente observado, fecha, ejecutor (autor/padre/independiente), entorno, código de salida y evidencia durable revisada. Si falta algo, escribir «no disponible», no reconstruirlo. |
| Procedencia | Histórico atribuido con fuente/commit o ejecución nueva autorizada con árbol exacto, incluidos cambios sin commit; no mezclarlos. |
| Veredicto y límites | PASS, FAIL, NOT RUN o BLOCKED para el alcance registrado, limitaciones y siguiente acción/dueño; no extender PASS aislado a módulo completo. |

- **PASS:** coincide observado con esperado en el alcance probado; no prueba integración ni producción por inferencia.
- **FAIL:** se ejecutó la prueba y no coincidió; conservar salida y efectos observados, no ocultarlos.
- **NOT RUN:** no se ejecutó en el corte documentado. Puede existir evidencia histórica separada.
- **BLOCKED:** una condición impidió la comprobación; registrar causa y decisión necesaria. Setup con 0 probes no demuestra defecto de producto.

El catálogo debe reconciliar todas las entradas descubiertas con su clasificación, incluidas fixtures SQL, routers, workers y diagnósticos: no tratarlos automáticamente como tests autónomos. No sumar ejecuciones acumulativas ni aserciones de login como casos distintos. Donde falte vínculo a requisito, señalar «sin trazabilidad identificada» y mantenerlo visible.

### D5: recorrido de lectura y uso

1. **Empezar en cinco minutos:** qué es SGIEL, qué necesita la persona y cómo reconocer su pantalla de acceso; sin instrucciones de instalación ni credenciales de ejemplo.
2. **Elegir rol:** Directora, Auxiliar de Sala y personal que usa fichaje; verificar permisos antes de describir cada ruta. Una tarea no permitida debe orientar al responsable, no enseñar a eludir controles.
3. **Elegir tarea:** «Quiero…» con pasos cortos, nombres reales de botones, resultado visible y cómo volver o cancelar. Cubrir funciones existentes de las 12 agrupaciones y señalar las pendientes/no verificadas, sin instrucciones ficticias.
4. **Si algo falla:** mensaje real disponible, qué revisar, cuándo detenerse y a quién pedir ayuda. Ante resultado desconocido de fichaje, usar la contingencia existente, sin reenvío ciego.
5. **Cuidar información:** no compartir PIN/contraseñas, datos de infantes ni información clínica; cerrar sesión y tratar descargas con autorización. Capturas existentes solo tras comprobar vigencia y privacidad; si no son utilizables, texto claro sin imagen falsa.

### D6: lista de entrega

- [x] Enlaces relativos de los siete documentos comprobados, incluidas anclas Markdown aplicables; las cinco salidas ya existen.
- [x] Inventario completo y clasificado; cifras reconciliadas sin afirmar porcentaje de cobertura.
- [x] Relevamiento separa documentación de entrevistas nuevas no realizadas y enlaza aceptación/56 CU; diseño separa propuesta de construido con referencias comprobables.
- [x] Cada agrupación 1–12 tiene trazabilidad, límites y estados con fuente; 33/19/4 intactos.
- [x] Histórico, autocomprobación e independiente se distinguen; ningún setup fallido se presenta como prueba de producto.
- **Limitación:** aceptación humana por tareas no realizada; no se infiere usabilidad aprobada ni se abre otra tarea documental. Revisión editorial independiente recibida, no prueba con usuarios ni render Mermaid.
- [x] Privacidad revisada; sin credenciales, capturas inventadas ni instrucciones de funciones no disponibles.
- **Git:** disposición y commit pendientes del padre; no compromete seguridad M1 como aprobada.

## Log

L1. Solicitud humana exacta recibida del padre: «arma un plan para terminar todos los modulos hoy. a parte necesito hacer documentacion de todos los tesr. siguiendocuna metodologia y 3l manual de usuario. debe ser ultra legible, entendible para cualquier persona». Se añade planificación D1–D5, con D1 activa, orden funcional T1→T12 preservado y meta de hoy no garantizada. Inventario/metodología, trazabilidad y manual son entregables futuros, no documentación completada ni pruebas ejecutadas. Fuentes enlazadas inspeccionadas por nombres y contenido documental; 33/19/4 contrastado con el maestro. Sin nuevos tests, runtime, retry, red, stage ni commit; disposición y versionado pendientes del padre.


L2. Ampliación humana exacta: «Documentación completa del proyecto (Relevamiento y análisis de requerimientos, diseño, testing, MANUAL DE USUARIO)». S3 y aceptación amplían la documentación; S1/S2, bloqueos de M1 y presupuestos permanecen intactos. Se reconstruye D1–D6 y se registran los traslados de tareas antiguas como dropped, no done. D1 sigue activa: solo índice mínimo creado y metadatos acotados, no inventario/catálogo completo. Se propone relevamiento/diseño/testing/manual en rutas futuras concretas y escritores disjuntos; sin delegación ahora. Fuentes documentales existentes se conservan, con maestro único56/33/19/4. Conteo físico previo: docs66 (57md/9png), tests105 (92php/6cjs/7sql), fixtures14 incluidos; sin inspección de imágenes/datos. Python no disponible (exit49); conteo alternativo Node exit0. Sin entrevistas nuevas, runtime/replay, fuentes/tests/privados, instalaciones, red, stage ni commit; revisión y disposición del padre pendientes.

L3. Sustituye el lenguaje vigente de preparación/futuro de L2, sin modificar ese antecedente: D2–D5 entregadas por sus escritores; D1–D5 done documental y D6 completada en revisión editorial e integración de enlaces/metadatos. Padre comunica revisión de solo lectura `mwjrfopb-3l-5w4h` sin bloqueos de contenido, solo índice/plan desactualizados, corregidos aquí. Cinco entregables enlazados; inventario105 archivos P78/D6/H14/F7 (no105 tests); manual32 tareas. Runtime NOT RUN: sin replay, seguridad ni cambios CU/BM; M1 bloqueada, presupuestos y33/19/4 intactos. Aceptación humana por tareas, render independiente e entrevistas nuevas no realizados: límites, no nueva tarea documental abierta. Las menciones de D6 pendiente en los entregables son anteriores a este cierre editorial; no se reescriben sus cortes. Comprobación local exit0: siete documentos, 356 enlaces relativos y 46 anclas Markdown aplicables sin destinos ausentes; catálogo105 único reconciliado con archivos físicos, P78/D6/H14/F7; manual32 tareas; docs72 (63md/9png); whitespace crudo y newline final sin errores. El primer comando de comprobación falló por escape de separador en el script de validación (SyntaxError, sin comprobar documentos); se corrigió el comando y se obtuvo el resultado anterior, sin cambiar entregables ajenos. Disposición/commit pendientes del padre, sin stage ni commit.
