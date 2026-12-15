$ErrorActionPreference = 'Stop'

$projectRoot = Split-Path -Parent $PSScriptRoot
$runtimeDirectory = Join-Path $projectRoot '.runtime'

function Stop-TrackedWindow([string] $PidFile, [string] $RunnerPath) {
    if (-not (Test-Path $PidFile)) {
        Write-Host "No tracked service window: $RunnerPath"
        return
    }

    $record = Get-Content $PidFile -Raw | ConvertFrom-Json
    $window = Get-CimInstance Win32_Process -Filter "ProcessId = $($record.pid)" -ErrorAction SilentlyContinue
    if ($null -eq $window -or [string]::IsNullOrEmpty($window.CommandLine) -or $window.CommandLine.IndexOf($RunnerPath, [StringComparison]::OrdinalIgnoreCase) -lt 0) {
        Remove-Item $PidFile -Force
        Write-Host 'Removed stale or mismatched PID record; no process was stopped.'
        return
    }

    $windowProcess = Get-Process -Id $record.pid -ErrorAction SilentlyContinue
    if ($null -eq $windowProcess) {
        Remove-Item $PidFile -Force
        return
    }

    $recordedStart = [DateTime]::Parse($record.startedUtc).ToUniversalTime()
    if ([Math]::Abs(($windowProcess.StartTime.ToUniversalTime() - $recordedStart).TotalSeconds) -gt 5) {
        Remove-Item $PidFile -Force
        Write-Host 'PID has been reused; no process was stopped.'
        return
    }

    $allProcesses = @(Get-CimInstance Win32_Process)
    function Get-ChildProcesses([int] $ParentId, [object[]] $Processes) {
        foreach ($child in $Processes | Where-Object { $_.ParentProcessId -eq $ParentId }) {
            Get-ChildProcesses -ParentId ([int] $child.ProcessId) -Processes $Processes
            $child
        }
    }

    $descendants = @(Get-ChildProcesses -ParentId ([int] $record.pid) -Processes $allProcesses)
    foreach ($child in $descendants) {
        Stop-Process -Id ([int] $child.ProcessId) -Force -ErrorAction SilentlyContinue
    }

    Stop-Process -Id ([int] $record.pid) -Force -ErrorAction SilentlyContinue
    Remove-Item $PidFile -Force
    Write-Host "Stopped tracked service window PID $($record.pid)."
}

$apiRunner = Join-Path $projectRoot 'ml_api\run_api.bat'
$laravelRunner = Join-Path $projectRoot 'run_laravel.bat'
Stop-TrackedWindow -PidFile (Join-Path $runtimeDirectory 'flask-window.json') -RunnerPath $apiRunner
Stop-TrackedWindow -PidFile (Join-Path $runtimeDirectory 'laravel-window.json') -RunnerPath $laravelRunner
