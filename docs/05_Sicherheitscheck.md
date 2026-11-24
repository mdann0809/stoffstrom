# Sicherheits-Check vor dem Livegang – Stand 24.11.2026

Vorgabe: Arbeitsanweisung Kap. 8 („Sicherheits-Check der fertigen App: Rechteprüfung pro Rolle, Datei-Zugriff ohne Login, Uploads – Ergebnis Mike zeigen“).

Legende: ✅ geprüft (automatischer Test oder Code-Prüfung) · 🔧 wird auf dem Server eingestellt · 👤 nach dem Livegang einmal selbst prüfen

## 1. Anmeldung und Rechte

| Prüfung | Ergebnis |
|---|---|
| Alle 105 Adressen durchgesehen: ohne Anmeldung erreichbar sind nur **Login**, **/up** (meldet nur „läuft“) und **/cron/…** (nur mit 40-stelligem Geheimschlüssel, sonst „nicht gefunden“, max. 10 Aufrufe/Stunde) | ✅ |
| Jede **Änderung** verlangt Vollzugriff (bzw. bei Container-Aktionen das Fahrer-Recht) – geprüft auf dem Server, nicht nur in der Oberfläche | ✅ |
| **Nur lesen** sieht Büro-Daten, kann nichts ändern, auch nicht über direkt eingetippte Adressen | ✅ Tests |
| **Fahrer** sehen nur Container und von der Charge Nr., Material, AVV, gefährlich, Ziel, Kunde/Baustelle – keine Dokumente, Notizen, Büro-Seiten, keine Glocke | ✅ Tests |
| Deaktivierte Benutzer werden sofort abgemeldet | ✅ Test |
| Schutz vor Passwort-Raten: 5 Versuche pro Minute, dann Pause | ✅ Test |
| Passwörter nur verschlüsselt gespeichert (bcrypt), nie in Dateien oder im Code | ✅ |
| Automatische Abmeldung nach 120 Minuten ohne Klick | ✅ (SESSION_LIFETIME) |
| Schutz gegen untergeschobene Formulare (CSRF) auf allen Formularen | ✅ (Laravel-Standard) |

## 2. Dateien und Uploads

| Prüfung | Ergebnis |
|---|---|
| Dokumente, Fotos, Prüfberichte und Backups liegen **außerhalb** des öffentlichen Ordners (`storage/…`) und werden nur nach Anmeldung und Rechteprüfung ausgeliefert | ✅ Tests |
| Gespeichert unter zufälligem Namen (keine erratbaren Adressen), Originalname nur in der Datenbank | ✅ |
| Erlaubt: nur PDF, Bilder, E-Mails, Office; höchstens 20 MB pro Datei; Screenshots/Fotos nur als Bild | ✅ Tests |
| Im Browser angezeigt werden nur PDF/JPG/PNG, alles andere wird heruntergeladen; `nosniff` verhindert, dass der Browser Dateien „umdeutet“ | ✅ |
| Backup-Download nur für Vollzugriff und nur echte Backup-Dateien (keine anderen Dateien über diese Adresse) | ✅ Test |
| Öffentlicher Ordner enthält nur Styles, Skripte, Bilder, Schrift, Manifest | ✅ |

## 3. Server und Verbindung

| Prüfung | Ergebnis |
|---|---|
| Live **nur HTTPS**: http wird umgeleitet, Browser merkt sich „nur https“ (HSTS), Anmelde-Cookie nur über https | ✅ Test · 🔧 SSL im KAS |
| Schutz-Header: keine Einbettung in fremde Seiten, kein „Umdeuten“ von Dateien, keine Weitergabe der Adresse an fremde Seiten | ✅ Test |
| Fehlerdetails live **aus** (`APP_DEBUG=false`), eigene deutsche Fehlerseiten | ✅ · 🔧 `stoffstrom:live-einrichten` prüft das |
| Webordner zeigt auf `public/` – `.env`, Programm, Datenbank-Zugang nicht aus dem Internet abrufbar | 🔧 KAS (Teil A1) · 👤 Test `/.env` |
| Keine Suchmaschinen (robots.txt + noindex) | ✅ |
| Keine externen Dienste: Schrift selbst gehostet, keine Google-Aufrufe, PDF-Erzeugung ohne Internet | ✅ |
| Bibliotheken ohne bekannte Sicherheitslücken (`composer audit`) | ✅ 24.11.2026 |
| Keine Passwörter, Zugangsdaten oder echten Kundendaten im Code oder im Paket | ✅ Paket geprüft |

## 4. Datensicherung

| Prüfung | Ergebnis |
|---|---|
| Backup Ebene 1: nächtlich per Cronjob, 30 Tage, nicht öffentlich | ✅ · 🔧 Cronjob im KAS |
| Wiederherstellung getestet (auch vom fertigen Paket aus, Datenübernahme PC → Server) | ✅ |
| Backup Ebene 2: Archiv-Export (PDF, Dokumente, Excel) per Knopfdruck | ✅ Test |

## Offen / auf dem Server zu prüfen

- 👤 Nach dem Livegang die Tests aus `04_Livegang.md` Teil E (insbesondere `/.env` → „nicht gefunden“).
- 👤 Das erste nächtliche Backup kontrollieren.
- Hinweis: Lokal gibt es kein MySQL. Der Code verwendet nur Standard-Funktionen; die Einrichtung und Datenübernahme wurden mit dem fertigen Paket (SQLite) durchgespielt. Mit MySQL läuft es erst auf dem Server – `stoffstrom:live-einrichten` meldet Probleme sofort.
