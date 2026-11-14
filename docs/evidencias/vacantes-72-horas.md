# Vacantes: plazo configurable

S35 aclara S34: 72 horas es el valor por defecto; la Directora activa puede modificarlo de 1 a 9999 horas mediante escritura protegida con CSRF; un valor personalizado como 120 sigue siendo válido y no se sobrescribe siempre con 72. Las promociones nuevas guardan un vencimiento explícito que no cambia al editar el parámetro. El código requiere `fecha_hora_vencimiento` y `Expirada`; desplegar sin migración falla. Las fechas explícitas previas se conservan. Para registros antiguos con vencimiento NULL, el cálculo temporal usa el parámetro actual, que no demuestra el plazo histórico: la migración se detiene ante ofertas notificadas en ese estado para que el operador las resuelva antes de desplegar. No se alteró la base real. CU23 y el envío automático no se implementan aquí.

La verificación independiente `mwdwafb9-42-ibiy28` informó 27 PASS de configuración y reservas con exit 0 y stderr 0. Tras el cambio de seguro, `mwdwjs0p-45-hzl6` informó 28 PASS de configuración y 27 de reservas, exit 0 y stderr 0 para reservas. Siguen pendientes la verificación del candidato Git aislado, HTTP y MySQL, la concurrencia real y la revisión RDD nativa; este resultado no acredita despliegue.

## Migración manual pendiente

Solo MySQL 8.4, con respaldo validado y ventana de mantenimiento sin escrituras. No se ejecutó ni probó en MySQL. El operador debe comprobar `SELECT DATABASE()` y, para esa base, ejecutar y revisar:

```sql
SELECT column_name, column_type, is_nullable, column_default FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='lista_espera' AND column_name IN ('estado_espera','fecha_hora_vencimiento_120hs','fecha_hora_vencimiento');
SELECT estado_espera, COUNT(*) FROM lista_espera GROUP BY estado_espera;
SELECT COUNT(*) AS sin_vencimiento FROM lista_espera WHERE estado_espera='Vacante Notificada' AND fecha_hora_vencimiento_120hs IS NULL;
SELECT id, vacante_horas FROM parametro_sistema WHERE id=1;
```

Verificar columna anterior DATETIME nullable default NULL, ausencia de columna nueva, enum exacto anterior y una fila de configuración; revisar los NULL y decidir antes de proceder. La migración valida esas condiciones antes del primer ALTER y detiene estados desconocidos. Cambia solo etiqueta expirada y nombre de columna; conserva el parámetro existente y no borra filas ni modifica fechas, notificaciones o tokens. MySQL confirma DDL implícitamente: no es atómica y no existe rollback transaccional. Si falla, detenerse, inspeccionar estado parcial y restaurar o reconciliar desde respaldo antes de reintentar; un procedimiento residual puede requerir intervención administrativa. Validar conteos y fechas tras la migración antes de iniciar aplicación y cron.
