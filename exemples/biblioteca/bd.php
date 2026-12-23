<?php
declare(strict_types=1);

$bd = new PDO('sqlite:' . __DIR__ . '/biblioteca.db');
$bd->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$bd->exec('PRAGMA foreign_keys = ON');
return $bd;
