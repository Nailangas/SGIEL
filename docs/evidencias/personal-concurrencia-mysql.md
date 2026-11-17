# Personal: concurrencia MySQL acotada demostrada

**Resultado comunicado por el padre: job12, exit0, CHECKS25/FAILURES0 y cleanup PASS.** El padre leyó el log completo. Esta actualización documental no ejecuta pruebas ni cambia producto. T2/BM-007 sigue parcial: falta aceptación integrada autenticada y en navegador; no se declara terminado el módulo.

## Procedencia y comando

Runner: [`tests/personnel-concurrency.php`](../../tests/personnel-concurrency.php). Invocación nativa exacta, como registro de evidencia y no autorización para repetir:

```text
php tests/personnel-concurrency.php --native --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
```

- **Padre:** ejecución job12 y lectura completa del log; 25 comprobaciones PASS, cero fallos, temporal propio retirado.
- **Explorador:** revisión de fuentes PASS comunicada por el padre; no es una ejecución independiente de la prueba ni aceptación integrada.
- **Escritor documental:** registra evidencia recibida, sin runtime, lint, conexiones ni retries.

## Qué quedó demostrado

| Regla | Evidencia nativa acotada de job12 |
| --- | --- |
| Aislamiento | MySQL Community8.4.3 nuevo, datadir temporal propio, `--no-defaults`, loopback efímero no3306; identidad datadir/puerto/versión/performance_schema comprobada. Fixtures sintéticos, sin conexión a DB de aplicación. |
| Concurrencia real | Dos procesos PHP y conexiones distintas capturan snapshots originales mediante `PersonnelEditing::find()` y `fingerprint()`. Coordinador retiene la fila y observa ambos IDs esperando en `performance_schema.data_lock_waits` antes de liberar; no se deduce carrera por sleeps. |
| Resultado público | Ambos llaman al `save()` real con transacciones propias: exactamente un guardado y un rechazo `UnexpectedValueException` sin mensaje; workers exit0, stderr vacío, salida pública vacía y transacciones cerradas. |
| Efectos exactos | Una sola auditoría `Modificar Personal`, vinculada al ganador con before/after exactos. Comparación de todas las filas: solo cambia el nombre ganador y se agrega esa auditoría; PIN, auxiliares y filas ajenas preservados. |
| Contadores | Metadata fresca con `SET SESSION information_schema_stats_expiry=0` solo en coordinador, antes del baseline y lecturas posteriores. Expectativa del fixture preservada: +1 únicamente en log_auditoria; demás contadores intactos. No implica garantía general de AUTO_INCREMENT sin huecos. |
| Preservación | Rechazo obsoleto posterior sin cambios de filas ni contadores; guardado no-op sin auditoría adicional ni efectos. |
| Retirada | Cleanup PASS: servidor/procesos propios retirados y raíz temporal propia eliminada, sin residual comunicado. |

## Fallos anteriores y calificaciones

- **Job10:** exit1, CHECKS2/FAILURES1, workers terminan antes de barrera; cleanup PASS. Falta de propagación coherente de `sys_temp_dir` identificada estáticamente como causa probable, no confirmada por el mensaje genérico de entonces. Corregido argv de workers sin relajar ownership/nonce/identidad.
- **Job11:** exit1, CHECKS19/FAILURES1; comportamiento concurrente, auditoría y filas PASS, luego falla expectativa de metadata AUTO_INCREMENT de log_auditoria, sin valores registrados; cleanup PASS. Se preparó metadata fresca de sesión y diagnóstico numérico sanitizado, manteniendo la expectativa exacta. No se demostró defecto productivo ni se confirma retrospectivamente el valor cacheado.
- **Job12:** PASS posterior supera esos diagnósticos pendientes para este harness; no borra los fallos ni acredita fases que aquellos intentos no alcanzaron. Consume el único nuevo intento autorizado tras L12; no habilita retries automáticos.
- **Salida del servidor:** `server.err` registra264 bytes; existe la advertencia conocida de component_reference_cache.dll. Los logs se presentan con bytecounts/eventos permitidos, no texto crudo. No afirmar stderr vacío de todo el ensayo: vacío corresponde a ambos workers. El warning no impidió la aceptación acotada observada ni se atribuye como causa de los fallos anteriores.

## Pendiente y siguiente paso

Delimitar aceptación integrada de Personal con sesión autenticada y navegador conforme a [T2/S4](../../odd/tasks/modules-sequential-completion.md): esta prueba del modelo no demuestra HTTP, roles, CSRF, navegación, experiencia visual, despliegue ni uso de datos reales. Sin cambios de fuentes productivas, aplicación de migraciones vivas, cierre CU/BM o conteos canónicos. La incorporación del runner nuevo al inventario documental de tests queda para otra superficie autorizada; no se modifica ese catálogo aquí.
