"""
FindMyGear – Datengenerator (M290)
Liest den Original-Produktkatalog (Excel) und erzeugt daraus:
  - daten/Normalisierung_FindMyGear.xlsx  (0NF -> 1NF -> 2NF -> 3NF -> finale Tabellen)
  - daten/csv/<tabelle>.csv               (Importdateien, UTF-8, Semikolon)
  - sql/data.sql                          (INSERT-Statements in Abhängigkeitsreihenfolge)
  - img/produkte/<ProduktNr>.svg          (Platzhalter-Produktbilder)
Aufruf: python3 build_data.py <katalog.xlsx> <repo-verzeichnis>
"""
import csv, os, sys, html
import openpyxl
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.utils import get_column_letter
from openpyxl.comments import Comment

SRC, REPO = sys.argv[1], sys.argv[2]
wb_src = openpyxl.load_workbook(SRC, data_only=False)

def rows(ws, ncols):
    out = []
    for r in ws.iter_rows(min_row=5, values_only=True):
        if r[0] is None or not isinstance(r[0], int):
            continue
        out.append(list(r[:ncols]))
    return out

kam_src = rows(wb_src["Kameras"], 7)       # Gesamt, KameraNr, Marke, Modell, Typ, Sensor, Preis
obj_src = rows(wb_src["Objektive"], 8)     # Gesamt, ObjNr, Marke, Name, Anschluss, Brennweite, Licht, Preis
zub_src = rows(wb_src["Accessoires"], 7)   # Gesamt, ZubNr, Kategorie, Marke, Name, Anschluss, Preis
assert len(kam_src) == 35 and len(obj_src) == 50 and len(zub_src) == 20

# ---------------------------------------------------------------------------
# Ergänzende Stammdaten (nicht im Original-Excel) – in der Doku als Ergänzung markiert
# ---------------------------------------------------------------------------
MARKEN_INFO = {  # Name: (Land, Website)
    "Sony": ("Japan", "https://www.sony.com"),
    "Canon": ("Japan", "https://www.canon.com"),
    "Nikon": ("Japan", "https://www.nikon.com"),
    "Fujifilm": ("Japan", "https://www.fujifilm.com"),
    "Panasonic": ("Japan", "https://www.panasonic.com"),
    "OM System": ("Japan", "https://explore.omsystem.com"),
    "Sigma": ("Japan", "https://www.sigma-global.com"),
    "Tamron": ("Japan", "https://www.tamron.com"),
    "Manfrotto": ("Italien", "https://www.manfrotto.com"),
    "Peak Design": ("USA", "https://www.peakdesign.com"),
    "Joby": ("USA", "https://joby.com"),
    "Røde": ("Australien", "https://rode.com"),
    "Sennheiser": ("Deutschland", "https://www.sennheiser.com"),
    "B+W": ("Deutschland", None),
    "Hoya": ("Japan", None),
    "PolarPro": ("USA", "https://www.polarpro.com"),
    "K&F Concept": ("China", None),
    "Godox": ("China", "https://www.godox.com"),
    "Aputure": ("China", "https://www.aputure.com"),
    "DJI": ("China", "https://www.dji.com"),
    "SanDisk": ("USA", "https://www.sandisk.com"),
}

# Bajonett der Kameras (im Original-Excel nicht vorhanden; nach Herstellerangaben ergänzt,
# nur als Grundlage für die Zwischentabelle kamera_objektiv verwendet)
def kamera_bajonett(marke, modell):
    if marke == "Sony": return "Sony E"
    if marke == "Canon": return "Canon EF" if modell.startswith(("EOS 5D", "EOS 90D")) else "Canon RF"
    if marke == "Nikon": return "Nikon F" if modell == "D850" else "Nikon Z"
    if marke == "Fujifilm": return "Fujifilm G" if modell.startswith("GFX") else "Fujifilm X"
    if marke == "Panasonic": return "Micro Four Thirds" if "GH" in modell else "L-Mount"
    if marke == "OM System": return "Micro Four Thirds"
    raise ValueError(marke)

def split_anschluss(s):
    """'Sony E (Vollformat)' -> ('Sony E', 'Vollformat'); 'Micro Four Thirds' -> (MFT, MFT)"""
    if "(" in s:
        sys_, fmt = s.split("(", 1)
        return sys_.strip(), fmt.rstrip(")").strip()
    return s.strip(), s.strip()

def kompatibel(obj_anschluss, kam_bajonett, kam_sensor):
    """Gibt Hinweis-Text zurück oder None, wenn nicht kompatibel."""
    o_sys, o_fmt = split_anschluss(obj_anschluss)
    kam_vf = kam_sensor == "Vollformat"
    if o_sys == "Canon RF-S": o_sys = "Canon RF"          # RF-S-Objektive nutzen das RF-Bajonett
    if o_sys == kam_bajonett:
        if o_fmt == "APS-C" and kam_vf:
            return "passt, nur im APS-C-Crop-Modus"
        if o_fmt in ("Vollformat", "Mittelformat", "Micro Four Thirds", "DSLR") and kam_sensor == "APS-C":
            return "passt nativ (Bildwinkel durch Crop-Faktor enger)"
        return "passt nativ"
    if o_sys == "Canon EF" and kam_bajonett == "Canon RF":
        return "passt mit Adapter EF-EOS R"
    if o_sys == "Nikon F" and kam_bajonett == "Nikon Z":
        return "passt mit Adapter FTZ II"
    return None

