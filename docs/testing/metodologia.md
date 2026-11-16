# Cómo documentar y valorar las pruebas de SGIEL

**Una prueba aprobada demuestra solo lo que comprobó, en el entorno registrado.** Esta guía ayuda a leer y preparar resultados trazables. Se inspira en la documentación estructurada de ISO/IEC/IEEE 29119; no declara certificación ni cumplimiento integral de esa norma.

## Ruta rápida

1. Buscar la función en el [inventario](inventario.md). Allí se distinguen pruebas, diagnósticos y archivos de apoyo.
2. Leer el requisito en el [backlog maestro](../backlog-maestro.md) y la evidencia enlazada. El maestro conserva los 56 CU y los estados canónicos; este documento no los cambia.
3. Separar lo esperado de lo observado. Si falta evidencia, no sustituirla por el nombre del archivo, su código o un resultado de otra revisión.
4. Consultar los límites antes de decidir. Un PASS sintético no cierra un módulo ni acredita producción.

**Esta entrega es documental:** no se ejecutaron tests, servidores, consultas DB, migraciones, instalaciones ni conexiones de red. Los comandos de producto citados son referencias, no órdenes para ejecutarlos ahora. El [plan D4/S3](../../odd/tasks/daily-closure-documentation.md) delimita esta unidad.

## 1. Qué se cuenta

| Unidad | Significado | Qué no permite concluir |
| --- | --- | --- |
| Archivo | Elemento físico del catálogo, incluidos SQL y routers | No equivale a una prueba autónoma |
| Script de prueba | Programa con comprobaciones de comportamiento o estructura | Su existencia no demuestra ejecución |
| Caso | Escenario con objetivo, condiciones, acciones y esperado | No equivale necesariamente a una aserción |
| Aserción o comprobación | Comparación concreta del runner | No mide porcentaje de cobertura |
| Fixture | Datos o esquema sintético para preparar un escenario | No tiene veredicto funcional propio |
| Helper / router / worker | Apoyo invocado por otro programa | No se suma como suite independiente |
| Diagnóstico | Observación acotada para aclarar una duda | No sustituye aceptación funcional |

Los conteos acumulativos de distintas revisiones no se suman como casos nuevos. Tampoco se suman nuevamente las fixtures incluidas en el total recursivo.

## 2. Ficha mínima: del requisito a la evidencia

Usar la [plantilla de resultado existente](../evidencias/plantilla-resultado.md) como registro base. Añadir los campos de diseño siguientes si no aparecen allí; no reemplazar la evidencia anterior. Una ficha corresponde a un escenario o alcance identificable, no a una aprobación global del archivo.

| Campo | Qué registrar |
| --- | --- |
| Identidad | ID estable del caso, título breve, script y revisión exacta |
| Requisito | Enlace al CU/BM y condición de aceptación; si falta, «sin trazabilidad identificada» |
| Objetivo | Qué duda verificable resuelve la prueba |
| Precondiciones | Estado inicial, rol, permisos, esquema sintético, herramientas/versiones y dependencias ya disponibles |
| Entradas | Datos sintéticos y límites; nunca valores privados ni credenciales reales |
| Pasos | Acciones numeradas por interfaz pública; orden y punto de observación |
| Resultado esperado | Respuesta exacta, salida, errores y efectos permitidos; para rechazo, ausencia de cambios en datos, auditoría y contadores según el contrato |
| Comando | Invocación exacta y opciones realmente utilizadas; no reconstruirla de memoria |
| Contexto de ejecución | Fecha/hora reales, entorno, ejecutor (autor, padre o independiente), commit y cambios sin commit del código y del test |
| Resultado observado | Respuestas/efectos reales; stdout y stderr separados, cantidad de comprobaciones y código de salida |
| Evidencia | Enlace durable revisado, procedencia directa o informe atribuido; revisión/commit cuando se conozca |
| Límites | Interfaces no ejercitadas, omisiones, setup, limpieza, integración o prueba nativa faltante |
| Veredicto | PASS, FAIL, NOT RUN o BLOCKED, exclusivamente para el alcance registrado |
| Continuación | Acción pendiente y responsable; no concede autorización ni reintentos |

Escribir **«no disponible»** cuando se desconozcan fecha, comando, versión, salida o revisión. No derivar la fecha de ejecución de la fecha de edición de un Markdown. Un encabezado antiguo «PREPARED ONLY» del test tampoco invalida por sí solo un informe posterior de ejecución: conservar ambos con su procedencia.

## 3. Qué significa cada veredicto

