# Livegang bei all-inkl (Stufe 4) – Schritt für Schritt

Ziel: Stoffstrom läuft unter **https://stoffstrom.kwr-alex.de** auf dem Webhosting der Firma bei all-inkl (Tarif Premium oder Business, also **mit SSH-Zugang**). Danach könnt ihr die App im Büro, am Handy und mit den Fahrern nutzen.

> **Erst prüfen, dann klicken:** Die Menünamen im KAS habe ich aus den offiziellen all-inkl-Anleitungen (Links unten). Die Oberfläche kann sich leicht ändern. Passt etwas nicht (z. B. lässt sich der Ordner `public` nicht als Ziel einstellen), **hier aufhören** und mit Claude besprechen – keine Umwege auf eigene Faust (Arbeitsanweisung Kap. 2).

Dauer beim ersten Mal: ca. 1–2 Stunden. Die SSL-Freischaltung kann bei neuen Subdomains ein paar Stunden dauern.

---

## Teil A – Im KAS einrichten (Browser, kas.all-inkl.com)

### A1. Ordner und Subdomain
1. Im KAS links **Subdomain** öffnen und eine neue Subdomain **`stoffstrom`** für `kwr-alex.de` anlegen.
2. Als Zielverzeichnis (Feld für den Pfad/Webspace) eintragen: **`/stoffstrom/public/`**
   - Wichtig: Die Adresse muss auf den Unterordner **`public`** zeigen, nicht auf `stoffstrom` selbst. Sonst wären Programmdateien und die `.env` (Passwörter) im Internet abrufbar.
   - Falls der Ordner noch nicht existiert, legt ihn das KAS an oder ihr legt ihn per FTP an.
3. Speichern.

### A2. PHP-Version
1. Bei der Subdomain auf **Bearbeiten** (Stift-Symbol) klicken.
2. Bei der PHP-Version **8.4 oder neuer** wählen, am besten **8.5** (die Bibliotheken von Laravel 13 brauchen PHP 8.4.1 oder neuer). Speichern.

### A3. SSL (https)
1. Bei der Subdomain auf **Bearbeiten** → **SSL-Schutz** → Bearbeiten.
2. Reiter **Let's Encrypt**: Hinweis bestätigen und **Zertifikat holen und installieren**.
3. Ist dort auch „SSL erzwingen“ o. Ä. auswählbar, darf das an sein – Stoffstrom leitet aber ohnehin selbst auf https um.

### A4. Datenbank
1. Im KAS links **Datenbank** → neue Datenbank anlegen. Kommentar z. B. „Stoffstrom“.
2. Passwort automatisch erzeugen lassen.
3. **Datenbank-Name, Benutzer und Passwort** notieren – am besten direkt in einen Passwort-Manager, **nicht** per E-Mail verschicken. Der Zugriff bleibt auf „localhost“ beschränkt (so ist es richtig).

### A5. SSH einschalten
1. SSH lässt sich nur im **Hauptaccount** aktivieren (all-inkl-Anleitung, Link unten).
2. Anmeldung per SSH: mit dem im KAS angezeigten **SSH-Login** und dem **Passwort des Haupt-FTP-Benutzers**. Den **Servernamen** (z. B. `w0xxxxxx.kasserver.com`) zeigt das KAS ebenfalls an.
3. Bei der SSH-Einstellung „Standard-PHP-Version“ ebenfalls **8.4 oder neuer**, am besten **8.5**, wählen (die PHP-Version für SSH ist getrennt von der der Subdomain).

---

## Teil B – Paket bauen (auf deinem PC)

