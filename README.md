# Stoffstrom

Interne Web-App der Sand- und Kieswerk Rauscheröd Ulrich Alex GmbH für Entsorgungen (Chargen), Sammelhaufwerke und Container.

Anforderungen: `docs/01_Arbeitsanweisung.md` · Plan der ersten Version: `docs/02_Erste_Version.md` · Stand der Abnahme: `docs/03_Abnahme_Version1.md`

## Was die erste Version kann

Lokal auf dem PC (mit Laravel Herd): Anmeldung mit drei Rollen, Stammdaten (Kunden, Baustellen, Betreiber, Entsorgungsstellen, Einstufungen, AVV, Container), **Chargen** mit Status und Fachregeln, Dokumente per Drag & Drop, Verlauf mit Notizen/Telefonnotizen/E-Mails, Startseite mit Kennzahlen, Steckbrief-Bild für WhatsApp, Papierkorb, Änderungsprotokoll, Backup.
**Noch nicht:** Sammelhaufwerke (Stufe 2), Container- und Fahrer-Ansicht (Stufe 3), Livegang bei all-inkl und Archiv-Export (Stufe 4).

## Ein Terminal im Projektordner öffnen

Für die Befehle unten (`php artisan …`):
1. Im Windows-Explorer den Ordner **Dokumente\stoffstrom-start** öffnen.
2. Oben in die Adresszeile klicken, `powershell` eintippen und **Enter** drücken.
3. Es öffnet sich ein blaues/schwarzes Fenster, das schon im richtigen Ordner steht. Dort den Befehl eintippen bzw. einfügen und **Enter** drücken.

## Technik

| Was | Version / Einstellung |
|---|---|
| Framework | Laravel 13 (angelegt mit Laravel **13.43.0**, Projektvorlage laravel/laravel v13.11.0) |
| PHP | 8.5 (über Laravel Herd), mindestens 8.3 |
| Datenbank lokal | SQLite, Datei `database/database.sqlite` |
| Datenbank live (später) | MySQL/MariaDB bei all-inkl.com |
| Sprache / Zeitzone | Deutsch (`de`) · `Europe/Berlin` · Datum als TT.MM.JJJJ |
| Oberfläche | Blade-Vorlagen und einfaches CSS (`public/css/app.css`), kein Build-Schritt |

## App lokal öffnen

1. **Laravel Herd** starten (Windows-Startmenü → „Herd“). Herd muss laufen, sonst ist die Seite nicht erreichbar.
2. Im Browser öffnen: **http://stoffstrom.test**

Der Projektordner ist in Herd als Seite `stoffstrom` verknüpft. Falls die Adresse einmal nicht geht, im Ordner `stoffstrom-start` ein Terminal öffnen und eingeben:

```powershell
herd link stoffstrom
```

## Rollen

| Rolle | Darf |
|---|---|
| Vollzugriff | alles, auch Benutzer verwalten |
| Nur lesen | alles ansehen, nichts ändern |
| Fahrer | nur den Container-Bereich |

Die Rechte werden auf dem Server geprüft, nicht nur in der Oberfläche ausgeblendet.

## Ersten Benutzer (Admin) anlegen

Einmalig nach der Installation. Im Ordner `stoffstrom-start` ein Terminal öffnen und eingeben:

```powershell
php artisan stoffstrom:benutzer-anlegen
```

Dann der Reihe nach Name, Benutzername, Rolle (**Vollzugriff**) und zweimal das Passwort eingeben. Das Passwort ist beim Tippen unsichtbar, das ist normal. Es wird nur verschlüsselt (als Hash) gespeichert.

Alle weiteren Benutzer legst du danach in der App an: **Menü „Benutzer“ → „+ Neuer Benutzer“**. Dort kannst du auch Rollen ändern, Benutzer deaktivieren und Passwörter neu setzen.

**Sicherheit:** Nach 5 falschen Passwörtern ist die Anmeldung für 1 Minute gesperrt. Nach 120 Minuten ohne Aktivität wird man automatisch abgemeldet. Passwörter werden nur als sicherer Hash gespeichert. Jede Seite außer der Anmeldung verlangt Login; Ändern verlangt Vollzugriff (auf dem Server geprüft).

## Stammdaten und Vorbelegung

Kunden, Baustellen, Betreiber, Entsorgungsstellen und Einstufungen pflegst du in der App (Menü oben bzw. „Verwaltung“).

