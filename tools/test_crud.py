"""Automatisierte Funktionstests gegen die lokal laufende App (php -S 127.0.0.1:8080)."""
import re, subprocess, urllib.request, urllib.parse, http.cookiejar, sys

BASE = sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8080/"
cj = http.cookiejar.CookieJar()

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None
opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))
opener_nr = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj), NoRedirect)

def get(path):
    try:
        with opener.open(BASE + path) as r: return r.status, r.read().decode()
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode()

def post(path, data, follow=True):
    body = urllib.parse.urlencode(data).encode()
    try:
        with (opener if follow else opener_nr).open(BASE + path, body) as r: return r.status, r.read().decode()
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode()

def token():
    _, h = get("produkte.php")
    return re.search(r'name="csrf" value="([0-9a-f]+)"', h).group(1)

def sql(q):
    return subprocess.run(["sudo", "mariadb", "-N", "findmygear", "-e", q], capture_output=True, text=True).stdout.strip()

results = []
def check(nr, name, ok, detail=""):
    results.append((nr, name, "OK" if ok else "FEHLER", detail))
    print(f"{nr:>3} {'OK    ' if ok else 'FEHLER'} {name} {detail}")

t = token()
# --- Produkte
s, h = post("produkt_bearbeiten.php", {"csrf": t, "Name": "Test-Kamera X1", "MarkenNr": "1", "Preis": "1'234.50", "Lagerbestand": "3",
                                       "Bild": "", "Beschreibung": "Testprodukt", "imSortiment": "1", "kategorie": "kamera",
                                       "Sensorformat": "APS-C", "Typ": "Systemkamera (DSLM)"})
nid = sql("SELECT MAX(ProduktNr) FROM produkte")
check(1, "Produkt erfassen (INSERT produkte + kameras)", "Produkt wurde erfasst" in h and sql(f"SELECT Preis FROM produkte WHERE ProduktNr={nid}") == "1234.50" and sql(f"SELECT Sensorformat FROM kameras WHERE ProduktNr={nid}") == "APS-C", f"ProduktNr {nid}")
s, h = post("produkt_bearbeiten.php", {"csrf": t, "Name": "", "MarkenNr": "", "Preis": "-5", "Lagerbestand": "x", "kategorie": "objektiv"})
check(2, "Validierung: leere/ungültige Eingaben", all(x in h for x in ["Name ist erforderlich", "Preis muss", "Lagerbestand muss", "Bitte eine Marke", "Brennweite ist erforderlich"]) and sql("SELECT MAX(ProduktNr) FROM produkte") == nid)
s, h = post("produkt_bearbeiten.php", {"csrf": t, "id": nid, "Name": "Test-Kamera X1 Mk II", "MarkenNr": "2", "Preis": "999", "Lagerbestand": "0",
                                       "Bild": "", "Beschreibung": "", "kategorie": "kamera", "Sensorformat": "Vollformat", "Typ": "Systemkamera (DSLM)"})
