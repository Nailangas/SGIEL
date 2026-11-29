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