Die Grundausstattung kommt aus den Dateien in `docs/stammdaten/` und wird so eingespielt:

```powershell
php artisan db:seed
```

Das legt die drei eigenen Gruben, die Einstufungsliste und den Kunden „Kieswerk Rauscheröd (intern)“ an. Der Befehl kann gefahrlos mehrfach laufen: Was es schon gibt, wird **nicht** überschrieben.

**#Nummern:** Kunden- und Baustellennummern aus der Warenwirtschaft kannst du mit oder ohne `#` eingeben. Gespeichert werden sie ohne, angezeigt immer mit `#`. Jede Nummer darf nur einmal vorkommen.

**AVV-Schlüssel:** stehen in `docs/stammdaten/avv.csv`, Wortlaut aus der amtlichen Anlage der AVV (gesetze-im-internet.de, abgerufen 23.11.2026). Bisher: 17 05 04 und 17 05 03* (Boden und Steine). Weitere Schlüssel: Zeile in der Datei ergänzen (nur amtlichen Wortlaut!) und `php artisan db:seed` ausführen.

## Chargen und Fachregeln

Die Startseite zeigt die Chargen mit Suche und Statusfilter. Die Regeln (Arbeitsanweisung Kap. 5) stehen im Code an einer Stelle: `app/Services/ChargeRules.php`.

| Regel | Was passiert |
|---|---|
| VE nötig (alle drei Gruben) | „Freigegeben“ und später gesperrt, bis an **dieser** Charge eine VE hängt |
| Analytik nötig (Grube Linden) | gesperrt, bis an der Charge Deklaration/Analytik hängt. Ausnahme: Lagerort „Sammelhaufwerk“ (dann sofort freigebbar) |
| Z0 / Z1.1 | wir sind Entsorger: Anfrage/Angebot Entsorger entfallen, nur eigene Gruben als Ziel |
| Gefährlicher AVV-Schlüssel (*) | gesperrt, bis Entsorgungsnachweis-Nr. und Ziel eingetragen sind |
| Ausführung (Regie / Leistung / Festpreis) | gesperrt, bis sie festgelegt ist; roter Hinweis ab „Beauftragt“ |
| Einstufung über dem Ziel | rote Warnung, blockiert aber nicht |
| Grube Linden | Menge nur in Tonnen |
| Container mit anderer Charge belegt | gesperrt (keine Doppelbelegung), erst nach „Entleert – freigeben“ wieder wählbar |

Charge-Nummern werden automatisch vergeben: `CH-JJJJ-NNNN`, fortlaufend pro Jahr.

## Dokumente und Verlauf

- Dateien kommen per Drag & Drop oder Auswahl in das Feld „Dateien hierher ziehen“ auf der Charge. Am Handy geht das auch direkt mit der Kamera.
- Erlaubt sind PDF, JPG, PNG, HEIC, E-Mails (.eml, .msg) und Office-Dateien, **höchstens 20 MB pro Datei**.
- Die Dateien liegen in `storage/app/private/dokumente/` (nicht öffentlich) und werden nur nach Anmeldung ausgeliefert. Fahrer sehen keine Dokumente.
- E-Mails (.eml und Outlook-.msg) werden ausgelesen: Betreff, Absender, Datum und Text erscheinen im Verlauf. Das Auslesen ist ohne Zusatzbibliothek selbst programmiert (`app/Support/Mail/`).
- Im Verlauf gibt es Notizen, Telefonnotizen (mit Gesprächspartner, Thema, Datum), E-Mails (als Datei oder eingefügter Text) und WhatsApp-Nachrichten (als Screenshot).
- Dokumente und Status folgen dem zeitlichen Ablauf: Anfall → Probenahme → Probenahme erfolgt → Deklaration → Anfrage Entsorger → Angebot Entsorger → Angebot an Kunde → Beauftragt → … → Entsorgt → Abgerechnet → Abgeschlossen. Bei Z0 „grüne Wiese“ entfallen Probenahme und Deklaration.

**Wichtig für lokale Uploads:** In Laravel Herd ist PHP anfangs auf 2 MB pro Datei begrenzt. Auf diesem PC wurde das am 23.11.2026 in `C:\Users\<Name>\.config\herd\bin\php85\php.ini` geändert: `upload_max_filesize = 20M`, `post_max_size = 100M` (Sicherung daneben: `php.ini.vor-stoffstrom.bak`). Danach Herd neu starten.

