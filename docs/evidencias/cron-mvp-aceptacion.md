# T12 — aceptación sintética de cron CU38/40/41

## Alcance y resultado

S22, S25 y S26 de `odd/tasks/functional-completion.md`, T12/BM-023: nueva aceptación del código existente mediante `tests/cron-mvp-acceptance.php`. Resultado del escritor: **38 PASS, 0 fallos**. No se cambió `models/CronAutomations.php` ni ninguna prueba previa. No es aceptación independiente, integrada del MVP ni prueba de scheduler instalado (BM-033).

Excepción test-first **acceptance-only**: se escribieron las comprobaciones antes de ejecutar; la primera ejecución pasó con el modelo existente. No hubo RED funcional, defecto confirmado, cambio de negocio ni RED inventado. Intento inicial satisfactorio; **0/2 correcciones agrupadas** utilizadas. Los ciclos históricos agotados no se ejecutaron ni reiniciaron.

## Interfaz y aislamiento

Invocación: `php tests/cron-mvp-acceptance.php`, sin opciones. Requiere PHP con PDO SQLite. Carga exclusivamente las clases públicas `CronAutomations` y `VacancyReservations` (esta última requiere `ParametroSistema`); sin bootstrap, configuración local, credenciales, base real ni servidor HTTP. Cada escenario usa una nueva SQLite `:memory:` sintética, liberada al terminar el proceso. No crea temporales, archivos de base, cachés, conexiones externas, correo ni llamadas IA.

El reloj del proceso se fija a UTC y las fechas se calculan relativamente al día de ejecución; al finalizar se verifica que el día no haya cambiado. El cron no tiene reloj inyectable: para su promoción se acota la hora real entre antes/después de la llamada. La igualdad exacta del vencimiento se verifica mediante el reloj explícito ya público de `VacancyReservations`, no mediante una sustitución de la dependencia del cron.

## Cobertura nueva sobre comportamiento preservado

- **CU40 (2 controles):** Abierta ayer y hoy pasan a Inconclusa; mañana queda Abierta. Cerrada, Regularizada e Inconclusa quedan intactas. Se comparan todas las tablas y contadores; repetición devuelve cero y conserva el estado completo. No demuestra ejecución a las 23:59 ni instalación del programador.
- **CU38 (19 controles):** umbrales configurados 1, 7, 14 y 365 días; ayer, hoy, límite inclusivo y día siguiente. Ayer pasa a Vencida; hoy/límite a Proxima a Vencer. Pólizas ya no Vigente y fuera de ventana intactas. Mensaje, prioridad, tipo, leído, IDs y contadores esperados exactos. Repetición devuelve cero sin cambios. Una alerta no leída idéntica impide duplicado; una ya leída permite una alerta nueva, conservando el contrato existente. Parámetros 0, 366, -1, bad, 1.5, vacío y fila de parámetros ausente se rechazan con clase/código/mensaje exactos y estado completo intacto.
- **CU41 (6 controles):** transacción obligatoria; vencimiento explícito y legado nulo calculado con horas configuradas; promoción FIFO con desempate por ID aun insertando primero el mayor. Una sola promoción dentro de capacidad reservable; no débito físico ni auditoría propia de este método. Se preservan reserva vigente, Confirmada, oferta ya matriculada y resto de cola. Se verifica token hexadecimal de 32 caracteres y plazo persistido de 72 horas. Repetición cero e igualdad de todas las tablas/contadores. Reserva activa un segundo antes del vencimiento, no activa en igualdad.
- **runAll (10 controles):** resultado exacto, commit, auditoría exacta con actor1 y JSON de los cuatro contadores. La repetición solo agrega la auditoría de ejecución y su contador: no se exige falsamente ausencia de auditoría de cron. Fallos de promoción, auditoría, notificación inválida, vencimiento inválido, horas inválidas, salita ausente y umbral de seguro inválido comprueban excepción exacta, ausencia de salida emitida, transacción cerrada y rollback completo, incluidas jornadas, seguros, alertas, cola, auditorías y `sqlite_sequence`.
- **Calendario (1 control):** mismo día UTC al comienzo/final de la prueba.

Los rechazos del modelo no tienen status HTTP: se comprueban clase, código y mensaje exactos, salida capturada vacía y estado completo igual. Ejemplos exactos: `LogicException`/0/`Se requiere una transacción activa.`, `RuntimeException`/0/`Invalid insurance alert setting.`, `RuntimeException`/0/`System settings missing.`. Fallos SQLite inyectados: `PDOException`/23000/`SQLSTATE[23000]: Integrity constraint violation: 19 fixture promotion failure` y equivalente `fixture audit failure`.

El snapshot recorre las diez tablas sintéticas más `sqlite_sequence`, ordenadas por rowid. No se usa reflexión ni método privado. Las mutaciones se disparan exclusivamente por APIs públicas reales; SQL se limita a preparación, inyección de fallos y observación de efectos en la base sintética, ya que no hay lector público de jornadas/alertas/auditoría en CronAutomations.

## Evidencia observada del escritor

Comandos en primer plano, límite 30 segundos, sin espera externa ni bucles de sondeo:

| Comando | Exit | stdout | stderr | Conteo |
| --- | --- | --- | --- | --- |
| `php tests/cron-mvp-acceptance.php` | 0 | 38 líneas `PASS`; termina `CHECKS: 38` y `FAILURES: 0` | vacío | 38 PASS / 0 FAIL |
| `php -l tests/cron-mvp-acceptance.php` | 0 | `No syntax errors detected in tests/cron-mvp-acceptance.php` | vacío | lint |
| `php -l models/CronAutomations.php` | 0 | `No syntax errors detected in models/CronAutomations.php` | vacío | lint; modelo intacto |
| `git diff --check` | 0 | vacío | vacío | diff tracked sin errores; archivos nuevos aún untracked |

**Preservado:** código de producción y todas las pruebas existentes sin cambios; contratos de repetición, estados excluidos y auditoría por ejecución comprobados en el runner nuevo. No se ejecutaron suites históricas agotadas. **Nuevo:** 38 comprobaciones de aceptación, no 38 funcionalidades implementadas. Diferencial `--preserve-differential` no aplicable ni ejecutado: no cambió ninguna fuente, parser, opción ni helper compartido; no se accedió a historia Git para probar una modificación inexistente.

## Límites

Solo evidencia del escritor en SQLite aislada; faltan verificación independiente, MySQL/concurrencia nativos de cron, scheduler real y aceptación integrada. CU39 permanece sin decisión de política: `runAll` se prueba únicamente con asistencia vacía para evitar atribuir semántica acumulada/consecutiva. CU50/51 no están cubiertos ni se infieren del nombre del helper. No se prueba avance de días de una póliza que ya está Proxima a Vencer ni se redefine su ciclo de vida. Sin instalación de scheduler, aplicación de migraciones, modificación del maestro/tracker ni operaciones Git mutantes. El padre conserva integración, revisión y entrega.
