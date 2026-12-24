# 7. Adaptació de gestors de continguts

!!! abstract "Resultat d'aprenentatge"
    **RA7.** Realitza modificacions en gestors de continguts adaptant-ne l'aparença i les funcionalitats.

    A la pràctica: [Guia del laboratori · A7](../a7-adaptar.md).

Cap gestor fa exactament el que l'organització vol. Adaptar-lo és canviar-ne el comportament **sense perdre la possibilitat d'actualitzar-lo**. Tota la resta del bloc surt d'aquesta frase.

## 7.1 Selecció de modificacions a realitzar

### De la petició al requisit

Una petició arriba com una solució («posa un carrusel a la portada»). Cal trobar-ne el problema («les ofertes no es veuen») i acordar com se sabrà que està resolt.

| Pregunta | Per què |
| --- | --- |
| Qui ho necessita, i per a què? | Potser hi ha una manera més senzilla |
| Què passa si no es fa? | Prioritat |
| Qui ho mantindrà? | El cost és aquí, no a fer-ho |
| Afecta dades personals, pagaments o accessibilitat? | Requisits legals |
| Com sabrem que funciona? | Proves d'acceptació |

### L'escala de solucions

Es comença per dalt i només es baixa si no n'hi ha prou:

| Nivell | Exemple | Manteniment |
| --- | --- | --- |
| 1. **No fer-ho** | | Cap |
| 2. **Configurar** | Opcions, editor de plantilles | Molt baix |
| 3. **Extensió existent** | Formularis | Baix: actualitzar i vigilar |
| 4. **Tema fill** | Colors, plantilles | Mitjà |
| 5. **Extensió pròpia** | Una regla de l'empresa | Alt: és nostre per sempre |
| 6. Modificar el nucli | | **Mai** |

### Tema o extensió?

> Si es canvia de tema, això ha de continuar funcionant?

Si la resposta és **sí**, extensió. Si és **no**, tema. Un tipus de contingut «llibre» definit al tema desapareix el dia que es canvia el disseny.

### Prioritzar

| | Poc esforç | Molt esforç |
| --- | --- | --- |
| **Molt valor** | Ara | Planificar |
| **Poc valor** | Si sobra temps | No |

## 7.2 Reconeixement d'elements involucrats

### Fitxers

| Naturalesa | Extensions | Es pot canviar? |
| --- | --- | --- |
| **Codi de servidor** | `.php` | Només el propi |
| **Codi de client** | `.js`, `.css` | Només el propi |
| **Plantilles** | `.html`, `.php`, `.twig` | Al tema fill |
| **Configuració** | `wp-config.php`, `.json`, `.yml` | Sí, amb registre |
| **Traduccions** | `.po` (font), `.mo` i `.l10n.php` (compilades) | En una carpeta pròpia |
| **Imatges i tipografies** | `.svg`, `.webp`, `.woff2` | Sí, amb llicència |
| **Metadades** | `readme.txt`, `composer.json` | — |

### Estructura comparada

| | WordPress | Drupal |
| --- | --- | --- |
| Extensions | `wp-content/plugins/` | `modules/custom/`, `modules/contrib/` |
| Temes | `wp-content/themes/` | `themes/custom/` |
| Plantilles | HTML amb blocs o PHP | Twig |
| Punts d'extensió | Accions i filtres | *Hooks*, esdeveniments i serveis |
| Línia d'ordres | WP-CLI | Drush |

### Base de dades

Abans de tocar res cal saber què s'hi desa: opcions, taules pròpies i dades afegides als continguts. Una extensió ben feta ho documenta i ho elimina quan es desinstal·la.

### Trobar on passa una cosa

1. Inspector: quina classe o identificador té l'element.
2. Buscar aquest text als fitxers: `grep -rn 'classe' wp-content/`.
3. Si no surt, buscar-lo a la base.
4. Mirar quin **ganxo** l'escriu.
5. Registre de depuració.

### Full de recursos afectats

