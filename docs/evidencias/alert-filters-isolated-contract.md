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

**GREEN no observado**: no se volvió a ejecutar el contrato ni se dispone de HTML renderizado, estado o esperado/real por caso de esta versión; no se crearon nuevas evidencias temporales. La corrección no está demostrada en runtime, y todas las comprobaciones anteriores siguen pendientes. El fixture y la salida originales permanecen conservados en la ruta y transcripción anteriores. Cocina/comedor permanece diferido; este corte no cierra T11 ni T4.
