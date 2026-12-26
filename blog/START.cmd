@echo off
cd /d "%~dp0"
set TB_OPEN=1
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0start.ps1"
pause