| Canvi | Fitxers | Base | Ganxos | Qui ho nota | Com es desfà |
| --- | --- | --- | --- | --- | --- |
| Peu nou | `parts/footer.html` | — | — | Visitants | Activar el tema anterior |
| Avís | Extensió pròpia | Una opció | `wp_body_open` | Tothom | Desactivar l'extensió |

## 7.3 Modificació de l'aparença

### Tema fill

Hereta tot el tema pare i només conté el que canvia. El pare es pot actualitzar.

```css title="style.css d'un tema fill"
/*
Theme Name: Biblioteca
Template: nom-de-la-carpeta-del-pare
Version: 1.0.0
*/
```

| Fitxer | Què fa el del fill |
| --- | --- |
| Plantilles i parts | **Substitueix** la del pare amb el mateix nom |
| `theme.json` | Es **combina**: guanya el del fill on coincideixen |
| `functions.php` | S'**afegeix**, i es carrega abans que el del pare |
| `style.css` | Depèn de com els carregui el tema |

### `theme.json`

És el fitxer que defineix el sistema de disseny d'un tema de blocs: colors, tipografies, espais i quines opcions veu qui edita.

```json
{
  "version": 3,
  "settings": {
    "color": {
      "custom": false,
      "palette": [
        { "slug": "principal", "name": "Principal", "color": "#1a5fb4" }
      ]
    }
  }
}
```

Amb `"custom": false`, qui edita només pot triar els colors de la marca. **Limitar** opcions també és dissenyar.

### Ordre de prioritat

```text
 valors del nucli  <  theme.json del pare  <  theme.json del fill  <  canvis desats des de l'editor
```

El que s'ha desat des de l'editor és a la base i guanya. És la causa habitual de «he canviat el fitxer i no passa res».

### Disseny per a tothom

| Requisit (WCAG 2.2, nivell AA) | Valor |
| --- | --- |
| Contrast del text normal | 4,5:1 |
| Contrast del text gran i dels controls | 3:1 |
| Tot es pot fer amb el teclat | I es veu on és el focus |
| Text ampliat al 200 % | Sense perdre contingut |
| Moviment | Es pot aturar, i respecta la preferència del sistema |

## 7.4 Incorporació i adaptació de funcionalitats

### Els ganxos

Els gestors tenen punts on el codi extern es pot enganxar sense modificar res:

```php
// Acció: passa alguna cosa, i hi afegeixo feina
add_action('publish_post', 'avisa_la_biblioteca');

// Filtre: em donen un valor i el torno, canviat o no
add_filter('the_title', fn(string $titol): string => str_replace('Biblio', 'Biblioteca', $titol));
```

| | Acció | Filtre |
| --- | --- | --- |
| Rep | Informació | Un valor |
| Torna | Res | **Sempre** el valor |
| Error típic | — | Oblidar el `return`: el títol desapareix |

La prioritat (`add_filter('…', '…', 20)`) decideix l'ordre. És el patró **observador**, i Drupal, Moodle i Nextcloud en tenen l'equivalent.

### Una extensió mínima

```php title="hores/hores.php"
<?php
/**
 * Plugin Name: Horari de la biblioteca
 * Version:     1.0.0
 */
declare(strict_types=1);

namespace Biblioteca\Hores;

defined('ABSPATH') || exit;

add_shortcode('horari', function (): string {
    return '<p>' . esc_html(get_option('biblioteca_horari', 'De 9 a 20 h')) . '</p>';
});
```

### Peces per ampliar

| Peça | Per a |
| --- | --- |
| **Tipus de contingut** propi | *Llibre*, *acte* |
| **Taxonomia** pròpia | *Gènere*, *sala* |
| **Codi curt** | Inserir una funció dins del text |
| **Bloc** propi | El mateix, editable visualment |
| **Pàgina d'opcions** | Configurar-la sense tocar codi |
| **Ruta a l'API REST** | Servir dades a altres programes |
| **Tasca programada** | Feina periòdica |