# ---------------------------------------------------------------------------
# Finale Tabellen aufbauen
# ---------------------------------------------------------------------------
marken_namen = []
for r in kam_src: marken_namen.append(r[2])
for r in obj_src: marken_namen.append(r[2])
for r in zub_src: marken_namen.append(r[3])
marken_order = list(dict.fromkeys(marken_namen))
marken = [{"MarkenNr": i + 1, "Name": n, "Land": MARKEN_INFO[n][0], "Website": MARKEN_INFO[n][1]}
          for i, n in enumerate(marken_order)]
marke_id = {m["Name"]: m["MarkenNr"] for m in marken}

def lager(nr):  # Testdaten: Lagerbestand (nicht im Original-Excel)
    return 0 if nr % 17 == 0 else (nr * 7) % 20 + 1

produkte, kameras, objektive, zubehoer = [], [], [], []
for g, knr, marke, modell, typ, sensor, preis in kam_src:
    baj = kamera_bajonett(marke, modell)
    produkte.append({"ProduktNr": g, "Name": modell, "Beschreibung": f"{typ} mit {sensor}-Sensor, Bajonett {baj}.",
                     "Preis": preis, "Lagerbestand": lager(g), "Bild": f"img/produkte/{g}.svg",
                     "imSortiment": 1, "MarkenNr": marke_id[marke]})
    kameras.append({"ProduktNr": g, "Sensorformat": sensor, "Typ": typ, "_bajonett": baj, "_marke": marke, "_name": modell})
for g, onr, marke, name, ansch, bw, licht, preis in obj_src:
    produkte.append({"ProduktNr": g, "Name": name, "Beschreibung": f"Objektiv {bw} {licht}, Anschluss {ansch}.",
                     "Preis": preis, "Lagerbestand": lager(g), "Bild": f"img/produkte/{g}.svg",
                     "imSortiment": 1, "MarkenNr": marke_id[marke]})
    objektive.append({"ProduktNr": g, "Brennweite": bw, "Lichtstaerke": licht, "_anschluss": ansch, "_marke": marke, "_name": name})
for g, znr, kat, marke, name, ansch, preis in zub_src:
    produkte.append({"ProduktNr": g, "Name": name, "Beschreibung": f"{kat}. Anschluss/Kompatibilität: {ansch}.",
                     "Preis": preis, "Lagerbestand": lager(g), "Bild": f"img/produkte/{g}.svg",
                     "imSortiment": 1, "MarkenNr": marke_id[marke]})
    zubehoer.append({"ProduktNr": g, "Art": kat, "_anschluss": ansch, "_marke": marke, "_name": name})
assert len(produkte) == 105

kamera_objektiv = []
for o in objektive:
    for k in kameras:
        h = kompatibel(o["_anschluss"], k["_bajonett"], k["Sensorformat"])
        if h:
            kamera_objektiv.append({"KameraNr": k["ProduktNr"], "ObjektivNr": o["ProduktNr"], "Hinweis": h})
kamera_objektiv.sort(key=lambda r: (r["KameraNr"], r["ObjektivNr"]))

# Testdaten Kunden / Bestellungen / Inventar (Passwort aller Testkunden: Test1234!)
PW = "$2y$10$GvQClktRjAjOqGvv/41eL.npLsoPldAcDTPr53Ly0.h/uSvvmDkpe"
kunden = [
    {"KundenNr": 1, "Vorname": "Lena", "Nachname": "Meier", "Email": "lena.meier@example.ch", "Telefon": "079 111 22 33", "Passworthash": PW, "Strasse": "Bahnhofstrasse 12", "PLZ": "6210", "Ort": "Sursee"},
    {"KundenNr": 2, "Vorname": "Luca", "Nachname": "Bianchi", "Email": "luca.bianchi@example.ch", "Telefon": "078 222 33 44", "Passworthash": PW, "Strasse": "Pilatusstrasse 5", "PLZ": "6003", "Ort": "Luzern"},
    {"KundenNr": 3, "Vorname": "Mia", "Nachname": "Schürch", "Email": "mia.schuerch@example.ch", "Telefon": None, "Passworthash": PW, "Strasse": "Dorfweg 3", "PLZ": "6010", "Ort": "Kriens"},
    {"KundenNr": 4, "Vorname": "Noah", "Nachname": "Keller", "Email": "noah.keller@example.ch", "Telefon": "076 444 55 66", "Passworthash": PW, "Strasse": "Seeallee 21", "PLZ": "6020", "Ort": "Emmenbrücke"},
    {"KundenNr": 5, "Vorname": "Sara", "Nachname": "Ramadani", "Email": "sara.ramadani@example.ch", "Telefon": "077 555 66 77", "Passworthash": PW, "Strasse": "Hauptstrasse 88", "PLZ": "6280", "Ort": "Hochdorf"},
]
kunde = {k["KundenNr"]: k for k in kunden}
preis_von = {p["ProduktNr"]: p["Preis"] for p in produkte}
bestell_def = [  # BestellNr, KundenNr, Datum, Status, Zahlungsart, Versandart, [(ProduktNr, Menge)]
    (1, 1, "2026-10-03", "geliefert", "TWINT", "Post A-Post", [(1, 1), (36, 1), (101, 2)]),
    (2, 2, "2026-10-15", "geliefert", "Kreditkarte", "Post A-Post", [(27, 1), (70, 1)]),
    (3, 1, "2026-11-02", "versendet", "Rechnung", "Post B-Post", [(89, 1), (86, 1)]),
    (4, 3, "2026-11-20", "bezahlt", "TWINT", "Abholung", [(12, 1), (54, 1), (104, 2)]),
    (5, 4, "2026-11-28", "offen", "Vorkasse", "Post A-Post", [(34, 1), (85, 1)]),
    (6, 5, "2026-12-01", "offen", "Kreditkarte", "Post A-Post", [(9, 1), (77, 1), (90, 1)]),
]
bestellungen, bestellpositionen = [], []
for bnr, knr, d, st, za, va, pos in bestell_def:
    k = kunde[knr]
    bestellungen.append({"BestellNr": bnr, "KundenNr": knr, "Bestelldatum": d, "Status": st, "Zahlungsart": za,
                         "Versandart": va, "Lieferstrasse": k["Strasse"], "LieferPLZ": k["PLZ"], "Lieferort": k["Ort"]})
    for pnr, menge in pos:
        bestellpositionen.append({"BestellNr": bnr, "ProduktNr": pnr, "Menge": menge, "Stueckpreis": preis_von[pnr]})
