<?php
declare(strict_types=1);

require_once __DIR__ . '/bd.php';

const ESTATS = ['obert' => 'Obert', 'en_curs' => 'En curs', 'tancat' => 'Tancat'];
const PER_PAGINA = 5;

/** Els tiquets que aquest usuari pot veure: un tècnic, tots; un empleat, els seus. */
function llista_tiquets(array $u, string $estat = '', int $pagina = 1): array
{
    [$on, $p] = filtre($u, $estat);
    $salt = (max(1, $pagina) - 1) * PER_PAGINA;
    return consulta("SELECT t.id, t.assumpte, t.prioritat, t.estat, t.creat_el, e.nom AS empleat
                       FROM tiquets t JOIN empleats e ON e.id = t.empleat_id
                      WHERE $on ORDER BY t.creat_el DESC, t.id DESC
                      LIMIT " . PER_PAGINA . " OFFSET $salt", $p)->fetchAll();
}

function compta_tiquets(array $u, string $estat = ''): int
{
    [$on, $p] = filtre($u, $estat);
    return (int) consulta("SELECT count(*) FROM tiquets t WHERE $on", $p)->fetchColumn();
}

/** Trossos fixos d'SQL; els valors sempre van a part, com a paràmetres. */
function filtre(array $u, string $estat): array
{
    $on = ['1 = 1'];
    $p = [];
    if ($u['rol'] !== 'tecnic') {
        $on[] = 't.empleat_id = ?';
        $p[] = $u['id'];
    }
    if (isset(ESTATS[$estat])) {
        $on[] = 't.estat = ?';
        $p[] = $estat;
    }
    return [implode(' AND ', $on), $p];
}

function crea_tiquet(array $u, array $dades): int
{
    consulta("INSERT INTO tiquets (empleat_id, assumpte, prioritat, estat, creat_el) VALUES (?, ?, ?, 'obert', ?)",
             [$u['id'], $dades['assumpte'], $dades['prioritat'], date('Y-m-d H:i:s')]);
    return (int) bd()->lastInsertId();
}

/** Canvia l'estat i ho apunta a l'historial: o les dues coses, o cap. */
function canvia_estat(array $u, int $id, string $nou): bool
{
    if ($u['rol'] !== 'tecnic' || !isset(ESTATS[$nou])) {
        return false;
    }
    bd()->beginTransaction();
    try {
        $abans = consulta('SELECT estat FROM tiquets WHERE id = ? FOR UPDATE', [$id])->fetchColumn();
        if ($abans === false || $abans === $nou) {
            bd()->rollBack();
            return false;
        }
        $ara = date('Y-m-d H:i:s');
        consulta('UPDATE tiquets SET estat = ?, tancat_el = ? WHERE id = ?', [$nou, $nou === 'tancat' ? $ara : null, $id]);
        consulta('INSERT INTO historial (tiquet_id, empleat_id, abans, despres, moment) VALUES (?, ?, ?, ?, ?)',
                 [$id, $u['id'], $abans, $nou, $ara]);
        bd()->commit();
        return true;
    } catch (Throwable $ex) {
        bd()->rollBack();
        throw $ex;
    }
}
