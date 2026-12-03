# Instalación nueva y actualización de MySQL

Una instalación nueva usa `database/schema.sql`, el esquema consolidado. No aplique
las migraciones históricas encima de ese esquema como si fueran una instalación nueva.
El esquema consolidado incluye la columna opcional `espacio_formativo.descripcion`
de la migración 038 (`varchar(255) NULL DEFAULT NULL`, después de `nombre_espacio`).
En instalaciones existentes que aún carezcan de ella, corresponde la migración 038
mediante el procedimiento ordinario de actualización y sus precondiciones; esta
sincronización no aplica migraciones ni modifica configuración automáticamente.
Para bases existentes nacidas desde la línea base histórica (`22a1043`), la cadena
completa `001–035`, el registro operativo `schema_migrations`, el respaldo lógico completo
y la recuperación ante fallo parcial de DDL quedaron validados en servidor MySQL 8.4.3
desechable; su ejecución sobre una base productiva sigue requiriendo ventana autorizada
e inspección previa del estado real.

## Comprobar una instalación nueva aislada

En Windows, con PHP y `pdo_mysql` disponibles y el ejecutable autorizado presente,
ejecute únicamente en un entorno desechable:

```text
php tests/mysql-fresh-install-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
```

La fábrica pública crea una base vacía y carga el esquema consolidado en un servidor
propio; una copia temporal del esquema y la fábrica mantiene su almacenamiento fuera
del árbol de trabajo. La prueba consulta columnas, claves únicas y foráneas de cuentas,
reaperturas anuales y baja de infantes, y triggers de reapertura. No crea cuentas ni
prueba flujos completos de la aplicación. Exige los argumentos exactos y no selecciona
otro servidor. Compruebe `FRESH_SCHEMA_CONTRACTS ok`, `OWNED_PROCESS_STOPPED yes`,
`OWNED_CLEANUP yes` y salida con código 0. Si aparece `MIRROR_RETAINED` o falla la
limpieza, conserve la evidencia e investigue el residuo antes de continuar.

**Evidencia observada:** la ejecución aislada del comando terminó con código 0 y
`FRESH_SCHEMA_CONTRACTS ok`: siete grupos de columnas, tres claves únicas, seis
claves foráneas y dos triggers de reapertura. La fábrica informó identidad propia,
`OWNED_PROCESS_STOPPED yes` y `OWNED_CLEANUP yes`; no informó `MIRROR_RETAINED`.
Estas consultas comprueban metadatos, no el funcionamiento de los triggers ni los
flujos completos de la aplicación.

## Antes de actualizar una base existente

1. Identifique la versión real del esquema, su línea base y qué migraciones se aplicaron;
   no suponga que existe un registro fiable de migraciones.
2. Obtenga una copia de seguridad verificada y ensaye cualquier plan propuesto en una
   copia desechable de esa línea base, con una ventana y autorización independientes.
3. Determine y valide el orden y la compatibilidad de los cambios pendientes, así como
   la recuperación ante fallos, antes de definir un comando de actualización.

Una reaplicación histórica observada sobre el esquema consolidado completó 001 y 002,
pero 003 falló por la columna duplicada `tipo_novedad`. Esa observación no demuestra
el historial de una base existente ni valida una actualización. No omita migraciones
ni elimine columnas para forzar el resultado. No se volvió a ejecutar esa prueba aquí.

## Prototipo de recuperación aislada

El trabajo 26 del responsable terminó con código 0 en ocho segundos: pasaron los
seis marcadores de la prueba `tests/migration-007-vacante-72hs-disposable.php` y se
confirmaron identidad, parada y limpieza propias. El fallo sintético se inyectó tras
el primer ALTER en una copia instrumentada, no en la migración original. ROLLBACK
no deshizo el DDL; se verificó la instantánea temporal, la paridad tras reconstruir
únicamente la tabla propia y la reaplicación exitosa de la migración original.
La verificación independiente estática no encontró defectos; no hubo ejecución nativa
independiente ni reintento del verificador anterior. No se validaron un respaldo real,
la restauración de toda la base, el procedimiento operativo ni un registro de
migraciones. No se autorizó respaldar una base real; S7 sigue pendiente.

