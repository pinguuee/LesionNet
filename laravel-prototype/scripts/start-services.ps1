$ErrorActionPreference = 'Stop'

$userPath = [Environment]::GetEnvironmentVariable('Path', 'User')
$machinePath = [Environment]::GetEnvironmentVariable('Path', 'Machine')
$env:PATH = "$userPath;$machinePath;$env:PATH"

$projectRoot = Split-Path -Parent $PSScriptRoot
$apiDirectory = Join-Path $projectRoot 'ml_api'
$runtimeDirectory = Join-Path $projectRoot '.runtime'
$venvDirectory = Join-Path $apiDirectory 'venv'
$venvPython = Join-Path $venvDirectory 'Scripts\python.exe'
$checkpoint = Join-Path $apiDirectory 'models\best_cnn_bilstm.pth'
$apiRunner = Join-Path $apiDirectory 'run_api.bat'
$laravelRunner = Join-Path $projectRoot 'run_laravel.bat'
$apiPidFile = Join-Path $runtimeDirectory 'flask-window.json'
$laravelPidFile = Join-Path $runtimeDirectory 'laravel-window.json'
$apiUrl = 'http://127.0.0.1:5000/health'
$webUrl = 'http://127.0.0.1:8000/'

function Stop-TrackedWindow([string] $PidFile, [string] $RunnerPath) {
    if (-not (Test-Path $PidFile)) {
        return
    }

    $record = Get-Content $PidFile -Raw | ConvertFrom-Json
    $window = Get-CimInstance Win32_Process -Filter "ProcessId = $($record.pid)" -ErrorAction SilentlyContinue
    if ($null -eq $window -or [string]::IsNullOrEmpty($window.CommandLine) -or $window.CommandLine.IndexOf($RunnerPath, [StringComparison]::OrdinalIgnoreCase) -lt 0) {
        Remove-Item $PidFile -Force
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
        return
    }

    $processes = @(Get-CimInstance Win32_Process)
    function Get-ChildProcesses([int] $ParentId, [object[]] $AllProcesses) {
        foreach ($child in $AllProcesses | Where-Object { $_.ParentProcessId -eq $ParentId }) {
            Get-ChildProcesses -ParentId ([int] $child.ProcessId) -AllProcesses $AllProcesses
            $child
        }
    }

    $descendants = @(Get-ChildProcesses -ParentId ([int] $record.pid) -AllProcesses $processes)
    foreach ($child in $descendants) {
        Stop-Process -Id ([int] $child.ProcessId) -Force -ErrorAction SilentlyContinue
    }

    Stop-Process -Id ([int] $record.pid) -Force -ErrorAction SilentlyContinue
    Remove-Item $PidFile -Force
    Write-Host "Stopped tracked service window PID $($record.pid)."
}

function Test-Endpoint([string] $Url) {
    try {
        $null = Invoke-RestMethod -Uri $Url -Method Get -TimeoutSec 3
        return $true
    } catch {
        return $false
    }
}

function Test-PortInUse([int] $Port) {
    $client = New-Object System.Net.Sockets.TcpClient
    try {
        $client.Connect('127.0.0.1', $Port)
        return $true
    } catch {
        return $false
    } finally {
        $client.Dispose()
    }
}

function Get-TrackedWindow([string] $PidFile, [string] $RunnerPath) {
    if (-not (Test-Path $PidFile)) {
        return $null
    }

    $record = Get-Content $PidFile -Raw | ConvertFrom-Json
    $window = Get-CimInstance Win32_Process -Filter "ProcessId = $($record.pid)" -ErrorAction SilentlyContinue
    if ($null -eq $window -or [string]::IsNullOrEmpty($window.CommandLine) -or $window.CommandLine.IndexOf($RunnerPath, [StringComparison]::OrdinalIgnoreCase) -lt 0) {
        Remove-Item $PidFile -Force
        return $null
    }

    $windowProcess = Get-Process -Id $record.pid -ErrorAction SilentlyContinue
    if ($null -eq $windowProcess) {
        Remove-Item $PidFile -Force
        return $null
    }

    $recordedStart = [DateTime]::Parse($record.startedUtc).ToUniversalTime()
    if ([Math]::Abs(($windowProcess.StartTime.ToUniversalTime() - $recordedStart).TotalSeconds) -gt 5) {
        Remove-Item $PidFile -Force
        return $null
    }

    return $record
}

function Start-TrackedService(
    [string] $Name,
    [string] $RunnerPath,
    [string] $PidFile,
    [string] $HealthUrl,
    [int] $Port
) {
    $existing = Get-TrackedWindow -PidFile $PidFile -RunnerPath $RunnerPath
    if ($null -ne $existing) {
        Write-Host "$Name launcher window is already running; checking its service."
        $window = Get-Process -Id $existing.pid -ErrorAction SilentlyContinue
        for ($attempt = 0; $attempt -lt 60; $attempt++) {
            if (Test-Endpoint $HealthUrl) {
                Write-Host "$Name is already healthy."
                return $false
            }
            if ($null -eq $window -or -not (Get-Process -Id $existing.pid -ErrorAction SilentlyContinue)) {
                throw "$Name launcher window exited before the service became healthy."
            }
            Start-Sleep -Seconds 2
        }
        throw "$Name is tracked but did not become healthy. Run stop.bat and review its terminal window."
    }

    if (Test-PortInUse $Port) {
        throw "Port $Port is already in use by another process. Stop that service or change the configured port."
    }

    $arguments = '/k "' + $RunnerPath + '"'
    $window = Start-Process -FilePath $env:ComSpec -ArgumentList $arguments -WorkingDirectory $projectRoot -PassThru
    $record = @{
        pid = $window.Id
        startedUtc = $window.StartTime.ToUniversalTime().ToString('o')
        runner = $RunnerPath
    }
    $record | ConvertTo-Json | Set-Content -Path $PidFile -Encoding ASCII
    Write-Host "Started $Name in a separate terminal window (PID $($window.Id))."

    $deadline = [DateTime]::UtcNow.AddSeconds(120)
    while ([DateTime]::UtcNow -lt $deadline) {
        if (Test-Endpoint $HealthUrl) {
            Write-Host "$Name is ready."
            return $true
        }
        if (-not (Get-Process -Id $window.Id -ErrorAction SilentlyContinue)) {
            throw "$Name terminal window exited before the service became healthy."
        }
        Start-Sleep -Seconds 2
    }

    Stop-TrackedWindow -PidFile $PidFile -RunnerPath $RunnerPath
    throw "$Name did not become healthy within 120 seconds. Check its terminal window."
}

