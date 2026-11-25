# Stoffstrom – Wunschliste VE-Modul

Mike hat diese Ideen aus einem anderen Chat übernommen (Stand 25.11.2026). Es ist eine Ideensammlung, **noch keine Entscheidung**. Was davon umgesetzt wird, klären wir nach dem Brainstorming gemeinsam. Grundlage ist der bayerische Verfüll-Leitfaden.

## Ziel
Die VEs werden heute im Büro weitgehend von Hand mit Excel-Listen bearbeitet. Die Kunden schicken ausgefüllte, unterschriebene und eingescannte VEs per E-Mail. Künftig soll das weitgehend in der App laufen. Die zuständige Kollegin im Büro bleibt die letzte Instanz für Einholung, Annahme und Prüfung der VEs.

## 1. VE ausfüllen und unterschreiben
- Webformular für die VE, nutzbar am PC und am Handy, zu Hause, im Büro oder unterwegs.
- Unterschrift mit dem Finger direkt im Browser.
- Daraus erzeugt die App automatisch ein PDF und legt es als VE an der passenden Charge ab.
- Die Felder richten sich nach der aktuellen VE-Vorlage (die PDFs liegen in diesem Ordner).
- Plan B, falls die Fingerunterschrift nicht anerkannt wird: Der Kunde lädt über denselben Link das vorausgefüllte PDF herunter, unterschreibt von Hand und lädt Scan oder Foto wieder hoch.
- Der bisherige Weg per E-Mail bleibt als Notlösung. Diese PDFs lädt das Büro von Hand hoch.

## 2. Wie die VE zum Kunden kommt
- Das Büro schickt pro VE einen persönlichen Link per Mail oder WhatsApp. Der Kunde braucht kein Login.
- Das Formular kann leer sein oder vom Büro vorausgefüllt (Kunde, Baustelle, Material). Der Kunde prüft, ergänzt und unterschreibt.
- Vorlagen für Stammkunden: Über den persönlichen Link sind die Daten der letzten VE schon eingetragen, der Kunde ändert nur, was neu ist.
- Allgemeiner VE-Link, z. B. auf kwr-alex.de bei den Downloads. Hier wird bewusst nichts vorausgefüllt, damit niemand fremde Firmendaten sieht.

## 3. VE-Eingang und Zuordnung
- Alle neuen VEs landen in einem VE-Eingang.
- Von dort ordnet das Büro die VE einer bestehenden Charge zu oder legt mit einem Klick eine neue Charge an. Kunde, Baustelle und Material werden übernommen.
- Hintergrund: Manchmal ist die VE vor der Charge da.

## 4. Prüfung durch das Büro
- Startseite für die Kollegin mit allem, was auf sie wartet: neue VEs, Rückfragen, fehlende Analysen, überfällige VEs.
- Prüfstatus je VE: eingegangen → geprüft oder zurück an den Kunden, mit Bemerkung, was fehlt. Der Kunde korrigiert über denselben Link.
- Die App merkt sich, wer wann geprüft hat.
- Für die Freigabe der Charge zählt nur eine geprüfte VE.
- Vorprüfung durch die App:
  - Ist die Menge in der VE im Vergleich zur Charge plausibel?
  - Liegt der geplante Abfuhrtermin im Zeitraum der VE?

  Bei Abweichungen kommt ein Hinweis, entschieden wird von Hand.

## 5. Prüfung schon beim Ausfüllen
- Pflichtfelder und Plausibilitätsprüfung im Formular, damit unvollständige VEs gar nicht erst eingehen.
- Der Kunde kann die Analyse gleich mit hochladen.
- Fragen zu Herkunft und Baujahr (vor/nach Oktober 1993, wegen Asbest).

## 6. Laufzeit und Menge
- Die App warnt, wenn eine VE bald abläuft oder die angemeldete Menge fast erreicht ist.
- Die angelieferten Mengen stehen in der Warenwirtschaft. Am Anfang werden sie von Hand nachgetragen, später ggf. über eine Schnittstelle.

## 7. Erinnerungen
- Die App zeigt an, welche angeforderten VEs überfällig sind.
- Die Erinnerung an den Kunden geht nicht automatisch raus. Die Kollegin stößt sie mit einem Klick an.

## 8. Kontrolle an der Waage
- Kein Freigabe-Code und kein QR-Code.
- Das Personal an der Waage prüft bei der ersten Anlieferung in der App, ob eine geprüfte VE vorliegt. Es sucht nach #Kunde oder #Baustelle, der Zugang ist z. B. „Nur lesen“.

## 9. Analyse-Prüfung für Grube Linden
- Für Linden ist eine Deklaration bzw. Analyse zwingend, Mike prüft sie selbst.
- Stufe 1: Feld „Analytik geprüft“ an der Charge mit Mikes Bewertung (z. B. aus dem Claude-Chat übernommen), Haken, Name und Datum.
- Stufe 2 (später): Vorprüfung direkt aus der App über die Claude-API. Die App zeigt Parameter, Messwert, Grenzwert und Empfehlung als Tabelle, Mike bestätigt oder lehnt ab.
- Die Entscheidung bleibt immer bei Mike und muss gut nachvollziehbar sein.
- Grobe Kostenschätzung Stufe 2: wenige Cent pro Analyse (genaue Werte erst im Test).

## 10. Export für Behörden
- Alle VEs pro Grube und Jahr auf Knopfdruck, z. B. für Anfragen des Landratsamts.

## Offene Punkte
- Akzeptiert das Landratsamt die Unterschrift mit dem Finger? (klärt Mike)
- Welche Felder genau aus dem Verfüll-Leitfaden bzw. der VE-Vorlage übernommen werden.
- Ob und wann die API-Vorprüfung (Abschnitt 9, Stufe 2) kommt. Dafür braucht es einen eigenen API-Zugang und eine Datenschutz-Klärung. *(Der eingefügte Text brach hier ab.)*