inventareintraege = [
    {"InventarNr": 1, "KundenNr": 1, "ProduktNr": 1, "BestellNr": 1, "Seriennummer": "SN-A74-100231", "Kaufdatum": "2026-10-03", "Herkunft": "FindMyGear", "Zustand": "neu"},
    {"InventarNr": 2, "KundenNr": 1, "ProduktNr": 36, "BestellNr": 1, "Seriennummer": "SN-GM2-554120", "Kaufdatum": "2026-10-03", "Herkunft": "FindMyGear", "Zustand": "neu"},
    {"InventarNr": 3, "KundenNr": 1, "ProduktNr": 40, "BestellNr": None, "Seriennummer": "SN-35GM-77812", "Kaufdatum": "2025-06-14", "Herkunft": "extern", "Zustand": "gebraucht"},
    {"InventarNr": 4, "KundenNr": 2, "ProduktNr": 27, "BestellNr": 2, "Seriennummer": "SN-XT5-30012", "Kaufdatum": "2026-10-15", "Herkunft": "FindMyGear", "Zustand": "neu"},
    {"InventarNr": 5, "KundenNr": 2, "ProduktNr": 70, "BestellNr": 2, "Seriennummer": "SN-XF35-88120", "Kaufdatum": "2026-10-15", "Herkunft": "FindMyGear", "Zustand": "neu"},
    {"InventarNr": 6, "KundenNr": 3, "ProduktNr": 12, "BestellNr": None, "Seriennummer": "SN-R6M2-41007", "Kaufdatum": "2024-12-20", "Herkunft": "extern", "Zustand": "gebraucht"},
    {"InventarNr": 7, "KundenNr": 4, "ProduktNr": 34, "BestellNr": None, "Seriennummer": "SN-GH7-12093", "Kaufdatum": "2025-09-01", "Herkunft": "extern", "Zustand": "sehr gut"},
    {"InventarNr": 8, "KundenNr": 5, "ProduktNr": 9, "BestellNr": None, "Seriennummer": None, "Kaufdatum": "2025-03-11", "Herkunft": "extern", "Zustand": "gut"},
]

TABLES = [  # Abhängigkeitsreihenfolge für den Import
    ("marken", ["MarkenNr", "Name", "Land", "Website"], marken),
    ("produkte", ["ProduktNr", "Name", "Beschreibung", "Preis", "Lagerbestand", "Bild", "imSortiment", "MarkenNr"], produkte),
    ("kameras", ["ProduktNr", "Sensorformat", "Typ"], kameras),
    ("objektive", ["ProduktNr", "Brennweite", "Lichtstaerke"], objektive),
    ("zubehoer", ["ProduktNr", "Art"], zubehoer),
    ("kamera_objektiv", ["KameraNr", "ObjektivNr", "Hinweis"], kamera_objektiv),
    ("kunden", ["KundenNr", "Vorname", "Nachname", "Email", "Telefon", "Passworthash", "Strasse", "PLZ", "Ort"], kunden),
    ("bestellungen", ["BestellNr", "KundenNr", "Bestelldatum", "Status", "Zahlungsart", "Versandart", "Lieferstrasse", "LieferPLZ", "Lieferort"], bestellungen),
    ("bestellpositionen", ["BestellNr", "ProduktNr", "Menge", "Stueckpreis"], bestellpositionen),
    ("inventareintraege", ["InventarNr", "KundenNr", "ProduktNr", "BestellNr", "Seriennummer", "Kaufdatum", "Herkunft", "Zustand"], inventareintraege),
]
QUELLE = {"marken": "Excel (Marke) + Ergänzung Land/Website", "produkte": "Excel (alle 3 Blätter); Lagerbestand = Testdaten",
          "kameras": "Excel Blatt Kameras", "objektive": "Excel Blatt Objektive", "zubehoer": "Excel Blatt Accessoires",
          "kamera_objektiv": "abgeleitet aus Anschluss (Objektive) + Bajonett (Kameras)",
          "kunden": "Testdaten", "bestellungen": "Testdaten", "bestellpositionen": "Testdaten (Stückpreis = Produktpreis)",
          "inventareintraege": "Testdaten"}

# ---------------------------------------------------------------------------
# CSV + SQL
# ---------------------------------------------------------------------------
os.makedirs(f"{REPO}/daten/csv", exist_ok=True)
os.makedirs(f"{REPO}/sql", exist_ok=True)
for name, cols, data in TABLES:
    with open(f"{REPO}/daten/csv/{name}.csv", "w", newline="", encoding="utf-8") as f:
        w = csv.writer(f, delimiter=";")
        w.writerow(cols)
        for r in data:
            w.writerow(["NULL" if r[c] is None else r[c] for c in cols])

def sqlval(v):
    if v is None: return "NULL"
    if isinstance(v, (int, float)): return str(v)
    return "'" + str(v).replace("\\", "\\\\").replace("'", "''") + "'"

