# Arbeitsanweisung: Stoffstrom
**Entsorgungs- und Containerverwaltung** · App-Name: **Stoffstrom**
**Sand- und Kieswerk Rauscheröd Ulrich Alex GmbH** · Stand: 23.11.2026 · Auftraggeber und späterer Betreuer: Mike

---

## 0. So arbeitest du (Claude Code)

- Sprache der App und aller Texte für Nutzer: **Deutsch**. Code, Variablen und Datenbankfelder auf Englisch.
- Du baust **in Stufen** (Kapitel 9). Am Ende jeder Stufe zeigst du Mike das Ergebnis und wartest auf sein OK, bevor du weitermachst.
- **Vor jeder größeren Entscheidung fragst du nach**, besonders bei Fachlogik und Rechtsfragen (Abfallrecht, Einstufungen). Nichts erfinden.
- **Technische Fakten prüfst du, bevor du sie nutzt:** Versionen, Hoster-Funktionen, Bibliotheken. Wenn du etwas nicht sicher weißt, sag es ausdrücklich.
- Mike ist kein Profi-Entwickler und betreut die App später selbst mit Claude. Deshalb gilt:
  - einfacher, gut lesbarer Code mit kurzen deutschen Kommentaren an den Stellen mit Fachlogik
  - wenig Abhängigkeiten
  - eine `README.md` mit Schritt-für-Schritt-Anleitungen für Installation, Update, Backup und Wiederherstellung
- Git-Repository von Anfang an, sinnvolle Commits pro Arbeitsschritt.

---

## 1. Ziel

Die App ersetzt die bisherige Pflege der Entsorgungsvorgänge in OneNote. Bisher gab es eine Seite pro Charge mit Stammdaten, Status, PDFs, Telefonnotizen und eingefügten E-Mails.

Die App soll:

1. **Chargen** (Entsorgungsvorgänge) zentral verwalten, mit Status, Dokumenten und Verlauf, für mehrere Nutzer gleichzeitig
2. **Sammelhaufwerke** in der Grube Linden verwalten
3. **Abrollcontainer** verwalten: Belegung, Standort, Fotos, Freigabe durch die Fahrer am Handy
4. einen **Steckbrief** pro Charge als PDF für die LKW-Fahrer erzeugen

Ein visueller Entwurf der Bildschirme liegt in `docs/entwurf/` (siehe die README dort). Halte dich an Aufbau, Farben und Begriffe daraus.

---

## 2. Technik und Hosting

| Punkt | Vorgabe |
|---|---|
| Hosting | **bestehendes Webhosting der Firma bei all-inkl.com** (dort liegt auch kwr-alex.de), eigene Subdomain, z. B. `stoffstrom.kwr-alex.de` |
| Sprache / Datenbank | **PHP + MySQL/MariaDB**, wie bei all-inkl verfügbar |
| Framework | **Laravel 13** (aktuelle Hauptversion, laut offiziellen Release Notes veröffentlicht am 17.03.2026, benötigt **PHP 8.3 bis 8.5**). Beim Anlegen die aktuelle 13.x-Version nehmen und das in der README festhalten. |
| Oberfläche | serverseitig gerendert (Blade), responsive, als **PWA** auf dem Handy installierbar. Kein separates JavaScript-Frontend. Wenig, gezieltes JavaScript ist ok (z. B. Alpine.js). Kein Build-Schritt, der Node auf dem Server bräuchte: Assets werden lokal gebaut und mit ausgeliefert. |
| Login | **eigene Benutzerkonten** (E-Mail oder Benutzername + Passwort). **Keine** Kopplung an Microsoft/Entra. |
| Lokale Entwicklung | Mikes Rechner mit **Laravel Herd** (stellt PHP, Composer und Node bereit). Datenbank lokal: **SQLite**, weil die kostenlose Herd-Version kein MySQL mitbringt. Der Code muss mit SQLite (lokal) **und** MySQL/MariaDB (live) laufen: keine datenbankspezifischen Spezialfunktionen. |
| Live-Betrieb | später bei all-inkl mit MySQL. Den Deploy-Weg (SSH/Git, sonst FTP inkl. `vendor/`) in der README dokumentieren. **Nicht Teil der ersten Version.** |

**Vor dem Livegang (nicht für die erste lokale Version) mit Mike im KAS von all-inkl prüfen:**

