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

# After the Android build files change, old Gradle caches can break the build: clean once.
$androidFiles = @('android\settings.gradle.kts', 'android\app\build.gradle.kts', 'android\gradle.properties', 'android\gradle\wrapper\gradle-wrapper.properties')
$androidHash = ($androidFiles | ForEach-Object { (Get-FileHash $_ -Algorithm SHA256).Hash }) -join ''
$hashFile = Join-Path 'build' 'android-config.hash'
if (-not (Test-Path $hashFile) -or (Get-Content $hashFile -Raw).Trim() -ne $androidHash) {
    Write-Host "==> Cleaning old build files" -ForegroundColor Cyan
    flutter clean | Out-Null
    if (Test-Path 'android\.gradle') { Remove-Item 'android\.gradle' -Recurse -Force -ErrorAction SilentlyContinue }
    New-Item -ItemType Directory -Force -Path 'build' | Out-Null
    Set-Content -Path $hashFile -Value $androidHash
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
