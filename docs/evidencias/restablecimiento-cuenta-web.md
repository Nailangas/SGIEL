# Restablecimiento de cuenta web: implementación parcial

La implementación existe, pero **no está aprobada ni desplegada**. El autor obtuvo 31 comprobaciones de restablecimiento y 37 de kiosco; la regresión de tutor falló en la preparación de su fixture. Nueva evidencia acotada del autor: revalidación transaccional del actor, 43 comprobaciones SQLite PASS (detalle abajo); no sustituye aceptación integrada ni revisión independiente.

## Alcance implementado

La Directora activa puede restablecer una cuenta activa vinculada a personal activo. La credencial temporal aleatoria se muestra en una respuesta sin caché y requiere entrega por canal seguro y cambio al ingresar. El PIN de fichaje es independiente. El restablecimiento propio cierra la sesión tras emitir la credencial.

La actualización y el evento de auditoría se confirman juntos, sin credenciales en auditoría. Las sesiones web se vinculan al hash vigente mediante un resumen SHA-256 conservado en servidor. Las sesiones anteriores dejarán de ser válidas en su próxima solicitud al sistema: `AuthMiddleware` comprueba el vínculo, destruye la sesión si ya no coincide y redirige al inicio de sesión. No se fuerza un cierre inmediato en los navegadores abiertos. Tampoco hay rotación anual automática ni recuperación sin servidor.

## Pruebas y riesgos pendientes

- La regresión `tests/tutor-registration.php` terminó con código 255 en `guest redirected`. El diagnóstico independiente de solo lectura atribuye el fallo a la copia aislada: bootstrap requiere el modelo y controlador `PersonnelWebAccountReset`, ausentes de esa lista. El test genera su propio `config/Database`. No se ejecutó de nuevo.
- El padre ya comunicó 96 comprobaciones aisladas PASS de `tests/account-self-reset-contract.php`; no se reejecutaron aquí. Siguen pendientes visibilidad real de auditoría, integración autenticada y concurrencia MySQL. No se añade CAS del destino ni se afirma que dos reinicios secuenciales sean siempre un fallo: el último puede legítimamente prevalecer.
- La nueva corrección revalida usuario activo y vínculo de personal activo con función `Directora` mediante `DirectorPolicy` sin cambiar su contrato global. Dentro de la misma transacción bloquea primero la cuenta del actor y después sus filas de personal con `SELECT … FOR UPDATE` en MySQL, hasta confirmar cambio y auditoría. SQLite usa una reserva de escritura antes de leer. La prueba determinista no demuestra concurrencia MySQL.
- La corrección agrupada anterior ya fue utilizada; esta actualización no concede presupuesto adicional ni reintentos.

## Evidencia acotada del actor transaccional (T1, parcial)

Autor, runner `php tests/account-reset-actor-transaction.php`, dos ejecuciones autorizadas:

- RED antes de editar el modelo: exit 1, `CHECKS 43 FAILURES 9`; los cuatro actores revocados tras un `DirectorPolicy` exitoso aún modificaban destino/auditoría, y se admitía una cuenta de actor ausente.
- GREEN después del cambio mínimo: exit 0, `CHECKS 43 FAILURES 0`. Modelo real por `reset()`, política real, SQLite sintético en memoria: función revocada, personal inactivo, usuario inactivo, vínculo eliminado y cuenta ausente rechazados; actor válido y propio conservados; rollback por fallo de auditoría y rechazos de destino preservan exactamente filas, hashes, flags, auditoría y secuencias. Sin salida de credenciales, sin transacciones abiertas ni scratch en disco.
- No se ejecutaron `tests/password-reset.php` ni nuevamente las 96 comprobaciones. Sin DB viva, configuración privada, migraciones, instalación ni despliegue. Revisión y verificación independiente pertenecen al padre; esta evidencia no cierra CU56/M1/T1 ni acredita carreras MySQL.

## Disposición actual de la prueba independiente

Evidencia recibida del padre, no reejecutada aquí: RED del autor `43/9`, GREEN del autor `43/0` y autocomprobación del padre `43/0`. Estos resultados solo sostienen autocomprobación, no la prueba independiente de seguridad requerida. El verificador `mwjoyfst-36-upy0` quedó en preparación: primero `ENOENT`, después guard de scratch temporal real vacío; **0 probes**, sin fallo ni aprobación de tests.

La corrección de seguridad sigue pendiente y sin commit. Falta prueba independiente de seguridad; no hay prueba de concurrencia MySQL y el estado vivo de006 sigue desconocido. M1/T1 permanece activa/parcial: no habilita T2. Una reparación acotada de preparación con scratch temporal nuevo y **UN intento** de verificador requiere decisión humana posterior; este registro no autoriza ni inicia reparación o reintento.

El padre confirmó `origin` como `https://github.com/Nailangas/SGIEL.git`, pero el login quedó bloqueado por `wincredman`. El humano pospuso expresamente GitHub para atender una tarea y luego retomarlo. Esta unidad solo documenta: sin más red, fuentes/tests/runtime, credenciales, scratch, stage ni commit; cambios previos sin commit preservados.

## Despliegue

`database/migrations/006_usuario_password_change.sql` está preparada; su estado real de aplicación **no fue comprobado y es desconocido en esta unidad**. Antes de habilitar la función deben validarse respaldo y permisos efectivos de actualización y auditoría y aplicarse administrativamente la migración. Sin la columna, el restablecimiento falla cerrado; el inicio normal anterior sigue funcionando. No se afirma aprobación de revisión ni despliegue.

El cambio de contraseña exige valor no vacío, distinto del temporal, confirmado y de hasta 72 bytes para evitar truncamiento bcrypt. No se afirma cumplimiento de una norma externa. Ver [seguimiento canónico](../../odd/tasks/post-skeleton-completion.md) y [dependencias técnicas](pendientes-tecnicos.md).
