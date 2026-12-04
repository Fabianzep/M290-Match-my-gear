<?php
/**
 * Produktübersicht mit Suche, Filter und Sortierung.
 * JOIN auf marken, LEFT JOIN auf die drei Subtypen, um die Kategorie zu bestimmen.
 */
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/layout.php';

$suche     = trim((string)($_GET['q'] ?? ''));
$kategorie = (string)($_GET['kategorie'] ?? '');
$markenNr  = int_param($_GET, 'marke');
$sort      = (string)($_GET['sort'] ?? 'name');
$alle      = isset($_GET['alle']);   // auch Produkte, die nicht mehr im Sortiment sind

// Sortierung nur über eine feste Liste (Whitelist) – nie Benutzereingaben direkt ins SQL
$sortierungen = [
    'name'       => 'p.Name ASC',
    'preis_auf'  => 'p.Preis ASC',
    'preis_ab'   => 'p.Preis DESC',
    'marke'      => 'm.Name ASC, p.Name ASC',
    'nr'         => 'p.ProduktNr ASC',
];
$orderBy = $sortierungen[$sort] ?? $sortierungen['name'];

$sql = "SELECT p.ProduktNr, p.Name, p.Preis, p.Lagerbestand, p.Bild, p.imSortiment,
               m.Name AS Marke,
               CASE WHEN k.ProduktNr IS NOT NULL THEN 'Kamera'
                    WHEN o.ProduktNr IS NOT NULL THEN 'Objektiv'
                    ELSE 'Zubehör' END AS Kategorie,
               z.Art
          FROM produkte AS p
          JOIN marken         AS m ON m.MarkenNr  = p.MarkenNr
          LEFT JOIN kameras   AS k ON k.ProduktNr = p.ProduktNr
          LEFT JOIN objektive AS o ON o.ProduktNr = p.ProduktNr
          LEFT JOIN zubehoer  AS z ON z.ProduktNr = p.ProduktNr
         WHERE 1 = 1";
$params = [];
if (!$alle) {
    $sql .= ' AND p.imSortiment = TRUE';
}
if ($suche !== '') {
    $sql .= ' AND (p.Name LIKE :q1 OR m.Name LIKE :q2 OR p.Beschreibung LIKE :q3)';
    $params['q1'] = $params['q2'] = $params['q3'] = '%' . $suche . '%';
}
if ($kategorie === 'kamera')   { $sql .= ' AND k.ProduktNr IS NOT NULL'; }
if ($kategorie === 'objektiv') { $sql .= ' AND o.ProduktNr IS NOT NULL'; }
if ($kategorie === 'zubehoer') { $sql .= ' AND z.ProduktNr IS NOT NULL'; }
if ($markenNr !== null) {
    $sql .= ' AND p.MarkenNr = :marke';
    $params['marke'] = $markenNr;
}
$sql .= " ORDER BY $orderBy";

$produkte = query($sql, $params)->fetchAll();
$marken   = query('SELECT MarkenNr, Name FROM marken ORDER BY Name')->fetchAll();

layout_start('Produkte', 'produkte.php');
?>
<div class="page-head">
  <h1>Produkte</h1>
  <a class="btn" href="produkt_bearbeiten.php">+ Neues Produkt</a>
</div>

<form class="filter" method="get" action="produkte.php">
  <label>Suche
    <input type="search" name="q" value="<?= e($suche) ?>" placeholder="z. B. 24-70, Sony, Stativ">
  </label>
  <label>Kategorie
    <select name="kategorie">
      <option value="">Alle</option>
      <?php foreach (['kamera' => 'Kameras', 'objektiv' => 'Objektive', 'zubehoer' => 'Zubehör'] as $v => $l): ?>
        <option value="<?= e($v) ?>"<?= $kategorie === $v ? ' selected' : '' ?>><?= e($l) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Marke
    <select name="marke">
      <option value="">Alle</option>
      <?php foreach ($marken as $m): ?>
        <option value="<?= e($m['MarkenNr']) ?>"<?= $markenNr === (int)$m['MarkenNr'] ? ' selected' : '' ?>><?= e($m['Name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Sortieren
    <select name="sort">
      <?php foreach (['name' => 'Name A–Z', 'preis_auf' => 'Preis aufsteigend', 'preis_ab' => 'Preis absteigend', 'marke' => 'Marke', 'nr' => 'Produkt-Nr.'] as $v => $l): ?>
        <option value="<?= e($v) ?>"<?= $sort === $v ? ' selected' : '' ?>><?= e($l) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label class="check"><input type="checkbox" name="alle" value="1"<?= $alle ? ' checked' : '' ?>> auch ausgelistete</label>
  <button class="btn" type="submit">Anwenden</button>
  <a class="btn btn-ghost" href="produkte.php">Zurücksetzen</a>
</form>

<p class="muted"><?= count($produkte) ?> Produkt(e) gefunden</p>

<?php if (!$produkte): ?>
  <p class="empty">Keine Produkte gefunden. Passe die Suche oder die Filter an.</p>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th scope="col">Bild</th><th scope="col">Nr.</th><th scope="col">Marke</th><th scope="col">Name</th>
          <th scope="col">Kategorie</th><th scope="col" class="num">Preis</th><th scope="col" class="num">Lager</th><th scope="col">Aktionen</th></tr>
    </thead>
    <tbody>
    <?php foreach ($produkte as $p): ?>
      <tr<?= $p['imSortiment'] ? '' : ' class="inactive"' ?>>
        <td><img class="thumb" src="<?= e(produkt_bild($p['Bild'])) ?>" alt="" width="56" height="56" loading="lazy"></td>
        <td><?= e($p['ProduktNr']) ?></td>
        <td><?= e($p['Marke']) ?></td>
        <td><a href="produkt.php?id=<?= e($p['ProduktNr']) ?>"><?= e($p['Name']) ?></a><?= $p['imSortiment'] ? '' : ' <span class="badge">ausgelistet</span>' ?></td>
        <td><?= e($p['Kategorie']) ?><?= $p['Art'] ? ' · ' . e($p['Art']) : '' ?></td>
        <td class="num"><?= e(chf($p['Preis'])) ?></td>
        <td class="num<?= (int)$p['Lagerbestand'] === 0 ? ' warn' : '' ?>"><?= e($p['Lagerbestand']) ?></td>
        <td class="actions">
          <a href="produkt_bearbeiten.php?id=<?= e($p['ProduktNr']) ?>">Bearbeiten</a>
          <form method="post" action="produkt_loeschen.php" class="inline js-confirm" data-confirm="Produkt «<?= e($p['Name']) ?>» wirklich löschen?">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($p['ProduktNr']) ?>">
            <button type="submit" class="link danger">Löschen</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php layout_end();
