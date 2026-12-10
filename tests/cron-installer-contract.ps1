$ErrorActionPreference = 'Stop'
$installer = Join-Path $PSScriptRoot '..\bin\install-cron-task.ps1'
$root = Join-Path ([IO.Path]::GetTempPath()) ('sgiel cron test ' + [guid]::NewGuid().ToString('N'))
$oldPath = $env:PATH
function Assert($condition, $message) {
    if (-not $condition) { throw "FAIL: $message" }
    Write-Output "PASS: $message"
}
try {
    [void](New-Item -ItemType Directory -Path $root)
    $stub = Join-Path $root 'schtasks.cmd'
    $env:SGIEL_STUB_LOG = Join-Path $root 'calls.txt'
    $env:SGIEL_QUERY_EXIT = '1'
    $env:SGIEL_CREATE_EXIT = '0'
    [IO.File]::WriteAllText($stub, @'
@echo off
>>"%SGIEL_STUB_LOG%" echo %*
if /I "%~1"=="/Query" exit /b %SGIEL_QUERY_EXIT%
if /I "%~1"=="/Create" (
  if /I "%~4"=="/XML" (
    >"%SGIEL_XML_PATH%" echo %~5
    copy /Y "%~5" "%SGIEL_XML_COPY%" >nul
  )
  exit /b %SGIEL_CREATE_EXIT%
)
exit /b 99
'@)
    $env:PATH = $root + [IO.Path]::PathSeparator + $oldPath
    Assert (-not (Get-Command schtasks -CommandType Function -ErrorAction SilentlyContinue)) 'no function shadows native stub'
    $resolved = Get-Command schtasks -ErrorAction Stop
    Assert ($resolved.Source -ieq $stub) 'scheduler command resolves exclusively to temporary stub'
    $env:SGIEL_CREATE_EXIT = '5'
    & $stub /Create /sanity
    Assert ($LASTEXITCODE -eq 5) 'native stub preserves exit code 5'
    $env:SGIEL_CREATE_EXIT = '0'
    $env:SGIEL_XML_PATH = Join-Path $root 'xml-path.txt'
    $env:SGIEL_XML_COPY = Join-Path $root 'captured.xml'
    [IO.File]::WriteAllText($env:SGIEL_STUB_LOG, '')
    $php = Join-Path $root 'php with space.exe'
    $cron = Join-Path $root 'cron with space.php'
    [IO.File]::WriteAllText($php, '')
    [IO.File]::WriteAllText($cron, '')
    $out = & $installer -TaskName 'Test task' -RunTime '03:42' -PhpExe $php -CronScript $cron
    $calls = @(Get-Content -LiteralPath $env:SGIEL_STUB_LOG)
    Assert ($calls.Count -eq 2 -and $calls[0] -match '^/Query ' -and $calls[1] -match '^/Create ') 'query precedes one creation'
    Assert ($calls[1] -notmatch '(^| )/F( |$)') 'creation never forces overwrite'
    Assert ($calls[1].Contains('"' + $php + '"') -and $calls[1].Contains('"' + $cron + '"')) 'action preserves quotes around paths with spaces'
    Assert ($out -ceq "OK: Tarea programada 'Test task' registrada diariamente a las 03:42.") 'success output preserved'
    [IO.File]::WriteAllText($env:SGIEL_STUB_LOG, '')
    $env:SGIEL_QUERY_EXIT = '0'; $caught = $null
    try { & $installer -TaskName 'Test task' -PhpExe $php -CronScript $cron } catch { $caught = $_.Exception.Message }
    $calls = @(Get-Content -LiteralPath $env:SGIEL_STUB_LOG)
    Assert ($null -ne $caught -and $calls.Count -eq 1 -and $calls[0] -match '^/Query ') 'existing task rejected without creation'
    [IO.File]::WriteAllText($env:SGIEL_STUB_LOG, '')
    $env:SGIEL_QUERY_EXIT = '1'; $env:SGIEL_CREATE_EXIT = '5'; $caught = $null
    try { & $installer -TaskName 'Test task' -PhpExe $php -CronScript $cron } catch { $caught = $_.Exception.Message }
    Assert ($caught -ceq "Error al registrar la tarea programada 'Test task' (exit 5).") 'native creation error code reported'
    $env:SGIEL_CREATE_EXIT = '0'
    foreach ($missing in @('php','cron')) {
        [IO.File]::WriteAllText($env:SGIEL_STUB_LOG, ''); $caught = $null
        $p = $php; $c = $cron
        if ($missing -eq 'php') { $p = Join-Path $root 'missing.exe' } else { $c = Join-Path $root 'missing.php' }
        try { & $installer -PhpExe $p -CronScript $c } catch { $caught = $_.Exception.Message }
        Assert ($null -ne $caught -and @(Get-Content -LiteralPath $env:SGIEL_STUB_LOG).Count -eq 0) "missing $missing rejected before scheduler"
    }
    [IO.File]::WriteAllText($env:SGIEL_STUB_LOG, '')
    $null = & $installer -PhpExe $php -CronScript $cron -WhatIf
    Assert (@(Get-Content -LiteralPath $env:SGIEL_STUB_LOG | Where-Object { $_ -match '^/Create ' }).Count -eq 0) 'WhatIf never creates a task'
    [IO.File]::WriteAllText($env:SGIEL_STUB_LOG, '')
    $null = & $installer -TaskName 'Test task' -RunTime '03:42' -PhpExe $php -CronScript $cron -Disabled
    $calls = @(Get-Content -LiteralPath $env:SGIEL_STUB_LOG)
    [xml]$xml = Get-Content -LiteralPath $env:SGIEL_XML_COPY -Raw
    $ns = New-Object System.Xml.XmlNamespaceManager($xml.NameTable)
    $ns.AddNamespace('t', 'http://schemas.microsoft.com/windows/2004/02/mit/task')
    Assert ($calls.Count -eq 2 -and $calls[1] -match '^/Create ' -and $calls[1] -match ' /XML ' -and ($calls -join ' ') -notmatch '(?i)(^| )/(F|Run|Change)( |$)') 'disabled creation uses XML without force or subsequent mutation'
    Assert ($xml.SelectSingleNode('/t:Task/t:Settings/t:Enabled', $ns).InnerText -ceq 'false' -and $xml.SelectSingleNode('//t:CalendarTrigger/t:Enabled', $ns).InnerText -ceq 'true') 'task disabled atomically with enabled daily trigger'
    Assert ($xml.SelectSingleNode('//t:Exec/t:Command', $ns).InnerText -ceq $php -and $xml.SelectSingleNode('//t:Exec/t:Arguments', $ns).InnerText -ceq ('"' + $cron + '"')) 'XML preserves executable and quoted script paths'
    Assert ($xml.SelectSingleNode('//t:Principal/t:UserId', $ns).InnerText -ceq [Security.Principal.WindowsIdentity]::GetCurrent().User.Value -and $xml.SelectSingleNode('//t:Principal/t:LogonType', $ns).InnerText -ceq 'InteractiveToken' -and $xml.SelectSingleNode('//t:Principal/t:RunLevel', $ns).InnerText -ceq 'LeastPrivilege') 'XML uses current interactive least-privilege identity'
    $xmlPath = (Get-Content -LiteralPath $env:SGIEL_XML_PATH -Raw).Trim()
    Assert (-not (Test-Path -LiteralPath $xmlPath)) 'temporary XML removed after success'
    $env:SGIEL_CREATE_EXIT = '5'; $caught = $null
    try { & $installer -PhpExe $php -CronScript $cron -Disabled } catch { $caught = $_.Exception.Message }
    $xmlPath = (Get-Content -LiteralPath $env:SGIEL_XML_PATH -Raw).Trim()
    Assert ($null -ne $caught -and -not (Test-Path -LiteralPath $xmlPath)) 'temporary XML removed after creation failure'
    $env:SGIEL_CREATE_EXIT = '0'
    [IO.File]::WriteAllText($env:SGIEL_STUB_LOG, '')
    $null = & $installer -PhpExe $php -CronScript $cron -Disabled -WhatIf
    Assert (@(Get-Content -LiteralPath $env:SGIEL_STUB_LOG | Where-Object { $_ -match '^/Create ' }).Count -eq 0) 'disabled WhatIf never creates XML or task'
    foreach ($badTime in @('24:00', '12:60', '1:00', 'ab:cd')) {
        [IO.File]::WriteAllText($env:SGIEL_STUB_LOG, ''); $caught = $null
        try { & $installer -PhpExe $php -CronScript $cron -RunTime $badTime -Disabled } catch { $caught = $_.Exception.Message }
        Assert ($null -ne $caught -and @(Get-Content -LiteralPath $env:SGIEL_STUB_LOG).Count -eq 0) "invalid time rejected before scheduler: [$badTime]"
    }
    foreach ($invalid in @('', ' ', '\', 'bad/name')) {
        [IO.File]::WriteAllText($env:SGIEL_STUB_LOG, ''); $caught = $null
        try { & $installer -TaskName $invalid -PhpExe $php -CronScript $cron } catch { $caught = $_.Exception.Message }
        Assert ($null -ne $caught -and @(Get-Content -LiteralPath $env:SGIEL_STUB_LOG).Count -eq 0) "invalid task name rejected: [$invalid]"
    }
} finally {
    $env:PATH = $oldPath
    Remove-Item Env:SGIEL_STUB_LOG, Env:SGIEL_QUERY_EXIT, Env:SGIEL_CREATE_EXIT, Env:SGIEL_XML_PATH, Env:SGIEL_XML_COPY -ErrorAction SilentlyContinue
    if (Test-Path -LiteralPath $root) { Remove-Item -LiteralPath $root -Recurse -Force }
}
