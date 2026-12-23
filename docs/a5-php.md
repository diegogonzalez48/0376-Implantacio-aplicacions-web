# A5 · PHP: formularis i sessions

<!-- carpeta: suport -->

> **RA5.** Genera documents web utilitzant llenguatges de guions de servidor.

!!! tip "Teoria general"
    La teoria completa, amb els títols del currículum, és a [5. Programació de documents web utilitzant llenguatges de guions de servidor](teoria/5-guions-servidor.md).

!!! abstract "A5 · PHP: formularis i sessions (14 h, setmanes 18–24)"
    - **Pt5** Aplicació de suport: formulari validat, inici de sessió i llista de tiquets pròpia de cada persona.
    - **Q5** Qüestionari i prova **Pe2** (setmana 24), del RA4 i el RA5.

A `empresa.lab` les incidències arriben per telèfon i es perden. Faràs l'aplicació que les recull. No per ser programador, sinó per entendre què executa el teu servidor, i per què falla.

## 1. Primer programa

<!-- fitxer: hola.php -->
```php title="hola.php"
<?php
declare(strict_types=1);

$nom = 'Núria';
$hora = 9;
echo "Bon dia, $nom. Són les $hora.\n";
echo 'Bon dia, $nom', "\n";
```

<!-- prova -->
```bash
$ php hola.php
Bon dia, Núria. Són les 9.
Bon dia, $nom
```

Cometes dobles: s'hi substitueixen les variables. Cometes simples: text tal com és. `declare(strict_types=1)` fa que PHP es queixi en lloc d'endevinar. Posa'l sempre.

Ara equivoca't a propòsit. Esborra un `;` i llegeix el missatge:

<!-- fitxer: error.php -->
```php title="error.php"
<?php
$nom = 'Núria'
echo $nom;
```

<!-- prova: falla -->
```bash
$ php -l error.php 2>/dev/null
…
Errors parsing error.php
```

Diu la línia 3, però falta a la 2: PHP avisa quan ja no pot continuar. `php -l` comprova la sintaxi sense executar res.

## 2. Tipus i comparacions

<!-- fitxer: tipus.php -->
```php title="tipus.php"
<?php
var_dump(7 / 2, intdiv(7, 2), '5' + 3);
var_dump('10' == '1e1');     // compara valors: tots dos són 10
var_dump('10' === '1e1');    // compara valor i tipus
var_dump(null ?? 'per defecte');
```

<!-- prova -->
```bash
$ php tipus.php
float(3.5)
int(3)
int(8)
bool(true)
bool(false)
string(11) "per defecte"
```

Si a cada valor hi veus també el fitxer i la línia, tens Xdebug instal·lat: és normal.

Fes servir sempre `===`. Amb `==`, dues contrasenyes diferents poden semblar iguals.

## 3. Vectors i control de flux

<!-- fitxer: tiquets.php -->
```php title="tiquets.php"
<?php
declare(strict_types=1);

$tiquets = [
    ['assumpte' => 'La VPN es talla',       'prioritat' => 4],
    ['assumpte' => 'Ratolí nou',            'prioritat' => 1],
    ['assumpte' => 'No puc entrar a l\'ERP', 'prioritat' => 5],
];

foreach ($tiquets as $i => $t) {
    $marca = match (true) {
        $t['prioritat'] >= 5 => '!!',
        $t['prioritat'] >= 4 => '! ',
        default              => '  ',
    };
    printf("%d %s %s\n", $i + 1, $marca, $t['assumpte']);
}

$urgents = array_filter($tiquets, fn(array $t): bool => $t['prioritat'] >= 4);
echo count($urgents), " urgents\n";
```

<!-- prova -->
```bash
$ php tiquets.php
1 !  La VPN es talla
2    Ratolí nou
3 !! No puc entrar a l'ERP
2 urgents
```

Modifica'l: ordena per prioritat amb `usort`, i mostra la mitjana. Busca `usort` al [manual](https://www.php.net/usort), en anglès: el manual explica cada funció amb exemples, i els comentaris de baix poden tenir quinze anys. Mira'n la data.

## 4. Del terminal a la web

Una pàgina PHP és HTML amb trossos de codi:

<!-- tros: public/index.php -->
```php title="public/index.php (fragment)"
<?php foreach ($tiquets as $i => $t): ?>
  <tr><td><?= $i + 1 ?></td><td><?= e($t['assumpte']) ?></td><td><?= e(PRIORITATS[$t['prioritat']]) ?></td></tr>
<?php endforeach ?>
```

`<?= … ?>` és «escriu això». I `e()` és la funció més important de tota l'aplicació:

<!-- tros: src/funcions.php -->
```php title="src/funcions.php (fragment)"
/** Prepara un text per posar-lo dins de l'HTML. S'aplica a TOT el que no escrivim nosaltres. */
function e(string|int|null $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
```

!!! danger "🔒 Seguretat: XSS al servidor"
    A 0373 vas fer servir `textContent` perquè un nom maliciós no executés codi. Al servidor és el mateix problema: si escrius `<?= $assumpte ?>` i algú obre un tiquet que es diu `<script>…</script>`, el tècnic que el llegeixi executarà aquell
    codi **amb la seva sessió**. Es corregeix en escriure, no en rebre.