1. Projektordner im Explorer öffnen → in die Adresszeile `powershell` tippen → Enter.
2. Diesen Befehl einfügen und Enter:
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\paket-bauen.ps1
   ```
3. Nach ca. 1 Minute steht da: `Fertig: …\releases\stoffstrom-JJJJMMTT-HHMM.zip (ca. 15 MB)`.

Das Paket enthält das Programm und alle Bibliotheken – **keine** Passwörter, **keine** Datenbank, **keine** Dokumente.

---

## Teil C – Hochladen und einrichten (per SSH)

Windows bringt die Programme `ssh` und `scp` schon mit. In den Befehlen `LOGIN` und `SERVER` durch die Angaben aus dem KAS ersetzen (A5).

### C1. Paket hochladen
```powershell
scp releases\stoffstrom-JJJJMMTT-HHMM.zip LOGIN@SERVER:stoffstrom/
```
(Alternativ mit einem FTP-Programm in den Ordner `stoffstrom` hochladen.)

### C2. Am Server anmelden
```powershell
ssh LOGIN@SERVER
```
Dann auf dem Server:
```bash
cd stoffstrom
php -v
```
`php -v` muss **8.4 oder höher** zeigen. Sonst die SSH-PHP-Version im KAS umstellen (A5).

### C3. Paket entpacken
```bash
php -r '$z = new ZipArchive; $z->open("stoffstrom-JJJJMMTT-HHMM.zip"); $z->extractTo("."); $z->close(); echo "entpackt\n";'
```
(Das geht ohne Zusatzprogramm, nur mit PHP.)

### C4. Einstellungen (.env) anlegen
```bash
cp .env.live.example .env
nano .env
```
Bei `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` die Werte aus A4 eintragen. Speichern in nano: `Strg+O`, Enter, `Strg+X`.
(Gibt es `nano` nicht: die Datei `.env` mit einem FTP-Programm herunterladen, im Editor ausfüllen, wieder hochladen.)

### C5. Einrichten lassen
```bash
php artisan stoffstrom:live-einrichten
```
Der Befehl prüft PHP, Erweiterungen, Ordner und Datenbank, erzeugt die geheimen Schlüssel, legt alle Tabellen an und füllt die Vorbelegung (Einstufungen, Gruben, AVV). Steht irgendwo ein rotes ✗, steht darunter, was zu tun ist – beheben und den Befehl noch einmal starten.

Am Ende zeigt er die **Cron-Adresse** für das nächtliche Backup an. **Notieren und geheim halten.**

### C6. Daten übernehmen – oder neu starten
**Variante 1: Alles vom PC übernehmen** (Chargen, Kunden, Container, Benutzer mit ihren Passwörtern, Dokumente):
1. Auf dem PC im Projektordner (PowerShell):
   ```powershell
   & "$env:USERPROFILE\.config\herd\bin\php85\php.exe" artisan stoffstrom:backup
   ```
   Es entsteht `storage\app\backups\stoffstrom-backup-….zip`.
2. Hochladen:
   ```powershell
   scp storage\app\backups\stoffstrom-backup-DATUM.zip LOGIN@SERVER:stoffstrom/
   ```
3. Auf dem Server:
   ```bash
   php artisan stoffstrom:backup-wiederherstellen stoffstrom-backup-DATUM.zip --force
   rm stoffstrom-backup-DATUM.zip
   ```

**Variante 2: Leer starten** und ersten Benutzer anlegen:
```bash
php artisan stoffstrom:benutzer-anlegen
```

> **Ab dem Livegang nur noch online arbeiten.** Die Version auf dem PC ist danach nur noch zum Ausprobieren da – sonst gibt es zwei verschiedene Datenstände.

### C7. Paket-ZIP auf dem Server löschen
```bash
rm stoffstrom-JJJJMMTT-HHMM.zip
exit
```

---

## Teil D – Nächtliches Backup (Cronjob)

1. Im KAS links **Tools → Cronjobs** → **Cronjob anlegen**.
2. Als Adresse die **Cron-Adresse aus C5** eintragen (`https://stoffstrom.kwr-alex.de/cron/…`).
3. Zeit: **täglich, z. B. 02:30 Uhr**. Kommentar: „Stoffstrom Backup“. Speichern.
4. Am nächsten Morgen in Stoffstrom unter **Verwaltung → Export & Backup** nachsehen: Dort muss ein Backup von heute Nacht stehen.

Der Cronjob macht: Backup (Datenbank + alle Dateien), löscht Backups älter als 30 Tage, meldet fällige Wiedervorlagen, räumt alte Export-Dateien auf.

**Zusätzlich (Backup Ebene 2):** regelmäßig, z. B. monatlich, unter **Export & Backup → Archiv herunterladen** das ZIP ziehen und in OneDrive ablegen.

---

## Teil E – Testen nach dem Livegang

