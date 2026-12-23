<?php
declare(strict_types=1);
require __DIR__ . '/../src/sessio.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigeix('index.php');
}
exigeix_csrf();
$_SESSION = [];
session_regenerate_id(true);     // l'identificador antic deixa de servir
redirigeix('entra.php');
