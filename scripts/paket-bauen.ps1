# Stoffstrom – Paket für den Live-Server bauen (auf Mikes PC mit Laravel Herd)
#
# Aufruf im Projektordner (PowerShell):
#   powershell -ExecutionPolicy Bypass -File scripts\paket-bauen.ps1
#
# Ergebnis: releases\stoffstrom-JJJJMMTT-HHMM.zip
# Enthalten: Programm + Bibliotheken (vendor, ohne Entwickler-Werkzeuge).
# NICHT enthalten: .env (Passwörter), lokale Datenbank, Dokumente, Backups, Tests, .git.

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$php = Join-Path $env:USERPROFILE '.config\herd\bin\php85\php.exe'
$composer = Join-Path $env:USERPROFILE '.config\herd\bin\composer.phar'
if (-not (Test-Path $php)) { throw "PHP von Herd nicht gefunden: $php" }
if (-not (Test-Path $composer)) { throw "Composer von Herd nicht gefunden: $composer" }

$stamp = Get-Date -Format 'yyyyMMdd-HHmm'
$build = Join-Path $env:TEMP "stoffstrom-paket-$stamp"
$releases = Join-Path $root 'releases'
$zipPath = Join-Path $releases "stoffstrom-$stamp.zip"

Write-Host "1/4 Dateien zusammenstellen ..."
New-Item -ItemType Directory -Force $build, $releases | Out-Null
# robocopy: /E alle Unterordner, /XD Ordner auslassen, /XF Dateien auslassen
$excludeDirs = @('.git', '.claude', 'node_modules', 'vendor', 'tests', 'releases', 'storage', 'docs\entwurf', 'docs\verfuelltagebuch', 'docs\onenote-beispiele') | ForEach-Object { Join-Path $root $_ }
$excludeFiles = @('.env', '.env.backup', '.env.production', 'database.sqlite', 'database.sqlite-journal', '.phpunit.result.cache', 'Update-einspielen.cmd', 'Update-Testserver.cmd', 'Testserver-Livedaten-holen.cmd', 'SSH-Schluessel-einrichten.cmd')
robocopy $root $build /E /NFL /NDL /NJH /NJS /NP /XD $excludeDirs /XF $excludeFiles | Out-Null
if ($LASTEXITCODE -ge 8) { throw "Kopieren fehlgeschlagen (robocopy $LASTEXITCODE)" }

# Leere storage-Struktur (auf dem Server wird storage nie ueberschrieben, nur ergaenzt)
foreach ($dir in @('storage\app\private', 'storage\app\public', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs')) {
    New-Item -ItemType Directory -Force (Join-Path $build $dir) | Out-Null
    Set-Content -Path (Join-Path $build "$dir\.gitignore") -Value "*`n!.gitignore" -Encoding ascii
}
# Zwischenspeicher vom PC nicht mitnehmen
Get-ChildItem (Join-Path $build 'bootstrap\cache') -Filter *.php -ErrorAction SilentlyContinue | Remove-Item -Force

Write-Host "2/4 Bibliotheken ohne Entwickler-Werkzeuge installieren ..."
& $php $composer install --working-dir="$build" --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts
if ($LASTEXITCODE -ne 0) { throw "composer install fehlgeschlagen" }

Write-Host "3/4 ZIP packen ..."
if (Test-Path $zipPath) { Remove-Item $zipPath -Force }
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
# Datei fuer Datei, mit "/" als Trenner (der Linux-Server bei all-inkl braucht das; Windows wuerde "\" schreiben)
$zip = [System.IO.Compression.ZipFile]::Open($zipPath, [System.IO.Compression.ZipArchiveMode]::Create)
try {
    # Vollen Pfad nehmen (TEMP kann in Kurzschreibweise wie DANNEC~1 vorliegen)
    $buildFull = (Get-Item -LiteralPath $build).FullName.TrimEnd('\')
    $prefix = $buildFull.Length + 1
    Get-ChildItem -LiteralPath $buildFull -Recurse -File -Force | ForEach-Object {
        $entry = $_.FullName.Substring($prefix).Replace('\', '/')
        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $_.FullName, $entry, [System.IO.Compression.CompressionLevel]::Optimal) | Out-Null
    }
} finally {
    $zip.Dispose()
}

Write-Host "4/4 Aufraeumen ..."
Remove-Item -Recurse -Force $build

$size = [math]::Round((Get-Item $zipPath).Length / 1MB, 1)
Write-Host ""
Write-Host "Fertig: $zipPath ($size MB)" -ForegroundColor Green
Write-Host "Weiter mit docs\04_Livegang.md (Paket hochladen und entpacken)."
