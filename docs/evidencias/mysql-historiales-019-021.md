# Historiales MySQL 019–021 y archivo SQL único

## Estado de esta entrega (T3native, S14/S21)

**Estado vigente: verified_scoped_native.** Padre job-7 exit0,68 PASS/FAILURES0,
aproximadamente6s; log completo leído por el padre. Rebuild completo con021 y sus
dos triggers, comprobaciones de FK/orden y aplicación de bytes019/020/021 sin
reescritura PASS. Subconjunto de JSON/FK/unicidad/checks/inmutabilidad PASS, sin
cobertura exhaustiva de todos los FK individuales019.

Concurrencia real observada: InsurancePolicy público, dos transacciones distintas
bloqueadas, un update y un rechazo obsoleto exacto con una versión/auditoría;
AssignmentHistory público, dos transacciones distintas bloqueadas con versiones
consecutivas/snapshots encadenados y restauración de fila inicial. El llamador del
helper es sintético: no acredita concurrencia nativa de los cinco propietarios.
Rollback de filas/historia/auditoría ante fallo de auditoría PASS en ambos recorridos;
AUTO_INCREMENT InnoDB admite huecos, no se promete ausencia de reservas consumidas.

Shutdown propio exit0 y temporal retirado; ninguna DB real tocada. El servidor
emitió warnings no fatales component_reference_cache.dll126, ICU y CA autofirmada;
no se afirma stderr global vacío. Escritor mwigh7kj-27-ddxw:1/2 del presupuesto
actual usado, sin reiniciar los presupuestos anteriores agotados.

Independiente mwigklmc-28-5nu7: ocho archivos públicos aislados/79320 bytes,
SHA PASS; structural-only10 PASS exit0/stderr vacío. Revisión de código/log de
alcance estructural, **no reejecución nativa independiente**. Item5 independiente
satisfecho en ese alcance junto con ejecución del padre; assess no disponible por
declaración untracked, sin linaje ni aprobación inferida. Custodia actual obtuvo
13 PASS independiente conforme (mwigh79a-26-lvmk), bloqueo de preservación resuelto.

Schema021 presente y reconstruible no certifica estado aplicado de DB real,
inventario completo, import de dump real/restauración de datos, login/index/browser,
integración global ni cierre del MVP. No dump creado. Las secciones siguientes
conservan preparación/fallos/planes anteriores como **historia**, no como bloqueos
actuales ni permisos para repetir ejecuciones. Seguimiento: [consolidación canónica](../../odd/tasks/functional-completion.md).

Se añadió a `database/schema.sql` exclusivamente el bloque completo y exacto de
`database/migrations/021_asignacion_custodia_versiones.sql`, después de sus padres.
Los demás bytes y cambios anteriores del esquema se conservan. No se modificaron
modelos ni migraciones preparadas. Esto sincroniza la definición estructural021;
**no prueba que la base real tenga aplicadas021 ni las demás migraciones**.

Prueba estructural observada:

- Antes del agregado: `php tests/mysql-history-native.php --structural-only`, exit1,
  `CHECKS: 0`, `FAILURES: 1`, stderr
  `RuntimeException: schema contains exact complete prepared021 bytes`.
- Después: mismo comando, exit0, dos PASS, `CHECKS: 2`, `FAILURES: 0`, stderr vacío.

El padre ejecutó el comando nativo exacto mediante background job-2: primer
intento real exit1 tras aproximadamente1s. Evidencia comunicada, no reejecutada por
el escritor: dos PASS estructurales, temporal propio fresco, `TIME initialize
0.055s`, `INIT_STDERR mysqld: Can't get stat of '' (OS errno 2 - No such file or
directory)`, `RuntimeException: mysqld initialize exit0`, `CHECKS: 2`, `FAILURES: 1`
y `CLEANUP owned temp removed`. No llegó a iniciar servidor ni ejecutar DDL; no
se tocó base productiva. El mensaje initialize exit0 era el nombre de la aserción
fallida, no el código observado del subproceso (el harness anterior no lo imprimía).

Diagnóstico de fuente: la construcción anterior pasaba datadir mixto Windows,
omitía basedir y heredaba cwd (`null`) bajo entorno hijo vacío. El error nativo
indica resolución de ruta vacía en preparación, no un defecto de DDL. El log por
sí solo no distingue exactamente qué ruta interna resolvió MySQL como vacía; no
se afirma una causa interna demostrada. Corrección acotada: constructor común de
argv para initialize/startup, rutas normalizadas con slash, `--no-defaults` primero,
`--basedir` explícito derivado del binario público, datadir propio, cwd explícito
en la instalación pública y `bypass_shell=true`; array sin quoting manual ni
argumentos vacíos. No lectura de configuración original ni entorno privado.

