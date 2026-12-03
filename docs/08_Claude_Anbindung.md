# Plan: Claude mit Stoffstrom verbinden

Stand 03.12.2026 · **Nur ein Plan, noch nichts gebaut oder installiert.**

## Ziel
Mike schreibt oder diktiert in der Claude-App. Claude liest Chargen und trägt Notizen in Stoffstrom ein.

## Was Claude darf
| Funktion | Art |
|---|---|
| Chargen suchen (Kunde, Baustelle, Nummer, Status) | lesen |
| Eine Charge mit Verlauf ansehen | lesen |
| Offene Chargen und fällige Wiedervorlagen ansehen | lesen |
| Notiz eintragen | schreiben |
| Telefonnotiz eintragen (Datum, Gesprächspartner, Thema, Inhalt) | schreiben |
| Wiedervorlage setzen oder entfernen | schreiben |

**Nicht möglich:** löschen, Status, Mengen, Einstufung und AVV ändern, Dateien lesen, Verfülltagebuch, Benutzer.
Status und Mengen können später dazukommen.

## Sicherheit
- Jeder Benutzer legt unter „Mein Zugang“ einen eigenen Schlüssel an. Er wird einmal angezeigt, nur verschlüsselt (als Hash) gespeichert, läuft nach 6 Monaten ab und lässt sich jederzeit sperren.
- Claude hat höchstens die Rechte dieses Benutzers. Fahrer bekommen keinen Schlüssel, „Nur lesen“ darf nichts schreiben.
- Der Bereich „Stoffstrom“ muss freigeschaltet, der Benutzer aktiv sein.
- Jeder Eintrag wird im Verlauf mit „über Claude“ gekennzeichnet.
- Die Zahl der Anfragen pro Minute ist begrenzt.
- Schreibende Funktionen sind so gekennzeichnet, dass Claude nachfragen kann. Das Nachfragen steuert die Claude-App: „Immer erlauben“ schaltet es ab. Die App kann es nicht erzwingen.
- Im Research-Modus fragt Claude nicht nach. Dort die schreibenden Funktionen ausschalten.

## Technik
- Paket `laravel/mcp` (geprüft: Version 1.3.0, passt laut Packagist zu Laravel 13), Adresse `/mcp`.
- Anmeldung mit Schlüssel im Kopf der Anfrage (Request headers). Das geht laut Claude-Doku in Free bis Enterprise.
- Die Alternative OAuth (Anmelden mit Benutzername) braucht zusätzlich Laravel Passport und deutlich mehr Aufwand. Nötig, wenn in einem Team jeder mit eigenem Namen schreiben soll: Ein Schlüssel gilt dort für alle.

## Schritte
1. Paket installieren (nach Mikes Ja), Schlüssel und „Mein Zugang“, Tests
2. Lesen, Tests
3. Notizen und Wiedervorlage, Tests
4. Hochladen (nach Mikes Ja), Connector in Claude eintragen, mit einer Test-Charge prüfen

## Offen
- Tarif: Pro oder Max (Mike, 03.12.2026), also Schlüssel statt OAuth; Mike trägt den Connector selbst ein.
- **Wichtig, Stand 03.12.2026:** Anthropic-Bedingungen für Pro/Max (Verbraucher, EWR, Abschnitt 11) schließen geschäftliche Nutzung aus. Einen Auftragsverarbeitungsvertrag gibt es laut Anthropic nur mit den Geschäftsbedingungen (Team/Enterprise/API). Inhalte aus Connectoren werden laut Datenschutzseite nicht fürs Training genutzt, außer man kopiert sie in den Chat; für Chats gibt es einen Schalter. Vor dem Bauen mit der Firma klären. Quellen: anthropic.com/legal/consumer-terms, privacy.claude.com (Artikel 10023580, 7996862)
- Noch nicht geprüft: ob all-inkl den Schlüssel (Authorization-Kopf) durchlässt; ob man Connectoren direkt am Handy hinzufügen kann (Benutzen geht dort laut Doku).

## Quellen
support.claude.com (Artikel 11175166) · claude.com/docs/connectors/building/authentication und review-criteria · laravel.com/docs/13.x/mcp · packagist.org
