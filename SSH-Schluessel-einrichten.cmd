@echo off
rem Stoffstrom: einmalig SSH-Schluessel einrichten, damit Updates ohne Passwort laufen
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "scripts\ssh-schluessel-einrichten.ps1"
echo.
pause
