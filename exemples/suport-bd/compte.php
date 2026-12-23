<?php
// Crea un compte o en canvia la contrasenya, que es demana i no queda a l'historial:
//   SUPORT_CONFIG=/etc/suport/migra.php php compte.php joan.serra empleat
declare(strict_types=1);
require __DIR__ . '/src/bd.php';

[, $usuari, $rol] = $argv + [null, '', ''];
$id = consulta('SELECT id FROM empleats WHERE usuari = ?', [$usuari])->fetchColumn();
if ($id === false || !in_array($rol, ['empleat', 'tecnic'], true)) {
    fwrite(STDERR, "Ús: php compte.php usuari empleat|tecnic (l'usuari ha de ser a empleats)\n");
    exit(2);
}
fwrite(STDERR, 'Contrasenya: ');
$contrasenya = rtrim((string) fgets(STDIN), "\r\n");
if (mb_strlen($contrasenya) < 12) {
    fwrite(STDERR, "Ha de tenir 12 caràcters o més.\n");
    exit(1);
}
$resum = password_hash($contrasenya, PASSWORD_DEFAULT);
consulta('INSERT INTO comptes (empleat_id, resum, rol) VALUES (?, ?, ?)
          ON DUPLICATE KEY UPDATE resum = VALUES(resum), rol = VALUES(rol)', [$id, $resum, $rol]);
echo "Compte $usuari ($rol) desat.\n";
