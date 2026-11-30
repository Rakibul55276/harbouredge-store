# HarbourEdge store - add (or remove) showcase demo orders on Windows + XAMPP.
# demo-data-windows.bat         -> creates 6 demo companies/orders
# demo-data-windows.bat remove  -> deletes them (do this before going live)

$ErrorActionPreference = 'Continue'
$Project = Split-Path -Parent $PSScriptRoot
Set-Location $Project

$Php = $null
foreach ($candidate in @('C:\xampp\php83\php.exe', 'C:\xampp\php\php.exe')) {
    if (Test-Path $candidate) {
        $version = & $candidate -r "echo PHP_VERSION;" 2>$null
        if ($version -and ([version]($version -replace '[^0-9.].*$', '')) -ge [version]'8.3') { $Php = $candidate; break }
    }
}
if (-not $Php) { Write-Host "PHP 8.3 not found. Run setup-windows.bat first." -ForegroundColor Red; exit 1 }

if ($args -contains 'remove') {
    & $Php artisan harbouredge:demo-data --remove
} else {
    & $Php artisan harbouredge:demo-data
}
& $Php artisan responsecache:clear
