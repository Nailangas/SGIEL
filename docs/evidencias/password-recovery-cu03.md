# CU-03 — evidencia acotada de dominio SQLite

## Procedencia y resultados comunicados por el padre

Esta entrega solo documenta evidencia recibida; no vuelve a ejecutar pruebas ni modifica fuentes o fixtures. No existe vinculación Git inmutable de estos resultados a un commit/candidato.

| Ejecución | Preparación | Prueba | Resultado |
| --- | --- | --- | --- |
| Verificación independiente `mwkoclzv-6z-xefv`, slice mínimo de seis archivos | 283 ms, exit 0 | 2316 ms, exit 0 | stdout `PASS 53 checks`; stderr vacío |
| Confirmación del padre | No informado | No informado | 53 PASS, según el padre |

Comando focalizado de la unidad: `php -d max_execution_time=30 tests/password-recovery.php`. Las duraciones y resultados de la tabla son los comunicados por el padre, no observaciones nuevas de esta edición documental.

El slice mínimo comprende `models/Dni.php`, `models/Usuario.php`, `models/LogAuditoria.php`, `models/PasswordRecovery.php`, `tests/password-recovery.php` y `tests/fixtures/password-recovery-schema.sql`. El dictamen comunicado es **S1–S5 MET únicamente para el alcance de dominio SQLite**; no equivale a satisfacer el recorrido web completo de esas specs.

## Alcance concreto de las 53 comprobaciones

- Identidad por DNI/correo registrado, mapeo vigente de roles y exclusión de cuentas/personas inactivas o identidades desconocidas; respuesta pública uniforme.
- Código de 256 bits, solo verificador persistido, mensajes exactos y ausencia de secretos en snapshots del fixture.
- Confirmación distinta y contraseña inferior a ocho caracteres sin consumir código ni modificar datos; caducidad en el borde de 900 segundos y validez inmediatamente anterior.
- Consumo único con actualización de contraseña, invalidación y auditoría; rollback completo ante fallo de auditoría. Revalidación de actividad y snapshot de hash frente a reset administrativo; nuevo hash incluso con la misma credencial para preservar la semántica de revocación por binding.
- Quinto intento incorrecto invalida; cuotas deslizantes de tres solicitudes por cuenta e IP, incluidas entradas inválidas, persistentes entre conexiones y procesos, con bordes temporales explícitos.
- Fallo de envío conserva el token anterior; revisión de reenvío impide que la entrega anterior sobrescriba la posterior, sin prometer atomicidad SMTP/base de datos.
- Procesos independientes contendiendo por consumo y cuotas: un único consumo/auditoría y máximo de tres admisiones por dimensión; comprobación de resultados públicos y filas/counters de fixture.

## Historia y límites conservados

Antes del slice mínimo hubo un intento con tar del proyecto completo y `env -i`, timeout de 30 segundos, sin resultado de prueba. Se conserva como antecedente, no como PASS ni como evidencia borrada por el éxito posterior. El mecanismo raíz de ese timeout sigue desconocido.

T1 permanece activa, no terminada. T1a/MySQL, reserva de migración y esquema compartido siguen pendientes; T2/web y conexión real de MailTransport también. Este resultado no acredita HTTP/UI, SMTP real, locking MySQL, inmutabilidad productiva de auditoría, revisión completa T3 ni cierre del módulo 1. No se realizaron stage ni commit.
