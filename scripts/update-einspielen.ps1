# Stoffstrom - Update auf den Live-Server bringen (alles in einem Schritt)
#
# Start per Doppelklick auf "Update-einspielen.cmd" im Projektordner.
#
# Ablauf:
#   1. Paket bauen (scripts\paket-bauen.ps1)
#   2. Paket hochladen (scp)                  -> fragt nach dem SSH-Passwort
#   3. Am Server entpacken und einspielen     -> fragt noch einmal nach dem SSH-Passwort
#      (stoffstrom:aktualisieren macht vorher selbst ein Backup)
#
# Die Server-Angaben (Login, Server, Ordner) werden beim ersten Mal abgefragt und in
# %USERPROFILE%\.stoffstrom-server.json gespeichert - NICHT im Projekt, kein Passwort.

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$configPath = Join-Path $env:USERPROFILE '.stoffstrom-server.json'

function Read-Config {
    if (Test-Path $configPath) {
        return Get-Content $configPath -Raw | ConvertFrom-Json
    }
    Write-Host "Erster Start: bitte die Server-Angaben aus dem KAS eingeben (nur einmal noetig)." -ForegroundColor Cyan
    $cfg = [pscustomobject]@{
        login  = (Read-Host 'SSH-Login  (z. B. ssh-w0123456)').Trim()
        server = (Read-Host 'SSH-Server (z. B. w0123456.kasserver.com)').Trim()
        folder = (Read-Host 'App-Ordner auf dem Server (z. B. /www/htdocs/w0123456/stoffstrom.firma.de)').Trim().TrimEnd('/')
    }
    if (-not $cfg.login -or -not $cfg.server -or -not $cfg.folder.StartsWith('/')) {
        throw 'Angaben unvollstaendig (der Ordner muss mit / beginnen). Bitte noch einmal starten.'
    }
    $cfg | ConvertTo-Json | Set-Content -Path $configPath -Encoding utf8
    Write-Host "Gespeichert in $configPath" -ForegroundColor Green
    return $cfg
}

$cfg = Read-Config
$target = "$($cfg.login)@$($cfg.server)"

# SSH-Schluessel vorhanden (SSH-Schluessel-einrichten.cmd)? Dann ohne Passwort.
$key = Join-Path $env:USERPROFILE '.ssh\stoffstrom_ed25519'
$sshArgs = @()
$pwHint = 'Jetzt das SSH-Passwort eingeben (beim Tippen ist nichts zu sehen - das ist normal).'
if (Test-Path $key) {
    $sshArgs = @('-i', $key)
    $pwHint = 'Mit SSH-Schluessel - kein Passwort noetig (falls doch gefragt: Passwort eingeben).'
}

Write-Host ""
Write-Host "=== Schritt 1 von 3: Paket bauen ===" -ForegroundColor Cyan
& (Join-Path $PSScriptRoot 'paket-bauen.ps1')
$zip = Get-ChildItem (Join-Path $root 'releases') -Filter 'stoffstrom-*.zip' | Sort-Object LastWriteTime -Descending | Select-Object -First 1
if (-not $zip) { throw 'Kein Paket gefunden.' }

Write-Host ""
Write-Host "=== Schritt 2 von 3: Hochladen ===" -ForegroundColor Cyan
Write-Host $pwHint -ForegroundColor Yellow
& scp @sshArgs $zip.FullName "${target}:$($cfg.folder)/stoffstrom-update.zip"
if ($LASTEXITCODE -ne 0) { throw 'Hochladen fehlgeschlagen. Am Server hat sich nichts geaendert.' }

Write-Host ""
Write-Host "=== Schritt 3 von 3: Am Server einspielen ===" -ForegroundColor Cyan
if (-not $sshArgs) { Write-Host "Noch einmal das SSH-Passwort eingeben." -ForegroundColor Yellow }
# Befehle fuer den Server; als Base64 uebergeben, damit keine Anfuehrungszeichen verloren gehen
$remote = @(
    'set -e'
    "cd '$($cfg.folder)'"
    'test -f artisan || { echo "Falscher Ordner: keine Stoffstrom-App gefunden"; exit 1; }'
    'php -r ''$z = new ZipArchive; if ($z->open("stoffstrom-update.zip") !== true) { fwrite(STDERR, "ZIP defekt\n"); exit(1); } $z->extractTo("."); $z->close(); echo "Paket entpackt\n";'''
    'rm -f stoffstrom-update.zip'
    'php artisan stoffstrom:aktualisieren'
) -join "`n"
$b64 = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($remote + "`n"))
& ssh @sshArgs $target "echo $b64 | base64 -d | bash"
if ($LASTEXITCODE -ne 0) { throw 'Beim Einspielen ist etwas schiefgegangen - bitte die Meldungen oben an Claude schicken.' }

Write-Host ""
Write-Host "Update ist online. Seite im Browser einmal neu laden." -ForegroundColor Green