1. Tarifname des Webhosting-Pakets
2. SSH-Zugang vorhanden? Composer per SSH nutzbar?
3. Einstellbare PHP-Versionen (mind. 8.3 nötig für Laravel 13)
4. Freier Speicherplatz, Anzahl freier MySQL-Datenbanken
5. Cronjobs möglich (für Backup und nächtliche Aufgaben)
6. Subdomain anlegbar, Document-Root auf den `public/`-Ordner einstellbar, Let's-Encrypt-SSL aktivierbar

Passt etwas davon nicht, stoppst du und besprichst mit Mike Alternativen. Bau keine Workarounds auf eigene Faust.

---

## 3. Benutzer und Rollen

| Rolle | Wer | Rechte |
|---|---|---|
| **Vollzugriff** | Mike und weitere Büro-Mitarbeiter (insgesamt ca. 4–5 Personen) | alles: anlegen, ändern, Status setzen, löschen (Papierkorb), Stammdaten, Benutzerverwaltung, Export |
| **Nur lesen** | z. B. Chef, Kollegen | alles ansehen, Dokumente öffnen, Steckbrief drucken. Keine Änderungen. |
| **Fahrer** | Abroll-LKW: **Andreas Weindl**, **Kurt Weindl** (je ein eigenes Konto) | nur der Container-Bereich, siehe Kapitel 6.4. Sehen von der Charge nur Nr., Material, AVV, gefährlich ja/nein, Ziel, Kunde/Baustelle mit #-Nummer. **Keine** Dokumente, Angebote, Korrespondenz, Notizen der Charge. |

- Rechte werden **serverseitig** geprüft, nicht nur in der Oberfläche ausgeblendet.
- Benutzerverwaltung (anlegen, Rolle ändern, deaktivieren, Passwort zurücksetzen) nur für Vollzugriff.

---

## 4. Datenmodell (fachlich)

```
Kunde (#Kundennummer aus WaWi, Name, Adresse)
 ├─ Ansprechpartner (Name, Funktion, Telefon, E-Mail) – mehrere
 └─ Baustelle (#Baustellennummer aus WaWi, Bezeichnung, Adresse)
      └─ Charge (Entsorgungsvorgang)
           ├─ Lagerorte (n:m): Container | Sammelhaufwerk | Baustelle extern | Fläche/Sonstiges
           ├─ Ziel: Entsorgungsstelle → gehört zu Betreiber
           ├─ Dokumente (mit Kategorie)
           └─ Verlauf (Notizen, Telefonnotizen, E-Mails, Status- und Systemereignisse)

Betreiber (Firma/Körperschaft, Adresse, Ansprechpartner)
 └─ Entsorgungsstelle (Name, Typ, Adresse, max. zulässige Einstufung,
                       VE erforderlich j/n, Analytik erforderlich j/n,
                       erlaubte Mengeneinheiten)

Sammelhaufwerk (Nr. JJJJ-NN, nur Grube Linden)
Container (Nr. eindeutig, Größe m³, Status, Standort, Notiz, Fotos, Verlauf)
Benutzer, Änderungsprotokoll, Benachrichtigungen
```

### 4.1 Kunde und Baustelle
- **Interne Kundennummer** und **interne Baustellennummer** stammen aus der Warenwirtschaft und werden von Hand eingetragen. Eine Schnittstelle zur WaWi ist **nicht** Teil dieses Auftrags.
- Anzeige **überall mit vorangestelltem `#`** (z. B. `#100850`, `#15957`): in Listen, Detailseiten, Steckbrief und Suche. Diese Nummern sind für Mike sehr wichtig.
- Für interne Vorgänge (z. B. Störstoffe aus der eigenen Brecheranlage) gibt es einen Kunden „Kieswerk Rauscheröd (intern)“ ohne Nummer.

