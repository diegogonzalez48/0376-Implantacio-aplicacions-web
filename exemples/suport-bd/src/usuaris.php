<?php
declare(strict_types=1);

require_once __DIR__ . '/bd.php';

const MAX_ERRORS = 5;          // intents fallits…
const MINUTS_BLOQUEIG = 15;    // …en aquests minuts

/** Torna l'usuari si la contrasenya és bona; si no, null, sense dir què ha fallat. */
function autentica(string $nom, string $contrasenya): ?array
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
    $nom = mb_substr($nom, 0, 30);
    $des_de = date('Y-m-d H:i:s', time() - MINUTS_BLOQUEIG * 60);
    $errors = consulta("SELECT count(*) FROM intents WHERE usuari = ? AND ip = ? AND resultat = 'error' AND moment > ?",
                       [$nom, $ip, $des_de])->fetchColumn();
    if ($errors >= MAX_ERRORS) {
        return null;
    }

    $u = consulta('SELECT e.id, e.usuari, e.nom, c.rol, c.resum
                     FROM comptes c JOIN empleats e ON e.id = c.empleat_id
                    WHERE e.usuari = ? AND c.actiu = 1', [$nom])->fetch() ?: null;
    // Si l'usuari no existeix es verifica un resum fals: el temps de resposta no el delata.
    $fals = '$2y$12$NwgS2RMpJ3L7elNhLJFbueQGcoU.uZWZIizYL9KTjutMv9L3XbC0G';
    $be = password_verify($contrasenya, $u['resum'] ?? $fals) && $u !== null;

    consulta('INSERT INTO intents (usuari, ip, moment, resultat) VALUES (?, ?, ?, ?)',
             [$nom, $ip, date('Y-m-d H:i:s'), $be ? 'ok' : 'error']);
    if (!$be) {
        return null;
    }
    unset($u['resum']);
    return $u;
}
