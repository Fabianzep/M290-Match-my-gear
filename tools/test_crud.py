"""Automatisierte Funktionstests der Produktverwaltung gegen die lokal laufende App (php -S 127.0.0.1:8080)."""
import re, subprocess, urllib.request, urllib.parse, http.cookiejar, sys

BASE = sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8080/"
cj = http.cookiejar.CookieJar()
opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))

def get(path):
    try:
        with opener.open(BASE + path) as r: return r.status, r.read().decode()
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode()

def post(path, data):
    body = urllib.parse.urlencode(data).encode()
    try:
        with opener.open(BASE + path, body) as r: return r.status, r.read().decode()
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode()

def token():
    _, h = get("index.php")
    return re.search(r'name="csrf" value="([0-9a-f]+)"', h).group(1)

def sql(q):
    return subprocess.run(["sudo", "mariadb", "-N", "findmygear", "-e", q], capture_output=True, text=True).stdout.strip()

results = []
def check(nr, name, ok, detail=""):
    results.append((nr, name, "OK" if ok else "FEHLER", detail))
    print(f"{nr:>3} {'OK    ' if ok else 'FEHLER'} {name} {detail}")

# --- Read
s, h = get("index.php")
check(1, "Liste zeigt alle Produkte (SELECT mit JOIN)", s == 200 and "105 Produkte" in h and h.count('class="thumb"') == 105)
s, h = get("index.php?q=sony")
anz = sql("SELECT COUNT(*) FROM produkte p JOIN marken m ON m.MarkenNr=p.MarkenNr WHERE p.Name LIKE '%sony%' OR m.Name LIKE '%sony%'")
check(2, "Suche nach Marke (LIKE)", f"{anz} Produkte" in h, f"{anz} Treffer")

t = token()
# --- Create
s, h = post("produkt_bearbeiten.php", {"csrf": t, "Name": "Test-Kamera X1", "MarkenNr": "1", "Preis": "1'234.50", "Lagerbestand": "3",
                                       "Bild": "", "Beschreibung": "Testprodukt", "imSortiment": "1", "kategorie": "kamera",
                                       "Sensorformat": "APS-C", "Typ": "Systemkamera (DSLM)"})
nid = sql("SELECT MAX(ProduktNr) FROM produkte")
check(3, "Produkt erfassen (INSERT produkte + kameras)", "Produkt wurde erfasst" in h and "106 Produkte" in h
      and sql(f"SELECT Preis FROM produkte WHERE ProduktNr={nid}") == "1234.50" and sql(f"SELECT Sensorformat FROM kameras WHERE ProduktNr={nid}") == "APS-C", f"ProduktNr {nid}")
s, h = get("index.php")
check(4, "Neues Produkt bleibt nach Neuladen in der Liste", "Test-Kamera X1" in h)
s, h = post("produkt_bearbeiten.php", {"csrf": t, "Name": "", "MarkenNr": "", "Preis": "-5", "Lagerbestand": "x", "kategorie": "objektiv"})
check(5, "Validierung: leere/ungültige Eingaben", all(x in h for x in ["Name ist erforderlich", "Preis muss", "Lagerbestand muss", "Bitte eine Marke", "Brennweite ist erforderlich"])
      and sql("SELECT MAX(ProduktNr) FROM produkte") == nid)

# --- Update
s, h = post("produkt_bearbeiten.php", {"csrf": t, "id": nid, "Name": "Test-Kamera X1 Mk II", "MarkenNr": "2", "Preis": "999", "Lagerbestand": "0",
                                       "Bild": "", "Beschreibung": "", "kategorie": "kamera", "Sensorformat": "Vollformat", "Typ": "Systemkamera (DSLM)"})
check(6, "Produkt bearbeiten (UPDATE produkte + kameras)", "Änderungen wurden gespeichert" in h
      and sql(f"SELECT CONCAT(Name,'|',Preis,'|',MarkenNr,'|',imSortiment) FROM produkte WHERE ProduktNr={nid}") == "Test-Kamera X1 Mk II|999.00|2|0"
      and sql(f"SELECT Sensorformat FROM kameras WHERE ProduktNr={nid}") == "Vollformat")
s, h = get(f"produkt_bearbeiten.php?id={nid}")
check(7, "Formular lädt gespeicherte Werte", 'value="Test-Kamera X1 Mk II"' in h and 'value="Vollformat"' in h)

# --- Delete
s, h = post("produkt_loeschen.php", {"csrf": t, "id": nid})
check(8, "Produkt löschen (DELETE + CASCADE Subtyp)", "Produkt wurde gelöscht" in h and "105 Produkte" in h
      and sql(f"SELECT COUNT(*) FROM produkte WHERE ProduktNr={nid}") == "0" and sql(f"SELECT COUNT(*) FROM kameras WHERE ProduktNr={nid}") == "0")
s, h = post("produkt_loeschen.php", {"csrf": t, "id": "1"})
check(9, "Bestelltes Produkt: Löschen verhindert, stattdessen ausgelistet", "ausgelistet" in h and sql("SELECT imSortiment FROM produkte WHERE ProduktNr=1") == "0")
sql("UPDATE produkte SET imSortiment=1 WHERE ProduktNr=1")

# --- Sicherheit
s, h = post("produkt_loeschen.php", {"id": "2"})
check(10, "CSRF: Löschen ohne Token wird abgelehnt", s == 400 and sql("SELECT COUNT(*) FROM produkte WHERE ProduktNr=2") == "1", f"HTTP {s}")
s, h = post("produkt_bearbeiten.php", {"csrf": t, "Name": "<script>alert('xss')</script>", "MarkenNr": "1", "Preis": "1", "Lagerbestand": "1",
                                       "kategorie": "zubehoer", "Art": "Test"})
xid = sql("SELECT MAX(ProduktNr) FROM produkte")
s, h = get("index.php?q=alert")
check(11, "XSS: Script-Tag wird escaped ausgegeben", "<script>alert" not in h and "&lt;script&gt;alert" in h)
post("produkt_loeschen.php", {"csrf": t, "id": xid})
s, h = get("index.php?q=" + urllib.parse.quote("' OR 1=1 -- "))
check(12, "SQL-Injection in Suche wirkungslos", s == 200 and "0 Produkte" in h)
s, h = get("produkt_bearbeiten.php?id=999")
check(13, "Nicht existierendes Produkt -> zurück zur Liste", "Produkt nicht gefunden" in h)
for alt in ["produkte.php", "kunden.php", "kompatibilitaet.php"]:
    s, _ = get(alt)
check(14, "Entfernte Shop-Seiten existieren nicht mehr", s == 404, f"HTTP {s}")

ok = sum(1 for r in results if r[2] == "OK")
print(f"\n{ok}/{len(results)} Tests bestanden")