## 5. L'estructura

```text
suport/
├── public/         ← DocumentRoot: l'únic que Apache publica
│   ├── index.php   els meus tiquets
│   ├── nou.php     formulari
│   ├── entra.php   surt.php
│   └── estil.css
└── src/            ← ningú no hi pot arribar amb el navegador
    ├── funcions.php   sessio.php   usuaris.php
    └── capcalera.php  peu.php
```

Copia la carpeta i engega-la al teu equip:

```bash
$ cp -r ~/0376-Implantacio-aplicacions-web/exemples/suport ~/suport && cd ~/suport && git init
$ php -S 127.0.0.1:8000 -t public
```

Entra amb `joan.serra` i `lab-joan-0376`, o amb `anna.puig` i `lab-anna-0376`. Un `git commit` després de cada pas que funciona.

## 6. El formulari

| Mètode | On van les dades | Per a |
| --- | --- | --- |
| `GET` | A l'adreça: es veuen, es desen a l'historial i al registre | Cercar, filtrar |
| `POST` | Al cos de la petició | Tot el que **canvia** alguna cosa |

La validació, sencera:

<!-- tros: src/funcions.php -->
```php title="src/funcions.php (fragment)"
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
```

Explica:

1. Per què `is_string`? Prova d'enviar `assumpte[]=x`.
2. Per què `mb_strlen` i no `strlen`? Quant fa «ç» amb cada una?
3. La prioritat surt d'un `<select>`. Per què la comprovem igualment?

**La validació del navegador no protegeix res.** Salta-te-la amb `curl` o amb l'inspector: el servidor ha de respondre 422 i tornar a ensenyar el formulari **amb el que la persona havia escrit**.

Després d'un `POST` correcte, `nou.php` no escriu cap pàgina: envia el navegador a `index.php` amb un codi 303. Treu la redirecció, envia un tiquet i recarrega. Què passa?

## 7. Sessions

HTTP no recorda res: cada petició és nova. La **sessió** és un fitxer al servidor, i el navegador només en porta el número, en una galeta.

```text
 navegador ── PHPSESSID=k3f…9a ──►  servidor: sess_k3f…9a → { usuari: joan.serra, tiquets: […] }
```

Qui té el número **és** la persona. Per això:

| Protecció | Contra què |
| --- | --- |
| `HttpOnly` | JavaScript no pot llegir la galeta |
| `Secure` | No viatja mai sense HTTPS |
| `SameSite=Lax` | No s'envia amb formularis d'altres webs |
| `use_strict_mode` | No s'accepten números inventats |
| `session_regenerate_id()` en entrar | Ningú no pot fixar el número abans |
| Caducitat per inactivitat | L'ordinador que es queda obert |

Mira la galeta a l'inspector (*Emmagatzematge*), abans i després d'entrar: ha canviat? Copia el valor a un altre navegador. Què passa? Per això no es pot ensenyar en una captura.

## 8. Entrar

<!-- tros: src/usuaris.php -->
```php title="src/usuaris.php (fragment)"
$u = USUARIS[$nom] ?? null;
if (!password_verify($contrasenya, $u['resum'] ?? $fals) || $u === null) {
    return null;
}
```

Al codi no hi ha cap contrasenya, sinó el seu **resum**, que no es pot desfer. Fes-ne dos de la mateixa contrasenya: són iguals?

```bash
$ php -r 'echo password_hash(trim(fgets(STDIN)), PASSWORD_DEFAULT), "\n";'
```

Són diferents perquè cadascun porta una **sal** aleatòria. `password_hash` és lent a propòsit: a tu no et molesta, i a qui en vulgui provar mil milions, sí. MD5 i SHA-256 són ràpids: no serveixen per a contrasenyes.

El missatge és sempre «Usuari o contrasenya incorrectes». Què sabria un atacant si digués «aquest usuari no existeix»?

## 9. CSRF

Tens la sessió oberta i visites una altra web. Aquella pàgina porta un formulari amagat que envia un tiquet, o un canvi de contrasenya, al **teu** servidor, i el navegador hi afegeix la teva galeta. És un **CSRF**.

La defensa és un valor secret que només coneix qui ha rebut el nostre formulari:

<!-- tros: src/sessio.php -->
```php title="src/sessio.php (fragment)"
function camp_csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
```

Comprova-ho: esborra el camp amb l'inspector i envia el formulari. Ha de respondre 403.

## 10. Cadascú, el seu

En parelles, amb dos navegadors (o un i una finestra privada): un entra com en Joan i l'altre com l'Anna.

| Prova | Resultat |
| --- | --- |
| `index.php` sense haver entrat | |
| L'Anna veu els tiquets d'en Joan? | |
| En Joan surt. Prem *enrere*. Què es veu? I si recarrega? | |
| Amb la galeta d'abans de sortir, s'hi pot tornar? | |

A la primera línia de cada pàgina privada hi ha `exigeix_usuari()`. Què passa si te l'oblides en **una**?

## 11. Portar-la a `web01`

