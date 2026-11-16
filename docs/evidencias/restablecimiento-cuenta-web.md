# Restablecimiento de cuenta web: implementación parcial

La implementación existe, pero **no está aprobada ni desplegada**. El autor obtuvo 31 comprobaciones de restablecimiento y 37 de kiosco; la regresión de tutor falló en la preparación de su fixture. No hay nueva prueba de ejecución en esta actualización.

## Alcance implementado

La Directora activa puede restablecer una cuenta activa vinculada a personal activo. La credencial temporal aleatoria se muestra en una respuesta sin caché y requiere entrega por canal seguro y cambio al ingresar. El PIN de fichaje es independiente. El restablecimiento propio cierra la sesión tras emitir la credencial.

La actualización y el evento de auditoría se confirman juntos, sin credenciales en auditoría. Las sesiones web se vinculan al hash vigente mediante un resumen SHA-256 conservado en servidor. Las sesiones anteriores dejarán de ser válidas en su próxima solicitud al sistema: `AuthMiddleware` comprueba el vínculo, destruye la sesión si ya no coincide y redirige al inicio de sesión. No se fuerza un cierre inmediato en los navegadores abiertos. Tampoco hay rotación anual automática ni recuperación sin servidor.

## Pruebas y riesgos pendientes

- La regresión `tests/tutor-registration.php` terminó con código 255 en `guest redirected`. El diagnóstico independiente de solo lectura atribuye el fallo a la copia aislada: bootstrap requiere el modelo y controlador `PersonnelWebAccountReset`, ausentes de esa lista. El test genera su propio `config/Database`. No se ejecutó de nuevo.
- Faltan pruebas de restablecimiento propio, visibilidad real de auditoría y concurrencia. El análisis independiente señala ausencia de compare-and-swap/transacción y revalidación del actor como riesgo de código. No se afirma que dos reinicios secuenciales sean siempre un fallo: el último puede legítimamente prevalecer.
- Verificar autorización al iniciar la petición deja una ventana limitada; una semántica estricta requiere bloquear al actor durante la operación. La seguridad y el comportamiento concurrente siguen sin demostrar.
- La corrección agrupada anterior ya fue utilizada; esta actualización no concede presupuesto adicional ni reintentos.

## Despliegue

`database/migrations/006_usuario_password_change.sql` está preparada, **no aplicada**. Antes de habilitar la función deben validarse respaldo y permisos efectivos de actualización y auditoría y aplicarse administrativamente la migración. Sin la columna, el restablecimiento falla cerrado; el inicio normal anterior sigue funcionando. No se afirma aprobación de revisión ni despliegue.

El cambio de contraseña exige valor no vacío, distinto del temporal, confirmado y de hasta 72 bytes para evitar truncamiento bcrypt. No se afirma cumplimiento de una norma externa. Ver [seguimiento canónico](../../odd/tasks/post-skeleton-completion.md) y [dependencias técnicas](pendientes-tecnicos.md).