| Veredicto | Cuándo corresponde | Ejemplo de lectura |
| --- | --- | --- |
| PASS | El observado coincide con el esperado en el alcance probado | 43 comprobaciones SQLite del autor no acreditan concurrencia MySQL |
| FAIL | La prueba llegó a ejecutarse y no cumplió su esperado | Registrar salida y efectos, aunque haya comprobaciones anteriores aprobadas |
| NOT RUN | No se ejecutó en el corte documentado | Todas las filas del catálogo tienen este estado para esta entrega, aunque exista evidencia histórica |
| BLOCKED | Una condición impidió la comprobación requerida | Preparación fallida antes del producto: 0 probes; ni PASS ni FAIL de producto |

Un fallo del harness debe distinguirse de un defecto del producto. Un proceso con salida no cero requiere registrar la causa conocida y la parte alcanzada; no extender el fallo a escenarios nunca ejecutados. Una interrupción sin salida completa no permite afirmar PASS. La independencia exige un ejecutor independiente: autor y spot del padre siguen siendo autocomprobación cuando así lo determina el registro.

## 4. Flujo para una ejecución futura autorizada

1. **Delimitar:** requisito, superficie, revisión, responsable, runner, riesgos y presupuesto. Leer las [condiciones de reproducción](../evidencias/reproduccion.md). Esta guía no autoriza ningún replay.
2. **Preparar:** revisar el manifiesto público y las dependencias. No copiar el árbol entero ni configuración privada. Usar estado sintético aislado y temporal del sistema; verificar propiedad y limpieza. Si la preparación falla, registrar BLOCKED y 0 probes cuando corresponda.
3. **Diseñar:** escribir precondiciones, pasos y esperado antes de observar el resultado. Para cambios de comportamiento deterministas, aplicar RED → GREEN → preservación; para documentación pasiva o aceptación de código existente, justificar la excepción, sin inventar RED.
4. **Ejecutar:** solo el comando autorizado. Capturar código de salida, stdout, stderr, efectos y limpieza sin exponer datos sensibles. No instalar ni cambiar DB por conveniencia.
5. **Comparar:** contrastar cada efecto con su esperado; registrar FAIL sin ocultarlo. Conservar intentos y correcciones históricas, sin sumarlos como cobertura.
6. **Informar:** completar ficha, atribuir la evidencia y enumerar límites. La revisión/disposición y los commits pertenecen al padre. Prueba propia, prueba independiente, revisión y entrega son hitos distintos.

## 5. Cómo leer evidencias de distintos entornos

| Evidencia disponible | Demuestra dentro de su alcance | No demuestra por inferencia |
| --- | --- | --- |
| Lectura estática / lint | Estructura o sintaxis inspeccionada | Comportamiento ejecutado |
| SQLite sintético | Reglas y efectos del escenario aislado | DDL, locks, MVCC o concurrencia MySQL |
| HTTP local / CGI con sesión sintética | Contrato de controladores/rutas ejercitados | Login real, index integrado o despliegue |
| Navegador con respuestas interceptadas | Interacción y geometría comprobadas | Backend operativo o permisos reales |
| PDF generado y texto extraído | Binario, dimensiones y contenido comprobados | Firma bien situada, ausencia de cortes o aprobación visual |
| MySQL descartable autorizado | Contratos nativos explícitamente ejercitados | Estado actual de la DB institucional |
| Informe histórico atribuido | Resultado comunicado para aquella revisión | PASS del árbol actual |

No consultar DB viva ni archivos privados para completar huecos documentales. No publicar sesiones, PIN, hashes, tokens, datos de infantes, información clínica ni volcados. El catálogo enlaza fuentes públicas y no inspecciona PDFs, capturas o datasets privados.

## 6. Fuentes y control de entrega

Las [evidencias existentes](../evidencias/README.md), su [matriz histórica](../evidencias/matriz.md) y sus resultados se preservan como fuentes. Algunas usan el catálogo histórico de 43 CU; la referencia vigente de estados es el maestro de 56 CU. Las 12 agrupaciones del [plan secuencial](../../odd/tasks/modules-sequential-completion.md) no sustituyen los seis subsistemas canónicos.

- [x] Separar inventario físico, clasificación y resultado de ejecución.
- [x] Atribuir resultados existentes sin ejecutarlos nuevamente.
- [x] Documentar desconocidos y contradicciones temporales sin sobrescribir fuentes.
- [ ] Lectura independiente: localizar una función, explicar su esperado, evidencia y límite sin asistencia.
- [ ] Disposición documental y commit por el padre.

**Siguiente paso:** consultar el [inventario completo y sus límites](inventario.md); cualquier ejecución o reparación pendiente requiere su autorización propia.
