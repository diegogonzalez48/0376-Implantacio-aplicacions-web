# 6. Accés a bases de dades des de llenguatges de guions de servidor

<!-- carpeta: biblioteca -->

!!! abstract "Resultat d'aprenentatge"
    **RA6.** Genera documents web amb accés a bases de dades utilitzant llenguatges de guions de servidors.

    A la pràctica: [Guia del laboratori · A6](../a6-php-bd.md).

Una pàgina connectada a una base mostra sempre l'última dada i permet que molta gent la canviï. També obre un camí entre qualsevol persona d'internet i les dades de l'organització: per això bona part d'aquest bloc és de seguretat.

Els exemples treballen amb la base de la biblioteca:

<!-- prova -->
```bash
$ sqlite3 biblioteca.db < biblioteca.sql
$ sqlite3 biblioteca.db "SELECT titol, exemplars FROM llibres WHERE id < 3"
Xarxes per a tothom|3
Linux de cap a peus|1
```

## 6.1 Integració dels llenguatges de guions de servidor amb els sistemes gestors de bases de dades

### Els motors al web

| Motor | Model | On es troba |
| --- | --- | --- |
| **MariaDB**, MySQL | Relacional | WordPress i la majoria d'aplicacions PHP |
| **PostgreSQL** | Relacional, amb JSON i tipus propis | Odoo, GitLab, aplicacions a mida |
| **SQLite** | Relacional, un fitxer | Llocs petits, aplicacions mòbils |
| **SQL Server**, Oracle | Relacional, propietaris | Empreses grans |
| **MongoDB** | Documents | Dades sense esquema fix |
| **Redis**, **Valkey** | Clau i valor, en memòria | Sessions, memòria cau, cues |

### El controlador

```text
 aplicació ──► interfície (PDO) ──► controlador (pdo_mysql) ──► xarxa o sòcol ──► SGBD
```

| Interfície de PHP | Motors | Comentari |
| --- | --- | --- |
| **PDO** | Molts | Mateixes ordres per a tots |
| `mysqli` | MySQL i MariaDB | Funcions pròpies del motor |
| `pgsql` | PostgreSQL | Igual |

Els altres llenguatges tenen l'equivalent: JDBC (Java), DB-API (Python), ADO.NET (C#).

<!-- prova -->
```bash
$ php -r 'echo in_array("sqlite", PDO::getAvailableDrivers()) ? "hi és" : "falta", "\n";'
hi és
```

### Capes per damunt

| Nivell | Exemple | Avantatge | Inconvenient |
| --- | --- | --- | --- |
| SQL directe | PDO | Control total | Més codi |
| Constructor de consultes | Doctrine DBAL | Menys errors | Una altra sintaxi |
| **ORM** | Eloquent, Doctrine, Django | Treballar amb objectes | Amaga l'SQL: consultes lentes sense saber-ho |

Fins i tot amb un ORM cal saber SQL: quan alguna cosa va lenta, el que es veu al servidor és SQL.

## 6.2 Connexió a bases de dades

<!-- exemple: bd.php -->
```php title="bd.php"
<?php
declare(strict_types=1);

$bd = new PDO('sqlite:' . __DIR__ . '/biblioteca.db');
$bd->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$bd->exec('PRAGMA foreign_keys = ON');
return $bd;
```

Per a altres motors només canvia la **cadena de connexió** (DSN):

| Motor | DSN |
| --- | --- |
| SQLite | `sqlite:/ruta/biblioteca.db` |
| MariaDB, per xarxa | `mysql:host=192.0.2.10;dbname=biblioteca;charset=utf8mb4` |
| MariaDB, per sòcol | `mysql:unix_socket=/run/mysqld/mysqld.sock;dbname=biblioteca;charset=utf8mb4` |
| PostgreSQL | `pgsql:host=192.0.2.10;dbname=biblioteca` |

### Les credencials

| On | Correcte? |
| --- | --- |
| Al codi | No: van al repositori |
| En un fitxer **dins** del directori públic | No |
| En un fitxer fora, amb permisos estrictes | Sí |
| En variables d'entorn | Sí, si no surten a `phpinfo()` ni als registres |
| En un gestor de secrets | Sí, en entorns grans |

