<?php
/** Kunde erfassen (INSERT) oder bearbeiten (UPDATE). Passwort wird nur als Hash gespeichert. */
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/layout.php';

$id = int_param($_GET, 'id') ?? int_param($_POST, 'id');
$istNeu = $id === null;
$felder = ['Vorname' => 60, 'Nachname' => 60, 'Email' => 120, 'Telefon' => 30, 'Strasse' => 100, 'PLZ' => 10, 'Ort' => 60];
$daten = array_fill_keys(array_keys($felder), '');

if (!$istNeu) {
    $row = query('SELECT Vorname, Nachname, Email, Telefon, Strasse, PLZ, Ort FROM kunden WHERE KundenNr = :id', ['id' => $id])->fetch();
    if (!$row) {
        flash('Kunde nicht gefunden.', 'error');
        redirect('kunden.php');
    }
    $daten = array_map(fn($v) => $v ?? '', $row);
}

$fehler = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($felder as $f => $max) {
        $daten[$f] = post_text($f);
        if ($f !== 'Telefon' && $daten[$f] === '') $fehler[$f] = 'Pflichtfeld.';
        if (mb_strlen($daten[$f]) > $max) $fehler[$f] = "Maximal $max Zeichen.";
    }
    if (!isset($fehler['Email']) && !filter_var($daten['Email'], FILTER_VALIDATE_EMAIL)) $fehler['Email'] = 'Ungültige E-Mail-Adresse.';
    if (!isset($fehler['PLZ']) && !preg_match('/^\d{4,5}$/', $daten['PLZ'])) $fehler['PLZ'] = 'PLZ besteht aus 4–5 Ziffern.';
    if ($daten['Telefon'] !== '' && !preg_match('/^[0-9 +()\/-]{6,30}$/', $daten['Telefon'])) $fehler['Telefon'] = 'Ungültige Telefonnummer.';
    $passwort = (string)($_POST['Passwort'] ?? '');
    if ($istNeu && strlen($passwort) < 8) $fehler['Passwort'] = 'Mindestens 8 Zeichen.';
    if (!$istNeu && $passwort !== '' && strlen($passwort) < 8) $fehler['Passwort'] = 'Mindestens 8 Zeichen (leer lassen = unverändert).';

    // E-Mail muss eindeutig sein (UNIQUE in der DB, hier freundliche Meldung)
    if (!isset($fehler['Email'])) {
        $doppelt = query('SELECT KundenNr FROM kunden WHERE Email = :email AND KundenNr <> :id',
                         ['email' => $daten['Email'], 'id' => $id ?? 0])->fetch();
        if ($doppelt) $fehler['Email'] = 'Diese E-Mail-Adresse ist bereits registriert.';
    }

    if (!$fehler) {
        $werte = $daten;
        $werte['Telefon'] = $daten['Telefon'] === '' ? null : $daten['Telefon'];
        if ($istNeu) {
            $werte['Passworthash'] = password_hash($passwort, PASSWORD_DEFAULT);
            query('INSERT INTO kunden (Vorname, Nachname, Email, Telefon, Passworthash, Strasse, PLZ, Ort)
                   VALUES (:Vorname, :Nachname, :Email, :Telefon, :Passworthash, :Strasse, :PLZ, :Ort)', $werte);
            flash('Kunde wurde erfasst.');
        } else {
            $werte['id'] = $id;
            query('UPDATE kunden SET Vorname = :Vorname, Nachname = :Nachname, Email = :Email, Telefon = :Telefon,
                          Strasse = :Strasse, PLZ = :PLZ, Ort = :Ort WHERE KundenNr = :id', $werte);
            if ($passwort !== '') {
                query('UPDATE kunden SET Passworthash = :h WHERE KundenNr = :id', ['h' => password_hash($passwort, PASSWORD_DEFAULT), 'id' => $id]);
            }
            flash('Änderungen wurden gespeichert.');
        }
        redirect('kunden.php');
    }
}

layout_start($istNeu ? 'Neuer Kunde' : 'Kunde bearbeiten', 'kunden.php');
$labels = ['Vorname' => 'Vorname *', 'Nachname' => 'Nachname *', 'Email' => 'E-Mail *', 'Telefon' => 'Telefon',
           'Strasse' => 'Strasse und Nr. *', 'PLZ' => 'PLZ *', 'Ort' => 'Ort *'];
$typen = ['Email' => 'email', 'Telefon' => 'tel'];
?>
<p><a href="kunden.php">← Zurück</a></p>
<h1><?= $istNeu ? 'Neuen Kunden erfassen' : 'Kunde #' . e($id) . ' bearbeiten' ?></h1>
<?php if ($fehler): ?><p class="flash flash-error">Bitte die markierten Felder korrigieren.</p><?php endif; ?>
<form method="post" class="form" novalidate>
  <?= csrf_field() ?>
  <?php if (!$istNeu): ?><input type="hidden" name="id" value="<?= e($id) ?>"><?php endif; ?>
  <fieldset>
    <legend>Kundendaten</legend>
    <?php foreach ($labels as $f => $label): ?>
      <div class="field<?= isset($fehler[$f]) ? ' has-error' : '' ?>">
        <label for="f_<?= e($f) ?>"><?= e($label) ?></label>
        <input id="f_<?= e($f) ?>" type="<?= e($typen[$f] ?? 'text') ?>" name="<?= e($f) ?>" value="<?= e($daten[$f]) ?>" maxlength="<?= e($felder[$f]) ?>"<?= $f !== 'Telefon' ? ' required' : '' ?>>
        <?php if (isset($fehler[$f])): ?><p class="error"><?= e($fehler[$f]) ?></p><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <div class="field<?= isset($fehler['Passwort']) ? ' has-error' : '' ?>">
      <label for="f_Passwort">Passwort<?= $istNeu ? ' *' : ' (leer lassen = unverändert)' ?></label>
      <input id="f_Passwort" type="password" name="Passwort" autocomplete="new-password" minlength="8"<?= $istNeu ? ' required' : '' ?>>
      <?php if (isset($fehler['Passwort'])): ?><p class="error"><?= e($fehler['Passwort']) ?></p><?php endif; ?>
    </div>
  </fieldset>
  <p class="actions"><button class="btn" type="submit">Speichern</button></p>
</form>
<?php layout_end();
