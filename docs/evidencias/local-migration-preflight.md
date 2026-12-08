# Preflight local de migraciones — checkpoint

## Estado y límites

Las migraciones locales no se han aplicado. No existe un respaldo válido: el helper local ignorado `storage/backups/prepare-local-backup.php` comprobó la creación privada y las ACL, pero dos intentos de `mysqldump` terminaron con exit 2. En el primero se descartó stderr; en el segundo el clasificador informó `UNKNOWN`, errno 0. Los archivos parciales de respaldo permanecen privados e ignorados; no abrirlos, listar su contenido ni incluirlos en Git.

El diagnóstico de solo lectura `--diagnose` y la autoprueba del clasificador `--self-test` terminaron con exit 0; esta última cubrió seis casos sintéticos. Cliente MySQL 8.4.3 y servidor 8.4.3.0. Los indicadores aproximados de `SHOW GRANTS` señalaron SELECT 1 y SHOW_VIEW, TRIGGER, EVENT, SHOW_ROUTINE, PROCESS, RELOAD, LOCK_TABLES, CREATE, ALTER y REFERENCES 0; rutinas, triggers y eventos visibles: 0. Estos indicadores no prueban exhaustivamente los privilegios efectivos y **no se ha establecido de forma determinista la causa raíz del fallo del respaldo**.

La inspección inicial de metadatos de solo lectura observó 42 tablas, 359 columnas y 106 índices; el ledger estaba ausente, 025 presente y 041–046 ausentes. El trigger 039 no era visible: esto no demuestra que esté ausente. No inferir desde esta inspección que el esquema esté listo para migrar.

## Siguiente paso: intervención DBA

Solicitar a la persona DBA que verifique los privilegios efectivos sobre el destino local y proporcione internamente una conexión permitida para respaldo y migración. No compartir contraseñas por chat. No se propone SQL GRANT concreto: se desconocen la identidad y el alcance apropiados. No usar root alternativo, otorgar privilegios, crear credenciales nuevas ni ejecutar DDL como solución improvisada. No volver a intentar automáticamente el respaldo sin reparar primero el problema; antes de migrar se necesita un respaldo válido y la preparación pertinente.

El responsable puede cargar la configuración internamente cuando corresponda; las restricciones aplicables al rol de los workers no constituyen una prohibición general de herramientas para el responsable. Esta nota no acredita un respaldo válido, migraciones aplicadas ni despliegue.
