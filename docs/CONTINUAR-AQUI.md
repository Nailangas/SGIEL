# Continuar SGIEL con otra IA

**Empezar por [plan-de-cierre.md](plan-de-cierre.md)**: contiene 6 módulos, 43 casos, estados, dependencias, bloqueos y paquetes de cierre. Ningún módulo está declarado entregado de extremo a extremo; hay avances parciales importantes. No inferir porcentaje ni fecha.

## Primeros pasos seguros

1. Leer el plan completo y después Specs y Log recientes de [post-skeleton completion](../odd/tasks/post-skeleton-completion.md). La [especificación](project-specification.md) es una fuente falible, no prueba de implementación.
2. Inspeccionar `git status --short`, HEAD e índice. Fotografía observada: rama `feat/sprint-1-security`, commit conocido HEAD `9c45b3b` (que incorpora el registro auditado de apto físico infantil CU-34 tras `6c13ac0` y la consolidación de continuidad en `24d2981`), índice vacío y árbol de trabajo con cambios preexistentes preservados intactos; puede haber cambiado.
3. Preservar todos los archivos y seleccionar un paquete desbloqueado del plan; derivar su superficie exacta. No hacer stage-all, reset, limpieza ni aplicar parches indiscriminadamente.
4. No reintentar automáticamente T16, diferencial CU20, T26, T27 o el ciclo agotado de CU26. Cada ciclo agotado necesita autorización humana específica y acotada. Continuar otras tareas normales sin una aprobación general por cada paso.
5. No ejecutar migraciones, pruebas amplias antiguas, Ollama ni operaciones sobre la base real al leer este handoff. No leer `.env`, `config/local.php`, `nul`, credenciales ni datos personales.

## Hechos que evitan errores

- Código escrito, verificado, confirmado en Git y desplegado son estados distintos. Las pruebas históricas SQLite no acreditan MySQL ni concurrencia.
- MySQL observado era 8.4.3; aplicación de 001/002 es desconocida, 003 no establecida. Inspeccionar ledger y respaldo antes de planificar instalación nueva y actualización; nunca ejecutar 001–012 a ciegas.
- FIFO usa 72 horas por defecto **configurables**, no plazo fijo; preservar vencimientos explícitos. La migración 007 debe detenerse ante vencimientos NULL ambiguos.
- CU-34 (apto físico infantil) cuenta con código confirmado en `9c45b3b` y 28 comprobaciones independientes PASS (`mwe5bkpa-5b-ds4y`), evitando el antiguo estado LB de partida; no obstante, no constituye entrega completa de CU ni cierre del Módulo 4: la integración en MySQL 8.4, el despliegue TLS y la revisión RDD nativa siguen pendientes (segregados en T4).
- CU26 es candidata, no terminada; CU27 no tiene ruta dedicada ni flujo integral confirmado en el alcance inspeccionado. CU29 necesita evidencia histórica, no reconstrucción inventada.
- El kiosco opera en equipo institucional; caída de internet no equivale a caída del servidor local. Cola offline futura no implementada, sin PIN en caché.
- T27 intentó una llamada local real en RED; recepción desconocida. Aislar grafo de llamadas antes de solicitar otra prueba; no quitar cURL productivo legítimo.
- La revisión nativa de CU43 fue solo para su unidad histórica. Este archivo no concede autoridad ni reinicia presupuestos.

## Durabilidad

Los tres documentos de continuidad y planificación (`docs/CONTINUAR-AQUI.md`, `docs/plan-de-cierre.md` y `docs/evidencias/README.md`) fueron confirmados y preservados durablemente en el commit `24d2981`. Las actualizaciones documentales posteriores (`docs/plan-de-cierre.md`, `docs/CONTINUAR-AQUI.md` y `docs/evidencias/apto-fisico.md`) están planificadas para commit documental selectivo del responsable sin incluir cambios ambientales ajenos. Esta unidad solo documenta y no revoca autorizaciones previas de trabajo ordinario ni cambia los permisos generales del repositorio. El canónico (`odd/tasks/post-skeleton-completion.md`) contiene cambios mezclados preexistentes: excluirlo de commits documentales salvo aislamiento preciso de los hunks correspondientes. Verificar el estado antes de cambiar de máquina o IA; no publicar ni hacer push sin decisión explícita.
