# Datenbank FindMyGear – Tabellen und Beziehungen

Grundlage ist das finale ER-Diagramm in Chen-Notation (Miro, Frame 5) und das daraus abgeleitete
Tabellenmodell (Frame 6). Die Datenbank hat **10 Tabellen**, InnoDB, Zeichensatz `utf8mb4`.

## Übersicht

| Tabelle | Art | Primärschlüssel | Fremdschlüssel | Datensätze |
|---|---|---|---|---|
| `marken` | Entität | MarkenNr | – | 21 |
| `produkte` | Entität (Supertyp) | ProduktNr | MarkenNr → marken | 105 |
| `kameras` | Subtyp (1:1) | ProduktNr | ProduktNr → produkte | 35 |
| `objektive` | Subtyp (1:1) | ProduktNr | ProduktNr → produkte | 50 |
| `zubehoer` | Subtyp (1:1) | ProduktNr | ProduktNr → produkte | 20 |
| `kamera_objektiv` | Zwischentabelle (n:m) | KameraNr + ObjektivNr | → kameras, → objektive | 369 |
| `kunden` | Entität | KundenNr | – | 5 |
| `bestellungen` | Entität | BestellNr | KundenNr → kunden | 6 |
| `bestellpositionen` | Zwischentabelle (n:m) | BestellNr + ProduktNr | → bestellungen, → produkte | 15 |
| `inventareintraege` | Entität | InventarNr | → kunden, → produkte, → bestellungen (NULL erlaubt) | 8 |

## Beziehungen (Kardinalitäten)

| Beziehung | Kardinalität | Umsetzung |
|---|---|---|
| Marke *stellt her* Produkt | 1 : n | FK `produkte.MarkenNr` |
| Produkt *ist ein* Kamera / Objektiv / Zubehör | 1 : 1 (Spezialisierung) | PK der Subtyp-Tabelle ist zugleich FK |
| Kamera *passt zu* Objektiv | n : m | Zwischentabelle `kamera_objektiv` mit Attribut `Hinweis` |
| Kunde *tätigt* Bestellung | 1 : n | FK `bestellungen.KundenNr` |
| Bestellung *enthält* Produkt | n : m | Zwischentabelle `bestellpositionen` mit `Menge`, `Stueckpreis` |
| Kunde *besitzt* Produkt (Inventar) | 1 : n / n : 1 | `inventareintraege` mit FK auf kunden und produkte |
| Inventareintrag *stammt aus* Bestellung | 0..1 : n | FK `BestellNr`, NULL = extern gekauft |

## Datentypen und Regeln

- IDs: `INT` mit `AUTO_INCREMENT` (Subtypen ohne, da sie die ProduktNr übernehmen)
- Preise: `DECIMAL(10,2)` (keine Rundungsfehler wie bei FLOAT)
- `imSortiment`: `BOOLEAN`, Standard TRUE
- `NOT NULL` für alle Pflichtfelder, `UNIQUE` auf `marken.Name` und `kunden.Email`
- `CHECK`: Preis ≥ 0, Lagerbestand ≥ 0, Menge > 0
- Indizes auf allen Fremdschlüsseln sowie auf `produkte.Name` und `zubehoer.Art` (Suche/Filter)

## Referenzielle Integrität (ON DELETE)

| Fremdschlüssel | Verhalten | Begründung |
|---|---|---|
| Subtypen → produkte | CASCADE | Subtyp gehört untrennbar zum Produkt |
| kamera_objektiv → kameras/objektive | CASCADE | Kombination ohne Produkt sinnlos |
| produkte → marken | RESTRICT | Marke mit Produkten darf nicht verschwinden |
| bestellpositionen → produkte | RESTRICT | Bestellhistorie bleibt erhalten → Produkt wird stattdessen ausgelistet (`imSortiment = FALSE`) |
| bestellpositionen → bestellungen | CASCADE | Positionen gehören zur Bestellung |
| bestellungen → kunden | RESTRICT | Kunden mit Bestellungen nicht löschbar |
| inventareintraege → kunden | CASCADE | Inventar gehört zum Kunden |
| inventareintraege → bestellungen | SET NULL | Eintrag bleibt, gilt dann als extern |

## Bewusste Redundanzen

- `bestellungen.Lieferstrasse/LieferPLZ/Lieferort`: Adresse **zum Bestellzeitpunkt**, kann von der
  Kundenadresse abweichen oder sich später ändern.
- `bestellpositionen.Stueckpreis`: Preis **zum Bestellzeitpunkt**; spätere Preisänderungen dürfen alte
  Bestellungen nicht verändern.
