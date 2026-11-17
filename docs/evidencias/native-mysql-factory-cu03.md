# Diagnóstico acotado NativeMysqlFactory / CU-03

Resultado actualizado: **factory con prueba nativa GREEN y limpieza comprobada en la única ejecución posterior autorizada; no acredita CU-03 ni cierre S1-S5**. Se preservó la adaptación CU-03 preexistente. Sin base real, configuración privada, SMTP, migraciones, procesos background ni comandos de terminación por PID externo.

## Comandos observados (foreground, timeout externo 30 s)

1. `php -d max_execution_time=30 tests/seed-native-guards.php`: exit 0; stdout `PASS 25 checks`; stderr vacío.
2. `php -d max_execution_time=30 tests/native-mysql-factory-identity.php`: exit 1; callback no ejecutada. stdout:

```text
OWNED_ROOT_CREATED yes
PROCESS_IDENTITY running=1 handle_pid=30824 expected_pid=30824 root_safe=1 owner_matches=1 pid_safe=1 pid_valid=1 file_pid=6176
PROCESS_IDENTITY running=1 handle_pid=30824 expected_pid=30824 root_safe=1 owner_matches=1 pid_safe=1 pid_valid=1 file_pid=6176
SHUTDOWN_SQL unavailable
OWNED_PROCESS_STOPPED yes
LOG init.stdout captured_redacted
LOG init.stderr captured_redacted
LOG server.stdout captured_redacted
LOG server.stderr captured_redacted
LOG server.log captured_redacted
```

A continuación PHP emitió warnings (el transporte del runner combina canales): `unlink ... Resource temporarily unavailable` para `data/#ib_16384_0.dblwr`, `#ib_16384_1.dblwr`, `#innodb_redo/#ib_redo6`, `#innodb_temp/temp_1.ibt` hasta `temp_10.ibt`, `ibdata1`, `ibtmp1`, `mysql.ibd`, `undo_001`, `undo_002`; `rmdir ... Directory not empty` para `#innodb_redo`, `#innodb_temp` y raíz; `rmdir ... Resource temporarily unavailable` para `data`. Todos bajo la raíz nueva `storage/seed-native-54b17e2cb6d5962e513995f3/`, línea 92 antes de la corrección. Final stdout `OWNED_CLEANUP yes`; escritura explícita stderr `FAIL native_factory_identity native_process_identity callback=0`. No se leyeron logs crudos ni datos. La separación exacta de los warnings entre stdout/stderr no es observable en el resultado combinado.

3. Tras corrección conservadora: `php -d max_execution_time=30 tests/seed-native-guards.php`: exit 0; stdout `PASS 25 checks`; stderr vacío.
4. `git diff --check; git diff --stat; git status --short`: exit 0; sin errores de whitespace; stat y status muestran los cambios propios y los cambios preexistentes preservados. No apareció caché/scratch de herramientas nuevo.

## Causa observada frente a inferencia

Observado: handle vivo y PID retenido coinciden (30824); archivo PID válido pero distinto (6176); raíz/owner válidos. **No** se reprodujo archivo vacío/parcial. No se permite esperar para aceptar otro PID, ni aceptar identidad por puerto solamente. La prueba pública reproduce el fallo antes de callback: RED real de arranque, no RED de CU-03.

Inferencia no probada: mysqld podría estar actuando como launcher de otro proceso. No se investigó árbol de procesos ni se mató 6176. La parada de 30824 no demuestra parada de 6176. Tampoco se puede afirmar que los archivos bloqueados pertenezcan exclusivamente a ese otro proceso.

## Cambios y límites

- Instrumentación emite solamente booleanos y metadatos PID, nunca token, SQL, datos, mensajes crudos ni logs.
- Una corrección conservadora tras RED: identidad de proceso fallida invalida prueba de parada y evita limpieza; no se afirma `OWNED_PROCESS_STOPPED yes` por terminar solo el launcher. Limpieza conserva owner hasta remover los demás archivos, verifica cada remoción y no anuncia éxito ante fallo. Se refuerza owner contra symlinks. No se debilita igualdad exacta PID/handle, token, datadir ni límites de ruta.
- La prueba pública usa exclusivamente `run`/`connection`, consulta constante y callback; no crea scratch propio ni simula identidad internamente.
- No hubo segunda ejecución nativa: la causa observada hace probable crear otro servidor sin handle exacto y otro residuo; no es seguro generar otra instancia solo para verificar la protección. No hay GREEN de arranque ni prueba runtime de la nueva rama de limpieza. Los 25 checks estructurales preservados no sustituyen esa prueba.
- No se cambió el contrato CLI/environment/command/identity compartido. Guardas públicas antes/después: ambos exit 0, stdout idéntico, stderr vacío. Sin diferencial runtime de consumidores de `run`: requieren instancia nativa y quedarían sujetos al mismo riesgo; limitación explícita, no equivalencia demostrada.

