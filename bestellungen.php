<?php
/**
 * Bestellungen: Liste (JOIN kunden + Summe aus bestellpositionen) und Detail (JOIN produkte, marken).
 * Status einer Bestellung kann geändert werden (UPDATE).
 */
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/layout.php';

$statusWerte = ['offen', 'bezahlt', 'versendet', 'geliefert', 'storniert'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $bnr = int_param($_POST, 'id');
    $status = (string)($_POST['status'] ?? '');
    if ($bnr && in_array($status, $statusWerte, true)) {
        query('UPDATE bestellungen SET Status = :s WHERE BestellNr = :id', ['s' => $status, 'id' => $bnr]);
        flash('Status wurde auf «' . $status . '» gesetzt.');
    } else {
        flash('Ungültiger Status.', 'error');
    }
    redirect('bestellungen.php?id=' . (int)$bnr);
}

$id = int_param($_GET, 'id');
$kundenNr = int_param($_GET, 'kunde');

layout_start('Bestellungen', 'bestellungen.php');

if ($id !== null):
    $b = query(
        'SELECT b.*, ku.Vorname, ku.Nachname, ku.Email
           FROM bestellungen AS b
           JOIN kunden AS ku ON ku.KundenNr = b.KundenNr
          WHERE b.BestellNr = :id',
        ['id' => $id]
    )->fetch();
    if (!$b) {
        echo '<h1>Bestellung nicht gefunden</h1><p><a href="bestellungen.php">Zurück</a></p>';
        layout_end();
        exit;
    }
    $positionen = query(
        'SELECT bp.Menge, bp.Stueckpreis, p.ProduktNr, p.Name, m.Name AS Marke
           FROM bestellpositionen AS bp
           JOIN produkte AS p ON p.ProduktNr = bp.ProduktNr
           JOIN marken   AS m ON m.MarkenNr  = p.MarkenNr
          WHERE bp.BestellNr = :id
          ORDER BY p.Name',
        ['id' => $id]
    )->fetchAll();
    $total = 0;
    ?>
    <p><a href="bestellungen.php">← Alle Bestellungen</a></p>
    <h1>Bestellung #<?= e($b['BestellNr']) ?></h1>
    <div class="two-col">
      <dl class="facts panel">
        <dt>Kunde</dt><dd><?= e($b['Vorname'] . ' ' . $b['Nachname']) ?> (<?= e($b['Email']) ?>)</dd>
        <dt>Datum</dt><dd><?= e(date('d.m.Y', strtotime($b['Bestelldatum']))) ?></dd>
        <dt>Zahlungsart</dt><dd><?= e($b['Zahlungsart']) ?></dd>
        <dt>Versandart</dt><dd><?= e($b['Versandart']) ?></dd>
        <dt>Lieferadresse</dt><dd><?= e($b['Lieferstrasse']) ?>, <?= e($b['LieferPLZ'] . ' ' . $b['Lieferort']) ?></dd>
      </dl>
      <form method="post" class="panel">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($b['BestellNr']) ?>">
        <label for="status">Status</label>
        <select id="status" name="status">
          <?php foreach ($statusWerte as $s): ?>
            <option value="<?= e($s) ?>"<?= $b['Status'] === $s ? ' selected' : '' ?>><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn" type="submit">Status speichern</button>
      </form>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th scope="col">Marke</th><th scope="col">Produkt</th><th scope="col" class="num">Menge</th><th scope="col" class="num">Stückpreis</th><th scope="col" class="num">Betrag</th></tr></thead>
        <tbody>
        <?php foreach ($positionen as $pos): $betrag = $pos['Menge'] * $pos['Stueckpreis']; $total += $betrag; ?>
          <tr>
            <td><?= e($pos['Marke']) ?></td>
            <td><a href="produkt.php?id=<?= e($pos['ProduktNr']) ?>"><?= e($pos['Name']) ?></a></td>
            <td class="num"><?= e($pos['Menge']) ?></td>
            <td class="num"><?= e(chf($pos['Stueckpreis'])) ?></td>
            <td class="num"><?= e(chf($betrag)) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th scope="row" colspan="4">Total</th><td class="num"><strong><?= e(chf($total)) ?></strong></td></tr></tfoot>
      </table>
    </div>
<?php else:
    $sql = 'SELECT b.BestellNr, b.Bestelldatum, b.Status, b.Zahlungsart, ku.KundenNr, ku.Vorname, ku.Nachname,
                   SUM(bp.Menge * bp.Stueckpreis) AS Total, SUM(bp.Menge) AS Artikel
              FROM bestellungen AS b
              JOIN kunden            AS ku ON ku.KundenNr = b.KundenNr
              LEFT JOIN bestellpositionen AS bp ON bp.BestellNr = b.BestellNr';
    $params = [];
    if ($kundenNr !== null) {
        $sql .= ' WHERE b.KundenNr = :k';
        $params['k'] = $kundenNr;
    }
    $sql .= ' GROUP BY b.BestellNr, b.Bestelldatum, b.Status, b.Zahlungsart, ku.KundenNr, ku.Vorname, ku.Nachname
              ORDER BY b.Bestelldatum DESC';
    $liste = query($sql, $params)->fetchAll();
    ?>
    <h1>Bestellungen</h1>
    <?php if ($kundenNr !== null): ?><p>Gefiltert nach Kunde #<?= e($kundenNr) ?> · <a href="bestellungen.php">Filter entfernen</a></p><?php endif; ?>
    <?php if (!$liste): ?>
      <p class="empty">Keine Bestellungen vorhanden.</p>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th scope="col">Nr.</th><th scope="col">Datum</th><th scope="col">Kunde</th><th scope="col">Status</th><th scope="col">Zahlung</th><th scope="col" class="num">Artikel</th><th scope="col" class="num">Total</th></tr></thead>
        <tbody>
        <?php foreach ($liste as $b): ?>
          <tr>
            <td><a href="bestellungen.php?id=<?= e($b['BestellNr']) ?>">#<?= e($b['BestellNr']) ?></a></td>
            <td><?= e(date('d.m.Y', strtotime($b['Bestelldatum']))) ?></td>
            <td><?= e($b['Vorname'] . ' ' . $b['Nachname']) ?></td>
            <td><span class="status status-<?= e($b['Status']) ?>"><?= e($b['Status']) ?></span></td>
            <td><?= e($b['Zahlungsart']) ?></td>
            <td class="num"><?= e($b['Artikel']) ?></td>
            <td class="num"><?= e(chf($b['Total'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
<?php endif;
layout_end();
