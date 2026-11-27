# Prüfbericht Stoffstrom (27.11.2026)

Die ganze App wurde durchgesehen: Code, Fachregeln, Oberflächentexte, Rechte und Geschwindigkeit.
Umgesetzt ist davon noch **nichts** (außer einem Test, den ich selbst kaputt gemacht hatte). Mike entscheidet, was gemacht wird.

## Gesamteindruck

- Die App ist schon **schlank und schnell**. Testlauf mit einer künstlich vergrößerten Kopie der Datenbank (2.000 Chargen, davon 500 offen, 27.000 Verlaufseinträge):
  - Startseite mit Kennzahlen: 0,3 s;
  - Charge: 0,03 s;
  - fast alle anderen Seiten: unter 0,15 s.
- Der Server antwortet in 0,16 s und schickt Text komprimiert.
- Alle 183 automatischen Tests laufen durch.
- Die Fachregeln stehen gebündelt an einer Stelle (`ChargeRules`). Die Rechte werden auf dem Server geprüft, nicht nur in der Oberfläche.

## A. Unstimmigkeiten (Fehler)

| Nr. | Was | Folge | Aufwand |
|---|---|---|---|
| A1 | **Wiedervorlage-Meldung zählt als „bearbeitet“.** Wenn die App eine fällige Wiedervorlage an die Glocke meldet, setzt sie dabei das Bearbeitungsdatum der Charge neu. | Eine liegengebliebene Charge verschwindet für 6 Tage aus „Handlungsbedarf (nachhaken)“, obwohl niemand etwas gemacht hat. **Nachgestellt und bestätigt:** vorher „seit 10 Tagen nicht bearbeitet“, nach der Meldung kein Hinweis mehr. | klein |
| A2 | **Veraltete Texte zu den Rollen.** Benachrichtigungen: „an alle mit Vollzugriff“, sie gehen aber auch an Mitarbeiter. Hilfetext im Benutzerformular: „Mitarbeiter arbeitet wie Vollzugriff, verwaltet aber nur den eigenen Zugang“. Dabei fehlt, dass Mitarbeiter auch nicht endgültig löschen, keine Datensicherung und keinen Archiv-Export machen. | Missverständnisse beim Anlegen von Benutzern | klein |
| A3 | **HEIC-Fotos** (iPhone-Format, z. B. vom PC hochgeladen) zeigen die meisten Browser nicht an. In der Container-Übersicht erscheint dann ein kaputtes Bild. | Foto nicht sichtbar, nur als Download | wird mit B1 gelöst |

## B. Schneller und schlanker

| Nr. | Was | Wirkung | Aufwand |
|---|---|---|---|
| B1 | **Fotos verkleinern.** Handyfotos sind groß, die beiden auf dem Server je 3,8 MB. Sie werden in voller Größe hochgeladen, auch beim Fahrer im Mobilfunknetz. Als kleine Vorschau (Container, WhatsApp-Screenshots im Verlauf) wird jedes Mal das ganze Foto geladen, und zwar bei jedem Seitenaufruf neu. Vorschlag: Das Handy verkleinert das Foto **vor dem Hochladen** auf ca. 1600 px (ca. 0,3–0,5 MB), HEIC wird dabei zu JPG. | Hochladen etwa 8- bis 10-mal schneller, Seiten mit Fotos laden deutlich schneller, weniger Speicher auf dem Server | mittel. **Frage an Mike:** Brauchen wir Fotos in Originalgröße (z. B. als Beweis)? |
| B2 | **Browser-Zwischenspeicher fehlt.** Gestaltung (CSS), JavaScript, Schrift und Logos tragen keine Angabe, wie lange der Browser sie behalten darf. Deshalb fragt er bei jedem Seitenwechsel beim Server nach. Vorschlag: Eintrag in `public/.htaccess`, damit der Browser sie behält. Bei Änderungen bekommen die Dateien ohnehin eine neue Versionsnummer. | Seitenwechsel spürbar flotter, vor allem am Handy | klein |
| B3 | **Schrift Inter ist 352 KB groß**, weil sie Zeichen für fast alle Sprachen enthält. Vorschlag: nur die Zeichen für Deutsch behalten, dann ca. 80 KB. Alternative: die Systemschrift des Geräts nehmen, dann 0 KB, aber anderes Aussehen. | Erster Aufruf (Login) schneller | klein. Für das Verkleinern braucht man ein Werkzeug (Python „fonttools“), **das müsste installiert werden → erst fragen** |
| B4 | **Zwischenspeicher der App** liegt live in der Datenbank. Mit `CACHE_STORE=file` in der `.env` auf dem Server spart jeder Seitenaufruf einen Datenbankzugriff. | gering | klein |