## Continuación autorizada: inspección estática y PID solamente

No se consumió la corrección de fuente adicional: la condición autorizada (demostrar string/cmd wrapper) **no se cumple**. `git diff -- lib/Seed/NativeMysqlFactory.php` muestra que `command()` y `spawn()` no cambiaron respecto al original: `command(string $root,array $extra):array` devuelve `[self::BINARY,'--no-defaults','--basedir='.dirname(dirname(self::BINARY)),'--datadir='.$root.'/data','--tmpdir='.$root.'/tmp',...$extra]`; `spawn()` pasa directamente ese array a `proc_open(...,['bypass_shell'=>true])` (actual línea 51). No existe conversión a string ni concatenación shell. Original y actual preservan exactamente elementos/orden de argv; no hay una construcción nueva que comparar. Los únicos flags init son `--initialize-insecure`; el servidor añade `--bind-address=127.0.0.1`, puerto generado, `--mysqlx=OFF`, server-id generado, pid-file y log-error propios (líneas 65/68). No aparecen `--daemonize`, `--install` ni flags de servicio en esas invocaciones.

Comparación conceptual, no prueba del entorno: un comando string en Windows puede pasar por cmd si no se omite shell; argv permite lanzamiento directo y aquí además se especifica bypass_shell. Esa diferencia no explica este candidato porque **ya utiliza argv/bypass_shell**. No se consultó documentación oficial PHP por web: no hay herramienta pública web declarada disponible; no se atribuye una consulta inexistente. La conclusión sobre el código original se apoya en lectura local y diff, no en una hipótesis de shell.

Comandos de esta continuación (todos foreground <=30 s):

- `git status --short; git diff -- lib/Seed/NativeMysqlFactory.php`: exit 0; stdout status preexistente y diff de diagnóstico/limpieza; sin cambios en command/spawn; stderr vacío.
- `powershell.exe -NoProfile -NonInteractive -Command '$ErrorActionPreference="Stop"; foreach ($target in @(6176,30824)) { $p=Get-CimInstance Win32_Process -Filter ("ProcessId="+$target) -Property ProcessId,ParentProcessId,Name; if ($null -eq $p) { Write-Output ("PID "+$target+" exists=0") } else { Write-Output ("PID "+$p.ProcessId+" exists=1 name="+$p.Name+" parent_pid="+$p.ParentProcessId) } }'`: exit 0; stdout exacto:

```text
PID 6176 exists=1 name=mysqld.exe parent_pid=30824
PID 30824 exists=0
```

Stderr vacío. Solo se solicitaron PID, PID padre y nombre. Observado ahora: existe mysqld con PID 6176 y padre registrado 30824; el PID 30824 ya no existe. No se consultaron CommandLine, datos, logs, owner ni conexiones. PID reutilizado sigue siendo posibilidad general; no se demuestra identidad completa mediante esta metadata.

- `php -d max_execution_time=30 tests/seed-native-guards.php`: exit 0; stdout `PASS 25 checks`; stderr vacío. No nuevos tests conductuales: no hay corrección autorizable por la hipótesis propuesta, y no se inventa RED/GREEN.

Prueba nativa **no disponible en las condiciones autorizadas**: hay mysqld superviviente y no se probó retención segura del handle exacto. No se arrancó factory/probe, no se repitió identity, no se mató proceso ni se limpió residuo. Se detiene para decisión: cerrar diagnóstico parcial sin más ejecución, o tramitar una autorización nueva para investigar exclusivamente el contrato público de supervisión Windows de mysqld 8.4.3 antes de cualquier arranque (sin ampliar automáticamente presupuesto ni permisos). No se propone un cambio argv ficticio para satisfacer tests.

## Corrección final autorizada: monitor Windows deshabilitado

El padre aportó la causa canónica y autorizó expresamente una instancia nueva a pesar del proceso previo, sin tocar ese proceso ni sus residuos:

- Manual oficial MySQL 8.4: https://dev.mysql.com/doc/refman/8.4/en/restart.html — monitor/servidor Windows; `--no-monitor` suprime el fork y la capacidad RESTART.
- Fuente exacta 8.4.3: https://raw.githubusercontent.com/mysql/mysql-server/mysql-8.4.3/sql/restart_monitor_win.cc — opción temprana `no-monitor`.

Estas referencias fueron proporcionadas por el padre; no se afirma haberlas descargado mediante una herramienta web. La metadata observada (6176 con padre 30824) es compatible con esa explicación; la prueba nueva aporta confirmación funcional del remedio, no una inspección histórica adicional.

