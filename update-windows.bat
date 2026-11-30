@echo off
title HarbourEdge store update
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\update-windows.ps1"
pause