### Les cinc comprovacions de seguretat

| Pregunta | WordPress |
| --- | --- |
| Pot fer-ho? | `current_user_can('…')` |
| Ho ha demanat des del nostre formulari? | `check_admin_referer()`, `wp_verify_nonce()` |
| La dada és el que ha de ser? | `sanitize_text_field()`, `absint()`, `sanitize_email()` |
| La consulta és parametritzada? | `$wpdb->prepare()` |
| La sortida està escapada? | `esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()` |

Un *nonce* **no** és un control de permisos: demostra d'on ve el formulari, no que la persona pugui fer l'acció. Calen tots dos.

### Bones pràctiques

- Prefix o espai de noms propi: tot el codi comparteix el mateix espai.
- Textos traduïbles: `__('Desa', 'biblioteca')`.
- Carregar estils i guions només on es fan servir.
- Netejar en desinstal·lar.
- Repositori, i versions numerades.

### Adaptar una extensió d'altri

Per ordre: **1.** opcions; **2.** ganxos que ofereixi; **3.** plantilles que es puguin substituir; **4.** proposar el canvi al projecte. Fer-ne una còpia modificada (*fork*) vol dir quedar-se, per sempre, sense les seves actualitzacions de seguretat.

## 7.5 Verificació del funcionament

### On

Mai directament en producció. En una còpia amb les mateixes versions, i amb el registre de depuració activat **només** allà.

### Què

| Tipus | Pregunta |
| --- | --- |
| **Funcional** | Fa el que s'havia demanat? |
| **Permisos** | Què passa amb cada rol, i sense entrar? |
| **Seguretat** | I amb dades malicioses, o el formulari alterat? |
| **Regressió** | El que funcionava, continua funcionant? |
| **Visual** | Mòbil, tauleta, escriptori; diversos navegadors |
| **Accessibilitat** | Teclat, contrast, lector de pantalla |
| **Rendiment** | Ha empitjorat el temps de càrrega? |
| **Actualització** | Sobreviu a una versió nova del nucli i del tema? |
| **Desinstal·lació** | Ho deixa tot net? |

### Integritat

Comparar els fitxers del nucli amb els originals detecta modificacions, vinguin d'un company o d'un atacant.

### Desplegar

```text
 repositori ─► proves ─► còpia de producció ─► desplegar ─► comprovar ─► registrar
                                                   │
                                          falla? ──► tornar a la versió anterior
```

Es desplega quan hi ha gent per arreglar-ho. No un divendres a la tarda.

## 7.6 Documentació

| Document | Contingut |
| --- | --- |
| **LLEGEIX-ME** | Què fa, requisits, instal·lació, configuració |
| **Registre de canvis** | Què ha canviat a cada versió, i la data |
| **Comentaris al codi** | Per què s'ha fet així |
| **Decisions** | Quines alternatives es van descartar, i per què |
| **Guia d'ús** | Per a qui publica: una pàgina, amb captures |
| **Full de recursos afectats** | Fitxers, dades i ganxos (7.2) |

### Versions semàntiques

`MAJOR.MENOR.PEDAÇ`, com 2.4.1:

| Puja | Quan |
| --- | --- |
| **Pedaç** | S'arregla un error |
| **Menor** | S'afegeix una funció sense trencar res |
| **Major** | Es trenca la compatibilitat |

No tots els projectes ho segueixen. WordPress, per exemple, numera de deu en deu (6.9 → 7.0) i un canvi del primer número no vol dir cap ruptura especial.

```markdown title="Registre de canvis"
## 1.1.0 (15/05/2027)
- Afegit: data d'inici de l'avís.
- Corregit: l'avís sortia un dia de més.
```

## Complements

### Contribuir

Si l'adaptació pot servir a altres, val la pena oferir-la al projecte: l'error corregit allà ja no s'ha de mantenir aquí. Es comença per informar bé d'un error: versió, passos, què esperaves i què ha passat. Les traduccions són una bona manera de començar.

