# Baustellenbereich – Anforderungen (Entwurf, Stand 17.12.2026)

Ziel (Mike, 17.12.2026): Die Baustellen-Seiten in **OneNote ablösen**. Neuer Bereich in Stoffstrom mit derselben
Datenbank (siehe `10_Laptop_und_Testserver.md`). Dieses Dokument sammelt, was der Bereich können soll. Umgesetzt
wird erst, wenn die offenen Fragen (unten) geklärt sind.

Vorlage: OneNote-Seite „26-12-08 Markt Ortenburg – SW Kanal Röhrn“ (Screenshot von Mike, 17.12.2026).

---

## 1. Ablauf einer Baustelle (Mike, 17.12.2026)

Fast immer gleich. Vorschlag: Jede Phase ist ein **Status** wie bei den Chargen, mit Fortschrittsbalken und Statusverlauf.

| Nr. | Phase (Mike) | Vorschlag Status |
|---|---|---|
| 1 | Anfrage bzw. Akquise: Kundentermin mit Aufnahme aller Eckdaten | Anfrage |
| 2 | Ausarbeitung Angebot: Preise einholen, Ablauf durchdenken | Angebot in Arbeit |
| 3 | Angebot speichern und versenden | Angebot versendet |
| 4 | Verhandlung mit dem Kunden, bestenfalls Beauftragung | Beauftragt / Nicht beauftragt |
| 5 | Auftrag rausschreiben, Material bestellen, terminieren | In Vorbereitung |
| 6 | Ausführung: Schriftverkehr, Baustellenbesuche dokumentieren, Nachträge | In Ausführung |
| 7 | Aufmaß, Abnahme, Abschluss, Rechnung | Abrechnung |
| 8 | Baustelle archivieren, Abschlussbericht für die Ablage | Abgeschlossen (Archiv) |

## 2. Inhalt der OneNote-Seite heute