with open(f"{REPO}/sql/data.sql", "w", encoding="utf-8") as f:
    f.write("-- FindMyGear: Daten (Produkte aus dem Excel-Katalog + Testdaten)\n")
    f.write("-- Zuerst sql/schema.sql ausführen. Reihenfolge beachtet die Fremdschlüssel.\n")
    f.write("SET NAMES utf8mb4;\n\n")
    for name, cols, data in TABLES:
        f.write(f"-- {name} ({len(data)} Datensätze, Quelle: {QUELLE[name]})\n")
        f.write(f"INSERT INTO {name} ({', '.join(cols)}) VALUES\n")
        f.write(",\n".join("  (" + ", ".join(sqlval(r[c]) for c in cols) + ")" for r in data))
        f.write(";\n\n")

# ---------------------------------------------------------------------------
# Produktbilder (SVG-Platzhalter, nach Kategorie)
# ---------------------------------------------------------------------------
os.makedirs(f"{REPO}/img/produkte", exist_ok=True)
ICON = {
 "kamera": '<rect x="70" y="95" width="260" height="150" rx="18" fill="#1f2a37"/><rect x="110" y="75" width="70" height="30" rx="6" fill="#1f2a37"/><circle cx="200" cy="170" r="55" fill="#3b4b5e"/><circle cx="200" cy="170" r="35" fill="#0d1520"/><circle cx="188" cy="158" r="9" fill="#8fb3d9"/><rect x="285" y="110" width="28" height="14" rx="4" fill="#f59e0b"/>',
 "objektiv": '<rect x="120" y="80" width="160" height="190" rx="14" fill="#1f2a37"/><rect x="120" y="120" width="160" height="16" fill="#3b4b5e"/><rect x="120" y="190" width="160" height="26" fill="#3b4b5e"/><rect x="110" y="250" width="180" height="22" rx="4" fill="#9aa5b1"/><ellipse cx="200" cy="80" rx="80" ry="14" fill="#0d1520"/><ellipse cx="200" cy="80" rx="50" ry="8" fill="#8fb3d9"/>',
 "zubehoer": '<rect x="95" y="90" width="210" height="160" rx="20" fill="#1f2a37"/><circle cx="200" cy="170" r="45" fill="#f59e0b"/><path d="M180 170 l14 14 l28 -30" stroke="#1f2a37" stroke-width="10" fill="none" stroke-linecap="round"/>',
}
def svg(kat, marke, name, nr):
    m, n = html.escape(marke), html.escape(name if len(name) <= 34 else name[:32] + "…")
    return f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" role="img" aria-label="{m} {html.escape(name)}">