### Llicència del que es fa

Una extensió de WordPress que es **distribueix** ha de ser compatible amb la GPL. Si només es fa servir a la mateixa organització, no hi ha obligació de publicar-la.

### Glossari

| Terme | Definició |
| --- | --- |
| **Ganxo** (*hook*) | Punt on el nucli executa codi extern |
| **Tema fill** | Tema que hereta d'un altre |
| **Nonce** | Valor que demostra l'origen d'una petició |
| **Regressió** | Error nou en una cosa que ja funcionava |
| **Bifurcació** (*fork*) | Còpia d'un projecte que segueix pel seu compte |

## Aprofundiment

Les proves d'aquest apartat s'han fet amb **WordPress 7.2** i el seu tema per defecte.

### Els ganxos, en directe

L'entrada es titula «Horari». Tres filtres sobre el mateix títol, escrits en aquest ordre:

```php
add_filter('the_title', fn($t) => "$t [A]", 20);
add_filter('the_title', fn($t) => "$t [B]", 5);
add_filter('the_title', fn($t) => "$t [C]");        // sense nombre: 10
```

| Què es veu | Per què |
| --- | --- |
| `Horari [B] [C] [A]` | S'executen per **prioritat** (5, 10, 20), no per ordre d'escriptura |

I l'error més típic:

```php
add_filter('the_title', function ($t) { $t = strtoupper($t); });      // falta el return
```

Resultat: el títol surt **buit** a tot el web. Cap error, cap avís, cap línia al registre.

### Un nonce no és un permís

Una extensió desa un avís que surt a la portada. Només comprova el *nonce*. Ho prova una **subscriptora**, el rol més baix:

| Petició | Sense comprovar el permís | Amb `current_user_can('manage_options')` |
| --- | --- | --- |
| Sense *nonce* | 403 | 403 |
| Subscriptora amb un *nonce* vàlid | **200: l'avís canvia** | 403, *No tens permís* |

El *nonce* era correcte: el formulari era en una pàgina que ella podia veure. Demostra que la petició ve del formulari, i res sobre qui és. Les dues línies, sempre juntes:

```php
check_admin_referer('desa_avis');
if (!current_user_can('manage_options')) { wp_die('No tens permís', 403); }
```

### «He canviat el fitxer i no passa res»

1. Algú edita el peu des de *Aparença → Editor* i desa. WordPress crea una fila a `wp_posts`, de tipus `wp_template_part`.
2. Es canvia `parts/footer.html` al tema fill.
3. La web continua mostrant el peu **de la base**.

```bash
$ wp post list --post_type=wp_template_part --fields=ID,post_name
$ wp post delete 15 --force      # torna a manar el fitxer
```

Abans d'eliminar-lo es mira què hi ha: potser és la versió bona, i la que cal corregir és la del fitxer. L'equip ha d'acordar **un sol lloc** on es canvien les plantilles.

### Per què no s'edita el tema original

En Marc afegeix una línia al `functions.php` del tema per defecte. Al cap d'una setmana, s'actualitza el tema:

| | La línia d'en Marc |
| --- | --- |
| Abans d'actualitzar | Hi és |
| Després | **Ha desaparegut** |

Sense avís. Amb un tema fill, hi continuaria. Per detectar canvis d'aquesta mena al nucli, `wp core verify-checksums`; per als temes, tenir-los en un repositori i mirar `git status`.

### Contrast, calculat

| Text | Fons | Contrast | Text normal (4,5) | Text gran (3) |
| --- | --- | --- | --- | --- |
| Blau `#1a5fb4` | Blanc | 6,29 | Sí | Sí |
| Gris `#767676` | Blanc | 4,54 | Just | Sí |
| Vermell `#e01b24` | Blanc | 4,83 | Sí | Sí |
| Gris `#999999` | Blanc | 2,85 | **No** | **No** |
| Groc `#ffcc00` | Blanc | 1,51 | **No** | **No** |
| Groc `#ffcc00` | Fosc `#222222` | 10,52 | Sí | Sí |

