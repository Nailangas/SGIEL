# Importación local aditiva — T1 parcial, presupuesto agotado

## Estado

## Resultado verificado al 2026-11-19

`ghibli-waiting-list-policy.php`: 16 controles PASS. El bloque FIFO queda omitido
únicamente mediante `omitWaitingList=true`; el dataset conserva cupo disponible 13
para la salita con aspirante.

Prueba nativa temporal propia: el manifest omitido creó registros en MySQL aislado,
la segunda ejecución quedó `skipped` y el proceso/árbol temporales fueron retirados.
No queda una base Ghibli nativa levantada.

Intento sobre la base local `sgiel`: respaldo completo previo creado y verificable,
el importador bloqueó por colisiones de identidad en los tres nombres de espacios
existentes mediante `identity_conflict`. No se cargó el lote ni se modificó
`naila.lesiw`. La carga real o aditiva futura requiere reconciliación humana/acotada
de las identidades existentes y autorización específica.

No se modifica `InfantRegistry.php`; la regla de dominio `cupo_disponible=0` permanece.

No carga ni readiness acreditada. T1–T3 pendientes. Correcciones 2/2 consumidas sin
reinicio histórico. Diferencial obligatorio del seeder agotó timeout30 en la unidad
anterior; NO se reejecutó ni se declara satisfactorio. No configuración, DB real,
respaldo, restore o DDL real ejecutados por writer. Backup histórico Nov13 es obsoleto;
no acredita estado/roles actuales. Falta verificación independiente y T2 real.

## Ciclo operador nuevo — 2/2 correcciones AGOTADAS, NO ejecutar destino

Autorización «te autorizo»: nueva implementación limitada a cuatro superficies; históricos
T2a1/1 e importador2/2 permanecen agotados. Se implementó supervisor PowerShell/C# Job
Object (assign antes de config, kill-on-close, espera280s), transporte EncodedCommand,
lexer de tokens/DELIMITER mysqldump y recuperación con sidecar protegido de rutina018.
No se borró rutina ni se cambió snapshot compartido, configuración, fechas o datos.

**Resultado real:** test sintético nativo del supervisor falla en supervisor_handshake
antes de acceder a configuración/DB. Corrección1 añadió diagnóstico; corrección2 cambió
transporte a EncodedCommand; ambas fallaron. Último exit1: SUPERVISOR_PROBE exit255,
RuntimeException supervisor_handshake, duración0.77s, seguido FAIL operator. No se
conoce causa interna exacta: salida PowerShell se sanea y no se propagó en este test.
No intentar otra corrección automática ni ejecutar --backup/--align contra destino.

Antes de agregar prueba nativa, GREEN sintético44 checks exit0; NO acredita contención.
Prueba nativa ahora requerida falla; lint exit0 y diff --check exit0. Fuente342+tests55
=397 líneas (docs aparte). No scratch, configuración privada ni DB/backup real usados.

Comandos implementados pero NO aprobados operacionalmente:
`php bin/ghibli-local-operator.php --help`, `--backup --exclusive-window`,
`--align --exclusive-window`; fases requieren STDIN frase de confirmación LF documentada.
Los comandos heredados más abajo son historial y NO permiso para usar destino.

Plan independiente, pendiente tras resolver bloqueo en nueva unidad explícita: primero
supervisor-probe PHP sin config/DB, garantizar kill de padre y árbol y ruta DONE normal;
luego cuenta dedicada sobre mysqld sintético8.4.3 propio, solo entorno SGIEL_DB_* sintético,
schema con baseline018 y fixtures021, root de restore distinto y scheduler OFF. Verificar
ACL/reparse adversos, fallo dump/restore sin DDL, snapshot exacto y routine sidecar,
018 retenida, preservación columnas originales/counters, postDDL nuevo recibo; finalmente
setup parent separado y otro backup para demostrar cambio de snapshot. No usar fábrica
canónica contra destino ni leer config real para esa prueba. Max300s por fase, sin retry.

### Historial — T2a corrección1/1 AGOTADA; ejecución bloqueada

