# Laptop und Testserver (Stand 15.12.2026)

Ziel: Im Urlaub auf dem Laptop (wird wie ein Firmengerät behandelt) die **Baustellen-App** entwickeln –
als neuer Bereich in Stoffstrom, mit derselben Datenbank. Neues erst auf einem **Testserver** ausprobieren,
dann live schalten. Auch Stoffstrom selbst darf dabei angepasst werden.

Überblick:

```
 Büro-PC  ──┐                      ┌──>  Testserver  (test-stoffstrom.kwr-alex.de, oranger Balken)
            ├──  GitHub (privat) ──┤
 Laptop   ──┘                      └──>  Live-Server (stoffstrom.kwr-alex.de)
```

- **GitHub** hält den Code auf beiden Geräten gleich. Passwörter, `.env`, Datenbank und Dokumente sind dort **nie** drin.
- **Testserver**: eigene Adresse, eigene Datenbank, auf Wunsch mit einer Kopie der echten Daten.
  Dort kann nichts kaputtgehen, was im echten Betrieb gebraucht wird.
- **Live-Server**: wie bisher. Vor jedem Live-Update fragt das Skript nach, wenn der Stand noch nicht fertig ist.

---

## Teil 1 – Testserver einrichten (einmalig, ca. 30 Minuten)

Genau wie beim Livegang (`docs/04_Livegang.md`), nur mit anderen Namen:

1. **KAS → Subdomain** `test-stoffstrom` für `kwr-alex.de`, Zielverzeichnis **`/stoffstrom-test/public/`**
   (wie A1). PHP **8.5** (A2), **SSL** mit Let's Encrypt (A3).
2. **KAS → Datenbank**: neue Datenbank, Kommentar „Stoffstrom TEST“ (A4). Zugangsdaten in den Passwort-Manager.
3. Am PC im Projektordner **`Update-Testserver.cmd`** doppelklicken.
   Beim ersten Mal fragt es nach dem Ordner der Test-App: z. B. `/www/htdocs/w0xxxxxx/stoffstrom-test`
   (gleicher Anfang wie beim Live-Ordner, steht in `%USERPROFILE%\.stoffstrom-server.json`).
   Das erste Mal bricht es am Ende ab („keine Stoffstrom-App gefunden“) – das ist richtig, weil dort noch
   nichts eingerichtet ist. Das Paket liegt dann aber schon im Ordner.
4. Per SSH anmelden und im Test-Ordner wie beim Livegang **C3–C5** einrichten:
   ```bash
   cd stoffstrom-test
   php -r '$z = new ZipArchive; $z->open("stoffstrom-update.zip"); $z->extractTo("."); $z->close(); echo "entpackt\n";'
   rm stoffstrom-update.zip
   cp .env.live.example .env
   nano .env
   ```
   In der `.env` ändern:
   - `APP_URL=https://test-stoffstrom.kwr-alex.de`
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` = die **Test**-Datenbank aus Schritt 2
   - ganz unten das `#` vor **`STOFFSTROM_TESTSYSTEM=true`** entfernen
   - `CRON_TOKEN` leer lassen (der Testserver braucht kein nächtliches Backup)

   Dann:
   ```bash
   php artisan stoffstrom:live-einrichten
   exit
   ```
5. Echte Daten auf den Testserver holen: **`Testserver-Livedaten-holen.cmd`** doppelklicken.
   Der Live-Server wird dabei nur gelesen. Danach meldest du dich auf dem Testserver mit deinen gewohnten
   Zugangsdaten an. Oben steht der orange Balken **TESTSYSTEM**.

Das Holen der echten Daten kannst du jederzeit wiederholen, z. B. bevor du etwas Neues testest.

---

## Teil 2 – GitHub (einmalig, ca. 10 Minuten)

1. Auf **github.com** ein Konto anlegen (am besten mit der Firmen-E-Mail) und die
   **Zwei-Faktor-Anmeldung** einschalten.
2. Oben rechts **+ → New repository**: Name `stoffstrom`, **Private** auswählen, sonst nichts ankreuzen
   (kein README, keine .gitignore). **Create repository**.
