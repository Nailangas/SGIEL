# Guardias para verificación aislada

Incidentes: una ejecución de alertas con 40 PASS usó el cwd vivo y no acreditó aislamiento; otra imprimió antes de cambiar el estado HTTP. Artefactos anteriores en temporales de un proceso hijo dejaron de estar disponibles para el parent. No convertir esos resultados en prueba aislada válida ni recrear evidencia perdida.

- Inspeccionar previamente el runner, sus borrados e includes; copiar solo dependencias públicas explícitas, nunca el repositorio completo, `tar` completo ni configuración privada.
- Usar procesos con argumentos (`spawn`/argv), sin shell, `printf` ni interpolación de comandos. Comprobar cwd canónico y marcador en el proceso hijo, además de dependencias y extensiones necesarias.
- Crear scratch nuevo bajo el temporal del sistema; fijar `TMP`, `TEMP` y `TMPDIR` a un directorio existente y comprobarlo. Evitar bootstrap completo y bases reales.
- Lint primero; detenerse en el primer fallo y respetar el presupuesto autorizado, sin reintentos implícitos. Separar stdout y stderr también para navegador. Guardar salidas y resultados en archivos; informar un resumen y rutas, no imprimir JSON gigante.
- Conservar manifest, logs y fixtures sintéticos necesarios en una ruta del proyecto autorizada y accesible al parent, además del scratch temporal. Nunca copiar secretos ni datos privados; no afirmar que artefactos temporales siguen disponibles sin comprobarlo.

## Filtros de alertas

Con autorización y presupuesto vigentes: `node --check tests/run-alert-filters-isolated.cjs`, luego `node tests/run-alert-filters-isolated.cjs --prepare-only`, y solo si pasa y está autorizada la ejecución, `node tests/run-alert-filters-isolated.cjs --run` una vez. No es autorización para repetir pruebas previas.

El ejecutor usa PHP del PATH y copia una lista explícita a scratch nuevo. Cada invocación conserva manifest, logs por etapa y, cuando existe, el fixture SQLite sintético en un directorio único bajo `odd/scratch/verification-artifacts/alert-filters/`; no borra archivos. Se puede indicar `--artifact-root PATH` después del modo, limitado a esa raíz o sus subdirectorios sin enlaces simbólicos. Revisar manifest y logs, no solo el exit global. `--run` repite las guardias antes de arrancar una sola vez el contrato; no reutiliza la preparación ni reinicia presupuestos de producto.