## Sammelhaufwerke (Stufe 2)

Menü **Sammelhaufwerke**: Haufwerke in Grube Linden, Nummer `JJJJ-NN` automatisch.
- **Art a – Kleinanlieferungen:** gesammelt bis ca. 500–1.000 t (Füllstandsbalken). Einzelne Kleinanlieferungen werden nicht erfasst (WaWi, VE an der Waage).
- **Art b – Einzelcharge einer Baustelle:** mit der Charge verknüpft; die Charge bekommt automatisch den Lagerort „Sammelhaufwerk“.
- Ablauf auf der Haufwerk-Seite: **Abschließen → Zur Beprobung** → **Beprobung erfolgt** (Labor, Datum) → **Analytik hochladen & freigeben** (Prüfbericht + Ergebnis-Einstufung) **oder Annahme verweigern** → **Folge-Charge Fremdentsorgung anlegen**.
- Eine Charge ordnest du unter „Lagerorte → Sammelhaufwerk“ zu. Dann braucht sie keine eigene Analytik und kann sofort freigegeben werden.

## Container und Fahrer (Stufe 3)

- **Fahrer** sehen nach der Anmeldung nur die Containerliste (fürs Handy gemacht): Filter Alle/Belegt/Frei/Beim Kunden, Suche.
- Am Container: **Neue Belegung** (Foto, Charge von „Beauftragt“ bis „Läuft“ oder „Charge unbekannt“, Standort, Notiz), **Entleert – Container freigeben**, „Leer beim Kunden abstellen“, „Leer zurückgeholt“ (jeweils mit kurzer Fahrer-Notiz), Standort mit GPS (nur über HTTPS), Fotos, Verlauf. Die Notiz zum Container selbst (z. B. „Tür klemmt“) pflegt nur das Büro unter Container → Bearbeiten.
- Regeln: erste Belegung → Charge „Läuft“ (bei Freigegeben/Angekündigt); letzter Container frei → Charge „Entsorgt“ + Benachrichtigung. Lagerort „Container“ an der Charge und „Belegt“ beim Fahrer werden abgeglichen.
- **Büro:** Menüpunkt **Container** zeigt alle Container mit Belegung; oben stehen Belegungen „Charge unbekannt“ zum Zuordnen. Vollzugriff-Nutzer können die Fahrer-Ansicht auch selbst öffnen.
- **Glocke** oben rechts (Vollzugriff): Charge automatisch entsorgt, Container ohne Charge, fällige Wiedervorlagen. Wiedervorlagen werden ohne Zeitplan-Dienst beim Seitenaufruf geprüft (höchstens stündlich). E-Mail kann später in `app/Notifications/OfficeNotice.php` ergänzt werden.

## Livegang und Export (Stufe 4)

- **Livegang bei all-inkl:** Schritt-für-Schritt-Anleitung in `docs/04_Livegang.md` (Paket bauen mit `scripts\paket-bauen.ps1`, auf dem Server `php artisan stoffstrom:live-einrichten`, Updates mit `php artisan stoffstrom:aktualisieren`, nächtliches Backup per Cron-Adresse).
- **Sicherheits-Check:** `docs/05_Sicherheitscheck.md`.
- **Export & Backup** (Verwaltung): Archiv-ZIP mit PDF pro Charge, Dokumenten und Excel-Liste; Backups erstellen und herunterladen.
- **PWA:** Am Handy „Zum Startbildschirm hinzufügen“ (nur über https).

## Steckbrief, Papierkorb, Änderungsprotokoll

- **Steckbrief:** auf der Charge „Steckbrief (Bild für Fahrer)“. Es entsteht ein **JPG im Hochformat 9:16 (900 × 1600 Pixel)** mit großer Schrift, zum Verschicken per WhatsApp: am Handy über „Teilen“, am PC über „Bild herunterladen“. Keine Preise, keine internen Notizen, keine Fuhren-Tabelle. Das Bild zeichnet der Browser (`public/js/steckbrief.js`). Firmendaten in der Fußzeile: `config/stoffstrom.php`.
- **Papierkorb:** Chargen, Baustellen, Kunden und Sammelhaufwerke werden beim Löschen nur in den Papierkorb gelegt (Verwaltung → Papierkorb). Dort wiederherstellen oder endgültig löschen (mit Rückfrage, nicht rückgängig zu machen). Eine Baustelle mit Chargen bzw. ein Kunde mit Baustellen lässt sich nicht löschen.
- **Änderungsprotokoll:** Jede Änderung an Chargen, Kunden, Baustellen, Containern, Entsorgungsstellen und Betreibern wird mit Benutzer, Zeit, altem und neuem Wert gespeichert. Ansehen: Link „Vollständiges Änderungsprotokoll“ bzw. „Protokoll“.

