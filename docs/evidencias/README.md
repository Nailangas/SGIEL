# Evidencias académicas de SGIEL

> [PIN temporal de terminal](kiosk-temporary-pin.md): flujo actual, confirmación humana y límites de verificación.

Esta carpeta orienta la lectura de evidencias disponibles y preserva su procedencia; no certifica que los **56 CU canónicos** estén completos ni reemplaza una auditoría integral. Las matrices, planes y resultados que hablan de **43 CU** son snapshots históricos: no deben reinterpretarse como catálogo vigente ni reescribirse para simular cobertura actual.

## Evidencia reciente y auditoría UX

- [Diagnóstico real acotado](system-live-acceptance.md): 12 visitas HTTP 200 y dos consultas del Consultor HTTP 200; no certifica exactitud ni aceptación integral.
- [Seguimiento del Consultor](../../odd/tasks/local-consultant.md) y [variantes de guía](consultant-guide-variants.md): alcance y límites de las pruebas aisladas.
- [Checkpoint UX](ux-current-checkpoint.md) y [matriz de rutas y vistas](ux-view-trace.md): resultados y pendientes de ese corte. La revisión visual PDF sigue pendiente.

## Continuidad del proyecto

- [Backlog maestro](../backlog-maestro.md): única agenda vigente y handoff operativo, con catálogo de 56 CU y límites de aceptación.
- [Handoff histórico de sesión](cierre-sesion-2026-11-17.md): condiciones observadas el 2026-11-17, no instrucciones actuales.
- [Continuidad histórica archivada](continuidad-historica.md): antecedentes y resultados atribuidos; no otra agenda. Los antiguos conteos de 43 CU conservan su fecha y alcance.

## Recorrido

1. [Matriz de casos](matriz.md): alcance, prueba, resultado, commit y pendientes.
2. [Resultados históricos](resultados/historico.md): resúmenes atribuidos al registro, incluidos fallos y omisiones.
3. [Reproducción](reproduccion.md): inspección Git y condiciones para una ejecución futura autorizada.
4. [Plantilla de resultado](plantilla-resultado.md): registro vacío para una ejecución futura.
5. [Infraestructura y fichaje](infraestructura-y-fichaje.md): evidencia histórica de MySQL y propuesta de terminal institucional.

La antigua fuente de seguimiento de los resultados siguientes no está disponible en el repositorio actual. Los informes conservados son resúmenes, no transcripciones completas; consulta la [matriz](matriz.md) y los [resultados históricos](resultados/historico.md). Los logs completos históricos no fueron exportados al repositorio: no se reconstruyen aquí.

## Resumen de resultados informados

Los resultados siguientes proceden de informes históricos de verificadores independientes; no son ejecuciones nuevas de esta carpeta. La prueba correspondiente es [tutor-registration.php](../../tests/tutor-registration.php).

| Caso y alcance | Commit | Aserciones informadas | Referencia |
|---|---|---:|---|
| CU19: alta de tutor | `656137f` | 43 | Log L35 |
| CU21: alta de sala o taller | `3455fec` | 75 | Log L37 |
| CU25: edición de infante, parcial | `71dc538` | 110 | Log L39 |
| CU03: PIN administrativo, parcial | `78a5d84` | 138 | Log L40 |
| CU20: edición de tutor, parcial | Sin commit | 179 | Log L44–L45 |

CU20 conserva pendiente el diferencial de búsqueda compartida; su resultado corresponde al árbol con cambios sin commit, no al HEAD limpio. Las revisiones RDD de CU19, CU21, CU25 y CU03 permanecen bloqueadas o diferidas, no aprobadas. Consultar la matriz para otros límites.

## Alcance y límites

- La auditoría de negocio registra eventos de la aplicación; **no es una ejecución de pruebas**. La auditoría examinada en los fixtures SQLite es sintética, no evidencia de producción.
- Los conteos son aserciones, algunas de inicio de sesión; no son porcentaje de cobertura. Los resultados acumulativos no se suman como casos distintos.
- La documentación base es orientativa y puede contener errores: contrastar requisitos con el código, el esquema y el seguimiento antes de afirmar conformidad.
- SQLite aislado no demuestra escrituras, permisos, migraciones ni concurrencia MySQL. Los bloqueos y decisiones corresponden a cada corte histórico; su continuidad vigente se reconcilia exclusivamente en el maestro.
- No guardar credenciales, PIN reales, datos personales ni volcados de configuración. Los resultados futuros deben revisarse antes de compartirse.
