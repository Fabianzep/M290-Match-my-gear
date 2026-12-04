# FindMyGear – Webshop für Foto- und Video-Equipment (M290)

Projektarbeit im Modul **M290 – Datenbanken abfragen und verändern** (BBZW Sursee).

FindMyGear verkauft Kameras, Objektive und Zubehör für Content Creator. Die Besonderheit ist der
**Kompatibilitäts-Check**: Man wählt eine Kamera (oder einen Kunden mit seinem Inventar) und sieht sofort,
welche Objektive an das Bajonett passen, ob nativ, nur im Crop-Modus oder mit Adapter.

- Live: https://m290.yanick-koch.bbzwinf.ch
- ER-Diagramm (Chen) und Tabellenmodell: Miro-Board «FindMyGear – ER-Diagramm», Frames 5 und 6 (finale Version)

## Inhalt des Repositorys

| Pfad | Inhalt |
|---|---|
| `index.php` | Startseite mit Konzept und Kennzahlen |
| `produkte.php`, `produkt.php` | Produktübersicht (Suche, Filter, Sortierung) und Detailseite |
| `produkt_bearbeiten.php`, `produkt_loeschen.php` | Produkt erfassen, bearbeiten, löschen (INSERT / UPDATE / DELETE) |
| `kompatibilitaet.php` | Kompatibilitäts-Check, Kombinationen hinzufügen/entfernen |
| `kunden.php`, `kunde_bearbeiten.php`, `kunde_loeschen.php` | Kundenverwaltung (CRUD) |
| `bestellungen.php` | Bestellungen mit Positionen und Total, Status ändern |
| `inventar.php` | Inventar der Kunden (hinzufügen, löschen) |
| `tabellen.php` | Rohansicht aller 10 Tabellen |
| `inc/` | Datenbankverbindung (PDO), Hilfsfunktionen, Layout |
| `assets/` | CSS und JavaScript |
| `img/` | Logo und Produktbilder (SVG-Platzhalter) |
| `sql/schema.sql` | Datenbankstruktur (10 Tabellen) |
| `sql/data.sql` | Daten (105 Produkte + Testdaten) |
| `sql/FindMyGear_dump.sql` | Export der aktuellen Datenbank (SQL-Dump) |
| `daten/Normalisierung_FindMyGear.xlsx` | Normalisierung 0NF → 3NF, finale Tabellen, Kontrolle |
| `daten/csv/` | CSV-Importdateien pro Tabelle (UTF-8, Semikolon) |
| `docs/` | Tabellen/Beziehungen, SQL-Abfragen, Testprotokoll, Kontrolltabelle |
| `config.sample.php` | Vorlage für die Zugangsdaten |

## Installation (lokal oder neuer Server)

1. **Datenbank anlegen** (z. B. in Plesk unter *Datenbanken*), Zeichensatz `utf8mb4`.
2. In **phpMyAdmin** die Datenbank wählen → *Importieren* → zuerst `sql/schema.sql`, dann `sql/data.sql`.
   (Alternativ beides in einem Schritt mit `sql/FindMyGear_dump.sql`.)
3. `config.sample.php` kopieren, als **`config.local.php`** speichern und die Zugangsdaten eintragen.
   Diese Datei ist in `.gitignore` und darf **nie** ins Repository.
4. Website im Browser öffnen. Voraussetzung: PHP 8.1 oder neuer mit `pdo_mysql`.

Lokal geht es auch ohne Webserver: `php -S localhost:8080` im Projektordner.

## Deployment über Plesk

1. Plesk → *Websites & Domains* → `M290.yanick-koch.bbzwinf.ch` → **Git**.
2. Repository `https://github.com/Fabianzep/M290-Match-my-gear.git`, Branch `main`,
   Bereitstellung automatisch nach `/M290` (Dokumentstamm der Subdomain).
3. Nach jedem Push auf GitHub: **Jetzt Pull ausführen**, danach **Jetzt bereitstellen** (falls nicht automatisch).
4. Einmalig im *Dateimanager* unter `/M290` die Datei `config.local.php` anlegen:

```php
<?php
return [
    'db_host' => 'localhost',
    'db_port' => 3306,
    'db_name' => 'FindMyGear',
    'db_user' => 'Admin_FindMyGear',
    'db_pass' => 'PASSWORT AUS PLESK',
    'debug'   => false,
];
```

Die `.htaccess` sperrt `inc/`, `sql/`, `daten/`, `docs/` und `config.local.php` für Besucher.

## Testdaten

- 5 Testkunden, Passwort aller Testkunden: `Test1234!` (in der Datenbank nur als Hash gespeichert)
- 6 Bestellungen mit 15 Positionen, 8 Inventareinträge (davon 5 extern gekauft, `BestellNr = NULL`)

## Sicherheit

- Alle Abfragen mit **Prepared Statements** (PDO), keine Benutzereingabe direkt im SQL
- Sortierung, Tabellennamen und Status nur über **Whitelists**
- Jede Ausgabe mit `htmlspecialchars()` → Schutz vor **XSS**
- Alle POST-Formulare mit **CSRF-Token**
- Passwörter mit `password_hash()`
- Zugangsdaten nur in `config.local.php` (nicht versioniert)

## Neu erzeugen der Daten

`tools/build_data.py` liest den Original-Katalog `Webshop_Produktkatalog_105_Artikel.xlsx` und erzeugt
Excel, CSV, `data.sql` und die Produktbilder neu:

```
python3 tools/build_data.py Webshop_Produktkatalog_105_Artikel.xlsx .
```