El groc corporatiu no és dolent: ho és sobre blanc. El gris clar «elegant» és l'error més repetit als webs, i deixa fora qui té la vista cansada o el mòbil al sol.

### Una extensió completa, peça per peça

Objectiu: que l'horari de la biblioteca es pugui canviar sense tocar codi.

```php title="Desar l'opció amb seguretat"
add_action('admin_menu', fn() => add_options_page(
    'Horari', 'Horari', 'manage_options', 'biblioteca-horari', __NAMESPACE__ . '\pagina'
));

add_action('admin_init', fn() => register_setting('biblioteca', 'biblioteca_horari', [
    'type'              => 'string',
    'sanitize_callback' => 'sanitize_text_field',
    'default'           => 'De 9 a 20 h',
]));

function pagina(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    echo '<div class="wrap"><h1>Horari</h1><form method="post" action="options.php">';
    settings_fields('biblioteca');                      // hi posa el nonce
    printf('<input name="biblioteca_horari" value="%s">', esc_attr(get_option('biblioteca_horari')));
    submit_button();
    echo '</form></div>';
}
```

```php title="uninstall.php"
<?php
defined('WP_UNINSTALL_PLUGIN') || exit;
delete_option('biblioteca_horari');
```

| Pregunta | On es respon |
| --- | --- |
| Pot fer-ho? | `manage_options`, al menú i a la pàgina |
| Ve del nostre formulari? | `settings_fields()` |
| La dada és correcta? | `sanitize_callback` |
| Surt escapada? | `esc_attr()` aquí, `esc_html()` a la web |
| Neteja en marxar? | `uninstall.php` |

Sense `uninstall.php`, la configuració i les taules es queden a la base encara que s'elimini l'extensió.

### Revisar l'extensió d'un altre

Abans d'instal·lar-ne una de poc coneguda, deu minuts amb `grep`:

| Què es busca | Per què |
| --- | --- |
| `eval(`, `base64_decode(`, `gzinflate(` | Codi amagat |
| `$_GET`, `$_POST` sense `sanitize_…` a prop | Dades sense validar |
| `$wpdb->query(` sense `prepare` | Injecció SQL |
| `echo $` sense `esc_…` | XSS |
| `wp_ajax_nopriv_` | Accions obertes a qui no ha entrat |
| `wp_remote_`, `curl_` | A qui truca, i què hi envia |

```bash
grep -rnE 'eval\(|base64_decode\(|gzinflate\(' wp-content/plugins/nom/
grep -rn 'wp_ajax_nopriv_' wp-content/plugins/nom/
```

Trobar-ne un no vol dir que sigui dolenta: vol dir que aquella línia s'ha de **llegir**.

### Pla de proves d'un canvi

| # | Prova | Esperat | Obtingut |
| --- | --- | --- | --- |
| 1 | Administradora canvia l'horari | Es desa i surt a la web | |
| 2 | Editora obre la pàgina d'opcions | No hi té accés | |
| 3 | Text `<script>alert(1)</script>` | Surt com a text, o net | |
| 4 | Camp buit | Horari per defecte o missatge | |
| 5 | Formulari enviat sense *nonce* | Rebutjat | |
| 6 | Canvi de tema | L'horari continua | |
| 7 | Eliminar l'extensió | L'opció ja no hi és | |
| 8 | Portada abans i després | Cap diferència de temps apreciable | |

La meitat de les proves són de coses que **no** han de funcionar. Si totes són del camí fàcil, no s'ha provat res.

## Exercicis resolts

??? example "1. Quin nivell?"
    a) Canviar el color dels botons. b) Un formulari de contacte. c) Que el preu mostri l'IVA segons una regla pròpia. d) Que l'editora no pugui triar tipografies estranyes. e) «Que sigui com el web de la competència».

    a) **Configurar**, o `theme.json` del tema fill. b) **Extensió existent**. c) **Extensió pròpia**, amb un filtre sobre el preu. d) `theme.json`, limitant opcions. e) Encara no és un requisit: cal preguntar **què** en volen i per a què.

