# Concurrencia de autorización de memoria anual

Estado: **RED y GREEN observados en alcance acotado**. El responsable informa job 8 sobre `6061881`: `php tests/annual-report-actor-concurrency.php`, exit 1 (~9 s), identidad del servidor y worker y barrera PASS, seguido de `FAIL RuntimeException revocation serialized before report commit`. Log: `C:/Users/naila/AppData/Local/Temp/gpmOIcYp/gentle-jobs-tY2zva/job-8.log`.

Tras restaurar los bloqueos de actor, personal y rol, el responsable informa job 9 con el mismo comando: exit 0 (~8 s), ocho PASS: identidad del worker, barrera, serialización, finalización y persistencia de revocación, guardado activo, rechazo inactivo con filas y contadores intactos y salida del worker. Log leído: `C:/Users/naila/AppData/Local/Temp/gpmOIcYp/gentle-jobs-tY2zva/job-9.log`. En ambos jobs se informó detención del servidor propio y ambas limpiezas `yes`. La restauración en `ReportEvidenceContext` solo tiene comprobación estática, no cobertura de concurrencia en esta ejecución. No se acredita seguridad global.

Comando ejecutado por el responsable (Windows, PHP CLI con pdo_mysql): `php tests/annual-report-actor-concurrency.php`.

El fixture usa NativeMysqlFactory en un espejo temporal propio, con identidad de servidor verificada por ambas conexiones. Intercepta la lectura de autorización real del actor dentro de `saveDraft`, y otra operación independiente intenta desactivarlo: debe observarse su espera antes de que termine la transacción del informe, y después su commit. Si la desactivación termina antes del commit del informe, la aserción falla; si se serializa, el borrador puede terminar primero. También se comprueba el rechazo posterior de actor inactivo y la invariancia de filas y contadores en ese rechazo. No se afirma invariancia de contadores para transacciones que ya insertaron y luego revirtieron.

La corrección reutiliza los sufijos de bloqueo y `AdminAccessPolicy` existentes; los aliases delegan al mismo controlador, sin implementación duplicada. Se añadió una prueba enfocada, no un framework general.

La espera de la barrera está acotada a 10 segundos y las lecturas del worker a 20; el fixture cierra o termina solo su proceso hijo y conserva cualquier directorio cuyo servidor o propiedad no pueda verificar. La fábrica gestiona su servidor propio y limpieza. El alcance es una carrera de `saveDraft`, no todas las acciones ni prueba end-to-end.
