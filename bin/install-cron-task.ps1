<#
.SYNOPSIS
    Registra una tarea diaria real de Windows para ejecutar bin/cron.php; no reemplaza tareas existentes.
.EXAMPLE
    powershell -ExecutionPolicy Bypass -File C:\laragon\www\SGIEL\bin\install-cron-task.ps1
    Registra realmente la tarea predeterminada; use -WhatIf para no crearla.
.PARAMETER Disabled
    Registra la tarea deshabilitada con la identidad interactiva actual, sin ejecutarla.
.PARAMETER RunTime
    Hora diaria en formato HH:mm de 00:00 a 23:59.
#>
[CmdletBinding(SupportsShouldProcess = $true)]
param(
    [string]$TaskName = 'SGIEL-Cron-Nocturno',
    [string]$RunTime = '00:15',
    [string]$PhpExe = 'C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe',
    [string]$CronScript = 'C:\laragon\www\SGIEL\bin\cron.php',
    [switch]$Disabled
)

if ([string]::IsNullOrWhiteSpace($TaskName) -or $TaskName -match '[\\/]' -or $TaskName -ne $TaskName.Trim()) {
    throw 'El nombre de la tarea debe ser un nombre no vacío sin barras ni espacios exteriores.'
}
if ($RunTime -cnotmatch '^(?:[01][0-9]|2[0-3]):[0-5][0-9]$') {
    throw 'La hora debe tener formato HH:mm válido.'
}
if (-not (Test-Path -LiteralPath $PhpExe)) {
    throw "No se encontró el ejecutable PHP en: $PhpExe"
}
if (-not (Test-Path -LiteralPath $CronScript)) {
    throw "No se encontró el script cron en: $CronScript"
}

schtasks /Query /TN $TaskName 2>$null | Out-Null
if ($LASTEXITCODE -eq 0) {
    throw "La tarea programada '$TaskName' ya existe; no se reemplazará."
}
$action = "`"$PhpExe`" `"$CronScript`""
if ($PSCmdlet.ShouldProcess($TaskName, 'Registrar tarea programada diaria')) {
    if ($Disabled) {
        $sid = [Security.Principal.WindowsIdentity]::GetCurrent().User.Value
        $commandXml = [Security.SecurityElement]::Escape($PhpExe)
        $argumentsXml = [Security.SecurityElement]::Escape('"' + $CronScript + '"')
        $xml = @"
<?xml version="1.0" encoding="UTF-16"?>
<Task version="1.2" xmlns="http://schemas.microsoft.com/windows/2004/02/mit/task">
  <Triggers><CalendarTrigger><StartBoundary>2000-01-01T${RunTime}:00</StartBoundary><Enabled>true</Enabled><ScheduleByDay><DaysInterval>1</DaysInterval></ScheduleByDay></CalendarTrigger></Triggers>
  <Principals><Principal id="Author"><UserId>$sid</UserId><LogonType>InteractiveToken</LogonType><RunLevel>LeastPrivilege</RunLevel></Principal></Principals>
  <Settings><Enabled>false</Enabled></Settings>
  <Actions Context="Author"><Exec><Command>$commandXml</Command><Arguments>$argumentsXml</Arguments></Exec></Actions>
</Task>
"@
        $xmlPath = [IO.Path]::GetTempFileName()
        try {
            [IO.File]::WriteAllText($xmlPath, $xml, [Text.Encoding]::Unicode)
            schtasks /Create /TN $TaskName /XML $xmlPath
            $schedulerExitCode = $LASTEXITCODE
        } finally {
            Remove-Item -LiteralPath $xmlPath -Force -ErrorAction Stop
        }
    } else {
        schtasks /Create /TN $TaskName /TR $action /SC DAILY /ST $RunTime
        $schedulerExitCode = $LASTEXITCODE
    }
    if ($schedulerExitCode -ne 0) {
        throw "Error al registrar la tarea programada '$TaskName' (exit $schedulerExitCode)."
    }
    if ($Disabled) {
        Write-Output "OK: Tarea programada '$TaskName' registrada deshabilitada a las $RunTime."
    } else {
        Write-Output "OK: Tarea programada '$TaskName' registrada diariamente a las $RunTime."
    }
}
