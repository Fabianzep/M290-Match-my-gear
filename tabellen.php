<?php
/**
 * Rohansicht aller 10 Tabellen der Datenbank.
 * Der Tabellenname kommt aus einer Whitelist – er wird nie ungeprüft aus der URL ins SQL übernommen.
 */
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/layout.php';

$tabellen = [
    'marken' => 'MarkenNr', 'produkte' => 'ProduktNr', 'kameras' => 'ProduktNr', 'objektive' => 'ProduktNr',
    'zubehoer' => 'ProduktNr', 'kamera_objektiv' => 'KameraNr, ObjektivNr', 'kunden' => 'KundenNr',
    'bestellungen' => 'BestellNr', 'bestellpositionen' => 'BestellNr, ProduktNr', 'inventareintraege' => 'InventarNr',
];
$aktiv = (string)($_GET['t'] ?? 'marken');
if (!array_key_exists($aktiv, $tabellen)) {
    $aktiv = 'marken';
}
// Tabellenname ist geprüft (Whitelist), daher ist das Einsetzen hier sicher
$daten = query("SELECT * FROM `$aktiv` ORDER BY {$tabellen[$aktiv]}")->fetchAll();
$spalten = $daten ? array_keys($daten[0]) : [];

layout_start('Alle Tabellen', 'tabellen.php');
?>
<h1>Alle Tabellen</h1>
<nav class="tabs" aria-label="Tabellen">
  <?php foreach ($tabellen as $t => $pk): ?>
    <a href="tabellen.php?t=<?= e($t) ?>"<?= $t === $aktiv ? ' aria-current="page"' : '' ?>><?= e($t) ?></a>
  <?php endforeach; ?>
</nav>
<p class="muted">Tabelle <strong><?= e($aktiv) ?></strong> · <?= count($daten) ?> Datensätze · Primärschlüssel: <?= e($tabellen[$aktiv]) ?></p>
<label class="live-filter">Tabelle durchsuchen <input type="search" class="js-tablefilter" data-target="rohdaten" placeholder="Text eingeben …"></label>
<div class="table-wrap">
  <table id="rohdaten" class="compact">
    <thead><tr><?php foreach ($spalten as $s): ?><th scope="col"><?= e($s) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($daten as $row): ?>
      <tr><?php foreach ($row as $s => $v): ?>
        <td><?= $s === 'Passworthash' ? '<span class="muted">(Hash ausgeblendet)</span>' : ($v === null ? '<span class="null">NULL</span>' : e($v)) ?></td>
      <?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php layout_end();