check(3, "Produkt bearbeiten (UPDATE produkte + kameras)", sql(f"SELECT CONCAT(Name,'|',Preis,'|',MarkenNr,'|',imSortiment) FROM produkte WHERE ProduktNr={nid}") == "Test-Kamera X1 Mk II|999.00|2|0" and sql(f"SELECT Sensorformat FROM kameras WHERE ProduktNr={nid}") == "Vollformat")
s, h = post("kompatibilitaet.php", {"csrf": t, "aktion": "hinzufuegen", "kamera": nid, "objektiv": "47", "hinweis": "Testkombination"})
check(4, "Kompatibilität hinzufügen (INSERT kamera_objektiv)", sql(f"SELECT Hinweis FROM kamera_objektiv WHERE KameraNr={nid} AND ObjektivNr=47") == "Testkombination")
s, h = post("kompatibilitaet.php", {"csrf": t, "aktion": "hinzufuegen", "kamera": nid, "objektiv": "47", "hinweis": "doppelt"})
check(5, "Doppelte Kombination wird abgefangen", "existiert bereits" in h)
s, h = post("produkt_loeschen.php", {"csrf": t, "id": nid})
check(6, "Produkt löschen (DELETE + CASCADE Subtyp/Kombination)", "Produkt wurde gelöscht" in h and sql(f"SELECT COUNT(*) FROM produkte WHERE ProduktNr={nid}") == "0" and sql(f"SELECT COUNT(*) FROM kameras WHERE ProduktNr={nid}") == "0" and sql(f"SELECT COUNT(*) FROM kamera_objektiv WHERE KameraNr={nid}") == "0")
s, h = post("produkt_loeschen.php", {"csrf": t, "id": "1"})
check(7, "Bestelltes Produkt: Löschen verhindert, stattdessen ausgelistet", "ausgelistet" in h and sql("SELECT imSortiment FROM produkte WHERE ProduktNr=1") == "0")
sql("UPDATE produkte SET imSortiment=1 WHERE ProduktNr=1")
s, h = post("produkt_loeschen.php", {"id": "2"})
check(8, "CSRF: Löschen ohne Token wird abgelehnt", s == 400 and sql("SELECT COUNT(*) FROM produkte WHERE ProduktNr=2") == "1", f"HTTP {s}")
s, h = post("produkt_bearbeiten.php", {"csrf": t, "Name": "<script>alert('xss')</script>", "MarkenNr": "1", "Preis": "1", "Lagerbestand": "1",
                                       "kategorie": "zubehoer", "Art": "Test"})
xid = sql("SELECT MAX(ProduktNr) FROM produkte")
s, h = get("produkte.php?alle=1&q=alert")
check(9, "XSS: Script-Tag wird escaped ausgegeben", "<script>alert" not in h and "&lt;script&gt;alert" in h)
post("produkt_loeschen.php", {"csrf": t, "id": xid})
s, h = get("produkte.php?q=" + urllib.parse.quote("' OR 1=1 -- "))
check(10, "SQL-Injection in Suche wirkungslos", s == 200 and "0 Produkt(e) gefunden" in h)
s, h = get("tabellen.php?t=" + urllib.parse.quote("kunden; DROP TABLE marken"))
check(11, "Tabellenname nur aus Whitelist", s == 200 and sql("SELECT COUNT(*) FROM marken") == "21" and "Tabelle <strong>marken</strong>" in h)
s, h = get("produkte.php?kategorie=objektiv&marke=1&sort=preis_auf")
preise = [float(x.replace("&#039;", "")) for x in re.findall(r'class="num">CHF ([\d.]+(?:&#039;[\d.]+)?)<', h)]
check(12, "Filter Kategorie+Marke und Sortierung", "11 Produkt(e) gefunden" in h and preise == sorted(preise), f"{len(preise)} Preise aufsteigend")
s, h = get("produkt.php?id=999")
check(13, "Nicht existierendes Produkt -> 404", s == 404 and "nicht gefunden" in h)

# --- Kunden
s, h = post("kunde_bearbeiten.php", {"csrf": t, "Vorname": "Test", "Nachname": "Kunde", "Email": "test.kunde@example.ch", "Telefon": "",
                                     "Strasse": "Testweg 1", "PLZ": "6000", "Ort": "Luzern", "Passwort": "geheim123"})
kid = sql("SELECT KundenNr FROM kunden WHERE Email='test.kunde@example.ch'")
check(14, "Kunde erfassen (INSERT, Passwort gehasht)", kid != "" and sql(f"SELECT LEFT(Passworthash,4) FROM kunden WHERE KundenNr={kid}") == "$2y$" and sql(f"SELECT Telefon IS NULL FROM kunden WHERE KundenNr={kid}") == "1")
s, h = post("kunde_bearbeiten.php", {"csrf": t, "Vorname": "X", "Nachname": "Y", "Email": "lena.meier@example.ch", "Strasse": "a", "PLZ": "12", "Ort": "b", "Passwort": "123"})
check(15, "Validierung Kunde: doppelte E-Mail, PLZ, Passwortlänge", all(x in h for x in ["bereits registriert", "PLZ besteht", "Mindestens 8"]))
s, h = post("kunde_bearbeiten.php", {"csrf": t, "id": kid, "Vorname": "Test", "Nachname": "Kundin", "Email": "test.kunde@example.ch", "Telefon": "079 000 00 00",
                                     "Strasse": "Testweg 2", "PLZ": "6003", "Ort": "Luzern", "Passwort": ""})
