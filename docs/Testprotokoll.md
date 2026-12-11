# Testprotokoll FindMyGear

Datum: 04.12.2026, Überarbeitung Produktverwaltung: 11.12.2026 · Getestet von: Projektgruppe (automatisiert mit `tools/test_crud.py` und manuell im Browser)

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

## 2. Funktionen und Sicherheit (automatisiert, 11.12.2026)

| Nr. | Testfall | Status | Bemerkung |
|---|---|---|---|
| 1 | Liste zeigt alle Produkte (SELECT mit JOIN) | OK | 105 Produkte |
| 2 | Suche nach Marke (LIKE) | OK | «sony»: 25 Treffer |
| 3 | Produkt erfassen (INSERT produkte + kameras) | OK | ProduktNr 106 |
| 4 | Neues Produkt bleibt nach Neuladen in der Liste | OK |  |
| 5 | Validierung: leere/ungültige Eingaben | OK |  |
| 6 | Produkt bearbeiten (UPDATE produkte + kameras) | OK |  |
| 7 | Formular lädt gespeicherte Werte | OK |  |
| 8 | Produkt löschen (DELETE + CASCADE Subtyp) | OK |  |
| 9 | Bestelltes Produkt: Löschen verhindert, stattdessen ausgelistet | OK |  |
| 10 | CSRF: Löschen ohne Token wird abgelehnt | OK | HTTP 400 |
| 11 | XSS: Script-Tag wird escaped ausgegeben | OK |  |
| 12 | SQL-Injection in Suche wirkungslos | OK |  |
| 13 | Nicht existierendes Produkt -> zurück zur Liste | OK |  |
| 14 | Entfernte Shop-Seiten existieren nicht mehr | OK | HTTP 404 |

## 3. HTML, Darstellung, Fehlerfälle

| Nr. | Testfall | Erwartet | Ergebnis | Status |
|---|---|---|---|---|
| H1 | W3C-Validator (Nu HTML Checker) | 0 Fehler | erneut prüfen nach Überarbeitung | offen |
| H2 | Desktop 1280 px | sauberes Layout, Navigation sichtbar | OK | OK |
| H3 | Smartphone 375 px | Tabelle horizontal scrollbar, Formular einspaltig | OK | OK |
| H4 | JavaScript-Konsole | keine Fehler | keine Fehler | OK |
| H5 | Seite ohne JavaScript | Formulare funktionieren weiter (nur Bestätigungsdialog fehlt) | OK | OK |
| H6 | `produkt_bearbeiten.php?id=999` | Meldung «nicht gefunden», zurück zur Liste | OK | OK |
| H7 | Fehlende `config.local.php` | verständliche Meldung statt PHP-Fehler | OK | OK |

## 4. Deployment und Live-Test auf dem Server

| Nr. | Testfall | Erwartet | Ergebnis | Status |
|---|---|---|---|---|
| S1 | Plesk-Git zieht `Fabianzep/M290-Match-my-gear` und stellt nach `/M290` bereit | alle Dateien in `/M290` | alle Dateien vorhanden | OK |
| S2 | PHP läuft, `index.php` wird statt `index.html` geladen | PHP-Ausgabe | OK | OK |
| S3 | Gesperrte Pfade: `config.local.php`, `config.sample.php`, `sql/*`, `inc/*`, `daten/*`, `tools/*`, `README.md`, `.gitignore`, Verzeichnisliste `img/` | 403 oder 404 | alle 403/404 | OK |
| S4 | Öffentliche Dateien: `assets/style.css`, `img/produkte/1.svg` | 200 | 200 | OK |
| S5 | Startseite mit Datenbank-Verbindung | Liste mit 105 Produkten | Verbindung OK (11.12.2026, nach Korrektur doppeltes `<?php` in `config.local.php`) | OK |
| S6 | Stichprobe live: Produkt erfassen, bearbeiten, löschen | funktioniert wie lokal | offen (nach Deployment der Überarbeitung) | offen |
