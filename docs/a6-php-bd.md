# A6 · PHP i bases de dades

<!-- carpeta: suport-bd -->

> **RA6.** Genera documents web amb accés a bases de dades utilitzant llenguatges de guions de servidors.

!!! tip "Teoria general"
    La teoria completa, amb els títols del currículum, és a [6. Accés a bases de dades des de llenguatges de guions de servidor](teoria/6-bases-dades.md).

!!! abstract "A6 · PHP i bases de dades (10 h, setmanes 25–29)"
    - **Pt6** Aplicació de suport amb MariaDB: llegir, crear i modificar tiquets, amb permisos mínims i sense injecció.
    - **Q6** Qüestionari. La prova **Pe3** (setmana 33) també avalua el RA6.

En sortir de l'aplicació de l'A5, els tiquets desapareixen. Ara aniran a la base `empresa`, la mateixa de 0372 i 0377.

## 1. Preparar la base

```bash title="A web01"
$ git clone https://github.com/diegogonzalez48/SQL-Segur.git
$ sudo mariadb -e "CREATE DATABASE empresa CHARACTER SET utf8mb4"
$ cat SQL-Segur/exemples/base/{esquema,dades}.sql | sudo mariadb --default-character-set=utf8mb4 empresa
$ sudo mariadb empresa -e "SELECT assumpte FROM tiquets WHERE id = 4"
$ php -m | grep -i pdo
```

Si al tiquet 4 hi llegeixes `sospitÃ³s` en lloc de «sospitós», el client ha enviat els accents amb una altra codificació: esborra la base i torna-ho a fer amb `--default-character-set=utf8mb4`.

Ha de sortir `pdo_mysql`: és el controlador que uneix PHP amb MariaDB. Si no hi és, falta `php8.5-mysql`.

**Dos comptes**, perquè són dues feines:

<!-- exemple: permisos.sql -->
```sql title="permisos.sql"
-- Com a root de MariaDB. Canvia les dues contrasenyes abans d'executar-lo.
CREATE USER 'suport_migra'@'localhost' IDENTIFIED BY 'CANVIA-LA-1';
GRANT SELECT, INSERT, UPDATE, CREATE, ALTER, INDEX, REFERENCES ON empresa.* TO 'suport_migra'@'localhost';

CREATE USER 'suport_app'@'localhost' IDENTIFIED BY 'CANVIA-LA-2';
```

| Compte | Qui el fa servir | Pot |
| --- | --- | --- |
| `suport_migra` | Tu, des del terminal, quan canvia l'esquema | Crear i modificar taules |
| `suport_app` | La web, a cada petició | Només el que fa l'aplicació |

## 2. Connectar

Les contrasenyes no van al codi ni al repositori. Van a `/etc/suport/`, i cada fitxer el llegeix qui l'ha de llegir:

<!-- exemple: config.exemple.php -->
```php title="config.exemple.php"
<?php
// Copia'l a /etc/suport/config.php (root:suport, permisos 640) i posa-hi les contrasenyes de debò.
return [
    'dsn'         => 'mysql:unix_socket=/run/mysqld/mysqld.sock;dbname=empresa;charset=utf8mb4',
    'usuari'      => 'suport_app',
    'contrasenya' => 'CANVIA-LA',
];
```

```bash
$ sudo install -d -m 750 -g suport /etc/suport
$ sudo install -m 640 -g suport config.exemple.php /etc/suport/config.php
$ sudo install -m 600 config.exemple.php /etc/suport/migra.php
$ sudoedit /etc/suport/config.php
$ sudoedit /etc/suport/migra.php
```

La connexió:

<!-- tros: src/bd.php -->
```php title="src/bd.php (fragment)"
$bd = new PDO($c['dsn'], $c['usuari'], $c['contrasenya'], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);
```

**PDO** és igual per a tots els motors: per passar a PostgreSQL canvia el text de `dsn`, i l'SQL que no sigui estàndard.

## 3. Crear les taules des de PHP

Falten tres coses a la base: qui pot entrar, els intents fallits i l'historial de canvis. Cada canvi d'esquema és un fitxer numerat, una **migració**:

<!-- exemple: migracions/002-historial.sql -->
```sql title="migracions/002-historial.sql"
-- El número de tiquet el posa la base, i cada canvi d'estat queda apuntat.
ALTER TABLE tiquets MODIFY id INTEGER NOT NULL AUTO_INCREMENT;
CREATE TABLE historial (
    id         INTEGER     AUTO_INCREMENT PRIMARY KEY,
    tiquet_id  INTEGER     NOT NULL,
    empleat_id INTEGER     NOT NULL,
    abans      VARCHAR(10) NOT NULL,
    despres    VARCHAR(10) NOT NULL,
    moment     DATETIME    NOT NULL,
    FOREIGN KEY (tiquet_id) REFERENCES tiquets (id),
    FOREIGN KEY (empleat_id) REFERENCES empleats (id)
);
```

`migra.php` aplica les que falten, i apunta quines ja ha fet:

```bash
$ sudo SUPORT_CONFIG=/etc/suport/migra.php php migra.php
aplicada   001-comptes.sql
aplicada   002-historial.sql
$ sudo SUPORT_CONFIG=/etc/suport/migra.php php migra.php
ja hi era  001-comptes.sql
ja hi era  002-historial.sql
```

Una migració aplicada **no s'edita mai**: es fa la 003. Si no, la teva base i la de producció deixen de ser iguals i ningú no ho sap.

Ara que existeixen les taules, els permisos de l'aplicació:

<!-- exemple: permisos-app.sql -->
```sql title="permisos-app.sql"
-- Després de les migracions: l'aplicació només pot fer això.
GRANT SELECT (id, nom, usuari)          ON empresa.empleats  TO 'suport_app'@'localhost';
GRANT SELECT                            ON empresa.comptes   TO 'suport_app'@'localhost';
GRANT SELECT, INSERT                    ON empresa.intents   TO 'suport_app'@'localhost';
GRANT SELECT, INSERT, UPDATE (estat, tancat_el) ON empresa.tiquets TO 'suport_app'@'localhost';
GRANT INSERT                            ON empresa.historial TO 'suport_app'@'localhost';
```

Per què la web pot llegir tres columnes d'`empleats` i no totes? Quina quarta columna no voldries que es filtrés? I per què no hi ha cap `DELETE`?

Els comptes de les persones:

```bash
$ sudo SUPORT_CONFIG=/etc/suport/migra.php php compte.php joan.serra empleat
$ sudo SUPORT_CONFIG=/etc/suport/migra.php php compte.php anna.puig tecnic
```

## 4. Consultar

<!-- tros: src/bd.php -->
```php title="src/bd.php (fragment)"
function consulta(string $sql, array $parametres = []): PDOStatement
{
    $s = bd()->prepare($sql);
    $s->execute($parametres);
    return $s;
}
```

L'SQL porta `?` al lloc de cada valor, i els valors van a part. La llista:

<!-- tros: src/tiquets.php -->
```php title="src/tiquets.php (fragment)"
function llista_tiquets(array $u, string $estat = '', int $pagina = 1): array
{
    [$on, $p] = filtre($u, $estat);
    $salt = (max(1, $pagina) - 1) * PER_PAGINA;
    return consulta("SELECT t.id, t.assumpte, t.prioritat, t.estat, t.creat_el, e.nom AS empleat
                       FROM tiquets t JOIN empleats e ON e.id = t.empleat_id
                      WHERE $on ORDER BY t.creat_el DESC, t.id DESC
                      LIMIT " . PER_PAGINA . " OFFSET $salt", $p)->fetchAll();
}
```

Aquí hi ha variables **dins** de l'SQL. És segur? Segueix d'on surt cadascuna: `$on` es fa amb trossos escrits per nosaltres, i `$salt` és un enter calculat. Cap text de l'usuari.

El filtre decideix què veu cadascú: un tècnic, tot; un empleat, `t.empleat_id = ?`. **La condició és a la consulta, no a la pantalla.** Amagar un botó no és control d'accés.

## 5. Modificar

Canviar l'estat vol dir dues escriptures: el tiquet i l'historial. O totes dues, o cap:

<!-- tros: src/tiquets.php -->
```php title="src/tiquets.php (fragment)"
bd()->beginTransaction();
try {
    $abans = consulta('SELECT estat FROM tiquets WHERE id = ? FOR UPDATE', [$id])->fetchColumn();
    if ($abans === false || $abans === $nou) {
        bd()->rollBack();
        return false;
    }
```

