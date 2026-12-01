# Runs the HarbourEdge app on a connected phone or an Android emulator, against the live store.
# Double-click run-app.bat. The storefront key is read from app-key.txt next to this script.

$ErrorActionPreference = 'Continue'
Set-Location $PSScriptRoot

function Fail($text) { Write-Host ""; Write-Host "ERROR: $text" -ForegroundColor Red; Read-Host "Press Enter to close"; exit 1 }

if (-not (Get-Command flutter -ErrorAction SilentlyContinue)) { Fail "Flutter is not on the PATH. Open a new terminal after installing Flutter." }
if (-not (Test-Path 'app-key.txt')) { Fail "app-key.txt is missing. Copy the key from the server file shop/storage/app/mobile-app-key.txt into mobile\app-key.txt." }
$Key = (Get-Content 'app-key.txt' -Raw).Trim() -replace '^X-STOREFRONT-KEY:\s*', ''
$Api = if ($args.Count -gt 0 -and $args[0] -eq 'local') { 'http://10.0.2.2:8000' } else { 'https://harboureg.com/shop' }

# pubspec.lock is generated per machine; an older one can pin packages this Flutter version cannot use.
if ((Test-Path 'pubspec.lock') -and ((Get-Item 'pubspec.lock').LastWriteTime -lt (Get-Item 'pubspec.yaml').LastWriteTime)) {
    Remove-Item 'pubspec.lock'
}

Write-Host "==> Getting packages" -ForegroundColor Cyan
flutter pub get
if ($LASTEXITCODE -ne 0) { Fail "flutter pub get failed. Send a screenshot of the messages above." }

Write-Host "==> Looking for a phone or emulator" -ForegroundColor Cyan
$devices = flutter devices --machine 2>$null | ConvertFrom-Json
$target = $devices | Where-Object { $_.targetPlatform -like 'android*' -or $_.targetPlatform -like 'ios*' } | Select-Object -First 1

if (-not $target) {
    $emulator = flutter emulators 2>$null | Select-String -Pattern '^(\S+)\s+.*android' | Select-Object -First 1
    if (-not $emulator) { Fail "No phone connected and no Android emulator found. Create one in Android Studio (Device Manager) or plug in a phone with USB debugging on." }
    $emulatorId = $emulator.Matches[0].Groups[1].Value
    Write-Host "Starting emulator $emulatorId (this can take a minute)..."
    flutter emulators --launch $emulatorId
    for ($i = 0; $i -lt 40 -and -not $target; $i++) {
        Start-Sleep -Seconds 5
        $devices = flutter devices --machine 2>$null | ConvertFrom-Json
        $target = $devices | Where-Object { $_.targetPlatform -like 'android*' } | Select-Object -First 1
    }
    if (-not $target) { Fail "The emulator did not start. Start it from Android Studio, then run this again." }
}

Write-Host "==> Running on $($target.name) against $Api" -ForegroundColor Cyan
flutter run -d $target.id --dart-define=API_BASE_URL=$Api --dart-define=STOREFRONT_KEY=$Key
Read-Host "Press Enter to close"
