# Verwendete SQL-Abfragen

Alle Abfragen laufen über PDO mit Prepared Statements (`:platzhalter`). Hier die wichtigsten,
mit Datei und Zweck.

## 1. Produktliste mit Kategorie (JOIN + LEFT JOIN) – `produkte.php`

```sql
SELECT p.ProduktNr, p.Name, p.Preis, p.Lagerbestand, m.Name AS Marke,
       CASE WHEN k.ProduktNr IS NOT NULL THEN 'Kamera'
            WHEN o.ProduktNr IS NOT NULL THEN 'Objektiv'
            ELSE 'Zubehör' END AS Kategorie,
       z.Art
  FROM produkte AS p
  JOIN marken         AS m ON m.MarkenNr  = p.MarkenNr
  LEFT JOIN kameras   AS k ON k.ProduktNr = p.ProduktNr
  LEFT JOIN objektive AS o ON o.ProduktNr = p.ProduktNr
  LEFT JOIN zubehoer  AS z ON z.ProduktNr = p.ProduktNr
 WHERE p.imSortiment = TRUE
   AND (p.Name LIKE :q1 OR m.Name LIKE :q2 OR p.Beschreibung LIKE :q3)
 ORDER BY p.Preis ASC;
```

- `JOIN marken`: jedes Produkt hat genau eine Marke → INNER JOIN.
- `LEFT JOIN` auf die drei Subtypen: nur einer davon passt, die anderen liefern NULL. Daraus bestimmt
  `CASE` die Kategorie.
- Suche mit `LIKE '%…%'`; die Sortierung kommt aus einer festen Liste (Whitelist) im PHP-Code.

## 2. Passende Objektive zu einer Kamera (n:m) – `kompatibilitaet.php`, `produkt.php`

```sql
SELECT p.ProduktNr, p.Name, p.Preis, m.Name AS Marke,
       o.Brennweite, o.Lichtstaerke, ko.Hinweis
  FROM kamera_objektiv AS ko
  JOIN objektive AS o ON o.ProduktNr = ko.ObjektivNr
  JOIN produkte  AS p ON p.ProduktNr = o.ProduktNr
  JOIN marken    AS m ON m.MarkenNr  = p.MarkenNr
 WHERE ko.KameraNr = :k
 ORDER BY p.Preis;
```

Die Zwischentabelle verbindet Kameras und Objektive; über drei JOINs kommen Name, Preis und Marke dazu.

## 3. Empfehlungen anhand des Inventars (Unterabfrage) – `kompatibilitaet.php`

```sql
SELECT DISTINCT p.ProduktNr, p.Name, p.Preis, m.Name AS Marke, kp.Name AS FuerKamera, ko.Hinweis
  FROM inventareintraege AS i
  JOIN kamera_objektiv AS ko ON ko.KameraNr = i.ProduktNr
  JOIN objektive AS o  ON o.ProduktNr  = ko.ObjektivNr
  JOIN produkte  AS p  ON p.ProduktNr  = o.ProduktNr
  JOIN marken    AS m  ON m.MarkenNr   = p.MarkenNr
  JOIN produkte  AS kp ON kp.ProduktNr = i.ProduktNr
 WHERE i.KundenNr = :kunde1
   AND p.imSortiment = TRUE
   AND p.ProduktNr NOT IN (SELECT ProduktNr FROM inventareintraege WHERE KundenNr = :kunde2);
```

Die Kunden-Kameras kommen aus dem Inventar; Objektive, die der Kunde schon besitzt, werden mit
`NOT IN (Unterabfrage)` ausgeschlossen. `produkte` wird zweimal gejoint (Alias `p` und `kp`).

## 4. Bestellungen mit Total (Aggregation) – `bestellungen.php`

```sql
SELECT b.BestellNr, b.Bestelldatum, b.Status, ku.Vorname, ku.Nachname,
       SUM(bp.Menge * bp.Stueckpreis) AS Total, SUM(bp.Menge) AS Artikel
  FROM bestellungen AS b
  JOIN kunden                 AS ku ON ku.KundenNr  = b.KundenNr
  LEFT JOIN bestellpositionen AS bp ON bp.BestellNr = b.BestellNr
 GROUP BY b.BestellNr, b.Bestelldatum, b.Status, ku.Vorname, ku.Nachname
 ORDER BY b.Bestelldatum DESC;
```

## 5. Kunden mit Anzahl Bestellungen und Inventar – `kunden.php`

```sql
SELECT ku.KundenNr, ku.Vorname, ku.Nachname,
       COUNT(DISTINCT b.BestellNr)  AS Bestellungen,
       COUNT(DISTINCT i.InventarNr) AS Inventar
  FROM kunden AS ku
  LEFT JOIN bestellungen      AS b ON b.KundenNr = ku.KundenNr
  LEFT JOIN inventareintraege AS i ON i.KundenNr = ku.KundenNr
 GROUP BY ku.KundenNr, ku.Vorname, ku.Nachname
 ORDER BY ku.Nachname;
```

`LEFT JOIN`, damit auch Kunden ohne Bestellung erscheinen; `DISTINCT` verhindert Doppelzählung durch
die zwei Joins.

## 6. Datenmanipulation

| Aktion | SQL | Datei |
|---|---|---|
| Produkt erfassen | `INSERT INTO produkte (…) VALUES (…)` + `INSERT INTO kameras/objektive/zubehoer` in **einer Transaktion** | `produkt_bearbeiten.php` |
| Produkt ändern | `UPDATE produkte SET … WHERE ProduktNr = :id` + `UPDATE` im Subtyp | `produkt_bearbeiten.php` |
| Produkt löschen | `DELETE FROM produkte WHERE ProduktNr = :id` (Subtyp per CASCADE). Bei Fehler 1451 (FK): `UPDATE produkte SET imSortiment = FALSE` | `produkt_loeschen.php` |
| Kunde erfassen/ändern/löschen | `INSERT` / `UPDATE` / `DELETE FROM kunden` | `kunde_*.php` |
| Kombination | `INSERT INTO kamera_objektiv` / `DELETE … WHERE KameraNr = :k AND ObjektivNr = :o` | `kompatibilitaet.php` |
| Bestellstatus | `UPDATE bestellungen SET Status = :s WHERE BestellNr = :id` | `bestellungen.php` |
| Inventar | `INSERT INTO inventareintraege` / `DELETE` | `inventar.php` |

## 7. SQL-Optimierung (Schritt 4 des Datenbankentwurfs)

- **Indizes** auf allen Fremdschlüsseln (`idx_produkte_marke`, `idx_ko_objektiv`, …) beschleunigen JOINs.
- Index auf `produkte.Name` für Sortierung und Suche, auf `zubehoer.Art` für den Filter.
- **Zusammengesetzte Primärschlüssel** in den Zwischentabellen verhindern doppelte Kombinationen.
- `DECIMAL` statt `FLOAT` für Geldbeträge, `VARCHAR` mit sinnvollen Längen statt `TEXT`.
- `CHECK`-Constraints und `ON DELETE`-Regeln sichern die Datenqualität direkt in der Datenbank.
- Kategorie wird nicht als Text gespeichert, sondern über die Subtyp-Tabellen bestimmt → keine
  widersprüchlichen Angaben möglich.
