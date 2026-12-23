<?php
declare(strict_types=1);
require __DIR__ . '/../src/sessio.php';
require __DIR__ . '/../src/tiquets.php';
$u = exigeix_usuari();

$dades = ['assumpte' => '', 'prioritat' => 3];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigeix_csrf();
    [$dades, $errors] = valida_tiquet($_POST);
    if ($errors === []) {
        crea_tiquet($u, $dades);
        redirigeix('index.php');
    }
    http_response_code(422);
}

$titol = 'Nou tiquet';
require __DIR__ . '/../src/capcalera.php';
?>
<?php foreach ($errors as $text): ?><p class="error" role="alert"><?= e($text) ?></p><?php endforeach ?>
<form method="post">
  <?= camp_csrf() ?>
  <label>Assumpte
    <input name="assumpte" value="<?= e($dades['assumpte']) ?>" minlength="5" maxlength="80" required></label>
  <label>Prioritat
    <select name="prioritat">
      <?php foreach (PRIORITATS as $valor => $text): ?>
        <option value="<?= $valor ?>"<?= $valor === $dades['prioritat'] ? ' selected' : '' ?>><?= e($text) ?></option>
      <?php endforeach ?>
    </select></label>
  <p><button>Envia</button></p>
</form>
<?php require __DIR__ . '/../src/peu.php';
