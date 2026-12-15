@echo off
rem Stoffstrom: Testserver mit einer Kopie der echten Daten fuellen (Doppelklick genuegt)
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "scripts\testserver-livedaten-holen.ps1"
echo.
pause
