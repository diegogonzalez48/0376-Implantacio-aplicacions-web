<?php
declare(strict_types=1);
require __DIR__ . '/../src/sessio.php';
exigeix_usuari();

$tiquets = $_SESSION['tiquets'] ?? [];
$titol = 'Els meus tiquets';
require __DIR__ . '/../src/capcalera.php';
?>
<p><a href="nou.php">Nou tiquet</a></p>
<?php if ($tiquets === []): ?>
  <p>Encara no n'has obert cap.</p>
<?php else: ?>
  <table>
    <thead><tr><th>Núm.</th><th>Assumpte</th><th>Prioritat</th></tr></thead>
    <tbody>
    <?php foreach ($tiquets as $i => $t): ?>
      <tr><td><?= $i + 1 ?></td><td><?= e($t['assumpte']) ?></td><td><?= e(PRIORITATS[$t['prioritat']]) ?></td></tr>
    <?php endforeach ?>
    </tbody>
  </table>
<?php endif ?>
<?php require __DIR__ . '/../src/peu.php';
