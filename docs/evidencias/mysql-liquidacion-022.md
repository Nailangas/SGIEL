# T21 — evidencia acotada de aceptación MySQL 022

## Estado y autoría

S36–S39: harness nuevo, sin cambios productivos, de esquema ni migración. Autor: escritor delegado. **Aceptación nativa acotada observada por el padre, job5: exit0, aproximadamente8s, CHECKS79/FAILURES0**, con lectura paterna del log completo. Revisión independiente `mwirsna8-10-b3oe`: tracker completo, fuentes y log revisados; estructural13 PASS, dos lints y diff check exit0, sin nuevo servidor. Estos resultados fueron comunicados por el padre, no reejecutados por el escritor documental. No certifica despliegue, DB real, CU/BM completos ni MVP.

Intento inicial del harness: estructural 13 PASS, 0 fallos, exit0, sin stderr. Cero correcciones agrupadas consumidas (0/1); las adiciones de cobertura se hicieron durante la preparación inicial, antes de cualquier ejecución nativa. Presupuestos históricos intactos. Excepción TDD: aceptación del producto existente, no cambio de comportamiento de negocio; sin RED artificial. No se ejecutaron suites históricas.

## Comandos

Seguro, también comportamiento predeterminado sin argumentos:

```text
php tests/mysql-liquidation-native.php --structural-only
php -l tests/mysql-liquidation-native.php
php -l tests/fixtures/mysql-liquidation-native-worker.php
git diff --check
```

Invocación exacta ejecutada por el padre mediante BACKGROUND supervisado, job5, tras inspección (referencia de evidencia, no instrucción de repetición):

```text
php tests/mysql-liquidation-native.php --native --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
```

El padre leyó el log completo de esa ejecución; stdout/stderr y exit pertenecen a su evidencia, no a una ejecución del escritor. Ante timeout, identidad fallida, dependencia fuera de alcance o defecto productivo: STOP, sin retry automático. No se lanza nativo ni se repiten pruebas en este seguimiento documental.

## Frontera de seguridad y manifest

Únicos archivos públicos leídos por el runner, regulares y no symlinks, con SHA256 emitido:

- `tests/mysql-liquidation-native.php`
- `tests/fixtures/mysql-liquidation-native-worker.php`
- `models/WeeklyLiquidation.php` (standalone, sin dependencias transitivas)
- `database/schema.sql`
- `database/migrations/022_liquidacion_jornadas.sql`

No copia del árbol ni carga de bootstrap/autoload/configuración. El modo estructural retorna antes de leer variables ambientales, crear temporales, iniciar procesos o conectar DB. Comprueba manifest, bytes terminales022, preparación equivalente sin022, argv no-defaults primero, tmpdir propio, allowlist y aceptación/rechazo de identidad datadir/puerto/versión exacta. Por sí solo no prueba startup, transportes de workers ni SQL; la evidencia nativa separada de job5 se atribuye debajo.

El modo nativo ejecuta exclusivamente el binario autorizado por argv (`bypass_shell`), `--no-defaults`, basedir explícito, datadir/tmpdir/logs/PID bajo raíz OS aleatoria propia, loopback no3306, mysqlx OFF. Entorno de servidor y workers: solo SystemRoot/WINDIR. No lee instalación externa (salvo ejecución del binario), privados, credenciales reales, configuración local, backups, `.env`, NUL ni scratch ajeno. Usuario root sin contraseña exclusivamente de inicialización insegura propia. Identidad guardada antes de DDL/DML, también por cada worker; no fallback ambiental. Procesos directos propios únicamente, nunca búsqueda/matanza de PID ajeno.

## Cobertura de las fases nativas

Las fases siguientes pasaron en job5 según el log completo leído por el padre; la descripción del harness no sustituye esa procedencia. El servidor propio fue MySQL8.4.3, puerto53984. Los errores de rechazo esperados no son fallos de la suite.

