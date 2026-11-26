# PDF de personal: contrato del resumen HTML

El render de la plantilla refleja el estado y los filtros aplicados sin modificar la consulta ni los registros. Cuando el día es `sin_carga`, la búsqueda ignora el turno y el resumen también lo omite.

## Estado: done_render_scoped

El parent repitió el contrato (15 comprobaciones, exit 0), verificó la sintaxis de la vista y revisó las líneas afectadas; `git diff --check` quedó limpio. La evaluación nativa no estuvo disponible por una condición preexistente de ODD; no hubo aprobación ni reintento. El parent clasificó el cambio de etiqueta de vista como bajo riesgo y no requirió verificador independiente. Riesgo: ninguno.

## Verificación

- `php tests/personnel-pdf-filter-contract.php`: fixture sintética, sin bootstrap ni base de datos; compara el cuerpo fuera del resumen con la plantilla anterior, normalizando fecha y código de auditoría.
- Se comprobaron estados, default, filtros combinados, escape, valor `0` y filas activa e inactiva.
- El HTML renderizado no demuestra el contenido del PDF binario. Su generación y extracción de texto quedan pendientes en T10; no se ejecutó navegador.
