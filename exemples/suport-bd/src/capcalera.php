<?php /** Principi de totes les pàgines. Necessita $titol. */ ?>
<!DOCTYPE html>
<html lang="ca">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titol) ?> · Suport</title>
  <link rel="stylesheet" href="estil.css">
</head>
<body>
<header>
  <strong>Suport · empresa.lab</strong>
  <?php if ($u = usuari()): ?>
    <span><?= e($u['nom']) ?> (<?= e($u['rol']) ?>)</span>
    <form method="post" action="surt.php"><?= camp_csrf() ?><button>Surt</button></form>
  <?php endif ?>
</header>
<main>
<h1><?= e($titol) ?></h1>
