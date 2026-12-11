<?php
/**
 * Produktdatenbank: alle Produkte in einer Tabelle (READ), mit Suche.
 * JOIN auf marken, LEFT JOIN auf die drei Subtypen, um Kategorie und Details anzuzeigen.
 */
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/layout.php';

$suche = trim((string)($_GET['q'] ?? ''));

$sql = "SELECT p.ProduktNr, p.Name, p.Preis, p.Lagerbestand, p.Bild, p.imSortiment,
               m.Name AS Marke,
               CASE WHEN k.ProduktNr IS NOT NULL THEN 'Kamera'
                    WHEN o.ProduktNr IS NOT NULL THEN 'Objektiv'
                    ELSE 'Zubehör' END AS Kategorie,
               k.Sensorformat, k.Typ, o.Brennweite, o.Lichtstaerke, z.Art
          FROM produkte AS p
          JOIN marken         AS m ON m.MarkenNr  = p.MarkenNr
          LEFT JOIN kameras   AS k ON k.ProduktNr = p.ProduktNr
          LEFT JOIN objektive AS o ON o.ProduktNr = p.ProduktNr
          LEFT JOIN zubehoer  AS z ON z.ProduktNr = p.ProduktNr";
$params = [];
if ($suche !== '') {
    $sql .= ' WHERE p.Name LIKE :q1 OR m.Name LIKE :q2';
    $params['q1'] = $params['q2'] = '%' . $suche . '%';
}
$sql .= ' ORDER BY p.ProduktNr';

$produkte = query($sql, $params)->fetchAll();

/** Kurzinfo je nach Kategorie (Sensorformat, Brennweite/Lichtstärke oder Art). */
function details(array $p): string
{
    if ($p['Kategorie'] === 'Kamera')   return $p['Sensorformat'] . ', ' . $p['Typ'];
    if ($p['Kategorie'] === 'Objektiv') return $p['Brennweite'] . ' ' . $p['Lichtstaerke'];
    return (string)$p['Art'];
}

layout_start('Produkte', 'index.php');
?>
<h1>Produktdatenbank</h1>

<form class="toolbar" method="get" action="index.php">
  <a class="btn" href="produkt_bearbeiten.php">+ Neues Produkt</a>
  <label for="q">Suchen</label>
  <input id="q" type="search" name="q" value="<?= e($suche) ?>" placeholder="z. B. Sony, 24-70">
  <button class="btn btn-light" type="submit">Suchen</button>
  <?php if ($suche !== ''): ?><a href="index.php">Suche zurücksetzen</a><?php endif; ?>
</form>

<p><?= count($produkte) ?> Produkte</p>

<?php if (!$produkte): ?>
  <p>Keine Produkte gefunden.</p>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th scope="col">Bild</th><th scope="col">Nr</th><th scope="col">Produkt</th><th scope="col">Marke</th>
        <th scope="col">Kategorie</th><th scope="col">Details</th><th scope="col" class="num">Preis</th>
        <th scope="col" class="num">Lager</th><th scope="col">Status</th><th scope="col">Aktionen</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($produkte as $p): ?>
      <tr>
        <td><img class="thumb" src="<?= e(produkt_bild($p['Bild'])) ?>" alt="" width="40" height="40" loading="lazy"></td>
        <td><?= e($p['ProduktNr']) ?></td>
        <td><?= e($p['Name']) ?></td>
        <td><?= e($p['Marke']) ?></td>
        <td><?= e($p['Kategorie']) ?></td>
        <td><?= e(details($p)) ?></td>
        <td class="num"><?= e(chf($p['Preis'])) ?></td>
        <td class="num"><?= e($p['Lagerbestand']) ?></td>
        <td class="nowrap"><?= $p['imSortiment'] ? 'im Sortiment' : 'ausgelistet' ?></td>
        <td class="actions">
          <a href="produkt_bearbeiten.php?id=<?= e($p['ProduktNr']) ?>">Bearbeiten</a>
          <form method="post" action="produkt_loeschen.php" class="js-confirm" data-confirm="Produkt «<?= e($p['Name']) ?>» wirklich löschen?">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($p['ProduktNr']) ?>">
            <button type="submit" class="btn btn-danger">Löschen</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php layout_end();
