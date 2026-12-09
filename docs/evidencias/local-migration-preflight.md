# Preflight y ejecución local de migraciones — estado resuelto

## Verificación actual de `047`–`048`

El responsable informa que `php storage/backups/verify-local-migrations-047-048.php --operator` terminó con exit 0 y todos los checks PASS, sobre el estado local asociado al commit externo `047048` y base `ea6efe4`. El ledger `schema_migrations` está presente con 8 filas `041`–`048` y SHA-256 coincidentes con los archivos; su ausencia en el preflight anterior fue histórica.

- `047`: columnas, clave primaria, engine y collation verificados. `048`: 24 índices nuevos, índice antiguo `idx_report_attachment_epoch` ausente e identidad única de cobertura presente; 8 FKs verificadas, no las 6 estimadas por el explorador; 2 CHECK enforced y definiciones de `created_at` y `updated_at` de `insurance_incident` verificadas.
- La invocación inicial sin operador salió 1 sin acceder a DB. La primera auditoría con operador solo falló en `updated_at` por el formato real de `EXTRA`, `DEFAULT_GENERATED on update CURRENT_TIMESTAMP`, rechazado por el parser estricto. El writer corrigió el parser puro: RED y GREEN de 10 casos sin cargar secretos; acepta variaciones de mayúsculas, espacios y paréntesis opcionales, y rechaza extras desconocidos o ausencia de update, default, nulabilidad o tipo requeridos. La auditoría final pasó.
- No hubo escrituras SQL, repetición de migraciones ni consultas de registros de datos. No se obtuvo nueva prueba de respaldo o restauración para `048`; la restauración anterior es atribuida al reporte externo, no repetida independientemente. Se conservan los hashes previos y su evidencia; esto no acredita aceptación global.

## Diagnóstico y resolución de permisos

- **Causa raíz del fallo previo de `mysqldump` (exit 2):** la cuenta de aplicación configurada en `config/local.php` (`sgiel_app_8f197b2d@localhost`) carecía de privilegios de metadatos/DDL (`CURRENT_ROLE() = NONE`), fallando con `errno 1142` (`SHOW VIEW command denied` sobre la vista `certificado_apto_fisico`), además de no contar con `TRIGGER`, `SHOW_ROUTINE` ni `EVENT`.
- **Cuenta operadora separada:** se provisionó `sgiel_ops_local@localhost` con credenciales privadas en `config/operator.local.php` (ignorado por Git y protegido con ACL NTFS restringida) y privilegios mínimos:
  - En `sgiel.*`: `SELECT`, `CREATE`, `ALTER`, `INDEX`, `REFERENCES`, `TRIGGER`, `SHOW VIEW`, `EVENT`, más `INSERT`/`UPDATE` exclusivamente sobre `schema_migrations`.
  - Global (`*.*`): únicamente `SHOW_ROUTINE` (requerido por MySQL 8.4 para `mysqldump --routines`). No se otorgaron `RELOAD`, `PROCESS`, `LOCK TABLES` ni `SUPER`.
- **Cuenta de aplicación:** se mantuvo sin privilegios administrativos, agregando únicamente DML mínimo por tabla sobre las 6 tablas nuevas (`041`–`046`).

## Uso de la conexión operadora

Tanto `config/Database.php` como `storage/backups/prepare-local-backup.php` leen primero `SGIEL_DB_HOST`, `SGIEL_DB_PORT`, `SGIEL_DB_NAME`, `SGIEL_DB_USER` y `SGIEL_DB_PASSWORD` desde variables de entorno antes de consultar `config/local.php`.

Para ejecutar respaldos o migraciones con la cuenta operadora sin exponer credenciales en Git ni en argumentos CLI:
- Cargar los valores de `config/operator.local.php` en el entorno del proceso hijo (`proc_open` o variables de sesión en PowerShell) al invocar `php storage/backups/prepare-local-backup.php`.
- Al invocar `mysql.exe`, pasar la contraseña únicamente mediante la variable de entorno `MYSQL_PWD` en el proceso hijo.

## Migraciones aplicadas y respaldos verificados

- **Pre-migración:** respaldo completo verificado en `storage/backups/backup-20261208-235022-73dd3b4144adedd0fa49f6a5/dump.sql` (`485358` bytes, SHA-256 `73e56f4aca28a8f2abee6e3623dc6d67be044fc1e547fa6a1d320ce5ab1cd359`), restaurado en base temporal aislada según reporte externo (`tables=43`, `views=1`, `triggers=18`, `routines=1`); esa restauración no se repitió ni verificó independientemente aquí.
- **Migraciones aplicadas (`041`–`048`):**
  - `041_protected_evidence_attachments.sql` – `046_report_incident_selection.sql`: 6 tablas nuevas, 4 triggers de inmutabilidad y 11 claves foráneas (ejecutado con `log_bin_trust_function_creators = 1` temporalmente y restaurado a `OFF`).
  - `047_schema_migrations_ledger.sql`: tabla `schema_migrations` poblada con los checksums SHA-256 de `041`–`048`.
  - `048_audit_indexes_and_integrity.sql`: eliminación del índice redundante `idx_report_attachment_epoch`, incorporación de índices compuestos operativos/analíticos, claves foráneas faltantes (`asignacion_habitual_sala`, `aviso_inasistencia`, `fichaje_verificacion_token`), `created_at`/`updated_at` en `insurance_incident` y restricciones `CHECK` en `parametro_sistema` y `espacio_formativo`.
- **Post-migración:** respaldo completo verificado en `storage/backups/backup-20261209-024323-e3dda629f0d4431b3e48d8cd/dump.sql` (`501442` bytes, SHA-256 `c2d0e4cb4a6620fc4b02ec42ef8925875c7824d0cca6dd3a855bdc7c1f0b4b80`, `tables=50`, `columns=401`, `visible_triggers=22`).
