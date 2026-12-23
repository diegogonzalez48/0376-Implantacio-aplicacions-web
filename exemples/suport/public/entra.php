<?php
declare(strict_types=1);
require __DIR__ . '/../src/sessio.php';
require __DIR__ . '/../src/usuaris.php';

$error = '';
$nom = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigeix_csrf();
    $nom = is_string($_POST['usuari'] ?? null) ? trim($_POST['usuari']) : '';
    $contrasenya = is_string($_POST['contrasenya'] ?? null) ? $_POST['contrasenya'] : '';
    if ($u = autentica($nom, $contrasenya)) {
        entra($u);
        redirigeix('index.php');
    }
    error_log('Suport: inici de sessió fallit des de ' . $_SERVER['REMOTE_ADDR']);
    $error = 'Usuari o contrasenya incorrectes.';
}

$titol = 'Entra';
require __DIR__ . '/../src/capcalera.php';
?>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post">
  <?= camp_csrf() ?>
  <label>Usuari <input name="usuari" value="<?= e($nom) ?>" autocomplete="username" required></label>
  <label>Contrasenya <input name="contrasenya" type="password" autocomplete="current-password" required></label>
  <p><button>Entra</button></p>
</form>
<?php require __DIR__ . '/../src/peu.php';
