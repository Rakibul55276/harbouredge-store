@echo off
setlocal
cd /d "%~dp0"
set "KEYFILE=%~dp0harbouredge-app-key.txt"
set "KEY="
if exist "%KEYFILE%" for /f "usebackq delims=" %%K in (`powershell -NoProfile -Command "((Get-Content -LiteralPath '%KEYFILE%' -Raw) -as [string]).Trim() -replace '^X-STOREFRONT-KEY:\s*', ''"`) do set "KEY=%%K"
if not "%KEY%"=="" goto havekey
echo.
echo The app needs the store's current app key.
echo In cPanel File Manager open  shop/storage/app/mobile-app-key.txt  and copy the whole line.
echo.
set /p "RAW=Paste it here and press Enter: "
if "%RAW%"=="" (
  echo No key entered. Run this file again.
  pause
  exit /b 1
)
> "%KEYFILE%" echo %RAW%
for /f "usebackq delims=" %%K in (`powershell -NoProfile -Command "((Get-Content -LiteralPath '%KEYFILE%' -Raw) -as [string]).Trim() -replace '^X-STOREFRONT-KEY:\s*', ''"`) do set "KEY=%%K"
:havekey
echo.
echo ==== Checking the key with the live store ====
powershell -NoProfile -Command "try { $r = Invoke-WebRequest -UseBasicParsing -Uri 'https://shop.harboureg.com/api/harbouredge/home-banners' -Headers @{ 'X-STOREFRONT-KEY' = '%KEY%' }; if ($r.StatusCode -eq 200) { Write-Host 'Key accepted by the store.' -ForegroundColor Green; exit 0 } } catch { }; Write-Host 'The store REJECTED this key. Delete harbouredge-app-key.txt and run this again with the key from the server.' -ForegroundColor Red; exit 1" || goto badkey
echo.
echo ==== Push notifications (Firebase) ====
set "FIREBASE="
for /f "usebackq delims=" %%F in (`powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0firebase-defines.ps1"`) do set "FIREBASE=%%F"
if "%FIREBASE%"=="" (
  echo No android\app\google-services.json found: building WITHOUT push notifications.
) else (
  echo Firebase settings found: push notifications are ON.
)
echo.
set "MAPS="
set "HARBOUREDGE_MAPS_KEY="
if exist "%~dp0maps-key.txt" for /f "usebackq delims=" %%M in (`powershell -NoProfile -Command "((Get-Content -LiteralPath '%~dp0maps-key.txt' -Raw) -as [string]).Trim()"`) do set "HARBOUREDGE_MAPS_KEY=%%M"
if not "%HARBOUREDGE_MAPS_KEY%"=="" set "MAPS=--dart-define=MAPS_ENABLED=true"
if "%MAPS%"=="" (
  echo No maps-key.txt found: the app fills the address from GPS without a map.
) else (
  echo Google Maps key found: customers confirm the pin on a map.
)
echo.
echo ==== Cleaning old builds and caches ====
call flutter clean
if exist "%USERPROFILE%\Downloads\HarbourEdge.apk" del /q "%USERPROFILE%\Downloads\HarbourEdge.apk"
echo.
echo ==== Getting packages ====
call flutter pub get || goto failed
echo.
echo ==== Building the release APK (a few minutes) ====
echo Progress is saved to build.log in this folder. Keep this window open until it says DONE.
call flutter build apk --release --dart-define=API_BASE_URL=https://shop.harboureg.com --dart-define=STOREFRONT_KEY=%KEY% %FIREBASE% %MAPS% > "%~dp0build.log" 2>&1 || goto failed
copy /y "build\app\outputs\flutter-apk\app-release.apk" "%USERPROFILE%\Downloads\HarbourEdge.apk" >nul
echo.
echo ==== DONE ====
echo Your new app is in Downloads: HarbourEdge.apk
echo Uninstall the old app on the phone first, then install this one.
pause
exit /b 0
:badkey
> "%~dp0build.log" echo KEY REJECTED BY THE STORE
pause
exit /b 1
:failed
echo.
if exist "%~dp0build.log" powershell -NoProfile -Command "Get-Content -Tail 40 '%~dp0build.log'"
echo.
echo ==== BUILD FAILED - tell Claude "check" ====
pause
exit /b 1