## Evidencia histórica y próximo ensayo

Sí existe un esquema histórico público: en `22a1043d7281983843132ffa452fbb9f5a25d3c1`
(2026-11-10), `database/schema.sql` ya define `aviso_inasistencia`, pero no contiene
`parametro_sistema` ni `tipo_novedad`. La migración
`database/migrations/001_system_settings.sql`, incorporada en
`b3f3864137e9e0b1fbee706c35e741317f3ab769` el mismo día, crea
`parametro_sistema` si no existe e inserta el registro id 1; según la comparación
histórica, ese cambio no modificó `database/schema.sql`.

El `database/schema.sql` del padre de `c11fe351f499f728b8b953e595ff2bcac0170c30`
tampoco contiene `tipo_novedad`. En ese commit (2026-11-14),
`database/migrations/003_aviso_inasistencia.sql` incorpora esa columna; otras
migraciones añadidas allí también alteran o crean estructuras. Esto explica la
incompatibilidad observada al reaplicar 003 sobre el esquema consolidado, pero no
prueba que toda la secuencia 001–015 sea una actualización coherente desde el primer
esquema: podría incluir cambios de puesta al día respecto de distintas instantáneas.
Una búsqueda acotada en `database` de nombres habituales de registro de migraciones
no identificó tal registro; no demuestra que nunca haya existido.

El esquema de `22a1043` es una línea base histórica candidata. Se validó de forma
aislada desde ese esquema hasta las migraciones 001 de `b3f3864`, 002 y 003:

```text
php tests/mysql-historical-first-step-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
```

Carga el esquema y 001 desde sus objetos Git exactos, comprueba la ausencia previa,
la fila predeterminada, restricciones y una reaplicación sin cambios. Exige servidor
propio, salida 0, `HISTORICAL_FIRST_STEP_CONTRACTS ok`, `HISTORICAL_FIRST_STEP_REPEAT ok`,
`OWNED_PROCESS_STOPPED yes` y `OWNED_CLEANUP yes`, sin `MIRROR_RETAINED`.
El primer intento terminó con código 1: MySQL rechazó un CHECK con `HY000`/3819,
pero la prueba solo aceptaba SQLSTATE 23. Se informó identidad y limpieza propias.
Tras corregir la clasificación, la ejecución terminó con código 0 e informó
`OWNED_ROOT_CREATED yes`, `OWNED_IDENTITY yes`, `HISTORICAL_FIRST_STEP_DEFAULT ok`,
`HISTORICAL_FIRST_STEP_CONSTRAINTS ok`, `HISTORICAL_FIRST_STEP_REPEAT ok`,
`HISTORICAL_FIRST_STEP_CONTRACTS ok`, `OWNED_PROCESS_STOPPED yes` y
`OWNED_CLEANUP yes`, sin `MIRROR_RETAINED`.

La prueba ahora incluye también el ensayo de 002 desde el objeto público
`09b1931fa5f7e6bcf189589e55f9e391d75ffb08`: cambia `pin_fichaje` de
`CHAR(4) NOT NULL` a `VARCHAR(255) NOT NULL`. Inserta personal sintético sin
cuentas, comprueba la conservación de una fila con PIN anterior al aplicar 002,
y después inserta un hash sintético y comprueba ambas filas y la configuración
tras reaplicar. Verifica el hash con `password_verify` sin imprimir valores.
La ejecución aislada de esta extensión terminó con código 0 e informó
`OWNED_ROOT_CREATED yes`, `OWNED_IDENTITY yes`, `HISTORICAL_FIRST_STEP_DEFAULT ok`,
`HISTORICAL_FIRST_STEP_CONSTRAINTS ok`, `HISTORICAL_FIRST_STEP_REPEAT ok`,
`HISTORICAL_FIRST_STEP_CONTRACTS ok`, `HISTORICAL_SECOND_STEP_CONTRACTS ok`,
`OWNED_PROCESS_STOPPED yes` y `OWNED_CLEANUP yes`, sin `MIRROR_RETAINED`.
El ensayo de 003 usa exclusivamente el blob histórico
`ee3c8894e87775c3c858b32e782fff19b7ac7e87`, con avisos sintéticos y su
auxiliar existente. La ejecución aislada desde el esquema histórico, tras 001 y 002,
terminó con código 0 e informó `OWNED_IDENTITY yes`, los cuatro resultados de 001,
`HISTORICAL_SECOND_STEP_CONTRACTS ok`, `HISTORICAL_THIRD_STEP_CONTRACTS ok`,
`OWNED_PROCESS_STOPPED yes` y `OWNED_CLEANUP yes`. Comprueba siete columnas nuevas,
claves y datos existentes, valores predeterminados y restricciones. La primera
aplicación de 003 tuvo éxito; la segunda produjo el error esperado de columna
duplicada sin cambiar las filas. Esto es distinto del fallo previo al aplicar 003
sobre el esquema consolidado. Las migraciones históricas no son en general
reaplicables. No valida 007–035 ni una actualización real.

