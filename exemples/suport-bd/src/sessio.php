<?php
declare(strict_types=1);

require_once __DIR__ . '/funcions.php';

const MINUTS_INACTIVITAT = 20;

session_start(['use_strict_mode' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Lax',
               'cookie_secure' => !empty($_SERVER['HTTPS'])]);

if (isset($_SESSION['vist']) && time() - $_SESSION['vist'] > MINUTS_INACTIVITAT * 60) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['vist'] = time();

/** L'usuari que ha entrat, o null. */
function usuari(): ?array
{
    return $_SESSION['usuari'] ?? null;
}

/** Fa fora qui no ha entrat. Va a la primera línia de cada pàgina privada. */
function exigeix_usuari(): array
{
    return usuari() ?? redirigeix('entra.php');
}

/** Guarda l'usuari a la sessió, amb un identificador nou (evita la fixació de sessió). */
function entra(array $usuari): void
{
    session_regenerate_id(true);
    $_SESSION['usuari'] = $usuari;
}

/** El camp ocult que demostra que el formulari l'hem servit nosaltres. */
function camp_csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

/** Rebutja un formulari que no porti el valor de camp_csrf(). */
function exigeix_csrf(): void
{
    $rebut = $_POST['csrf'] ?? '';
    if (!is_string($rebut) || !hash_equals($_SESSION['csrf'] ?? '', $rebut) || $rebut === '') {
        http_response_code(403);
        exit('Formulari caducat o no vàlid. Torna enrere i recarrega la pàgina.');
    }
}
