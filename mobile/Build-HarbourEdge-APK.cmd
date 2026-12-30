@echo off
setlocal
cd /d "%~dp0"
set "KEYFILE=%~dp0harbouredge-app-key.txt"
if not exist "%KEYFILE%" if exist "%USERPROFILE%\harbouredge-app-key.txt" copy /y "%USERPROFILE%\harbouredge-app-key.txt" "%KEYFILE%" >nul
if not exist "%KEYFILE%" if exist "%~dp0app-key.txt" copy /y "%~dp0app-key.txt" "%KEYFILE%" >nul
if exist "%KEYFILE%" goto havekey
echo.
echo The app needs the store's app key once.
echo In cPanel File Manager open  shop/storage/app/mobile-app-key.txt  and copy the key.
echo.
set /p "KEY=Paste the key here and press Enter: "
if "%KEY%"=="" (
  echo No key entered. Run this file again.
  pause
  exit /b 1
)
> "%KEYFILE%" echo %KEY%
:havekey
set /p KEY=<"%KEYFILE%"
echo.
echo ==== Getting packages ====
call flutter pub get || goto failed
echo.
echo ==== Building the release APK (a few minutes) ====
echo Progress is saved to build.log in this folder. Keep this window open until it says DONE.
call flutter build apk --release --dart-define=API_BASE_URL=https://shop.harboureg.com --dart-define=STOREFRONT_KEY=%KEY% > "%~dp0build.log" 2>&1 || goto failed
copy /y "build\app\outputs\flutter-apk\app-release.apk" "%USERPROFILE%\Downloads\HarbourEdge.apk" >nul
echo.
echo ==== DONE ====
echo Your new app is in Downloads: HarbourEdge.apk
echo Send it to your phone (WhatsApp, USB or Google Drive) and install it.
pause
exit /b 0
:failed
echo.
if exist "%~dp0build.log" powershell -NoProfile -Command "Get-Content -Tail 40 '%~dp0build.log'"
echo.
echo ==== BUILD FAILED - send a screenshot of this window to Claude ====
pause
exit /b 1