## C. Für später (jetzt kein Problem)

Diese Stellen werden erst bei sehr vielen Daten langsam:

- **Baustellen-Ansicht:** zeigt alle Chargen der Baustelle ohne Seitenaufteilung. Im Test mit 2.000 Chargen an einer Baustelle dauerte das 3 s; bei normal großen Baustellen ist es kein Problem.
- **Papierkorb:** zeigt alles auf einer Seite.
- **Formular „Neue Charge“:** lädt alle Baustellen und Ansprechpartner in die Suchliste. Das ist bis einige tausend Einträge unkritisch.
- **Charge-Nummern** werden als Text sortiert. Das wird erst ab 10.000 Chargen in einem Jahr falsch.

## So wurde geprüft

- Code aller Bereiche gelesen: Routen und Rechte, Chargen-Regeln, Verlauf, Dokumente, Container, Sammelhaufwerke, Papierkorb, Benachrichtigungen, nächtliche Aufgaben.
- Jede Seite lokal aufgerufen und gemessen: Zeit, Anzahl der Datenbank-Abfragen, Seitengröße. Einmal mit den echten lokalen Daten, einmal mit einer vergrößerten Kopie (nur im Zwischenordner, danach verworfen).
- Auf dem Live-Server nur Kopfzeilen der öffentlichen Dateien und Dateigrößen der Fotos angesehen, keine Inhalte.

## Stand der Umsetzung (27.11.2026)

Mike: „alles außer B4 umsetzen“.

| Nr. | Stand |
|---|---|
| A1 | ✅ Die Glocken-Meldung ändert das Bearbeitungsdatum nicht mehr, mit eigenem Test |
| A2 | ✅ Texte bei Benachrichtigungen und im Benutzerformular korrigiert |
| A3 | ✅ mit B1 gelöst, sofern der Browser HEIC lesen kann (Safari am iPhone/iPad ja). Sonst geht das Original hoch |
| B1 | ✅ Fotos werden im Gerät auf max. 1600 px als JPG verkleinert: Fahrer-Fotos, WhatsApp-Screenshots, Bilder beim Hochladen von Dokumenten. Fotos unter 0,6 MB, PDFs, E-Mails und Office-Dateien bleiben unverändert. Abgeschickt wird erst, wenn alles verkleinert ist. Im Browser getestet: Testbild 11,6 MB → 0,7 MB (1600 × 1200) |
| B2 | ✅ `public/.htaccess`: CSS, JS und Schrift 1 Jahr, Bilder 7 Tage, Service-Worker und Manifest immer frisch. Die Login-Seite lädt das CSS jetzt auch mit Versionsnummer |
| B3 | ✅ Mit einem Node-Werkzeug (subset-font) aus einem Zwischenordner verkleinert, das Werkzeug ist wieder gelöscht. Behalten: lateinische Zeichen für Deutsch und übriges Europa, Strichstärken 400–700. 352 KB → 52 KB. Im Browser geprüft: Umlaute, ß, „…“, m³, Ł/ř/Š/Ç, alle Stärken |
| B4 | – nicht gewünscht |
