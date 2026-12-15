# Stoffstrom - Update auf den Server bringen (alles in einem Schritt)
#
# Start per Doppelklick im Projektordner:
#   "Update-Testserver.cmd"   -> Testserver (gefahrlos ausprobieren)
#   "Update-einspielen.cmd"   -> Live-Server (echter Betrieb, mit Sicherheitsabfrage)
#
# Ablauf:
#   1. Paket bauen (scripts\paket-bauen.ps1)
#   2. Paket hochladen (scp)
#   3. Am Server entpacken und einspielen (stoffstrom:aktualisieren macht vorher selbst ein Backup)
#
# Die Server-Angaben werden beim ersten Mal abgefragt und in %USERPROFILE%\.stoffstrom-server.json
# gespeichert - NICHT im Projekt, kein Passwort. Live und Test liegen beim selben all-inkl-Konto,
# also gleicher SSH-Login und Server, nur ein anderer Ordner ("folder" bzw. "testFolder").

param(
    [ValidateSet('live', 'test')]
    [string]$Ziel = 'live'
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$configPath = Join-Path $env:USERPROFILE '.stoffstrom-server.json'

function Save-Config($cfg) {
    $cfg | ConvertTo-Json | Set-Content -Path $configPath -Encoding utf8
    Write-Host "Gespeichert in $configPath" -ForegroundColor Green
}

function Read-Config {
    if (Test-Path $configPath) {
        $cfg = Get-Content $configPath -Raw | ConvertFrom-Json
    } else {
        Write-Host "Erster Start: bitte die Server-Angaben aus dem KAS eingeben (nur einmal noetig)." -ForegroundColor Cyan
        $cfg = [pscustomobject]@{
            login  = (Read-Host 'SSH-Login  (z. B. ssh-w0123456)').Trim()
            server = (Read-Host 'SSH-Server (z. B. w0123456.kasserver.com)').Trim()
            folder = (Read-Host 'Ordner der LIVE-App auf dem Server (z. B. /www/htdocs/w0123456/stoffstrom.firma.de)').Trim().TrimEnd('/')
        }
        if (-not $cfg.login -or -not $cfg.server -or -not $cfg.folder.StartsWith('/')) {
            throw 'Angaben unvollstaendig (der Ordner muss mit / beginnen). Bitte noch einmal starten.'
        }
        Save-Config $cfg
    }
    if ($Ziel -eq 'test' -and -not $cfg.testFolder) {
        Write-Host "Erster Start fuer den Testserver: bitte den Ordner der TEST-App eingeben (nur einmal noetig)." -ForegroundColor Cyan
        $test = (Read-Host 'Ordner der TEST-App (z. B. /www/htdocs/w0123456/test-stoffstrom.firma.de)').Trim().TrimEnd('/')
        if (-not $test.StartsWith('/')) { throw 'Der Ordner muss mit / beginnen. Bitte noch einmal starten.' }
        if ($test -eq $cfg.folder) { throw 'Das ist der Ordner der LIVE-App. Der Testserver braucht einen eigenen Ordner.' }
        $cfg | Add-Member -NotePropertyName testFolder -NotePropertyValue $test -Force
        Save-Config $cfg
    }
    return $cfg
}

$cfg = Read-Config
$target = "$($cfg.login)@$($cfg.server)"
$folder = if ($Ziel -eq 'test') { $cfg.testFolder } else { $cfg.folder }

Write-Host ""
if ($Ziel -eq 'test') {
    Write-Host "############  ZIEL: TESTSERVER  ############" -ForegroundColor Black -BackgroundColor Yellow
} else {
    Write-Host "############  ZIEL: LIVE-SERVER (echter Betrieb)  ############" -ForegroundColor White -BackgroundColor DarkRed
}
Write-Host "Ordner: $folder"

# Sicherheitsabfrage vor LIVE (Mike, 15.12.2026): live nur der abgeschlossene Stand vom Zweig "main",
# alles gespeichert (committet). Sonst muss man bewusst LIVE eintippen.
if ($Ziel -eq 'live') {
    Push-Location $root
    $branch = (git branch --show-current 2>$null)
    $dirty = (git status --porcelain 2>$null)
    Pop-Location
    $warn = @()
    if ($branch -and $branch -ne 'main') { $warn += "Du bist auf dem Entwicklungszweig '$branch', nicht auf 'main'." }
    if ($dirty) { $warn += 'Es gibt Aenderungen, die noch nicht gespeichert (committet) sind.' }
    if ($warn.Count -gt 0) {
        Write-Host ""
        $warn | ForEach-Object { Write-Host "ACHTUNG: $_" -ForegroundColor Red }
        Write-Host "Normalerweise kommt so ein Stand zuerst auf den TESTSERVER (Update-Testserver.cmd)." -ForegroundColor Yellow
        $answer = Read-Host 'Trotzdem LIVE einspielen? Dann LIVE eintippen, sonst Enter'
        if ($answer -cne 'LIVE') { Write-Host 'Abgebrochen, am Server hat sich nichts geaendert.'; exit 0 }
    }
}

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
& scp @sshArgs $zip.FullName "${target}:$folder/stoffstrom-update.zip"
if ($LASTEXITCODE -ne 0) { throw 'Hochladen fehlgeschlagen. Am Server hat sich nichts geaendert.' }

Write-Host ""
Write-Host "=== Schritt 3 von 3: Am Server einspielen ===" -ForegroundColor Cyan
if (-not $sshArgs) { Write-Host "Noch einmal das SSH-Passwort eingeben." -ForegroundColor Yellow }
# Befehle fuer den Server; als Base64 uebergeben, damit keine Anfuehrungszeichen verloren gehen
$remote = @(
    'set -e'
    "cd '$folder'"
    'test -f artisan || { echo "Falscher Ordner: keine Stoffstrom-App gefunden"; exit 1; }'
    'php -r ''$z = new ZipArchive; if ($z->open("stoffstrom-update.zip") !== true) { fwrite(STDERR, "ZIP defekt\n"); exit(1); } $z->extractTo("."); $z->close(); echo "Paket entpackt\n";'''
    'rm -f stoffstrom-update.zip'
    'php artisan stoffstrom:aktualisieren'
) -join "`n"
$b64 = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($remote + "`n"))
& ssh @sshArgs $target "echo $b64 | base64 -d | bash"
if ($LASTEXITCODE -ne 0) { throw 'Beim Einspielen ist etwas schiefgegangen - bitte die Meldungen oben an Claude schicken.' }

Write-Host ""
if ($Ziel -eq 'test') {
    Write-Host "Update ist auf dem TESTSERVER. Seite im Browser einmal neu laden." -ForegroundColor Green
} else {
    Write-Host "Update ist online. Seite im Browser einmal neu laden." -ForegroundColor Green
}