<rect width="400" height="400" fill="#eef2f6"/>{ICON[kat]}
<text x="200" y="318" text-anchor="middle" font-family="Arial, sans-serif" font-size="22" font-weight="bold" fill="#1f2a37">{m}</text>
<text x="200" y="348" text-anchor="middle" font-family="Arial, sans-serif" font-size="17" fill="#3b4b5e">{n}</text>
<text x="388" y="390" text-anchor="end" font-family="Arial, sans-serif" font-size="11" fill="#9aa5b1">Platzhalter #{nr}</text>
</svg>'''
for k in kameras: open(f"{REPO}/img/produkte/{k['ProduktNr']}.svg", "w", encoding="utf-8").write(svg("kamera", k["_marke"], k["_name"], k["ProduktNr"]))
for o in objektive: open(f"{REPO}/img/produkte/{o['ProduktNr']}.svg", "w", encoding="utf-8").write(svg("objektiv", o["_marke"], o["_name"], o["ProduktNr"]))
for z in zubehoer: open(f"{REPO}/img/produkte/{z['ProduktNr']}.svg", "w", encoding="utf-8").write(svg("zubehoer", z["_marke"], z["_name"], z["ProduktNr"]))
open(f"{REPO}/img/produkte/platzhalter.svg", "w", encoding="utf-8").write(svg("zubehoer", "FindMyGear", "Kein Bild", 0))

# ---------------------------------------------------------------------------
# Excel: Normalisierung
# ---------------------------------------------------------------------------
F = "Arial"
H_FILL = PatternFill("solid", fgColor="1F2A37"); H_FONT = Font(name=F, bold=True, color="FFFFFF")
T_FONT = Font(name=F, bold=True, size=14); S_FONT = Font(name=F, italic=True, color="595959")
B_FONT = Font(name=F); PK_FILL = PatternFill("solid", fgColor="FFF2CC"); FK_FILL = PatternFill("solid", fgColor="DDEBF7")
RED_FILL = PatternFill("solid", fgColor="FCE4D6")
thin = Side(style="thin", color="BFBFBF"); BORDER = Border(left=thin, right=thin, top=thin, bottom=thin)

wb = openpyxl.Workbook()
wb.remove(wb.active)

def write_table(ws, start_row, title, cols, data, pk=(), fk=(), note=None, highlight=None):
    ws.cell(start_row, 1, title).font = Font(name=F, bold=True, size=12)
    r0 = start_row + 1
    if note:
        ws.cell(r0, 1, note).font = S_FONT; r0 += 1
    for j, c in enumerate(cols, 1):
        cell = ws.cell(r0, j, c + (" (PK)" if c in pk else "") + (" (FK)" if c in fk else ""))
        cell.font, cell.fill, cell.border = H_FONT, H_FILL, BORDER
        cell.alignment = Alignment(wrap_text=True, vertical="center")
    for i, r in enumerate(data, 1):
        for j, c in enumerate(cols, 1):
            v = r[c] if isinstance(r, dict) else r[j - 1]
            cell = ws.cell(r0 + i, j, v)
            cell.font, cell.border = B_FONT, BORDER
            if c in pk: cell.fill = PK_FILL
            elif c in fk: cell.fill = FK_FILL
            if highlight and c in highlight: cell.fill = RED_FILL
            if c in ("Preis", "Preis (CHF)", "Stueckpreis"): cell.number_format = '#,##0.00'
    return r0 + len(data) + 2

def autosize(ws, maxw=48):
    widths = {}
    for row in ws.iter_rows():
        for c in row:
            if c.value is not None and c.row > 1:
                widths[c.column] = max(widths.get(c.column, 8), min(maxw, len(str(c.value)) + 2))
    for col, w in widths.items():
        ws.column_dimensions[get_column_letter(col)].width = w

def sheet(name, title, sub):
    ws = wb.create_sheet(name)
    ws["A1"] = title; ws["A1"].font = T_FONT
    ws["A2"] = sub; ws["A2"].font = S_FONT
    ws.sheet_view.showGridLines = False
    return ws

# --- Übersicht
ws = sheet("Übersicht", "FindMyGear – Normalisierung des Produktkatalogs (M290)",
           "Quelle: Webshop_Produktkatalog_105_Artikel.xlsx. Ziel: Tabellenmodell gemäss finalem ER-Diagramm (Miro, Frame 5/6).")
info = [("Blatt", "Inhalt"),
        ("0NF_Ausgangsdaten", "Alle 105 Artikel in einer flachen Tabelle, nicht atomare Werte und Wiederholungsgruppe (rot markiert)"),
        ("1NF_Produkte / 1NF_Kompatibilitaet", "Atomare Werte, Wiederholungsgruppe aufgelöst, zusammengesetzter Schlüssel"),
        ("2NF", "Partielle Abhängigkeiten entfernt: kamera_objektiv nur noch mit Schlüssel + Hinweis; Subtypen abgespalten"),
        ("3NF", "Transitive Abhängigkeit Marke -> Land/Website entfernt: Tabelle marken"),
        ("T_<tabelle> (10 Blätter)", "Finale Tabellen = Importgrundlage (identisch mit daten/csv/*.csv und sql/data.sql)"),
        ("Schluessel", "Übersicht aller Primär- und Fremdschlüssel"),
        ("Normalisierungsschritte", "Dokumentation der einzelnen Schritte"),
        ("Datenqualitaet", "Gefundene Probleme, Bereinigungen und Ergänzungen"),
        ("Kontrolle", "Formeln: Anzahl Datensätze und Preissummen Original vs. normalisiert"),
        ("", ""), ("Legende", ""), ("gelb", "Primärschlüssel"), ("blau", "Fremdschlüssel"), ("rot", "Problem in dieser Normalform")]
for i, (a, b) in enumerate(info, 4):
    ws.cell(i, 1, a).font = Font(name=F, bold=(i == 4 or a == "Legende")); ws.cell(i, 2, b).font = B_FONT
ws["A17"].fill = PK_FILL; ws["A18"].fill = FK_FILL; ws["A19"].fill = RED_FILL
ws.column_dimensions["A"].width = 36; ws.column_dimensions["B"].width = 110

# --- 0NF
kam_by = {k["ProduktNr"]: k for k in kameras}
nf0 = []
for g, knr, marke, modell, typ, sensor, preis in kam_src:
    nf0.append([g, "Kamera", marke, modell, typ, sensor, None, None, None, preis, None])
for g, onr, marke, name, ansch, bw, licht, preis in obj_src:
    passend = ", ".join(f'{kam_by[x["KameraNr"]]["_marke"]} {kam_by[x["KameraNr"]]["_name"]}' for x in kamera_objektiv if x["ObjektivNr"] == g)
    nf0.append([g, "Objektiv", marke, name, None, None, ansch, f"{bw}, {licht}", None, preis, passend])
for g, znr, kat, marke, name, ansch, preis in zub_src:
    nf0.append([g, "Zubehör: " + kat, marke, name, None, None, ansch, None, None, preis, None])
cols0 = ["Nr", "Kategorie", "Marke", "Name", "Typ", "Sensorformat", "Anschluss", "Brennweite/Lichtstärke", "-", "Preis (CHF)", "Passende Kameras"]
ws = sheet("0NF_Ausgangsdaten", "0NF – unnormalisierte Ausgangsdaten",
           "Alle Artikel in einer Tabelle. Rot: nicht atomar (Anschluss, Brennweite/Lichtstärke, Kategorie) bzw. Wiederholungsgruppe (Passende Kameras).")
cols0.remove("-"); nf0 = [r[:8] + r[9:] for r in nf0]
write_table(ws, 4, "Produktkatalog (flach)", cols0, nf0, highlight=("Anschluss", "Brennweite/Lichtstärke", "Kategorie", "Passende Kameras"))
autosize(ws); ws.column_dimensions["J"].width = 90

# --- 1NF
nf1 = []
for p in produkte:
    g = p["ProduktNr"]; marke = marken_order[p["MarkenNr"] - 1]
    k = kam_by.get(g); o = next((x for x in objektive if x["ProduktNr"] == g), None); z = next((x for x in zubehoer if x["ProduktNr"] == g), None)
    a_sys, a_fmt = split_anschluss(o["_anschluss"]) if o else (None, None)
    nf1.append({"ProduktNr": g, "Kategorie": "Kamera" if k else ("Objektiv" if o else "Zubehör"), "Zubehoer_Art": z["Art"] if z else None,
                "Name": p["Name"], "Marke": marke, "Marke_Land": MARKEN_INFO[marke][0], "Marke_Website": MARKEN_INFO[marke][1],
                "Preis": p["Preis"], "Typ": k["Typ"] if k else None, "Sensorformat": k["Sensorformat"] if k else None,
                "Anschluss_System": a_sys, "Anschluss_Format": a_fmt,
                "Brennweite": o["Brennweite"] if o else None, "Lichtstaerke": o["Lichtstaerke"] if o else None,
                "Kompatibilitaet_Info": z["_anschluss"] if z else None})
cols1 = list(nf1[0].keys())
ws = sheet("1NF_Produkte", "1NF – atomare Werte",
           "Anschluss in System + Format getrennt, Brennweite/Lichtstärke getrennt, Kategorie und Zubehör-Art getrennt. Marke inkl. Land/Website (noch redundant!).")
write_table(ws, 4, "produkte_1nf", cols1, nf1, pk=("ProduktNr",), highlight=("Marke_Land", "Marke_Website"),
            note="Rot: wiederholt sich bei jedem Produkt derselben Marke -> transitive Abhängigkeit (wird in 3NF gelöst). Viele leere Felder je Kategorie -> Subtypen (2NF-Schritt).")
autosize(ws)

ko1 = []
for x in kamera_objektiv:
    k = kam_by[x["KameraNr"]]; o = next(y for y in objektive if y["ProduktNr"] == x["ObjektivNr"])
    ko1.append({"ObjektivNr": x["ObjektivNr"], "KameraNr": x["KameraNr"], "Objektiv_Name": o["_name"], "Objektiv_Anschluss": o["_anschluss"],
                "Kamera_Name": k["_name"], "Kamera_Marke": k["_marke"], "Hinweis": x["Hinweis"]})
ws = sheet("1NF_Kompatibilitaet", "1NF – Wiederholungsgruppe «Passende Kameras» aufgelöst",
           f"Eine Zeile pro Kombination Objektiv/Kamera ({len(ko1)} Zeilen). Schlüssel: (ObjektivNr, KameraNr).")
write_table(ws, 4, "kompatibilitaet_1nf", list(ko1[0].keys()), ko1, pk=("ObjektivNr", "KameraNr"),
            highlight=("Objektiv_Name", "Objektiv_Anschluss", "Kamera_Name", "Kamera_Marke"),
            note="Rot: hängt nur von EINEM Teil des Schlüssels ab (partielle Abhängigkeit) -> 2NF.")
autosize(ws)

# --- 2NF
ws = sheet("2NF", "2NF – partielle Abhängigkeiten entfernt",
           "kamera_objektiv enthält nur noch Schlüssel + Hinweis. Kategoriespezifische Attribute in Subtyp-Tabellen (PK = FK auf produkte, 1:1).")
p2 = [{"ProduktNr": r["ProduktNr"], "Name": r["Name"], "Preis": r["Preis"], "Marke": r["Marke"], "Marke_Land": r["Marke_Land"], "Marke_Website": r["Marke_Website"]} for r in nf1]
row = write_table(ws, 4, "produkte (2NF)", list(p2[0].keys()), p2, pk=("ProduktNr",), highlight=("Marke_Land", "Marke_Website"),
                  note="Rot: ProduktNr -> Marke -> Land/Website ist transitiv -> 3NF.")
row = write_table(ws, row, "kameras", ["ProduktNr", "Sensorformat", "Typ"], kameras, pk=("ProduktNr",))
row = write_table(ws, row, "objektive", ["ProduktNr", "Brennweite", "Lichtstaerke"], objektive, pk=("ProduktNr",))
row = write_table(ws, row, "zubehoer", ["ProduktNr", "Art"], zubehoer, pk=("ProduktNr",))
row = write_table(ws, row, "kamera_objektiv", ["KameraNr", "ObjektivNr", "Hinweis"], kamera_objektiv, pk=("KameraNr", "ObjektivNr"))
autosize(ws)

# --- 3NF
ws = sheet("3NF", "3NF – transitive Abhängigkeiten entfernt",
           "Marke wird eigene Tabelle marken; produkte verweist über MarkenNr (FK). Subtypen und kamera_objektiv unverändert aus 2NF.")
row = write_table(ws, 4, "marken", ["MarkenNr", "Name", "Land", "Website"], marken, pk=("MarkenNr",))
p3 = [{"ProduktNr": p["ProduktNr"], "Name": p["Name"], "Preis": p["Preis"], "MarkenNr": p["MarkenNr"]} for p in produkte]
row = write_table(ws, row, "produkte (3NF, Kernattribute)", ["ProduktNr", "Name", "Preis", "MarkenNr"], p3, pk=("ProduktNr",), fk=("MarkenNr",))
autosize(ws)

# --- Finale Tabellen
PKS = {"marken": ("MarkenNr",), "produkte": ("ProduktNr",), "kameras": ("ProduktNr",), "objektive": ("ProduktNr",), "zubehoer": ("ProduktNr",),
       "kamera_objektiv": ("KameraNr", "ObjektivNr"), "kunden": ("KundenNr",), "bestellungen": ("BestellNr",),
       "bestellpositionen": ("BestellNr", "ProduktNr"), "inventareintraege": ("InventarNr",)}
FKS = {"produkte": ("MarkenNr",), "kameras": ("ProduktNr",), "objektive": ("ProduktNr",), "zubehoer": ("ProduktNr",),
       "kamera_objektiv": ("KameraNr", "ObjektivNr"), "bestellungen": ("KundenNr",), "bestellpositionen": ("BestellNr", "ProduktNr"),
       "inventareintraege": ("KundenNr", "ProduktNr", "BestellNr")}
for name, cols, data in TABLES:
    ws = sheet(f"T_{name}", f"Finale Tabelle: {name}", f"{len(data)} Datensätze. Quelle: {QUELLE[name]}. Identisch mit daten/csv/{name}.csv")
    write_table(ws, 4, name, cols, data, pk=PKS[name], fk=FKS.get(name, ()))
    autosize(ws)
    ws.freeze_panes = "A6"

# --- Schlüssel
keys = [("marken", "MarkenNr", "PK", "", "AUTO_INCREMENT"),
        ("produkte", "ProduktNr", "PK", "", "AUTO_INCREMENT; 1-35 Kameras, 36-85 Objektive, 86-105 Zubehör (= Gesamt-Nr. aus Excel)"),
        ("produkte", "MarkenNr", "FK", "marken.MarkenNr", "n:1"),
        ("kameras", "ProduktNr", "PK + FK", "produkte.ProduktNr", "Subtyp 1:1"),
        ("objektive", "ProduktNr", "PK + FK", "produkte.ProduktNr", "Subtyp 1:1"),
        ("zubehoer", "ProduktNr", "PK + FK", "produkte.ProduktNr", "Subtyp 1:1"),
        ("kamera_objektiv", "KameraNr, ObjektivNr", "PK (zusammengesetzt)", "", "Zwischentabelle n:m"),
        ("kamera_objektiv", "KameraNr", "FK", "kameras.ProduktNr", ""),
        ("kamera_objektiv", "ObjektivNr", "FK", "objektive.ProduktNr", ""),
        ("kunden", "KundenNr", "PK", "", "AUTO_INCREMENT; Email UNIQUE"),
        ("bestellungen", "BestellNr", "PK", "", "AUTO_INCREMENT"),
        ("bestellungen", "KundenNr", "FK", "kunden.KundenNr", "n:1"),
        ("bestellpositionen", "BestellNr, ProduktNr", "PK (zusammengesetzt)", "", "Zwischentabelle n:m"),
        ("bestellpositionen", "BestellNr", "FK", "bestellungen.BestellNr", ""),
        ("bestellpositionen", "ProduktNr", "FK", "produkte.ProduktNr", ""),
        ("inventareintraege", "InventarNr", "PK", "", "AUTO_INCREMENT"),
        ("inventareintraege", "KundenNr", "FK", "kunden.KundenNr", ""),
        ("inventareintraege", "ProduktNr", "FK", "produkte.ProduktNr", ""),
        ("inventareintraege", "BestellNr", "FK (NULL erlaubt)", "bestellungen.BestellNr", "NULL = extern gekauft")]
ws = sheet("Schluessel", "Primär- und Fremdschlüssel", "Gemäss finalem Tabellenmodell (Miro, Frame 6)")
write_table(ws, 4, "Schlüsselübersicht", ["Tabelle", "Attribut", "Art", "Referenziert", "Bemerkung"], keys)
autosize(ws, 80)

# --- Normalisierungsschritte
steps = [("0NF", "Ausgangslage", "Drei Blätter (Kameras, Objektive, Accessoires) mit unterschiedlichen Spalten, eigene Nummerierung pro Blatt. Nicht atomar: «Sony E (Vollformat)», «Blitzschuh & 3.5mm Klinke». Wiederholungsgruppe: passende Kameras je Objektiv."),
         ("1NF", "Atomare Werte", "Anschluss in System und Format getrennt; eine Zeile pro Objektiv/Kamera-Kombination; durchgehender Schlüssel ProduktNr (= Gesamt-Nr. aus Excel), damit alle Produkte eindeutig sind."),
         ("2NF", "Partielle Abhängigkeiten", "In der Kompatibilitätstabelle hingen Objektiv- und Kameraname nur von einem Teil des Schlüssels ab -> entfernt, nur KameraNr, ObjektivNr, Hinweis bleiben. Kategoriespezifische Attribute (Sensorformat, Brennweite, Art …) in Subtyp-Tabellen kameras / objektive / zubehoer (keine leeren Spalten)."),
         ("3NF", "Transitive Abhängigkeiten", "ProduktNr -> Marke -> Land/Website. Marke als eigene Tabelle marken mit MarkenNr; produkte erhält FK MarkenNr. Bestellungen: Kundendaten nur über KundenNr, Lieferadresse bewusst in bestellungen (Adresse zum Bestellzeitpunkt, kann vom Kunden abweichen). Stückpreis in bestellpositionen bewusst gespeichert (Preis zum Bestellzeitpunkt)."),
         ("Final", "Abgleich mit ER-Diagramm", "10 Tabellen wie im finalen Tabellenmodell (Miro Frame 6): kunden, bestellungen, marken, produkte, kameras, objektive, zubehoer, bestellpositionen, kamera_objektiv, inventareintraege."),
         ("Anschluss", "Wo ist die Anschluss-Info?", "Das Modell hat keine Spalte «Anschluss». Die Information wird über die Zwischentabelle kamera_objektiv abgebildet und zusätzlich im Feld produkte.Beschreibung als Text erhalten (keine Daten gelöscht).")]
ws = sheet("Normalisierungsschritte", "Dokumentation der Normalisierungsschritte", "")
write_table(ws, 4, "Schritte", ["Form", "Thema", "Beschreibung"], steps)
ws.column_dimensions["A"].width = 12; ws.column_dimensions["B"].width = 28; ws.column_dimensions["C"].width = 140
for r in ws.iter_rows(min_row=6): r[2].alignment = Alignment(wrap_text=True, vertical="top")

# --- Datenqualität
dq = [("Nummerierung", "KameraNr/ObjektivNr/ZubehörNr beginnen je Blatt bei 1 -> nicht eindeutig über alle Produkte", "Gesamt-Nr. (1-105) als ProduktNr übernommen"),
      ("Spaltennamen", "«Lichtstärke», «Preis (CHF)» mit Umlaut/Leerzeichen/Klammern", "SQL-taugliche Namen: Lichtstaerke, Preis (Währung CHF dokumentiert)"),
      ("Nicht atomar", "Anschluss «Sony E (Vollformat)», Zubehör «Blitzschuh (Cold Shoe) & 3.5mm Klinke»", "Objektive: System/Format für Kompatibilität ausgewertet; Zubehör-Info als Text in Beschreibung (kein Modell-Attribut vorgesehen)"),
      ("Gleiche Namen", "Sigma 18-50mm DC DN (Sony E / Canon RF-S), Sigma 24-70mm II Art (Sony E / L-Mount), Tamron 28-75mm G2 (Sony E / Nikon Z)", "Bewusst getrennte Produkte (anderes Bajonett, anderer Preis); keine Duplikate"),
      ("Fehlende Daten", "Kein Bajonett bei Kameras angegeben", "Nach Herstellerangaben ergänzt (nur für kamera_objektiv verwendet, in Beschreibung vermerkt)"),
      ("Fehlende Daten", "Keine Marken-Infos (Land, Website), kein Lagerbestand, keine Beschreibung, keine Bilder", "Land/Website ergänzt (Website leer, wo nicht sicher); Lagerbestand = Testdaten; Beschreibung aus vorhandenen Attributen zusammengesetzt; Bilder = SVG-Platzhalter, ersetzbar"),
      ("Sonderzeichen", "Røde, K&F Concept, Anführungszeichen in 1/4\"-Zoll", "Datenbank in utf8mb4; Ausgabe in PHP mit htmlspecialchars()"),
      ("Lichtstärke", "Format uneinheitlich (f/4.0 vs. f/4.5-6.3)", "Unverändert übernommen (Originalwerte, keine Erfindung)"),
      ("Übersichtsblatt", "Original enthält Formeln (Anzahl, Min, Max)", "Nicht übernommen (berechenbar per SQL); Kontrollformeln im Blatt «Kontrolle»"),
      ("Kunden/Bestellungen", "Im Excel nicht vorhanden", "Testdaten (5 Kunden, 6 Bestellungen, 8 Inventareinträge) für Test Cases; Passwort aller Testkunden: Test1234! (gehasht gespeichert)")]
ws = sheet("Datenqualitaet", "Datenqualitätsprobleme und Bereinigungen", "Nichts wurde gelöscht; Ergänzungen sind markiert.")
write_table(ws, 4, "Probleme", ["Bereich", "Problem", "Massnahme"], dq)
ws.column_dimensions["A"].width = 20; ws.column_dimensions["B"].width = 80; ws.column_dimensions["C"].width = 90
for r in ws.iter_rows(min_row=6):
    for c in r: c.alignment = Alignment(wrap_text=True, vertical="top")

# --- Kontrolle (Formeln)
ws = sheet("Kontrolle", "Kontrolle: Original vs. normalisiert", "Formeln zählen Datensätze und summieren Preise in den finalen Tabellen. Abweichung muss 0 sein.")
n = {name: len(data) for name, _, data in TABLES}
hdr = ["Prüfung", "Original (Excel)", "Normalisiert (Formel)", "Abweichung"]
for j, h in enumerate(hdr, 1):
    c = ws.cell(4, j, h); c.font, c.fill = H_FONT, H_FILL
ctl = [("Anzahl Kameras", 35, f"=COUNT(T_kameras!A6:A{5+n['kameras']})"),
       ("Anzahl Objektive", 50, f"=COUNT(T_objektive!A6:A{5+n['objektive']})"),
       ("Anzahl Zubehör", 20, f"=COUNT(T_zubehoer!A6:A{5+n['zubehoer']})"),
       ("Anzahl Produkte total", 105, f"=COUNT(T_produkte!A6:A{5+n['produkte']})"),
       ("Summe Preise (CHF)", sum(r[6] for r in kam_src) + sum(r[7] for r in obj_src) + sum(r[6] for r in zub_src), f"=SUM(T_produkte!D6:D{5+n['produkte']})"),
       ("Anzahl Marken", len(marken_order), f"=COUNT(T_marken!A6:A{5+n['marken']})")]
for i, (lbl, orig, f_) in enumerate(ctl, 5):
    ws.cell(i, 1, lbl).font = B_FONT
    c = ws.cell(i, 2, orig); c.font = Font(name=F, color="0000FF")
    c.comment = Comment("Wert aus Original-Excel Webshop_Produktkatalog_105_Artikel.xlsx", "FindMyGear")
    ws.cell(i, 3, f_).font = B_FONT
    ws.cell(i, 4, f"=C{i}-B{i}").font = B_FONT
    for j in (2, 3, 4): ws.cell(i, j).number_format = '#,##0'
ws.column_dimensions["A"].width = 28
for col in "BCD": ws.column_dimensions[col].width = 22

for w in wb.worksheets:
    for row in w.iter_rows():
        for c in row:
            if c.font and c.font.name != F:
                c.font = Font(name=F, bold=c.font.bold, italic=c.font.italic, size=c.font.size, color=c.font.color)

os.makedirs(f"{REPO}/daten", exist_ok=True)
wb.save(f"{REPO}/daten/Normalisierung_FindMyGear.xlsx")
print({name: len(d) for name, _, d in TABLES})
