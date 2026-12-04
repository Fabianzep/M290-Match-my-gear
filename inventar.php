<?php
/**
 * Inventar der Kunden: welche Ausrüstung besitzt wer? (JOIN kunden, produkte, marken; LEFT JOIN bestellungen)
 * Eintrag hinzufügen (INSERT) und löschen (DELETE).
 */
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aktion = $_POST['aktion'] ?? '';
    $kunde = int_param($_POST, 'kunde');
    if ($aktion === 'loeschen') {
        query('DELETE FROM inventareintraege WHERE InventarNr = :id', ['id' => int_param($_POST, 'id')]);
        flash('Inventareintrag wurde gelöscht.');
    } elseif ($aktion === 'hinzufuegen') {
        $produkt = int_param($_POST, 'produkt');
        $kaufdatum = post_text('kaufdatum');
        $zustand = post_text('zustand');
        $serien = mb_substr(post_text('seriennummer'), 0, 60);
        $datumOk = $kaufdatum === '' || (DateTime::createFromFormat('Y-m-d', $kaufdatum) && $kaufdatum <= date('Y-m-d'));
        if (!$kunde || !$produkt || !$datumOk || !in_array($zustand, ['neu', 'sehr gut', 'gut', 'gebraucht', 'defekt'], true)) {
            flash('Bitte Kunde, Produkt, Zustand und ein gültiges Kaufdatum (nicht in der Zukunft) angeben.', 'error');
        } else {
            try {
                query('INSERT INTO inventareintraege (KundenNr, ProduktNr, BestellNr, Seriennummer, Kaufdatum, Herkunft, Zustand)
                       VALUES (:k, :p, NULL, :s, :d, :h, :z)',
                      ['k' => $kunde, 'p' => $produkt, 's' => $serien === '' ? null : $serien,
                       'd' => $kaufdatum === '' ? null : $kaufdatum, 'h' => 'extern', 'z' => $zustand]);
                flash('Ausrüstung wurde zum Inventar hinzugefügt.');
            } catch (PDOException $e) {
                flash('Kunde oder Produkt existiert nicht.', 'error');
            }
        }
    }
    redirect('inventar.php' . ($kunde ? '?kunde=' . $kunde : ''));
}

$kundenNr = int_param($_GET, 'kunde');
$sql = "SELECT i.InventarNr, i.Seriennummer, i.Kaufdatum, i.Herkunft, i.Zustand, i.BestellNr,
               ku.KundenNr, ku.Vorname, ku.Nachname, p.ProduktNr, p.Name AS Produkt, m.Name AS Marke
          FROM inventareintraege AS i
          JOIN kunden   AS ku ON ku.KundenNr = i.KundenNr
          JOIN produkte AS p  ON p.ProduktNr = i.ProduktNr
          JOIN marken   AS m  ON m.MarkenNr  = p.MarkenNr
          LEFT JOIN bestellungen AS b ON b.BestellNr = i.BestellNr";
$params = [];
if ($kundenNr !== null) {
    $sql .= ' WHERE i.KundenNr = :k';
    $params['k'] = $kundenNr;
}
$sql .= ' ORDER BY ku.Nachname, i.Kaufdatum DESC';
$eintraege = query($sql, $params)->fetchAll();

$kunden = query('SELECT KundenNr, Vorname, Nachname FROM kunden ORDER BY Nachname')->fetchAll();
$produkte = query('SELECT p.ProduktNr, p.Name, m.Name AS Marke FROM produkte AS p JOIN marken AS m ON m.MarkenNr = p.MarkenNr ORDER BY m.Name, p.Name')->fetchAll();

