<?php
declare(strict_types=1);

/** La connexió amb la base de dades. Se'n fa una per petició. */
function bd(): PDO
{
    static $bd = null;
    if ($bd === null) {
        $c = require getenv('SUPORT_CONFIG') ?: '/etc/suport/config.php';
        $bd = new PDO($c['dsn'], $c['usuari'], $c['contrasenya'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $bd;
}

/** Executa una consulta amb paràmetres i en torna el resultat. */
function consulta(string $sql, array $parametres = []): PDOStatement
{
    $s = bd()->prepare($sql);
    $s->execute($parametres);
    return $s;
}

// Un error no previst: el detall va al registre, i a la pantalla només un avís.
set_exception_handler(function (Throwable $ex): void {
    $id = bin2hex(random_bytes(4));
    error_log("Suport [$id] " . $ex::class . ': ' . $ex->getMessage() . " a {$ex->getFile()}:{$ex->getLine()}");
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $ex->getMessage() . "\n");
        exit(1);
    }
    http_response_code(500);
    echo "S'ha produït un error. Si es repeteix, avisa sistemes amb aquest codi: $id";
});
