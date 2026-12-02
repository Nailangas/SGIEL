# Reconciliación local de cuentas de personal
Riesgo ítem 2: seguridad y permisos de cuentas. La implementación acotada, la verificación independiente y la revisión nativa están terminadas; la aplicación real sigue pendiente.

## Specs

**S1. Solicitud original (porción recuperada y verificada):** «todos los auxiliares de sala tienen sus cuentas? nombre.apellido - un conrreo generico, a local mailpit. y todos los demas usuarios que antes tenian cuenta, puedes darles de baja?» La continuación recuperada está truncada; no se atribuye un sufijo no verificado.

**S2. Alcance elegido:** «Auxiliares y directoras activas — recomendado»: «Conservar sus cuentas y tu acceso administrativo; completar los 3 auxiliares faltantes y usar correos locales para los 12.»

**S3. Reactivación elegida:** «Sí, reactivar y habilitar»: «Reactivar su registro y crear o vincular su cuenta, verificando antes que sea la persona correcta y que no haya duplicados.» Contexto aportado por el padre, no cita humana literal: Andrea, directora y SuperAdmin.

**S4. Continuación:** «continua con las tareas entonces».

**S5. Controles y evidencia:** operador acotado con pruebas sintéticas y documentación; verificación independiente y revisión nativa cuando correspondan antes de la aplicación real. Para la base real: respaldo privado validado, transacción, preservación del acceso administrativo y verificación agregada; no incluir secretos en evidencia. No inferir éxito de esta preparación documental.

Contexto de observación de solo lectura aportado por el padre, sujeto a nueva comprobación antes de aplicar: 12 auxiliares activos, 9 vinculados activos, 3 sin vínculo y 0 con correo local `@localhost.test`; roles activos: Auxiliar 9, Directora 2, PersonalVoluntario 1; una coincidencia de Andrea inactiva. La conexión existente mediante factory funcionó con 8.4.3 y `sgiel`. Estos conteos son observaciones previas, no prueba de estado actual ni de identidad.

## Tasks

T1 | S1–S3, S5 | implementación: operador acotado, pruebas sintéticas y documentación | commit 29665ba | terminada en el alcance acotado
T2 | S1–S5 | verificación independiente y revisión nativa cuando correspondan | commit 29665ba | terminada en el alcance acotado: verificación independiente y revisión nativa
T3 | S1–S5 | aplicación controlada a la base real tras T1–T2 y verificación agregada, con controles S5 | commit pendiente | pendiente

## Log

L10. La implementación se confirmó en `29665ba` (400 líneas, 5 archivos). El padre observó 28 comprobaciones aprobadas; el verificador independiente observó 28 aprobadas y tres lints. La revisión nativa del rango confirmado `review-2889058b93f2a4d8` quedó CLOSED, acknowledge-approved, con autoridad consumida y target `sha256:e4f0cdcfc75a289956d2570ef5ca17cc6dc062d4b6fc2c30fd21095ae9a126ce`; no se vuelve a ejecutar. Un `baseRef` abreviado fue rechazado sin autoridad y luego se resolvió satisfactoriamente con el SHA completo `417fd21308148f99c47364c734381cb672340b6f`. El intento previo con archivos no rastreados falló; no se necesitan nuevos reintentos. Seguimientos informativos no bloqueantes, sin ruta de corrección: el CLI no autentica al operador y confía en el sistema operativo; persiste la carrera de ACL/creación del directorio entre comprobación y uso. Estas observaciones no autorizan aplicación real. T3 sigue pendiente: base real sin cambios; se requieren respaldo privado validado mediante restauración, identificación humana del login administrativo protegido y de la identidad real de Andrea, dry-run real con agregados y verificación posterior a la aplicación.

L9. El padre observó `php tests/local-personnel-account-reconciliation.php`: 28 comprobaciones aprobadas, 0 fallidas, salida 0; el verificador independiente observó el mismo resultado y tres lints, sin reproducir un bloqueo severo. La evaluación nativa y la ejecución de revisión con `intendedUntracked` explícito devolvieron `assessment-unavailable`, indicando que los archivos no rastreados requieren declaración explícita pese al selector; no se creó linaje de revisión. El padre prevé hacer commit de la unidad de trabajo autorizada y revisar el rango confirmado, sin reintentar la vía de archivos no rastreados. La revisión nativa sigue pendiente; no hubo escrituras en la base real. Permanecen todos los controles y puertas de S5 antes de T3.

L8. T1 sigue pendiente de revisión y verificación independiente: se conserva staging y manifiesto privado con hash ante commit ambiguo; prueba sintética commit seguido de excepción observó RED y luego 28/28 comprobaciones en verde. Publicación y Andrea vinculada se probaron después de implementar sin RED. No se probó fallo real de red/MySQL, durabilidad ante corte eléctrico ni concurrencia, ni se accedió a la base real.

L7. T1 sigue pendiente de verificación independiente: se añadieron rechazo del administrador vinculado como auxiliar, planificación de reactivación de Andrea vinculada al administrador, staging privado previo al commit y recuperación explícita ante fallos de publicación o limpieza. Las pruebas sintéticas cubren rechazo sin cambios y fallo de limpieza inyectado; no demuestran atomicidad ante interrupciones ni seguridad frente a cambios concurrentes del propietario local. No se accedió a la base real.

L6. T1 sigue parcial: se corrigieron controles de elegibilidad, rol, identidad y privacidad del plan, pero el fixture seguro queda cerrado en Windows sin validación ACL y las pruebas CLI no pasan en este entorno. No se accedió a la base real; S1–S3 y S5 no están verificados integralmente.

L5. T1 parcial: solo ayuda y rechazo seguro del operador en preparación; prueba sintética de ayuda 4/4. No existe dry-run ni aplicación. No se accedió a la base real. Quedan pendientes reconciliación, pruebas de comportamiento y documentación operacional. InnoDB puede consumir valores AUTO_INCREMENT aun al revertir inserciones; rechazos previos y dry-run no deben insertar ni consumirlos.

L1. Solicitud original, solo porción verificada: «todos los auxiliares de sala tienen sus cuentas? nombre.apellido - un conrreo generico, a local mailpit. y todos los demas usuarios que antes tenian cuenta, puedes darles de baja?»

L2. Cuestionario: «Auxiliares y directoras activas — recomendado»; descripción: «Conservar sus cuentas y tu acceso administrativo; completar los 3 auxiliares faltantes y usar correos locales para los 12.»

L3. Cuestionario: «Sí, reactivar y habilitar»; descripción: «Reactivar su registro y crear o vincular su cuenta, verificando antes que sea la persona correcta y que no haya duplicados.»

L4. Solicitud posterior: «continua con las tareas entonces».