3. Claude auf dem Büro-PC sagen: „Lade Stoffstrom nach GitHub hoch, die Adresse ist …“.
   Beim ersten Hochladen öffnet sich ein Anmeldefenster von GitHub – dort anmelden und bestätigen.

---

## Teil 3 – Laptop einrichten (einmalig, ca. 30 Minuten)

1. Installieren (jeweils von der offiziellen Seite):
   - **Laravel Herd** (herd.laravel.com) – in Herd unter *PHP* die Version **8.5** installieren und als Standard setzen.
   - **Git für Windows** (git-scm.com)
   - **Claude** (claude.com/download) und dort anmelden.
2. In Claude auf dem Laptop sagen:
   „Hole das Projekt stoffstrom von GitHub (Adresse …) nach Dokumente\stoffstrom-start und richte es mit
   Herd ein, so wie in docs/10_Laptop_und_Testserver.md beschrieben.“
   Claude erledigt dann:
   - `git clone` nach `Dokumente\stoffstrom-start`
   - `.env` aus `.env.example`, Schlüssel erzeugen, Datenbank anlegen (`php artisan migrate`)
   - Bibliotheken installieren (`composer install`)
   - in Herd verknüpfen → **http://stoffstrom.test**
   - mit deinem OK: in der `php.ini` von Herd `upload_max_filesize = 20M` und `post_max_size = 100M`
3. **Daten auf dem Laptop** – eine der beiden Möglichkeiten:
   - **Echte Daten** (Laptop = Firmengerät): auf dem Live-Server unter *Verwaltung → Export & Backup* das
     neueste Backup herunterladen, dann Claude sagen: „Spiele dieses Backup lokal ein“
     (`php artisan stoffstrom:backup-wiederherstellen <Datei> --force`).
   - **Demodaten**: `php artisan stoffstrom:demodaten`.
4. **Zugang zum Server** für Updates vom Laptop:
   - `Update-Testserver.cmd` doppelklicken → fragt einmalig SSH-Login, Server, Live-Ordner und Test-Ordner
     (die Angaben stehen auf dem Büro-PC in `%USERPROFILE%\.stoffstrom-server.json`, du kannst sie abschreiben).
   - Danach **`SSH-Schluessel-einrichten.cmd`** doppelklicken: der Laptop bekommt seinen **eigenen** Schlüssel
     (fragt ein letztes Mal nach dem SSH-Passwort). Den Schlüssel vom Büro-PC bitte **nicht** kopieren.
   - Geht der Laptop verloren: auf dem Server in `~/.ssh/authorized_keys` die Zeile des Laptops löschen.

---

## Teil 4 – So wird gearbeitet

**Zweige** (Claude kümmert sich darum, du musst nur sagen, woran du arbeitest):
- `main` = der fertige Stand, der live ist oder live gehen darf.
- `baustellen-app` = die Entwicklung der Baustellen-App. Auch Anpassungen an Stoffstrom, die die Baustellen-App
  braucht, kommen dorthin.
- Kleine, dringende Stoffstrom-Korrekturen (z. B. vom Büro aus) direkt auf `main`, die übernimmt Claude
  dann in `baustellen-app`.

**Bevor du an einem Gerät anfängst:** Claude sagen „Hol den neuesten Stand von GitHub“.
**Wenn du fertig bist:** „Speichere und lade nach GitHub hoch.“
Nie gleichzeitig auf PC und Laptop am selben Zweig arbeiten.

**Testen und live schalten:**
1. `Update-Testserver.cmd` → neuer Stand auf dem Testserver, dort ausprobieren (gern auch mit Kollegen).
2. Passt alles: Claude sagen „Übernimm die Baustellen-App in main“ (Claude führt zusammen und lässt die Tests laufen).
3. `Update-einspielen.cmd` → live. Das Skript warnt und verlangt die Eingabe **LIVE**, wenn du nicht auf `main`
   bist oder noch etwas ungespeichert ist.

Datenbank-Änderungen (neue Tabellen/Felder) spielt `stoffstrom:aktualisieren` bei jedem Update automatisch ein –
vorher macht es selbst ein Backup.

## Nach dem Urlaub, auf dem Büro-PC
Claude sagen: „Hol den neuesten Stand von GitHub.“ Danach ist der Büro-PC wieder auf dem Stand des Laptops.