Después del ajuste, `php tests/mysql-history-native.php --structural-only`: exit0,
cuatro PASS, `CHECKS: 4`, `FAILURES: 0`, stderr vacío; incluye contratos exactos de
argv initialize/startup con espacios en rutas Windows. Es regresión estructural,
**no prueba de que initialize ya funcione**. RED funcional disponible: fallo real
comunicado del padre; no se fabricó otro. No se inició una nueva ejecución larga
desde el escritor porque no dispone de background. Correcciones agrupadas ahora
**2/2 AGOTADAS**, sin autorización de más ajustes tras otro fallo; presupuestos
históricos intactos. La ejecución corregida y el resto de prueba nativa siguen
pendientes y no se presentan aserciones del harness como resultados nativos.

## Diagnóstico adicional autorizado — tmpdir del entorno vacío

El padre comunica job-3 exit1, initialize0.046s, mismo error de ruta vacía,
cuatro comprobaciones estructurales PASS, sin servidor/SQL y con temporal propio
retirado. Por tanto el ajuste basedir/cwd anterior NO resolvió el fallo.
Los2/2 anteriores permanecen agotados; el humano aceptó una corrección adicional
y una ejecución completa por el padre, sin reiniciar esos presupuestos.

Diagnósticos públicos observados en esta continuación, sin initialize/startup:

1. `"C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe" --no-defaults
   --verbose --help`: exit0, ayuda de opciones; muestra basedir público y tmpdir
   resuelto por el proceso exterior. Sin conexión ni servidor. La salida extensa
   fue truncada por la herramienta y quedó en su log temporal automático; no se
   leyó configuración ni data original.
2. PHP `proc_open` por array del mismo binario con argumentos
   `[--no-defaults, --verbose, --help]`, cwd de instalación pública, entorno `[]`
   y `bypass_shell=true`: exit1; stderr `mysqld: Can't get stat of '' (OS errno 2 -
   No such file or directory)` seguido de `MY-010119 Aborting`. Stdout filtrado:
   versión8.4.3, basedir público, datadir predeterminado (solo texto de ayuda),
   **tmpdir (No default value)**.
3. Mismo diagnóstico PHP, añadiendo únicamente
   `--tmpdir=C:/laragon/bin/mysql/mysql-8.4.3-winx64`: exit0, stderr vacío,
   versión8.4.3 y tmpdir explícito en stdout. Ese directorio público se usó solo
   para validación de ayuda; no inicialización ni escritura de datos.

Esto identifica concretamente la resolución de tmpdir bajo entorno hijo vacío,
no un problema de quoting ni un defecto DDL: la ayuda reproduce el mismo error y
lo elimina con esa única opción. No se inspeccionaron variables de entorno ni
se heredaron secretos. La corrección común initialize/startup añade
`--tmpdir=<raíz del temporal propio>` (padre del datadir nuevo), conservando entorno
vacío, no-defaults primero, cwd/basedir explícitos y argv array sin shell.
Los contratos estructurales ahora exigen esa opción también en ambas rutas.
No se cambian modelos, migraciones, worker ni schema021.

Verificación local posterior: `php tests/mysql-history-native.php --structural-only`
exit0, cuatro PASS, CHECKS:4/FAILURES:0, stderr vacío; lint de ambos PHP exit0,
sin errores; `git diff --check` exit0, stdout/stderr vacíos. Son comprobaciones
estructurales/sintácticas, no ejecución de initialize.

**Adicional consumida1/1**, anteriores2/2 intactas. No initialize ni ejecución
completa desde el escritor. Falta la única ejecución completa reservada al padre;
si falla, detener e informar sin otra corrección automática. Las pruebas nativas,
concurrencia y limpieza de servidor todavía no están acreditadas.

## Captura de startup autorizada — causa pendiente

El padre comunica job-4 exit1: initialize exit0 en2.730s; proceso propio PID18588,
puerto54571; salida durante startup-identity tras2.068s, CHECKS:5/FAILURES:1;
temporal propio retirado, sin SQL. Es evidencia de que initialize superó el fallo
de tmpdir, **no de que startup ni la prueba nativa hayan pasado**. La causa de la
salida permanece desconocida: el harness anterior borraba los logs sin emitirlos.

Nuevo permiso humano acotado: una corrección agrupada de captura y una ejecución
completa del padre. Implementada solo captura, sin cambio especulativo de flags:

