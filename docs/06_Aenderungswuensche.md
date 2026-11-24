# Änderungswünsche nach dem Livegang

Mike sammelt hier beim Testen, was geändert werden soll. Umgesetzt wird erst **auf Anweisung, alles zusammen**: Danach folgt ein gemeinsames Update für den Server (Paket bauen → hochladen → `php artisan stoffstrom:aktualisieren`, das vorher selbst ein Backup macht).

Legende: ⏳ offen · 🔧 in Arbeit · ✅ erledigt

| Nr. | Wunsch | Notiz | Stand |
|---|---|---|---|
| 1 | **App-Symbol am iPhone schöner:** nur den Bagger aus dem Logo verwenden, nicht das ganze Logo | Vorlage: `assets/bagger.png` (Strichzeichnung von Mike). Linien in **Firmenblau** auf **weißem Grund**, Bagger groß und mittig; gilt für iPhone-Symbol und Android-Symbole (192/512) | ✅ eigene Android-Variante mit Rand („maskable“), Browser-Tab-Symbol; am iPhone altes Symbol löschen und neu hinzufügen |
| 2 | **Responsive Design:** alles soll am Handy, iPad und Desktop-Browser gut nutzbar sein | Handy/iPad hochkant: Menü-Knopf (☰) statt Wisch-Menü, Kopfzeile einzeilig · alle Tabellen am Handy als Karten · Chargen am iPad als Karten in 2 Spalten · Stammdaten am Handy 2-spaltig. Automatisch geprüft bei 360/375/768/820/1024/1180/1366 px: nirgends seitliches Scrollen | ✅ |
| 3 | **Neue Baustelle: Kunde per Suchfeld** statt langer Auswahlliste | Suchfeld (Name oder #Nummer) mit Trefferliste zum Antippen; auch an anderen Stellen mit langen Listen prüfen (Baustelle in der Charge, AVV haben schon einen einfachen Filter → einheitlich machen) | ⏳ |
| 4 | **Sammelhaufwerke: Nummer optional von Hand vergeben, immer mit „S-HW-“ davor** | Feld „Nummer“ beim Anlegen/Bearbeiten: leer lassen = automatisch (JJJJ-NN), sonst eigene Nummer; muss eindeutig sein. „S-HW-“ wird überall automatisch vorangestellt (Liste, Charge, Lagerort, PDF/Excel), auch bei den bestehenden → z. B. S-HW-2026-01. Offen: Format der Hand-Nummer frei oder fest? | ⏳ |
