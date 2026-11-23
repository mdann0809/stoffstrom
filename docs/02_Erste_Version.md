# Erste lauffähige Version (Stufe 0 + Stufe 1)

**Ziel:** Mike kann die App **lokal auf seinem Rechner** im Browser öffnen, sich anmelden und seine laufenden Entsorgungen damit verwalten statt in OneNote. Live-Betrieb bei all-inkl, Sammelhaufwerke und Container kommen erst danach (Stufen 2–4 in `01_Arbeitsanweisung.md`).

Grundlage ist `01_Arbeitsanweisung.md`. Bei Widersprüchen gilt die Arbeitsanweisung. Fragen stellst du Mike.

---

## Arbeitsreihenfolge

Jeder Schritt ist ein eigener Commit. Nach jedem Schritt kurz zeigen, was jetzt geht.

**Schritt 0: Umgebung prüfen, nichts installieren ohne Rückfrage**
- Prüfe, ob `php -v` (mind. 8.3), `composer -V`, `node -v` und `git --version` funktionieren. Wenn etwas fehlt: Mike Schritt für Schritt erklären, was er installieren soll (Laravel Herd für Windows bzw. macOS, Git). Erst weitermachen, wenn alles da ist.
- Laravel-13-Projekt in **diesem Ordner** anlegen. Die vorhandenen Ordner `docs/` und `assets/` und die `CLAUDE.md` bleiben erhalten.
- SQLite lokal, deutsche Sprache (`de`), Zeitzone `Europe/Berlin`, Datumsformat `TT.MM.JJJJ`.
- Startseite mit Logo und Firmenfarben, lokal erreichbar. Wie Mike sie öffnet (Adresse), steht in der README.

**Schritt 1: Login und Rollen**
- Login-Seite im Firmen-Design, Rollen *Vollzugriff*, *Nur lesen*, *Fahrer* (Fahrer sieht vorerst nur einen Hinweis „Container-Bereich folgt“).
- Benutzerverwaltung für Vollzugriff. Erster Admin-Benutzer per Befehl anlegen (`php artisan …`), Ablauf in der README.
- Startbenutzer siehe `stammdaten/benutzer.csv`. Passwörter **nie** in Dateien oder Code: Mike vergibt sie beim Anlegen.

**Schritt 2: Stammdaten**
- Kunden (#Kundennummer, Ansprechpartner), Baustellen (#Baustellennummer), Betreiber, Entsorgungsstellen, Einstufungsliste.
- Vorbelegung aus `stammdaten/entsorgungsstellen.csv` und `stammdaten/einstufungen.csv` per Seeder. Platzhalter wie `[ADRESSE VON MIKE]` als leeres Feld übernehmen und Mike daran erinnern.
- AVV-Liste: vollständig aus der amtlichen Anlage der AVV übernehmen. Quelle vorher mit Mike klären und dokumentieren. Bis dahin **keine** selbst erzeugte Liste: Platzhalter mit 5 von Mike bestätigten Schlüsseln.

**Schritt 3: Chargen**
- Anlegen, bearbeiten, alle Felder aus Kap. 4.2.
- Status mit Regeln 5.1–5.5 (Freigabe nur mit VE bzw. Analytik, Einstufungs-Warnung, gefährlich → Pflichtfelder, nur Tonnen bei Linden).
- Lagerorte: in Version 1 die Typen *Baustelle extern*, *Fläche/Sonstiges* und *Container* (Container nur als einfache Liste mit Nummer + Größe, ohne Fahrer-Funktionen).
- Wiedervorlage-Datum, „Nicht beauftragt“ mit Grund + Reaktivieren.

**Schritt 4: Dokumente und Verlauf**
- Upload per Drag & Drop (mehrere Dateien), Kategorien aus 4.3, Dateien außerhalb von `public/`, Download nur eingeloggt.
- Verlauf: Notiz, Telefonnotiz, E-Mail (`.eml` auslesen: Betreff, Absender, Datum, Text; `.msg` mindestens als Anhang speichern und Betreff anzeigen, falls ohne Zusatzbibliothek möglich, sonst mit Mike klären), Statuswechsel automatisch.

**Schritt 5: Startseite**
- Wie `entwurf/1_Startseite.html`: Kennzahlen, Tabelle mit #Kunde und #Baustelle, ein Suchfeld (auch nach #Nummern), Statusfilter, Hinweise-Spalte (VE fehlt, Analytik fehlt, Einstufung passt nicht, Wiedervorlage fällig).
- Detailseite wie `entwurf/2_Charge_Detail.html`.

**Schritt 6: Steckbrief, Papierkorb, Protokoll, Backup**
- Steckbrief als **JPG-Bild 9:16 (900 × 1600) für WhatsApp**, große Schrift, ohne Fuhren-Tabelle, ohne Preise (geändert am 23.11.2026, siehe Arbeitsanweisung 6.5). Inhalte wie `entwurf/3_Steckbrief_A4.html`.
- Papierkorb (Soft Delete) und Änderungsprotokoll.
- Backup-Befehl (`php artisan …`): Datenbank + Dokumente als ZIP in einen nicht öffentlichen Ordner, ältere als 30 Tage löschen. Lokal startet ihn Mike von Hand. Der Cronjob kommt mit dem Livegang.
- Demodaten-Befehl (Daten aus dem Entwurf) zum Ausprobieren, abschaltbar und löschbar.

**Schritt 7: Abschluss**
- Automatische Tests für die Regeln (Kap. 10 der Arbeitsanweisung) laufen grün.
- README für Mike auf Deutsch: starten, Benutzer anlegen, Backup, Demodaten an/aus, Updates einspielen.

---

## Abnahme durch Mike (Checkliste)

- [ ] App startet lokal, Login funktioniert, falsches Passwort wird abgelehnt
- [ ] Als „Nur lesen“ kann ich nichts ändern, auch nicht über eine direkt eingetippte Adresse
- [ ] Kunde mit #Nummer, Baustelle mit #Nummer, Charge anlegen geht in unter 2 Minuten
- [ ] Charge mit Ziel Grube Linden lässt sich ohne Analytik **und** ohne VE nicht freigeben
- [ ] Z1.1-Material mit Ziel Grube Rauscheröd zeigt eine Warnung
- [ ] Gefährlicher AVV-Schlüssel (*) verlangt Entsorgungsnachweis-Nr. und Entsorger
- [ ] PDF, Foto und eine E-Mail per Drag & Drop hochgeladen, im Verlauf sichtbar
- [ ] Suche nach „#15957“, nach Kundenname und nach Material findet die Charge
- [ ] Steckbrief-Bild (JPG, Hochformat) lässt sich per WhatsApp verschicken, ist am Handy gut lesbar, ohne Preise
- [ ] Gelöschte Charge liegt im Papierkorb und lässt sich wiederherstellen
- [ ] Backup-Befehl erzeugt eine ZIP-Datei, Wiederherstellung ist in der README beschrieben
- [ ] Ich habe 3–5 echte laufende Vorgänge eingetragen und eine Woche parallel zu OneNote gearbeitet