- Lee únicamente `server.stdout`, `server.stderr` y `server.log` de la raíz fresca
  de esta invocación; nunca escanea datos ni temporales anteriores. Rechaza enlaces
  simbólicos y rutas cuyo padre canónico no es esa raíz.
- Emite contenido con marcadores `OWNED_SERVER_DIAGNOSTICS_BEGIN/END`, etiquetas
  por archivo y conteo de bytes, después del teardown del proceso y antes de
  eliminar el temporal. Emite también en fallos de inicialización y en éxito.
  Archivos ausentes/rechazados/no legibles tienen etiquetas explícitas. Límite de
  captura1MiB por archivo, truncamiento señalado, nunca presentado como log completo.
- El fallo de startup informa exitcode observado; el teardown emite
  `OWNED_SERVER_FINAL_STATUS` con PID/running/exitcode. Un exitcode -1 puede indicar
  que PHP ya lo consumió en una consulta anterior; no se presenta como exit real.
- No cambian argv, flags, entorno vacío, tmpdir propio, identidad previa al DDL,
  puerto no3306, bind local, mysqlxOFF ni autoridad de limpieza del proceso propio.

`php tests/mysql-history-native.php --structural-only`: exit0, cinco PASS,
CHECKS:5/FAILURES:0, stderr vacío. El control nuevo verifica salida exacta de logs
faltantes usando una ruta sintética ausente, sin crear scratch ni leer rutas
ambientales; no prueba todavía el contenido de logs reales o el orden runtime.
No se ejecutaron diagnósticos MySQL adicionales, initialize ni startup.

Permiso de captura **consumido1/1**; anteriores2/2 y adicional tmpdir1/1 permanecen
agotados. La única ejecución completa siguiente corresponde al padre background.
Su objetivo puede ser exclusivamente obtener la causa: no se promete cierre ni
se autoriza corregir después de otro fallo. Modelos, migraciones y schema congelados.

## Allowlist Windows autorizada — hipótesis de sockets pendiente

El padre comunica job-5: captura muestra inicialización InnoDB seguida de fallo
IPv4 socket errno10106, MY-010250/MY-010255. Es evidencia comunicada; no se ejecutó
otro startup desde el escritor. La ausencia de variables Windows es una
**hipótesis no demostrada** para ese fallo, no diagnóstico confirmado de Winsock.
No se realiza reset de red, cambio de configuración Windows ni elevación.

Última aceptación humana autoriza solo una corrección agrupada y una ejecución
completa del padre. Se agrega `serverEnvironment`: lee por nombre únicamente
SystemRoot y WINDIR, exige valores no vacíos con ruta absoluta Windows sin NUL y
directorios existentes antes de crear temporal/inicializar. No enumera ni imprime
el entorno o sus valores. No hereda PATH, TEMP/TMP ni otras claves; no usa fallback
al entorno completo. Solo initialize y startup de mysqld reciben este array;
los workers PHP mantienen su entorno anterior vacío. Argv/no-defaults, tmpdir
propio, datadir fresco, identidad previa a DDL, bind local/no3306/mysqlxOFF,
captura de logs y limpieza propia permanecen intactos.

Regresión sintética sin leer entorno real: el lector espía y el array resultante
contienen exactamente SystemRoot/WINDIR; entrada vacía falla cerrada con mensaje
exacto. `php tests/mysql-history-native.php --structural-only`: exit0, siete PASS,
CHECKS:7/FAILURES:0, stderr vacío. No constituye prueba de que sockets funcionen.
La primera solicitud de edición fue rechazada por coincidencia no única y no
modificó archivos; la edición corregida aplicó este mismo grupo, sin ensayo nativo.

**Nueva corrección consumida1/1**; históricos2/2, tmpdir1/1 y captura1/1 intactos
agotados. Una ejecución completa queda reservada al padre background; ante fallo,
STOP e informe, sin retry ni nueva corrección automática. Modelos/schema/migraciones
sin cambios. No se inspeccionó entorno general ni se inició MySQL aquí.

## Continuación de workers — primer grupo de dos

Lectura autorizada de job-6.log: CHECKS:48/FAILURES:1, initialize4.274s,
startup-identity1.033s, reconstrucción completa0.710s, migraciones reales0.101s;
falló readiness de insurance tras0.065s. Cierre normal del servidor exit0 y temporal
retirado. Esta evidencia acredita los checks anteriores alcanzados, no concurrencia
ni rollback posteriores. El stderr propio del servidor contiene diagnóstico de
component_reference_cache y el log advertencia ICU; se conservan como evidencia,
no se corrigen dependencias ni se ocultan. No prueban causa del fallo del worker.

