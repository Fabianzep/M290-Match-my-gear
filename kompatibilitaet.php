<?php
/**
 * Kompatibilitäts-Check – die Kernidee von FindMyGear.
 * a) Kamera wählen -> passende Objektive (n:m über kamera_objektiv)
 * b) Kunde wählen  -> Kameras aus seinem Inventar -> passende Objektive, die er noch nicht besitzt
 * Zusätzlich: Kombination hinzufügen (INSERT) oder entfernen (DELETE).
 */
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/layout.php';

// --- Kombination hinzufügen / entfernen
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $kamera = int_param($_POST, 'kamera');
    $objektiv = int_param($_POST, 'objektiv');
    if (($_POST['aktion'] ?? '') === 'hinzufuegen' && $kamera && $objektiv) {
        $hinweis = mb_substr(post_text('hinweis'), 0, 100);
        try {
            query('INSERT INTO kamera_objektiv (KameraNr, ObjektivNr, Hinweis) VALUES (:k, :o, :h)',
                  ['k' => $kamera, 'o' => $objektiv, 'h' => $hinweis === '' ? null : $hinweis]);
            flash('Kombination wurde hinzugefügt.');
        } catch (PDOException $e) {
            flash('Kombination existiert bereits oder ist ungültig.', 'error');
        }
    } elseif (($_POST['aktion'] ?? '') === 'entfernen' && $kamera && $objektiv) {
        query('DELETE FROM kamera_objektiv WHERE KameraNr = :k AND ObjektivNr = :o', ['k' => $kamera, 'o' => $objektiv]);
        flash('Kombination wurde entfernt.');
    }
    redirect('kompatibilitaet.php?kamera=' . (int)$kamera);
}

$kameraNr = int_param($_GET, 'kamera');
$kundenNr = int_param($_GET, 'kunde');

$kameras = query(
    'SELECT p.ProduktNr, p.Name, m.Name AS Marke, k.Sensorformat
       FROM kameras AS k
       JOIN produkte AS p ON p.ProduktNr = k.ProduktNr
       JOIN marken   AS m ON m.MarkenNr  = p.MarkenNr
      ORDER BY m.Name, p.Name'
)->fetchAll();
$kunden = query('SELECT KundenNr, Vorname, Nachname FROM kunden ORDER BY Nachname, Vorname')->fetchAll();

// a) Objektive zur gewählten Kamera
$objektive = [];
$kamera = null;
if ($kameraNr) {
    foreach ($kameras as $k) {
        if ((int)$k['ProduktNr'] === $kameraNr) $kamera = $k;
    }
    $objektive = query(
        'SELECT p.ProduktNr, p.Name, p.Preis, p.Lagerbestand, m.Name AS Marke, o.Brennweite, o.Lichtstaerke, ko.Hinweis
           FROM kamera_objektiv AS ko
           JOIN objektive AS o ON o.ProduktNr = ko.ObjektivNr
           JOIN produkte  AS p ON p.ProduktNr = o.ProduktNr
           JOIN marken    AS m ON m.MarkenNr  = p.MarkenNr
          WHERE ko.KameraNr = :k
          ORDER BY p.Preis',
        ['k' => $kameraNr]
    )->fetchAll();
    // Objektive, die noch nicht verknüpft sind (für das Hinzufügen-Formular)
    $nichtVerknuepft = query(
        'SELECT p.ProduktNr, p.Name, m.Name AS Marke
           FROM objektive AS o
           JOIN produkte  AS p ON p.ProduktNr = o.ProduktNr
           JOIN marken    AS m ON m.MarkenNr  = p.MarkenNr
          WHERE o.ProduktNr NOT IN (SELECT ObjektivNr FROM kamera_objektiv WHERE KameraNr = :k)
          ORDER BY m.Name, p.Name',
        ['k' => $kameraNr]
    )->fetchAll();
}

// b) Empfehlungen für einen Kunden anhand seines Inventars
$kundenKameras = [];
$empfehlungen = [];
if ($kundenNr) {
    $kundenKameras = query(
        'SELECT p.ProduktNr, p.Name, m.Name AS Marke, i.Zustand, i.Herkunft
           FROM inventareintraege AS i
           JOIN kameras  AS k ON k.ProduktNr = i.ProduktNr
           JOIN produkte AS p ON p.ProduktNr = k.ProduktNr
           JOIN marken   AS m ON m.MarkenNr  = p.MarkenNr
          WHERE i.KundenNr = :kunde',
        ['kunde' => $kundenNr]
    )->fetchAll();
    $empfehlungen = query(
        'SELECT DISTINCT p.ProduktNr, p.Name, p.Preis, m.Name AS Marke, o.Brennweite, o.Lichtstaerke,
                kp.Name AS FuerKamera, ko.Hinweis
           FROM inventareintraege AS i
           JOIN kamera_objektiv AS ko ON ko.KameraNr = i.ProduktNr
           JOIN objektive AS o  ON o.ProduktNr  = ko.ObjektivNr
           JOIN produkte  AS p  ON p.ProduktNr  = o.ProduktNr
           JOIN marken    AS m  ON m.MarkenNr   = p.MarkenNr
           JOIN produkte  AS kp ON kp.ProduktNr = i.ProduktNr
          WHERE i.KundenNr = :kunde1
            AND p.imSortiment = TRUE
            AND p.ProduktNr NOT IN (SELECT ProduktNr FROM inventareintraege WHERE KundenNr = :kunde2)
          ORDER BY kp.Name, p.Preis',
        ['kunde1' => $kundenNr, 'kunde2' => $kundenNr]
    )->fetchAll();
}

