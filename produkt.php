<?php
/** Produktdetail inkl. Subtyp-Attributen und kompatiblen Kameras/Objektiven (JOIN über kamera_objektiv). */
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/layout.php';

$id = int_param($_GET, 'id');
$p = $id === null ? false : query(
    'SELECT p.*, m.Name AS Marke, m.Land, m.Website,
            k.Sensorformat, k.Typ, o.Brennweite, o.Lichtstaerke, z.Art
       FROM produkte AS p
       JOIN marken         AS m ON m.MarkenNr  = p.MarkenNr
       LEFT JOIN kameras   AS k ON k.ProduktNr = p.ProduktNr
       LEFT JOIN objektive AS o ON o.ProduktNr = p.ProduktNr
       LEFT JOIN zubehoer  AS z ON z.ProduktNr = p.ProduktNr
      WHERE p.ProduktNr = :id',
    ['id' => $id]
)->fetch();

if (!$p) {
    http_response_code(404);
    layout_start('Produkt nicht gefunden');
    echo '<h1>Produkt nicht gefunden</h1><p><a href="produkte.php">Zurück zur Übersicht</a></p>';
    layout_end();
    exit;
}

$passend = [];
if ($p['Sensorformat'] !== null) {
    // Kamera: welche Objektive passen?
    $passend = query(
        'SELECT p.ProduktNr, p.Name, p.Preis, m.Name AS Marke, o.Brennweite, o.Lichtstaerke, ko.Hinweis
           FROM kamera_objektiv AS ko
           JOIN objektive AS o ON o.ProduktNr = ko.ObjektivNr
           JOIN produkte  AS p ON p.ProduktNr = o.ProduktNr
           JOIN marken    AS m ON m.MarkenNr  = p.MarkenNr
          WHERE ko.KameraNr = :id AND p.imSortiment = TRUE
          ORDER BY p.Preis',
        ['id' => $id]
    )->fetchAll();
} elseif ($p['Brennweite'] !== null) {
    // Objektiv: an welche Kameras passt es?
    $passend = query(
        'SELECT p.ProduktNr, p.Name, p.Preis, m.Name AS Marke, k.Sensorformat, ko.Hinweis
           FROM kamera_objektiv AS ko
           JOIN kameras  AS k ON k.ProduktNr = ko.KameraNr
           JOIN produkte AS p ON p.ProduktNr = k.ProduktNr
           JOIN marken   AS m ON m.MarkenNr  = p.MarkenNr
          WHERE ko.ObjektivNr = :id AND p.imSortiment = TRUE
          ORDER BY m.Name, p.Name',
        ['id' => $id]
    )->fetchAll();
}

layout_start($p['Marke'] . ' ' . $p['Name'], 'produkte.php');
?>
<p><a href="produkte.php">← Zurück zur Übersicht</a></p>
<article class="detail">
  <img src="<?= e(produkt_bild($p['Bild'])) ?>" alt="<?= e($p['Marke'] . ' ' . $p['Name']) ?>" width="400" height="400">
  <div>
    <p class="muted"><?= e($p['Marke']) ?><?= $p['Land'] ? ' · ' . e($p['Land']) : '' ?></p>
    <h1><?= e($p['Name']) ?></h1>
    <p class="price big"><?= e(chf($p['Preis'])) ?></p>
    <p><?= e($p['Beschreibung']) ?></p>
    <dl class="facts">
      <dt>Produkt-Nr.</dt><dd><?= e($p['ProduktNr']) ?></dd>
      <?php if ($p['Sensorformat'] !== null): ?>
        <dt>Kategorie</dt><dd>Kamera</dd>
        <dt>Typ</dt><dd><?= e($p['Typ']) ?></dd>
        <dt>Sensorformat</dt><dd><?= e($p['Sensorformat']) ?></dd>
      <?php elseif ($p['Brennweite'] !== null): ?>
        <dt>Kategorie</dt><dd>Objektiv</dd>
        <dt>Brennweite</dt><dd><?= e($p['Brennweite']) ?></dd>
        <dt>Lichtstärke</dt><dd><?= e($p['Lichtstaerke']) ?></dd>
      <?php else: ?>
        <dt>Kategorie</dt><dd>Zubehör · <?= e($p['Art']) ?></dd>
      <?php endif; ?>
      <dt>Lagerbestand</dt><dd><?= (int)$p['Lagerbestand'] > 0 ? e($p['Lagerbestand']) . ' Stück' : 'ausverkauft' ?></dd>
      <dt>Im Sortiment</dt><dd><?= $p['imSortiment'] ? 'ja' : 'nein' ?></dd>
    </dl>
    <p class="actions"><a class="btn" href="produkt_bearbeiten.php?id=<?= e($p['ProduktNr']) ?>">Bearbeiten</a></p>
  </div>
</article>

<?php if ($p['Sensorformat'] !== null || $p['Brennweite'] !== null): ?>
<section>
  <h2><?= $p['Sensorformat'] !== null ? 'Passende Objektive' : 'Passt an diese Kameras' ?> (<?= count($passend) ?>)</h2>
  <?php if (!$passend): ?>
    <p class="empty">Keine kompatiblen Produkte im Sortiment.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th scope="col">Marke</th><th scope="col">Name</th><th scope="col"><?= $p['Sensorformat'] !== null ? 'Brennweite / Lichtstärke' : 'Sensorformat' ?></th><th scope="col">Hinweis</th><th scope="col" class="num">Preis</th></tr></thead>
      <tbody>
      <?php foreach ($passend as $x): ?>
        <tr>
          <td><?= e($x['Marke']) ?></td>
          <td><a href="produkt.php?id=<?= e($x['ProduktNr']) ?>"><?= e($x['Name']) ?></a></td>
          <td><?= isset($x['Brennweite']) ? e($x['Brennweite'] . ' ' . $x['Lichtstaerke']) : e($x['Sensorformat']) ?></td>
          <td><?= e($x['Hinweis']) ?></td>
          <td class="num"><?= e(chf($x['Preis'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php layout_end();
