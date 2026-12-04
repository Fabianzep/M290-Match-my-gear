<?php
/** Kundenliste mit Anzahl Bestellungen und Inventareinträgen (LEFT JOIN + GROUP BY). */
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/layout.php';

$suche = trim((string)($_GET['q'] ?? ''));
$sql = 'SELECT ku.KundenNr, ku.Vorname, ku.Nachname, ku.Email, ku.Telefon, ku.PLZ, ku.Ort,
               COUNT(DISTINCT b.BestellNr)  AS Bestellungen,
               COUNT(DISTINCT i.InventarNr) AS Inventar
          FROM kunden AS ku
          LEFT JOIN bestellungen      AS b ON b.KundenNr = ku.KundenNr
          LEFT JOIN inventareintraege AS i ON i.KundenNr = ku.KundenNr';
$params = [];
if ($suche !== '') {
    $sql .= ' WHERE ku.Vorname LIKE :q1 OR ku.Nachname LIKE :q2 OR ku.Email LIKE :q3 OR ku.Ort LIKE :q4';
    $params = ['q1' => "%$suche%", 'q2' => "%$suche%", 'q3' => "%$suche%", 'q4' => "%$suche%"];
}
$sql .= ' GROUP BY ku.KundenNr, ku.Vorname, ku.Nachname, ku.Email, ku.Telefon, ku.PLZ, ku.Ort
          ORDER BY ku.Nachname, ku.Vorname';
$kunden = query($sql, $params)->fetchAll();

layout_start('Kunden', 'kunden.php');
?>
<div class="page-head">
  <h1>Kunden</h1>
  <a class="btn" href="kunde_bearbeiten.php">+ Neuer Kunde</a>
</div>
<form class="filter" method="get">
  <label>Suche <input type="search" name="q" value="<?= e($suche) ?>" placeholder="Name, E-Mail oder Ort"></label>
  <button class="btn" type="submit">Suchen</button>
  <a class="btn btn-ghost" href="kunden.php">Zurücksetzen</a>
</form>
<?php if (!$kunden): ?>
  <p class="empty">Keine Kunden gefunden.</p>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead><tr><th scope="col">Nr.</th><th scope="col">Name</th><th scope="col">E-Mail</th><th scope="col">Telefon</th><th scope="col">Ort</th>
               <th scope="col" class="num">Bestellungen</th><th scope="col" class="num">Inventar</th><th scope="col">Aktionen</th></tr></thead>
    <tbody>
    <?php foreach ($kunden as $k): ?>
      <tr>
        <td><?= e($k['KundenNr']) ?></td>
        <td><?= e($k['Vorname'] . ' ' . $k['Nachname']) ?></td>
        <td><a href="mailto:<?= e($k['Email']) ?>"><?= e($k['Email']) ?></a></td>
        <td><?= e($k['Telefon'] ?? '–') ?></td>
        <td><?= e($k['PLZ'] . ' ' . $k['Ort']) ?></td>
        <td class="num"><a href="bestellungen.php?kunde=<?= e($k['KundenNr']) ?>"><?= e($k['Bestellungen']) ?></a></td>
        <td class="num"><a href="inventar.php?kunde=<?= e($k['KundenNr']) ?>"><?= e($k['Inventar']) ?></a></td>
        <td class="actions">
          <a href="kunde_bearbeiten.php?id=<?= e($k['KundenNr']) ?>">Bearbeiten</a>
          <form method="post" action="kunde_loeschen.php" class="inline js-confirm" data-confirm="Kunde <?= e($k['Vorname'] . ' ' . $k['Nachname']) ?> wirklich löschen?">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($k['KundenNr']) ?>">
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