### Cost d'una connexió

Obrir-ne una costa temps. En PHP se'n fa **una per petició** i es comparteix. Els serveis permanents fan servir un **grup de connexions** (*pool*). El total de processos de l'aplicació ha de ser més petit que el màxim de connexions del servidor.

Si la connexió va per la xarxa, s'ha de xifrar amb TLS i comprovar-ne el certificat.

## 6.3 Creació de bases de dades i taules

<!-- fitxer: crea.php -->
```php title="crea.php"
<?php
declare(strict_types=1);
$bd = require __DIR__ . '/bd.php';

$bd->exec('CREATE TABLE IF NOT EXISTS socis (
    correu TEXT PRIMARY KEY,
    nom    TEXT NOT NULL,
    alta   TEXT NOT NULL
)');
$taules = $bd->query("SELECT name FROM sqlite_schema WHERE type = 'table' ORDER BY name");
echo implode(', ', $taules->fetchAll(PDO::FETCH_COLUMN)), "\n";
```

<!-- prova -->
```bash
$ php crea.php
llibres, prestecs, socis
```

### Migracions

L'esquema canvia al llarg de la vida de l'aplicació. Cada canvi és un fitxer **numerat**, i una taula apunta quins s'han aplicat:

```text
migracions/
├── 001-inicial.sql
├── 002-socis.sql
└── 003-index-prestecs.sql
```

- Les migracions aplicades no es modifiquen: se n'afegeixen.
- S'executen en desplegar, no a cada visita, i amb un **altre compte** que el de la web.
- Primer a proves, amb una còpia abans.

El compte de l'aplicació no ha de poder crear ni eliminar taules. Els gestors de continguts en són una excepció, perquè les extensions creen les seves.

## 6.4 Recuperació de la informació de la base de dades des d'una pàgina web

<!-- fitxer: llista.php -->
```php title="llista.php"
<?php
declare(strict_types=1);
$bd = require __DIR__ . '/bd.php';

$any = 2023;                                   // a la web vindria de $_GET, validat
$consulta = $bd->prepare('SELECT titol, any FROM llibres WHERE any >= ? ORDER BY any DESC, titol');
$consulta->execute([$any]);
foreach ($consulta as $f) {
    echo "<li>", htmlspecialchars($f['titol']), " ({$f['any']})</li>\n";
}
```

<!-- prova -->
```bash
$ php llista.php
<li>Linux de cap a peus (2025)</li>
<li>Xarxes per a tothom (2024)</li>
<li>Criptografia pas a pas (2023)</li>
```

| Mètode | Torna |
| --- | --- |
| `fetch()` | Una fila, o `false` |
| `fetchAll()` | Totes, en memòria |
| `fetchColumn()` | Un sol valor |
| Recórrer la consulta | Fila per fila: millor si n'hi ha moltes |

### Paginar

Mai es mostren «totes». `LIMIT` i `OFFSET` són senzills, però saltar 100.000 files vol dir llegir-les. Per a llistes llargues es demana «els 20 anteriors a aquest»: `WHERE id < ? ORDER BY id DESC LIMIT 20`.

### El problema N+1

```text
1 consulta  per als 50 llibres
50 consultes, una per llibre, per saber-ne els préstecs
```

Són 51 consultes per una pàgina. Amb una composició (`JOIN`) o un `WHERE llibre_id IN (…)` en són una o dues.

## 6.5 Modificació de la informació emmagatzemada: insercions, actualitzacions i eliminacions

<!-- fitxer: modifica.php -->
```php title="modifica.php"
<?php
declare(strict_types=1);
$bd = require __DIR__ . '/bd.php';

$alta = $bd->prepare('INSERT INTO llibres (titol, any, exemplars) VALUES (:titol, :any, :exemplars)');
$alta->execute(['titol' => 'Núvols i servidors', 'any' => 2026, 'exemplars' => 2]);
$id = (int) $bd->lastInsertId();

$canvi = $bd->prepare('UPDATE llibres SET exemplars = exemplars + 1 WHERE id = ?');
$canvi->execute([$id]);
echo $canvi->rowCount(), " modificat\n";

$baixa = $bd->prepare('DELETE FROM llibres WHERE id = ?');
$baixa->execute([$id]);
$baixa->execute([$id]);
echo $baixa->rowCount(), " eliminats la segona vegada\n";
```