Defectos de preparación observables en fuentes: worker comparaba realpath con
__FILE__ sin canonizar ambos lados en Windows; lector exigía LF excluyendo CRLF;
procesos PHP de conexión conservaban entorno vacío pese a la necesidad Windows
ya observada en mysqld. El log anterior no capturó stderr del worker: no permite
atribuir con certeza cuál produjo el primer fallo. Se corrige coherentemente el
transporte Windows: comparación canónica simétrica, frames exactos LF/CRLF,
argv por array con bypass_shell/cwd explícitos y la misma allowlist exclusiva
SystemRoot/WINDIR para workers. No se acepta otro mensaje como READY ni se elimina
la conexión/identidad antes del READY normal.

En fallo se emite el frame observado, stdout/stderr y exit de cada hijo propio
antes de abandonar pair y del teardown del servidor; si hay que terminar un hijo,
se señala y no se presenta ese código como salida voluntaria. Se mantienen dos
procesos reales, espera observable de dos transacciones, conflicto obsoleto y
checks de rollback sin skips ni mocks. Modelos/schema/migraciones congelados.

Prueba estructural añade modo explícito --transport-probe del worker real: carga
las mismas dependencias y emite READY sin conectar a DB; no es prueba de readiness
MySQL ni concurrencia. `php tests/mysql-history-native.php --structural-only`:
exit0, diez PASS, CHECKS:10/FAILURES:0, stderr vacío, incluido lanzamiento real del
worker con sus dependencias/entorno. Sin initialize/startup/SQL en esta continuación.

Nuevo presupuesto acotado: **1/2 grupos consumido**, queda uno únicamente ante
fallo efectivo de la ejecución completa del padre y dentro de la superficie.
Presupuestos anteriores siguen agotados. Un único run completo siguiente,
background del padre; no afirmación de GREEN concurrente por el probe de transporte.

## Invocación histórica ejecutada por el padre — no repetir sin autorización

Ejecutar con herramienta background que conserve stdout, stderr y exit hasta su
terminación; no lanzar aquí ni contra un servidor ambiental:

```text
php tests/mysql-history-native.php --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
```

Dependencias públicas explícitas: los dos PHP nuevos, `models/InsurancePolicy.php`,
`models/AssignmentHistory.php`, `database/schema.sql` y los archivos reales019,
020 y021 de `database/migrations/`. PHP CLI con PDO MySQL y proc_open disponibles;
binario autorizado MySQL8.4.3 ya instalado. No instaladores, Git/historia,
bootstrap, helpers de preparación privados, `.env`, `local.php`, configuración de
MySQL, datos originales, SQLite anterior, storage, backups ni dumps existentes.
No se lee el respaldo pre_migration. El entorno de mysqld contiene exclusivamente
SystemRoot/WINDIR autorizados; los workers PHP usan la misma allowlist exclusiva.

El harness crea un datadir aleatorio en el temporal OS, inicializa con
`--no-defaults --basedir=<instalación pública> --datadir=<temporal propio>
--tmpdir=<temporal propio> --initialize-insecure`, usando cwd público explícito y argv array sin shell;
inicia su propio proceso con bind127.0.0.1,
puerto dinámico diferente3306 y mysqlxOFF. No permite otro binario/endpoint.
Antes de cualquier DDL comprueba datadir canónico, puerto y VERSION8.4.3; cada
worker repite la guarda. La carrera de reserva de puerto falla cerrada mediante
identidad/proceso: no autoriza usar un servidor que ya esté allí. Todos los datos
son sintéticos. Solo root vacío del datadir nuevo, nunca credenciales reales.

Emite `OWNED_TEMP`, `OWNED_PID`, `TIME`, `PASS`, `CHECKS`, `FAILURES` y diagnósticos.
Intenta SHUTDOWN mediante la conexión guardada y, si hace falta, termina únicamente
el handle directo del proceso propio. No busca ni mata procesos por nombre. Si
no acredita detención, conserva el temporal y falla; si acredita detención,
retira solo su árbol propio, rechazando symlinks. El padre debe registrar los
resultados reales y cualquier residual indicado; no limpiar temporales ajenos.

## Contratos del harness — resultados actuales arriba, límites conservados

