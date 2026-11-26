# T7 — estados de edición de tutor: inspección previa

Alcance S3, inspección de fuente únicamente; sin ejecución funcional ni cierre de T7.

- `tests/tutor-edit-contract.php` usa CGI y SQLite sintético sin ejecutar bootstrap completo, pero su bloque `finally` elimina la base, la sesión y el directorio del fixture. No se ejecutó porque esta delegación exige conservar la evidencia temporal. Sus snapshots leen tablas internas, por lo que tampoco demuestran por sí solos preservación mediante interfaz pública.
- `tests/tutor-registration.php` construye un servidor con copia de `index.php` y bootstrap completo; queda excluido por el alcance delegado y no se ejecutó.
- `controllers/TutorEditingController.php` contiene ramas GET de formulario, identificador inválido y tutor inexistente, además de POST con redirección y validación 422 de texto plano. Esto es observación estática, no evidencia de respuesta HTTP ni incumplimiento UX demostrado.
- `models/TutorEditing.php` contiene transacción y auditoría para cambios efectivos; su conservación y rollback no se ejecutaron aquí. `views/tutors/edit.php` contiene formulario precargado y botón Guardar; no acredita navegador, carga, aviso de cambios sin guardar ni visualización responsive.
- La política de Directora activa y roles de ruta requiere analizarse por capas; no se concluye defecto ni se propone cambiar autorización.

## Ejecución sintética acotada posterior (histórica, solo bytes anteriores)

La modificación posterior del harness agrega `finally` para cerrar pipes aún abiertos y el proceso CGI también ante excepción; conserva fixtures y logs. No se ejecutó funcionalmente la versión modificada: GREEN no observado, falta prueba runtime autorizada y no se reinicia el límite de una ejecución. La salida y lint siguientes corresponden solo a los bytes anteriores. Referencias contextuales: https://www.php.net/manual/en/function.proc-open.php y https://playwright.dev/docs/test-isolation (sin invocar herramientas nuevas).

`php -l tests/tutor-state-isolated-contract.php`: exit 0, stdout `No syntax errors detected in tests/tutor-state-isolated-contract.php`, stderr vacío.

`php tests/tutor-state-isolated-contract.php`: una ejecución, exit 0, stderr vacío. Stdout exacto:

```text
FIXTURE C:\Users\naila\AppData\Local\Temp\gpk1KZjv\ga69O1jR/sgiel-tutor-state-3e465043a8f801ec
PASS GET edit prefilled, CSRF and read-only
PASS GET missing exact response and fixture/counters unchanged
PASS GET empty exact response and fixture/counters unchanged
PASS GET invalid exact response and fixture/counters unchanged
PASS GET not found exact response and fixture/counters unchanged
PASS POST success exact redirect and empty body
PASS success audit exact changed values and actor
PASS success preserves other fixture rows and adds one audit counter
PASS GET shows persisted edit without writes
PASS POST blank name exact 422 and fixture/counters unchanged
PASS POST duplicate DNI exact 422 and fixture/counters unchanged
PASS POST invalid phone exact 422 and fixture/counters unchanged
PASS POST invalid CSRF exact 403 and fixture/counters unchanged
CHECKS 13 FAILURES 0
```

CGI invoca directamente controlador, modelo y política reales con SQLite sintético y helpers extraídos como texto; no ejecuta bootstrap/index ni dispatcher o middleware. Los rechazos comparan todas las filas de las tres tablas del fixture y `sqlite_sequence`, no una captura exclusivamente pública; la sesión se recrea en cada solicitud y no se prueba su persistencia. Los logs CGI por solicitud y la base sintética quedan en el directorio mostrado, sin limpieza. No se inspeccionó navegador, feedback interactivo, roles de ruta, producción, MySQL, concurrencia ni rollback inyectado. El cuerpo 422 es comportamiento observado, no defecto UX demostrado. T7 continúa parcial; no implica cierre integral S3.