Aquest lloc té el seu propi **conjunt de processos** de PHP, amb un usuari que no pot llegir els altres llocs:

```ini title="servidor/suport-pool.conf (fragment)"
[suport]
user = suport
group = suport
listen = /run/php/suport.sock

php_admin_value[open_basedir] = /srv/www/suport:/srv/suport-dades:/etc/suport:/tmp
php_admin_value[session.save_path] = /srv/suport-dades/sessions
php_admin_value[error_log] = /srv/suport-dades/errors.log
```

```bash
$ sudo adduser --system --group --no-create-home suport
$ sudo install -d -o suport -g suport -m 700 /srv/suport-dades /srv/suport-dades/sessions
$ sudo rm -r /srv/www/suport && sudo cp -r ~/suport /srv/www/suport && sudo rm -rf /srv/www/suport/.git
$ sudo chown -R root: /srv/www/suport
$ sudo cp ~/0376-Implantacio-aplicacions-web/exemples/servidor/suport-pool.conf /etc/php/8.5/fpm/pool.d/suport.conf
$ sudo php-fpm8.5 -t && sudo systemctl restart php8.5-fpm
$ sudo a2ensite suport && sudo systemctl reload apache2
$ ps -eo user,cmd | grep 'php-fpm: pool'
```

Demostra l'aïllament: un `prova.php` temporal dins de `public/` que intenti llegir `/srv/www/wordpress/wp-config.php`. Què diu el registre? Esborra'l després.

## 12. Quan falla

| On | Què s'hi veu |
| --- | --- |
| `php -l` | Errors de sintaxi |
| `/srv/suport-dades/errors.log` | Errors en executar |
| *Xarxa*, a l'inspector | Codi de resposta, redireccions, galetes |
| `var_dump($x); exit;` | El valor en un punt. S'esborra abans del `commit` |
| Xdebug, amb l'editor | Execució pas a pas |

En producció, `display_errors = Off`: un error a la pantalla ensenya rutes i consultes. Provoca'n un i comprova que la persona no veu el detall, i que tu sí, al registre.

## 13. Ara, tu

Amplia l'aplicació amb **dues** d'aquestes funcions:

- Un camp de descripció, opcional, de fins a 500 caràcters i amb salts de línia.
- Un filtre per prioritat amb `GET`.
- El rol `tecnic` veu una pàgina d'estadístiques, i un empleat hi rep un 403.
- Adjuntar una captura: només PNG o JPEG, comprovat amb `finfo`, 2 MB com a màxim, amb un nom nou i **fora** de `public/`.

## 14. Lliurament

**Pt5:** repositori amb l'historial de `commit`; les dues ampliacions; respostes dels apartats 6 a 8; taula de l'apartat 10; prova de l'aïllament; quatre peticions que s'han de rebutjar (sense entrar, sense `csrf`, amb dades dolentes i amb un altre rol),
amb el codi de resposta; un error trobat amb el registre; i un resum en anglès de la pàgina del manual de PHP sobre [seguretat de les sessions](https://www.php.net/manual/en/session.security.php).

## Autoavaluació

??? question "Els tiquets desapareixen en tancar la sessió. És un error?"
    No en aquesta versió: són a la sessió. A l'A6 aniran a la base de dades.

??? question "Has comprovat les dades en arribar. Encara cal `e()` en escriure-les?"
    Sí. «Validar» és mirar si la dada té sentit; «escapar» és escriure-la bé en un lloc concret. `Joan & fills <Terrassa>` és un nom vàlid i, sense escapar, trenca la pàgina.

??? question "`surt.php` només accepta POST. Per què?"
    Perquè si acceptés GET, una imatge amb aquella adreça en qualsevol web et faria sortir.

??? question "Per què `src/` és fora de `public/` i no dins, amb una regla que ho bloquegi?"
    Perquè una regla es pot perdre en un canvi de configuració. El que no és a dins no es pot publicar per error.

??? question "Un company ha desat les contrasenyes amb SHA-256. Què li dius?"
    Que és massa ràpid i, sense sal, dues contrasenyes iguals tenen el mateix resum. `password_hash` resol totes dues coses.

## Criteris d'avaluació treballats

| Criteri | Apartat |
| --- | --- |
| 5a Identifica els llenguatges de guions de servidors més rellevants. | 1 i teoria 5.1 |
| 5b Reconeix la relació entre els llenguatges de guions de servidors i els llenguatges de marques utilitzats als clients. | 4 |
| 5c Reconeix la sintaxis bàsica d'un llenguatge de guions concret. | 1, 2 |
| 5d Utilitza estructures de control del llenguatge. | 3 |
| 5e Defineix i utilitza funcions. | 4, 6 |
| 5f* Utilitza formularis per introduir informació, validant-la al servidor. | 6, 9 |
| 5g Estableix i utilitza mecanismes per assegurar la persistència de la informació entre diferents documents web relacionats. | 7 |
| 5h Identifica i assegura als usuaris que accedeixen al document web. | 8, 10 |
| 5i Verifica l'aïllament de l'entorn específic de cada usuari. | 10, 11 |
| 5j* Interpreta documentació professional en llengua anglesa. | 3, 14 |
