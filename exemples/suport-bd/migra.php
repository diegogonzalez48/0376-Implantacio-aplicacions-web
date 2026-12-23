<?php
// Aplica les migracions que falten, en ordre i una sola vegada.
// S'executa des del terminal, amb el compte que pot modificar l'esquema:
//   SUPORT_CONFIG=/etc/suport/migra.php php migra.php
declare(strict_types=1);
require __DIR__ . '/src/bd.php';

bd()->exec('CREATE TABLE IF NOT EXISTS migracions (nom VARCHAR(100) PRIMARY KEY, aplicada DATETIME NOT NULL)');
$fetes = consulta('SELECT nom FROM migracions')->fetchAll(PDO::FETCH_COLUMN);

foreach (glob(__DIR__ . '/migracions/*.sql') as $fitxer) {
    $nom = basename($fitxer);
    if (in_array($nom, $fetes, true)) {
        echo "ja hi era  $nom\n";
        continue;
    }
    $sql = preg_replace('/^--.*$/m', '', file_get_contents($fitxer));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $ordre) {
        bd()->exec($ordre);
    }
    consulta('INSERT INTO migracions (nom, aplicada) VALUES (?, ?)', [$nom, date('Y-m-d H:i:s')]);
    echo "aplicada   $nom\n";
}
