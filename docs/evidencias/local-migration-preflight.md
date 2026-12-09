# Preflight local de migraciones — checkpoint

## Resultado posterior — 041–046 local

El reporte humano externo de Antigravity indica que 041–046 se aplicaron localmente con configuración privada de operador dedicado y DML mínimo para la aplicación; también informa respaldo previo y restauración aislada. La restauración es reporte humano: no se repitió ni se verificó independientemente. El responsable comprobó independientemente tamaño y SHA-256 de los archivos privados ignorados: previo 485358 bytes, `73e56f4aca28a8f2abee6e3623dc6d67be044fc1e547fa6a1d320ce5ab1cd359`; posterior 496840 bytes, `5f66d44fc43c928540b8c0012865868a45c61c0c07e6f8abb94eada5c36ba14d`. No se leen ni incorporan sus contenidos ni configuración privada al repositorio.

El responsable ejecutó `storage/backups/verify-local-migrations.php --operator`: salida final 0, `Metadata checks passed.`; seis tablas InnoDB con todas las columnas e índices esperados, 11 claves foráneas y cuatro triggers de inmutabilidad. Con operador observó 49 tablas BASE y una vista (50 objetos), 402 columnas visibles y 22 triggers; con aplicación, 47 tablas BASE, 396 columnas y cero triggers visibles. La aplicación pasó `SELECT 1 ... LIMIT 0` sobre cada una de las seis tablas. Estas diferencias son de visibilidad; no exigir el mismo conteo a todos los roles ni inferir ausencia desde metadatos no visibles.

Historia de auditoría preservada: la primera auditoría con aplicación falló por visibilidad de claves foráneas y triggers. La primera con operador encontró 11 acciones esperadas `RESTRICT` pero observadas `NO ACTION`, con todos los mapeos exactos. Las fuentes 041–046 omiten cláusulas ON; el [manual oficial MySQL 8.4](https://dev.mysql.com/doc/refman/8.4/en/create-table-foreign-keys.html) dice: “For an ON DELETE or ON UPDATE that is not specified, the default action is always NO ACTION.” Se corrigió la expectativa del helper, no el esquema ni el contrato de DB; la auditoría final con operador pasó.

`schema_migrations` está ausente: no inventar historial ni reproducir migraciones. `log_bin_trust_function_creators` global es false. Esta evidencia cierra únicamente el prerrequisito local de migraciones 041–046, no la aceptación global, despliegue ni aprobación nativa; 025 y 039 no fueron verificadas en este alcance. Durante la verificación del responsable no hubo escrituras DB. No hay prueba independiente de GRANT ni ACL, aparte de que los respaldos están ignorados por Git.

## Estado y límites históricos anteriores

Las migraciones locales no se han aplicado. No existe un respaldo válido: el helper local ignorado `storage/backups/prepare-local-backup.php` comprobó la creación privada y las ACL, pero dos intentos de `mysqldump` terminaron con exit 2. En el primero se descartó stderr; en el segundo el clasificador informó `UNKNOWN`, errno 0. Los archivos parciales de respaldo permanecen privados e ignorados; no abrirlos, listar su contenido ni incluirlos en Git.

El diagnóstico de solo lectura `--diagnose` y la autoprueba del clasificador `--self-test` terminaron con exit 0; esta última cubrió seis casos sintéticos. Cliente MySQL 8.4.3 y servidor 8.4.3.0. Los indicadores aproximados de `SHOW GRANTS` señalaron SELECT 1 y SHOW_VIEW, TRIGGER, EVENT, SHOW_ROUTINE, PROCESS, RELOAD, LOCK_TABLES, CREATE, ALTER y REFERENCES 0; rutinas, triggers y eventos visibles: 0. Estos indicadores no prueban exhaustivamente los privilegios efectivos y **no se ha establecido de forma determinista la causa raíz del fallo del respaldo**.

La inspección inicial de metadatos de solo lectura observó 42 tablas, 359 columnas y 106 índices; el ledger estaba ausente, 025 presente y 041–046 ausentes. El trigger 039 no era visible: esto no demuestra que esté ausente. No inferir desde esta inspección que el esquema esté listo para migrar.

## Siguiente paso histórico: intervención DBA

Solicitar a la persona DBA que verifique los privilegios efectivos sobre el destino local y proporcione internamente una conexión permitida para respaldo y migración. No compartir contraseñas por chat. No se propone SQL GRANT concreto: se desconocen la identidad y el alcance apropiados. No usar root alternativo, otorgar privilegios, crear credenciales nuevas ni ejecutar DDL como solución improvisada. No volver a intentar automáticamente el respaldo sin reparar primero el problema; antes de migrar se necesita un respaldo válido y la preparación pertinente.

El responsable puede cargar la configuración internamente cuando corresponda; las restricciones aplicables al rol de los workers no constituyen una prohibición general de herramientas para el responsable. En aquel momento esta nota no acreditaba respaldo válido, migraciones aplicadas ni despliegue; el resultado posterior está documentado arriba.
