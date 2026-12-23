<?php
// Copia'l a /etc/suport/config.php (root:suport, permisos 640) i posa-hi les contrasenyes de debò.
return [
    'dsn'         => 'mysql:unix_socket=/run/mysqld/mysqld.sock;dbname=empresa;charset=utf8mb4',
    'usuari'      => 'suport_app',
    'contrasenya' => 'CANVIA-LA',
];