La única corrección autorizada por hallazgos independientes terminó parcial y con
prueba requerida fallida. NO ejecutar las fases como operación real. Ambas están
cerradas por job_object_supervisor_unavailable antes de config/conexiones/artifacts;
el constructor también rechaza invocación directa. No se implementó supervisor Job
Object comprobable: soft ticks NO se anuncian como límite absoluto300s.

Se retiró DROP PROCEDURE:018 conserva sgiel_migrate_018. Evidencia adicional local
consulta SHOW CREATE PROCEDURE y exige cuerpo exacto del SQL018, rechazando otras
rutinas; comparación restaurada añadida sin editar snapshot compartido. Esta ruta
permanece sin prueba MySQL y no autoriza recibos.

Validación de dump se cerró a un subconjunto demasiado restrictivo: rechaza comentarios
ejecutables, DELIMITER y rutinas/triggers, por lo que NO puede aceptar un dump real
post018/021. No es implementación completa de gramática mysqldump. El GREEN falló
(exit1 FAIL operator): el patrón actual tampoco acepta el CREATE TABLE sintético
por espacios consecutivos generados al reemplazar identificadores. No se intentó otra
corrección ni se declara verde. RED previo exit1; lint exit0; diff --check exit0.
Fuente operador256 líneas, test38 (294 total); documentación aparte.

Continuación SOLO con autorización nueva explícita: misma superficie, escritor acotado,
verificador independiente, presupuesto/checks propios; supervisor Windows Job Object con
contención antes de ejecutar hijo y kill-on-close; lexer mysqldump probado con018/021;
reparar regresión del test y acreditar ACL/procesos/restore en MySQL sintético. No se
reinicia este presupuesto agotado ni el del importador. Lo siguiente es historial.

### Historial — adaptador implementado, NO acreditado para ejecución

La continuación reemplaza el esqueleto por adaptador Windows: ACL owner-only mediante
PowerShell Set-Acl/Get-Acl y rechazo de reparse points; mysqld8.4.3 propio con datadir,
PID/server-id/UUID/puerto comprobados y scheduler OFF. Inicialización root sin contraseña
SOLO en servidor temporal propio; nunca root/grants en destino. Logs/datos de recuperación
se retienen protegidos bajo restore/; dump bajo backup/. No se ejecutó ese adaptador aquí.

Comandos previstos para parent, SOLO tras verificación independiente:

```powershell
"GHIBLI EXCLUSIVE WINDOW CONFIRMED" | php bin/ghibli-local-operator.php --backup --exclusive-window
"GHIBLI EXCLUSIVE WINDOW CONFIRMED" | php bin/ghibli-local-operator.php --align --exclusive-window
```

La confirmación STDIN debe ser exactamente la frase más LF; comprobar encoding/newline
del shell (PowerShell puede producir CRLF: en ese caso rechaza sin efectos). Puede usarse
un pipe que garantice LF, nunca credenciales en argumentos o archivos. --align hace su
propio respaldo/restore previo y posterior; no necesita ni confía en backup antiguo.
No ejecuta setup/import. Parent después ejecuta setup separado y --backup otra vez antes
de import. Recibos HMAC usan contrato actual seed-local, edad900s.

Guardas conservadoras: PROCESS global obligatorio, ninguna otra conexión, sin transacciones,
sin rutinas/eventos existentes ni tablas no-InnoDB/views. Dump con redirección o qualifiers
explícitos rechaza, no reescribe. Restore usa mismo nombre y SHOW CREATE DATABASE exacto
en servidor separado. Snapshot exacto de filas/DDL/triggers/counters; diferencias incluso
por serialización inocua detienen sin recibo. Marcador alignment-started.json impide
repetir DDL; no borrarlo automáticamente. Fallos DDL pueden dejar cambios parciales.

Evidencia sintética RED exit1; GREEN29 exit0 y lint exit0. **No prueba ACL/procesos/MySQL**.
Pendiente verificador independiente: ACL heredada/reparse/owner adversos; fallo cliente y
restore sin DDL; proceso impostor/puerto ocupado; parada limpia; trigger restaurado exacto;
pre018 incompatible sin fila modificada; preservación018/021; receipt consumible por
seed-local; nuevo backup después de setup y recibo anterior inválido. Usar solo instancia
sintética propia, sin configuración o datos reales hasta acreditar esos puntos.

