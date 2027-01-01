# 5. Programació de documents web utilitzant llenguatges de guions de servidor

<!-- carpeta: biblioteca -->

!!! abstract "Resultat d'aprenentatge"
    **RA5.** Genera documents web utilitzant llenguatges de guions de servidor.

    A la pràctica: [Guia del laboratori · A5](../a5-php.md).

Un **guió de servidor** és un programa que s'executa quan algú demana una pàgina i n'escriu el contingut. El navegador en rep el resultat, mai el codi.

## 5.1 Classificació

| Llenguatge | Entorns habituals | On es troba |
| --- | --- | --- |
| **PHP** | Laravel, Symfony | WordPress, Drupal, Moodle, Nextcloud, MediaWiki |
| **Python** | Django, Flask, FastAPI | Aplicacions de dades, Odoo |
| **JavaScript**, TypeScript | Node.js: Express, Next.js | Temps real, el mateix llenguatge al client |
| **Java**, Kotlin | Spring, Jakarta EE | Banca, administració |
| **C#** | ASP.NET Core | Empreses amb Microsoft |
| **Ruby** | Rails | GitLab, Discourse |
| **Go** | Biblioteca estàndard | Serveis i infraestructura |

| Criteri | Classes |
| --- | --- |
| Execució | **Interpretat** (PHP, Python) o **compilat** (Go; Java i C#, a un codi intermedi) |
| Tipus | **Dinàmics** (PHP, Python, JavaScript) o **estàtics** (Java, C#, Go) |
| Model | Un procés per petició (PHP) o servei permanent (la resta) |

Aquí farem servir **PHP**: és el que hi ha darrere de moltes de les aplicacions que un administrador instal·la. Les distribucions amb suport llarg mantenen la seva versió pel seu compte.

| Versió de PHP | Suport de seguretat fins al |
| --- | --- |
| 8.6 | 31/12/2030 |
| 8.5 | 31/12/2029 |
| 8.4 | 31/12/2028 |
| 8.3 | 31/12/2027 |
| 8.2 | 31/12/2026 |

## 5.2 Integració amb els llenguatges de marques

Un fitxer PHP és text amb trossos de codi entre `<?php` i `?>`. Tot el que és fora surt tal com és.

<!-- fitxer: pagina.php -->
```php title="pagina.php"
<?php
$llibres = ['Xarxes per a tothom', 'Bases de dades <i> SQL'];
?>
<ul>
<?php foreach ($llibres as $titol): ?>
  <li><?= htmlspecialchars($titol) ?></li>
<?php endforeach ?>
</ul>
```

<!-- prova -->
```bash
$ php pagina.php
<ul>
  <li>Xarxes per a tothom</li>
  <li>Bases de dades &lt;i&gt; SQL</li>
</ul>
```

El segon títol porta una etiqueta. Sense `htmlspecialchars`, la resta de la pàgina sortiria en cursiva; amb un `<script>`, executaria codi. És l'**escapament**, i depèn d'**on** s'escriu la dada:

| Context | Com |
| --- | --- |
| Text o atribut HTML | `htmlspecialchars($x)` |
| Tros d'una adreça | `rawurlencode($x)` |
| Dins de JavaScript | `json_encode($x, JSON_HEX_TAG)`, o millor un atribut `data-` |
| SQL | Paràmetres ([bloc 6](6-bases-dades.md)) |
| Ordre del sistema | `escapeshellarg($x)`, o millor no fer-ho |

### Separar la lògica de la presentació

Primer es decideix, després s'escriu. Una pàgina que barreja consultes, condicions i HTML no la pot corregir ningú. Els entorns de treball ho formalitzen amb el patró **MVC**: model (dades), vista (HTML) i controlador (qui decideix).

La resposta no sempre és HTML:

<!-- fitxer: api.php -->
```php title="api.php"
<?php
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['titol' => 'Criptografia pas a pas', 'any' => 2023], JSON_UNESCAPED_UNICODE), "\n";
```

<!-- prova -->
```bash
$ php api.php
{"titol":"Criptografia pas a pas","any":2023}
```

Les **capçaleres** s'envien abans que el contingut. Si el fitxer ja ha escrit alguna cosa, encara que sigui una línia en blanc, surt `headers already sent`.

## 5.3 Sintaxi

| Regla | Exemple |
| --- | --- |
| Cada instrucció acaba amb `;` | `$x = 3;` |
| Els blocs van entre claus | `if ($x > 2) { … }` |
| Les variables comencen per `$` | `$titol` |
| Les majúscules compten a les variables | `$Titol` és una altra |
| `declare(strict_types=1);` a la primera línia | Els tipus no es converteixen sols |
| Si el fitxer és només PHP, no es tanca amb `?>` | Evita espais al final |

<!-- fitxer: estricte.php -->
```php title="estricte.php"
<?php
declare(strict_types=1);

function doble(int $n): int
{
    return $n * 2;
}

echo doble(4), "\n";
try {
    echo doble('4');
} catch (TypeError $e) {
    echo "No accepta un text\n";
}
```

<!-- prova -->
```bash
$ php estricte.php
8
No accepta un text
```

## 5.4 Eines d'edició de codi

| Eina | Què aporta |
| --- | --- |
| **Editor** amb servidor de llenguatge (VS Code, PhpStorm, Neovim) | Autocompletar, saltar a la definició, errors mentre s'escriu |
| `php -l` | Comprovar la sintaxi |
| `php -a` | Provar línies |
| **PHPStan**, Psalm | Trobar errors sense executar |
| **PHP CS Fixer** | Mateix estil per a tothom (norma PER) |
| **Xdebug** | Execució pas a pas |
| **PHPUnit** | Proves automàtiques |
| **Composer** | Biblioteques |
| **Git** | Historial, i tornar enrere |

<!-- fitxer: trencat.php -->
```php title="trencat.php"
<?php
if (true) {
    echo 'falta una clau';
```

<!-- prova: falla -->
```bash
$ php -l trencat.php 2>/dev/null
…
Errors parsing trencat.php
```

## 5.5 Elements del llenguatge

### Variables i tipus

| Tipus | Exemple |
| --- | --- |
| `int` | `42` |
| `float` | `3.5` |
| `string` | `'text'`, `"amb $variables"` |
| `bool` | `true`, `false` |
| `array` | `[1, 2]`, `['any' => 2024]` |
| `null` | Sense valor |
| Objecte | `new DateTimeImmutable()` |

Les constants no canvien: `const DIES_PRESTEC = 21;`.

### Operadors

| Grup | Operadors |
| --- | --- |
| Aritmètics | `+ - * / % **` |
| Text | `.` (unir) |
| Comparació | `=== !== < > <= >= <=>` |
| Lògics | `&& || !` |
| Valor absent | `??` («si no existeix, això»), `??=`, `?->` |

`==` converteix abans de comparar, i dona sorpreses. `===` compara valor **i** tipus.

<!-- fitxer: compara.php -->
```php title="compara.php"
<?php
var_dump('10' == '1e1', '10' === '1e1');
var_dump(0.1 + 0.2 === 0.3);
var_dump(round(0.1 + 0.2, 2) === 0.3);
```

<!-- prova -->
```bash
$ php compara.php
bool(true)
bool(false)
bool(false)
bool(true)
```

Els decimals no són exactes. Els diners es desen en cèntims, amb enters, o amb un tipus decimal a la base de dades.

### Vectors

Són llistes i diccionaris alhora, i conserven l'ordre:

<!-- fitxer: vectors.php -->
```php title="vectors.php"
<?php
$llibre = ['titol' => 'Linux de cap a peus', 'any' => 2025];
$llibre['exemplars'] = 1;
unset($llibre['any']);
echo count($llibre), ' ', implode(', ', array_keys($llibre)), "\n";

['titol' => $titol] = $llibre;
echo $titol, "\n";
echo $llibre['autor'] ?? 'Autoria desconeguda', "\n";
```

<!-- prova -->
```bash
$ php vectors.php
2 titol, exemplars
Linux de cap a peus
Autoria desconeguda
```

### Control de flux

<!-- fitxer: control.php -->
```php title="control.php"
<?php
$llibres = [['Xarxes', 3], ['Linux', 1], ['SQL', 0]];

foreach ($llibres as [$titol, $exemplars]) {
    if ($exemplars === 0) {
        continue;                       // passa al següent
    }
    $estat = match (true) {
        $exemplars === 1 => 'últim exemplar',
        default          => "$exemplars exemplars",
    };
    echo "$titol: $estat\n";
}

for ($dies = 21, $total = 0; $dies > 0; $dies -= 7) {
    $total++;
}
echo "$total setmanes\n";
```

<!-- prova -->
```bash
$ php control.php
Xarxes: 3 exemplars
Linux: últim exemplar
3 setmanes
```

| Estructura | Quan |
| --- | --- |
| `if` / `elseif` / `else` | Condicions |
| `match` | Triar un valor entre diversos. Compara amb `===` i dona error si no n'hi ha cap |
| `foreach` | Recórrer un vector |
| `for` | Un nombre conegut de voltes |
| `while`, `do … while` | Mentre es compleixi una condició |
| `break`, `continue` | Sortir del bucle, o saltar a la volta següent |

## 5.6 Comentaris

```php
// Una línia
# També una línia
/* Diverses
   línies */
```

Els blocs **PHPDoc** els llegeixen els editors i els analitzadors:

```php
/**
 * Dies de retard d'un préstec.
 *
 * @param DateTimeImmutable $limit últim dia per tornar-lo
 * @return int 0 si encara hi és a temps
 */
```

Un bon comentari diu **per què**, no **què**. `$i++; // suma 1` no aporta res. `// 21 dies: ho fixa el reglament` sí. Un comentari que ja no és cert és pitjor que cap. I mai contrasenyes: els comentaris també van al repositori.

## 5.7 Funcions integrades i d'usuari

### Integrades

| Grup | Funcions |
| --- | --- |
| Text | `trim`, `mb_strlen`, `mb_substr`, `str_contains`, `explode`, `implode`, `sprintf` |
| Vectors | `count`, `array_map`, `array_filter`, `array_column`, `usort`, `in_array` |
| Dates | `date`, `DateTimeImmutable` |
| Nombres | `round`, `intdiv`, `random_int`, `number_format` |
| Fitxers | `file_get_contents`, `file_put_contents`, `is_file` |

Les que comencen per `mb_` compten **caràcters**; les altres, bytes:

<!-- prova -->
```bash
$ php -r 'echo strlen("ç"), " ", mb_strlen("ç"), "\n";'
2 1
```

### D'usuari

<!-- fitxer: retard.php -->
```php title="retard.php"
<?php
declare(strict_types=1);

const DIES_PRESTEC = 21;

/** Dies de retard, o 0 si encara hi és a temps. */
function dies_retard(DateTimeImmutable $prestat, DateTimeImmutable $avui, int $termini = DIES_PRESTEC): int
{
    $limit = $prestat->modify("+$termini days");
    return $avui > $limit ? $limit->diff($avui)->days : 0;
}

$avui = new DateTimeImmutable('2027-03-31');
echo dies_retard(new DateTimeImmutable('2027-03-01'), $avui), "\n";
echo dies_retard(new DateTimeImmutable('2027-03-20'), $avui), "\n";
echo dies_retard(new DateTimeImmutable('2027-03-01'), $avui, termini: 60), "\n";
```

<!-- prova -->
```bash
$ php retard.php
9
0
0
```

- Rep el que necessita com a **paràmetres** i torna un resultat. `$avui` és un paràmetre: així es pot provar qualsevol dia.
- Les variables de dins no es veuen des de fora, ni al revés.
- Una funció, una feina. Si el nom necessita una «i», en són dues.

Per compartir codi: `require` atura el programa si falta el fitxer; `include` només avisa; `require_once` no el carrega dues vegades. Mai s'inclou un fitxer amb un nom que vingui de l'usuari.

## 5.8 Gestió d'errors

| Tipus | Exemple | Què passa |
| --- | --- | --- |
| **De sintaxi** | Falta un `;` | No s'executa res |
| **Excepció** o error | Un tipus incorrecte, una consulta fallida | S'atura si ningú no la captura |
| **Avís** | Una clau que no existeix | Continua, amb un resultat dubtós |
| **De lògica** | `<` en lloc de `<=` | Cap missatge: només el troben les proves |

<!-- fitxer: errors.php -->
```php title="errors.php"
<?php
declare(strict_types=1);

function carrega(string $fitxer): array
{
    if (!is_file($fitxer)) {
        throw new RuntimeException("No existeix $fitxer");
    }
    return json_decode(file_get_contents($fitxer), true, flags: JSON_THROW_ON_ERROR);
}

try {
    carrega('socis.json');
} catch (RuntimeException $e) {
    echo 'Per a la persona: torna-ho a provar més tard.', "\n";
    error_log('Per al registre: ' . $e->getMessage());
} finally {
    echo "Això passa sempre\n";
}
```

<!-- prova -->
```bash
$ php errors.php 2>/dev/null
Per a la persona: torna-ho a provar més tard.
Això passa sempre
```

Es captura una excepció només si se'n pot fer alguna cosa. Un `catch` buit amaga l'avaria i la fa sortir en un altre lloc.

| | Desenvolupament | Producció |
| --- | --- | --- |
| A la pantalla | Tot el detall | Un missatge i un codi |
| Al registre | Tot | Tot, sense contrasenyes ni dades personals |
| Codi HTTP | El que toqui | El que toqui: una pàgina d'error amb 200 enganya tothom |

## 5.9 Mecanismes d'introducció d'informació: formularis

```html
<form method="post" action="reserva.php">
  <label>Correu <input type="email" name="correu" required></label>
  <button>Reserva</button>
</form>
```

| Variable | Contingut |
| --- | --- |
| `$_GET` | Paràmetres de l'adreça |
| `$_POST` | Cos d'un formulari |
| `$_FILES` | Fitxers pujats |
| `$_COOKIE` | Galetes |
| `$_SERVER` | Mètode, adreça del client, capçaleres |

Tot això ve de fora i **pot ser qualsevol cosa**, fins i tot un vector on s'esperava un text.

### Validar

<!-- fitxer: valida.php -->
```php title="valida.php"
<?php
declare(strict_types=1);

function valida(array $entrada): array
{
    $errors = [];
    $correu = filter_var($entrada['correu'] ?? null, FILTER_VALIDATE_EMAIL);
    if ($correu === false) {
        $errors[] = 'El correu no és vàlid';
    }
    $exemplars = filter_var($entrada['exemplars'] ?? null, FILTER_VALIDATE_INT,
                            ['options' => ['min_range' => 1, 'max_range' => 3]]);
    if ($exemplars === false) {
        $errors[] = 'Pots reservar entre 1 i 3 exemplars';
    }
    return $errors;
}

echo implode('; ', valida(['correu' => 'nuria@example.org', 'exemplars' => '2'])) ?: 'correcte', "\n";
echo implode('; ', valida(['correu' => 'nuria', 'exemplars' => '99'])), "\n";
```

<!-- prova -->
```bash
$ php valida.php
correcte
El correu no és vàlid; Pots reservar entre 1 i 3 exemplars
```

| Regla | Exemple |
| --- | --- |
| Dir què s'accepta, no què es prohibeix | Una llista de valors, un rang |
| Tipus, llargada, rang i format | |
| Regles de negoci | Queden exemplars? |
| En cas d'error, tornar el formulari amb el que s'havia escrit | Codi 422 |

### El patró POST, redirecció, GET

Després de desar, el servidor respon **303** cap a una altra pàgina. Si la persona recarrega, repeteix la consulta i no l'alta.

### Fitxers

| Comprovació | Per què |
| --- | --- |
| Mida | Omplir el disc |
| Contingut, amb `finfo` | El tipus que diu el navegador es pot falsejar. Tampoc no n'hi ha prou: vegeu l'aprofundiment |
| Nom i **extensió** nous, triats per nosaltres | `../../index.php`, `foto.jpg.php` |
| Desar fora del directori públic | Que no s'executi |

### CSRF

Una altra web pot fer que el teu navegador envii un formulari a un lloc on tens la sessió oberta. Es defensa amb un **valor secret** a cada formulari, que es compara en rebre'l, i amb la galeta `SameSite`.

## 5.10 Autenticació d'usuaris

Es desa un **resum** de la contrasenya fet amb una funció lenta i amb sal:

<!-- fitxer: clau.php -->
```php title="clau.php"
<?php
$resum = password_hash('una frase prou llarga', PASSWORD_DEFAULT);
var_dump(password_verify('una frase prou llarga', $resum));
var_dump(password_verify('una altra', $resum));
var_dump($resum === password_hash('una frase prou llarga', PASSWORD_DEFAULT));
```

<!-- prova -->
```bash
$ php clau.php
bool(true)
bool(false)
bool(false)
```

La mateixa contrasenya dona dos resums diferents, perquè la sal és aleatòria. Per això no es poden comparar amb `===`.

| Funció | Serveix? |
| --- | --- |
| Text pla | No |
| MD5, SHA-1, SHA-256 | No: massa ràpides |
| **bcrypt**, **Argon2id** | Sí |

| Mètode | Descripció |
| --- | --- |
| **Formulari i sessió** | El més habitual |
| **Bàsica** d'HTTP | El navegador envia la contrasenya a cada petició. Només amb HTTPS, i per a coses senzilles |
| **Delegada** (OpenID Connect, SAML) | Un altre servei comprova qui ets. L'aplicació no veu mai la contrasenya |
| **Clau d'accés** (*passkey*) | Criptografia, sense contrasenya; resisteix la pesca |

També cal: límit d'intents, missatge d'error únic, segon factor, i una recuperació de contrasenya amb un enllaç d'un sol ús que caduqui.

## 5.11 Control d'accessos

| Pregunta | Nom | Error |
| --- | --- | --- |
| Qui ets? | Autenticació | 401, o anar a la pàgina d'entrada |
| Pots fer això? | Autorització | 403 |

| Model | Exemple |
| --- | --- |
| Per **rol** (RBAC) | Només els bibliotecaris donen d'alta llibres |
| Per **propietat** | Cada soci veu els seus préstecs |
| Per **atributs** (ABAC) | Només en horari d'obertura |

La fallada més freqüent és comprovar el rol i oblidar la **propietat**: `prestec.php?id=17` funciona, i `id=18` ensenya el d'una altra persona. S'anomena *referència insegura a objectes* (IDOR).

1. **Denegar per defecte.**
2. Comprovar-ho **al servidor**, a cada petició i a prop de les dades.
3. Amagar un botó no és control d'accés.

## 5.12 Sessions

[![Entrar dona una galeta nova, cada petició la torna, i després de desar el servidor respon 303](../assets/images/sessio-prg.svg){ width="800" loading=lazy }](../assets/images/sessio-prg.svg)

HTTP no té memòria. Una **galeta** és un text petit que el servidor dona al navegador i aquest torna a cada petició. Una **sessió** desa les dades al servidor i només posa l'identificador a la galeta.

| | Galeta | Sessió |
| --- | --- | --- |
| On són les dades | Al navegador | Al servidor |
| Les pot canviar l'usuari? | Sí | No |
| Per a | Preferències | Identitat, cistella |

| Atribut | Efecte |
| --- | --- |
| `Secure` | Només per HTTPS |
| `HttpOnly` | JavaScript no la pot llegir |
| `SameSite` | No s'envia des d'altres webs (`Lax`, `Strict`) |
| `Max-Age` | Quan caduca |

```php
session_start();
$_SESSION['soci'] = 'nuria';      // desar
session_regenerate_id(true);      // en entrar: identificador nou
```

| Atac | Defensa |
| --- | --- |
| **Robatori** de l'identificador | HTTPS, `HttpOnly`, caducitat |
| **Fixació**: l'atacant en posa un que ja coneix | Regenerar-lo en entrar, i `session.use_strict_mode=1` |
| Sessió oblidada | Caducitat per inactivitat i botó de sortir |

L'**aïllament** entre usuaris es comprova amb dos navegadors: el que fa un no ha d'aparèixer a l'altre. L'aïllament entre **aplicacions** es fa amb usuaris del sistema i directoris de sessió diferents.

Altres mecanismes de persistència: camps ocults (l'usuari els pot canviar), paràmetres a l'adreça, emmagatzematge del navegador i, per a tot el que ha de durar, la base de dades.

## 5.13 Configuració de l'intèrpret

| Nivell | On | Abast |
| --- | --- | --- |
| General | `php.ini` i `conf.d/` | Tot el servidor, per a cada manera d'executar-se |
| Conjunt | Fitxer del *pool* de FPM | Un lloc |
| Directori | `.user.ini` | Una aplicació |
| Execució | `ini_set()` | Un guió, i no totes les directives |

<!-- prova -->
```bash
$ php -d memory_limit=64M -r 'echo ini_get("memory_limit"), "\n";'
64M
```

| Directiva | Controla |
| --- | --- |
| `memory_limit`, `max_execution_time` | Que un guió no s'ho mengi tot |
| `error_reporting`, `display_errors`, `log_errors` | Errors |
| `open_basedir` | A quins directoris es pot accedir |
| `disable_functions` | Funcions prohibides |
| `allow_url_include` | Ha de ser sempre `Off` |
| `session.*` | Sessions |
| `opcache.*` | Memòria cau del codi |

`php --ini` diu quins fitxers s'han llegit **al terminal**. Els de la web poden ser uns altres.

## Complements

### Llegir documentació en anglès

| Paraula | Vol dir |
| --- | --- |
| *Deprecated* | Encara funciona i es retirarà |
| *Return values* | Què torna, i què torna **quan falla** |
| *Changelog* | Des de quina versió és així |
| *Undefined array key* | Clau que no existeix al vector |
| *Allowed memory size exhausted* | S'ha arribat a `memory_limit` |

### Injecció d'ordres

Passar una dada de fora a `exec()` o `shell_exec()` permet afegir-hi una altra ordre amb `;`. Gairebé sempre hi ha una funció de PHP que fa el mateix sense obrir un terminal.

## Aprofundiment

### Comparacions que enganyen

<!-- fitxer: enganys.php -->
```php title="enganys.php"
<?php
var_dump('0e12345' == '0e67890');              // dos textos ben diferents
var_dump(in_array('1abc', [1, 2, 3]));
var_dump(in_array('1', [1, 2, 3], strict: true));
var_dump(empty('0'));                          // un zero escrit per l'usuari
var_dump('' ?? 'buit', '' ?: 'buit');
```

<!-- prova -->
```bash
$ php enganys.php
bool(true)
bool(false)
bool(false)
bool(true)
string(0) ""
string(4) "buit"
```

| Línia | Explicació |
| --- | --- |
| 1 | Tots dos semblen nombres (0 × 10ⁿ), i `==` els compara com a zero |
| 2 | Des de PHP 8, `'1abc'` ja no es converteix en 1. En versions antigues sortia `true` |
| 3 | Amb `strict: true` també compta el tipus: `'1'` no és `1` |
| 4 | `empty` considera buit el text `'0'`: un formulari que demana «quants fills» rebutjaria el zero |
| 5 | `??` mira si és `null`; `?:` mira si és «fals» |

La regla: `===`, `in_array(…, strict: true)` i `=== ''`. Per comparar secrets, `hash_equals()`.

### Una pujada segura

El fitxer d'aquest exemple comença amb els bytes d'un JPEG i a dins hi porta codi:

<!-- fitxer: pujada.php -->
```php title="pujada.php"
<?php
declare(strict_types=1);

const PERMESOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];

function nom_segur(string $fitxer): ?string
{
    $tipus = (new finfo(FILEINFO_MIME_TYPE))->file($fitxer);
    $extensio = PERMESOS[$tipus] ?? null;
    return $extensio === null ? null : bin2hex(random_bytes(8)) . ".$extensio";
}

file_put_contents('foto.jpg.php', "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00<?php echo 'codi';");
file_put_contents('nota.txt', 'hola');

echo (new finfo(FILEINFO_MIME_TYPE))->file('foto.jpg.php'), "\n";
echo preg_replace('/^\w{16}/', '(aleatori)', nom_segur('foto.jpg.php')), "\n";
var_dump(nom_segur('nota.txt'));
```

<!-- prova -->
```bash
$ php pujada.php
image/jpeg
(aleatori).jpg
NULL
```

`finfo` s'ha **deixat enganyar**: diu que és un JPEG. El que ens salva és que el fitxer es desa amb un nom nou i amb **la nostra extensió**, `.jpg`, i el servidor web ja no l'executarà. Si a més es desa fora del directori públic, hi ha dues barreres.

### Testimoni contra CSRF

<!-- fitxer: csrf.php -->
```php title="csrf.php"
<?php
declare(strict_types=1);

function testimoni(array &$sessio): string
{
    return $sessio['csrf'] ??= bin2hex(random_bytes(32));
}

function es_nostre(array $sessio, mixed $rebut): bool
{
    return is_string($rebut) && isset($sessio['csrf']) && hash_equals($sessio['csrf'], $rebut);
}

$sessio = [];                                  // a la web, $_SESSION
$bo = testimoni($sessio);
var_dump(strlen($bo), es_nostre($sessio, $bo));
var_dump(es_nostre($sessio, 'inventat'), es_nostre($sessio, null), es_nostre($sessio, ['x']));
```

<!-- prova -->
```bash
$ php csrf.php
int(64)
bool(true)
bool(false)
bool(false)
bool(false)
```

El formulari porta el valor en un camp ocult. Una altra web pot enviar el formulari, però **no pot llegir** aquest valor. Els dos últims casos importen: el camp pot faltar o arribar com a vector, i el programa no ha de petar.

### El de l'altre

La fallada IDOR i la correcció, l'una al costat de l'altra:

<!-- fitxer: propietat.php -->
```php title="propietat.php"
<?php
declare(strict_types=1);

const PRESTECS = [17 => ['soci' => 'nuria', 'llibre' => 'Xarxes'], 18 => ['soci' => 'marc', 'llibre' => 'Linux']];

function malament(int $id): string
{
    return PRESTECS[$id]['llibre'] ?? '404';
}

function be(int $id, string $soci): string
{
    $p = PRESTECS[$id] ?? null;
    return $p !== null && $p['soci'] === $soci ? $p['llibre'] : '404';
}

echo 'Malament, la nuria demana el 18: ', malament(18), "\n";
echo 'Bé, la nuria demana el 18: ', be(18, 'nuria'), "\n";
echo 'Bé, la nuria demana el 17: ', be(17, 'nuria'), "\n";
```

<!-- prova -->
```bash
$ php propietat.php
Malament, la nuria demana el 18: Linux
Bé, la nuria demana el 18: 404
Bé, la nuria demana el 17: Xarxes
```

La resposta és **404** i no 403: un 403 confirmaria que el préstec 18 existeix.

### Robar una sessió sense saber la contrasenya

Prova real, amb la configuració de PHP per defecte:

| Pas | Qui | Què passa |
| --- | --- | --- |
| 1 | Atacant | Tria un identificador, `aaaa…`, i aconsegueix que la víctima el faci servir |
| 2 | Víctima | Entra amb la seva contrasenya. PHP **accepta** aquell identificador |
| 3 | Atacant | Demana la pàgina amb `aaaa…` i el servidor contesta: `nuria` |

És la **fixació de sessió**. Dues línies la tanquen: `session_regenerate_id(true)` en entrar i `session.use_strict_mode=1`, que fa rebutjar els identificadors que no ha creat el servidor. A PHP ve **desactivat**.

```ini title="Sessions, com haurien de ser"
session.use_strict_mode = 1
session.cookie_httponly = 1
session.cookie_secure   = 1
session.cookie_samesite = Lax
```

### Per què ha de ser lent

Temps de calcular **un** resum, mesurat al laboratori:

| Funció | Temps | Intents per segon, amb un sol nucli |
| --- | --- | --- |
| MD5 | — | 6 100 000 |
| SHA-256 | — | 2 700 000 |
| bcrypt, cost 10 | 60 ms | 17 |
| bcrypt, cost 12 | 239 ms | **4** |
| bcrypt, cost 14 | 953 ms | 1 |

Cada unitat de cost dobla el temps. Una persona no nota 0,2 segons en entrar; qui ha robat la base passa de milions d'intents a quatre. Amb targetes gràfiques les xifres pugen molt per a MD5 i ben poc per a bcrypt. Des de PHP 8.4, el cost per defecte és 12.

### Proves en vint línies

<!-- fitxer: prova-retard.php -->
```php title="prova-retard.php"
<?php
declare(strict_types=1);

function dies_retard(string $prestat, string $avui, int $termini = 21): int
{
    $limit = (new DateTimeImmutable($prestat))->modify("+$termini days");
    $dia = new DateTimeImmutable($avui);
    return $dia > $limit ? $limit->diff($dia)->days : 0;
}

$casos = [
    'el mateix dia'      => ['2027-03-01', '2027-03-01', 0],
    'just el límit'      => ['2027-03-01', '2027-03-22', 0],
    'un dia tard'        => ['2027-03-01', '2027-03-23', 1],
    'any de traspàs'     => ['2028-02-10', '2028-03-03', 1],
    'canvi d\'any'       => ['2026-12-20', '2027-01-12', 2],
];
foreach ($casos as $nom => [$prestat, $avui, $esperat]) {
    $surt = dies_retard($prestat, $avui);
    echo $surt === $esperat ? 'BÉ ' : 'MAL', " $nom: $surt\n";
}
```

<!-- prova -->
```bash
$ php prova-retard.php
BÉ  el mateix dia: 0
BÉ  just el límit: 0
BÉ  un dia tard: 1
BÉ  any de traspàs: 1
BÉ  canvi d'any: 2
```

Els casos bons són als **límits**: zero, just el màxim, un més, i les dates estranyes. Els errors de lògica viuen allà.

### Els deu riscos més importants

La llista **OWASP Top 10** de 2025 i on es treballa:

| | Risc | On |
| --- | --- | --- |
| A01 | Control d'accés trencat | 5.11, IDOR |
| A02 | Configuració insegura | 1.5, 5.13 |
| A03 | Cadena de subministrament del programari | 1.5, 3.4 |
| A04 | Fallades criptogràfiques | 5.10 |
| A05 | Injecció | 5.2, 6.8 |
| A06 | Disseny insegur | 7.1 |
| A07 | Fallades d'autenticació | 5.10, 5.12 |
| A08 | Integritat del programari i de les dades | 2.4, 7.5 |
| A09 | Registre i alertes insuficients | 3.3 |
| A10 | Mala gestió de les condicions excepcionals | 5.8 |

## Exercicis resolts

??? example "1. Troba els errors"
    ```php
    <?php
    $nom = $_GET['nom'];
    echo "<h1>Hola, $nom</h1>";
    if ($_COOKIE['rol'] == 'admin') {
        include $_GET['pagina'] . '.php';
    }
    ```

    Cinc: 1. `$_GET['nom']` pot no existir. 2. S'escriu **sense escapar** (XSS). 3. El rol ve d'una **galeta**, que l'usuari pot canviar. 4. Un `include` amb un nom de fora permet carregar fitxers que no toquen: cal una llista tancada. 5. `==` en lloc de `===`.

??? example "2. Escriu la funció"
    Fes `inicials`, que de «Núria Òdena  Puig» torni «NÒP».

    <!-- fitxer: inicials.php -->
    ```php title="inicials.php"
    <?php
    declare(strict_types=1);

    function inicials(string $nom): string
    {
        $paraules = preg_split('/\s+/u', trim($nom), flags: PREG_SPLIT_NO_EMPTY);
        return implode('', array_map(fn(string $p): string => mb_strtoupper(mb_substr($p, 0, 1)), $paraules));
    }

    echo inicials('Núria Òdena  Puig'), ' ', inicials('marc'), ' [', inicials('  '), "]\n";
    ```

    <!-- prova -->
    ```bash
    $ php inicials.php
    NÒP M []
    ```

    Amb `substr` en lloc de `mb_substr`, la «Ò» sortiria tallada per la meitat. L'expressió `\s+` resol els dos espais seguits, i el text buit no dona cap error.

??? example "3. Galeta, sessió o base?"
    On desaries: a) el tema fosc; b) el rol; c) la cistella d'una botiga que s'ha de conservar un mes; d) un avís de «desat correctament».

    a) **Galeta**: si la canvia, només s'afecta a si mateix. b) **Sessió**, llegit de la base en entrar. c) **Base de dades**, amb un identificador aleatori a la galeta. d) **Sessió**, i s'elimina després de mostrar-lo.