layout_start('Kompatibilitäts-Check', 'kompatibilitaet.php');
?>
<h1>Kompatibilitäts-Check</h1>
<p>Wähle eine Kamera oder einen Kunden. FindMyGear zeigt dir alle Objektive, die an das Bajonett passen.</p>

<div class="two-col">
  <form class="panel" method="get">
    <h2>Nach Kamera</h2>
    <label for="kamera">Kamera</label>
    <select id="kamera" name="kamera" class="js-autosubmit">
      <option value="">– Kamera wählen –</option>
      <?php foreach ($kameras as $k): ?>
        <option value="<?= e($k['ProduktNr']) ?>"<?= $kameraNr === (int)$k['ProduktNr'] ? ' selected' : '' ?>><?= e($k['Marke'] . ' ' . $k['Name'] . ' (' . $k['Sensorformat'] . ')') ?></option>
      <?php endforeach; ?>
    </select>
    <noscript><button class="btn" type="submit">Anzeigen</button></noscript>
  </form>
  <form class="panel" method="get">
    <h2>Nach Kunde (Inventar)</h2>
    <label for="kunde">Kunde</label>
    <select id="kunde" name="kunde" class="js-autosubmit">
      <option value="">– Kunde wählen –</option>
      <?php foreach ($kunden as $k): ?>
        <option value="<?= e($k['KundenNr']) ?>"<?= $kundenNr === (int)$k['KundenNr'] ? ' selected' : '' ?>><?= e($k['Vorname'] . ' ' . $k['Nachname']) ?></option>
      <?php endforeach; ?>
    </select>
    <noscript><button class="btn" type="submit">Anzeigen</button></noscript>
  </form>
</div>

<?php if ($kameraNr && $kamera): ?>
<section>
  <h2><?= count($objektive) ?> passende Objektive für <?= e($kamera['Marke'] . ' ' . $kamera['Name']) ?></h2>
  <?php if (!$objektive): ?>
    <p class="empty">Für diese Kamera sind noch keine Objektive hinterlegt.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th scope="col">Marke</th><th scope="col">Objektiv</th><th scope="col">Brennweite</th><th scope="col">Lichtstärke</th><th scope="col">Hinweis</th><th scope="col" class="num">Preis</th><th scope="col">Aktion</th></tr></thead>
      <tbody>
      <?php foreach ($objektive as $o): ?>
        <tr>
          <td><?= e($o['Marke']) ?></td>
          <td><a href="produkt.php?id=<?= e($o['ProduktNr']) ?>"><?= e($o['Name']) ?></a></td>
          <td><?= e($o['Brennweite']) ?></td>
          <td><?= e($o['Lichtstaerke']) ?></td>
          <td><?= e($o['Hinweis']) ?></td>
          <td class="num"><?= e(chf($o['Preis'])) ?></td>
          <td>
            <form method="post" class="inline js-confirm" data-confirm="Kombination entfernen?">
              <?= csrf_field() ?>
              <input type="hidden" name="aktion" value="entfernen">
              <input type="hidden" name="kamera" value="<?= e($kameraNr) ?>">
              <input type="hidden" name="objektiv" value="<?= e($o['ProduktNr']) ?>">
              <button type="submit" class="link danger">Entfernen</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <form method="post" class="panel inline-form">
    <h3>Kombination hinzufügen</h3>
    <?= csrf_field() ?>
    <input type="hidden" name="aktion" value="hinzufuegen">
    <input type="hidden" name="kamera" value="<?= e($kameraNr) ?>">
    <label for="objektiv">Objektiv</label>
    <select id="objektiv" name="objektiv" required>
      <option value="">– Objektiv wählen –</option>
      <?php foreach ($nichtVerknuepft as $o): ?>
        <option value="<?= e($o['ProduktNr']) ?>"><?= e($o['Marke'] . ' ' . $o['Name']) ?></option>
      <?php endforeach; ?>
    </select>
    <label for="hinweis">Hinweis</label>
    <input id="hinweis" name="hinweis" maxlength="100" placeholder="z. B. passt mit Adapter">
    <button class="btn" type="submit">Hinzufügen</button>
  </form>
</section>
<?php endif; ?>

<?php if ($kundenNr): ?>
<section>
  <h2>Kameras im Inventar</h2>
  <?php if (!$kundenKameras): ?>
    <p class="empty">Dieser Kunde hat keine Kamera im Inventar hinterlegt.</p>
  <?php else: ?>
    <ul class="pills">
      <?php foreach ($kundenKameras as $k): ?>
        <li><a href="kompatibilitaet.php?kamera=<?= e($k['ProduktNr']) ?>"><?= e($k['Marke'] . ' ' . $k['Name']) ?></a> <span class="muted">(<?= e($k['Herkunft']) ?>, <?= e($k['Zustand']) ?>)</span></li>
      <?php endforeach; ?>
    </ul>
    <h2><?= count($empfehlungen) ?> Empfehlungen (noch nicht im Besitz)</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th scope="col">Für Kamera</th><th scope="col">Marke</th><th scope="col">Objektiv</th><th scope="col">Brennweite / Lichtstärke</th><th scope="col">Hinweis</th><th scope="col" class="num">Preis</th></tr></thead>
        <tbody>
        <?php foreach ($empfehlungen as $o): ?>
          <tr>
            <td><?= e($o['FuerKamera']) ?></td>
            <td><?= e($o['Marke']) ?></td>
            <td><a href="produkt.php?id=<?= e($o['ProduktNr']) ?>"><?= e($o['Name']) ?></a></td>
            <td><?= e($o['Brennweite'] . ' ' . $o['Lichtstaerke']) ?></td>
            <td><?= e($o['Hinweis']) ?></td>
            <td class="num"><?= e(chf($o['Preis'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php layout_end();
