# Cron en Windows

`bin/install-cron-task.ps1` registra por defecto una tarea programada **real**, diaria, que ejecuta `bin/cron.php`. No ejecute el instalador en el entorno de destino hasta aprobar la identidad de la tarea, sus rutas y su efecto operativo. La instalación y la ejecución real siguen pendientes.

Ejemplo de previsualización, sin crear la tarea:

```powershell
powershell -ExecutionPolicy Bypass -File C:\laragon\www\SGIEL\bin\install-cron-task.ps1 -WhatIf
```

El instalador comprueba las rutas y consulta si ya existe el nombre; no fuerza ni reemplaza tareas existentes. `-TaskName`, `-RunTime` (HH:mm), `-PhpExe` y `-CronScript` permiten especificar el nombre, la hora y las rutas. Sin `-WhatIf`, la ejecución intenta registrar la tarea real.

La decisión humana es instalar **deshabilitada**, sin ejecutar cron. Tras consultar exactamente `SGIEL-Cron-Nocturno` y confirmar que no existe, el operador puede registrar con `-Disabled`; si existe, no reemplazarla sin autorización. Esta opción crea la tarea deshabilitada desde su registro, sin ejecutarla ni habilitarla. Utiliza la identidad del usuario actual, inicio de sesión interactivo y privilegios mínimos: aun si posteriormente se habilita, no garantiza ejecución nocturna con la sesión cerrada. Habilitarla o ejecutar cron requiere una decisión separada.
