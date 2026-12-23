<?php
declare(strict_types=1);

// Resums fets amb: php -r 'echo password_hash(trim(fgets(STDIN)), PASSWORD_DEFAULT), "\n";'
// Comptes inventats, només per al laboratori. A l'A6 passen a la base de dades.
const USUARIS = [
    'joan.serra' => ['nom' => 'Joan Serra', 'rol' => 'empleat', 'resum' => '$2y$12$l2/L.fjvSICJQQSWRnwITera.fTUxPw51Dh0da3hFuvEA6ltYwVuO'],
    'anna.puig'  => ['nom' => 'Anna Puig',  'rol' => 'tecnic',  'resum' => '$2y$12$OYgDcvhUzkzbAM660Uk/oegPlY9pwcZAo4sjcnsKqv1Oc1TTtJBGa'],
];

/** Torna l'usuari si la contrasenya és bona; si no, null, sense dir què ha fallat. */
function autentica(string $nom, string $contrasenya): ?array
{
    // Si l'usuari no existeix es verifica un resum fals: el temps de resposta no el delata.
    $fals = '$2y$12$fSvzh20.0iexQGr66sKEDOYk95VU7l5wlQ6XDN.XqrhdhqneIoF3u';
    $u = USUARIS[$nom] ?? null;
    if (!password_verify($contrasenya, $u['resum'] ?? $fals) || $u === null) {
        return null;
    }
    return ['usuari' => $nom, 'nom' => $u['nom'], 'rol' => $u['rol']];
}
