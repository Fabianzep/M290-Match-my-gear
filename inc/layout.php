<?php
/** Gemeinsamer Seitenkopf und -fuss für alle Seiten. */
function layout_start(string $titel, string $aktiv = ''): void
{
    $nav = [
        'index.php'           => 'Start',
        'produkte.php'        => 'Produkte',
        'kompatibilitaet.php' => 'Kompatibilitäts-Check',
        'kunden.php'          => 'Kunden',
        'bestellungen.php'    => 'Bestellungen',
        'inventar.php'        => 'Inventar',
        'tabellen.php'        => 'Alle Tabellen',
    ];
    ?>
<!DOCTYPE html>
<html lang="de-CH">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titel) ?> – FindMyGear</title>
  <link rel="icon" href="img/logo-icon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="assets/style.css">
  <script src="assets/app.js" defer></script>
</head>
<body>
<header class="site-header">
  <div class="wrap header-inner">
    <a class="brand" href="index.php"><img src="img/logo.svg" alt="FindMyGear" width="190" height="40"></a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="hauptnavigation">Menü</button>
    <nav id="hauptnavigation" class="main-nav" aria-label="Hauptnavigation">
      <ul>
        <?php foreach ($nav as $url => $label): ?>
          <li><a href="<?= e($url) ?>"<?= $aktiv === $url ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
  </div>
</header>
<main class="wrap">
  <?php foreach ($_SESSION['flash'] ?? [] as $f): ?>
    <p class="flash flash-<?= e($f['typ']) ?>" role="status"><?= e($f['text']) ?></p>
  <?php endforeach; unset($_SESSION['flash']); ?>
<?php
}

function layout_end(): void
{
    ?>
</main>
<footer class="site-footer">
  <div class="wrap">FindMyGear – Projektarbeit M290 Datenbanken · Produktbilder sind Platzhalter</div>
</footer>
</body>
</html>
<?php
}
