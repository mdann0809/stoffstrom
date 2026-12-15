# Hinweise für Claude (Arbeitsweise mit Mike)

Diese Notizen hatte Claude bisher nur lokal auf Mikes Büro-PC gespeichert. Seit 15.12.2026 stehen sie hier im
Projekt, damit sie auf jedem Gerät gelten (Büro-PC und Laptop). **Bei neuen Erkenntnissen hier ergänzen**,
nicht nur im lokalen Gedächtnis.

## Arbeitsweise
- Mike ist kein Entwickler: Deutsch, duzen, Schritt für Schritt, Befehle zum Kopieren.
- Jeder Wunsch bekommt eine Zeile in `docs/06_Aenderungswuensche.md` (Nr. · Wunsch · Notiz · Stand ✅).
- Nach jedem Schritt: Tests (`php artisan test`), committen, kurz sagen was neu ist, was Mike testen kann, was offen ist.
- **Migrationen sofort lokal einspielen** (`php artisan migrate --force`): Mike benutzt die App oft, während gebaut wird.
  Sonst fragt eine Ansicht schon eine Tabelle ab, die es noch nicht gibt.
- Vor dem Hochladen auf den Live-Server Mike fragen (außer er hat es ausdrücklich gesagt).
  Neue Entwicklungen erst auf den **Testserver** (`Update-Testserver.cmd`), dann live (`Update-einspielen.cmd`).
- Oberfläche prüfen in einer Kopie der App mit Kopie der Datenbank, nicht in Mikes echter Datenbank.

## Gestaltung (Mikes Vorlieben)
- Kunden und Baustellen immer **Name vor #Nummer**: „Huber Tiefbau GmbH #100850“ (`nameWithNumber()`).
- **Trennlinien kräftig und gut sichtbar**, nie dezent hellgrau (Steckbrief: 5 px dunkelblau `#00496d`).
- Übersichtlich statt überladen: nur ausgefüllte Felder zeigen, Fehlendes als „Noch offen: …“, Formulare kurz,
  Weiteres in aufklappbaren Abschnitten.
- Steckbrief (Fahrer, WhatsApp): 20:9 = 900 × 2000, bei viel Inhalt länger statt kleinerer Schrift.
  Große Schrift (ältere Fahrer). Material-Kasten hellblau mit Container/Lagerort darin.

## Fachliches
Steht ausführlich in `docs/01_Arbeitsanweisung.md` und `docs/06_Aenderungswuensche.md`. Kurz:
- Ablauf einer Charge: Anfall → Probenahme → Deklaration → Anfrage Entsorger → Angebot Entsorger → Angebot an Kunde
  → Beauftragt → … → Entsorgt → Abgerechnet → Abgeschlossen.
- Einstufungen: Z0 < Z1.1 < Z1.2 < Z2 < DK 0 < DK I < DK II < DK III. Bei Z0/Z1.1 sind wir selbst Entsorger.
- Rollen: Vollzugriff · Mitarbeiter · Nur lesen · Fahrer; Bereiche je Benutzer (Stoffstrom / Verfülltagebuch).
- Fachregeln (Abfallrecht, AVV, VE, Einstufungen) **nie erfinden**, immer Mike fragen.

## Umgebung (Windows, Laravel Herd)
- PHP von Herd: `%USERPROFILE%\.config\herd\bin\php85\php.exe` (Version 8.5). Composer: `...\herd\bin\composer.phar`.
- Auf dem Büro-PC ist die `php.ini` von Herd angepasst (mit Mikes OK): `upload_max_filesize 20M`, `post_max_size 100M`.
  Auf dem Laptop genauso einstellen (vorher Mike fragen), sonst scheitern große Uploads.
- In der Claude-Shell (Git Bash) werden Backslashes in `php -r '…'` manchmal verfälscht: für Änderungen an Dateien
  lieber das Edit-Werkzeug nehmen.
- Server-Zugang (nicht im Projekt!): `%USERPROFILE%\.stoffstrom-server.json` (Login, Server, Ordner live/test)
  und SSH-Schlüssel `%USERPROFILE%\.ssh\stoffstrom_ed25519`. Jedes Gerät hat seinen **eigenen** Schlüssel.
