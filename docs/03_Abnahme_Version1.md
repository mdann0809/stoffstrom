# Abnahme erste Version (Stufe 0 + 1) – Stand 23.11.2026

Grundlage: Checkliste unten in `02_Erste_Version.md`. Je Punkt: wie er geprüft ist und was **Mike** noch selbst testen muss.

Legende: ✅ automatisch geprüft (Test läuft bei `php artisan test`) · 🖥 von Claude im Browser angesehen · 👤 nur Mike kann es abschließend prüfen

## Abnahme-Checkliste

| # | Punkt | Stand | Nachweis |
|---|---|---|---|
| 1 | App startet lokal, Login funktioniert, falsches Passwort wird abgelehnt | ✅ 🖥 | `AuthTest`, Login im Browser geprüft |
| 2 | Als „Nur lesen“ kann ich nichts ändern, auch nicht über eine direkt eingetippte Adresse | ✅ | `AuthTest`, `MasterDataTest`, `ChargeTest`, `DocumentTest`, `UserManagementTest`; alle 70 Adressen geprüft: jede außer Login verlangt Anmeldung, jede Änderung „Vollzugriff“ |
| 3 | Kunde mit #Nummer, Baustelle mit #Nummer, Charge anlegen geht in unter 2 Minuten | 👤 | Ablauf funktioniert (Tests + Browser); die Zeit misst Mike |
| 4 | Charge mit Ziel Grube Linden lässt sich ohne Analytik **und** ohne VE nicht freigeben | ✅ 🖥 | `ChargeTest` (ohne beides, nur mit VE, mit beidem), `DocumentTest` (echter Upload, dann Freigabe) |
| 5 | Z1.1-Material mit Ziel Grube Rauscheröd zeigt eine Warnung | ✅ | `ChargeTest` (Detailseite und Liste), blockiert nicht |
| 6 | Gefährlicher AVV-Schlüssel (*) verlangt Entsorgungsnachweis-Nr. und Entsorger | ✅ | `ChargeTest` (17 05 03*); Entsorger = Ziel (bestätigt von Mike) |
| 7 | PDF, Foto und eine E-Mail per Drag & Drop hochgeladen, im Verlauf sichtbar | ✅ 👤 | `DocumentTest` (PDF, Fotos, .eml, .msg); zwei echte Outlook-Mails von Mike wurden vollständig ausgelesen; Drag & Drop selbst prüft Mike |
| 8 | Suche nach „#15957“, nach Kundenname und nach Material findet die Charge | ✅ | `ChargeTest::test_suche_findet_charge…`, `MasterDataTest` |
| 9 | Steckbrief-Bild (JPG, Hochformat) per WhatsApp, am Handy gut lesbar, ohne Preise | ✅ 🖥 👤 | Bild 900 × 1600 im Browser gemessen, Extremfall (lange Texte) geprüft, `Step6Test` (keine internen Notizen); Teilen am Handy erst nach Livegang prüfbar |
| 10 | Gelöschte Charge liegt im Papierkorb und lässt sich wiederherstellen | ✅ | `Step6Test` |
| 11 | Backup-Befehl erzeugt eine ZIP-Datei, Wiederherstellung ist in der README beschrieben | ✅ | `Step6Test` (Backup → ändern → wiederherstellen → alter Stand inkl. Datei); echtes Backup am 23.11.2026 erstellt; README „Backup“ |
| 12 | 3–5 echte laufende Vorgänge eingetragen und eine Woche parallel zu OneNote gearbeitet | 👤 | offen – Mike |

## Fachregeln-Tests (Arbeitsanweisung Kap. 10)

| Regel | Stand |
|---|---|
| Freigabe ohne VE/Analytik wird blockiert | ✅ |
| Ausnahme Sammelhaufwerk greift | ✅ (Stufe 2, `CollectionHeapTest`) |
| Warnung bei Einstufung über dem Ziel | ✅ |
| Gefährlicher AVV setzt Pflichtfelder | ✅ |
| Letzter freigegebener Container setzt die Charge auf „Entsorgt“ + Benachrichtigung | ✅ (Stufe 3, `ContainerTest`) |
| Fahrer kommen nicht an Dokumente oder fremde Bereiche | ✅ |
| Nur Tonnen bei Grube Linden | ✅ |
| Zusätzlich: Ausführung (Regie/Leistung/Festpreis) Pflicht vor Freigabe | ✅ |

Gesamt: **139 automatische Tests**, alle grün (`php artisan test`, Stand 24.11.2026).

## Änderungen gegenüber dem ursprünglichen Auftrag (von Mike entschieden)