### 4.2 Charge
| Feld | Hinweis |
|---|---|
| Charge-Nr. | automatisch, z. B. `CH-2026-0142` |
| Kunde, Baustelle, Ansprechpartner | Auswahl aus Stammdaten, direkt neu anlegbar |
| Material / Bezeichnung | Freitext |
| AVV-Abfallschlüssel | Auswahlfeld mit Suche über Nummer **und** Text. Häufig genutzte oben. Siehe 5.6. |
| Einstufung | Auswahl aus pflegbarer Liste mit Rangfolge, siehe 5.4 |
| Menge geplant | Zahl + Einheit (t oder m³) + optional „ca.“ |
| Probenahme | Gutachter/Labor, Datum |
| Z0 „grüne Wiese“ | Haken: Boden Z0 aus eindeutiger Herkunft ohne Verdacht auf Verunreinigung – Probenahme und Deklaration entfallen. Nur mit Einstufung Z0. Verlangt das Ziel Analytik (Grube Linden), bleibt sie Pflicht (Mike, 24.11.2026) |
| Gefährlicher Abfall | ja/nein, automatisch aus AVV (5.6) |
| Entsorgungsnachweis-Nr. | Pflicht, wenn gefährlich |
| Ziel | Entsorgungsstelle (→ Betreiber) |
| Ausführung | **Regie · Leistung · Festpreis** – wie Transport/Entsorgung ausgeführt wird, wichtig für die Fahrer, steht auf dem Steckbrief (ergänzt am 23.11.2026, Mike) |
| Lagerorte | Mehrfachauswahl, siehe 5.5 |
| Status | siehe 5.1 |
| Termin | geplante KW oder Datum der Abfuhr |
| Wiedervorlage | Datum, **optional**, ohne Vorschlag (Mike, 03.12.2026) |
| Grund Nicht-Beauftragung | optional (z. B. zu teuer, anderer Entsorger) |
| Hinweise für Fahrer | Freitext, erscheint auf dem Steckbrief |

### 4.3 Dokumente
- Upload per Drag & Drop und am Handy direkt per Kamera.
- Kategorien in der zeitlichen Reihenfolge des Vorgangs (Mike, 24.11.2026): **Deklaration/Analytik (enthält immer das Probenahmeprotokoll, kein eigenes Dokument) · Kosten Deklaration/Analytik (freiwillig) · Grundlegende Charakterisierung · Anfrage (an Entsorger) · Angebot Entsorger · Angebot an Kunde · Auftrag/Unterlagen · VE (Verantwortliche Erklärung) · Entsorgungsnachweis · Rechnung · Foto · Sonstiges**. In dieser Reihenfolge erscheinen sie in der Checkliste, in der Dateiliste und in der Auswahl beim Hochladen.
- Erlaubt: PDF, Bilder (JPG/PNG/HEIC), E-Mails (`.msg`, `.eml`), Office-Dateien. Größenlimit festlegen und mit Mike abstimmen.
- Dateien liegen **außerhalb des öffentlichen Web-Verzeichnisses** und werden nur nach Login-Prüfung ausgeliefert.

### 4.4 Verlauf
- Eintragstypen: Notiz, **Telefonnotiz** (Datum, Gesprächspartner, Thema, Inhalt), **E-Mail** (per Drag & Drop als `.msg`/`.eml` oder Text einfügen, mit Betreff, Absender und Datum), **WhatsApp** (als Screenshot, dazu optional mit wem, Datum und kurzer Inhalt; ergänzt am 24.11.2026, Mike), Statuswechsel, Dokument-Upload, Systemereignis.
- Chronologisch, neueste oben, mit Benutzer und Zeitstempel.

---

## 5. Fachregeln (wichtig, bitte mit automatischen Tests absichern)

### 5.1 Status einer Charge
`Anfall → Probenahme → Probenahme erfolgt → Deklaration → Anfrage Entsorger → Angebot Entsorger → Angebot an Kunde → Beauftragt → Freigegeben → Angekündigt → Läuft → Entsorgt → Abgerechnet → Abgeschlossen`

Das ist der zeitliche Ablauf einer Charge (Mike, 24.11.2026): Anfall auf der Baustelle, Probenahme, Deklaration mit Bewertung und Einstufung, Anfrage beim jeweiligen Entsorger, Angebot des Entsorgers an uns, unser Angebot an den Kunden, Auftrag, Abfuhr und Entsorgung, Abrechnung, Abschluss.

- **Probenahme erfolgt:** Die Probe ist genommen, das Labor erstellt die Werte (kann bis zu drei Wochen dauern).
- **Z0 „grüne Wiese“:** Probenahme, Probenahme erfolgt und Deklaration entfallen (siehe 4.2). Die beiden Schritte erscheinen als „entfällt“ und lassen sich nicht setzen.
- **Z0 und Z1.1 – wir sind der Entsorger:** „Anfrage Entsorger“ und „Angebot Entsorger“ entfallen. Als Ziel ist nur eine eigene Grube bzw. ein eigenes Lager erlaubt (5.3). Für Material, das zu uns in die Grube gefahren wird, erstellen wir ein **Angebot an den Kunden**; es wird an der Charge abgelegt (Mike, 24.11.2026).
- **Deklaration kommt vom Kunden:** Oft schickt der Kunde die Deklaration mit den Analysen schon mit der Anfrage. Dann startet die Charge beim Anlegen direkt bei „Anfrage Entsorger“ – bzw. bei Z0/Z1.1 bei „Angebot an Kunde“.
- **Abgerechnet:** Rechnung ist raus. Die Charge bleibt offen, bis die Unterlagen vollständig sind (**Abgeschlossen**).