1. Inicialización: stdout/stderr/exit; startup e identidad exacta datadir, puerto y versión8.4.3 antes de SQL mutante. Logs propios completos antes de retirar el temporal, incluso al fallar startup.
2. Schema completo en `liq_rebuild`; schema completo equivalente en `liq_022` quitando únicamente el bloque022 terminal idéntico, luego aplicación de **bytes originales completos** de022 en esa segunda DB. Sin reescritura de migración ni DROP de objetos ajenos. Dos FK/dos triggers022 y FK checks restaurados. Warnings SQL registrados.
3. `WeeklyLiquidation::emit/receipt/preview` reales: pertenencia/snapshots completos, Cerrada/Regularizada, agregados y tarifa congelados ante cambios de origen, exclusión de liquidadas y rechazo exacto sin horas.
4. Restricciones reales: ambos FK1452 con nombre de constraint, PK1062, unicidad global de jornada1062 entre dos liquidaciones distintas, enum1265, NOT NULL1048; UPDATE/DELETE1644 con mensaje íntegro de inmutabilidad. Cada rechazo compara todas las columnas de voluntarios, jornadas, liquidaciones, snapshots y auditoría. Para errores nativos variables (DB/valor/clave), imprime errorInfo completo y verifica código más fragmento estable; SIGNAL exige texto exacto.
5. Inconclusa: rechazo público exacto y trigger productivo1644 exacto. Fallos inyectados mediante triggers propios antes de snapshot/auditoría: rollback público con comparación íntegra de filas y transacción cerrada.
6. Dos procesos PHP reales, conexiones distintas identificadas, barrera READY/GO. Padre retiene bloqueo real de voluntario3; observa ambas conexiones concretas en `performance_schema.data_lock_waits` antes de liberarlo. Una emisión pública y un rechazo DomainException exacto; fuentes/filas anteriores intactas, snapshots completos4/5, agregados43.75 y auditoría exacta única vinculada al ganador. No simulación ni sleep como evidencia de carrera. Acceso performance_schema es requisito: si no permite observación, falla, no declara éxito por conteos.
7. Shutdown solo tras identidad válida o terminación del handle directo propio; estado/PID/exit y logs, retirada solo del árbol nuevo propio. Si el proceso sigue vivo o se detecta escape/symlink se conserva el residual y se falla. Trabajadores se retiran también ante fallo de barrera; stdout/stderr/exit se imprimen. Etiquetas PHASE/TIME y CHECKS/FAILURES distinguen fases alcanzadas; ninguna fase posterior a un fallo se presume ejecutada.

InnoDB puede consumir reservas AUTO_INCREMENT aun con rollback; se comparan filas completas, no se promete contador sin huecos. Las tablas sintéticas nacen exclusivamente en este servidor. Los temporales históricos y cambios ajenos observados permanecen intactos; no se crearon temporales durante el modo estructural.

## Resultados observados y procedencia

- Escritor, preparación: `php tests/mysql-liquidation-native.php --structural-only`, inicial y final exit0, CHECKS13/FAILURES0, sin stderr; sin proceso/DB/scratch. Ambos PHP nuevos lint exit0 y `git diff --check` exit0.
- Padre, job5: invocación nativa exacta indicada arriba, exit0/~8s, CHECKS79/FAILURES0. Schema completo con022 y aplicación de bytes reales022 separada en schema completo equivalente pre022; dos FK/dos triggers/FK checks comprobados.
- Padre, job5: restricciones1062/1265/1048/1452/1644, códigos y mensajes según el contrato de aserción descrito en la fase4, sin cambios en filas tras rechazo. Emisión/recibo públicos, tarifa congelada y snapshots; rollback por fallos inyectados de snapshot/auditoría con comparación íntegra de filas.
- Padre, job5: dos workers reales, conexiones8/9 ambas observadas bloqueadas antes de liberar la barrera; una emisión y un rechazo de dominio exacto. Estado, pertenencia, agregados y auditoría exacta referida al ganador comprobados. Stderr de workers vacío.
- Padre, job5: shutdown exit0 y temporal propio retirado; no residual de esta ejecución comunicado.
- Independiente `mwirsna8-10-b3oe`: tracker completo, fuentes y log completo revisados; `php tests/mysql-liquidation-native.php --structural-only`13 PASS, ambos lints y diff check exit0. No inició otro servidor ni repitió nativo. No confundir revisión independiente con autoría de la ejecución MySQL del padre.

## Calificaciones y límites

El log contiene **muchos `SQL_WARNINGS` de Level `Error`, código1295, `This command is not supported in prepared statement protocol yet`**. No hay fallback demostrado ni atribución de esos avisos a cada sentencia concreta; no se infiere mecanismo o causa. Esta calificación no invalida la evidencia resultante de objetos, comportamiento y restricciones comprobados, pero impide afirmar ejecución libre de warnings o soporte de protocolo por sentencia.

El servidor también registró avisos no fatales de `component_reference_cache.dll`126, ICU ausente y CA autofirmada. El stderr vacío corresponde a los workers, no al servidor ni a toda la ejecución global. Se conservan los errores esperados de restricciones como evidencia de rechazo, no se ocultan como salida limpia.

Cero correcciones agrupadas consumidas,0/1; presupuestos históricos sin cambios. Este seguimiento modifica solo esta evidencia: no harness, producto, esquema, migraciones, reruns ni Git write. No se propone ni exige implementación adicional. No acredita DB real, login/index, navegador/visual, despliegue, cierre global CU/BM ni MVP; AUTO_INCREMENT y demás límites descritos arriba permanecen vigentes.
