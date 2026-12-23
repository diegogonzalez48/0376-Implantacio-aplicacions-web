<?php
// EXEMPLE DOLENT A PROPÒSIT. Només al terminal del laboratori; no el posis mai a public/.
//   php vulnerable.php "joan.serra"
declare(strict_types=1);
require __DIR__ . '/src/bd.php';

$usuari = $argv[1] ?? '';
$sql = "SELECT t.id, t.assumpte FROM tiquets t JOIN empleats e ON e.id = t.empleat_id WHERE e.usuari = '$usuari' ORDER BY t.id";
foreach (bd()->query($sql) as $f) {
    echo "{$f['id']} {$f['assumpte']}\n";
}
