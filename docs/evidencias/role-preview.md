# Vista de rol — evidencia y límites

El veredicto final independiente, en entorno aislado, observó **S1, S2 y S3 MET**. El controlador observó el trabajo final 2 con salida 0; registro: `C:/Users/naila/AppData/Local/Temp/gpk1KZjv/gentle-jobs-o8IYpt/job-2.log`. La evaluación nativa del controlador (riesgo alto 2) no pudo realizarse por el directorio `odd/` no seguido preexistente; no hay linaje ni aprobación nativa, y no se hicieron reintentos ni limpieza.

## Comprobaciones observadas y reproducción

Desde la raíz del proyecto, con PHP CLI y PDO SQLite disponibles:

| Comando | Resultado observado por el controlador en el trabajo final 2 |
| --- | --- |
| `php tests/role-preview-session.php` | 32 PASS; incluye 12 comparaciones de autorización sin previsualización. |
| `php tests/role-preview-ui.php` | 20 PASS, 0 fallas. |
| `php tests/infant-attendance.php` | 16 PASS. |
| `php tests/medical-privacy-cu28.php` | 29 PASS. |

Para reproducir la comprobación sintáctica S3, ejecutar `php -l <archivo>` para cada archivo PHP del listado de implementación y pruebas de abajo. El controlador observó 17 comprobaciones `php -l` PASS en el trabajo final 2; esta documentación no afirma una nueva ejecución ahora. Los adaptadores usan datos sintéticos y SQLite temporal; el adaptador de sesión no ejecuta el dispatcher productivo. No se probaron cuentas reales ni una base de datos real, navegador real o concurrencia MySQL. Tampoco se afirma una comparación diferencial completa de todos los consumidores.

## Alcance y decisiones

Se retiran los bloqueos previos que exigían limitar la consulta preventiva a la sala o eliminar el efecto global de comedor. La consulta preventiva mínima abarca todos los infantes autorizados: identidad mínima y datos preventivos, sin legajo ni diagnósticos sensibles. La restricción de sala y turno asignados corresponde a asistencia. Las órdenes globales de comedor siguen calculándose y persistiendo como efecto de dominio, pero el mensaje de éxito auxiliar no revela totales globales.

## Archivos con cambios de vista de rol

Este listado identifica superficies tocadas por la funcionalidad, no atribuye a ella todos los cambios de archivos compartidos. El árbol ya contiene cambios mezclados y no se estableció una línea base exacta del parche de esta tarea.

- Sesión, autorización y conexión: `middleware/RolePreview.php`, `middleware/AuthMiddleware.php`, `controllers/RolePreviewController.php`, `config/bootstrap.php`, `config/routes.php`, `index.php`.
- Interfaz y operación: `views/layout/header.php`, `views/layout/nav.php`, `controllers/DashboardController.php`, `views/dashboard/auxiliary.php`, `controllers/PreventiveHealthController.php`, `views/medical/preventive-list.php`, `controllers/AttendanceController.php`, `models/InfantAttendance.php`.
- Pruebas específicas: `tests/role-preview-session.php`, `tests/role-preview-ui.php`, `tests/fixtures/role-preview-router.php`.
- Cierre documental: `odd/tasks/role-preview.md`, `docs/evidencias/role-preview.md`.

Hay cambios preexistentes mezclados en `index.php`, rutas, bootstrap, navegación y modelo, entre otros; no se incluyen cambios ajenos de dashboard, estilos u otras superficies por aparecer en el árbol. Los commits seguros por unidad siguen pendientes: no se hizo stage masivo para completar el registro ni push.

## Prueba manual pendiente con una cuenta autorizada

1. Iniciar sesión como Directora autorizada y seleccionar **Auxiliar de Sala**. Confirmar la cápsula ámbar, el inicio y accesos auxiliares, sin módulos de administración.
2. Sin salir de la vista auxiliar, abrir directamente una URL exclusiva de Directora, por ejemplo `/auditoria`, bajo la ruta base de la instalación. Debe responder **403**.
3. Elegir **Volver a Directora** y confirmar que regresa la navegación de Directora.

Estos son pasos propuestos, no evidencia de ejecución con una cuenta real.