| Peça | Per què |
| --- | --- |
| `beginTransaction` … `commit` | Si la segona falla, la primera es desfà |
| `FOR UPDATE` | Si dos tècnics el toquen alhora, el segon espera |
| `if ($u['rol'] !== 'tecnic' …)` | La comprovació del rol és **dins** de la funció: no se'n pot escapar cap pàgina |

Prova-ho: posa un `throw new Exception('prova');` entre les dues escriptures i mira com ha quedat el tiquet. Després, treu-lo.

## 6. Injecció SQL

`vulnerable.php` és dolent a propòsit:

<!-- exemple: vulnerable.php -->
```php title="vulnerable.php"
<?php
// EXEMPLE DOLENT A PROPÒSIT. Només al terminal del laboratori; no el posis mai a public/.
//   php vulnerable.php "joan.serra"
declare(strict_types=1);
require __DIR__ . '/src/bd.php';

$usuari = $argv[1] ?? '';
$sql = "SELECT t.id, t.assumpte FROM tiquets t JOIN empleats e ON e.id = t.empleat_id WHERE e.usuari = '$usuari' ORDER BY t.id";
foreach (bd()->query($sql) as $f) {
    echo "{$f['id']} {$f['assumpte']}\n";
}
```

```bash
$ sudo SUPORT_CONFIG=/etc/suport/config.php php vulnerable.php "joan.serra"
1 No va la impressora
4 Correu sospitós amb adjunt
9 No puc entrar a l'ERP
```

Són els tres tiquets d'en Joan. Ara, l'atac:

```bash
$ sudo SUPORT_CONFIG=/etc/suport/config.php php vulnerable.php "x' OR '1'='1"
$ sudo SUPORT_CONFIG=/etc/suport/config.php php corregit.php   "x' OR '1'='1"
```

El primer dona **els nou** tiquets de tothom; el segon, cap. Escriu la consulta sencera que ha rebut MariaDB en el primer cas.

I ara, a pels sous:

```bash
$ sudo SUPORT_CONFIG=/etc/suport/config.php php vulnerable.php "x' UNION SELECT id, sou FROM empleats -- "
SQLSTATE[42000]: Syntax error or access violation: 1143 SELECT command denied to user 'suport_app'@'localhost' for column 'sou' in table 'empleats'
```

La injecció ha funcionat, i el que l'ha aturada són els **permisos**. Són dues defenses: la consulta parametritzada evita l'atac; el mínim privilegi en limita el mal el dia que algú s'oblidi de la primera.

!!! warning "Què no serveix"
    Treure cometes, prohibir la paraula `SELECT` o escapar a mà. Hi ha atacs sense cometes, i hi ha persones que es diuen O'Connor.

## 7. Entrar, ara amb la base

`autentica()` hi afegeix un límit: cinc errors en quinze minuts, i ni la contrasenya bona. Prova-ho i mira la taula:

```sql
SELECT usuari, ip, resultat, count(*), max(moment) FROM intents GROUP BY usuari, ip, resultat;
```

El límit compta per usuari **i** adreça. Què passaria si comptés només per usuari? Pensa en algú que vulgui deixar en Joan sense poder entrar.

## 8. Errors

```bash
$ sudo mariadb empresa -e "RENAME TABLE tiquets TO amagada"
```

Recarrega la pàgina: ha de dir que hi ha hagut un error, amb un **codi**, i res més. Busca el codi a `/srv/suport-dades/errors.log`: allà hi ha el detall. La persona et diu el codi per telèfon i tu trobes la línia. Desfés el canvi.

## 9. Desplegar i mesurar

```bash
$ sudo rsync -a --delete --exclude .git --exclude vulnerable.php ./ /srv/www/suport/
$ sudo chown -R root: /srv/www/suport
```

Primer, una consulta. Omple la taula amb 100.000 tiquets inventats i mira com la resol:

```sql title="sudo mariadb empresa"
INSERT INTO tiquets (empleat_id, assumpte, prioritat, estat, creat_el)
  SELECT 1 + seq % 10, concat('Prova ', seq), 1 + seq % 5, 'tancat', '2026-01-01' + INTERVAL seq MINUTE FROM seq_1_to_100000;
EXPLAIN SELECT id FROM tiquets WHERE empleat_id = 3 ORDER BY creat_el DESC LIMIT 5;
```