<!-- prova -->
```bash
$ php modifica.php
1 modificat
0 eliminats la segona vegada
```

Modificar zero files **no és un error** per al motor. Si per a l'aplicació ho és, s'ha de comprovar amb `rowCount()`.

### Transaccions

Prestar un llibre són dues operacions: restar un exemplar i apuntar el préstec.

<!-- fitxer: presta.php -->
```php title="presta.php"
<?php
declare(strict_types=1);

function presta(PDO $bd, int $llibre, string $soci): bool
{
    $bd->beginTransaction();
    try {
        $r = $bd->prepare('UPDATE llibres SET exemplars = exemplars - 1 WHERE id = ? AND exemplars > 0');
        $r->execute([$llibre]);
        if ($r->rowCount() === 0) {
            $bd->rollBack();
            return false;
        }
        $bd->prepare('INSERT INTO prestecs (llibre_id, soci, dia) VALUES (?, ?, ?)')
           ->execute([$llibre, $soci, '2027-03-01']);
        $bd->commit();
        return true;
    } catch (Throwable $e) {
        $bd->rollBack();
        throw $e;
    }
}

$bd = require __DIR__ . '/bd.php';
var_dump(presta($bd, 2, 'nuria'));      // en quedava un
var_dump(presta($bd, 2, 'marc'));       // ja no en queda cap
echo $bd->query('SELECT count(*) FROM prestecs')->fetchColumn(), " préstec\n";
```

<!-- prova -->
```bash
$ php presta.php
bool(true)
bool(false)
1 préstec
```

La condició `exemplars > 0` és **dins** de l'`UPDATE`. Si primer es consultés i després es restés, dues persones alhora podrien endur-se l'últim exemplar: és una **condició de cursa**.

### Eliminar o desactivar

Sovint no s'elimina: es marca com a inactiu, per conservar la història. Les dades personals, en canvi, s'han d'esborrar de debò quan s'acaba el termini.

## 6.6 Verificació de la informació

| On | Què comprova | Per què |
| --- | --- | --- |
| Navegador | Format | Comoditat |
| **Aplicació** | Format, regles, permisos | Missatges clars |
| **Base de dades** | Tipus, `NOT NULL`, `CHECK`, `UNIQUE`, claus foranes | És l'última barrera, i val per a totes les aplicacions |

<!-- fitxer: restriccio.php -->
```php title="restriccio.php"
<?php
$bd = require __DIR__ . '/bd.php';
foreach ([[9, 'Any impossible', 3024, 1], [1, 'Identificador repetit', 2020, 1]] as $fila) {
    try {
        $bd->prepare('INSERT INTO llibres VALUES (?, ?, ?, ?)')->execute($fila);
    } catch (PDOException $e) {
        echo $fila[1], ': ', $e->getCode(), "\n";
    }
}
```

<!-- prova -->
```bash
$ php restriccio.php
Any impossible: 23000
Identificador repetit: 23000
```

El codi **SQLSTATE** segueix una norma: els que comencen per **23** volen dir que s'ha trencat una restricció. SQLite i MariaDB donen 23000; PostgreSQL concreta més (23505, valor repetit; 23514, `CHECK`). No serveix «mirar abans si existeix»: entre la mirada i l'alta en pot entrar un altre. Es prova d'inserir i es tracta l'error.

## 6.7 Gestió d'errors

| Situació | Resposta de l'aplicació |
| --- | --- |
| No hi ha resultats | Pàgina normal: «No s'ha trobat res» |
| L'element demanat no existeix | 404 |
| Dada repetida | Tornar el formulari amb l'explicació |
| Bloqueig mutu (*deadlock*) | Reintentar la transacció |
| Base caiguda | 503, i avisar |
| Error de programació | 500, amb un codi que lligui amb el registre |

