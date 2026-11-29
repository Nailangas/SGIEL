# Diagnóstico de migraciones descartables

F5, S1/S2. Evidencia comunicada por el padre tras observedjob7; no se repitió la ejecución en este cierre documental.

## Ejecución aislada observada

Invocación exacta:

```text
php tests/mysql-migrations-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
```

Terminó con exit 1 después de 8 s. Inventario: 35 archivos. Se verificaron la raíz propia y la identidad del proceso/servidor. Resultados:

- `001_system_settings` y `002_personnel_pin_hash`: `APPLIED_REAPPLICATION`.
- `003_aviso_inasistencia`: SQLSTATE `42S21`, MySQL `1060`, `Duplicate column name 'tipo_novedad'`.
- `004`–`035`: `NOTRUN`, 32 archivos, tras detenerse en el primer error.

El proceso propio se detuvo y la limpieza propia se completó. No hubo conexión a la base productiva de SGIEL ni se modificó ningún archivo de migración.

## Alcance y bloqueo

La factory `lib/Seed/NativeMysqlFactory.php` carga `database/schema.sql`, un esquema consolidado que ya contiene la columna `tipo_novedad`. Esta reproducción es una comprobación sobre el esquema consolidado, no prueba una actualización histórica; no se ha demostrado una línea base histórica. `database/preflight/mysql_deployment_validation.php` no es reutilizable como ejecutor aislado: apunta al puerto 3306 y su plan explícito 016–017 depende de un respaldo privado; no se leyó ese respaldo ni se ejecutó el preflight.

La lista de auditoría permitida del runner cubre únicamente `001`–`003`, por lo que la cadena completa de 35 archivos no queda certificada ni siquiera si se resuelve `003`. F5 queda parcial y bloqueada a la espera de un plan de línea base; no debilitar controles, omitir archivos ni inventar una actualización. La solicitud del usuario de aplicar no autoriza una corrección DDL a ciegas.