- Login nur mit **Benutzername** + Passwort (keine E-Mail).
- Einstufungen: Z0 < Z1.1 < Z1.2 < Z2 < DK 0 < DK I < DK II < DK III.
- Upload bis **20 MB** pro Datei.
- Steckbrief als **JPG 9:16 (900 × 1600)** für WhatsApp statt A4-PDF, große Schrift, ohne Fuhren-Tabelle.
- Neues Feld **Ausführung** (Regie / Leistung / Festpreis), oben auf dem Steckbrief, Pflicht vor Freigabe.
- Anzeige immer **Name vor #Nummer** („Huber Tiefbau GmbH #100850“).
- **Ablauf in zeitlicher Reihenfolge** (24.11.2026): Anfall → Probenahme → Probenahme erfolgt → Deklaration → Anfrage Entsorger → Angebot Entsorger → Angebot an Kunde → Beauftragt → Freigegeben → Angekündigt → Läuft → Entsorgt → Abgerechnet → Abgeschlossen. Dokumente in derselben Reihenfolge, neu: Anfrage, Angebot Entsorger, Rechnung (Probenahmeprotokoll ist Teil der Deklaration).
- **Wiedervorlage** standardmäßig in 14 Tagen.
- **Z0 „grüne Wiese“**: Probenahme und Deklaration entfallen; Analytik-Pflicht von Grube Linden bleibt.
- **Deklaration vom Kunden**: Charge kann direkt bei „Anfrage Entsorger“ starten.
- **WhatsApp** als Eintrag im Verlauf (Screenshot).
- **Z0 / Z1.1 = wir sind Entsorger**: Anfrage/Angebot Entsorger entfallen, nur eigene Gruben als Ziel; das Angebot an den Kunden bleibt.
- **Grundlegende Charakterisierung** nur bei DK 0 – DK III (nur Anzeige).
- **Humuslager Kieswerk** als eigenes Ziel ohne VE (Humus zum Wiederverkauf).
- **Überdeckungsmaterial** nur Z0 oder Z1.1.

## Stufe 2: Sammelhaufwerke (Stand 24.11.2026)

Abnahme laut Arbeitsanweisung Kap. 9: „Haufwerk 2026-xx komplett durchspielen“.

| Punkt | Stand |
|---|---|
| Nummer JJJJ-NN automatisch, fortlaufend pro Jahr | ✅ |
| Zwei Arten: Kleinanlieferungen (Füllstand bis ca. 1.000 t) / Einzelcharge einer Baustelle | ✅ 🖥 |
| Ablauf In Befüllung → Zur Beprobung → Beprobung erfolgt → Freigegeben zur Verfüllung / Annahme verweigert | ✅ 🖥 |
| „Analytik hochladen & freigeben“ verlangt Prüfbericht + Ergebnis (Einstufung) | ✅ |
| Charge mit Lagerort Sammelhaufwerk braucht keine eigene Analytik, sofort freigebbar | ✅ 🖥 |
| Folge-Charge Fremdentsorgung (Art b: Kunde/Baustelle/Material übernommen; Art a: Kunde intern), Ziel offen, Status „Anfrage Entsorger“ | ✅ |
| Nur lesen sieht alles, ändert nichts; Fahrer haben keinen Zugriff | ✅ |
| Papierkorb, Änderungsprotokoll, Backup | ✅ |
| Ein echtes Haufwerk komplett durchspielen | 👤 Mike |

## Stufe 3: Container, Fahrer-Ansicht, Benachrichtigungen (Stand 24.11.2026)

| Punkt | Stand |
|---|---|
| Containerstatus Frei · Beim Kunden · Belegt, Übersicht mit Filter und Suche | ✅ 🖥 (Handy-Größe) |
| Detail: Belegung mit Fotos, Standort (+ GPS), Notiz, Verlauf mit Fahrername | ✅ 🖥 |
| Neue Belegung: Foto, Charge (Beauftragt bis Läuft) oder „Charge unbekannt“ mit Foto-Hinweis, Standort | ✅ 🖥 |
| „Charge unbekannt“ → Hinweis ans Büro, Zuordnen im Menüpunkt Container, Hinweis auf der Startseite | ✅ |
| „Entleert – freigeben“ → letzter Container → Charge „Entsorgt“ + Benachrichtigung (auch mit Warnung) | ✅ 🖥 |
| Erste Belegung → „Läuft“ (bei Freigegeben/Angekündigt) | ✅ |
| Lagerort „Container“ im Büro = Belegt beim Fahrer | ✅ |
| Keine Doppelbelegung: belegter Container für andere Charge gesperrt, bei gleichzeitigen Klicks zählt nur der erste | ✅ |
| Glocke mit Zähler + Liste für Vollzugriff, fällige Wiedervorlagen | ✅ |
| Fahrer sehen nur Container + freigegebene Charge-Angaben, keine Dokumente | ✅ |
| Am Handy mit echter Kamera und GPS testen | 👤 nach dem Livegang (GPS braucht HTTPS) |

## Noch offen

1. **Adressen der Gruben** Rauscheröd, Schwiewag, Linden (Mike trägt sie unter Entsorgungsstellen ein).
2. **AVV-Liste:** bisher nur 17 05 04 und 17 05 03*. Vollständige amtliche Liste später einspielen; vorher prüfen, ob die 2. Änderungsverordnung zur AVV (Batterieabfälle) inzwischen verkündet ist.
3. **Schrift Inter** selbst gehostet (Kap. 7): noch nicht umgesetzt, es wird die Systemschrift genutzt. Dafür müssten die Schriftdateien einmal heruntergeladen werden (Rückfrage an Mike).
4. **Weitere Büro-Nutzer** und die Konten für Andreas und Kurt Weindl legt Mike in der App an.
5. **Teilen per WhatsApp am Handy** testen, sobald die App vom Handy erreichbar ist.
6. Punkt 12 der Checkliste: eine Woche Parallelbetrieb mit OneNote.
7. Danach: Stufe 4 (Livegang bei all-inkl, KAS-Checkliste, Archiv-Export, Sicherheits-Check, `APP_DEBUG=false`).