Dazu gibt es **„Nicht beauftragt“**. Das ist das Archiv für Angebote ohne Auftrag (häufig bei Erdreich). Optional mit Grund, jederzeit reaktivierbar.

- **Entsorgt** wird **automatisch** gesetzt, sobald der **letzte Container** der Charge vom Fahrer freigegeben wurde (siehe 6.4). Bei Chargen ohne Container setzt das Büro „Entsorgt“ von Hand.
- **Abgeschlossen** setzt das Büro von Hand, wenn die Unterlagen vollständig sind.
- Jeder Statuswechsel wird im Verlauf protokolliert.

### 5.2 Freigabe-Bedingungen
Eine Charge kann erst auf **„Freigegeben“** (und alle späteren Status) gesetzt werden, wenn:
1. **VE:** Ist an der Entsorgungsstelle „VE erforderlich“ gesetzt, muss **an dieser Charge** ein Dokument der Kategorie VE hängen. **Eine VE pro Charge**, eine VE pro Baustelle reicht nicht.
2. **Analytik:** Ist an der Entsorgungsstelle „Analytik erforderlich“ gesetzt (Grube Linden), muss **an der Charge** ein Dokument „Deklaration/Analytik“ hängen. **Einzige Ausnahme:** Die Charge ist einem **Sammelhaufwerk** zugeordnet (5.7).
3. **Gefährlicher Abfall:** Entsorgungsnachweis-Nr. und Entsorger sind ausgefüllt. (Entsorger = Ziel/Entsorgungsstelle, bestätigt von Mike am 23.11.2026)
4. **Ausführung** (Regie / Leistung / Festpreis) ist festgelegt (ergänzt am 23.11.2026, Mike). Der rote Hinweis erscheint erst ab Status „Beauftragt“.

Fehlt etwas, zeigt die Charge oben einen deutlichen roten Hinweis mit Direkt-Button (z. B. „VE hochladen“).

Ergänzungen von Mike (24.11.2026):
- **Grundlegende Charakterisierung** wird nur bei **DK 0, DK I, DK II, DK III** gebraucht. Sie erscheint nur dann in der Checkliste, ohne Sperre der Freigabe.
- **Humus zum Wiederverkauf** braucht **keine VE**: Ziel „Humuslager Kieswerk“ (eigenes Lager, VE nicht erforderlich).
- **Überdeckungsmaterial** gibt es nur als **Z0 oder Z1.1**; sonst gelten die normalen Regeln. (Erkannt am Wort „Überdeck…“ im Material.)

### 5.3 Eigene Entsorgungsstellen (Vorbelegung)
| Entsorgungsstelle | Typ | max. Einstufung | VE erforderlich | Analytik erforderlich | Mengeneinheit |
|---|---|---|---|---|---|
| Grube Rauscheröd | Verfüllung | Z0 | ja | nein | t oder m³ |
| Grube Schwiewag | Verfüllung | Z0 | ja | nein | t oder m³ |
| Grube Linden | Verfüllung | Z1.1 | ja | **ja** (Ausnahme Sammelhaufwerk) | **nur t** |
| Humuslager Kieswerk | Lager (Wiederverkauf) | – | **nein** | nein | t oder m³ |

Alle vier sind als **„eigene“** markiert (Feld „Eigene Grube / eigenes Lager“). Bei Z0 und Z1.1 ist nur ein eigenes Ziel wählbar.

Betreiber dieser Gruben: Sand- und Kieswerk Rauscheröd Ulrich Alex GmbH. Fremde Betreiber und Entsorgungsstellen (Deponien, Aufbereitungsanlagen, Sortieranlagen) legt das Büro selbst an. **Adressen der Gruben bei Mike erfragen.**