- Otra DB vacía, `native_rebuild`: ejecuta el schema completo sin reordenarlo ni
  sanearlo; interpreta únicamente el protocolo de líneas DELIMITER, conserva
  comentarios ejecutables MySQL y no ignora errores SQL. Verifica tabla021, sus
  dos triggers, restauración de FK checks y existencia de destinos de FK. El
  esquema previo tiene referencias adelantadas bajo FOREIGN_KEY_CHECKS=0; no se
  afirma que su orden original funcione con checks permanentemente activos.
- DB separada `native_migrations`: padres sintéticos mínimos y bytes reales de
  los tres archivos preparados. Comprueba JSON020/021, FK de padres/actores,
  unicidad, versión positiva y UPDATE/DELETE con mensajes exactos de inmutabilidad;
  inserción válida019 y rechazo de actor inexistente. Los padres mínimos no son
  equivalencia total del esquema: la reconstrucción separada cubre ese otro límite.
- Seguro: dos procesos separados llaman `InsurancePolicy::update` con la misma
  revisión pública; barrera por pipes y bloqueo real del actor, con dos
  transacciones distintas observadas en performance_schema.data_lock_waits antes
  de liberar. Exige un éxito, un rechazo obsoleto exacto, una versión y una auditoría
  adicionales. Si no puede observar el solapamiento, falla: no sustituye esa prueba
  por un sleep ni por el mero conteo final.
- Asignación: dos procesos bloquean la fila real en su transacción y llaman al
  helper público AssignmentHistory; misma barrera/observación de espera. Exige
  versiones consecutivas y snapshots encadenados. **El llamador transaccional y
  su auditoría son sintéticos**, no acredita los cinco modelos propietarios ni
  concurrencia de los flujos CU12/ausencias/desactivación/asistencia completos.
- Fallo de auditoría inyectado: rollback de filas actuales, historia y auditoría
  del modelo público de seguros y del llamador sintético del helper. MySQL puede
  consumir reservas AUTO_INCREMENT incluso al rechazar/rollback; no se promete
  ausencia de huecos ni se oculta esa diferencia respecto de SQLite.

No prueba todos los FK individuales019, rollback de su escritor de asistencia,
login/index real, HTTP concurrente, rendimiento, aplicación productiva, inventario
completo de migraciones ni restauración de datos reales. Si aparece un defecto de
modelo/DDL, informar al padre antes de corregir: esas superficies están congeladas.
S14/S21 tienen aquí cobertura estructural parcial; prueba nativa y cierre T3/global
siguen pendientes hasta evidencia efectiva y aceptación del padre.

## ¿Base terminada? ¿Un único archivo?

**No está acreditada como terminada.** Un `schema.sql` es una reconstrucción
estructural y sus semillas explícitas, no un respaldo de usuarios, expedientes,
historia ni demás datos actuales. Ni una reconstrucción sintética exitosa probaría
que todas las migraciones estén aplicadas a la instancia real.

Sí se puede generar un único archivo SQL del estado real mediante **mysqldump**,
pero esa operación no se ejecuta ni queda autorizada por este harness. Procedimiento
para un operador autorizado en otra ventana:

1. Identificar instancia/base y versión correctas mediante un canal privado;
   revisar inventario de migraciones, integridad y privilegios de exportación.
2. Coordinar ventana sin DDL concurrente. Para tablas InnoDB, usar un snapshot
   consistente (`--single-transaction --quick`); evaluar aparte cualquier tabla
   no transaccional. No confundir consistencia del dump con completitud funcional.
3. Desde el cliente oficial, empezar con `--no-defaults`, seleccionar explícitamente
   host/puerto/base autorizados, autenticación interactiva con `--password` (sin
   valor en línea de comandos), y opciones `--routines --triggers --events
   --hex-blob --default-character-set=utf8mb4 --set-gtid-purged=OFF`; escribir con
   `--result-file` a un archivo privado fuera del repositorio. No registrar usuario,
   contraseña ni datos del dump en chats/logs públicos. Revisar privilegios y
   definers antes de restaurar; no eliminarlos o reescribirlos a ciegas.
4. Guardar exit/stdout/stderr sin exponer datos; proteger el archivo con permisos
   y política de custodia. Restaurarlo en otra instancia desechable autorizada y
   comprobar tablas, filas, constraints, triggers, rutinas/eventos y recorridos
   funcionales. Un archivo generado sin restauración validada no acredita respaldo
   recuperable. La activación de eventos requiere evaluación separada.

No se ofrece un comando con credenciales/identificadores reales ni se genera dump
alguno en esta unidad. Exportar un archivo único preserva el estado exportado;
no implementa lo que aún falte en esquema, aplicación o despliegue.