**Kopfdaten (Tabelle oben links)**
- Datum (der Anfrage), Kontaktperson
- Kunde, Kundenadresse, Telefon, E-Mail
- Baustelle / Nr. (z. B. „SW-Kanal Röhrn an PA37 #16227“), Baustellenadresse, Lage im BayernViewer (Link)
- Bilderordner, Dokumentenordner
- Ausführungszeit, Angebot bis (Frist), Auftrag erhalten
- Verrechnungsart: Regie / Leistung / Aufmaß
- Prüfpunkte mit **ja / nein** und Erledigt-Vermerk (Datum + Kürzel, z. B. „erl. 09.12.26 SRie“):
  Spartenpläne · VE (z. B. „im Nachhinein, da Menge unklar“) · Verkehrsrechtliche Anordnung

**Blöcke**
- **Angebot(e)**: Dateien
- **Material**: Tabelle Material · angefragt · Angebot · bestellt · geliefert
- **Verkehrsrechtliche Anordnung**: Voll-/Teilsperrung, Datum von/bis, Absperrmaterial, Dokumente (Antrag, Anordnung als Mail)
- **Spartenpläne**, **Planunterlagen** (z. B. Lageplan), **Protokolle**: Dateien
- **Telefonnotiz**: Datum, Uhrzeit, von, mit, Thema, Inhalt
- **Schriftverkehr**: eingefügte E-Mails

## 3. Was Stoffstrom schon kann und wiederverwendet wird

- **Kunden** mit Ansprechpartnern und **Baustellen** mit #Nummer (Anzeige immer „Name #Nummer“). Die Nummer im
  Screenshot (#16227) hat dasselbe Format wie die Baustellen in Stoffstrom → Vorschlag: der Baustellenbereich baut
  auf den vorhandenen Baustellen auf, nichts doppelt anlegen.
- **Chargen** hängen schon an der Baustelle → im Baustellenbereich sichtbar (Aushub, VE, Entsorgung).
- **Verlauf**: Notiz, Telefonnotiz, E-Mail als .eml/.msg (Betreff, Absender, Datum werden ausgelesen), WhatsApp.
- **Dokumente** mit Kategorien, Fotos, Papierkorb.
- **Status mit Fortschrittsbalken, Statusverlauf, Checkliste.**
- **Abschlussbericht** als PDF (Inhaltsverzeichnis, Schriftverkehr, alle Dokumente) beim Archivieren.
- Benutzer und Rechte, am Handy/iPad/PC nutzbar, Testserver.

## 4. Entschieden (Mike, 17.12.2026)

| Thema | Antwort Mike | Folgerung für die App |
|---|---|---|
| Wer arbeitet damit | Vor allem Mike und seine Kollegin; lesend sollen mehrere eingebunden werden können, mit Rollenverwaltung | Rollen gibt es schon (Vollzugriff, Mitarbeiter, Nur lesen, Fahrer), ebenso je Benutzer die freigegebenen Bereiche (Stoffstrom, Verfülltagebuch) → „Baustellen“ wird ein weiterer Bereich, je Benutzer an- oder abschaltbar |
| Angebot, Auftrag, Aufmaß, Rechnung | Werden im **Erdprofi** erstellt, in der App nur **abgelegt** | Keine Kalkulation, keine Positionen in der App; Dokument-Kategorien je Phase, Checkliste zeigt, was fehlt |
| Baustellennummer | Erst Kundentermin, danach legt Mike die Baustelle im Erdprofi an – dann gibt es die Nummer | Anfrage muss **ohne Nummer** angelegt werden können, Nummer wird nachgetragen (das Feld ist in Stoffstrom schon optional) |
| Bilder und Dokumente | Am liebsten in die App hochladen, die App speichert sie in **SharePoint** | Neu: Anbindung an Microsoft 365 / SharePoint – siehe Abschnitt 5 |
| OneNote-Bestand | Übernahme schwierig, nur **Neuanlagen** kommen in die App | Kein Import; laufende Baustellen bleiben in OneNote |
| Material | Beim **Fremdmaterial** sind auch Lieferant, Menge und Preis wichtig | Materialliste je Baustelle: Material · Lieferant · Menge mit Einheit · Preis · angefragt / Angebot / bestellt / geliefert (je mit Datum) |
| Prüfpunkte | Die drei reichen erst mal: Spartenpläne, VE, Verkehrsrechtliche Anordnung | Je Prüfpunkt ja / nein, Bemerkung, erledigt am + von wem (Kürzel automatisch). Verkehrsrechtliche Anordnung mit eigenem Block (Voll-/Teilsperrung, von/bis, Absperrmaterial, Dokumente) |
| Baustellenbesuch | Am Handy Fotos machen und Notizen ergänzen | Knopf „Baustellenbesuch“: Datum, Notiz, Fotos direkt von der Kamera; erscheint im Verlauf |
| Nachträge | Meist einfache Vereinbarungen vor Ort: Mehraufwand nach tatsächlichen Stunden oder pauschaler Festpreis | Liste je Baustelle: Datum, Beschreibung, Art (nach Aufwand / Pauschale), Betrag bzw. Stunden, vereinbart mit, Fotos/Dokument |

## 4a. Auftragszettel automatisch erzeugen (Mike, 17.12.2026)

Heute: vorgedruckter Zettel (Querformat, gelocht, Logo „Sand- und Kieswerk Rauscheröd“), von Hand ausgefüllt.
Wunsch: die App erzeugt den Zettel aus den Daten der Baustelle. Felder auf dem Vordruck:

- Auftrag von (Kunde) · BSt.-Nr.
- Ort · erteilt durch · Tel.
- auszuführen am · Uhrzeit
- für Baustelle (zwei Zeilen)
- bestelltes Gerät/Fahrzeug · erforderliche Ausrüstungen · erforderliches Material
- voraussichtliche Einsatzdauer · eingeteilter Fahrer · Sonstiges
- Datum · Unterschrift

Vorschlag: Kunde, BSt.-Nr., Ort, Baustelle, erteilt durch + Tel. (Ansprechpartner) füllt die App aus der Baustelle vor;
je Einsatz ein Auftragszettel (eine Baustelle kann mehrere haben), gespeichert an der Baustelle, als PDF zum Drucken.

Entschieden (Mike, 17.12.2026):
- **Empfänger:** hauptsächlich der **Disponent**; er gibt die Zettel an die Maschinisten auf der Baustelle weiter,
  gern **per WhatsApp wie beim Steckbrief** → neben dem Druck-PDF auch als Bild zum Teilen.
- **Gerät/Fahrzeug:** Auswahl aus einer **Liste**, **mehrere Geräte** je Zettel möglich → neue Stammdaten-Liste „Geräte“.
- **Eingeteilter Fahrer:** wird fast nie genutzt → einfaches **Textfeld**.
- **Format:** wie der Vordruck **15 cm × 10,5 cm** quer (für die Dispo sehr praktisch; PDF genau in dieser Größe, nicht A6 mit 14,8 cm).
- **Zeitpunkt:** erst **nach der Beauftragung** (Phase 5).

- **Geräteliste:** Grundlage ist die Preisliste „Verleihgeräte 2026/3“ (Maschinenliste 2026_3.pdf in OneDrive/Preislisten).
  Übernommen werden **Gerätegruppe + Bezeichnung** (z. B. „Raupenbagger – Kobelco SK 85 MSR“), **keine Preise**
  (die bleiben im Erdprofi). Die **Sonderausrüstungen** der Liste (Greifer, Abbruchhammer, Sieblöffel …) werden die
  Auswahl für „erforderliche Ausrüstungen“. Beide Listen pflegt man später selbst in den Stammdaten.
- **Disponenten:** Ralf Alex und Daniel Alex bekommen **je einen eigenen Zugang** zum Bereich Baustellen.

- **Geräte je Typ** (Mike, 17.12.2026): nur der Typ allgemein, z. B. „Kobelco SK 85 MSR“, nicht die einzelne
  Maschine (I, III, IV, V). Die Zusätze „/ I und II“ usw. aus der Preisliste fallen weg.
- **Rechte der Disponenten:** über die Rollen (Vollzugriff, Mitarbeiter, Nur lesen) – je Benutzer einstellbar.
- **Dispo-Übersicht:** Liste aller Auftragszettel nach Datum (heute, morgen, diese Woche, später), mit Teilen-Knopf.
  Erster Schritt zum späteren Ablaufkalender.

## 5. SharePoint-Anbindung (noch zu klären)

Technisch geht das über die Schnittstelle von Microsoft 365 (Microsoft Graph). Dafür muss der Administrator eures
Microsoft-365-Kontos die App einmal **registrieren und freigeben** (am besten nur für eine bestimmte SharePoint-Website).
Zugangsdaten kommen nur in die `.env` auf dem Server, nie in den Code.

Zu klären:
- Wer ist euer Microsoft-365-Administrator (du selbst, ein IT-Dienstleister)?
- In welche SharePoint-Website bzw. Dokumentbibliothek, und welche Ordnerstruktur
  (z. B. `Baustellen/2026/SW-Kanal Röhrn #16227/Angebote`)?
- Soll die App zusätzlich eine eigene Kopie behalten (z. B. für Abschlussbericht und Vorschaubilder), oder nur SharePoint?
- Was passiert, wenn jemand direkt in SharePoint Dateien ablegt oder umbenennt – soll die App die sehen?
- Gilt das später auch für die Dokumente der Chargen in Stoffstrom?

## 6. Später (nicht in der ersten Version)

- **Ablaufkalender** (Mike, 17.12.2026): je Baustelle geplante Arbeitstage erfassen; daraus sieht man, wann die
  Kolonne frei ist, und kann für folgende Baustellen schon Ausführungszeiten planen. Bis dahin: Ausführungszeit
  von/bis und geplante Arbeitstage als Felder an der Baustelle, damit die Daten für den Kalender schon da sind.
  Offen für später: eine Kolonne oder mehrere? Samstage, Feiertage, Betriebsurlaub?
- **Nachtrag als Dokument** automatisch erzeugen (PDF zum Unterschreiben vor Ort?).
- Weitere Prüfpunkte frei hinzufügen.