**Una corrección lógica adicional aplicada; presupuesto restante 0.** `serverCommand()` reutiliza `command()` y añade exclusivamente `--no-monitor` antes de los argumentos extra cuando la familia OS es Windows. `spawn()` utiliza esa construcción solo para etiqueta `server`; inicialización conserva argv original. No hay string shell, sustitución de PID por el hijo ni cambios de configuración global. Se conservan no-defaults, rutas/puerto generados, token, handle exacto, SQL identity y límites symlink. En otras familias OS, el array es exactamente el original. Las aserciones públicas comparan arrays completos con argumentos sintéticos; ninguna usa secretos. Solo el servidor disposable pierde RESTART, capacidad que el factory no necesita.

### Evidencia test-first y ejecución única

1. Antes de implementar `serverCommand()`, `php -d max_execution_time=30 tests/seed-native-guards.php`: exit 1; stdout vacío; stderr `FAIL native_guards after 14 checks`. RED por API de construcción aún inexistente; guardas previas ejecutadas hasta ese punto.
2. Tras implementar la corrección, `php -d max_execution_time=30 tests/seed-native-guards.php`: exit 0; stdout `PASS 28 checks`; stderr vacío. Conserva los 25 checks anteriores y añade tres: argv Windows completo con flag, argv Linux idéntico al original y valor OS por defecto equivalente al explícito.
3. Una única ejecución `php -d max_execution_time=30 tests/native-mysql-factory-identity.php`, foreground con timeout externo 30 s: exit 0; stderr vacío; stdout completo:

```text
OWNED_ROOT_CREATED yes
OWNED_IDENTITY yes
CALLBACK_IDENTITY yes
OWNED_PROCESS_STOPPED yes
LOG init.stdout captured_redacted
LOG init.stderr captured_redacted
LOG server.stdout captured_redacted
LOG server.stderr captured_redacted
LOG server.log captured_redacted
OWNED_CLEANUP yes
PASS native_factory_identity
```

No hubo warnings, timeout, retry ni background. La callback consultó `SELECT 1` mediante `connection()`, que verificó proceso/owner/PID y la identidad SQL antes de devolver conexión. `OWNED_CLEANUP yes` solo se emite después de comprobar remoción de cada archivo y de la raíz; a diferencia del fallo inicial, no depende de ignorar errores de unlink/rmdir. No se revela la raíz/token ni se leen logs crudos. No se ejecutó CU-03 ni otros consumidores nativos: requieren prueba fresca separada del padre. La comprobación preserva los contratos CLI existentes con sus 25 guardas; no se afirma diferencial runtime de consumidores no ejecutados.

Los residuos y el proceso superviviente anteriores quedaron intactos; la nueva ejecución limpió solo su propia raíz. No se verificó de nuevo el estado del proceso anterior. Adaptación CU-03 preexistente preservada. El padre conserva revisión y toda acción Git terminal.

## Residuos y continuación propuesta (historia anterior; nueva corrección agotó el presupuesto)

- Histórico `storage/seed-native-a7a4755c6154e0fb1fa678e6/`: intacto; no owner/owned.pid según contexto del padre.
- Nuevo de este diagnóstico `storage/seed-native-54b17e2cb6d5962e513995f3/`: limpieza original falló y eliminó owner antes de fallar; no se volvió a tocar. Posible proceso 6176 aún vivo, no verificado; no hay autoridad para matarlo por PID ni borrar residuos sin ownership.
- Continuación ofrecible: writer dedicado, solo factory/prueba/evidencia/plan, máximo una corrección adicional dentro del presupuesto original de dos, con diagnóstico del contrato de lanzamiento Windows que no arranque otro servidor hasta demostrar retención del handle exacto; prueba nativa foreground <=30 s solo después de esa demostración. Padre decide si puede autorizar una superficie/contrato seguro. La propuesta no autoriza ejecución ni limpieza histórica. CU-03 requiere luego prueba fresca separada.

## Verificación independiente posterior — mwktups9-79-m2nz

Evidencia comunicada por el padre, no ejecutada nuevamente en esta actualización documental:

- Guardas: exit 0; stdout `PASS 28 checks`; stderr vacío.
- Prueba nativa: exit 0; stderr vacío; stdout confirma `OWNED_ROOT_CREATED yes`, `OWNED_IDENTITY yes`, `CALLBACK_IDENTITY yes`, `OWNED_PROCESS_STOPPED yes`, `OWNED_CLEANUP yes` y `PASS native_factory_identity`.

La verificación corresponde al working tree actual, **sin vinculación inmutable a commit/candidato**. Los residuos existentes permanecieron intactos. No acredita CU-03 ni cierre S1-S5; no se ejecutaron pruebas en esta actualización. Presupuesto de correcciones de fuente: **0**; la propuesta histórica anterior no lo reabre. Solo se añade esta evidencia al documento, sin cambios de fuentes, pruebas o plan y sin stage/commit.