`Using filesort` vol dir que ordena tots els d'en Joan per ensenyar-ne cinc. Fes la migració 003 amb un índex per a aquesta consulta, i torna a mirar l'`EXPLAIN`.

Després, el conjunt:

```bash
$ ab -n 200 -c 10 https://suport.empresa.lab/entra.php
```

| Mesura | Abans de l'índex | Després |
| --- | --- | --- |
| Temps de la consulta | | |
| Peticions per segon d'`index.php` (amb la galeta: `ab -C PHPSESSID=…`) | | |
| Percentil 95 | | |

!!! note "Deu peticions amb la mateixa galeta fan cua"
    PHP bloqueja el fitxer de la sessió mentre serveix una pàgina: les peticions d'una **mateixa** persona van d'una en una. Per això aquesta prova dona pocs resultats per segon, i no vol dir que deu persones diferents hagin d'esperar-se. Si una
    pàgina és lenta i ja no ha d'escriure a la sessió, `session_write_close()` l'allibera. Compara-ho amb `entra.php` sense galeta.

L'Anna veu tots els tiquets, ordenats per data: l'índex d'en Joan no li serveix. Quin caldria?

Si puges de 10 a 50 peticions alhora i es col·lapsa, mira quants processos permet el conjunt `suport` i quantes connexions accepta MariaDB. No mesuris mai contra un servidor que no sigui teu.

## 10. Ara, tu

1. Afegeix **comentaris** als tiquets: migració, permisos mínims, funció, formulari i llista. Un empleat només pot comentar els seus.
2. Una pàgina per a tècnics amb els tiquets oberts per departament i el temps mitjà de resolució.

## 11. Lliurament

**Pt6:** repositori sense cap contrasenya (busca-les: `git log -p | grep -i contrasenya`); migracions; `SHOW GRANTS` dels dos comptes; les dues ampliacions; la injecció, amb la consulta que n'ha resultat, i la seva correcció; la transacció desfeta; un error seguit
del codi al registre; `EXPLAIN` abans i després, i la taula de mesures.

## Autoavaluació

??? question "Pots fer `ORDER BY ?` amb un paràmetre?"
    No serveix: el paràmetre és un **valor**, i s'ordenaria per un text constant. Per triar columna, es compara el que arriba amb una llista de noms permesos.

??? question "La web fa servir `root` de MariaDB «perquè així funciona». Què té de dolent?"
    Qualsevol error, o qualsevol injecció, arriba a totes les bases, i a crear usuaris i llegir fitxers.

??? question "En Joan envia `id=8` a mà des del formulari per tancar un tiquet que no és seu. Què l'atura?"
    `canvia_estat()`: comprova el rol abans de tocar res. Que el botó no surti a la seva pantalla no atura ningú.

??? question "Per què `id` és `AUTO_INCREMENT` i no `max(id) + 1`?"
    Perquè dues altes alhora llegirien el mateix màxim, i una fallaria.

??? question "Has publicat una contrasenya en un repositori i l'has esborrada al `commit` següent. Prou?"
    No: continua a l'historial. S'ha de **canviar la contrasenya**.

## Criteris d'avaluació treballats

| Criteri | Apartat |
| --- | --- |
| 6a Identifica els sistemes gestors de bases de dades més utilitzats en entorns web. | 2 i teoria 6.1 |
| 6b Verifica la integració dels sistemes gestors de bases de dades amb el llenguatge de guions de servidors. | 1, 2 |
| 6c Configura en el llenguatge de guions la connexió per a l'accés al sistema gestor de bases de dades. | 2 |
| 6d Crea bases de dades i taules en el gestor utilitzant el llenguatge de guions. | 3 |
| 6e Obté i actualitza la informació emmagatzemada a bases de dades. | 4, 5 |
| 6f* Aplica criteris de seguretat en l'accés dels usuaris, amb consultes parametritzades i comptes de mínim privilegi. | 1, 3, 6, 7 |
| 6g Verifica el funcionament i el rendiment del sistema. | 8, 9 |
