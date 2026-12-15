@echo off
setlocal
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\stop-services.ps1"
set "STOP_EXIT=%ERRORLEVEL%"
echo.
pause
exit /b %STOP_EXIT%