## Backup (Ebene 1)

**Backup anlegen** (lokal von Hand, live später jede Nacht per Cronjob):

```powershell
php artisan stoffstrom:backup
```

Das erzeugt eine ZIP-Datei in `storage/app/backups/` (nicht öffentlich) mit
- allen Tabellen als JSON (`datenbank/*.json`) – funktioniert für SQLite und MySQL,
- bei SQLite zusätzlich der kompletten Datenbank-Datei (`datenbank/database.sqlite`),
- allen Dokumenten (`dokumente/…`),
- einer Beschreibung (`backup-info.json`).

Backups, die älter als **30 Tage** sind, löscht der Befehl automatisch. Achtung: Das Backup enthält alle Daten (auch die verschlüsselten Passwörter) – ZIP-Dateien nur an sicheren Orten aufbewahren.

**Wiederherstellen** (ersetzt ALLE jetzigen Daten und Dokumente):

```powershell
php artisan stoffstrom:backup-wiederherstellen
```

- Ohne Angabe wird das **neueste** Backup genommen. Ein bestimmtes Backup: Dateinamen dahinter schreiben, z. B. `php artisan stoffstrom:backup-wiederherstellen stoffstrom-backup-2026-11-23_164622.zip`
- Vorher wird automatisch ein **Sicherheits-Backup** des jetzigen Stands angelegt.
- Danach sind alle Benutzer abgemeldet.
- Auf einem neuen Rechner/Server vorher einmal `php artisan migrate` ausführen (legt die leeren Tabellen an).
- Getestet: automatischer Test `tests/Feature/Step6Test.php` (Backup → Daten ändern → Wiederherstellen → alter Stand inkl. Dateien ist zurück).

## Demodaten zum Ausprobieren

Erfundene Kunden, Baustellen und 11 Chargen aus dem Entwurf (Nummern `DEMO-…`):

```powershell
php artisan stoffstrom:demodaten
```

Wieder vollständig entfernen (echte Daten bleiben unberührt):

```powershell
php artisan stoffstrom:demodaten --entfernen
```

Auf dem Live-System ist der Befehl gesperrt.

## Updates einspielen (lokal)

Wenn Claude die App weiterentwickelt hat (neue Funktionen, Fehlerbehebungen), sind die Dateien im Ordner schon aktuell. Danach einmal im Terminal:

```powershell
php artisan migrate
```

Das ergänzt neue Tabellen oder Felder in der Datenbank, **ohne** vorhandene Daten zu löschen. Sicherheitshalber vorher ein Backup machen (`php artisan stoffstrom:backup`).

Falls `composer.json` geändert wurde (neue oder aktualisierte Bausteine), zusätzlich:

```powershell
composer install
```

Läuft danach etwas nicht wie erwartet: `php artisan optimize:clear` leert alle Zwischenspeicher.

**Prüfen, ob alles funktioniert** (automatische Tests, dauern ca. 10 Sekunden, am Ende muss „passed“ stehen):

```powershell
php artisan test
```

Das Einspielen auf dem Live-Server (all-inkl) wird mit dem Livegang (Stufe 4) beschrieben.

## Für Entwickler: wo was liegt

| Was | Wo |
|---|---|
| Fachregeln (Freigabe, Warnungen) | `app/Services/ChargeRules.php` |
| Kennzahlen der Startseite | `app/Services/ChargeOverview.php` |
| Status, Rollen, Kategorien | `app/Enums/` |
| E-Mails auslesen (.eml/.msg) | `app/Support/Mail/` |
| Backup / Demodaten | `app/Services/Backup.php`, `app/Services/DemoData.php` |
| Befehle `stoffstrom:*` | `app/Console/Commands/` |
| Seiten (Blade) | `resources/views/` |
| Gestaltung, JavaScript | `public/css/app.css`, `public/js/` |
| Automatische Tests | `tests/Feature/` |
| Einstellungen (Firma, Backup) | `config/stoffstrom.php` |