Amb PDO, `ERRMODE_EXCEPTION` és el mode per defecte des de PHP 8: qualsevol error és una excepció i no passa desapercebut.

Un missatge com `Unknown column 'contrassenya' in 'field list'` a la pantalla ensenya l'estructura de la base. El detall, al registre.

## 6.8 Mecanismes de seguretat i control d'accessos

### Injecció SQL

Passa quan una dada de fora es **barreja** amb el text de la consulta:

<!-- fitxer: injeccio.php -->
```php title="injeccio.php"
<?php
$bd = require __DIR__ . '/bd.php';
$cerca = "x' OR '1'='1";                       // el que escriu l'atacant

$sql = "SELECT count(*) FROM llibres WHERE titol = '$cerca'";
echo $sql, "\n";
echo 'Concatenant: ', $bd->query($sql)->fetchColumn(), "\n";

$bona = $bd->prepare('SELECT count(*) FROM llibres WHERE titol = ?');
$bona->execute([$cerca]);
echo 'Amb paràmetre: ', $bona->fetchColumn(), "\n";
```

<!-- prova -->
```bash
$ php injeccio.php
SELECT count(*) FROM llibres WHERE titol = 'x' OR '1'='1'
Concatenant: 4
Amb paràmetre: 0
```

Amb una consulta **parametritzada**, el motor rep l'ordre i els valors per separat: el valor no es pot convertir en ordre.

| Què ve de fora | Com es posa |
| --- | --- |
| **Valors** | Sempre amb paràmetres |
| **Noms** de taula o columna, `ASC` o `DESC` | No admeten paràmetres: es trien d'una llista fixa |
| Llistes per a `IN` | Un `?` per element |
| Comodins de `LIKE` | El `%` va dins del valor: `execute(["%$text%"])` |

<!-- fitxer: ordena.php -->
```php title="ordena.php"
<?php
$bd = require __DIR__ . '/bd.php';
$demanat = 'any; DROP TABLE llibres';          // ve de l'adreça
$columna = ['titol' => 'titol', 'any' => 'any'][$demanat] ?? 'titol';
echo $bd->query("SELECT titol FROM llibres ORDER BY $columna LIMIT 1")->fetchColumn(), "\n";
```

<!-- prova -->
```bash
$ php ordena.php
Bases de dades <i> SQL
```

### Defensa en profunditat

| Capa | Si falla l'anterior… |
| --- | --- |
| 1. Consultes parametritzades | |
| 2. **Mínim privilegi** del compte | L'atacant només pot el que pot l'aplicació |
| 3. Dades sensibles xifrades o resumides | El que llegeix no li serveix |
| 4. Tallafoc d'aplicacions (WAF) | Atura els intents més coneguts |
| 5. Registre i alertes | Algú se n'adona |

### Qui és l'usuari per a la base?

La web es connecta amb **un** compte, i la base no sap quina persona hi ha al darrere. Per això el control fi és de l'aplicació: cada consulta de dades personals porta la condició de propietat.

```sql
SELECT … FROM prestecs WHERE id = ? AND soci = ?
```

Alguns motors, com PostgreSQL, poden aplicar la condició ells mateixos amb **seguretat per files**.

## 6.9 Verificació del funcionament i proves de rendiment

### Proves

| Tipus | Què comprova |
| --- | --- |
| **Unitària** | Una funció |
| **D'integració** | Funció i base, amb una base de proves |
| **De sistema** | L'aplicació sencera, com si fos un navegador |
| **De seguretat** | Que el que s'ha de rebutjar es rebutja |
| **De càrrega** | Quantes persones alhora |

Les dades de prova han de tenir casos difícils: accents, apòstrofs, camps buits, textos llargs i, sobretot, **volum**. Amb deu files tot va ràpid.

### Trobar una consulta lenta

1. Registre de consultes lentes.
2. `EXPLAIN`: com la resol el motor.
3. Índex, o reescriure-la.
4. Tornar a mesurar.