check(16, "Kunde bearbeiten (UPDATE, Passwort unverändert)", sql(f"SELECT CONCAT(Nachname,'|',Strasse,'|',Telefon) FROM kunden WHERE KundenNr={kid}") == "Kundin|Testweg 2|079 000 00 00")
s, h = post("inventar.php", {"csrf": t, "aktion": "hinzufuegen", "kunde": kid, "produkt": "12", "zustand": "gut", "seriennummer": "T-1", "kaufdatum": "2025-01-01"})
check(17, "Inventar hinzufügen (INSERT)", sql(f"SELECT COUNT(*) FROM inventareintraege WHERE KundenNr={kid}") == "1")
s, h = get(f"kompatibilitaet.php?kunde={kid}")
check(18, "Empfehlungen aus Inventar (Canon EOS R6 Mark II -> RF-Objektive)", "Empfehlungen" in h and "RF 24-70mm" in h and "FE 24-70mm" not in h)
s, h = post("inventar.php", {"csrf": t, "aktion": "hinzufuegen", "kunde": kid, "produkt": "12", "zustand": "gut", "kaufdatum": "2099-01-01"})
check(19, "Validierung: Kaufdatum in der Zukunft abgelehnt", "gültiges Kaufdatum" in h and sql(f"SELECT COUNT(*) FROM inventareintraege WHERE KundenNr={kid}") == "1")
s, h = post("kunde_loeschen.php", {"csrf": t, "id": kid})
check(20, "Kunde löschen (DELETE + CASCADE Inventar)", "Kunde wurde gelöscht" in h and sql(f"SELECT COUNT(*) FROM inventareintraege WHERE KundenNr={kid}") == "0")
s, h = post("kunde_loeschen.php", {"csrf": t, "id": "1"})
check(21, "Kunde mit Bestellungen: Löschen verhindert (FK RESTRICT)", "kann deshalb nicht gelöscht" in h and sql("SELECT COUNT(*) FROM kunden WHERE KundenNr=1") == "1")

# --- Bestellungen
s, h = get("bestellungen.php?id=1")
check(22, "Bestelldetail mit Total (JOIN)", "CHF 4&#039;736.00" in h, "Total 4736.00 = SUM aus DB")
s, h = post("bestellungen.php", {"csrf": t, "id": "5", "status": "bezahlt"})
check(23, "Bestellstatus ändern (UPDATE)", sql("SELECT Status FROM bestellungen WHERE BestellNr=5") == "bezahlt")
s, h = post("bestellungen.php", {"csrf": t, "id": "5", "status": "gelöscht'--"})
check(24, "Ungültiger Status abgelehnt (Whitelist)", "Ungültiger Status" in h and sql("SELECT Status FROM bestellungen WHERE BestellNr=5") == "bezahlt")
sql("UPDATE bestellungen SET Status='offen' WHERE BestellNr=5")
s, h = post("kompatibilitaet.php", {"csrf": t, "aktion": "entfernen", "kamera": "14", "objektiv": "55"})
check(25, "Kompatibilität entfernen (DELETE kamera_objektiv)", sql("SELECT COUNT(*) FROM kamera_objektiv WHERE KameraNr=14 AND ObjektivNr=55") == "0")
sql("INSERT INTO kamera_objektiv VALUES (14,55,'passt nativ')")

ok = sum(1 for r in results if r[2] == "OK")
print(f"\n{ok}/{len(results)} Tests bestanden")
import json; json.dump(results, open("/home/claude/test_results.json", "w"), ensure_ascii=False)
