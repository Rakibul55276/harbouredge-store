@echo off
title HarbourEdge demo data
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\demo-data-windows.ps1" %*
pause
