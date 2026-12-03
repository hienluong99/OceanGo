<#
.SYNOPSIS
    Start all OceanGo local development services (Docker infra + Core API + Sync Gateway + Web Portal).
.EXAMPLE
    .\scripts\start-dev.ps1
    .\scripts\start-dev.ps1 -SkipDocker
#>
param(
    [switch]$SkipDocker
)

$ErrorActionPreference = "Continue"
$RootDir = Split-Path -Parent $PSScriptRoot
$PidFile = Join-Path $RootDir ".oceango-dev.pids"

Write-Host "==========================================" -ForegroundColor Cyan
Write-Host "  OceanGo Maritime ERP - Dev Launcher     " -ForegroundColor Cyan
Write-Host "==========================================" -ForegroundColor Cyan

# 1. Ensure .env exists
$RootEnv = Join-Path $RootDir ".env"
$RootEnvExample = Join-Path $RootDir ".env.example"
if (-not (Test-Path $RootEnv) -and (Test-Path $RootEnvExample)) {
    Copy-Item $RootEnvExample $RootEnv
    Write-Host "[OK] Created root .env from .env.example" -ForegroundColor Green
}

$WebEnv = Join-Path $RootDir "apps\web\.env.local"
$WebEnvExample = Join-Path $RootDir "apps\web\.env.local.example"
if (-not (Test-Path $WebEnv) -and (Test-Path $WebEnvExample)) {
    Copy-Item $WebEnvExample $WebEnv
    Write-Host "[OK] Created apps/web/.env.local" -ForegroundColor Green
}

# 2. Start Docker Infrastructure (PostgreSQL+PostGIS+TimescaleDB, Redis, LocalStack, Mailpit)
if (-not $SkipDocker) {
    Write-Host "`n[1/4] Checking Docker daemon..." -ForegroundColor Yellow
    docker info --format "{{.ServerVersion}}" 2>$null | Out-Null
    if ($LASTEXITCODE -eq 0) {
        Write-Host "[OK] Docker is running. Starting containers..." -ForegroundColor Green
        Push-Location $RootDir
        docker compose up -d
        Pop-Location
    } else {
        Write-Host "[WARN] Docker Desktop is not running. Skipping LocalStack/Postgres containers (Core API will use local SQLite)." -ForegroundColor DarkYellow
    }
}

# 3. Ensure SQLite DB & migrations are ready if using local default
$CoreApiDir = Join-Path $RootDir "apps\core-api"
Write-Host "`n[2/4] Preparing Laravel Core API..." -ForegroundColor Yellow
Push-Location $CoreApiDir
if (-not (Test-Path "database\database.sqlite")) {
    New-Item -ItemType File -Path "database\database.sqlite" -Force | Out-Null
}
php artisan migrate --force --no-interaction
Pop-Location

# 4. Install Node dependencies if missing
$SyncDir = Join-Path $RootDir "services\sync-gateway"
if (-not (Test-Path (Join-Path $SyncDir "node_modules"))) {
    Write-Host "`n[INFO] Installing sync-gateway npm dependencies..." -ForegroundColor Yellow
    Push-Location $SyncDir
    npm install
    Pop-Location
}

$WebDir = Join-Path $RootDir "apps\web"
if (-not (Test-Path (Join-Path $WebDir "node_modules"))) {
    Write-Host "`n[INFO] Installing web npm dependencies..." -ForegroundColor Yellow
    Push-Location $WebDir
    npm install
    Pop-Location
}

# 5. Launch background processes
Write-Host "`n[3/4] Starting application services..." -ForegroundColor Yellow
$pids = @()

$apiProc = Start-Process -FilePath "php" -ArgumentList "artisan", "serve", "--host=127.0.0.1", "--port=8000" -WorkingDirectory $CoreApiDir -PassThru -WindowStyle Minimized
$pids += $apiProc.Id
Write-Host "  -> Core API (Laravel)      PID $($apiProc.Id) : http://127.0.0.1:8000" -ForegroundColor Green

$syncProc = Start-Process -FilePath "npm.cmd" -ArgumentList "run", "dev" -WorkingDirectory $SyncDir -PassThru -WindowStyle Minimized
$pids += $syncProc.Id
Write-Host "  -> Sync Gateway (Node.js)  PID $($syncProc.Id) : http://127.0.0.1:4000/health" -ForegroundColor Green

$webProc = Start-Process -FilePath "npm.cmd" -ArgumentList "run", "dev" -WorkingDirectory $WebDir -PassThru -WindowStyle Minimized
$pids += $webProc.Id
Write-Host "  -> Web Portal (Next.js)    PID $($webProc.Id) : http://localhost:3000" -ForegroundColor Green

$pids | Set-Content -Path $PidFile

Write-Host "`n[4/4] OceanGo is ready!" -ForegroundColor Cyan
Write-Host "  - Web Portal  : http://localhost:3000 (admin@oceango.local / password)"
Write-Host "  - Core API    : http://127.0.0.1:8000/api/v1/health"
Write-Host "  - LocalStack  : http://localhost:4566/_localstack/health (if Docker running)"
Write-Host "  - Mailpit UI  : http://localhost:8025 (if Docker running)"
Write-Host "`nRun '.\scripts\stop-dev.ps1' to stop all services." -ForegroundColor Gray
