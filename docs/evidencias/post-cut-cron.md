# Cron Windows: evidencia post-cut

La prueba `tests/cron-installer-contract.ps1` usa exclusivamente un `schtasks.cmd` temporal y comprueba su resolución antes de invocar el instalador. No registra, ejecuta ni elimina tareas reales y no usa una base de datos. Comprueba la consulta previa, la ausencia de `/F`, rutas con espacios, errores nativos, entradas inválidas y `-WhatIf`.

Estado actual informado por el responsable: tras «habilitalo, y continua con las tareas», verificó `SGIEL-Cron-Nocturno` State Ready, Enabled true, diario 00:15, PHP 8.5.12, misma ruta de cron e identidad actual Interactive/Limited. La habilitación autoriza futuras escrituras programadas; no hubo ejecución manual ni acceso a DB. Requiere sesión interactiva; no se garantiza ejecución con sesión cerrada o equipo dormido.

Histórico superado: el humano eligió «Instalar deshabilitada, sin ejecutar cron» y se verificó State Disabled, Enabled false. `377c66ed161fb4be6eea61e39279dc326b90334c`: 27 checks simulados PASS independientes, `review-37bd7bb69ca0b708` CLOSED ACK. Advisory informativo R4-query-failure-path: una falla de consulta se trata como ausencia; no hay `/F` como guarda segura de sobrescritura. No reemplazar una tarea existente sin autorización; la prueba simulada no constituye aceptación operativa.