### 5.4 Einstufung und Warnung
- Die Einstufungen stehen in einer **pflegbaren Liste mit Rangfolge** (Startwerte z. B. Z0 < Z1.1 < Z1.2 < Z2). **Die endgültige Liste mit Mike abstimmen.**
- Liegt die Einstufung der Charge **über** der max. Einstufung der gewählten Entsorgungsstelle, erscheint eine **deutliche Warnung**. Sie blockiert nicht, ist aber in der Übersicht sichtbar.

### 5.5 Lagerorte
- Eine Charge kann an **mehreren Lagerorten** liegen, insbesondere **verteilt auf mehrere Container**.
- ~~Hängt ein Container bereits an einer anderen offenen Charge, warnt die App.~~ **Geändert am 24.11.2026 (Mike): Ein Container kann nicht doppelt belegt werden.** Ist er mit einer anderen Charge belegt, sperrt die App den Lagerort (Meldung mit der Charge-Nr.). Erst nach „Entleert – freigeben“ ist er wieder frei. Bei gleichzeitigen Klicks zählt nur der erste. Jede Containernummer gibt es nur einmal.

### 5.6 AVV-Abfallschlüssel
- Die **vollständige Liste aus der amtlichen Anlage der Abfallverzeichnis-Verordnung (AVV)** übernehmen, also Schlüssel + Bezeichnung. **Nicht aus dem Gedächtnis erzeugen.** Quelle prüfen und im Code dokumentieren.
- Gefährliche Abfälle sind dort mit `*` gekennzeichnet. Wird ein solcher Schlüssel gewählt, gilt automatisch „gefährlich = ja“.
- Die häufig verwendeten Schlüssel stehen oben (nach Nutzungshäufigkeit).

### 5.7 Sammelhaufwerke (nur Grube Linden)
- Nummer automatisch nach **`JJJJ-NN`** (z. B. `2026-04`), fortlaufend pro Jahr – oder von Hand frei getippt (eindeutig). Angezeigt immer mit Vorsatz **`S-HW-`**, z. B. `S-HW-2026-04` (Mike, 24.11.2026).
- **Art:** (a) **Sammelhaufwerk für Kleinanlieferungen**, meist private Kleinstmengen bis ca. 10 t, gesammelt bis ca. 500–1.000 t, um Analysekosten zu sparen; oder (b) **Einzelcharge einer Baustelle**, die dort nicht beprobt werden konnte und in Linden auf separater Fläche beprobt wird.
- Felder: Art, Lagerfläche, Menge in **t** (von Hand, Stand laut WaWi), Startdatum, Probenahme (Gutachter, Datum), Analytik-Dokument, Ergebnis, verknüpfte Charge (bei Art b), Notizen.
- **Einzelne Kleinanlieferungen werden in dieser App NICHT erfasst.** Sie laufen über die WaWi, die VE wird an der Waage verlangt. Keine VE-Prüfung am Sammelhaufwerk.
- **Status:** `In Befüllung → Zur Beprobung → Beprobung erfolgt → Freigegeben zur Verfüllung` **oder** `Annahme verweigert`. Den Abschluss („Zur Beprobung“) setzt Mike von Hand.
- **Annahme verweigert:** Der Kunde muss das Material abholen und anderweitig entsorgen. Button **„Folge-Charge Fremdentsorgung anlegen“**: neue Charge mit übernommenem Kunden, Baustelle und Material, Ziel offen, Status „Anfrage Entsorger“. So kann das Kieswerk Verladung, Transport und Entsorgung anbieten.
- **Entscheidungen von Mike (24.11.2026):**
  - Zuordnung einer Charge zu einem Sammelhaufwerk über den **Lagerort „Sammelhaufwerk“** – bei **beiden Arten** möglich. Bei Art b wird die verknüpfte Charge automatisch zugeordnet.
  - Die Zuordnung reicht: Die Charge darf **sofort freigegeben** werden, die Analytik des Haufwerks kommt später. Ein Haufwerk mit „Annahme verweigert“ zählt nicht mehr als Ausnahme. Die VE bleibt Pflicht.
  - **Ergebnis** der Beprobung = Einstufung aus der Liste + Bemerkung. Liegt es über der Annahmegrenze der Grube Linden, erscheint eine Warnung.
  - **Annahme verweigert bei Art a** (Kleinanlieferungen): Folge-Charge mit dem Kunden „Kieswerk Rauscheröd (intern)“.