| Was | Wie |
|---|---|
| Aufruf | https://stoffstrom.kwr-alex.de – Schloss-Symbol im Browser, Anmeldeseite erscheint |
| http → https | http://stoffstrom.kwr-alex.de eintippen – muss automatisch auf https springen |
| Keine Programmdateien | https://stoffstrom.kwr-alex.de/.env muss **„nicht gefunden“** zeigen |
| Anmelden | mit deinem Konto |
| Dokument öffnen | ein PDF an einer Charge öffnen |
| Handy | Seite am Handy öffnen → Browser-Menü → **„Zum Startbildschirm hinzufügen“** → Stoffstrom-Symbol erscheint |
| Steckbrief | an einer Charge „Steckbrief“ → **Teilen** → WhatsApp |
| Fahrer | Fahrer-Konto am Handy: Container belegen mit **Foto** (Kamera) und **GPS-Knopf** |
| Backup | am nächsten Morgen unter Export & Backup |
| Archiv | Export & Backup → Archiv herunterladen → ZIP öffnen (PDF, Dokumente, Excel) |

---

## Updates später einspielen

### Einfach: Doppelklick
1. Im Projektordner im Explorer **`Update-einspielen.cmd`** doppelklicken.
2. Beim **ersten Mal** fragt es einmalig nach SSH-Login, Server und App-Ordner (aus dem KAS). Gespeichert wird das in `%USERPROFILE%\.stoffstrom-server.json`, **ohne Passwort**.
3. Es baut das Paket und fragt **zweimal nach dem SSH-Passwort**: einmal zum Hochladen, einmal zum Einspielen. Beim Tippen ist nichts zu sehen, das ist normal.
4. Steht am Ende grün **„Update ist online“**, ist alles fertig. Bei einer roten Meldung: Fenster offen lassen und den Text an Claude schicken.

**Ohne Passwort:** einmalig **`SSH-Schluessel-einrichten.cmd`** doppelklicken (fragt ein letztes Mal nach dem Passwort). Danach läuft das Update ohne Passwort. Der Schlüssel liegt in `%USERPROFILE%\.ssh\stoffstrom_ed25519` und ist durch die Windows-Anmeldung geschützt. Rückgängig: auf dem Server in `~/.ssh/authorized_keys` die Zeile mit „stoffstrom-update“ löschen.

Falsche Server-Angaben gespeichert? Die Datei `%USERPROFILE%\.stoffstrom-server.json` löschen und neu starten.

### Von Hand (falls der Doppelklick nicht geht)
1. Auf dem PC: Paket bauen (Teil B).
2. Hochladen (C1), per SSH anmelden (C2), entpacken (C3).
   Die `.env`, alle Dokumente, Fotos und Backups bleiben dabei unberührt.
3. ```bash
   php artisan stoffstrom:aktualisieren
   ```
   Macht vorher ein Sicherheits-Backup, schaltet kurz auf „Wartung“, passt die Datenbank an und ist nach wenigen Sekunden wieder online.
4. Paket-ZIP löschen (C7).

---

## Quellen (all-inkl, geprüft am 24.11.2026)

- Tarife (SSH-Zugang ab Premium): https://all-inkl.com/webhosting/
- SSH aktivieren (nur Hauptaccount): https://all-inkl.com/en/support/tutorials/kas/ssh/file-management/activation-of-ssh-only-possible-in-the-main-account_395.html
- Cronjobs (Tools → Cronjobs, ruft eine Adresse auf): https://all-inkl.com/en/support/tutorials/kas/tools/cronjobs/setup_479.html
- Let's-Encrypt-Zertifikat: https://all-inkl.com/en/support/tutorials/kas/ssl-protection/ssl-certificate/how-to-install-a-lets-encrypt-certificate_470.html
- Datenbank anlegen: https://all-inkl.com/en/support/tutorials/kas/database/maintaining-a-database/how-to-set-up-a-database_103.html
- PHP-Version im KAS: https://all-inkl.com/wichtig/anleitungen/skripte/sonstiges/migration-der-php-version/pruefung-der-php-version-im-kas_436.html

**Noch nicht geprüft** (geht erst auf dem Server): ob alle PHP-Erweiterungen vorhanden sind (prüft `stoffstrom:live-einrichten`), ob `nano` vorhanden ist, und der Betrieb mit MySQL statt SQLite (lokal gibt es kein MySQL; der Code nutzt nur Standard-Funktionen, die Datenübernahme per Backup wurde mit dem fertigen Paket getestet).
