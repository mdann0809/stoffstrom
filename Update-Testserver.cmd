@echo off
rem Stoffstrom: neues Update auf den TESTSERVER bringen (Doppelklick genuegt)
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "scripts\update-einspielen.ps1" -Ziel test
echo.
pause