### 5.8 Benachrichtigungen
- **Hinweis in der App** (Glocke mit Zähler + Liste) an **alle Vollzugriff-Nutzer**, z. B. wenn
  - eine Charge automatisch auf „Entsorgt“ wechselt,
  - ein Fahrer eine Belegung **ohne Charge** angelegt hat,
  - eine Wiedervorlage fällig ist.
- Benachrichtigungen per E-Mail sind **nicht** Teil dieses Auftrags. Baue sie aber so, dass E-Mail später leicht ergänzt werden kann.

### 5.9 Löschen und Protokoll
- Löschen nur mit Vollzugriff, in einen **Papierkorb** (wiederherstellbar). Endgültiges Löschen nur aus dem Papierkorb, mit Rückfrage.
- **Änderungsprotokoll**: wer hat wann welches Feld von was auf was geändert. Einsehbar pro Charge, Haufwerk und Container.

---

## 6. Bildschirme

### 6.1 Startseite (Büro)
- Kennzahlen oben: offene Chargen · angekündigt (nächste Wochen) · Angebote zum Nachfassen (Wiedervorlage fällig) · Handlungsbedarf (VE/Analytik fehlt, Einstufungs-Warnung, Container ohne Charge)
- Hinweisleiste mit neuen Benachrichtigungen
- **Tabelle der Chargen** mit den Spalten: Charge-Nr. · **#Kunde + Name** · **#Baustelle + Bezeichnung** · Material + AVV · Menge · Ziel · Status (farbiges Label) · Termin · Hinweise
- **Ein Suchfeld** über Kunde, Baustelle, Material, AVV, Charge-Nr. **und #Nummern**
- Statusfilter: Offen · Anfall/Probenahme/Deklaration · Anfrage/Angebot · Beauftragt/laufend · Entsorgt/abgerechnet · Archiv · Alle

### 6.2 Charge im Detail
Kopf mit Status und Buttons (Steckbrief drucken, Bearbeiten, Status ändern), Statusleiste, Warnhinweise (5.2/5.4), dazu die Bereiche Stammdaten, Ziel (mit Einstufungs-Check), Lagerorte, Dokumente (Checkliste der nötigen Unterlagen + Upload-Feld) und Verlauf mit Notizfeld.

### 6.3 Sammelhaufwerke
Kartenübersicht mit Nummer, Art, Status, Menge (Füllstandsbalken bei Art a) sowie einem Ablauf-Bereich mit den Aktionen „Abschließen → Zur Beprobung“, „Analytik hochladen & freigeben“, „Annahme verweigern“ und „Folge-Charge anlegen“.

### 6.4 Container (Fahrer, für das Handy optimiert)
- **Bestand:** ca. 30 Abrollcontainer (10–30 m³), jeder mit **eindeutiger Nummer**. Container-Stammdaten pflegt das Büro.
- **Containerstatus:** nur **Frei · Beim Kunden (leer gestellt) · Belegt**. Kein weiterer Status.
- **Übersicht:** alle Container mit Nummer, Größe, Status, Material, Charge, Standort. Filter nach Status.
- **Detail:** aktuelle Belegung mit Fotos, **Standort** (Text + optional GPS übernehmen), **Notiz**, Verlauf des Containers.
- **Neue Belegung:** Foto(s) aufnehmen (empfohlen, nicht Pflicht) → Charge wählen (offene Chargen) **oder „Charge unbekannt – Büro ordnet zu“** → Standort → speichern.
  - „Charge unbekannt“ kommt **häufig** vor. Dann weist die App deutlich darauf hin, ein Foto zu machen. Die Belegung erscheint beim Büro als offene Aufgabe zum Zuordnen.
- **„Entleert – Container freigeben“** (großer Button, mit Bestätigung): Container wird „Frei“, Belegung endet. **War es der letzte belegte Container der Charge, wechselt sie automatisch auf „Entsorgt“** und alle Vollzugriff-Nutzer bekommen einen Hinweis in der App.
- Alle Aktionen werden mit Fahrername und Zeit protokolliert.
- **Entscheidungen von Mike (24.11.2026):**
  - Fahrer wählen bei „Neue Belegung“ Chargen von **„Beauftragt“ bis „Läuft“**.
  - Erste Belegung einer Charge im Status Freigegeben/Angekündigt → automatisch **„Läuft“**.
  - Letzter Container frei → **immer „Entsorgt“**, auch wenn für die Freigabe noch etwas fehlt (z. B. VE); das Büro bekommt dann eine Warnung. Ab „Entsorgt“ (abgerechnet, abgeschlossen) und bei „Nicht beauftragt“ ändert sich nichts.
  - **Lagerort „Container“ an der Charge = „Belegt“ beim Fahrer** (Abgleich in beide Richtungen). Beim Freigeben verschwindet der Lagerort, im Verlauf der Charge bleibt es vermerkt.
