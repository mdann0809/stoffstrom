# Stoffstrom - SSH-Schluessel einrichten, damit Updates ohne Passwort laufen (einmalig)
#
# Start per Doppelklick auf "SSH-Schluessel-einrichten.cmd" im Projektordner.
#
#   1. Erzeugt auf diesem PC ein Schluesselpaar: %USERPROFILE%\.ssh\stoffstrom_ed25519 (+ .pub)
#      Der private Teil bleibt auf dem PC und wird nie weitergegeben.
#   2. Haengt den oeffentlichen Teil (.pub) auf dem Server an ~/.ssh/authorized_keys an
#      -> fragt EIN letztes Mal nach dem SSH-Passwort.
#   3. Testet die Anmeldung ohne Passwort.
#
# Rueckgaengig: auf dem Server die Zeile "stoffstrom-update" aus ~/.ssh/authorized_keys loeschen
# und auf dem PC die beiden Dateien stoffstrom_ed25519* loeschen.

$ErrorActionPreference = 'Stop'
$configPath = Join-Path $env:USERPROFILE '.stoffstrom-server.json'
$sshDir = Join-Path $env:USERPROFILE '.ssh'
$key = Join-Path $sshDir 'stoffstrom_ed25519'

if (-not (Test-Path $configPath)) {
    throw 'Server-Angaben fehlen. Bitte zuerst einmal "Update-einspielen.cmd" starten.'
}
$cfg = Get-Content $configPath -Raw | ConvertFrom-Json
$target = "$($cfg.login)@$($cfg.server)"

Write-Host "=== Schritt 1 von 3: Schluessel auf diesem PC erzeugen ===" -ForegroundColor Cyan
if (Test-Path $key) {
    Write-Host "Schluessel ist schon da: $key"
} else {
    New-Item -ItemType Directory -Force $sshDir | Out-Null
    # -N '""' = ohne Zusatz-Passwort (geschuetzt durch die Windows-Anmeldung)
    & ssh-keygen -q -t ed25519 -N '""' -C 'stoffstrom-update' -f $key
    if ($LASTEXITCODE -ne 0 -or -not (Test-Path "$key.pub")) { throw 'Schluessel konnte nicht erzeugt werden.' }
    Write-Host "Erzeugt: $key" -ForegroundColor Green
}

Write-Host ""
Write-Host "=== Schritt 2 von 3: Schluessel auf den Server bringen ===" -ForegroundColor Cyan
Write-Host "Jetzt EIN LETZTES MAL das SSH-Passwort eingeben (beim Tippen ist nichts zu sehen)." -ForegroundColor Yellow
$pub = (Get-Content "$key.pub" -Raw).Trim()
$remote = @(
    'set -e'
    'mkdir -p ~/.ssh'
    'chmod 700 ~/.ssh'
    'touch ~/.ssh/authorized_keys'
    'chmod 600 ~/.ssh/authorized_keys'
    "grep -qF '$pub' ~/.ssh/authorized_keys || echo '$pub' >> ~/.ssh/authorized_keys"
    'echo "Schluessel hinterlegt"'
) -join "`n"
$b64 = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($remote + "`n"))
& ssh -o PubkeyAuthentication=no $target "echo $b64 | base64 -d | bash"
if ($LASTEXITCODE -ne 0) { throw 'Hinterlegen auf dem Server hat nicht geklappt (Passwort falsch?). Einfach noch einmal starten.' }

Write-Host ""
Write-Host "=== Schritt 3 von 3: Test ohne Passwort ===" -ForegroundColor Cyan
& ssh -i $key -o BatchMode=yes -o IdentitiesOnly=yes $target 'echo Anmeldung mit Schluessel klappt'
if ($LASTEXITCODE -ne 0) {
    Write-Host ""
    Write-Host "Der Server nimmt den Schluessel (noch) nicht an. Nicht schlimm: Updates gehen weiter mit Passwort." -ForegroundColor Yellow
    Write-Host "Bitte diese Meldung an Claude schicken."
    exit 1
}
Write-Host ""
Write-Host "Fertig. Ab jetzt laeuft 'Update-einspielen.cmd' ohne Passwort." -ForegroundColor Green
