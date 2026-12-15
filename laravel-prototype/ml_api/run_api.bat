@echo off
setlocal
cd /d "%~dp0"
call "%~dp0venv\Scripts\activate.bat"
if errorlevel 1 exit /b 1
python app.py
