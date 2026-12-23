<?php
declare(strict_types=1);
require __DIR__ . '/../src/sessio.php';
require __DIR__ . '/../src/tiquets.php';
$u = exigeix_usuari();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigeix_csrf();
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $nou = is_string($_POST['estat'] ?? null) ? $_POST['estat'] : '';
    if ($id === false || !canvia_estat($u, $id, $nou)) {
        http_response_code(403);
        exit('No pots fer aquest canvi.');
    }
    redirigeix('index.php');
}

$estat = is_string($_GET['estat'] ?? null) ? $_GET['estat'] : '';
$pagina = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]) ?: 1;
$tiquets = llista_tiquets($u, $estat, $pagina);
$pagines = (int) ceil(compta_tiquets($u, $estat) / PER_PAGINA);

$titol = $u['rol'] === 'tecnic' ? 'Tots els tiquets' : 'Els meus tiquets';
require __DIR__ . '/../src/capcalera.php';
?>
<p><a href="nou.php">Nou tiquet</a> · Mostra:
  <a href="index.php">tots</a><?php foreach (ESTATS as $valor => $text): ?>,
  <a href="?estat=<?= $valor ?>"><?= e(mb_strtolower($text)) ?></a><?php endforeach ?></p>
<table>
  <thead><tr><th>Núm.</th><th>Qui</th><th>Assumpte</th><th>Prioritat</th><th>Estat</th></tr></thead>
  <tbody>
  <?php foreach ($tiquets as $t): ?>
    <tr><td><?= $t['id'] ?></td><td><?= e($t['empleat']) ?></td><td><?= e($t['assumpte']) ?></td>
      <td><?= e(PRIORITATS[$t['prioritat']]) ?></td>
      <td><?php if ($u['rol'] === 'tecnic'): ?>
        <form method="post"><?= camp_csrf() ?><input type="hidden" name="id" value="<?= $t['id'] ?>">
          <select name="estat" aria-label="Estat del tiquet <?= $t['id'] ?>"><?php foreach (ESTATS as $valor => $text): ?>
            <option value="<?= $valor ?>"<?= $valor === $t['estat'] ? ' selected' : '' ?>><?= e($text) ?></option><?php endforeach ?>
          </select> <button>Desa</button></form>
        <?php else: ?><?= e(ESTATS[$t['estat']]) ?><?php endif ?></td></tr>
  <?php endforeach ?>
  </tbody>
</table>
<p>Pàgina <?= $pagina ?> de <?= max(1, $pagines) ?>
  <?php if ($pagina < $pagines): ?><a href="?<?= e(http_build_query(['estat' => $estat, 'pagina' => $pagina + 1])) ?>">Següent</a><?php endif ?></p>
<?php require __DIR__ . '/../src/peu.php';
