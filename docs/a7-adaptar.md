# A7 · Adaptar el gestor de continguts

<!-- carpeta: wordpress -->

> **RA7.** Realitza modificacions en gestors de continguts adaptant-ne l'aparença i les funcionalitats.

!!! tip "Teoria general"
    La teoria completa, amb els títols del currículum, és a [7. Adaptació de gestors de continguts](teoria/7-adaptacio.md).

!!! abstract "A7 · Adaptar el gestor de continguts (8 h, setmanes 30–33)"
    - **Pt7** Tema fill i extensió pròpia, comprovats, documentats i que sobreviuen a una actualització.
    - **Q7** Qüestionari i prova **Pe3** (setmana 33), del RA6 i el RA7.

Comunicació demana dues coses: que el web tingui els colors de l'empresa, i poder posar un avís de manteniment **sense trucar-te**. Tot es fa a `prova.empresa.lab`, i quan funciona es porta a `www`.

## 1. Què hi ha i què es pot tocar

[![El nucli i el codi d'altri no es toquen; els canvis van en una extensió pròpia o en un tema fill](assets/images/capes-gestor.svg){ width="800" loading=lazy }](assets/images/capes-gestor.svg)

```text
wordpress/
├── wp-admin/          nucli · no es toca
├── wp-includes/       nucli · no es toca
├── index.php …        nucli · no es toca
├── wp-config.php      configuració
└── wp-content/
    ├── themes/        aparença: el tema i el teu tema fill
    ├── plugins/       funcions: les extensions i la teva
    ├── uploads/       imatges i documents
    └── languages/     traduccions
```

Fes una cerca del tresor. Quin fitxer decideix el color dels enllaços? On és el text «Entrades recents» en català? Quin fitxer escriu el peu? Eines: `grep -rn`, l'inspector i `file`.

I a la base: `wp db query "SELECT option_name FROM wp_options WHERE option_name LIKE 'empresa%'"`.

!!! danger "Mai el nucli, mai el tema original"
    La següent actualització esborra els canvis, o et fa tenir por d'actualitzar, que és pitjor. `wp core verify-checksums` diu si algú ho ha fet.

## 2. Configurar, instal·lar o programar?

De menys a més feina de mantenir. Per a cada petició, tria el nivell més baix que serveixi:

| Petició | Configurar | Extensió existent | Tema fill | Extensió pròpia |
| --- | --- | --- | --- | --- |
| Canviar el logotip | ✔ | | | |
| Formulari de contacte | | ✔ | | |
| Colors de l'empresa, versionats | | | ✔ | |
| Avís que pot canviar comunicació | | potser | | ✔ |
| Botiga | | | | |
| Que els textos no es puguin copiar | | | | |

Discutiu les dues últimes. L'última té trampa: es pot fer de debò?

La diferència clau: **el que ha de quedar si es canvia de tema és una extensió**; el que és aparença, tema.

## 3. El tema fill

Un tema fill hereta tot el pare i només porta el que canvia:

<!-- exemple: empresa-tema/style.css -->
```css title="empresa-tema/style.css"
/*
Theme Name: Empresa.lab
Description: Tema fill d'Ipsum amb la imatge d'empresa.lab.
Template: ipsum
Version: 1.0.0
Requires at least: 7.2
Requires PHP: 8.3
License: GPL-2.0-or-later
Text Domain: empresa-tema
*/

a:focus-visible,
button:focus-visible {
	outline: 3px solid currentColor;
	outline-offset: 2px;
}
```

`Template: ipsum` és el nom de la **carpeta** del pare. Sense aquesta línia, no és un tema fill.

<!-- exemple: empresa-tema/theme.json -->
```json title="empresa-tema/theme.json"
{
	"$schema": "https://schemas.wp.org/trunk/theme.json",
	"version": 3,
	"settings": {
		"color": {
			"palette": [
				{ "color": "#ffffff", "name": "Base", "slug": "base" },
				{ "color": "#1b1f24", "name": "Contrast", "slug": "contrast" },
				{ "color": "#1a5fb4", "name": "Accent", "slug": "accent-1" },
				{ "color": "#0b2545", "name": "Strong Contrast", "slug": "accent-3" },
				{ "color": "#eef3f8", "name": "Surface", "slug": "accent-5" },
				{ "color": "#c3cfdb", "name": "Border", "slug": "accent-6" }
			]
		}
	}
}
```

Els `slug` són els mateixos que els del pare: així, tot el que ja fa servir `accent-1` canvia de color sol. Comprova el contrast de cada parella amb l'inspector: 4,5:1 com a mínim per al text.

<!-- exemple: empresa-tema/functions.php -->
```php title="empresa-tema/functions.php"
<?php
// Aquest fitxer s'afegeix al functions.php del tema pare: no el substitueix.
declare(strict_types=1);

add_action('wp_enqueue_scripts', function (): void {
	wp_enqueue_style('empresa-tema', get_stylesheet_uri(), [], wp_get_theme()->get('Version'));
});
```

I `parts/footer.html` substitueix el peu: té el mateix nom que el del pare, i guanya el del fill.

```bash
$ sudo cp -r empresa-tema /srv/www/prova/wp-content/themes/
$ alias wpp='sudo -u www-data wp --path=/srv/www/prova'
$ wpp theme activate empresa-tema
$ wpp theme list --status=active
```

!!! warning "Has canviat el fitxer i no es veu?"
    El que s'ha desat des de l'editor del lloc és a la base i **guanya** al fitxer. *Aparença → Editor → Plantilles → Restableix*. I puja la versió a `style.css`: si no, el navegador fa servir el full d'estil que tenia desat.

## 4. Ganxos

WordPress avisa a cada moment important, i el teu codi s'hi pot enganxar:

| Tipus | Què fa | Exemple |
| --- | --- | --- |
| **Acció** | «Ara passa això»: hi afegeixes feina | `wp_body_open`, `admin_menu` |
| **Filtre** | «Tinc aquest valor»: el tornes canviat | `login_errors`, `the_content` |

Un filtre d'una línia **adapta una funció que ja hi és**:

<!-- tros: empresa-avisos/empresa-avisos.php -->
```php title="Adaptar el missatge d'error de l'inici de sessió"
add_filter('login_errors', fn(): string => "Usuari o contrasenya incorrectes.");
```

Què deia abans WordPress quan l'usuari existia però la contrasenya era dolenta? Recorda l'A5.

## 5. L'extensió

`empresa-avisos` mostra un avís a dalt de totes les pàgines. Quatre peces.

**Desar.** Tot el que arriba es neteja abans d'anar a la base:

<!-- tros: empresa-avisos/empresa-avisos.php -->
```php title="Netejar l'entrada"
function neteja(mixed $entrada): array
{
	$entrada = is_array($entrada) ? $entrada : [];
	$tipus = $entrada['tipus'] ?? 'info';
	$fins = sanitize_text_field($entrada['fins'] ?? '');
	return [
		'text'  => mb_substr(sanitize_text_field($entrada['text'] ?? ''), 0, 200),
		'tipus' => is_string($tipus) && isset(TIPUS[$tipus]) ? $tipus : 'info',
		'fins'  => preg_match('/^\d{4}-\d{2}-\d{2}$/', $fins) ? $fins : '',
	];
}
```

**Mostrar.** S'escapa en escriure, igual que a l'A5, amb les funcions de WordPress:

<!-- tros: empresa-avisos/empresa-avisos.php -->
```php title="Escapar la sortida"
return sprintf('<div class="empresa-avis empresa-avis-%s" role="status">%s</div>', esc_attr($a['tipus']), esc_html($a['text']));
```

**Administrar.** Una pàgina al menú, visible només per a qui té la capacitat `edit_others_pages`: editors i administradors.

**Protegir.** `settings_fields()` hi posa el **nonce**, el valor que evita el CSRF.

| A l'A5 i l'A6 | A WordPress |
| --- | --- |
| `e()` | `esc_html()`, `esc_attr()`, `esc_url()` |
| `valida_tiquet()` | `sanitize_text_field()`, `absint()`… |
| `camp_csrf()`, `exigeix_csrf()` | `wp_nonce_field()`, `check_admin_referer()` |
| `$u['rol'] === 'tecnic'` | `current_user_can('…')` |
| `consulta($sql, […])` | `$wpdb->prepare($sql, …)` |

Canvien els noms; les preguntes són les mateixes.

```bash
$ sudo cp -r empresa-avisos /srv/www/prova/wp-content/plugins/
$ wpp plugin activate empresa-avisos
```

Llegeix el fitxer sencer i troba: què passa si s'obre `empresa-avisos.php` directament? Què passa amb un avís caducat? Què s'esborra en eliminar l'extensió, i on ho diu?

## 6. Ara, tu

Tria'n una:

- L'avís pot tenir també una **data d'inici**.
- Un segon codi curt, `[horari_suport]`, amb l'horari configurable.
- L'avís surt també a la pantalla d'inici de sessió (ganxo `login_message`).

I al tema fill, un **patró** propi a `patterns/` per a les notícies.

## 7. Comprovar

Activa el registre de depuració **només** a `prova`:

```bash
$ sudo install -d -o www-data -m 750 /var/log/wp-prova
$ sudo chown www-data /srv/www/prova/wp-config.php
$ wpp config set WP_DEBUG true --raw
$ wpp config set WP_DEBUG_LOG /var/log/wp-prova/debug.log
$ wpp config set WP_DEBUG_DISPLAY false --raw
```

| Prova | Resultat esperat |
| --- | --- |
| L'Elna canvia l'avís | Es desa i es veu |
| L'Aleix obre `admin.php?page=empresa-avisos` | 403 |
| Text: `<script>alert(1)</script>` | No s'executa ni surt l'etiqueta |
| Formulari amb el nonce canviat | 403 |
| Data d'ahir | No es mostra |
| Desactivar i eliminar | Res a `wp_options` |
| Canviar a un altre tema | L'avís continua sortint |
| **Actualitzar** el tema pare i el nucli | Els canvis hi són |
| `wp core verify-checksums` | Correcte |
| Registre de depuració | Sense avisos teus |
| Mòbil, teclat i contrast | Bé |
| Temps de la portada | Com el que vas mesurar a l'A2 |

## 8. Portar-ho a producció i documentar

Còpia de `www`, copiar les dues carpetes, `permisos.sh`, activar, comprovar i registre de canvis. Cap canvi directament a producció.

El `README.md` de l'extensió ha de respondre: què fa, qui ho pot canviar, què desa i on, quins ganxos fa servir i què ha canviat a cada versió. El `functions.php` ja diu **què** fa; la documentació ha de dir **per què**.

## 9. Lliurament

**Pt7:** repositori amb el tema fill i l'extensió ampliada; taula de decisions de l'apartat 2, raonada; recursos afectats per cada canvi (fitxers, opcions, ganxos); taula de proves de l'apartat 7, amb evidències; prova que tot continua després d'una actualització; `README` amb
versions; i una guia d'una pàgina per a comunicació.

## Autoavaluació

??? question "Un company ha afegit una funció al `functions.php` d'Ipsum. Què passarà?"
    Que desapareixerà en actualitzar el tema. Havia d'anar al tema fill o, si no és aparença, a una extensió.

??? question "`sanitize_text_field` ja ha tret les etiquetes. Encara cal `esc_html`?"
    Sí: qui escriu la pàgina no pot confiar que ningú més no hagi tocat la base. I `&` o `"` també s'han d'escapar.

??? question "L'extensió funciona amb el teu usuari i no amb l'Elna. Per on comences?"
    Per la capacitat que demana, i per si l'Elna la té: `wp user list-caps elna`.

??? question "Per què totes les funcions són dins d'un `namespace`?"
    Perquè una altra extensió podria tenir una funció que es digués `html()`, i dues amb el mateix nom aturen el web.

## Criteris d'avaluació treballats

| Criteri | Apartat |
| --- | --- |
| 7a Identifica l'estructura de directoris del gestor de continguts. | 1 |
| 7b Reconeix la funcionalitat dels fitxers que utilitza i la seva naturalesa (codi, imatges, configuració, entre d'altres). | 1 |
| 7c Selecciona les funcionalitats que cal adaptar i incorporar. | 2 |
| 7d Identifica els recursos afectats per les modificacions. | 2, 5, 9 |
| 7e* Modifica el codi de l'aplicació per incorporar noves funcionalitats i adaptar-ne d'altres existents, amb un tema fill i una extensió, sense tocar el nucli. | 3, 4, 5, 6 |
| 7f Verifica el correcte funcionament de tots els canvis. | 7 |
| 7g Documenta els canvis realitzats. | 8 |