**004–006: runtime MET en el grupo aislado; S6 completo sigue pendiente.**
El ensayo carga los blobs históricos
`608b048700997a208f5351cbdd676417cd1b6448` (004),
`e9fa6d6cd74eaab5fe1e0f45269c6552b8ad38ef` (005) y
`2bb2e9b9b83841cc8acf64acee7cc497348e4a16` (006), tras 001–003,
con dependencias sintéticas. 004 y 005 son `CREATE TABLE` sin protección de
reaplicación: al repetirlas se comprobó `42S01`/1050. 006 añade una columna sin
protección y al repetirla se comprobó `42S21`/1060. El trabajo 22 del responsable
terminó con código 0 en 8 segundos e informó todos los marcadores 001–006, incluida
`HISTORICAL_004_006_CONTRACTS ok`, `OWNED_IDENTITY yes`,
`OWNED_PROCESS_STOPPED yes` y `OWNED_CLEANUP yes`. La verificación independiente
consideró cumplido el bloque funcional acotado, pero señaló una brecha de metadatos.
El trabajo 23 del responsable terminó con código 0 en 8 segundos, con todos los
marcadores de contratos 001–006, identidad, parada y limpieza propias. Pasaron las
comprobaciones ampliadas: tipos, nulabilidad y valores predeterminados de columnas;
índice histórico ordenado; claves foráneas con origen y destino exactos; token
`CHAR(64)` ASCII binario y único; y motores. También pasaron las restricciones,
conservación de datos existentes y rechazos sin cambios en las reaplicaciones no
reentrantes. La verificación independiente cerró estáticamente la brecha P1.
El ensayo acotado de 007 y el prototipo de recuperación sintética pasaron después;
quedan pendientes 008–035. Esto no cumple S6 en su totalidad ni
autoriza aplicar estas migraciones a una base existente.
La validación posterior debe comparar los requisitos y resultados de cada migración
y las diferencias finales con el esquema consolidado.

## Procedimiento operativo de respaldo, registro, actualización y recuperación (S7 / T5)

### 1. Cómo identificar el estado de una base existente

Antes de aplicar cualquier archivo de `database/migrations/`, inspeccione la base
objetivo en modo solo lectura para determinar si proviene de `database/schema.sql`
(instalación consolidada), de la línea base histórica (`22a1043`) o de un punto
intermedio:

