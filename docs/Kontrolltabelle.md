# Kontrolltabelle – Anforderungen und Bewertungskriterien (LBV M290)

Stand: 04.12.2026. Grundlage: «Aufgabenstellung 1.pdf» (Kapitel 1.1, 1.2, 2).

| Anforderung / Kriterium | Erwartetes Ergebnis | Tatsächliche Umsetzung | Nachweis / Speicherort | Test | Status | Offene Punkte |
|---|---|---|---|---|---|---|
| Konzept: Projektname | Name des Shops | «FindMyGear» | Dokumentation Kap. 1 | – | erfüllt | – |
| Konzept: Logo | eigenes Logo | SVG-Logo (Lupe/Linse) | `img/logo.svg`, Dokumentation Kap. 1 | sichtbar auf jeder Seite | erfüllt | Falls die Gruppe schon ein Logo hat: austauschen |
| Konzept: Idee und Originalität | nachvollziehbare, originelle Idee | Kompatibilitäts-Check Kamera ↔ Objektiv inkl. Kunden-Inventar | Dokumentation Kap. 1, `kompatibilitaet.php` | Test 18 | erfüllt | – |
| Doku: SQL-Queries beschrieben | verwendete Abfragen erklärt | 5 Abfragen + Manipulation + Optimierung | `docs/SQL-Abfragen.md`, Dokumentation Kap. 5 | – | erfüllt | – |
| Doku: Abweichungen vom Konzept | begründet | Supertyp produkte, Inventar, Anschluss als n:m, Platzhalterbilder | Dokumentation Kap. 6 | – | erfüllt | – |
| Doku: max. 5 Seiten | Qualität statt Quantität | 6 kurze Kapitel | Claude-Doc «Projektarbeit M290 – FindMyGear» → als PDF exportieren | Seitenzahl nach PDF-Export prüfen | teilweise erfüllt | PDF-Export und Seitenzahl prüfen |
| DB-Entwurf (1) Anforderungsspezifikation erweitert | Regeln/Beziehungen beschrieben | 5 fachliche Regeln | Dokumentation Kap. 2 | – | erfüllt | – |
| DB-Entwurf (2) ER-Diagramm Chen | Chen-Notation | finale Version im Miro (Frame 5) | Miro-Board «FindMyGear – ER-Diagramm» | Schema = Frame 6 (10 Tabellen) | erfüllt | Als Bild in die Abgabe legen (Miro-Export) |
| DB-Entwurf (3) Schema in Datenbank | Tabellen mit PK/FK | 10 Tabellen, PK, FK, UNIQUE, CHECK, Indizes | `sql/schema.sql`, phpMyAdmin DB `FindMyGear` | D1, D7 | erfüllt | – |
| DB-Entwurf (4) SQL optimieren | Optimierung begründet | Indizes, DECIMAL, Constraints, ON DELETE, Supertyp | `docs/SQL-Abfragen.md` Kap. 7, `docs/Datenbank.md` | – | erfüllt | – |
| Normalisierung | 0NF → 3NF nachvollziehbar | Excel mit 0NF, 1NF, 2NF, 3NF, 10 finalen Tabellen, Schlüsseln, Datenqualität, Kontrolle | `daten/Normalisierung_FindMyGear.xlsx` | Kontrollformeln Abweichung 0 | erfüllt | – |
| Daten: > 50 Produkte | mehr als 50 | 105 Produkte (35/50/20) | `sql/data.sql`, DB | D2–D4 | erfüllt | – |
| Daten: Bilder für Produkte | jedes Produkt mit Bild | 105 SVG-Bilder + Platzhalter | `img/produkte/` | sichtbar in Liste/Detail | erfüllt | Optional echte Fotos einsetzen |
| Test Cases | Testfälle erstellt und durchgeführt | 25 automatisierte + 7 DB- + 7 HTML-Tests | `docs/Testprotokoll.md`, `tools/test_crud.py` | alle OK | erfüllt | – |
| Web GUI: Tabellen anzeigen mit JOINs | JOINs vorhanden | JOIN/LEFT JOIN auf allen Seiten, Rohansicht aller Tabellen | `produkte.php`, `kompatibilitaet.php`, `bestellungen.php`, `tabellen.php` | Tests 12, 18, 22 | erfüllt | – |
| Web GUI: HTML, CSS, JS, PHP kombiniert | alle vier | PHP + HTML, `assets/style.css`, `assets/app.js` | Repository | H2–H5 | erfüllt | – |
| Web GUI: Manipulation GET/INSERT/UPDATE/DELETE | alle vier | GET-Filter, INSERT/UPDATE/DELETE für Produkte, Kunden, Inventar, Kombinationen, Status | `*_bearbeiten.php`, `*_loeschen.php` | Tests 1–8, 14–25 | erfüllt | – |
| Web GUI: korrekte HTML-Implementierung | valides HTML | 16 Seiten ohne Fehler im W3C-Validator | `docs/Testprotokoll.md` H1 | H1 | erfüllt | – |
| Abgabe: Webseite als Code | Quellcode | GitHub-Repo, ohne Zugangsdaten | github.com/Fabianzep/M290-Match-my-gear | – | erfüllt | ZIP `Projektarbeit_M290` in Teams hochladen |
| Abgabe: SQL-Dump | Export der aktuellen DB | `sql/FindMyGear_dump.sql` (identisch mit Server-DB) | Repository | Wiederherstellung getestet | erfüllt | – |
| Deployment | Website online | Plesk-Git → `/M290` | https://m290.yanick-koch.bbzwinf.ch | siehe Testprotokoll Kap. 4 | siehe Testprotokoll | – |
