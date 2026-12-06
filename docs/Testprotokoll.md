# Testprotokoll FindMyGear

Datum: 04.12.2026 · Getestet von: Projektgruppe (automatisiert mit `tools/test_crud.py` und manuell im Browser)

## 1. Datenbank und Import

| Nr. | Testfall | Erwartet | Ergebnis | Status |
|---|---|---|---|---|
| D1 | `schema.sql` auf leerer Datenbank ausführen | 10 Tabellen, keine Fehler | 10 Tabellen angelegt (lokal MariaDB 10.11, Server MariaDB 10.6) | OK |
| D2 | `data.sql` importieren | alle Datensätze ohne FK-Fehler | 21 Marken, 105 Produkte, 35/50/20 Subtypen, 369 Kombinationen, 5 Kunden, 6 Bestellungen, 15 Positionen, 8 Inventar | OK |
| D3 | Vergleich mit Excel: Anzahl Produkte | 35 + 50 + 20 = 105 | 105 | OK |
| D4 | Vergleich mit Excel: Summe aller Preise | CHF 148'991 | CHF 148'991.00 | OK |
| D5 | Jedes Produkt hat genau einen Subtyp | 0 Produkte ohne Subtyp | 0 | OK |
| D6 | Umlaute/Sonderzeichen (Røde, Schürch, K&F, 1/4"-Zoll) | korrekt gespeichert und angezeigt | korrekt | OK |
| D7 | Server = lokal (CRC32-Prüfsummen über alle Tabellen) | identisch | identisch | OK |

## 2. Funktionen und Sicherheit (automatisiert)

| Nr. | Testfall | Status | Bemerkung |
|---|---|---|---|
| 1 | Produkt erfassen (INSERT produkte + kameras) | OK | ProduktNr 106 |
| 2 | Validierung: leere/ungültige Eingaben | OK |  |
| 3 | Produkt bearbeiten (UPDATE produkte + kameras) | OK |  |
| 4 | Kompatibilität hinzufügen (INSERT kamera_objektiv) | OK |  |
| 5 | Doppelte Kombination wird abgefangen | OK |  |
| 6 | Produkt löschen (DELETE + CASCADE Subtyp/Kombination) | OK |  |
| 7 | Bestelltes Produkt: Löschen verhindert, stattdessen ausgelistet | OK |  |
| 8 | CSRF: Löschen ohne Token wird abgelehnt | OK | HTTP 400 |
| 9 | XSS: Script-Tag wird escaped ausgegeben | OK |  |
| 10 | SQL-Injection in Suche wirkungslos | OK |  |
| 11 | Tabellenname nur aus Whitelist | OK |  |
| 12 | Filter Kategorie+Marke und Sortierung | OK | 11 Preise aufsteigend |
| 13 | Nicht existierendes Produkt -> 404 | OK |  |
| 14 | Kunde erfassen (INSERT, Passwort gehasht) | OK |  |
| 15 | Validierung Kunde: doppelte E-Mail, PLZ, Passwortlänge | OK |  |
| 16 | Kunde bearbeiten (UPDATE, Passwort unverändert) | OK |  |
| 17 | Inventar hinzufügen (INSERT) | OK |  |
| 18 | Empfehlungen aus Inventar (Canon EOS R6 Mark II -> RF-Objektive) | OK |  |
| 19 | Validierung: Kaufdatum in der Zukunft abgelehnt | OK |  |
| 20 | Kunde löschen (DELETE + CASCADE Inventar) | OK |  |
| 21 | Kunde mit Bestellungen: Löschen verhindert (FK RESTRICT) | OK |  |
| 22 | Bestelldetail mit Total (JOIN) | OK | Total 4736.00 = SUM aus DB |
| 23 | Bestellstatus ändern (UPDATE) | OK |  |
| 24 | Ungültiger Status abgelehnt (Whitelist) | OK |  |
| 25 | Kompatibilität entfernen (DELETE kamera_objektiv) | OK |  |

## 3. HTML, Darstellung, Fehlerfälle

| Nr. | Testfall | Erwartet | Ergebnis | Status |
|---|---|---|---|---|
| H1 | W3C-Validator (Nu HTML Checker) über 16 Seiten | 0 Fehler | 0 Fehler (nach Korrektur von 3 `select`-Platzhaltern) | OK |
| H2 | Desktop 1280 px | sauberes Layout, Navigation sichtbar | OK | OK |
| H3 | Smartphone 375 px | Menü-Button, Tabellen horizontal scrollbar, Formulare einspaltig | OK | OK |
| H4 | JavaScript-Konsole | keine Fehler | keine Fehler | OK |
| H5 | Seite ohne JavaScript | Formulare funktionieren weiter (noscript-Buttons) | OK | OK |
| H6 | `produkt.php?id=abc` / `id=999` | Meldung «nicht gefunden», HTTP 404 | OK | OK |
| H7 | Fehlende `config.local.php` | verständliche Meldung statt PHP-Fehler | OK | OK |

## 4. Deployment und Live-Test auf dem Server

| Nr. | Testfall | Erwartet | Ergebnis | Status |
|---|---|---|---|---|
| S1 | Plesk-Git zieht `Fabianzep/M290-Match-my-gear` und stellt nach `/M290` bereit | alle Dateien in `/M290` | alle Dateien vorhanden | OK |
| S2 | PHP läuft, `index.php` wird statt `index.html` geladen | PHP-Ausgabe | OK | OK |
| S3 | Gesperrte Pfade: `config.local.php`, `config.sample.php`, `sql/*`, `inc/*`, `daten/*`, `tools/*`, `README.md`, `.gitignore`, Verzeichnisliste `img/` | 403 oder 404 | alle 403/404 | OK |
| S4 | Öffentliche Dateien: `assets/style.css`, `img/produkte/1.svg` | 200 | 200 | OK |
| S5 | Startseite mit Datenbank-Verbindung | Kennzahlen 105 Produkte | offen: Passwort in `config.local.php` noch eintragen | offen |
| S6 | Stichprobe live: Produkt erfassen, bearbeiten, löschen; Kompatibilitäts-Check; Bestellstatus | funktioniert wie lokal | offen (nach S5) | offen |