??? example "2. La pantalla en blanc"
    Has afegit codi al `functions.php` del tema fill i el web dona 500, també l'administració. Què fas?

    1. No tocar res més. 2. Mirar el **registre d'errors**: diu fitxer i línia. 3. Corregir-lo per SSH, o activar un altre tema amb `wp theme activate … --skip-themes`. 4. La propera vegada: `php -l functions.php` abans de copiar-lo, i provar-ho en un altre entorn.

??? example "3. Corregeix l'extensió"
    ```php
    add_action('wp_ajax_esborra', function () {
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->prefix}reserves WHERE id = " . $_POST['id']);
        echo 'Esborrada ' . $_POST['id'];
    });
    ```

    Falten les quatre comprovacions: **permís**, **nonce**, **paràmetre** i **escapament**.

    ```php
    add_action('wp_ajax_esborra', function () {
        check_ajax_referer('esborra_reserva');
        if (!current_user_can('manage_options')) { wp_send_json_error('Sense permís', 403); }
        global $wpdb;
        $id = absint($_POST['id'] ?? 0);
        $n = $wpdb->delete($wpdb->prefix . 'reserves', ['id' => $id], ['%d']);
        $n ? wp_send_json_success($id) : wp_send_json_error('No existeix', 404);
    });
    ```

    Qualsevol persona amb compte, fins i tot una subscriptora, podia esborrar totes les reserves: `wp_ajax_` només exigeix haver entrat.

??? example "4. Numerar la versió"
    L'extensió va per la 1.4.2. Quina versió toca si: a) es corregeix un error; b) s'afegeix una columna opcional; c) es canvia el nom de l'opció on es desa l'horari, i es perd el valor anterior?

    a) **1.4.3**. b) **1.5.0**. c) **2.0.0**, perquè trenca el que hi havia. O millor: escriure una **migració** que copiï el valor vell al nou nom, i llavors pot ser la 1.5.0.

## Preguntes de repàs

??? question "Volen canviar el text d'un botó d'una extensió. Quines opcions tens, de millor a pitjor?"
    L'opció de configuració, un fitxer de traducció, un filtre si n'ofereix, CSS si només cal amagar-lo, i mai editar l'extensió.

??? question "Has afegit un filtre a `the_content` i totes les pàgines surten buides. Per què?"
    La funció no torna res. Un filtre sempre ha de tornar el valor, l'hagi canviat o no.

??? question "Comproves el nonce però no els permisos. Què pot passar?"
    Que un usuari amb poc rang, que té un nonce vàlid de la seva sessió, faci una acció reservada a l'administració.

??? question "On definiries un tipus de contingut «llibre», al tema o en una extensió?"
    En una extensió: els llibres han de continuar existint quan es canviï el disseny.

??? question "Per què una versió 7.0 de WordPress no és necessàriament més arriscada que la 6.9?"
    Perquè no fa servir versions semàntiques. El que cal llegir són les notes de la versió.

## Criteris d'avaluació

| Criteri | Apartat |
| --- | --- |
| 7a Identifica l'estructura de directoris del gestor de continguts. | 7.2 |
| 7b Reconeix la funcionalitat dels fitxers que utilitza i la seva naturalesa (codi, imatges, configuració, entre d'altres). | 7.2 |
| 7c Selecciona les funcionalitats que cal adaptar i incorporar. | 7.1 |
| 7d Identifica els recursos afectats per les modificacions. | 7.2 |
| 7e* Modifica el codi de l'aplicació per incorporar noves funcionalitats i adaptar-ne d'altres existents, amb un tema fill i una extensió, sense tocar el nucli. | 7.3, 7.4 |
| 7f Verifica el correcte funcionament de tots els canvis. | 7.5 |
| 7g Documenta els canvis realitzats. | 7.6 |
