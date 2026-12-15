@echo off
setlocal
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\start-services.ps1"
set "START_EXIT=%ERRORLEVEL%"
echo.
if not "%START_EXIT%"=="0" echo Launcher exited with an error. Review the messages above.
echo The launcher window will stay open so you can read its output.
pause
exit /b %START_EXIT%
