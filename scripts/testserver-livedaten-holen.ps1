# Stoffstrom - Testserver mit einer Kopie der echten Daten fuellen
#
# Start per Doppelklick auf "Testserver-Livedaten-holen.cmd" im Projektordner.
#
# Ablauf (alles am Server, nichts geht ueber den PC):
#   1. Auf dem LIVE-Server ein frisches Backup anlegen (Datenbank + Dokumente)
#   2. Dieses Backup auf dem TESTSERVER einspielen
#      (der Testserver sichert vorher selbst seinen bisherigen Stand)
#
# Der Live-Server wird dabei NUR gelesen, dort aendert sich nichts.
# Danach sind auf dem Testserver alle Chargen, Kunden, Dokumente und Benutzer wie live -
# anmelden also mit den gewohnten Zugangsdaten.

$ErrorActionPreference = 'Stop'
$configPath = Join-Path $env:USERPROFILE '.stoffstrom-server.json'
if (-not (Test-Path $configPath)) { throw 'Server-Angaben fehlen. Bitte zuerst einmal "Update-einspielen.cmd" starten.' }
$cfg = Get-Content $configPath -Raw | ConvertFrom-Json
if (-not $cfg.testFolder) { throw 'Ordner des Testservers fehlt. Bitte zuerst einmal "Update-Testserver.cmd" starten.' }
if ($cfg.testFolder -eq $cfg.folder) { throw 'Testserver und Live-Server haben denselben Ordner - abgebrochen.' }
$target = "$($cfg.login)@$($cfg.server)"

$key = Join-Path $env:USERPROFILE '.ssh\stoffstrom_ed25519'
$sshArgs = @()
if (Test-Path $key) { $sshArgs = @('-i', $key) }

Write-Host ""
Write-Host "Kopiere die echten Daten vom LIVE-Server auf den TESTSERVER." -ForegroundColor Cyan
Write-Host "Live:  $($cfg.folder)   (wird nur gelesen)"
Write-Host "Test:  $($cfg.testFolder)   (wird ueberschrieben)"
$answer = Read-Host 'Alles auf dem Testserver wird ersetzt. Weiter? (j/n)'
if ($answer -notin @('j', 'J', 'ja', 'Ja')) { Write-Host 'Abgebrochen, nichts geaendert.'; exit 0 }

$remote = @(
    'set -e'
    "cd '$($cfg.folder)'"
    'test -f artisan || { echo "Live-Ordner falsch"; exit 1; }'
    'php artisan stoffstrom:backup'
    'BACKUP="$(pwd)/$(ls -t storage/app/backups/stoffstrom-backup-*.zip | head -n 1)"'
    'echo "Backup: $BACKUP"'
    "cd '$($cfg.testFolder)'"
    'test -f artisan || { echo "Test-Ordner falsch: dort ist noch keine Stoffstrom-App"; exit 1; }'
    'grep -q "^STOFFSTROM_TESTSYSTEM=true" .env || { echo "Abbruch: in der .env des Testservers fehlt STOFFSTROM_TESTSYSTEM=true"; exit 1; }'
    'php artisan stoffstrom:backup-wiederherstellen "$BACKUP" --force'
    'php artisan stoffstrom:aktualisieren'
) -join "`n"
$b64 = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($remote + "`n"))
& ssh @sshArgs $target "echo $b64 | base64 -d | bash"
if ($LASTEXITCODE -ne 0) { throw 'Das hat nicht geklappt - bitte die Meldungen oben an Claude schicken.' }

Write-Host ""
Write-Host "Fertig: Der Testserver hat jetzt die Daten von heute." -ForegroundColor Green
