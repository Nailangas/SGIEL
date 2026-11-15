# Organizar los cambios Git sin mezclar entregas

**Separar por comportamiento y dependencias; no confirmar todavía el índice aislado.** Este inventario registra la inspección Git comunicada por el padre en `feat/functional-completion`, HEAD `3a16d02`. No es una nueva inspección Git ni permiso para stage, commit, migrar, fusionar o limpiar. El estado puede cambiar: el padre debe contrastarlo antes de operar.

## Estado comunicado del índice

| Superficie | Estado |
| --- | --- |
| `tests/http.php` | Único archivo en el índice: 233 inserciones y 30 eliminaciones (263 líneas de diff). |
| `odd/tasks/functional-completion.md` | Fuera del índice: 251 inserciones y 8 eliminaciones. El padre retiró su parche cached inverso sin editar el worktree. |
| Resto de fuentes y migraciones del inventario | Unstaged o untracked; sin commits nuevos. |

El padre comunicó `git diff --cached --check` exit0. **El slice staged de HTTP no es una entrega autónoma:** depende de modelos de funcionalidades todavía unstaged y de la tabla de eventos019. No equivale a commit-ready.

## Inventario por unidad

Solo se enumeran rutas dirty comunicadas por el padre; no se presentan dependencias sin cambios como archivos dirty. «Nuevo» significa untracked en esa inspección. Las rutas se expresan desde la raíz del repositorio.

### CU27 — matrícula y operaciones en lote

- Modificados: `models/InfantMatriculation.php`, `views/infants/index.php`.
- Nuevos: `controllers/InfantBatchController.php`, `models/InfantBatch.php`, `views/infants/batch.php`, `tests/infant-batch.php`, `tests/fixtures/infant-batch-router.php`, `database/migrations/018_matricula_motivo_baja.sql`, `docs/evidencias/operaciones-infantiles-lote.md`.
- Revisión conjunta: comportamiento, pruebas y [evidencia CU27](operaciones-infantiles-lote.md); separar la operación nativa018 de su preparación.

### Asistencia — eventos de procedencia

- Modificados: `models/InfantAttendance.php`, `tests/kitchen-emission.php`.
- Nuevos: `tests/infant-attendance.php`, `tests/fixtures/infant-attendance-router.php`, `database/migrations/019_asistencia_custodia_historica.sql`.
- Revisión conjunta: captura append-only, atomicidad y preservación del comedor.019 no cubre todo el historial de mutaciones de asignación; T3b–d siguen pendientes.

### Kiosco y contingencia manual

- Modificados: `models/KioskAttendance.php`, `tests/kiosk-fixture.php`, `tests/kiosk-terminal.php`.
- Nuevo: `docs/contingencia-manual-kiosco.md`.
- Revisión conjunta: rechazo de reapertura y pruebas; la [contingencia manual](../contingencia-manual-kiosco.md) no implementa registro offline.

### Seguros — versiones e integración UI

- Modificados: `controllers/InsuranceController.php`, `models/InsurancePolicy.php`, `views/insurance/index.php`.
- Nuevos: `views/insurance/edit.php`, `tests/insurance-policy-versions.php`, `tests/insurance-policy-http.php`, `tests/fixtures/insurance-policy-router.php`, `database/migrations/020_poliza_seguro_versiones.sql`, `docs/evidencias/polizas-versionadas.md`.
- Revisión conjunta: contrato/versiones y UI con sus pruebas; [evidencia CU37](polizas-versionadas.md) distingue implementación de aceptación y despliegue.

### Integración y seguimiento

- Integración: `tests/http.php` (staged según informe anterior).
- Seguimiento: `odd/tasks/functional-completion.md`, `docs/evidencias/matriz.md` (unstaged).
- Este documento: `docs/evidencias/organizacion-git.md`, nuevo artefacto documental de esta unidad; no se añadió al índice.

## Archivos compartidos: dividir el parche, no el archivo completo

| Archivo dirty | Separación comunicada por el padre | Cuidado |
| --- | --- | --- |
| `config/routes.php` | `/seguros/editar` y `/infantes/lote` en el mismo hunk | Requiere selección por líneas y parche revisado; el hunk completo mezcla unidades. |
| `index.php` | Tres hunks: require de batch, despacho de batch y despacho de seguros | Asociar cada hunk con su comportamiento; no stage del archivo entero. |
| `database/schema.sql` | Tres hunks: `motivo_baja` CU27, `asistencia_evento`019 y `poliza_seguro_version`020 | Revisar correspondencia con cada migración preparada; no agrupar esquemas silenciosamente ni ejecutar SQL. |

## Orden de preparación propuesto — pendiente de autorización

1. Preparar cada comportamiento con sus pruebas y evidencia: CU27 con su núcleo de matrícula; asistencia/eventos con preservación de comedor; kiosco con rechazo seguro; seguros modelo/versiones antes de su UI. Esta lista no impone un orden entre unidades independientes.
2. Asignar los hunks compartidos a la unidad correspondiente. Los cambios de riesgo nativo deben conservar unidades/commits revisables propios solo después de la prueba faltante y la política ordinaria de revisión; preparar DDL no autoriza desplegarlo.
3. Consolidar el runner HTTP sobre esas dependencias, no antes como entrega autosuficiente. Reconciliar seguimiento después de la aceptación efectiva, sin borrar fallos históricos ni reiniciar límites.

## Evidencia y límites que deben acompañar la entrega

- Escritor `mwi95262-g-htwq`: HTTP completo239 PASS y anual enfocado30 PASS, exit0, stderr vacío y sin warnings; lint/diff exit0. Son resultados previos atribuidos, no pruebas ejecutadas para este documento ni aceptación independiente/global del MVP.
- El preparador independiente sigue bloqueado por privacidad: no está acreditado filtrar datos privados antes de copiar todos los tracked. La allowlist del runner no demuestra que ese preparador sea seguro.
- Assess nativo no disponible por declaración untracked; no se creó linaje. Revisiones ya consumidas y presupuestos agotados permanecen intactos.
- 018/019/020 no se consideran desplegadas como prueba de esta entrega. No se leyó DB actual ni se aplicó migración aquí.
- Preservar `NUL`, `odd/scratch/kitchen-b986bb3b23e4/` y los worktrees referidos como `SGIEL-review-s45` y `nativecandidate`. No hay objetivo de borrado probado seguro ni autorización para fusionar candidatos a ciegas.

## Próximo paso del padre

Contrastar el índice y dependencias, resolver la preparación independiente segura y delimitar la próxima unidad revisable antes de cualquier operación Git. Consultar el [seguimiento canónico](../../odd/tasks/functional-completion.md) y la [matriz de evidencia](matriz.md). Este inventario no concede permisos nuevos ni sustituye esos contratos.
