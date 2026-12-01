# HarbourEdge store - apply updates to an already-installed store (Windows + XAMPP).
# Run via update-windows.bat (double-click). Never wipes data: it only runs new migrations,
# applies the payment settings and clears caches.

$ErrorActionPreference = 'Continue'
$Project = Split-Path -Parent $PSScriptRoot
Set-Location $Project

function Fail($text) { Write-Host ""; Write-Host "ERROR: $text" -ForegroundColor Red; Read-Host "Press Enter to close"; exit 1 }

$Php = $null
foreach ($candidate in @('C:\xampp\php83\php.exe', 'C:\xampp\php\php.exe')) {
    if (Test-Path $candidate) {
        $version = & $candidate -r "echo PHP_VERSION;" 2>$null
        if ($version -and ([version]($version -replace '[^0-9.].*$', '')) -ge [version]'8.3') { $Php = $candidate; break }
    }
}
if (-not $Php) { Fail "PHP 8.3 not found. Run setup-windows.bat first." }
if (-not (Test-Path (Join-Path $Project 'storage\installed'))) { Fail "The store is not installed yet. Run setup-windows.bat first." }

$PhpDir = Split-Path -Parent $Php
$Composer = Join-Path $PhpDir 'composer.phar'
$NeedsPackages = (-not (Test-Path (Join-Path $Project 'vendor\autoload.php'))) -or ((Get-Item (Join-Path $Project 'composer.lock')).LastWriteTime -gt (Get-Item (Join-Path $Project 'vendor\autoload.php')).LastWriteTime)
if ($NeedsPackages) {
    Write-Host "==> Installing new libraries (composer install) - this can take a few minutes" -ForegroundColor Cyan
    if (-not (Test-Path $Composer)) {
        Invoke-WebRequest 'https://getcomposer.org/download/latest-stable/composer.phar' -OutFile $Composer -ErrorAction Stop
    }
    & $Php $Composer install --no-interaction --prefer-dist
    if ($LASTEXITCODE -ne 0) { Fail "composer install failed. Send a screenshot of the messages above." }
}

# The store runs with debugging off: faster API (its metadata is cached) and no error details shown.
$EnvFile = Join-Path $Project '.env'
(Get-Content $EnvFile -Raw) -replace '(?m)^APP_DEBUG=true', 'APP_DEBUG=false' | Set-Content $EnvFile -Encoding UTF8 -NoNewline

Write-Host "==> Running new database migrations" -ForegroundColor Cyan
& $Php artisan migrate --force
if ($LASTEXITCODE -ne 0) { Fail "Migration failed. Send a screenshot of the messages above." }

Write-Host "==> Applying payment settings (Moyasar, bank transfer, cash on delivery)" -ForegroundColor Cyan
& $Php artisan db:seed --class="Database\Seeders\HarbourEdgePaymentSeeder" --force
if ($LASTEXITCODE -ne 0) { Fail "Payment settings failed. Send a screenshot of the messages above." }

Write-Host "==> Applying Saudi delivery settings (regions, rates, pickup)" -ForegroundColor Cyan
& $Php artisan db:seed --class="Database\Seeders\HarbourEdgeShippingSeeder" --force
if ($LASTEXITCODE -ne 0) { Fail "Delivery settings failed. Send a screenshot of the messages above." }

Write-Host "==> Applying company details, policy pages and branding" -ForegroundColor Cyan
& $Php artisan db:seed --class="Database\Seeders\HarbourEdgeContentSeeder" --force
if ($LASTEXITCODE -ne 0) { Fail "Company content failed. Send a screenshot of the messages above." }

Write-Host "==> Mobile app API key" -ForegroundColor Cyan
& $Php artisan harbouredge:app-key

Write-Host "==> Clearing caches" -ForegroundColor Cyan
& $Php artisan optimize:clear
& $Php artisan responsecache:clear
& $Php artisan bagisto-api-platform:warm-cache

Write-Host ""
Write-Host "Update done. Start the store with setup-windows.bat (or refresh the page if it is already running)." -ForegroundColor Green