```sql
-- 1) Verificar si existe el registro operativo de migraciones
SELECT TABLE_NAME FROM information_schema.tables
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'schema_migrations';

-- 2) Inventario completo de tablas, vistas, triggers y rutinas
SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.tables
WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME;

SELECT TRIGGER_NAME, EVENT_OBJECT_TABLE, ACTION_TIMING, EVENT_MANIPULATION
FROM information_schema.triggers
WHERE TRIGGER_SCHEMA = DATABASE() ORDER BY TRIGGER_NAME;

SELECT ROUTINE_NAME, ROUTINE_TYPE FROM information_schema.routines
WHERE ROUTINE_SCHEMA = DATABASE() ORDER BY ROUTINE_NAME;

-- 3) Sondas clave de versión del esquema (001, 003, 016, 018, 024, 025, 027, 030, 034, 035)
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, COLUMN_DEFAULT
FROM information_schema.columns
WHERE TABLE_SCHEMA = DATABASE()
  AND (
    (TABLE_NAME = 'parametro_sistema' AND COLUMN_NAME IN ('vacante_horas','alerta_seguro_dias','ia_modelo'))
    OR (TABLE_NAME = 'aviso_inasistencia' AND COLUMN_NAME = 'tipo_novedad')
    OR (TABLE_NAME = 'alerta_sistema' AND COLUMN_NAME IN ('tipo_alerta','id_infante_apto','alerta_omision_pendiente','id_jornada'))
    OR (TABLE_NAME = 'matricula' AND COLUMN_NAME = 'motivo_baja')
    OR (TABLE_NAME = 'personal_voluntario' AND COLUMN_NAME = 'pin_hash')
    OR (TABLE_NAME = 'memoria_anual_ia' AND COLUMN_NAME IN ('motivo_descarte','tipo_plantilla'))
  )
ORDER BY TABLE_NAME, COLUMN_NAME;
```

* Si `database/schema.sql` consolidado ya fue cargado como instalación nueva, **no reaplique `001–035`**: registre directamente la línea base en `schema_migrations`.
* Si existen columnas parciales de una migración no reentrante (p. ej. `003`, `004–006`, `008–012`, `019–027`, `032–033`), detenga el proceso y reconcilie contra una copia desechable antes de operar.

### 2. Cómo registrar las migraciones aplicadas (`schema_migrations`)

Cree la tabla de registro operativo una sola vez antes de comenzar una ventana de
actualización:

```sql
CREATE TABLE IF NOT EXISTS `schema_migrations` (
  `version` varchar(120) NOT NULL,
  `checksum_sha256` char(64) NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
```

* Por cada archivo `database/migrations/NNN_*.sql` aplicado con éxito, registre su nombre exacto en `version` y su hash SHA-256 en `checksum_sha256`.
* Nunca ejecute un archivo que ya figure en `schema_migrations` (salvo migraciones explícitamente idempotentes auditadas como `028`, `029`, `030`, `031`, `034`, `035`).
* En una base ya instalada desde el esquema consolidado, siembre las 35 filas en `schema_migrations` únicamente tras confirmar por `information_schema` que los objetos correspondientes ya existen.

### 3. Qué respaldo realizar y cómo verificar su restauración

Antes de ejecutar cualquier DDL en una ventana autorizada, genere un respaldo lógico
completo consistente (incluyendo rutinas, triggers y eventos):

```sh
mysqldump --host=127.0.0.1 --port=<PUERTO> --user=<USUARIO> -p \
  --single-transaction --routines --triggers --events --set-gtid-purged=OFF \
  <NOMBRE_BD> > backup_sgiel_YYYYMMDD_HHMM.sql
```

Verificación obligatoria del respaldo **antes** de tocar la base real:

1. Calcule y archive el hash SHA-256 del archivo `.sql` (`certutil -hashfile backup_sgiel_YYYYMMDD_HHMM.sql SHA256` en Windows o `sha256sum` en Linux) y verifique tamaño no nulo y ausencia de errores en `stderr`.
2. Restaure el archivo en una **base temporal desechable** (`CREATE DATABASE sgiel_verify_restore; mysql ... sgiel_verify_restore < backup_sgiel_YYYYMMDD_HHMM.sql`).
3. Compare conteo de tablas, vistas, triggers (`information_schema`) y conteo de filas de tablas críticas (`usuario`, `personal_voluntario`, `infante`, `matricula`, `poliza_seguro`, `log_auditoria`, `memoria_anual_ia`) entre origen y restauración temporal; luego elimine la base temporal.

### 4. Qué hacer si una migración falla parcialmente

En MySQL 8.4, las sentencias DDL (`CREATE`, `ALTER`, `DROP`) provocan **commit implícito**:
un `ROLLBACK` **no revierte** columnas, tablas o triggers ya modificados antes del punto
de error.

Ante cualquier fallo parcial durante una migración:

1. **Detenga de inmediato** la cadena de migraciones; no intente "saltear" el archivo fallido ni borrar columnas manualmente a ciegas.
2. **Conserve el diagnóstico**: capture el archivo exacto, el número de sentencia, `SQLSTATE`, código de error MySQL y salida de `information_schema`.
3. **Restaure la base completa** desde el respaldo verificado del paso 3 sobre un esquema limpio recreado:
   ```sql
   DROP DATABASE <NOMBRE_BD>;
   CREATE DATABASE <NOMBRE_BD> CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
   ```
   ```sh
   mysql --host=127.0.0.1 --port=<PUERTO> --user=<USUARIO> -p <NOMBRE_BD> < backup_sgiel_YYYYMMDD_HHMM.sql
   ```
4. Verifique la paridad completa (tablas, vistas, triggers y filas) y confirme que `schema_migrations` refleja el estado previo al intento fallido.
5. Corrija la precondición o el entorno y valide nuevamente en un servidor desechable antes de programar un nuevo intento.

### 5. Qué comprobaciones ejecutar después de actualizar o restaurar

1. **Integridad del registro:** confirmar `COUNT(*) = 35` en `schema_migrations` y coincidencia de todos los `checksum_sha256`.
2. **Higiene de procedimientos auxiliares:** eliminar rutinas temporales heredadas si quedaron presentes (`DROP PROCEDURE IF EXISTS sgiel_migrate_007`, `014`, `015`, `016`, `018`).
3. **Integridad referencial y metadatos:** verificar `SELECT @@foreign_key_checks = 1`, inventario esperado de tablas/vistas (incluyendo `certificado_apto_fisico`) y triggers (18 triggers incluyendo inmutabilidad de auditoría, pólizas, asistencias, asignaciones, liquidaciones, reaperturas y retiros).
4. **Inmutabilidad RF-08 (Ley 25.326):** confirmar que un intento controlado de `DELETE` sobre `log_auditoria` es rechazado por `trg_log_auditoria_no_delete` (`SQLSTATE 45000`, errno `1644`).
5. **Parámetros y datos clave:** verificar `parametro_sistema` (`id = 1`, `vacante_horas`, `alerta_seguro_dias`, `ia_modelo = 'llama3.1:8b'`), ausencia de la columna huérfana `personal_voluntario.pin_hash` y prueba funcional de inicio de sesión y vistas principales.

## Evidencia observada de grupos 019–035, cadena completa 001–035 y restauración completa (T4 / T5)

Todas las validaciones siguientes se ejecutaron en servidores MySQL 8.4.3 desechables
propios (puerto dinámico `!= 3306`, sin tocar bases de aplicación ni configuración privada):

* **019–021 (histórico):** `php tests/mysql-history-native.php --historical-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe` — salida `0` (`HISTORICAL_PARENTS_AND_NO_BACKFILL ok`, `HISTORICAL_VALID_APPEND ok`, `HISTORICAL_IMMUTABILITY ok`). Ver `docs/evidencias/migrations-019-021-historical.md`.
* **022–027:** `php tests/migrations-022-027-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe` — salida `0` (`MIGRATION_022 ok` a `MIGRATION_027 ok`). Ver `docs/evidencias/migrations-022-027-disposable.md`.
* **028–035:** `php tests/migrations-028-035-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe` — salida `0` (`MIGRATION_028 ok` a `MIGRATION_035 ok`, incluyendo `031` con `synced=15 repeat_delta=0`). Ver `docs/evidencias/migrations-028-035-disposable.md`.
* **Cadena completa 001–035 + respaldo `mysqldump` + fallo DDL parcial + restauración completa `mysql`:** `php tests/mysql-full-chain-and-restore-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe` — salida `0` (`FULL_CHAIN_001_035_REPLAY ok (35/35 migrations + ledger)`, `WHOLE_DB_BACKUP ok (bytes=91963)`, `PARTIAL_DDL_FAILURE_OBSERVED ok`, `WHOLE_DB_RESTORE_PARITY ok (tables=40 triggers=18)`, `OWNED_PROCESS_STOPPED yes`, `OWNED_CLEANUP yes`). Ver `docs/evidencias/mysql-full-chain-and-restore-disposable.md`.