- Zusätzlich: „Leer beim Kunden abgestellt“ (Frei → Beim Kunden) und „Leer zurückgeholt“ (Beim Kunden → Frei). GPS geht nur über HTTPS, also erst nach dem Livegang.
- **Geändert am 24.11.2026 (Mike):**
  - Die **Notiz zum Container** (z. B. „Tür klemmt“) pflegt nur das Büro; Fahrer sehen sie nur.
  - Fahrer geben stattdessen bei Belegen, „Leer beim Kunden abstellen“ und „Leer zurückgeholt“ eine **kurze eigene Notiz** mit (z. B. „geplant: Bauschutt, Abholung KW 49“). Sie steht am Container und in der Liste, bis sich der Status wieder ändert, und bleibt im Verlauf.
  - Bei einem leeren Container stehen oben **zwei gleichwertige Knöpfe**: „Neue Belegung erfassen“ und „Leer beim Kunden abstellen“ (bzw. „Leer zurückgeholt“, wenn er beim Kunden steht).
- Große Bedienelemente (mind. 44 px), gut lesbar bei Sonne, wenig Tipparbeit.

### 6.5 Steckbrief für Fahrer (Bild, JPG)
**Geändert am 23.11.2026 (Mike):** kein PDF, sondern ein **JPG im Hochformat 9:16, höchstens 1600 Pixel hoch** (umgesetzt: 900 × 1600; am 10.12.2026 auf Mikes Wunsch 15 % länger: 900 × 1840; **seit 11.12.2026 Standard 20:9 = 900 × 2000, bei viel Inhalt (z. B. mehrere Container) automatisch länger bis 900 × 4000, statt die Schrift unter Normalgröße zu verkleinern**), zum Verschicken an die Fahrer **per WhatsApp**. **Keine Tabelle „Fuhren“.** **Große, gut lesbare Schrift** (einige Fahrer sind älter).
Inhalt: Logo, Charge-Nr., **Ausführung (Regie / Leistung / Festpreis) gut sichtbar oben**, Material, AVV, Einstufung, gefährlich ja/nein, Menge · **Abholung:** #Baustelle, Bezeichnung, Adresse, #Kunde, Ansprechpartner vor Ort mit Telefon · **Ziel:** Entsorgungsstelle, Adresse, Betreiber, Annahme bis · Hinweise für den Fahrer · Fußzeile mit Firmendaten und Datum.
**Keine Preise, keine internen Notizen.**

### 6.6 Stammdaten und Verwaltung
Kunden (mit Ansprechpartnern), Baustellen, Betreiber, Entsorgungsstellen, Einstufungsliste, Container, Benutzer, Papierkorb, Export & Backup.

---

## 7. Gestaltung
- Firmenfarben aus dem Logo: Blau **`#0075AE`**, Dunkelblau **`#00496D`**, dazu Weiß und neutrale Grautöne. Statusfarben gut unterscheidbar, auch in der Helligkeit.
- Logo „Sand- und Kieswerk Rauscheröd“: `assets/logo-kieswerk.png` (transparent) und `assets/logo-kieswerk-breit.png`.
- Schrift: gut lesbare Sans-Serif (z. B. Inter, selbst gehostet, keine externen Font-Aufrufe wegen DSGVO).
- Barrierearm: echte Buttons und Links, Labels an Formularfeldern, ausreichende Kontraste.

---

