# ============================================
# Smart Home IoT — Windows Setup Script
# ============================================
# Run: .\setup.ps1
# Requires: PHP 8.2+, Composer, Node.js 18+, MySQL, Mosquitto
# ============================================

$ErrorActionPreference = "Stop"

Write-Host ""
Write-Host "============================================" -ForegroundColor Cyan
Write-Host "  Smart Home IoT — Setup Script (Windows)" -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

# ── Check prerequisites ──────────────────────────────

function Test-Command($cmd) {
    try { Get-Command $cmd -ErrorAction Stop | Out-Null; return $true }
    catch { return $false }
}

$missing = @()
if (-not (Test-Command "php"))       { $missing += "PHP (https://windows.php.net/download/)" }
if (-not (Test-Command "composer"))  { $missing += "Composer (https://getcomposer.org/download/)" }
if (-not (Test-Command "node"))      { $missing += "Node.js (https://nodejs.org/)" }
if (-not (Test-Command "npm"))       { $missing += "npm (comes with Node.js)" }
if (-not (Test-Command "mysql"))     { $missing += "MySQL (https://dev.mysql.com/downloads/)" }

if ($missing.Count -gt 0) {
    Write-Host "  Missing prerequisites:" -ForegroundColor Red
    foreach ($m in $missing) {
        Write-Host "    - $m" -ForegroundColor Yellow
    }
    Write-Host ""
    Write-Host "  Install the above and re-run this script." -ForegroundColor Red
    exit 1
}

Write-Host "  [OK] PHP:       $(php -r 'echo PHP_VERSION;')" -ForegroundColor Green
Write-Host "  [OK] Composer:  $(composer --version 2>&1 | Select-String 'version' | ForEach-Object { $_.ToString().Trim() })" -ForegroundColor Green
Write-Host "  [OK] Node.js:   $(node -v)" -ForegroundColor Green
Write-Host "  [OK] npm:       $(npm -v)" -ForegroundColor Green
Write-Host ""

# ── Step 1: Environment file ─────────────────────────

Write-Host "[1/6] Setting up environment file..." -ForegroundColor Yellow

if (-not (Test-Path ".env")) {
    Copy-Item ".env.example" ".env"
    Write-Host "  Created .env from .env.example" -ForegroundColor Green
    Write-Host "  >> EDIT .env NOW with your database, MQTT, and API credentials <<" -ForegroundColor Magenta
} else {
    Write-Host "  .env already exists, skipping" -ForegroundColor DarkGray
}
Write-Host ""

# ── Step 2: Create database ──────────────────────────

Write-Host "[2/6] Checking database..." -ForegroundColor Yellow

$dbName = "smarthome_iot"
Write-Host "  Database name: $dbName"
Write-Host "  If the database doesn't exist, create it manually:"
Write-Host "    mysql -u root -p -e `"CREATE DATABASE IF NOT EXISTS $dbName;`"" -ForegroundColor DarkGray
Write-Host ""

# ── Step 3: Install PHP dependencies ─────────────────

Write-Host "[3/6] Installing PHP dependencies (composer install)..." -ForegroundColor Yellow
composer install --no-interaction --prefer-dist
Write-Host "  [OK] Composer packages installed" -ForegroundColor Green
Write-Host ""

# ── Step 4: Laravel setup ────────────────────────────

Write-Host "[4/6] Setting up Laravel..." -ForegroundColor Yellow

# Generate app key
php artisan key:generate --force
Write-Host "  [OK] App key generated" -ForegroundColor Green

# Publish Sanctum migrations
php artisan vendor:publish --tag=sanctum-migrations 2>$null
Write-Host "  [OK] Sanctum migrations published" -ForegroundColor Green

# Run migrations
Write-Host "  Running migrations..."
php artisan migrate --force
Write-Host "  [OK] Database migrated" -ForegroundColor Green

# Seed database
php artisan db:seed --force
Write-Host "  [OK] Database seeded" -ForegroundColor Green

# Storage link
php artisan storage:link 2>$null
Write-Host "  [OK] Storage linked" -ForegroundColor Green

Write-Host ""

# ── Step 5: Install frontend dependencies ────────────

Write-Host "[5/6] Installing frontend dependencies (npm install)..." -ForegroundColor Yellow
Push-Location frontend
npm install
Pop-Location
Write-Host "  [OK] Frontend packages installed" -ForegroundColor Green
Write-Host ""

# ── Step 6: Create frontend .env ─────────────────────

Write-Host "[6/6] Setting up frontend environment..." -ForegroundColor Yellow
$frontendEnv = "frontend\.env"
if (-not (Test-Path $frontendEnv)) {
    Copy-Item "frontend\.env.example" $frontendEnv
    Write-Host "  Created frontend/.env" -ForegroundColor Green
} else {
    Write-Host "  frontend/.env already exists, skipping" -ForegroundColor DarkGray
}
Write-Host ""

# ── Done ─────────────────────────────────────────────

Write-Host "============================================" -ForegroundColor Green
Write-Host "  Setup complete!" -ForegroundColor Green
Write-Host "============================================" -ForegroundColor Green
Write-Host ""
Write-Host "  Default login:" -ForegroundColor Cyan
Write-Host "    Email:    admin@smarthome.local"
Write-Host "    Password: password"
Write-Host ""
Write-Host "  Next steps:" -ForegroundColor Cyan
Write-Host "    1. Edit .env with your database password and MQTT settings"
Write-Host "    2. Start Mosquitto MQTT broker"
Write-Host "    3. Run: .\start.ps1"
Write-Host ""