Deficiencias conocidas que bloquean afirmar readiness: deadline285s se comprueba entre
operaciones/loops, no interrumpe un snapshot PDO completo o I/O filesystem bloqueado;
se requiere timeout exterior parent300s con control seguro de proceso propio. El harness
writer no dispone de prueba determinista del ACL/servidor Windows en estas pruebas29.
No hay prueba aislada end-to-end de migraciones ni fallos parciales. No ejecutar destino
por haber pasado estos checks. La evidencia anterior de esqueleto se conserva abajo como
historial, NO describe la implementación actual.

### Historial previo — operador detenido

Contrato D aprobado por parent: el futuro adaptador puede cargar config/local.php
solo en memoria con precedencia entorno > local > defaults de Database.php; duplicación
intencional en frontera hasta API pública. Writer no leyó ese archivo ni conectó DB.

`php bin/ghibli-local-operator.php --help` describe fases previstas.
`php bin/ghibli-local-operator.php --backup --exclusive-window` y
`php bin/ghibli-local-operator.php --align --exclusive-window` **no operan**: exit2,
stdout vacío, stderr JSON operator_unavailable con stage
isolated_server_and_artifact_protection_required. No ejecutar esperando un respaldo.
No se entrega adaptador parcial que cree artifacts o firme recibos.

Bloqueo técnico: 021 crea triggers. Restaurar en otro schema del servidor vivo exige
rechazar cuerpos/calificadores no acreditados; no es sustituto de servidor aislado propio.
Además PHP chmod no acredita ACL owner-only en Laragon Windows. Falta implementación
acotada de servidor mysqld propio (identidad, lifecycle, scheduler OFF y deadline total)
y verificación ACL Windows antes de cualquier backup. Ninguna migración ejecutada.

Se conserva solo orquestación inyectable sintética (guard/recover antes de DDL;
recover posterior antes de publish), parser DELIMITER limitado a018/021 y CLI cerrada.
El filtro de dump es rechazo conservador, NO prueba de seguridad ni autorización de restore.
Pruebas29 checks sintéticos; no demuestran MySQL, recovery ni protección de artifacts.
Hashes de filas deberían compararse en memoria sin imprimirlos; nunca sustituirlos ni
normalizar calificadores para hacer pasar el snapshot existente. Recibos futuros solo
tras comparar dump hash, identidad y snapshot completo restaurado, sin firmar suposiciones.

Continuación técnica propuesta, NO autorizada por esta nota: adaptador aislado y ACL en
los mismos cuatro archivos, parent como operador y verificador independiente antes de
DDL; luego backup/restore previo, SOLO018/021, backup/restore posterior, setup separado
por parent y nuevo backup/restore antes de import. Sin reintentos automáticos ni root.
T2a no completa T2/T3 ni reabre importador2/2. Correcciones T2a0/1; no hubo check fallido
tras implementación; se redujo preventivamente a contrato no operativo por falta de prueba.

## Referencia

ISO único válido en `Fecha: AAAA-MM-DD` o `FECHA DE REFERENCIA DEL SEED: AAAA-MM-DD`
es normativo; comentario semanal parentético descriptivo. Múltiples referencias o
fechas malformadas rechazan. TXT conserva anotación semanal incoherente y no se modificó.
Capacidad15, omitWaitingList explícito y aspirante sin matrícula preservados; FIFO pendiente.

## Interfaces preparadas, no autorización de ejecución

- `php bin/seed-local.php --help`: ayuda sin conexión.
- Sin opciones: JSON manifest STDIN, validación sin conexión/escritura.
- `--narrative`: narrativa STDIN, política omitWaitingList explícita.
- `--setup-control-tables`: sobre JSON STDIN con solo clave `connection`; crea SOLO
  seed_run y seed_owned tras recibo verificado, sin ALTER ni cambios en tablas existentes.
- `--import`: sobre con claves ordenadas `connection`, `manifest`; manifest canónico.

Connection contiene claves ordenadas host, port, database, username, password; host
literal127.0.0.1, puerto entero válido, nombre de DB validado. Nunca secretos en argumentos.
Salida éxito JSON status/writes; error exit2, stdout vacío, stderr JSON saneado con LF.
Sin evidencia ambos modos operativos rechazan preflight_required antes de leer conexión.
Default inválido: invalid_manifest; opción desconocida: invalid_option.

