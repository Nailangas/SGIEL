# Evidencias académicas de SGIEL

Esta carpeta orienta la lectura de evidencias disponibles, no certifica que los 43 casos de uso estén completos ni reemplaza una auditoría integral.

## Continuidad del proyecto

- [Continuar aquí](../CONTINUAR-AQUI.md): entrada breve para una nueva sesión o IA.
- [Plan de cierre](../plan-de-cierre.md): seis módulos, matriz de 43 casos y paquetes de trabajo con sus límites.

## Recorrido

1. [Matriz de casos](matriz.md): alcance, prueba, resultado, commit y pendientes.
2. [Resultados históricos](resultados/historico.md): resúmenes atribuidos al registro, incluidos fallos y omisiones.
3. [Reproducción](reproduccion.md): inspección Git y condiciones para una ejecución futura autorizada.
4. [Plantilla de resultado](plantilla-resultado.md): registro vacío para una ejecución futura.
5. [Infraestructura y fichaje](infraestructura-y-fichaje.md): evidencia histórica de MySQL y propuesta de terminal institucional.

La fuente canónica de seguimiento es [post-skeleton completion](../../odd/tasks/post-skeleton-completion.md); sus entradas Log son informes del proyecto, no transcripciones completas. Git documenta cambios de código; los informes describen observaciones de verificadores independientes o del equipo. Los logs completos históricos no fueron exportados al repositorio: no se reconstruyen aquí.

## Resumen de resultados informados

Los resultados siguientes proceden de informes de verificadores independientes registrados en la fuente canónica; no son ejecuciones nuevas de esta carpeta. La prueba correspondiente es [tutor-registration.php](../../tests/tutor-registration.php).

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
- SQLite aislado no demuestra escrituras, permisos, migraciones ni concurrencia MySQL. Los bloqueos de revisión y decisiones pendientes siguen vigentes.
- No guardar credenciales, PIN reales, datos personales ni volcados de configuración. Los resultados futuros deben revisarse antes de compartirse.
