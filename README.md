# Stoffstrom

Interne Web-App der Sand- und Kieswerk Rauscheröd Ulrich Alex GmbH für Entsorgungen (Chargen), Sammelhaufwerke und Container.

Anforderungen: `docs/01_Arbeitsanweisung.md` · Plan der ersten Version: `docs/02_Erste_Version.md`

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

**Sicherheit:** Nach 5 falschen Passwörtern ist die Anmeldung für 1 Minute gesperrt. Nach 120 Minuten ohne Aktivität wird man automatisch abgemeldet.

## Stammdaten und Vorbelegung

Kunden, Baustellen, Betreiber, Entsorgungsstellen und Einstufungen pflegst du in der App (Menü oben bzw. „Verwaltung“).

Die Grundausstattung kommt aus den Dateien in `docs/stammdaten/` und wird so eingespielt:

```powershell
php artisan db:seed
```

Das legt die drei eigenen Gruben, die Einstufungsliste und den Kunden „Kieswerk Rauscheröd (intern)“ an. Der Befehl kann gefahrlos mehrfach laufen: Was es schon gibt, wird **nicht** überschrieben.

**#Nummern:** Kunden- und Baustellennummern aus der Warenwirtschaft kannst du mit oder ohne `#` eingeben. Gespeichert werden sie ohne, angezeigt immer mit `#`. Jede Nummer darf nur einmal vorkommen.

**AVV-Schlüssel:** werden aus der amtlichen Anlage der AVV übernommen (Datei `docs/stammdaten/avv.csv`), sobald die Quelle geklärt ist.

## Chargen und Fachregeln

Die Startseite zeigt die Chargen mit Suche und Statusfilter. Die Regeln (Arbeitsanweisung Kap. 5) stehen im Code an einer Stelle: `app/Services/ChargeRules.php`.

| Regel | Was passiert |
|---|---|
| VE nötig (alle drei Gruben) | „Freigegeben“ und später gesperrt, bis an **dieser** Charge eine VE hängt |
| Analytik nötig (Grube Linden) | gesperrt, bis an der Charge Deklaration/Analytik hängt (Ausnahme Sammelhaufwerk, ab Stufe 2) |
| Gefährlicher AVV-Schlüssel (*) | gesperrt, bis Entsorgungsnachweis-Nr. und Ziel eingetragen sind |
| Einstufung über dem Ziel | rote Warnung, blockiert aber nicht |
| Grube Linden | Menge nur in Tonnen |
| Container an anderer offener Charge | gelbe Warnung |

Charge-Nummern werden automatisch vergeben: `CH-JJJJ-NNNN`, fortlaufend pro Jahr.

## Dokumente und Verlauf

- Dateien kommen per Drag & Drop oder Auswahl in das Feld „Dateien hierher ziehen“ auf der Charge. Am Handy geht das auch direkt mit der Kamera.
- Erlaubt sind PDF, JPG, PNG, HEIC, E-Mails (.eml, .msg) und Office-Dateien, **höchstens 20 MB pro Datei**.
- Die Dateien liegen in `storage/app/private/dokumente/` (nicht öffentlich) und werden nur nach Anmeldung ausgeliefert. Fahrer sehen keine Dokumente.
- E-Mails (.eml und Outlook-.msg) werden ausgelesen: Betreff, Absender, Datum und Text erscheinen im Verlauf. Das Auslesen ist ohne Zusatzbibliothek selbst programmiert (`app/Support/Mail/`).
- Im Verlauf gibt es Notizen, Telefonnotizen (mit Gesprächspartner, Thema, Datum) und E-Mails (als Datei oder eingefügter Text).

**Wichtig für lokale Uploads:** In Laravel Herd ist PHP anfangs auf 2 MB pro Datei begrenzt. Damit 20 MB gehen, muss in Herd unter den PHP-Einstellungen die maximale Upload-Größe erhöht werden (siehe Abschnitt oben bzw. Anleitung von Claude).

## Weitere Anleitungen

Folgen in den nächsten Schritten: Backup und Wiederherstellung, Demodaten an/aus, Updates einspielen.