## Respaldo, restauración y setup autorizado

Humano literal «si» a agregar SOLO las dos tablas de control sin alterar existentes,
y respaldo fresco ANTES de cargar. No se creó migración027 aunque prefix libre.
Futura T2: artifacts protegidos bajo storage/ghibli-local-import/, backup/ y restore/,
receipt.json y verification.key32bytes. Todo excluido de Git; ACL restringida a operador.
No artifacts creados ahora. No usar backup viejo ni asumir roles del destino.

`GhibliLocalPreflight::snapshot(PDO)` compara contenido, DDL/triggers y contadores MySQL;
`target(PDO)` vincula database/hostname/port/server_uuid. `attest` firma HMAC con clave
protegida tras snapshot restaurado idéntico y hash backup; confía en operador T2 para
acreditar archivo físico/restauración independiente: NO los verifica por sí mismo.
`verify` exige firma/identidad/snapshot actual, edad<=900s, sin fecha futura.

Secuencia futura, SOLO padre después de aprobación independiente:
1. Backup fresco y restore aislado verificado, snapshot antes de setup, recibo firmado.
2. `--setup-control-tables` con conexión protegida por STDIN. Rechaza si cualquiera de
   las dos tablas ya existe; no adopta ni modifica metadata existente.
3. Volver a respaldar/verificar restore y emitir NUEVO recibo que incluya ambas tablas:
   el recibo anterior ya no coincide. Nunca saltar esta renovación para importar.
4. `--import` solo tras T2 completa, con nuevo recibo y manifest acreditado.

DDL MySQL hace commit implícito: si segunda CREATE falla puede quedar seed_run sola.
Error control_setup_failed_state_may_change exige detener e inspección paterna; sin
borrado, reparación automática ni reintento. Setup no incluye otras tablas o roles.
Concurrencia/DDL/identidad/schema real requieren pruebas MySQL independientes pendientes.

## Roles y preservación

Autoridad pública actual: Usuario::fetch normaliza Directora/SuperAdmin a SuperAdmin,
Auxiliar de Sala/Personal Pedagogico a Personal Pedagogico. DirectorPolicy exige
personal Directora activo. Importador consulta Usuario para directora y resuelve solo
esos aliases exactos para roles nuevos; si ambos aliases existen, rechaza role_conflict
sin preferir uno. No crea roles ni directora, no adopta ni sobrescribe cuentas ajenas.
Factories descartables conservan ruta de roles anterior; no se abrieron a PDO externo.
Inserter existente compartido conserva referencias/orden/hashes/propiedad/auditoría.
Rechazos previos preservan filas/counters. Fallo tras INSERT informa
import_failed_counters_may_advance: rollback no restaura reservas AUTO_INCREMENT MySQL.

## Evidencia y bloqueos

- RED nuevo `php tests/ghibli-local-import.php`: exit1, stdout vacío,
  stderr FAIL local_import LF (roles alias/setup todavía ausentes).
- GREEN `php tests/ghibli-local-import.php; php tests/ghibli-local-preflight.php; php tests/ghibli-date-adjustment.php`:
  exit0, PASS23/7/24 checks; timeout30; SQLite :memory: sintético sin artifacts.
- Históricos observados: seeder184 exit0; diferencial parser16/38/69/59 exit0.
- Diferencial seeder histórico TIMEOUT30 sigue sin prueba y prohibido reintentar aquí.
- Última corrección consumida; no quedan correcciones autorizadas en esta unidad.

Pendientes concretos: diferencial compartido sin evidencia, prueba MySQL aislada del
setup/import/roles/bloqueos, identidad/esquema/roles del destino no inspeccionados,
respaldo fresco/restauración y recibos operativos, acreditación de escenarios y FIFO.
No ejecutar carga como consecuencia de estos checks SQLite. Continuación solo mediante
unidad explícitamente autorizada por padre, verificador independiente, alcance/checks y
presupuesto nuevos especificados; no se supone reinicio ni permiso para repetir timeout.
