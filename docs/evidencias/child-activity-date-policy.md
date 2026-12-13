# Evidencia: política compartida de fechas de actividad infantil

## Alcance y condición de la política

La extracción de la política compartida es una refactorización destinada a preservar el comportamiento existente. La política es **provisional**, no un calendario oficial ni una fuente de autoridad sobre fechas reales. Esta evidencia no acredita consultas a una base de datos real ni acceso a la red.

## Fuente provisional compartida y límite heredado

El manifiesto obtiene feriados de `tests/fixtures/garden-period-calendar.json` mediante `ChildActivityDatePolicy`, y reutiliza la validación de `GardenPeriodCalendar` con el plan provisional existente. El escenario ya consume esa misma evidencia mediante `GardenPeriodCalendar`. Los dos pendientes de dirección del plan y las seis fechas locales pendientes no se presentan como feriados. La evidencia incompleta no constituye un calendario oficial; evidencia ausente o inválida se rechaza. No hay caché persistente ni lectura de las URL citadas.

Esta centralización no unifica todos los calendarios del repositorio: `ProvisionalChildCalendar` mantiene su política heredada independiente de cinco exclusiones, incluida su diferencia para el 20 de noviembre de 2026. No se modificó el instalador ni el calendario de ejecución.

## Comparación diferencial

El verificador independiente `mxkvn79s-18-u5zk` informó **PASSED** para Riskitem3, comparando la base `889777c` con la versión actual. La proyección pública determinista abarcó los 212 días del calendario; fechas, horarios, grupos y responsables de operaciones; informe; y mapeos auxiliares de asistencia, matriculación y asignación. Su SHA-256 fue `fc702a62a66d7945a2947be6d114219e341529df1a3cbf067fc69a9c24b90277`, igual entre base y candidata en dos ejecuciones de cada una. Una prueba previa también informó coincidencia exacta de 220/220 entradas del manifiesto público.

Esta igualdad se limita a la proyección indicada: no demuestra igualdad byte a byte de la instantánea completa ni equivalencia de datos no incluidos. El intento diferencial anterior sobre la instantánea completa quedó **parcial**, no aprobado, y fue sustituido en alcance por la comparación de la proyección determinista. Una comparación base contra base mostró que la instantánea completa contiene aleatoriedad preexistente en datos sintéticos de dirección y personal; por ello no era byte a byte idéntica.

## Validación informada y excepción RED

Las comprobaciones informadas de política (212), manifiesto (153), escenario (1641) y plan (55) terminaron con código de salida 0. La evidencia corresponde a los resultados suministrados para esta unidad; este documento no implica una nueva ejecución.

No se presenta una fase RED artificial: para esta refactorización conservadora, la prueba pertinente es la comparación diferencial del comportamiento público y las comprobaciones existentes, no una falla fabricada para demostrar un cambio de comportamiento.
