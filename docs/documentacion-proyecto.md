# Documentación canónica de SGIEL

> Para el flujo actual de PIN temporal y sus límites, consulte el [manual](manual-usuario.md), la [configuración de correo](email-integration.md) y la [evidencia](evidencias/kiosk-temporary-pin.md).

SGIEL se organiza en **6 subsistemas, 12 módulos operativos y 56 casos de uso (CU)**, con arquitectura MVC PHP y diseño relacional MySQL en **tercera forma normal (3FN / 3NF)**. Este mapa distingue requisitos, diseño, operación y evidencia: documentar o implementar una función no demuestra su despliegue ni su aceptación integral.

## Mapa de fuentes y precedencia

| Pregunta | Fuente canónica | Cómo interpretarla |
| --- | --- | --- |
| ¿Cuál es el alcance actual y qué falta? | [Backlog maestro](backlog-maestro.md) | Catálogo vigente de 56 CU (100% Completados) y trazabilidad integral BM-001..BM-040. |
| ¿Qué debe hacer el sistema y para quién? | [Relevamiento y requisitos](relevamiento-requisitos.md) | Actores, 6 subsistemas / 12 módulos, trazabilidad CU → BM, autodetección Ollama y Nivel 1 M12 (EBY/DGPJRP). |
| ¿Cómo debe organizarse la solución? | [Diseño](diseno-sistema.md) y [diagramas](diagramas/README.md) | Responsabilidades MVC PHP 8.2, 40 tablas base en `sgiel` (38 de dominio en 3FN tras migraciones `001`–`035` más `seed_run`/`seed_owned`), 1 vista (`certificado_apto_fisico`), 1 procedimiento (`sgiel_migrate_018`), 18 triggers y restricciones. |
| ¿Cómo se realiza una tarea? | [Manual de usuario](manual-usuario.md) | Pasos, precondiciones, resultado esperado y flujos por rol (Directora, Auxiliar, Kiosco). |
| ¿Cuál es el plan y evidencia de pruebas de QA? | [Metodología](testing/metodologia.md), [Inventario](testing/inventario.md) y [Plan de pruebas](testing/plan-pruebas.md) | Pirámide de testing / Modelo V, `PHPUnit 11.5.58` + `Xdebug 3.5.3` (22 tests, 131 assertions PASS), `tests/run-all.php` (48 suites consolidadas) y PHPStan Nivel 5. |
| ¿Qué se observó realmente? | [Índice de evidencias](evidencias/README.md) y [seguimiento funcional T35/T36](../odd/tasks/functional-completion.md) | Comandos, resultados atribuidos, entorno, límites e historia. No son requisitos nuevos. |
| ¿De dónde provienen las necesidades originales? | [Especificación histórica](project-specification.md) | Línea base histórica de **43 CU**; conserva entrevistas, OBJ, RF, RNF y RN. No renumerar ni usar como catálogo actual. |

Para requisitos vigentes, se debe seguir el catálogo actual y sus decisiones enlazadas; la especificación histórica aporta procedencia, no reemplaza las desagregaciones actuales. Para describir construcción, se deben contrastar [rutas](../config/routes.php), modelos, vistas y [DDL declarado](../database/schema.sql). Para afirmar verificación, se debe citar una observación atribuida: el código por sí solo no basta.

## Recorridos de lectura

1. **Institución o análisis UP:** requisitos → CU/BM del maestro → regla y criterio de aceptación.
2. **Desarrollo o diseño UP:** requisitos → diseño → diagramas y fuentes públicas → plan de pruebas.
3. **Uso cotidiano:** manual → tarea y rol → resultado esperado; ante error, detenerse y pedir ayuda sin compartir secretos.
4. **Verificación o continuidad:** maestro → plan de pruebas → evidencia específica → [handoff único del maestro](backlog-maestro.md#continuidad-operativa-consolidada--corte-documental-sin-ejecución-nueva).

## Estados que no deben confundirse

| Estado documental | Significado |
| --- | --- |
| Requerido | Obligación o criterio normativo; no implica código existente. |
| Implementado | Hay construcción contrastable; no implica ejecución correcta. |
| Verificado en alcance acotado | Hay evidencia para una revisión, entorno y casos concretos. |
| Preparado | Existe un artefacto, por ejemplo una migración; no implica aplicación. |
| Desplegado | Requiere comprobación operativa de la instalación correspondiente. |
| Aceptado integralmente | Requiere los criterios globales de BM-030; no se deriva de conteos de suites o archivos. |

## Frontera normativa y de evidencia

Los requisitos y el diseño deben usar obligaciones verificables («debe», «no debe»), y el manual debe indicar acciones y resultados esperados. Comandos ejecutados, diagnósticos, correcciones, incidentes, revisiones y cronología deben permanecer en evidencias o trackers, con procedencia y límites. Un PASS histórico no se debe convertir en obligación de negocio ni en PASS del árbol actual.

T35 registra recuperación local CU03 de punta a punta y siete suites finales PASS en su alcance; T36/S68 define la continuidad y cinco suites solicitadas. Esta consolidación T36d no ejecuta esas suites, no valida SMTP institucional, no aplica migraciones ni cierra el MVP. El detalle y los conteos observados se consultan en el seguimiento, no se duplican como totales vigentes.

## Material complementario preservado

- [Guía documental de origen](README.md) y [matriz histórica](evidencias/matriz.md): conservar su corte y numeración histórica.
- [Correo](email-integration.md): preparación del operador; no publicar configuración privada ni credenciales.
- [Contingencia manual de fichaje](contingencia-manual-kiosco.md): resultado desconocido sin reenvío ciego; no sincronización offline.
- [Plan documental D1–D6](../odd/tasks/daily-closure-documentation.md) y [plan secuencial](../odd/tasks/modules-sequential-completion.md): antecedentes de organización y límites; no otra agenda ni permiso de ejecución.

Se preservan especificaciones ODD, evidencias, datasets y documentación técnica. Las antiguas agendas y prompts se descanonizan para su retiro autorizado, después de absorber sus hechos accionables en el maestro. Cualquier diferencia histórica intencional se debe interpretar con su fecha y alcance, sin borrar resultados válidos ni fabricar aceptación institucional.
