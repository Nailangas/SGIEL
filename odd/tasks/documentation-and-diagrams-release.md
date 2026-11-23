# Actualización canónica de documentación y diagramas SGIEL

> Entrega histórica: Specs y Log conservan literalmente sus rutas y conteos (incluido el enlace codificado citado en L5), no navegación vigente ni exigencia de mantener agendas retiradas. Continuidad únicamente en el [maestro](../../docs/backlog-maestro.md); el paquete editable y las evidencias se preservan.
Objetivo: reconciliar la documentación vigente con el código actual y publicar fuentes editables de diagramas sin reescribir evidencia histórica.
Rama: `feat/functional-completion`; entrega: `feature-branch-chain`; verificación: validadores estructurales documentales, sintaxis de diagramas, diff/readback y comprobaciones Git.

## Specs

S1. «puedes actualizar todas las documentaciones? manual de usuario, diagramas,testing, etc. por favor actualiza todo, ya que necesito que todo esto se suba a git y a github».

S2. Alcance elegido: «Documentación canónica completa (recomendado)» — actualizar manual, arquitectura/diseño, requisitos, backlog de 56 CU, testing, README/índice, evidencias vigentes y diagramas editables; conservar documentos históricos como historia.

S3. Formato de diagramas elegido: «Ambos formatos» — versionar fuentes PlantUML/Mermaid y archivos `.drawio`, manteniendo correspondencia y documentación de edición/importación.

S4. Publicación elegida: «Commit y push de la rama actual» — crear commits documentales y subir `feat/functional-completion` al remoto configurado; no abrir PR ni fusionar.

S5. Estrategia de entrega elegida: «Cadena en rama de funcionalidad (recomendado)» — separar unidades revisables sobre `feat/functional-completion` para facilitar revisión y rollback.

S6. La actualización debe reflejar el estado canónico vigente de 56 CU y distinguir implementación, evidencia histórica, ejecución actual, despliegue y aceptación integrada; no afirmar cobertura, paridad MySQL, scheduler, SMTP ni operación real sin prueba.

S7. Preservar como fuentes históricas `docs/project-specification.md`, `docs/plan-de-cierre.md`, `docs/implementation-ledger.md` y evidencias históricas; corregir contradicciones solo en documentos canónicos o mediante notas de procedencia.

## Tasks

- T1 [S1,S2,S6,S7] route=`gentle-ai-worker` status=done — Reconciliar documentación canónica, manual, diseño, requisitos, testing e índices. Evidencia: 56 CU únicos, 33/20/3; enlaces decodificados válidos; verificación independiente MET S1/S6/S7 y S2 sin defecto real. Commit: `8e8c085`.
- T2 [S1,S3,S6] route=`gentle-ai-worker` status=done — Crear fuentes PlantUML/Mermaid y equivalentes `.drawio`, con índice e instrucciones de edición. Evidencia: validador PASS para 56 CU, actores general+M1–M6, 9 XML, 32 tablas, 40 FK, 21 UNIQUE y 1 PK compuesta; render visual no disponible. Commit: `0817365`.
- T3 [S4,S5,S6] route=parent status=done — Verificar consistencia, revisar diffs, actualizar evidencias/tracker, crear commits revisables y subir la rama. Commits publicados: `8e8c085`, `0817365`, `a5d4c9a`; remoto `origin/feat/functional-completion` verificado en `a5d4c9a`.

## Log

L1. Solicitud original: «puedes actualizar todas las documentaciones? manual de usuario, diagramas,testing, etc. por favor actualiza todo, ya que necesito que todo esto se suba a git y a github».

L2. Decisiones del usuario: alcance canónico completo; diagramas en ambos formatos; commit y push de la rama actual; cadena en rama de funcionalidad.

L3. Exploración read-only: `docs/backlog-maestro.md` conserva 56 CU y el conteo vigente 33 Completado, 20 Parcial y 3 Pendiente; `docs/relevamiento-requisitos.md` mantiene 33/19/4 y debe sincronizarse. El manual mezcla un mensaje histórico de recuperación deshabilitada con el flujo CU03 actual. Las migraciones 023–026, CU50/CU51 y CU53/CU54 deben documentarse como implementadas/preparadas sin inferir despliegue. El inventario de testing vigente declara 128 archivos, todos NOT RUN en la unidad documental. No existen fuentes `.drawio`/`.puml` versionadas en esta copia.

L4. Pronóstico: cambio documental generado superior a 400 líneas; estrategia seleccionada `feature-branch-chain`, con T1 y T2 como unidades independientes y T3 como cierre/publicación.

L5. T1 completada: se reconciliaron manual, diseño, requisitos, índice, backlog, testing y continuidad. El verificador independiente confirmó 56 CU y 33/20/3, CU03 y CU50/51/53/54 con límites honestos, inventario 128 NOT RUN y preservación íntegra del antiguo handoff en `docs/evidencias/continuidad-historica.md`. Su único señalamiento fue un falso positivo: `../to%20do/device-offline-registration.md` resuelve al archivo existente al decodificar `%20` según URL Markdown.

L6. T2 completada tras dos correcciones acotadas: la primera verificación rechazó un DER resumido y asociaciones de actores inconsistentes; la segunda detectó actores M2 divergentes y claves UNIQUE compuestas mal rotuladas. El resultado final representa 32 tablas y 40 FK declaradas hasta migración 026, 21 restricciones UNIQUE y la PK compuesta exactas; PlantUML y Draw.io coinciden en actores y 56 CU. `node docs/diagramas/validar.mjs` y SimpleXML pasan. La reverificación independiente final quedó no disponible por timeout y no se repitió; el render visual sigue pendiente por ausencia de renderizadores.

L7. Se crearon los commits revisables `8e8c085` (`docs: reconcile canonical SGIEL guidance`) y `0817365` (`docs: add editable SGIEL diagrams`), más `a5d4c9a` para registrar evidencia. Las evaluaciones nativas comprometidas y del rango completo fueron no disponibles: RDD no pudo construir candidato por directorios `odd/*` no rastreados y no creó linaje. Los cambios ajenos `README.md`, `odd/tasks/ghibli-local-import.md`, datos, screenshots y scratch quedaron excluidos.

L8. Publicación resuelta sin tocar archivos ajenos: se creó un worktree limpio detached en `a5d4c9a`; la evaluación del rango `13e4efb..a5d4c9a` determinó riesgo nativo medio, `reviewDue: false`, motivo `under_budget`. El push normal avanzó `origin/feat/functional-completion` de `13e4efb` a `a5d4c9a`; hash local/remoto coincidente. El worktree temporal se retiró. Render visual sigue no disponible; validación estructural final PASS.