layout_start('Inventar', 'inventar.php');
?>
<h1>Inventar der Kunden</h1>
<p>Ausrüstung, die Kunden besitzen – im Shop gekauft oder extern. Grundlage für die Empfehlungen im <a href="kompatibilitaet.php">Kompatibilitäts-Check</a>.</p>
<form class="filter" method="get">
  <label>Kunde
    <select name="kunde" class="js-autosubmit">
      <option value="">Alle</option>
      <?php foreach ($kunden as $k): ?>
        <option value="<?= e($k['KundenNr']) ?>"<?= $kundenNr === (int)$k['KundenNr'] ? ' selected' : '' ?>><?= e($k['Vorname'] . ' ' . $k['Nachname']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <noscript><button class="btn" type="submit">Filtern</button></noscript>
</form>

<?php if (!$eintraege): ?>
  <p class="empty">Keine Inventareinträge vorhanden.</p>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead><tr><th scope="col">Nr.</th><th scope="col">Kunde</th><th scope="col">Produkt</th><th scope="col">Seriennummer</th><th scope="col">Kaufdatum</th>
               <th scope="col">Herkunft</th><th scope="col">Bestellung</th><th scope="col">Zustand</th><th scope="col">Aktion</th></tr></thead>
    <tbody>
    <?php foreach ($eintraege as $i): ?>
      <tr>
        <td><?= e($i['InventarNr']) ?></td>
        <td><?= e($i['Vorname'] . ' ' . $i['Nachname']) ?></td>
        <td><a href="produkt.php?id=<?= e($i['ProduktNr']) ?>"><?= e($i['Marke'] . ' ' . $i['Produkt']) ?></a></td>
        <td><?= e($i['Seriennummer'] ?? '–') ?></td>
        <td><?= $i['Kaufdatum'] ? e(date('d.m.Y', strtotime($i['Kaufdatum']))) : '–' ?></td>
        <td><?= e($i['Herkunft']) ?></td>
        <td><?= $i['BestellNr'] ? '<a href="bestellungen.php?id=' . e($i['BestellNr']) . '">#' . e($i['BestellNr']) . '</a>' : 'extern' ?></td>
        <td><?= e($i['Zustand'] ?? '–') ?></td>
        <td>
          <form method="post" class="inline js-confirm" data-confirm="Inventareintrag löschen?">
            <?= csrf_field() ?>
            <input type="hidden" name="aktion" value="loeschen">
            <input type="hidden" name="id" value="<?= e($i['InventarNr']) ?>">
            <input type="hidden" name="kunde" value="<?= e($kundenNr) ?>">
            <button type="submit" class="link danger">Löschen</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<form method="post" class="panel form">
  <h2>Ausrüstung hinzufügen (extern gekauft)</h2>
  <?= csrf_field() ?>
  <input type="hidden" name="aktion" value="hinzufuegen">
  <div class="grid-3">
    <div class="field"><label for="i_kunde">Kunde *</label>
      <select id="i_kunde" name="kunde" required>
        <option value="">– Kunde wählen –</option>
        <?php foreach ($kunden as $k): ?>
          <option value="<?= e($k['KundenNr']) ?>"<?= $kundenNr === (int)$k['KundenNr'] ? ' selected' : '' ?>><?= e($k['Vorname'] . ' ' . $k['Nachname']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="field"><label for="i_produkt">Produkt *</label>
      <select id="i_produkt" name="produkt" required>
        <option value="">– Produkt wählen –</option>
        <?php foreach ($produkte as $p): ?>
          <option value="<?= e($p['ProduktNr']) ?>"><?= e($p['Marke'] . ' ' . $p['Name']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="field"><label for="i_zustand">Zustand *</label>
      <select id="i_zustand" name="zustand">
        <?php foreach (['neu', 'sehr gut', 'gut', 'gebraucht', 'defekt'] as $z): ?><option><?= e($z) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label for="i_serien">Seriennummer</label><input id="i_serien" name="seriennummer" maxlength="60"></div>
    <div class="field"><label for="i_datum">Kaufdatum</label><input id="i_datum" type="date" name="kaufdatum" max="<?= e(date('Y-m-d')) ?>"></div>
  </div>
  <p class="actions"><button class="btn" type="submit">Hinzufügen</button></p>
</form>
<?php layout_end();
