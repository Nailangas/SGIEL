# Instalación nueva y actualización de MySQL

Una instalación nueva usa `database/schema.sql`, el esquema consolidado. No aplique
las migraciones históricas encima de ese esquema como si fueran una instalación nueva.
La actualización de una base existente todavía **no tiene un procedimiento ejecutable
validado**: primero hay que establecer su línea base e historial de migraciones.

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
y las diferencias finales con el esquema consolidado. Deben investigarse las dependencias, los fallos y la
recuperación antes de declarar una cadena ejecutable; no se ha validado esa cadena
para bases existentes.
