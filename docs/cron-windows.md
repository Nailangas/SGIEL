# Cron en Windows

## Estado verificado en este equipo (2026-12-16)

- **Tarea programada:** `\SGIEL-Cron-Nocturno` — **Listo / Habilitado** (diario a las `00:15:00`, inicio de sesión interactivo).
- **Comando configurado:** `C:\laragon\bin\php\php-8.5.12-nts-Win32-vs17-x64\php.exe "C:\laragon\www\SGIEL\bin\cron.php"`
- **Última ejecución verificada:** `16/12/2026 00:15:01` — **Resultado `0` (exitoso)**.
- **Próxima ejecución programada:** `17/12/2026 00:15:00`.

> **Aviso importante para migraciones o cambio de servidor:**  
> En este equipo local **no hace falta volver a programar el cron**. Sin embargo, si el sistema se mueve a **otro servidor, otra PC o un hosting distinto** (o cambia la ruta de `php.exe` o del proyecto), será obligatorio volver a registrar/ajustar la tarea programada en el nuevo destino.

---

`bin/install-cron-task.ps1` registra por defecto una tarea programada **real**, diaria, que ejecuta `bin/cron.php`. En despliegues nuevos, previsualice antes de registrar:

Ejemplo de previsualización, sin crear la tarea:

```powershell
powershell -ExecutionPolicy Bypass -File C:\laragon\www\SGIEL\bin\install-cron-task.ps1 -WhatIf
```

El instalador comprueba las rutas y consulta si ya existe el nombre; no fuerza ni reemplaza tareas existentes. `-TaskName`, `-RunTime` (HH:mm), `-PhpExe` y `-CronScript` permiten especificar el nombre, la hora y las rutas. Sin `-WhatIf`, la ejecución intenta registrar la tarea real.

La decisión humana es instalar **deshabilitada**, sin ejecutar cron. Tras consultar exactamente `SGIEL-Cron-Nocturno` y confirmar que no existe, el operador puede registrar con `-Disabled`; si existe, no reemplazarla sin autorización. Esta opción crea la tarea deshabilitada desde su registro, sin ejecutarla ni habilitarla. Utiliza la identidad del usuario actual, inicio de sesión interactivo y privilegios mínimos: aun si posteriormente se habilita, no garantiza ejecución nocturna con la sesión cerrada. Habilitarla o ejecutar cron requiere una decisión separada.
