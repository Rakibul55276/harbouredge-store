@echo off
setlocal
cd /d "%~dp0"
set "LOG=%~dp0emulator-test.log"
set "SDK=%LOCALAPPDATA%\Android\Sdk"
set "ADB=%SDK%\platform-tools\adb.exe"
set "PATH=C:\src\flutter\bin;%SDK%\platform-tools;%SDK%\emulator;%PATH%"
set "KEYFILE=%~dp0harbouredge-app-key.txt"
set "KEY="
echo HarbourEdge emulator test > "%LOG%"
if exist "%KEYFILE%" for /f "usebackq delims=" %%K in (`powershell -NoProfile -Command "((Get-Content -LiteralPath '%KEYFILE%' -Raw) -as [string]).Trim() -replace '^X-STOREFRONT-KEY:\s*', ''"`) do set "KEY=%%K"
if "%KEY%"=="" (
  echo No app key found. Run Build-HarbourEdge-APK.cmd once first.
  echo No app key >> "%LOG%"
  pause
  exit /b 1
)
set "FIREBASE="
for /f "usebackq delims=" %%F in (`powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0firebase-defines.ps1"`) do set "FIREBASE=%%F"
if "%FIREBASE%"=="" (echo Firebase: OFF >> "%LOG%") else (echo Firebase: ON >> "%LOG%")
set "MAPS="
set "HARBOUREDGE_MAPS_KEY="
if exist "%~dp0maps-key.txt" for /f "usebackq delims=" %%M in (`powershell -NoProfile -Command "((Get-Content -LiteralPath '%~dp0maps-key.txt' -Raw) -as [string]).Trim()"`) do set "HARBOUREDGE_MAPS_KEY=%%M"
if not "%HARBOUREDGE_MAPS_KEY%"=="" set "MAPS=--dart-define=MAPS_ENABLED=true"
if "%MAPS%"=="" (echo Maps: OFF >> "%LOG%") else (echo Maps: ON >> "%LOG%")
echo.
echo ==== Starting the emulator ====
start "HarbourEdge emulator" "%SDK%\emulator\emulator.exe" -avd HarbourEdge_Pixel_7 -no-snapshot-save
echo ==== Building the app (a few minutes) ====
call flutter pub get >> "%LOG%" 2>&1
call flutter build apk --release --dart-define=API_BASE_URL=https://shop.harboureg.com --dart-define=STOREFRONT_KEY=%KEY% %FIREBASE% %MAPS% >> "%LOG%" 2>&1 || goto failed
echo BUILD OK >> "%LOG%"
copy /y "build\app\outputs\flutter-apk\app-release.apk" "%USERPROFILE%\Downloads\HarbourEdge.apk" >nul && echo APK COPIED TO DOWNLOADS >> "%LOG%"
echo ==== Waiting for the emulator to finish starting ====
"%ADB%" wait-for-device
:boot
for /f "usebackq delims=" %%B in (`"%ADB%" shell getprop sys.boot_completed 2^>nul`) do set "BOOTED=%%B"
if not "%BOOTED%"=="1" (
  timeout /t 3 /nobreak >nul
  goto boot
)
echo EMULATOR READY >> "%LOG%"
echo ==== Installing and opening the app ====
"%ADB%" install -r "build\app\outputs\flutter-apk\app-release.apk" >> "%LOG%" 2>&1 || goto failed
"%ADB%" shell pm grant com.harbouredge.store android.permission.POST_NOTIFICATIONS >> "%LOG%" 2>&1
"%ADB%" shell monkey -p com.harbouredge.store -c android.intent.category.LAUNCHER 1 >> "%LOG%" 2>&1
echo APP STARTED >> "%LOG%"
echo.
echo ==== DONE: the app is open in the emulator ====
timeout /t 15
exit /b 0
:failed
echo FAILED >> "%LOG%"
echo.
echo Something failed. Details are in emulator-test.log in the mobile folder.
pause
exit /b 1
