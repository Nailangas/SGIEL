# Cron Windows: evidencia post-cut

La prueba `tests/cron-installer-contract.ps1` usa exclusivamente un `schtasks.cmd` temporal y comprueba su resolución antes de invocar el instalador. No registra, ejecuta ni elimina tareas reales y no usa una base de datos. Comprueba la consulta previa, la ausencia de `/F`, rutas con espacios, errores nativos, entradas inválidas y `-WhatIf`.

La decisión humana es instalar deshabilitada, sin ejecutar cron. La consulta de metadatos del nombre exacto `SGIEL-Cron-Nocturno` y el registro autorizado siguen pendientes; no se afirma que la tarea esté instalada. No reemplazar una tarea existente sin autorización. La prueba simulada no constituye aceptación operativa en el entorno de destino; la identidad interactiva no garantiza ejecución con sesión cerrada.
