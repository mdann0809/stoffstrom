# Projekt: Stoffstrom – Kieswerk Rauscheröd

**Stoffstrom** ist der Name der App (Projektname, App-Titel, PWA-Name, Repository `stoffstrom`).

Interne Web-App der Sand- und Kieswerk Rauscheröd Ulrich Alex GmbH (Ortenburg). Sie ersetzt die Pflege der Entsorgungsvorgänge in OneNote. Später kommen Sammelhaufwerke (Grube Linden) und die Verwaltung der Abrollcontainer mit Fahrer-Ansicht am Handy dazu.

## Immer zuerst lesen
1. `docs/01_Arbeitsanweisung.md`: vollständige Anforderungen, Fachregeln, Ausbaustufen
2. `docs/02_Erste_Version.md`: was jetzt gebaut wird (lokale erste Version), Reihenfolge, Abnahme
3. `docs/entwurf/README.md`: der abgestimmte Entwurf der Bildschirme
4. `docs/09_Hinweise_fuer_Claude.md`: Mikes Vorlieben, Arbeitsweise, Umgebung (gilt auf jedem Gerät – dort ergänzen)
5. `docs/10_Laptop_und_Testserver.md`: Büro-PC, Laptop, GitHub, Testserver und Live-Server

## Arbeitsregeln
- Mit Mike auf **Deutsch** sprechen, **duzen**. Mike ist kein Profi-Entwickler: kurz und verständlich erklären, Befehle zum Kopieren angeben.
- **Erst prüfen, dann behaupten:** Versionen, Befehle und Hoster-Funktionen vorher nachsehen. Bist du unsicher, sag es ausdrücklich.
- Fachliche Regeln (Abfallrecht, Einstufungen, AVV, VE) **nie erfinden**: nachfragen.
- In kleinen Schritten arbeiten, nach jedem Schritt committen und kurz sagen: *was ist neu, was kann Mike testen, was ist offen*.
- Nichts installieren, löschen oder an Systemeinstellungen ändern, ohne Mike vorher zu fragen.
- Keine Passwörter, Zugangsdaten oder echten Kundendaten in Code, Commits oder Demodaten.

## Technik (festgelegt)
- Laravel 13, PHP ≥ 8.3, Blade-Oberfläche, wenig JavaScript, PWA
- lokal: Laravel Herd + SQLite · live (später): all-inkl.com Webhosting + MySQL
- Code muss mit SQLite und MySQL laufen
- Oberfläche und Texte Deutsch, Code und Datenbankfelder Englisch
- Firmenfarben `#0075AE` / `#00496D`, Logo in `assets/`

## Begriffe
Charge = ein Entsorgungsvorgang (ein Material von einer Baustelle) · VE = Verantwortliche Erklärung · AVV = Abfallverzeichnis-Verordnung · #-Nummern = interne Kunden-/Baustellennummern aus der Warenwirtschaft, immer mit `#` anzeigen, und zwar **immer NACH dem Namen**: „Huber Tiefbau GmbH #100850“, „Baugebiet Kirchfeld #15957“ (nie „#100850 Huber …“; im Code `nameWithNumber()`) · Sammelhaufwerk = Haufwerk in Grube Linden, Nummer `JJJJ-NN` oder von Hand, angezeigt immer als `S-HW-…` (im Code `code()` / `label()`)
