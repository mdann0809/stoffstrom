# So startest du – ganz ohne Vorkenntnisse

Du brauchst **kein Programmieren** und **kein schwarzes Befehlsfenster**. Du arbeitest in der Claude-App, die du schon kennst. Claude baut die App und sagt dir, wenn du etwas tun musst.

---

## Schritt 1 – Ordner entpacken
1. Rechtsklick auf **stoffstrom-start.zip** → **Alle extrahieren…**
2. Als Ziel z. B. **Dokumente** wählen → **Extrahieren**.
3. Jetzt gibt es den Ordner **Dokumente\stoffstrom-start**.

## Schritt 2 – Laravel Herd installieren (einmalig)
Herd ist das Programm, mit dem die App später auf deinem PC läuft.
1. Im Browser **herd.laravel.com** öffnen → **Download for Windows**.
2. Heruntergeladene Datei doppelklicken und durchklicken (die kostenlose Version reicht).
3. Windows fragt nach **Administratorrechten**. Hast du die auf dem Firmen-PC nicht, muss euer IT-Dienstleister diesen Schritt machen.

## Schritt 3 – Claude Code öffnen
1. Die **Claude-App** am PC öffnen.
2. Links oben auf **Code** klicken.
3. Neue Sitzung starten und als Ordner **Dokumente\stoffstrom-start** auswählen.

## Schritt 4 – Den ersten Auftrag geben
1. Im Ordner die Datei **ERSTER_PROMPT.txt** doppelklicken (öffnet sich im Editor).
2. **Strg + A** (alles markieren), dann **Strg + C** (kopieren).
3. In Claude ins Eingabefeld klicken, **Strg + V** (einfügen) und abschicken.

## Schritt 5 – Mitarbeiten
- Claude erklärt dir zuerst, was es vorhat, und stellt Fragen. Antworte ganz normal.
- Will Claude etwas installieren oder ausführen, fragt es vorher. **Verstehst du die Frage nicht, schreib: „Erklär mir das einfacher.“**
- Nach jedem Bauschritt hält Claude an und sagt dir, was du **im Browser ausprobieren** kannst. Erst testen, dann „weiter“ schreiben.
- Gibt es eine Fehlermeldung: einfach kopieren und Claude schicken.

## Später weitermachen
Claude-App → **Code** → Ordner **stoffstrom-start** → schreiben:
> Lies CLAUDE.md und docs/02_Erste_Version.md, schau in den Git-Verlauf und mach beim nächsten offenen Schritt weiter.

---

### Was ist in dem Ordner? (musst du nicht verstehen)
- `CLAUDE.md`, `docs/`: die Anleitung für Claude (Anforderungen, Regeln, Entwurf)
- `docs/02_Erste_Version.md`, ganz unten: **deine Checkliste zum Abhaken**, wenn die erste Version fertig ist
- `docs/stammdaten/`: Gruben und Benutzer. Wo **[ECKIGE KLAMMERN]** stehen, fehlen noch Angaben. Die kannst du Claude auch einfach sagen, wenn es danach fragt.
- `assets/`: das Firmenlogo
