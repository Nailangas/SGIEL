<#
.SYNOPSIS
    Registra la tarea programada diaria en Windows para ejecutar bin/cron.php de S.G.I.E.L.
.EXAMPLE
    powershell -ExecutionPolicy Bypass -File C:\laragon\www\SGIEL\bin\install-cron-task.ps1
#>
param(
    [string]$TaskName = 'SGIEL-Cron-Nocturno',
    [string]$RunTime = '00:15',
    [string]$PhpExe = 'C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe',
    [string]$CronScript = 'C:\laragon\www\SGIEL\bin\cron.php'
)

if (-not (Test-Path -LiteralPath $PhpExe)) {
    throw "No se encontró el ejecutable PHP en: $PhpExe"
}
if (-not (Test-Path -LiteralPath $CronScript)) {
    throw "No se encontró el script cron en: $CronScript"
}

$action = "`"$PhpExe`" `"$CronScript`""
schtasks /Create /TN $TaskName /TR $action /SC DAILY /ST $RunTime /F
if ($LASTEXITCODE -ne 0) {
    throw "Error al registrar la tarea programada '$TaskName' (exit $LASTEXITCODE)."
}

Write-Output "OK: Tarea programada '$TaskName' registrada diariamente a las $RunTime."
