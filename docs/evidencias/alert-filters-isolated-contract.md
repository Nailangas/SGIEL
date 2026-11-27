# T11/S3 — filtros de bandeja de alertas: intento aislado incompleto

## Alcance y fuente

El cotejo estático previo al intento alinea `controllers/AlertController.php:7-14` (lectura y normalización de tipo, estado y prioridad), `models/SystemAlert.php:20-54` (predicados combinados, estados y orden) y `views/alerts/index.php:34-73` (controles). Es solo correspondencia de fuente, no demostración funcional ni requisito nuevo para entradas malformadas. No se encontró en la evidencia y tests inspeccionados una ejecución agotada previa específica de filtros de esta bandeja; esto no equivale a un inventario universal.

Se preparó `tests/alert-filters-isolated-contract.php` con fixture SQLite sintético, controlador, modelo y vista reales, para GET aislado; no ejecuta bootstrap completo ni configuración privada. Pretende comprobar default pendiente, todas, resueltas, intersección tipo/prioridad, orden, controles y snapshots de filas y contadores. El snapshot consulta SQL de fixture explícitamente: no es una observación exclusivamente pública.

## Ejecución única y resultado

`php tests/alert-filters-isolated-contract.php`: **exit 1, cero PASS**. La herramienta devolvió salida combinada; stdout y stderr no están disponibles por separado:

```text
FIXTURE C:\Users\naila\AppData\Local\Temp\gpk1KZjv\gaFBvU3V\sgiel-alert-filters-b947404035c6178b

Warning: http_response_code(): Cannot set response code - headers already sent (output started at C:\laragon\www\SGIEL\tests\alert-filters-isolated-contract.php:32) in C:\laragon\www\SGIEL\tests\alert-filters-isolated-contract.php on line 56
RuntimeException: default: status and exact visible fixture order
```

El aviso observado identifica salida anterior a `http_response_code()` en las líneas 32 y 56 del harness. La aserción fallida combina estado y orden: no permite atribuir el fallo al orden ni demuestra un defecto de producto. Todas las aserciones runtime previstas permanecen sin acreditar, incluidos resultados, controles y ausencia de escrituras; tampoco se probaron permisos, dispatcher, navegador, MySQL ni resolución de alertas. No se accedió a base real ni se ejecutaron acciones de resolución.

El límite de una ejecución funcional quedó consumido. Posteriormente se corrigió solo el canal de salida del harness: el diagnóstico de fixture va a stderr y los PASS se acumulan hasta terminar todos los casos de controlador (o se informan en stderr al fallar). También se separaron las comprobaciones de estado, orden, cada control, contador y estado vacío, sin cambiar valores esperados. La salida previa de `echo "FIXTURE ..."` impedía modificar el código de respuesta; los `echo` de `check()` también habrían contaminado los casos posteriores. Referencia investigada: [PHP `header()`](https://www.php.net/manual/en/function.header.php), que exige enviar encabezados antes de cualquier salida.

**Estado de aquel corte:** GREEN no observado entonces; el fixture y la salida originales permanecen conservados en la ruta y transcripción anteriores.

## Nuevo intento autorizado y límites

Una ejecución posterior de 40 PASS desde el cwd vivo es **inválida como prueba de aislamiento**, incluso tras la corrección de preparación con `printf`; no se transfiere como evidencia aislada. Con autorización nueva limitada a reparación del ejecutor y un intento, `node --check tests/run-alert-filters-isolated.cjs` salió 0; `node tests/run-alert-filters-isolated.cjs --prepare-only` salió 0 (preflight y lint 0), y `node tests/run-alert-filters-isolated.cjs --run` salió 0 (preflight, lint y funcional 0). La salida funcional separada contiene 40/40 PASS: ocho comprobaciones para cada uno de default, all, resolved, intersection y empty. stderr identifica el fixture sintético; no contiene fallos. Los snapshots incluyen SQL interno de fixture, no son exclusivamente observación pública.

La preparación y ejecución se observaron respectivamente en `C:\Users\naila\AppData\Local\Temp\gpk1KZjv\gaqYA8T8\sgiel-alert-run-TMgWpo` y `C:\Users\naila\AppData\Local\Temp\gpk1KZjv\gaqYA8T8\sgiel-alert-run-0bgiit`. El manifest y logs se leyeron durante esa sesión; el directorio de ejecución ya no está disponible en la comprobación posterior, y no se confirma disponibilidad de artefactos para el parent. No se recreó prueba ni se repitió el contrato. El ejecutor se endureció posteriormente para guardar artefactos futuros en el proyecto; esa modificación solo tiene lint de sintaxis, no ejecución funcional. Procedimiento y guardias: `docs/testing/isolated-verification.md`. No se ejecutaron bootstrap completo, dispatcher, permisos reales, navegador ni MySQL; no se acredita cron ni resolución. El contrato PHP de producto no cambió. Este subconjunto no cierra T11 ni T4 ni reinicia presupuestos de otros trabajos.
