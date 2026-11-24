@echo off
rem Stoffstrom: neues Update auf den Live-Server bringen (Doppelklick genuegt)
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "scripts\update-einspielen.ps1"
echo.
pause
