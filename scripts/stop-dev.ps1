<#
.SYNOPSIS
    Stop all OceanGo local development services started by start-dev.ps1.
.EXAMPLE
    .\scripts\stop-dev.ps1
    .\scripts\stop-dev.ps1 -StopDocker
#>
param(
    [switch]$StopDocker
)

$RootDir = Split-Path -Parent $PSScriptRoot
$PidFile = Join-Path $RootDir ".oceango-dev.pids"

Write-Host "Stopping OceanGo application services..." -ForegroundColor Yellow

if (Test-Path $PidFile) {
    $pids = Get-Content $PidFile | Where-Object { $_ -match '^\d+$' }
    foreach ($procId in $pids) {
        try {
            $proc = Get-Process -Id $procId -ErrorAction SilentlyContinue
            if ($proc) {
                taskkill /PID $procId /T /F 2>$null | Out-Null
                Write-Host "  [STOPPED] Process PID $procId ($($proc.ProcessName))" -ForegroundColor Green
            }
        } catch {
            # Ignore already exited process
        }
    }
    Remove-Item $PidFile -Force -ErrorAction SilentlyContinue
} else {
    Write-Host "  No .oceango-dev.pids file found." -ForegroundColor DarkGray
}

if ($StopDocker) {
    Write-Host "Stopping Docker Compose containers..." -ForegroundColor Yellow
    Push-Location $RootDir
    docker compose down
    Pop-Location
}

Write-Host "Done." -ForegroundColor Cyan