??? example "4. Per què es desa dues vegades?"
    Una persona recarrega la pàgina després d'enviar una reserva i n'apareixen dues. Després de posar una redirecció, encara passa quan fa doble clic al botó. Per què?

    La redirecció 303 resol la **recàrrega**. El doble clic envia **dos** formularis abans que arribi cap resposta. Cal un testimoni d'un sol ús o una restricció `UNIQUE` a la base. Desactivar el botó amb JavaScript ajuda, però no ho garanteix.

## Preguntes de repàs

??? question "Què fa `$_GET['pagina'] ?? 1` si l'adreça no porta `pagina`?"
    Val 1, sense cap avís.

??? question "Per què `if ($_POST['rol'] === 'admin')` no serveix per saber si és administrador?"
    Perquè ho diu l'usuari. El rol ha de sortir de la sessió o de la base de dades.

??? question "Quina diferència hi ha entre `require` i `include`?"
    Si el fitxer no existeix, `require` atura el programa i `include` continua.

??? question "Una pàgina ensenya `Fatal error: … in /srv/www/…/bd.php on line 12`. Quins dos problemes té?"
    L'error, i que el veu tothom: `display_errors` hauria d'estar desactivat.

??? question "Un formulari desa les dades i mostra «Correcte» a la mateixa pàgina. Què passa si es recarrega?"
    Que es torna a enviar i s'apunta dues vegades. Cal redirigir amb un 303.

??? question "Què guarda la galeta d'una sessió de PHP?"
    Només l'identificador. Les dades són al servidor.

## Criteris d'avaluació

| Criteri | Apartat |
| --- | --- |
| 5a Identifica els llenguatges de guions de servidors més rellevants. | 5.1 |
| 5b Reconeix la relació entre els llenguatges de guions de servidors i els llenguatges de marques utilitzats als clients. | 5.2 |
| 5c Reconeix la sintaxis bàsica d'un llenguatge de guions concret. | 5.3, 5.5, 5.6 |
| 5d Utilitza estructures de control del llenguatge. | 5.5 |
| 5e Defineix i utilitza funcions. | 5.7 |
| 5f* Utilitza formularis per introduir informació, validant-la al servidor. | 5.9 |
| 5g Estableix i utilitza mecanismes per assegurar la persistència de la informació entre diferents documents web relacionats. | 5.12 |
| 5h Identifica i assegura als usuaris que accedeixen al document web. | 5.10, 5.11 |
| 5i Verifica l'aïllament de l'entorn específic de cada usuari. | 5.11, 5.12 |
| 5j* Interpreta documentació professional en llengua anglesa. | 5.4, Complements |