## 8. Sicherheit, Datenschutz, Backup
- Nur HTTPS. Passwörter sicher gehasht. Schutz vor zu vielen Login-Versuchen. Session-Timeout.
- CSRF-Schutz, Validierung aller Eingaben, Upload-Prüfung (Dateityp, Größe).
- Daten ausschließlich auf dem Server bei all-inkl (Deutschland). Keine externen Dienste ohne Rücksprache.
- **Backup Ebene 1 (automatisch):** nächtlicher Cronjob mit Datenbank-Dump + Dokumente/Fotos als Archiv in einem nicht öffentlichen Verzeichnis, mind. 30 Tage aufbewahren, ältere automatisch löschen. **Wiederherstellung einmal testen und in der README beschreiben.** Die Backups von all-inkl gelten laut Anbieter als freiwillige Leistung, deshalb dürfen wir uns nicht darauf verlassen.
- **Backup Ebene 2 (Archiv-Export, per Knopfdruck):** ZIP-Download mit einem PDF pro Charge (Stammdaten + Verlauf), allen Dokumenten in Ordnern pro Charge und einer Excel-Gesamtliste. Mike legt das ZIP selbst in einem OneDrive-Ordner ab. Automatischer Upload zu OneDrive ist **nicht** Teil dieses Auftrags.
- **Vor dem Livegang:** Sicherheits-Check der fertigen App (Rechteprüfung pro Rolle, Datei-Zugriff ohne Login, Uploads) und Ergebnis Mike zeigen.

---

## 9. Ausbaustufen

| Stufe | Inhalt | Abnahme durch Mike |
|---|---|---|
| **0** | Lokale Umgebung auf Mikes Rechner prüfen (Herd, PHP, Composer, Git), Laravel-Projekt anlegen, Git-Repo, Startseite mit Logo lokal erreichbar | App öffnet sich lokal im Browser |
| **1** | Login + 3 Rollen, Benutzerverwaltung, Stammdaten (Kunden, Ansprechpartner, Baustellen, Betreiber, Entsorgungsstellen inkl. Vorbelegung 5.3, Einstufungsliste, AVV-Liste), **Chargen** mit allen Feldern, Status, Regeln 5.1–5.6, Dokumente, Verlauf (Notizen, Telefonnotizen, E-Mail per Drag & Drop), Startseite mit Suche/Filter, Papierkorb, Änderungsprotokoll, **Steckbrief-PDF**, **Backup Ebene 1** | = **erste lauffähige Version**, Details und Abnahme in `docs/02_Erste_Version.md` |
| **2** | **Sammelhaufwerke** (5.7) inkl. Folge-Charge | Haufwerk 2026-xx komplett durchspielen |
| **3** | **Container + Fahrer-Ansicht** (6.4), Belegungen, Fotos, Standort, Freigabe → „Entsorgt“, Benachrichtigungen in der App (5.8), „Charge unbekannt“-Zuordnung durchs Büro | Test mit Andreas und Kurt Weindl am Handy |
| **4** | KAS-Checkliste (Kap. 2), Subdomain + SSL bei all-inkl, Deployment, Archiv-Export (Backup Ebene 2), Feinschliff, Sicherheits-Check, README fertig | Livegang |

**Später, ausdrücklich nicht jetzt:** E-Mail-Benachrichtigungen, Schnittstelle zur Warenwirtschaft, automatischer OneDrive-Export, Wiegeschein-Auswertung (geplant vs. tatsächlich), Container-Touren und Standmiete, Übernahme alter OneNote-Seiten (laufende Vorgänge werden neu eingegeben).

---

## 10. Tests und Abnahme
- Automatische Tests für alle Regeln aus Kapitel 5, insbesondere:
  - Freigabe ohne VE/Analytik wird blockiert
  - Ausnahme Sammelhaufwerk greift
  - Warnung bei Einstufung über dem Ziel
  - gefährlicher AVV setzt Pflichtfelder
  - letzter freigegebener Container setzt die Charge auf „Entsorgt“ und erzeugt die Benachrichtigung
  - Fahrer kommen nicht an Dokumente oder fremde Bereiche
  - nur Tonnen bei Grube Linden
- **Demodaten** (erfundene Kunden/Baustellen) zum Ausprobieren, per Befehl einspielbar und wieder entfernbar. **Nie auf dem Live-System.**
- Nach jeder Stufe: kurze Liste „Was ist neu / was kann Mike jetzt testen / was ist offen“.

---

## 11. Offene Punkte (in der jeweiligen Stufe klären)
1. Ergebnisse der KAS-Checkliste (Kap. 2)
2. Endgültige Einstufungsliste (Startwerte in `docs/stammdaten/einstufungen.csv`) und Rangfolge (5.4)
3. Adressen der Gruben Rauscheröd, Schwiewag, Linden (Platzhalter in `docs/stammdaten/entsorgungsstellen.csv`)
4. Startliste der häufig genutzten AVV-Schlüssel
5. Maximale Dateigröße für Uploads
6. Namen und E-Mail-Adressen der weiteren Büro-Nutzer und ihre Rollen
