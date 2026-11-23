# Entwurf der Bildschirme

Diese Dateien sind der **abgestimmte visuelle Entwurf** (Stand 20.11.2026). Sie zeigen Aufbau, Begriffe, Farben und Beispieldaten. Es sind **keine** fertigen Seiten zum Übernehmen.

**Wichtig für Claude Code:** Die Dateien sind im Format eines Design-Werkzeugs gespeichert (`<x-dc>`, `<sc-for>`, `{{…}}`, `support.js`). Im Browser zeigen sie sich deshalb nicht korrekt an. Lies sie als **Quelltext-Vorlage** für Layout, Texte, Farben und Abstände und baue die Oberfläche mit den Mitteln der App (Blade-Templates) neu.

| Datei | Bildschirm | Rolle |
|---|---|---|
| `1_Startseite.html` | Übersicht offene Chargen: Kennzahlen, Hinweisleiste, Suche, Statusfilter, Tabelle mit #Kunde/#Baustelle | Büro |
| `2_Charge_Detail.html` | Charge im Detail: Statusleiste, VE-Warnung, Stammdaten, Ziel, Lagerorte, Dokumente, Verlauf | Büro |
| `3_Steckbrief_A4.html` | Steckbrief zum Ausdrucken für die Fahrer (A4) | Büro → Fahrer |
| `4_Handy_Buero.html` | Charge am Handy unterwegs | Büro |
| `5_Sammelhaufwerke.html` | Sammelhaufwerke Grube Linden: Karten + Ablauf Freigabe/Ablehnung | Büro |
| `6_Fahrer_Containerliste.html` | Containerübersicht | Fahrer |
| `7_Fahrer_Container_Detail.html` | Container: Belegung, Standort, Notiz, „Entleert – freigeben“ | Fahrer |
| `8_Fahrer_Neue_Belegung.html` | Neue Belegung mit Foto, Charge wählen oder „Charge unbekannt“ | Fahrer |

Alle Namen, Nummern, Telefonnummern und Dateinamen darin sind **erfunden**. Daraus darfst du Demodaten ableiten.

Farben: Blau `#0075AE`, Dunkelblau `#00496D`, Hintergrund `#F3F6F9`, Text `#1B2733`. Logo: `../../assets/logo-kieswerk.png`.