try {
    if (-not (Get-Command php.exe -ErrorAction SilentlyContinue)) {
        throw 'PHP is not installed or php.exe is not on PATH. Install PHP 8.2+ and reopen this launcher.'
    }
    if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
        throw 'Composer is not installed or not on PATH. Install Composer and reopen this launcher.'
    }
    & php -r "exit(PHP_VERSION_ID >= 80200 ? 0 : 1);"
    if ($LASTEXITCODE -ne 0) {
        throw 'PHP 8.2 or newer is required.'
    }
    if (-not (Test-Path (Join-Path $projectRoot 'vendor\autoload.php'))) {
        throw 'Laravel dependencies are missing. Run "composer install" in the project directory, then start again.'
    }
    if (-not (Test-Path (Join-Path $projectRoot '.env'))) {
        throw 'Laravel .env is missing. Copy .env.example to .env and run "php artisan key:generate" before starting.'
    }

    $pythonCommand = Get-Command python.exe -ErrorAction SilentlyContinue
    $pythonPrefix = @()
    if ($null -eq $pythonCommand) {
        $pythonLauncher = Get-Command py.exe -ErrorAction SilentlyContinue
        if ($null -ne $pythonLauncher) {
            $pythonCommand = $pythonLauncher
            $pythonPrefix = @('-3')
        } else {
            $workspacePython = Join-Path (Split-Path -Parent $projectRoot) 'env\Scripts\python.exe'
            if (Test-Path $workspacePython) {
                $pythonCommand = [pscustomobject]@{ Source = $workspacePython }
            } else {
                throw 'Python 3 is not installed or accessible. Install Python 3.10+ and add it to PATH.'
            }
        }
    }
    & $pythonCommand.Source @pythonPrefix --version
    if ($LASTEXITCODE -ne 0) {
        throw 'The selected Python executable could not run.'
    }
    $pythonVersionCheck = & $pythonCommand.Source @pythonPrefix -c "import sys; print('ok' if sys.version_info >= (3, 10) else 'old')"
    if ($LASTEXITCODE -ne 0 -or $pythonVersionCheck -ne 'ok') {
        throw 'Python 3.10 or newer is required.'
    }

    if (-not (Test-Path $checkpoint)) {
        throw "Trained model checkpoint is missing: $checkpoint`nPlace best_cnn_bilstm.pth in ml_api\models and start again."
    }
    if (-not (Test-Path (Join-Path $apiDirectory 'requirements.txt'))) {
        throw 'Python requirements file is missing at ml_api\requirements.txt.'
    }

    if (-not (Test-Path $venvPython)) {
        Write-Host 'Creating the Python virtual environment...'
        & $pythonCommand.Source @pythonPrefix -m venv $venvDirectory
        if ($LASTEXITCODE -ne 0) {
            throw 'Could not create ml_api\venv.'
        }
    }

    New-Item -ItemType Directory -Path $runtimeDirectory -Force | Out-Null
    $dependencyCheck = "import importlib.util,sys; names=['flask','PIL','timm','torch','torchvision']; missing=[name for name in names if importlib.util.find_spec(name) is None]; print(','.join(missing)); sys.exit(bool(missing))"
    & $venvPython -c $dependencyCheck
    if ($LASTEXITCODE -ne 0) {
        Write-Host 'Installing missing Python dependencies. First setup can take several minutes...'
        & $venvPython -m pip install -r (Join-Path $apiDirectory 'requirements.txt')
        if ($LASTEXITCODE -ne 0) {
            throw 'Python dependency installation failed. Review the pip output and try again.'
        }
    }

    & $venvPython -c 'import flask, PIL, timm, torch, torchvision'
    if ($LASTEXITCODE -ne 0) {
        throw 'Python dependencies are incomplete or incompatible. Check ml_api\requirements.txt and the Python version.'
    }

    $startedApi = $false
    $startedLaravel = $false
    try {
        $startedApi = Start-TrackedService -Name 'Flask API' -RunnerPath $apiRunner -PidFile $apiPidFile -HealthUrl $apiUrl -Port 5000
        $startedLaravel = Start-TrackedService -Name 'Laravel' -RunnerPath $laravelRunner -PidFile $laravelPidFile -HealthUrl $webUrl -Port 8000
    } catch {
        if ($startedLaravel) {
            Stop-TrackedWindow -PidFile $laravelPidFile -RunnerPath $laravelRunner
        }
        if ($startedApi) {
            Stop-TrackedWindow -PidFile $apiPidFile -RunnerPath $apiRunner
        }
        throw
    }

    Write-Host ''
    Write-Host "Application: $webUrl"
    Write-Host 'Flask API:   http://127.0.0.1:5000'
    Start-Process $webUrl
} catch {
    Write-Host ''
    Write-Host "ERROR: $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}
