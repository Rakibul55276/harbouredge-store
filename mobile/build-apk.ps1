# Builds an installable Android APK of the HarbourEdge app (live store) for testing on phones.
# Double-click build-apk.bat. Signed with the debug key: fine for testing, not for Google Play.

$ErrorActionPreference = 'Continue'
Set-Location $PSScriptRoot

function Fail($text) { Write-Host ""; Write-Host "ERROR: $text" -ForegroundColor Red; Read-Host "Press Enter to close"; exit 1 }

if (-not (Test-Path 'app-key.txt')) { Fail "app-key.txt is missing (key from the server file shop/storage/app/mobile-app-key.txt)." }
$Key = (Get-Content 'app-key.txt' -Raw).Trim() -replace '^X-STOREFRONT-KEY:\s*', ''

Write-Host "==> Building the APK (a few minutes)" -ForegroundColor Cyan
flutter build apk --release --dart-define=API_BASE_URL=https://harboureg.com/shop --dart-define=STOREFRONT_KEY=$Key
if ($LASTEXITCODE -ne 0) { Fail "The build failed. Send a screenshot of the messages above." }

$apk = Join-Path $PSScriptRoot 'build\app\outputs\flutter-apk\app-release.apk'
$copy = Join-Path $PSScriptRoot 'HarbourEdge.apk'
Copy-Item $apk $copy -Force
Write-Host ""
Write-Host "APK ready: $copy" -ForegroundColor Green
explorer.exe "/select,$copy"
Read-Host "Press Enter to close"
