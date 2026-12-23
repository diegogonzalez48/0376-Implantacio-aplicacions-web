<?php
declare(strict_types=1);

const PRIORITATS = [1 => 'Molt baixa', 2 => 'Baixa', 3 => 'Normal', 4 => 'Alta', 5 => 'Urgent'];

/** Prepara un text per posar-lo dins de l'HTML. S'aplica a TOT el que no escrivim nosaltres. */
function e(string|int|null $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Comprova les dades d'un tiquet nou.
 * @return array{0: array{assumpte: string, prioritat: int}, 1: array<string, string>} dades netes i errors
 */
function valida_tiquet(array $entrada): array
{
    $errors = [];
    $assumpte = is_string($entrada['assumpte'] ?? null) ? trim($entrada['assumpte']) : '';
    $llargada = mb_strlen($assumpte);
    if ($llargada < 5 || $llargada > 80) {
        $errors['assumpte'] = "L'assumpte ha de tenir entre 5 i 80 caràcters.";
    }
    $prioritat = filter_var($entrada['prioritat'] ?? null, FILTER_VALIDATE_INT);
    if ($prioritat === false || !array_key_exists($prioritat, PRIORITATS)) {
        $errors['prioritat'] = 'Tria una prioritat de la llista.';
        $prioritat = 3;
    }
    return [['assumpte' => $assumpte, 'prioritat' => $prioritat], $errors];
}

/** Envia el navegador a una altra pàgina i acaba. */
function redirigeix(string $pagina): never
{
    header("Location: $pagina", true, 303);
    exit;
}
