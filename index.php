<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/layout.php';

// Kennzahlen für die Startseite (je eine einfache Abfrage pro Tabelle)
$anzahl = [
    'Produkte'      => query('SELECT COUNT(*) FROM produkte')->fetchColumn(),
    'Kameras'       => query('SELECT COUNT(*) FROM kameras')->fetchColumn(),
    'Objektive'     => query('SELECT COUNT(*) FROM objektive')->fetchColumn(),
    'Zubehör'       => query('SELECT COUNT(*) FROM zubehoer')->fetchColumn(),
    'Marken'        => query('SELECT COUNT(*) FROM marken')->fetchColumn(),
    'Kombinationen' => query('SELECT COUNT(*) FROM kamera_objektiv')->fetchColumn(),
];

// Die neusten Kameras mit Markenname (JOIN)
$neu = query(
    'SELECT p.ProduktNr, p.Name, p.Preis, p.Bild, m.Name AS Marke
       FROM produkte AS p
       JOIN kameras  AS k ON k.ProduktNr = p.ProduktNr
       JOIN marken   AS m ON m.MarkenNr  = p.MarkenNr
      WHERE p.imSortiment = TRUE
      ORDER BY p.Preis DESC
      LIMIT 4'
)->fetchAll();

layout_start('Start', 'index.php');
?>
<section class="hero">
  <div>
    <h1>Finde Ausrüstung, die zu deiner Kamera passt.</h1>
    <p>FindMyGear ist der Webshop für Content Creator: Kameras, Objektive und Zubehör.
       Mit dem Kompatibilitäts-Check siehst du sofort, welche Objektive an dein Bajonett passen.</p>
    <p class="actions">
      <a class="btn" href="kompatibilitaet.php">Kompatibilitäts-Check starten</a>
      <a class="btn btn-ghost" href="produkte.php">Alle Produkte</a>
    </p>
  </div>
</section>

<section aria-labelledby="zahlen">
  <h2 id="zahlen">Sortiment in Zahlen</h2>
  <ul class="stats">
    <?php foreach ($anzahl as $label => $n): ?>
      <li><strong><?= e($n) ?></strong><span><?= e($label) ?></span></li>
    <?php endforeach; ?>
  </ul>
</section>

<section aria-labelledby="top">
  <h2 id="top">Top-Kameras</h2>
  <div class="cards">
    <?php foreach ($neu as $p): ?>
      <article class="card">
        <a href="produkt.php?id=<?= e($p['ProduktNr']) ?>">
          <img src="<?= e(produkt_bild($p['Bild'])) ?>" alt="<?= e($p['Marke'] . ' ' . $p['Name']) ?>" width="400" height="400" loading="lazy">
          <h3><?= e($p['Marke']) ?> <?= e($p['Name']) ?></h3>
        </a>
        <p class="price"><?= e(chf($p['Preis'])) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php layout_end();