<!-- prova -->
```bash
$ sqlite3 biblioteca.db "EXPLAIN QUERY PLAN SELECT * FROM prestecs WHERE soci = 'nuria'"
QUERY PLAN
`--SCAN prestecs
$ sqlite3 biblioteca.db "CREATE INDEX prestecs_soci ON prestecs (soci)"
$ sqlite3 biblioteca.db "EXPLAIN QUERY PLAN SELECT * FROM prestecs WHERE soci = 'nuria'"
QUERY PLAN
`--SEARCH prestecs USING INDEX prestecs_soci (soci=?)
```

`SCAN` llegeix tota la taula; `SEARCH`, només el que cal.

### Proves de càrrega

| Mesura | Significat |
| --- | --- |
| **Peticions per segon** | Capacitat |
| **Latència mitjana** | Enganya: amaga els casos dolents |
| **Percentil 95** | El 95 % va més ràpid que això |
| **Taxa d'errors** | Ha de ser zero a la càrrega prevista |

Es puja la càrrega a poc a poc fins que la latència es dispara: allà hi ha un coll d'ampolla. Pot ser la CPU, la memòria, els processos de PHP, les connexions de la base o un bloqueig. Es canvia **una cosa cada vegada**. I només contra sistemes propis: contra un d'altri és un atac.

### Memòria cau

Guardar el resultat d'una consulta cara evita repetir-la. El problema difícil és saber **quan** deixa de ser vàlid: per temps, o esborrant-lo quan canvia la dada.

## Complements

### Una llista per revisar qualsevol pàgina

- [ ] Comprova qui és la persona i si pot fer-ho.
- [ ] Valida tot el que arriba.
- [ ] Fa servir paràmetres a totes les consultes.
- [ ] Escriu en una transacció si toca més d'una taula.
- [ ] Escapa tot el que mostra.
- [ ] Té un límit de files.
- [ ] No ensenya errors interns.

### Glossari

| Terme | Definició |
| --- | --- |
| **DSN** | Cadena que diu amb quin controlador i a quina base s'ha de connectar |
| **CRUD** | Crear, llegir, modificar i eliminar |
| **Consulta preparada** | Consulta analitzada abans de rebre els valors |
| **SQLSTATE** | Codi d'error normalitzat de cinc caràcters |

## Preguntes de repàs

??? question "Una aplicació concatena un número: `WHERE id = $id`. Com que no hi ha cometes, és segura?"
    Al contrari: no cal ni tancar-les. `1 OR 1=1` ja funciona.

??? question "Quins permisos necessita un web que només mostra un catàleg?"
    `SELECT` sobre les taules del catàleg, i res més.

??? question "Dues persones reserven l'últim exemplar en el mateix instant. Com ho garanteixes?"
    Amb la condició dins de l'`UPDATE` i mirant quantes files ha modificat, dins d'una transacció.

??? question "La mitjana de resposta és de 200 ms i el percentil 95, de 4 s. Va bé?"
    No: una de cada vint peticions triga més de 4 segons. La mitjana ho amaga.

??? question "Per què la migració no l'executa la web en arrencar?"
    Perquè el seu compte no ha de tenir permís per canviar l'esquema, i perquè dues peticions alhora la podrien executar dues vegades.

## Criteris d'avaluació

| Criteri | Apartat |
| --- | --- |
| 6a Identifica els sistemes gestors de bases de dades més utilitzats en entorns web. | 6.1 |
| 6b Verifica la integració dels sistemes gestors de bases de dades amb el llenguatge de guions de servidors. | 6.1 |
| 6c Configura en el llenguatge de guions la connexió per a l'accés al sistema gestor de bases de dades. | 6.2 |
| 6d Crea bases de dades i taules en el gestor utilitzant el llenguatge de guions. | 6.3 |
| 6e Obté i actualitza la informació emmagatzemada a bases de dades. | 6.4, 6.5 |
| 6f* Aplica criteris de seguretat en l'accés dels usuaris, amb consultes parametritzades i comptes de mínim privilegi. | 6.8 |
| 6g Verifica el funcionament i el rendiment del sistema. | 6.9 |
