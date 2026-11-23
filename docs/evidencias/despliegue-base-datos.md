# Desplegar cambios de base de datos sin perder historia

> **Evidencia y procedimiento técnico por etapas, no agenda actual.** «Estado actual», «próxima acción», ventanas abiertas y deltas pendientes pertenecen a cada corte histórico y pueden estar superados por secciones posteriores. Inventario, recuperación y handoff vigente solo en [BM-032](../backlog-maestro.md#bm-032) y BM-033; no ejecutar comandos históricos para consultar estado ni repetir despliegues.

**Estado actual: reparación/ensayo y fixtures aprobados por verificación independiente `mwh5ktaq-c-tt9r` según el padre; preparación del despliegue pendiente de ventana y almacenamiento autorizado. Sin DDL vivo.** Acceso administrativo revalidado en la unidad anterior. Esta continuación solo ejecutó restauración, DDL y fixture reversible en el clon nuevo autorizado; ninguna escritura en sgiel, limpieza ni respaldo final. No hay prueba actual de paridad completa con `database/schema.sql`. No importar ese archivo sobre una base existente ni ejecutar todas las migraciones en orden numérico a ciegas.

La nueva autorización «si, porfavor ejecuta las migraciones, debe quedar todo en mysql, no hay datos sensibles.» sustituye la anterior prohibición humana de DDL solamente cuando se cumplan los prerrequisitos siguientes. No concede privilegios MySQL ni elimina la protección de datos. El [seguimiento de despliegue](../../odd/tasks/mysql-migration-deployment.md) conserva la solicitud completa y las tareas bloqueadas. No cambia el escritor activo ni su configuración.

**Próxima acción del padre / DBA:** autorizar almacenamiento exacto y confirmar ventana exclusiva de SGIEL, obtener respaldo fresco y validar restauración; después ejecutar solo delta 016+017. No repetir ensayos integrados consumidos. No enviar credenciales por chat ni ampliar privilegios de la cuenta web. No eliminar rutinas o clones para forzar repetición.

## Preparación T4/T6/T7: ventana y respaldo fresco (sin ejecución)

El padre informa PASS independiente `mwh5ktaq-c-tt9r` y admisión por el verificador de error previo sobre enums vivos. Se cierra esa discrepancia: vivo corrupto, clon canónico; no hubo evidencia de cambio vivo humano/worker. 001/002/004–015 estructuralmente satisfechas; delta único 016+017. No se modifican SQL ni presupuestos históricos.

### Inspección read-only actual

Cliente absoluto MySQL con TCP 127.0.0.1:3306, root sin argumento password, utf8mb4, consultas de VERSION/port/event_scheduler, PROCESSLIST agregado excluyendo conexión inspectora, INNODB_TRX, EVENTS sgiel, rutinas sgiel y motores: exit 0. Resultado: MySQL 8.4.3 puerto 3306, event_scheduler ON; dos conexiones Sleep sin DB y un Daemon sin DB; cero transacciones activas, cero eventos de sgiel, cero rutinas de sgiel, 28 tablas InnoDB. No se consultaron textos SQL, identidades o credenciales. **Sleep sin DB puede ejecutar SQL calificado después: no demuestra exclusividad.**

`powershell.exe -NoProfile -Command "Get-Process -Name httpd,nginx,php,php-cgi,mysqld -ErrorAction SilentlyContinue | Select-Object ProcessName,Id | Format-Table -HideTableHeaders"`: exit 1 con salida útil: httpd 4660/8888, php-cgi 10192, mysqld 4796/6668; nombres ausentes pueden explicar salida no cero, no se afirma causa definitiva. Dos procesos MySQL no identifican dos bases operativas ni permiten inferir endpoint; toda operación queda fijada a puerto 3306. Web potencialmente escritor activo; no se detuvo proceso alguno.

### Ventana propuesta: confirmación humana exclusiva, específica de SGIEL

1. Responsable humano/DBA anuncia inicio y mantiene SGIEL fuera de uso: no solicitudes web, kiosco, cron/tareas, CLI/importadores ni herramientas administrativas que escriban SGIEL; confirma control de todos esos productores hasta cierre. No detener Apache/MySQL compartidos, no cambiar grants/config global ni afectar otras aplicaciones. Si no puede garantizar exclusividad, **no ejecutar**: debe autorizarse por separado un mecanismo de mantenimiento específico del sitio. Los procesos activos y conexiones sin DB impiden afirmar bloqueo técnico actual.
2. Repetir consultas agregadas anteriores y enumerar conexiones nuevas durante la ventana. Eliminar ambigüedad de los dos Sleep por confirmación del responsable, sin matar conexiones desconocidas. Registrar inicio/responsable/fin sin datos privados. Confirmación humana es prerrequisito explícito, no un lock SQL garantizado.
3. No usar GET_LOCK como barrera: aplicación no coopera. LOCK INSTANCE FOR BACKUP bloquea DDL, no escrituras; FTWRL y LOCK TABLES no protegen una secuencia ALTER/UPDATE con commits implícitos y pueden afectar otros esquemas. No super_read_only/globales. Ninguno sustituye esta ventana.
4. Bajo esa misma ventana: snapshot de metadatos/recuentos/hashes, respaldo fresco, restauración de recuperación en DB única autorizada, comparar filas/esquema/triggers y también rutinas/eventos. Restauración es validación de respaldo fresco, **no repetición de ensayo de migraciones**. No ejecutar DDL vivo hasta evidencia parent de paridad.

### Almacenamiento propuesto, requiere ampliar superficies antes de escribir

`.gitignore` ya excluye `/storage/*`; `storage/.htaccess` contiene `Require all denied`. Propuesta concreta: `storage/mysql-deployment/sgiel-pre-deploy.sql`, `storage/mysql-deployment/sgiel-final.sql`, `storage/mysql-deployment/validation.json`. Son candidatos, **no autorizados por las tres superficies actuales**. No creados. Padre verifica `git check-ignore` y protección HTTP real/ACL NTFS limitada al operador/administradores antes de emitir datos; Apache deny no protege de procesos locales y no se supone protección si otro servidor ignora .htaccess. No usar OneDrive/externo sin permiso de escritura separado. Crear con exclusión de colisión; jamás sobrescribir backups anteriores. Si ya existe cualquier destino, detener y devolver inventario, no renombrar/borrar.

Comando de respaldo preparado (NO ejecutado, requiere autorización de destino exacto, archivo inexistente y protección comprobada):

```text
C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqldump.exe --protocol=TCP --host=127.0.0.1 --port=3306 --user=root --default-character-set=utf8mb4 --single-transaction --routines --triggers --events --hex-blob --no-tablespaces --set-gtid-purged=OFF --result-file=C:/laragon/www/SGIEL/storage/mysql-deployment/sgiel-pre-deploy.sql sgiel
```

Usar invocación argument-array/quoted ejecutable en shell. No stdout de dump; guardar solo exit, stderr saneado, tamaño, SHA256, fecha y hashes agregados en manifest protegido. InnoDB verificado; sin DDL concurrente bajo ventana para consistencia. Padre autoriza nombre de DB de recuperación separado con colisión previa, CREATE y restore exclusivamente allí, no sobre sgiel; conservarla hasta inventario final. Antes de importar verificar dump sin USE/redirección/CREATE DATABASE y destino activo. Mismo procedimiento para respaldo final posterior al despliegue, no confundirlo con pre-deploy. Nunca borrar pre-deploy para forzar prematuramente “único respaldo”.

### Ejecución posterior reproducible por padre (NO ejecutada aquí)

- Guardas: endpoint exacto 3306/MySQL 8.4.3, DATABASE() sgiel, 28 tablas InnoDB; rutinas sgiel_migrate_016/017 ausentes, layout pre-016, bytes enums legacy exactos admitidos por 017. Si estado cambió, detener, no adaptar sobre la marcha.
- Comprobar SHA256 inmediatamente antes de cada entrada: 016 `a922783d500bb4d2228e9de28428f9dac37dd8aa68acae58727b5e6c43ae8ee4`, 017 `805544a8c52a3d1490ffe72638922c8f16361d4cbc411c393928958118e0c258`. Rechazar mismatch. Ejecutar cada archivo una vez con cliente absoluto `--protocol=TCP --host=127.0.0.1 --port=3306 --user=root --default-character-set=utf8mb4 --batch sgiel`, entrada stdin desde archivo aprobado; sin --force, detener ante primer exit no cero. No usar modo rehearse del helper como despliegue.
- Registrar hashes, exits, stdout/stderr saneados sin filas. 016 antes de 017. Verificar enum/vínculo UNIQUE/FK/CHECK y bytes canónicos; comparar preservación con snapshot, mapeando únicamente dos enums y excluyendo solo diferencias DDL autorizadas. No ejecutar fixtures de mutación sobre vivo.
- Validar respaldo final en recuperación aislada autorizada y solo entonces presentar inventario de auxiliares/backups para propuesta explícita de limpieza. No declarar única base operativa/único backup hasta esa fase.
- Ante fallo: mantener ventana y evidencia, parar sin retry/rutina DROP ni restauración automática. DDL confirma implícitamente. DBA determina delta parcial y compatibilidad; restaurar sobre vivo perdería escrituras y requiere decisión explícita del padre/humano. Recuperación validada sigue disponible en base separada. Reabrir escrituras únicamente cuando padre confirme consistencia y compatibilidad.

Esta unidad es documental: no nuevo CLI de despliegue parcialmente habilitado, backup, DB de recuperación o DDL. TDD no aplicable a procedimiento pasivo; evidencia read-only y diff-check proporcionales. Falta autorización de las rutas propuestas y confirmación de ventana; esas elecciones bloquean escritura de respaldo, no la reparación ya aprobada.

## Ventana confirmada y respaldo fresco: parada de salvaguarda

Humano «si. confirmo, avisame en GRANDE que ya termino» confirma exclusividad hasta aviso del padre. No cerrar ventana desde worker. Destinos storage ahora autorizados. Git ignore aprobado y HTTP 403 observado para storage/.htaccess, storage/ y mysql-deployment/. ACL nueva protegida sin herencia: solo SID operador, SYSTEM y Administradores FullControl. No dump expuesto por HTTP observado; sin afirmar seguridad de otros virtualhosts.

Helper agrega fases separadas `prepare-live` y `apply-live`, hashes SQL fijados, colisiones, actividad agregada, dump/restauración/paridad antes de DDL. Es código operativo nuevo sin RED de seguridad observado: limitación explícita; no se atribuye TDD. Lint aprobado. Un comando ACL inicialmente falló por expansión shell sin ejecución; corrección de quoting exit 0. No nuevas correcciones SQL.

`php database/preflight/mysql_deployment_validation.php prepare-live`: exit 1. Solo dos Sleep sin DB/un Daemon observados; sin transacciones/eventos SGIEL. Dump single-transaction/routines/triggers/events utf8mb4: exit 0, stdout/stderr cero, tamaño 40462, SHA256 `37b6327d595795b4110db6cfeaae93a355050a300fa8a8ff903f6d54e2b6c277`, archivo `storage/mysql-deployment/sgiel-pre-deploy.sql`. Marcador completion y guardas sin redirección de base aprobados. Recovery DB nueva autorizada `sgiel_predeploy_verify_20261115013427_420ce7b2`: import exit 0, stdout/stderr cero. **STOP Full recovery parity failed**, antes de toda ejecución 016/017 viva. `storage/mysql-deployment/validation.json` registra snapshots y comandos; no final.sql creado.

Diagnóstico read-only posterior exit 0: filas/recuentos/hashes, rutinas y eventos coinciden; hash esquema/triggers vivo `41aa42f2201abfbdb9d22c0bc44a950a4083329fdcce106cf9bb25f25c37db22`, restaurado `2faf7fd19845cb114de243473d1b733c81733da9f83e00d864fe675ca3b368de`. SHOW CREATE TABLE normalizado de todas las tablas coincide; metadatos charset/collation de tres triggers coinciden, texto restante no comparado aún. AUTO_INCREMENT de INFORMATION_SCHEMA vivo retorna null para vacías y máximo ID para otras, restaurado siguiente ID; no concluir pérdida/alteración sin contraste con SHOW CREATE/caché. No se normaliza diferencia sin prueba. No restauración automática, repetición ni despliegue parcial. Archivo, recovery DB y manifest conservados con ACL.

Pendiente concreto del padre: determinar diferencia de triggers y counters usando artefactos existentes y autorizar corrección acotada si corresponde; solo después paridad real permitir apply-live. No abrir otra reparación/ensayo de migraciones ni recrear dump/restore por timeout; no hubo timeout. Ventana permanece **ABIERTA**, no anunciar finalización al humano. Delta vivo sigue 016+017 pendiente, ningún cambio de filas vivo ni limpieza/commit.

## Corrección de paridad autorizada: ejecución detenida, sin DDL vivo

Padre autoriza una corrección en la misma unidad y prueba de allocation solo en recovery existente, sin nuevos dump/restore. Raíz aportada por verificador `mwh5y6hc-f-nhoq`: ACTION_STATEMENT CRLF/LF, otros atributos de triggers iguales; AI vivo reporta máximo/NULL frente a siguiente/1 restaurado. Se implementó `resume-recovery` sobre backup SHA fijo y recovery DB exacta, raw snapshots inmutables, comparación DDL y atributos, regla de allocation restaurado = max(raw vivo, MAX(id)+1), rechazo regresiones y probe transaccional de rol en recovery. No se modifica 016/017.

RED `php tests/mysql-migration-deployment.php` exit 255 `FAIL recovery comparator absent`; GREEN exit 0 `PASS 20 native guard/map cases; no DML/DDL` (ocho regresiones nuevas de CRLF/literal/counters seguros e inseguros); lint helper exit 0. **`php database/preflight/mysql_deployment_validation.php resume-recovery` exit 1: `STOP Trigger multiline literal requires inspection`.** La detección conservadora de literal multilínea rechazó el texto real antes de cualquier probe/manifest update. Puede abarcar comillas de literales separados por líneas; no se afirma literal semánticamente afectado ni se debilita guardia sin prueba. Esta corrección ya consumida no recibió segundo intento ni parche adicional.

No nuevos backup/DB/restore/DDL vivo; probe rol NO alcanzado; validation.json continúa con paridad fallida original, no marcado aprobado. Cero correcciones automáticas restantes. Padre debe revisar detector/tokenización contra triggers reales y autorizar explícitamente cualquier continuación; no usar apply-live ni anunciar término. Ventana humana sigue abierta. Root cause esperado respaldado por verificador, solución aún no validada sobre texto real. Tests sintéticos no constituyen prueba de recuperación.

## L33: lexer corregido y recuperación existente verificada (sin aplicar vivo)

Nueva autorización técnica delimitada por padre, máximo dos correcciones lógicas, sin reiniciar límites anteriores. Se implementó una corrección: scanner acotado que distingue comillas simples/dobles/backticks, comillas duplicadas, escapes según NO_BACKSLASH_ESCAPES y ANSI_QUOTES del SQL_MODE real. Solo convierte CRLF fuera de tokens citados/comentarios; conserva bytes de tokens y comentarios, rechaza CRLF en comentarios/literales/identificadores, bare CR y tokens sin cerrar. No cambia espacios, lógica ni SQL_MODE. En los tres triggers reales no hubo newline en tokens citados: comparación normalizada completa de nombre, evento, tabla, timing, cuerpo, sqlmode, definer, charset/collations aprobada.

- RED `php tests/mysql-migration-deployment.php`: exit 255 al caso de literales separados por CRLF (reproduce trigger real). GREEN: mismo comando exit 0 `PASS 31 native guard/map cases; no DML/DDL`. Incluye modos, escapes, literal newline y comentarios/incompletos rechazados. Lint helper/diff-check exit 0.
- `php database/preflight/mysql_deployment_validation.php resume-recovery`: exit 0, stdout `RECOVERY_RESUME` parity true, probe_id 4, rollback_rows_preserved true, apply_live_executed false. Sin stderr. No nuevo DB/dump/restore/rehearsal. Backup original SHA256 `37b6327d595795b4110db6cfeaae93a355050a300fa8a8ff903f6d54e2b6c277` intacto. Recovery exacta `sgiel_predeploy_verify_20261115013427_420ce7b2`.
- Manifest conserva raw snapshots antes/después y criterios; normalized trigger SHA256 `bff8a0c1403604895444f5d50a08191cf809132cdcf2034339890b1f27f0f491`, verificado UTC 2026-11-15T01:46:03+00:00. SHOW CREATE tablas igual salvo contador, AI columna/tipo iguales, rows/hash/rutinas/eventos iguales. Regla estricta: restaurado next=max(raw vivo, MAX(id)+1); rechaza contadores negativos/inferiores al máximo, restaurado regresivo y NULL fuera de tabla vacía.
- Probe INSERT solo recovery.rol en transacción, ID 4 esperado sin colisión, rollback aprobado: 3 filas/MAX 3. Snapshot INFORMATION_SCHEMA aún reporta 4 después; consulta CLI independiente `SHOW CREATE TABLE` demuestra AUTO_INCREMENT=5, avance real no revertido. Manifest añadido `show_create_next_after=5`, `information_schema_after=4`, preservando ambas evidencias sin resetear counters. Diferencia de metadatos declarada, no afirmar raw counter intacto ni exactitud universal de INFORMATION_SCHEMA.
- CLI read-only independiente exit 0: puerto 3306/MySQL 8.4.3, recovery rol 3/MAX3/AI5, cero rutinas vivas. Consulta sin DB seleccionada usa nombres calificados explícitos; no mutación viva.

Listo para **verificación independiente de recuperación**, no para ejecución automática. Sigue prohibido apply-live hasta mensaje separado del padre. No final.sql, SQL 016/017 intactos, ventana humana ABIERTA. Un segundo cambio lógico no fue necesario (máximo dos, una corrección implementada); esto no autoriza otros ciclos ni DDL. Antes de despliegue: padre verifica manifest y raw snapshots, actividad/ventana vigente y backup hash; apply-live actual sigue requiriendo snapshot vivo exacto. La futura validación final debe usar estos mismos criterios probados para line endings/counters y registrar nuevas diferencias, no simplemente omitir checks.

## Despliegue vivo y respaldo final observados — pendiente cierre padre

Tras PASS independiente `mwh6d7j9-i-epdu`, padre ordenó apply-live y aprobó ruta final.sql. Ventana exclusiva humana siguió vigente. Se usó una corrección lógica restante para comparación final: DDL exacta salvo allocation efectivo equivalente, filas y eventos exactos, atributos semánticos/definers de triggers/rutinas exactos, solo CRLF probado fuera de tokens normalizado. No se eliminan qualifiers de rutinas ni se ignoran diferencias. RED test exit255 comparador ausente; GREEN `php tests/mysql-migration-deployment.php` exit0,33 casos; lint/diff-check exit0.

`php database/preflight/mysql_deployment_validation.php apply-live`: **exit0**. Guardas endpoint127.0.0.1:3306/MySQL8.4.3/sgiel, hashes SQL, snapshot previo, ausencia rutinas y actividad aprobadas. Dos Sleep sin DB y un Daemon observados, sin transacciones/eventos SGIEL; exclusividad basada en confirmación humana aún abierta. 016 y017 ejecutadas cada una exactamente una vez, UTC2026-11-15T01:50:53+00:00, cada exit0/stdout0/stderr0. SQL hashes inmutables: 016 a922783d500bb4d2228e9de28428f9dac37dd8aa68acae58727b5e6c43ae8ee4;017 805544a8c52a3d1490ffe72638922c8f16361d4cbc411c393928958118e0c258.

Filas/hashes de 28 tablas originales y allocation efectivo preservados. Read-only MedicalRecord::getFullRecord con ID inexistente devuelve null, sin fixture vivo. Hash esquema/triggers previo41aa42f2201abfbdb9d22c0bc44a950a4083329fdcce106cf9bb25f25c37db22, posterior eefa4ee3a3bad52b0ee46236b1c7dd85ef42e7969a2df407936ad03919460a76. CLI read-only independiente exit0: enums canónicos HEX C3AD/C3B3,28PK/28FK/18CHECK/16UNIQUE; rutinas sgiel_migrate_016/017 retenidas; vacunas0/alertas0/avisos0/auditoría11. Pruebas de comportamiento mutante siguen siendo las del clon ya verificadas, no se ejecutaron en vivo.

Respaldo final **storage/mysql-deployment/sgiel-final.sql**,56208bytes,SHA256 **e1d08ea43a55bca5e84c3b5678e26eb6d1a6d504795b73a1ea87bebe6b64b37b**. Dump single-transaction/routines/triggers/events/utf8mb4 exit0/stdout0/stderr0, completion/targetguards aprobados. Restore nuevo autorizado **sgiel_final_verify_20261115015053_7189cc4f**,exit0/stdout0/stderr0. Comparación final completa aprobada con criterios explícitos arriba y raw snapshots guardados; no migraciones ejecutadas en recovery. validation.json restoration_verified/parity true. HTTP final.sql403 y gitignore confirmados; ACL privada heredada de carpeta ya comprobada.

Base operativa objetivo: **sgiel** en127.0.0.1:3306. 001/002/004–015 ya estructuralmente satisfechas, no reproducidas ni historial inventado;003 quedó reparada por017,016 aplicada. Respaldo final seleccionado el anterior, pero **no es el único archivo existente**: se preservan pre-deploy, antiguo externo y backups previos; bases auxiliares previas y dos recoveries conservadas. No eliminación de archivos/bases/rutinas ni commits en esta unidad. Parent debe verificar final independientemente, inventariar/reconciliar y decidir limpieza autorizada aparte. **Ventana humana sigue ABIERTA; solo el padre puede cerrarla y avisar en GRANDE.** No repetir apply-live: manifest impide reentrada y procedimientos ya existen.

## PASS final y selección de respaldo vigente

Padre informa PASS independiente FINAL `mwh6jez1-l-4n60`. Recheck final exit0: archivo56208bytes SHA256 `e1d08ea43a55bca5e84c3b5678e26eb6d1a6d504795b73a1ea87bebe6b64b37b`, manifest restoration_verified/parity true. T3–T7 completados por evidencia de despliegue/recuperación, commits siguen pending padre. **Único respaldo vigente seleccionado:** `storage/mysql-deployment/sgiel-final.sql`. No significa único backup físico histórico.

Predeploy recheck SHA256 `37b6327d595795b4110db6cfeaae93a355050a300fa8a8ff903f6d54e2b6c277` coincide. Eliminación solicitada pero **NO ejecutada**: política de seguridad del escritor prohíbe operaciones de eliminación; debe realizarla el padre. Manifest registra deleted=false y razón, mantiene referencias/snapshots de recuperación. Conservados final.sql, validation.json, predeploy.sql, dump histórico externo, database backup desconocido y scratch ajeno. No se manipularon rutinas vivas.

Padre anuncia intención de eliminar seis auxiliares, aún sin confirmación de ejecución: `sgiel_final_verify_20261115015053_7189cc4f`, `sgiel_predeploy_verify_20261115013427_420ce7b2`, `sgiel_rehearsal_20261115011550_db10de88`, `sgiel_rehearsal_20261115005956_a3a1a3a2`, `sgiel_rehearsal_20261115005216_7b0bda96`, `sgiel_restore_check_20261114_2315`. No se registran como eliminadas. Esquemas internos protegidos y sgiel operativa intacta. Ventana permanece bajo control exclusivo del padre hasta aviso GRANDE. TDD excepción documental/auditoría pasiva; rechecks hashes y diff-check proporcionales, sin nuevo ensayo/review/commit.

## Limpieza confirmada por el padre (estado actual, posterior a los registros anteriores)

Tras PASS FINAL `mwh6jez1-l-4n60`, padre confirma ejecución exit0 de la limpieza inventariada y autorizada. La restricción inicial de inventario sin eliminación quedó superada únicamente para estos objetos exactos por autorización explícita; no se modifican citas ni logs históricos.

- Eliminadas por el padre: `sgiel_final_verify_20261115015053_7189cc4f`, `sgiel_predeploy_verify_20261115013427_420ce7b2`, `sgiel_rehearsal_20261115011550_db10de88`, `sgiel_rehearsal_20261115005956_a3a1a3a2`, `sgiel_rehearsal_20261115005216_7b0bda96`, `sgiel_restore_check_20261114_2315`. Consulta posterior aportada por padre: únicamente information_schema, mysql, performance_schema, sgiel, sys. Los cuatro esquemas internos no son duplicados ni se tocaron.
- Eliminado exactamente por padre `storage/mysql-deployment/sgiel-pre-deploy.sql` tras hash/propiedad comprobados. Worker confirma ausencia y final intacto: **56208 bytes, SHA256 e1d08ea43a55bca5e84c3b5678e26eb6d1a6d504795b73a1ea87bebe6b64b37b**. Directorio de entrega conserva final.sql y validation.json. Las referencias/snapshots históricos de predeploy/restauraciones permanecen en manifest, sin afirmar que recovery DB siga disponible.
- Conservados: rutinas vivas 016/017, dump histórico externo, backup database desconocido y kitchen ajeno. **Única base operativa SGIEL: sgiel; único respaldo vigente seleccionado y validado: storage/mysql-deployment/sgiel-final.sql**, no “único archivo físico en todos los discos”. Padre confirma consultas readonly28tablas/audit11/vínculo016/HEX003canónico, sin otras mutaciones vivas.
- Esta unidad solo actualiza manifest/documentación; ningún DROP, eliminación, prueba nueva, ensayo, review o commit. Commits/IDs reales y cierre de ventana siguen a cargo del padre. No volver a ejecutar prepare-live/apply-live/resume-recovery/rehearse ni fixtures: despliegue ya aplicado, predeploy y recoveries retirados; esos comandos no son un mecanismo de consulta de estado posterior.

Validación documental: recheck de tamaño/hash final y ausencia predeploy observado, manifest actualizado con fuente de evidencia padre y resultados reales; diff-check sin errores. Excepción RED: documentación/auditoría pasiva, no comportamiento nuevo. Autorización humana actual literal registrada en L40, sin reiniciar presupuestos ni revisiones consumidas.

## Commits reales y cierre documental

Git observado en este pase confirma:

- `ff7996d` — `fix(database): validate vaccine migration and repair legacy enum encoding`: SQL016/017 y pruebas; padre informa4archivos247+/2−.
- `7ee9222` — `feat(database): verify guarded deployment and backup recovery`: helper operativo cohesivo457líneas; padre documenta leve exceso sobre segmento400, sin dividir artificialmente ni refactor adicional.

T2–T8 enlazan estos commits de implementación/evidencia ejecutable; dumps y manifest siguen protegidos fuera de Git. Padre informa comprobaciones postlimpieza119PASS+33PASS y lint/diff-check exit0, sin nueva ejecución del writer. PASS final independiente continúa válido. El commit final de estos documentos está previsto como `docs(database): record verified deployment and reconciled cleanup`; **ID aún no disponible**, no se inventa ni se intenta autoatribuir. Padre controla Git y anunciará el cierre de ventana después de ese commit. Referencias anteriores a commits/limpieza pendientes son historia de cada etapa, reemplazadas para estado actual por esta sección y L40–L41.

Este pase es documental pasivo (RED no aplicable), sin pruebas nuevas, DB writes, reviews, eliminación o cambios de código. Autorización literal actual y resultados del padre registrados en L41. Históricos y kitchen ajeno preservados.

## Camino seguro

1. Identificar el entorno y la base destino sin publicar credenciales ni datos personales. Separar cuenta administrativa de migración y cuenta limitada de aplicación.
2. Obtener metadatos actuales y el registro de migraciones aplicado, si existe. Si no existe registro, reconstruir el estado con evidencia de estructura; no inventar aplicaciones históricas.
3. Generar un respaldo consistente mediante el procedimiento administrativo aprobado. Registrar ubicación protegida, fecha y checksum sin incorporar datos al repositorio.
4. Restaurar el respaldo en un entorno aislado y comprobar integridad. Un archivo de respaldo sin restauración comprobada no es recuperación validada.
5. Comparar cada migración con los metadatos restaurados y sus prerrequisitos. Resolver desconocidos antes de ejecutar DDL.
6. Probar únicamente la unidad aprobada en ese entorno aislado. Conservar comandos, versión MySQL, salida, errores y comprobaciones de integridad sin datos clínicos identificables.
7. Coordinar una ventana sin escrituras concurrentes, desplegar código compatible y esquema según el orden validado y comprobar los flujos públicos afectados.
8. Registrar resultado real y actualizar el plan; ante cualquier fallo, detener la secuencia. No ejecutar el resto para intentar compensar el error.

Ningún paso de esta lista se ejecutó como parte de T37. La consulta de metadatos de solo lectura posterior, informada por el padre, aporta evidencia parcial para los pasos 1–2, no acredita su cierre ni los pasos 3–8.

## Reconciliación actual (S1, S4; evidencia histórica calificada)

- El padre transmite observación 52: acceso administrativo resuelto y restauración previa en `sgiel_restore_check_20261114_2315` con 28 tablas, 217 columnas, 28 PK, 27 FK, 15 UNIQUE, 18 CHECK, 3 triggers y recuentos de filas coincidentes; hashes aún pendientes. Esto no se reejecutó ni cierra T2/T3/T4.
- Ensayo previo informado: ERROR 1644 antes de ALTER por metadatos incompatibles; `sgiel_migrate_016` retenida en el clon, `sgiel` original sin cambios. Se corrige solo la contradicción entre el filtro global de EXTRA y `fecha_creacion ... DEFAULT_GENERATED`: rechazar VIRTUAL/STORED GENERATED y expresiones generadas, conservando todas las allowlists por columna. No se cambia CHECK: la hipótesis `_cp850` no está probada.
- Prueba local ejecuta el SELECT real de columnas contra 15 filas sintéticas en SQLite en memoria (solo adapta INTO, catálogo, variable y operador BINARY). RED: 19 comprobaciones previas pasan y falla aceptación del timestamp (exit 255). Primer GREEN falló al extraer SELECT por comentario intercalado (exit 255); única corrección automática: mover comentario antes del SELECT, sin cambiar predicado. GREEN final: `php tests/vaccine-pending-alerts.php`, exit 0, 109 comprobaciones. Diferencial contra HEAD: 84 casos de columnas no timestamp sin diferencias; único delta de baseline esperado 14 a 15. No es prueba de compilación, SIGNAL, DDL, charset ni ejecución MySQL.
- Inventario inicial: Git HEAD `a3372e9`, rama `feat/sprint-1-security`, tracked/index limpios; scratch ajeno `odd/scratch/kitchen-b986bb3b23e4/` preservado. Clon, rutina retenida y respaldos informados son candidatos a inventariar/reconciliar por el padre, no objetos autorizados para eliminar. No se leyeron dumps ni datos privados.
- Pendiente del padre: verificación independiente (riesgos 1 DDL y 3 contrato de guarda), inventario actual, ensayo aislado, despliegue bajo prerrequisitos, respaldo final y hashes/restauración validados. No reutilizar revisiones consumidas ni reiniciar presupuestos históricos; se consumió la única corrección automática de esta unidad.

## Ensayo aislado observado — T2–T5 / S1, S4

Unidad distinta autorizada para inventario y un solo ensayo, sin nuevas correcciones 016 ni eliminación. No se inició despliegue ni se creó respaldo final. Git sigue en `a3372e9`; sin commits del escritor. El helper `database/preflight/mysql_deployment_validation.php` es de evidencia operativa, no framework ni prueba de aplicación histórica. No imprime filas ni secretos. Sus modos documentados son `inventory` (solo lectura) y `rehearse` (crea un clon nuevo, restaura y ejecuta 016 una vez). **No volver a ejecutar rehearse sin nueva autorización:** crea otra base retenida. TDD: excepción de recopilación de evidencia contra entorno existente; no hubo RED/GREEN inventados ni pruebas unitarias del nuevo helper. Lint y ejecución nativa sí observados.

### Comandos y resultados

- Cliente exacto `C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe --protocol=TCP --host=127.0.0.1 --port=3306 --user=root --batch --skip-column-names --execute=...`: consultas SELECT de VERSION, SCHEMATA y número de privilegios requeridos, exit 0; MySQL 8.4.3 y 8/8 privilegios globales SELECT, CREATE, ALTER, CREATE ROUTINE, EXECUTE, INSERT, UPDATE, DELETE. Sin identidades/grants impresos. No acredita ventana persistente sin escrituras ni privilegios de la cuenta web.
- `php -l database/preflight/mysql_deployment_validation.php`: exit 0, sin errores de sintaxis.
- `php database/preflight/mysql_deployment_validation.php inventory`: exit 0, emite metadatos y hashes; 28 tablas sin faltantes/extras frente al conjunto canónico, 28 PK, 27 FK, 15 UNIQUE, 18 CHECK. La comparación textual señala diferencias de serialización (defaults numéricos entre comillas, PK fuera de línea) que no se etiquetan como incompatibilidades automáticamente.
- `php database/preflight/mysql_deployment_validation.php rehearse`: exit 2, parada requerida tras fallo 016. Restauración exit 0, stdout/stderr 0 bytes; ejecución 016 exit 1, stdout 0 bytes, stderr 82 bytes: `ERROR 1644 (45000) at line 100: 016: apply and verify vaccine contract 015 first`. No reintento ni corrección. Todas las llamadas finalizaron dentro del límite de 30 segundos en primer plano.

### Respaldo restaurado y preservación

Archivo original conservado: `C:/Users/naila/OneDrive/Documentos/Sistema SGIEL/Nueva carpeta/dump-sgiel-202611142049.sql`, 41436 bytes, SHA256 `85cd4e58d0021aff2fecc7eb158c79fcff2c7263d28aa4540e84b4cd256bf1b3`. Inspección programática sin publicar contenido: 28 CREATE TABLE, 8 INSERT INTO, 28 LOCK/UNLOCK TABLES, 3 triggers; cero USE, CREATE DATABASE, DROP DATABASE/TABLE. Hash esperado verificado antes de importar. No demuestra por sí solo cómo se obtuvo la consistencia del dump, pero la restauración coincide con el estado vivo observado.

Clon único nuevo con comprobación previa de colisión: `sgiel_rehearsal_20261115005216_7b0bda96`. Se restauró el archivo anterior, sin modificar `sgiel`. Comparación de las 28 tablas: recuentos y SHA256 de filas serializadas, ordenados por hash (sin exponer filas), coinciden. Hash combinado de SHOW CREATE TABLE normalizado solo para AUTO_INCREMENT y metadatos de triggers: `41aa42f2201abfbdb9d22c0bc44a950a4083329fdcce106cf9bb25f25c37db22`, idéntico en vivo, restaurado y clon tras fallo. Recuentos no cero: asignacion_sala_turno 1, auxiliar_sala 1, espacio_formativo 3, log_auditoria 11, parametro_sistema 1, personal_voluntario 1, rol 3, usuario 2; otras 20 tablas cero. `LIVE_UNCHANGED true` tras el fallo (filas/esquema/triggers, no snapshot transaccional concurrente ni hash de rutinas).

016 ejecutada exactamente una vez en el clon, SHA256 del archivo `6db9a471f7c81e082711cd85a636e95a7052f479d73a9de488d1e89f84d22d42`. El procedimiento compiló y superó las guardas previas, incluida DEFAULT_GENERATED; se detuvo en CHECK antes de ALTER. CHECK enforzado observado literalmente: `(((`estado_vacunacion` = _cp850\\'Aplicada\\') and (`fecha_aplicacion` is not null)) or ((`estado_vacunacion` = _cp850\\'Pendiente\\') and (`fecha_aplicacion` is null)))`. La representación contiene introducer y escapes que la normalización actual no elimina; no se modificó 015/016. No se ejecutaron pruebas negativas ni flujos públicos posteriores porque la migración no tuvo éxito. Ninguna migración aplicada con éxito en esta unidad.

### Clasificación por migración (estado objetivo, nunca historial aplicado)

El helper conserva `unknown` para 001–015 al no demostrar por sí solo claves, datos y equivalencia semántica completa. La lectura humana de los metadatos permite estas conclusiones parciales, sin reproducir migraciones:

| Migración | Evidencia y clasificación |
| --- | --- |
| 001 | Columnas base, PK, seis CHECK base enforzados y singleton de una fila observados; estructura satisfecha, origen/consistencia histórica no demostrados. |
| 002 | Satisfecha: pin_fichaje varchar(255) NOT NULL, sin DEFAULT ni EXTRA. |
| 003 | Desconocida/incompatible con texto canónico: columnas existen pero enums contienen `Llegada Tard├¡a` y `Cancelaci├│n Pendiente de Revisi├│n`; no es mera ausencia de columnas. No se corrige. |
| 004 | Columnas y dos FK presentes; falta validar forma ordenada del índice y referencias completas antes de declarar satisfecha. |
| 005 | Columnas, UNIQUE y FK presentes; falta validar collation ascii_bin y formas completas en clasificación automatizada. |
| 006 | Satisfecha: debe_cambiar_password tinyint(1) NOT NULL DEFAULT 0. |
| 007 | Estado estructural objetivo presente: enum final y fecha_hora_vencimiento nullable; preservación de transformación histórica no inferida. |
| 008 | Columna int NOT NULL DEFAULT 7 y CHECK BETWEEN 1 AND 365 enforzado: satisfecha estructuralmente. |
| 009 | Columna varchar(5) NOT NULL DEFAULT 13:00 y CHECK regexp_like enforzado presentes; equivalencia charset/regex pendiente. |
| 010 | Columna int NOT NULL DEFAULT 30 y CHECK BETWEEN 1 AND 365 enforzado: satisfecha estructuralmente. |
| 011 | ia_modelo varchar(100) DEFAULT llama3, timeout int DEFAULT 45, ambos NOT NULL y CHECK 1–300 enforzado: satisfecha estructuralmente. |
| 012 | paginacion_filas int NOT NULL DEFAULT 20 y CHECK 5–100 enforzado: satisfecha estructuralmente. |
| 013 | Satisfecha: firmante varchar(100) y matrícula varchar(40), ambos nullable DEFAULT NULL. |
| 014 | Enum ampliado y activa tinyint(1) DEFAULT 1 con CHECK enforzado presentes; columnas coinciden; no ejecutada ni probada la rutina 014 aquí. |
| 015 | Ocho columnas, PK/UNIQUE/FK y CHECK estado/fecha presentes; compatibilidad con normalización de guardas desconocida/rechazada por 016. No ejecutar 015 a ciegas. |
| 016 | Faltante; enum sin Dosis Pendiente, sin id_alerta_pendiente/UNIQUE/FK. Intento aislado falló antes de ALTER; no aplicada. |

### Inventario conservado y pendientes

- Base operativa candidata preexistente: `sgiel`, intacta; aún no satisface 016 ni se declara cierre operativo del objetivo.
- Auxiliares conservadas: `sgiel_restore_check_20261114_2315` (rutina 016 previa) y `sgiel_rehearsal_20261115005216_7b0bda96` (rutina 016 del intento fallido). No se eliminaron rutinas ni bases.
- `information_schema`, `mysql`, `performance_schema`, `sys`: bases internas protegidas, no duplicados de SGIEL.
- Archivo externo validado por restauración conservado; `database/backup_sgiel_pre_migration.sql` no inspeccionado ni validado aquí; scratch ajeno `odd/scratch/kitchen-b986bb3b23e4/` preservado. Ningún archivo eliminado.
- Pendientes: decisión/autorización separada sobre CHECK y enums 003, clasificación completa de claves/índices/contrato canónico, pruebas nativas de restricciones/flujos tras éxito, ventana de despliegue y respaldo final. Presupuesto 016 agotado intacto; no proponer eliminación sin reconciliar estos objetos. El helper no implementa aún comprobaciones post-éxito: termina exit 3 si 016 llega a pasar, para impedir falso cierre.

## Continuación humana «si»: CHECK estricto y ensayo único exitoso

La autorización L17 cubre normalización estricta, regresión del caso real, pruebas posteriores e investigación 003 sin conversión. Presupuestos anteriores intactos. Única corrección automática de esta continuación consumida: el primer GREEN usaba COLLATE utf8mb3_bin sobre parámetro utf8mb4 y falló ERROR 1253; se sustituyó por comparaciones binarias de expresiones completas. No queda corrección automática ni ensayo adicional disponible.

### RED / GREEN / PRESERVE y MySQL

- `php tests/vaccine-pending-alerts.php`: RED exit 255 después de 109 PASS, falla el caso real CHECK con `_cp850` y escapes, hash de caso `c65aca8f98df07884262d04c557903fdc066878a93ab9eadfb0aa6e1b8a7ba77`. Primer GREEN exit 255 por ERROR 1253; GREEN final exit 0, `ALL 119 CHECKS PASSED`. Las 109 comprobaciones anteriores quedan preservadas. La nueva guarda compara expresiones completas case-sensitive, conservando paréntesis/lógica/literales y nombre/enforcement; admite solo serializaciones enumeradas sin introducer, `_cp850` y `_utf8mb4`, con las formas de comillas explícitas. Rechaza cambio de nullabilidad, AND/OR, OR 1=1, `_latin1`, minúsculas clínicas, CHECK ajeno y paréntesis alterados. No elimina arbitrariamente introducers, cadenas ni operadores.
- `php -l database/preflight/mysql_deployment_validation.php; php -l tests/vaccine-pending-alerts.php; git diff --check`: exit 0, dos archivos sin errores de sintaxis, whitespace limpio.
- `php database/preflight/mysql_deployment_validation.php rehearse`: exit 0, único nuevo ensayo en `sgiel_rehearsal_20261115005956_a3a1a3a2`, nombre sin colisión. Restauración y ejecución 016 exit 0 cada una, stdout/stderr 0 bytes. MySQL 8.4.3. Se ejecutó exactamente una migración: 016, solo en el clon. SHA256 SQL `a922783d500bb4d2228e9de28428f9dac37dd8aa68acae58727b5e6c43ae8ee4`. Backup conservado con SHA256 `85cd4e58d0021aff2fecc7eb158c79fcff2c7263d28aa4540e84b4cd256bf1b3`, 41436 bytes, misma ruta externa documentada arriba.
- Paridad inicial de 28 tablas (recuentos/hashes de filas y esquema/triggers) exitosa. Hash esquema/triggers previo `41aa42f2201abfbdb9d22c0bc44a950a4083329fdcce106cf9bb25f25c37db22`; post-016 `f9cc17236a891a7233dd500e180d05adc8e648adb01e1275aaeb985278c5e6e5`. Las filas originales permanecen idénticas. CHECK queda enforzado y MySQL lo serializa con `_utf8mb4` tras ALTER. `LIVE_UNCHANGED true` antes de fixture y comprobación final exitosa después: sgiel no recibió DML/DDL.
- 12 PASS nativos posteriores: preservación de filas, DDL UNIQUE/FK, directora disponible, creación pública pendiente con alerta genérica/vínculo/auditoría, duplicado con mensaje exacto y efectos/contadores intactos, aplicación pública misma dosis con resolución y auditoría, UNIQUE 1062, FK 1452, dos negativos CHECK 3819 (Aplicada sin fecha y Pendiente con fecha), rollback por fallo real de INSERT auditoría 1406, rollback exterior de todas las filas fixture. Fixtures apuntan al nombre explícito nuevo y fallan ante mismatch. Se usa subclase PDO con savepoints para envolver commits del método público en transacción exterior, no se cambia código de aplicación.
- Límite honesto de contadores: InnoDB no revierte AUTO_INCREMENT. En fallo de auditoría vacuna/alerta pasan 3→4; auditoría queda 15. El helper lo informa, no promete contadores intactos para ese caso. Filas/efectos sí se revierten. IDs explícitos grandes también avanzan contadores en el clon; no se restablecen por prohibición de limpieza. Mensajes nativos de restricciones se comprueban por código, no por texto completo; queda pendiente cobertura de texto exacto y auditoría fallida durante resolución, además de verificación independiente.

### 003: bytes persistidos, no solo visualización

SELECT HEX(COLUMN_TYPE), charset y collation en metadatos de sgiel, solo lectura, integrado en el comando anterior: utf8mb4/utf8mb4_0900_ai_ci. `tipo_novedad` contiene `54617264E2949CC2A161` (Tard + U+251C + U+00A1 + a), distinto del UTF-8 canónico `54617264C3AD61` (Tardía). `estado` contiene `43616E63656C616369E2949CE294826E` y `526576697369E2949CE294826E`, no las secuencias canónicas con `C3B3`. Confirma mojibake persistido, no mero renderizado del cliente. No ALTER, UPDATE, conversión ni reproducción de 003.

### Clasificación actual 001–015 (no historial aplicado)

`satisfied` requiere definición objetivo exacta de la unidad; `partial` identifica atributos observados y prueba restante. El helper emite índices/FK ordenados y mantiene clasificación conservadora; no deduce historial por igualdad. Lectura de evidencia:

| Unidad | Clase / criterio observado y límite |
| --- | --- |
| 001 | partial: 10 columnas base, PK, seis CHECK y singleton presentes; sin probar todos los negativos de parámetros. |
| 002 | satisfied: pin_fichaje varchar(255) NOT NULL sin default/extra. |
| 003 | partial: siete columnas añadidas presentes, pero dos enums tienen bytes incorrectos confirmados; objetivo textual no satisfecho. |
| 004 | partial: columnas coinciden, índice ordenado id_infante/fecha_hora/id_observacion sin prefijos, FK a infante/usuario correctas; pruebas de restricciones pendientes. |
| 005 | partial: columnas, UNIQUE token_hash y FK id_usuario correctos; collation ascii_bin aún no consultada explícitamente. |
| 006 | satisfied: debe_cambiar_password tinyint(1) NOT NULL DEFAULT 0. |
| 007 | partial: enum final y vencimiento nullable correctos, cero filas; transformación histórica no inferida. |
| 008 | partial: tipo/default y CHECK 1–365 enforzado correctos, negativos de parámetros no ejecutados. |
| 009 | partial: tipo/default y regexp enforzado presentes, charset/semántica regex no probada. |
| 010 | partial: tipo/default y CHECK 1–365 correctos, negativos no ejecutados. |
| 011 | partial: modelo/timeout/default y CHECK 1–300 correctos, negativos no ejecutados. |
| 012 | partial: tipo/default y CHECK 5–100 correctos, negativos no ejecutados. |
| 013 | satisfied: firmante varchar(100) y matrícula varchar(40), nullable DEFAULT NULL. |
| 014 | partial: columnas/enum/activa/CHECK coinciden y FK correcta; rutina y negativos clínicos no ejecutados. |
| 015 | partial: baseline y claves exactas superan guardas 016 en MySQL; negativos estado/fecha pasan tras 016 en clon, rutina 015 no ejecutada; no afirmar su compilación/idempotencia. |

### Conservación y próximos pasos

Conservados sgiel, ambos clones anteriores y nuevo clon con rutina 016; backup original intacto, ningún respaldo nuevo o final. Ningún DROP, archivo eliminado, configuración cambiada o commit. Esquemas internos siguen protegidos y no son duplicados. Scratch ajeno preservado. Padre: verificación independiente, decisión sobre 003 y clasificación restante, ventana de despliegue, respaldo final y política explícita de reconciliación/limpieza. No repetir rehearse ni reiniciar presupuestos.

## Continuación «si continua» — ensayo integrado 016 + 017

Alcance L21/T8, S1/S4: reconciliación de compatibilidad, reparación preservadora explícita de enums y aceptación faltante; una corrección automática disponible y un solo ensayo integrado. No se modificaron SQL/tests 016. No se reinician presupuestos previos ni se requiere reabrir suites de módulos ajenos para esta compatibilidad.

### Resultados observados

- `php tests/mysql-migration-deployment.php`: RED exit 1, stderr `FAIL: guarded repair 017 absent`; GREEN exit 0, stdout `PASS 9 native guard/map cases; no DML/DDL`. Se evalúa el predicado real extraído de 017 en SELECT MySQL: par antiguo, par canónico, pares mixtos/desconocidos/atributos extra/case alterado y dos mapas de tipo. No simula rechazo de procedimiento completo ni prueba un ALTER con filas no vacías.
- `php -l database/preflight/mysql_deployment_validation.php; php -l tests/mysql-migration-deployment.php; git diff --check`: exit 0, sin errores.
- `php database/preflight/mysql_deployment_validation.php rehearse`: exit 0, MySQL 8.4.3, único clon nuevo `sgiel_rehearsal_20261115011550_db10de88`. Restauración, 016 y 017: cada cliente exit 0, stdout/stderr 0 bytes. SQL 016 intacto SHA256 `a922783d500bb4d2228e9de28428f9dac37dd8aa68acae58727b5e6c43ae8ee4`; SQL 017 SHA256 `805544a8c52a3d1490ffe72638922c8f16361d4cbc411c393928958118e0c258`.
- Paridad inicial 28 tablas y hashes aprobada; backup 41436 bytes SHA256 `85cd4e58d0021aff2fecc7eb158c79fcff2c7263d28aa4540e84b4cd256bf1b3` conservado. Hash esquema/triggers integrado `eefa4ee3a3bad52b0ee46236b1c7dd85ef42e7969a2df407936ad03919460a76`. Todas las filas originales permanecen iguales; aviso_inasistencia tiene cero filas en origen y ensayo. `sgiel` sin cambios, hash inicial `41aa42f2201abfbdb9d22c0bc44a950a4083329fdcce106cf9bb25f25c37db22` y comprobación final aprobada.
- 14 PASS posteriores: cobertura previa preservada más mensajes nativos completos para 1062/1452/3819/1406, esperado avance +1 solo vacuna/alerta en fallo INSERT auditoría, y fallo auditoría durante resolución con pendiente/alerta/auditoría/contadores intactos. Sin restablecer AUTO_INCREMENT. Texto incluye nombre dinámico explícito del clon; sin normalización general.
- Consulta independiente SELECT HEX por cliente exacto sobre nuevo clon: exit 0. Tipo contiene `54617264C3AD61`, estado contiene `43616E63656C616369C3B36E` y `526576697369C3B36E`: enums canónicos confirmados. El comparador textual del helper siguió emitiendo delta 003 tras ALTER aunque HEX independiente confirma corrección; esa discrepancia de comparación se conserva como limitación, no se oculta ni se reejecuta migración.

### Delta reconciliado por unidad (estado objetivo, no historia)

| Unidad | Clasificación actual y criterio |
| --- | --- |
| 001 | Satisfecha estructuralmente: columnas canónicas normalizando defaults numéricos/PK inline, PK, seis CHECK base enforzados y singleton observados. |
| 002 | Satisfecha: pin varchar(255) NOT NULL. |
| 003 | Parcial en vivo: adiciones presentes, dos enums persistidos incorrectos; satisfecha en clon por 017 y HEX independiente. |
| 004 | Satisfecha: columnas, PK, índice historia ordenado, FK infante/usuario presentes sin prefijos/expresiones. |
| 005 | Satisfecha: columnas/PK/UNIQUE/FK y token ascii/ascii_bin consultados explícitamente. |
| 006 | Satisfecha: flag tinyint(1) NOT NULL DEFAULT 0. |
| 007 | Satisfecha estructuralmente: enum final y vencimiento nullable; cero filas actuales, no inferir transformación histórica. |
| 008 | Satisfecha: int NOT NULL DEFAULT 7, CHECK enforzado 1–365. |
| 009 | Satisfecha estructuralmente: varchar(5) DEFAULT 13:00 y regexp enforzado con patrón y flag c observados; no exige reabrir módulo comedor. |
| 010 | Satisfecha: int DEFAULT 30 y CHECK enforzado 1–365. |
| 011 | Satisfecha: modelo varchar(100), timeout int defaults llama3/45, CHECK enforzado 1–300. |
| 012 | Satisfecha: int DEFAULT 20 y CHECK enforzado 5–100. |
| 013 | Satisfecha: varchar(100)/varchar(40) nullable. |
| 014 | Satisfecha estructuralmente: columnas, severidad extendida, activa/default/CHECK y FK presentes; no afirma ejecución de rutina histórica. |
| 015 | Satisfecha estructuralmente: ocho columnas y claves exactas pasan preflight 016, CHECK enforzado y negativos MySQL aprobados. |
| 016 | Faltante en vivo, aplicada y probada en único clon integrado; filas preservadas. |
| 017 | Nueva reparación justificada por bytes 003: aplicada en clon, canónica confirmada; falta prueba de preservación con filas no vacías. |

017 valida inventario, motor, ausencia de triggers, atributos y par exacto de enums antes de ALTER; admite par ya canónico como no-op. Extiende enums conservando valores antiguos, mapea solo etiquetas exactas y retira antiguas; asigna actualizado_en a sí mismo para evitar efecto ON UPDATE. DDL no transaccional: ventana exclusiva y backup restaurable obligatorios, detener ante fallo. Se retiene rutina. No convertir por ordinal ni reejecutar 003.

### Límites y entrega

No se declara ready-for-deployment todavía: falta prueba nativa de 017 con filas no vacías (IDs, nulls, campos no enum y timestamp preservados), rechazo/no-op de procedimiento completo y resolución de discrepancia del comparador textual post-017. No se inventa evidencia de esos casos. El único ensayo nuevo ya se consumió; no repetirlo. No hubo corrección automática tras un check fallido en esta unidad (la herramienta rechazó un edit documental solapado antes de escribir); queda una disponible, pero no autoriza un segundo ensayo. Padre: verificación independiente y decisión acotada sobre prueba restante. No broad gate ajeno, despliegue vivo, limpieza o commits. Todos los clones/rutinas/backups y scratch anteriores conservados, más nuevo clon integrado.

## Corrección única pendiente de L21 y pruebas fixture sin nuevo ensayo

El padre autorizó usar la única corrección restante para equivalencia de charset/collation y pruebas fixture sobre clon retenido, sin nuevo DB/restore/ensayo integrado. Se consumió esa corrección. SQL 017 y 016 intactos.

- Consulta CLI pública con `--default-character-set=utf8mb4`, SELECT TABLE_SCHEMA,COLUMN_NAME,HEX(COLUMN_TYPE), más variables client/connection/results: exit 0; los tres utf8mb4. PDO independiente mismo host/puerto/charset: exit 0, mismos HEX. **Observación actual no coincide con el informe del verificador:** sgiel contiene E2949CC2A1/E2949CE29482; clon integrado contiene C3AD/C3B3. No se atribuye cambio humano/worker ni error del verificador sin su consulta exacta/servidor/salida original. Los HEX son ASCII, no artefacto de visualización. 003 sigue necesitando reparación en el estado vivo observado; nunca aplicar 017 vivo por suposición.
- Regresión comparador `php tests/mysql-migration-deployment.php`: RED exit 255 `FAIL equivalent column comparator absent`; GREEN exit 0 `PASS 12 native guard/map cases; no DML/DDL`. Solo omite cláusula explícita charset+collation idéntica al default probado; rechaza latin1 y utf8mb4_bin. Corrige falso positivo de serialización de SHOW CREATE, no el contenido de enums.
- `php tests/mysql-migration-deployment.php --fixtures`: exit 0; 12 casos base + cuatro fixtures nativos aprobados: antiguo con dos filas mapea exactamente dos valores conservando IDs, NULL, otros campos y timestamp; canónico no-op con metadata/filas idénticas; desconocido y mixto rechazan con mensaje exacto `017: incompatible enum metadata`, metadata y filas sin cambios. Mismo cuerpo 017, sustitución exacta y conjunta de nombre de tabla/rutina, CREATE TABLE LIKE conserva columnas pero no FKs. Ningún procedimiento original reejecutado. DDL no se promete reversible; artifacts retenidos.
- Inventario nuevo SOLO dentro de `sgiel_rehearsal_20261115011550_db10de88`: tablas `proof017_744ab85a_old`, `proof017_744ab85a_canonical`, `proof017_744ab85a_unknown`, `proof017_744ab85a_mixed`; rutinas con los mismos nombres más `_run`. Dos filas sintéticas por tabla. No otra DB, dump o cleanup.
- Intento de chequeo read-only ad hoc mediante `php -r`/eval de definiciones del helper: exit 255, no pudo leer schema.sql porque __DIR__ cambia dentro de eval; no ejecutó mutaciones. No constituye fallo del helper normal ni prueba de reconciliación. No se corrigió/reintentó después de consumir el límite.
- Lint de helper/test y git diff --check: exit 0. Sin cambios 016/tests anteriores. No nuevo ensayo integrado. Backup/correspondencia comprobados en el ensayo anterior, no revalidados por el comando ad hoc fallido; revalidar bajo ventana real antes de despliegue.

Delta actual 001–017 sigue siendo el detallado en L21: 001/002/004–015 estructuralmente satisfechas, 003 requiere 017 en sgiel observado, 016 falta en vivo, 016/017 aprobadas en clon. Nuevas pruebas completan preservación de reparación y rechazo/no-op. Se entrega candidato al verificador independiente, no se ejecuta despliegue. Prerrequisitos concretos: resolver discrepancia con evidencia original del verificador, volver a comprobar metadatos/hash-backup y paridad actual en ventana sin escrituras, ausencia de rutinas en destino antes de CREATE, acceso administrativo y recuperación. No se inventan nuevas suites funcionales como puerta global ni se reabren presupuestos consumidos.

## Evidencia inicial histórica y límites

- Contexto de esta preparación: rama `feat/sprint-1-security`, HEAD `2c2fb85dbd3f9b28ec76ee585d99c94caad12347`.
- El padre consultó mediante `Database::getConexion`: MySQL 8.4.3, base `sgiel`, 25 tablas InnoDB. No se observaron rutinas visibles para la cuenta actual; su visibilidad limitada no demuestra ausencia global.
- En `vacuna_infante` existen `estado_vacunacion`, `fecha_aplicacion` nullable, `lote` y `centro_salud_efector`. Falta `id_alerta_pendiente`; el enum de `alerta_sistema.tipo_alerta` no incluye `Dosis Pendiente`. No es prueba de cumplimiento completo de 015 ni autorización para saltar sus guardas y ejecutar 016.
- La evidencia saneada de permisos confirma una cuenta limitada de aplicación, sin CREATE, ALTER ni CREATE ROUTINE ni privilegios administrativos para migrar. No se reproducen cuentas, valores de grants ni credenciales. No reintentar DDL con esa cuenta.
- Hay otras tablas faltantes por reconciliar: el delta completo contra el contrato canónico sigue pendiente. Comparar tablas, columnas, tipos, nulabilidad, defaults, claves, índices, restricciones y rutinas; no asumir que reproducir archivos históricos reconstruye todo lo faltante.
- `database/backup_sgiel_pre_migration.sql` existe, pero no se leyó su contenido ni se validó su consistencia o restauración. No tratarlo como respaldo listo. Obtener respaldo consistente protegido y restaurarlo en MySQL aislado; comparar metadatos y agregados de filas sin publicar datos personales.
- El padre informa `command -v mysqldump` exit 1: no se encontró en el PATH consultado. La búsqueda de `mysql` no llegó a ejecutarse; no se afirma que los clientes estén desinstalados. Resolver herramientas por el procedimiento administrativo, no mediante cambios de configuración en esta unidad.

## Inventario preparado, no secuencia de ejecución

Fuentes: [migraciones](../../database/migrations/) y [contrato canónico](../../database/schema.sql). Su presencia no acredita aplicación histórica. Seleccionar únicamente el delta validado, respetando dependencias y ensayándolo primero sobre la restauración aislada.

| Archivo en `database/migrations/` | Cambio preparado / cautela |
| --- | --- |
| `001_system_settings.sql` | Crea parámetros e inserta singleton; IF NOT EXISTS no valida un objeto previo. |
| `002_personnel_pin_hash.sql` | Amplía `pin_fichaje`; preservar valores y verificar tipo previo. |
| `003_aviso_inasistencia.sql` | Añade procedencia y estados de avisos; no repetir columnas existentes. |
| `004_observacion_pedagogica.sql` | Crea tabla con claves a infante/usuario; comprobar dependencias. |
| `005_dispositivo_fichaje.sql` | Crea dispositivos y token hash único con FK a usuario. |
| `006_usuario_password_change.sql` | Añade indicador de cambio de contraseña. |
| `007_vacante_72hs.sql` | Crea/llama/elimina rutina, transforma estados históricos y renombra vencimiento; guardas y resolución previa de NULL ambiguos obligatorias. |
| `008_alerta_seguro_dias.sql` | Añade parámetro y CHECK de días de alerta. |
| `009_comedor_corte_turno.sql` | Añade hora de corte y CHECK de formato. |
| `010_kiosco_token_dias.sql` | Añade duración del token y CHECK. |
| `011_ia_parametros.sql` | Añade parámetros de IA y CHECK; no modifica el proveedor del escritor. |
| `012_paginacion_filas.sql` | Añade tamaño de página y CHECK. |
| `013_cardiograma_profesional.sql` | Añade firmante/matrícula si faltan; existencia no prueba tipo correcto. |
| `014_alergia_contract.sql` | Reconcilia alergias con guardas estrictas; retiene rutina y repetir CREATE puede fallar. |
| `015_vacuna_contract.sql` | Reconcilia dosis, fecha y CHECK; retiene rutina, valida estructura/datos y puede rechazar repetición o variantes posteriores. |
| `016_vaccine_pending_alert.sql` | Tras verificar contrato 015, añade enum y vínculo de alerta UNIQUE/FK; sin backfill, retiene rutina y rechaza inventario parcial/ya migrado. |

No ejecutar ninguno ahora. Las rutinas retenidas de 014–016 requieren inspección administrativa explícita; no borrarlas automáticamente para forzar repetición. Los preflights preparados también requieren selección e inspección antes de usarlos; no se ejecutaron en esta unidad.

## Bloqueos conocidos

| Área | Estado que debe resolverse |
| --- | --- |
| Migraciones iniciales 001–003 | Aplicación histórica no establecida por completo. No inferir que nunca se ejecutaron. |
| Cambios posteriores 004–013 | Preparados en unidades distintas; esta sesión no acredita su despliegue. Revisar dependencias y variantes antes de aplicar. |
| Vacantes, migración 007 | Vencimientos activos NULL ambiguos requieren decisión respaldada por evidencia; no inventar fechas ni sobrescribir vencimientos explícitos. |
| Alergias, migración 014 | Preparada y revisada estáticamente. Falta compilación y ejecución MySQL real; revisión nativa pausada. |
| Vacunas CU32 | Hay columnas de 015 presentes, pero el contrato completo no está validado y falta el vínculo/enum de 016; no desplegar como reconciliado. |
| Permisos administrativos | Bloqueo inicial resuelto según evidencia histórica transmitida por el padre; revalidar privilegios antes de ejecutar. No ampliar privilegios de la cuenta web. |

## Precauciones específicas de alergias

- Conservar nombres físicos `alergeno`, `severidad`, `menu_sustituto_indicado`; la aplicación conserva sus claves públicas mediante alias.
- Preservar por separado `Severa` y `Severa Anafilaxia`. No convertir registros clínicos para acomodarlos a una enum más estrecha.
- La migración preparada valida metadatos antes de DDL y exige el CHECK esperado y aplicado. Una estructura desconocida exige revisión, no adaptación silenciosa.
- La rutina `sgiel_migrate_014` queda retenida intencionalmente. Su eliminación requiere inspección y acción administrativa explícita; no ejecutar limpieza automática ni repetir el archivo suponiendo idempotencia completa.
- DDL MySQL puede confirmar cambios implícitamente. Una transacción PHP no garantiza revertir una secuencia de ALTERs.

## Recuperación y aceptación

Antes del despliegue, documentar quién puede detener escrituras, recuperar el respaldo validado y reconciliar cambios posteriores al respaldo. Una restauración que descarta escrituras nuevas es una operación con pérdida potencial: requiere decisión explícita, nunca ejecución automática. Revertir solamente PHP puede dejar código incompatible con el esquema modificado.

Aceptar la unidad solamente después de comprobar en el entorno objetivo: estructura, claves y restricciones, preservación de registros, autorización del actor, auditoría atómica y flujos públicos afectados. SQLite y comprobaciones textuales de SQL no sustituyen esa prueba.

## Referencias y continuidad

- [Origen y mapeo del esquema](reconciliacion-base-datos.md)
- [Verificación independiente S45](reconciliacion-base-datos-s45.md)
- [Revisión nativa pausada: raíz y lineage](revision-alergias-diferida.md)
- [Backlog maestro y continuidad operativa](../backlog-maestro.md)

Este documento registra autorización humana condicionada, no concede acceso administrativo, consentimiento nativo ni presupuesto de reintentos. La ejecución real sigue condicionada a evidencia actual de acceso separado, respaldo/restauración validada, delta y ensayo aprobados, ventana de mantenimiento y recuperación explícita. No consulta ni reutiliza revisiones consumidas de alergias o vacunas.
