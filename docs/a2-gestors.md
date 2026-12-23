# A2 · Instal·lar gestors de continguts

<!-- carpeta: wordpress -->

> **RA2.** Implanta gestors de continguts seleccionant-los i establint la configuració dels paràmetres.

!!! tip "Teoria general"
    La teoria completa, amb els títols del currículum, és a [2. Instal·lació de gestors de continguts](teoria/2-installacio-gestors.md).

!!! abstract "A2 · Instal·lar gestors de continguts (8 h, setmanes 6–9)"
    - **Pt2** Tria raonada, WordPress i DokuWiki instal·lats, configurats, provats i publicats.
    - **Q2** Qüestionari. La prova **Pe1** (setmana 13) també avalua el RA2.

Comunicació vol publicar notícies sense demanar-ho a sistemes. I sistemes vol una wiki interna on apuntar com es fan les coses. Són dues necessitats diferents.

## 1. Triar

En grups de tres, compareu quatre gestors, un per columna. Cada dada, amb l'enllaç d'on surt.

| Criteri | WordPress | Drupal | DokuWiki | Un de propietari o allotjat |
| --- | --- | --- | --- | --- |
| Per a què és bo | Webs i blogs | Webs amb contingut complex | Documentació | … |
| Llicència | GPL v2 o posterior | GPL v2 o posterior | GPL v2 | … |
| Base de dades | MariaDB o MySQL | MariaDB, PostgreSQL, SQLite | Cap: fitxers | … |
| Versió actual i suport | … | … | … | … |
| Qui el manté | … | … | … | … |
| Com en surts: en quin format exporta | … | … | … | … |

Per al web corporatiu farem servir WordPress: és el que fa més webs del món, i per tant el que més et trobaràs, i també el més atacat. Per a la wiki, DokuWiki.

## 2. WordPress: baixar i comprovar

[WP-CLI](https://wp-cli.org/) administra WordPress des del terminal. El que es fa amb una ordre es pot repetir, documentar i posar en un guió.

```bash title="Instal·lar WP-CLI 3"
$ cd /tmp
$ curl -LO https://github.com/wp-cli/wp-cli/releases/download/v3.0.1/wp-cli-3.0.1.phar
$ curl -LO https://github.com/wp-cli/wp-cli/releases/download/v3.0.1/wp-cli-3.0.1.phar.sha512
$ sha512sum wp-cli-3.0.1.phar && cat wp-cli-3.0.1.phar.sha512
$ sudo install -m 755 wp-cli-3.0.1.phar /usr/local/bin/wp
$ wp --info
```

Els dos resums han de ser iguals. Si no ho són, no l'executis.

```bash title="Baixar WordPress"
$ sudo rm /srv/www/wordpress/index.php
$ sudo chown www-data: /srv/www/wordpress
$ cd /srv/www/wordpress
$ sudo -u www-data wp core download --locale=ca
$ sudo -u www-data wp core verify-checksums
```

`verify-checksums` compara cada fitxer del nucli amb l'original. Recorda-la: a l'A7 et dirà si algú n'ha tocat algun.

!!! warning "Mai com a root"
    `wp` executa el codi de WordPress i de totes les extensions. Com a `root`, una extensió dolenta seria mestressa del servidor. Fes-lo servir sempre amb `sudo -u www-data`.

## 3. Configurar i instal·lar

La base i el compte ja els vas crear a l'[A1](a1-servidor.md).

```bash
$ sudo -u www-data wp config create --dbname=wordpress --dbuser=wordpress --prompt=dbpass
$ sudo -u www-data wp core install --url=https://www.empresa.lab --title="empresa.lab" \
    --admin_user=gestio --admin_email=webmaster@empresa.lab --prompt=admin_password --skip-email
$ sudo -u www-data wp rewrite structure '/%postname%/'
```

`--prompt` demana la contrasenya: així no queda a l'historial. L'usuari d'administració **no** es diu `admin`: és el primer que proven els robots.

| On és cada cosa | |
| --- | --- |
| Nucli | `wp-admin/`, `wp-includes/` i els `.php` de l'arrel. No es toquen mai |
| El que és teu | `wp-content/`: temes, extensions i `uploads/` |
| Connexió i claus | `wp-config.php` |
| Textos, usuaris i opcions | La base de dades |

Mira les taules amb `sudo -u www-data wp db query 'SHOW TABLES'`. A quina hi ha les pàgines? I les entrades?

## 4. Continguts

Entra a `https://www.empresa.lab/wp-admin/` i crea:

1. Tres **pàgines**: *Inici*, *Qui som* i *Contacte*. No tenen data.
2. Tres **entrades**, amb dues categories. Tenen data i surten al canal.
3. Una **imatge**, amb text alternatiu.
4. Un **menú** amb les pàgines, des de l'editor del lloc.

*Configuració → Lectura*: la portada ha de ser la pàgina *Inici*, i les entrades, una pàgina *Notícies*.

Modifica dues vegades una pàgina i obre'n les **revisions**. Recupera la primera.

## 5. Personalitzar

*Aparença → Editor*. El tema per defecte de la 7.2, Ipsum, és un **tema de blocs**: la capçalera, el peu i les plantilles s'editen amb els mateixos blocs que una pàgina.

Canvia la paleta, la tipografia i el peu. Això es desa **a la base**, no als fitxers del tema. A l'A7 ho faràs amb fitxers, que es poden versionar.

Els temes que no fas servir també són codi al servidor. Deixa'n l'actiu i un de reserva:

```bash
$ sudo -u www-data wp theme list
$ sudo -u www-data wp theme delete twentytwentythree twentytwentyfour
```

## 6. La seguretat que ja porta

| Mesura | Com |
| --- | --- |
| Ningú no edita codi des del navegador | `wp config set DISALLOW_FILE_EDIT true --raw` |
| Administració només amb HTTPS | `wp config set FORCE_SSL_ADMIN true --raw` |
| Claus que signen les galetes | Les crea `wp config create`. Si algú t'ha entrat: `wp config shuffle-salts` tanca totes les sessions |
| Actualitzacions menors | Automàtiques des de l'administració |
| Diagnòstic | *Eines → Salut del lloc* |

Executa cada ordre amb `sudo -u www-data`. Després, els permisos: el servidor web només ha de poder escriure a `uploads/`.

<!-- exemple: permisos.sh -->
```bash title="permisos.sh"
#!/usr/bin/env bash
# El servidor web només pot escriure a uploads: sudo permisos.sh /srv/www/wordpress
set -euo pipefail
lloc=${1:?Falta el directori de WordPress}
chown -R root:www-data "$lloc"
find "$lloc" -type d -exec chmod 750 {} +
find "$lloc" -type f -exec chmod 640 {} +
mkdir -p "$lloc/wp-content/uploads"
chown -R www-data:www-data "$lloc/wp-content/uploads"
```

```bash
$ sudo ~/0376-Implantacio-aplicacions-web/exemples/wordpress/permisos.sh /srv/www/wordpress
$ sudo -u www-data touch /srv/www/wordpress/wp-content/plugins/prova
touch: cannot touch '/srv/www/wordpress/wp-content/plugins/prova': Permission denied
```

!!! danger "🔒 Seguretat: comoditat o protecció"
    Amb aquests permisos, si algú aconsegueix executar codi per la web **no pot** modificar WordPress. Però WordPress tampoc no es pot actualitzar sol. S'ha de triar: aquí actualitzem nosaltres, amb ordre i amb còpia (A3).

    És important fer-ho **de seguida**. El setembre de 2026, la fallada crítica CVE-2026-87902 es va publicar i es va començar a explotar el mateix dia.

## 7. DokuWiki

No té base de dades: cada pàgina és un fitxer de text. Baixa'n l'última versió des de la [pàgina de publicacions](https://github.com/dokuwiki/dokuwiki/releases):

```bash
$ cd /tmp
$ curl -LO https://github.com/dokuwiki/dokuwiki/releases/download/release-2026-07-14d/dokuwiki-2026-07-14d.tgz
$ sudo tar xzf dokuwiki-2026-07-14d.tgz -C /srv/www/wiki --strip-components=1
$ sudo chown -R root:www-data /srv/www/wiki
$ sudo chown -R www-data /srv/www/wiki/{data,conf}
```

Obre `https://wiki.empresa.lab/install.php`: idioma català, **llistes de control d'accés activades**, política *wiki tancada* i registre d'usuaris desactivat. En acabar:

```bash
$ sudo rm /srv/www/wiki/install.php
$ sudo cat /srv/www/wiki/conf/acl.auth.php
```

`@ALL 0` vol dir que qui no ha entrat no veu res. `@user 8`, que els usuaris poden llegir, editar i pujar fitxers. Mira com és una pàgina: `sudo cat /srv/www/wiki/data/pages/wiki/welcome.txt`.

El fitxer `wiki.conf` de l'A1 hi afegeix dues barreres: només s'hi arriba des de la xarxa interna, i `data/` i `conf/` no es publiquen mai. Per què cal la segona, si ja hi ha control d'accés?

| | WordPress | DokuWiki |
| --- | --- | --- |
| On és el contingut | Base de dades | Fitxers |
| Què hi ha a la còpia | Base i `wp-content/` | `data/` i `conf/` |
| Si creix molt | Millor | Pitjor |
| Si el servidor cau | Cal restaurar-ho tot | Els textos es llegeixen amb qualsevol editor |

## 8. Provar

```bash
$ ./comprova.sh
BÉ    301  http://www.empresa.lab/
BÉ    200  https://www.empresa.lab/
BÉ    403  https://www.empresa.lab/wp-config.php
BÉ    403  https://www.empresa.lab/.git/config
BÉ    403  https://www.empresa.lab/wp-content/uploads/prova.php
BÉ    403  https://www.empresa.lab/xmlrpc.php
BÉ    200  https://wiki.empresa.lab/doku.php
BÉ    403  https://wiki.empresa.lab/data/pages/wiki/welcome.txt
BÉ    403  https://wiki.empresa.lab/conf/local.php
```

I el rendiment: mesura el temps de la portada amb `curl -so /dev/null -w '%{time_starttransfer}\n' https://www.empresa.lab/` cinc vegades. Apunta la mediana: la necessitaràs per comparar.

## 9. Publicar

Un lloc està publicat quan **tot** això és cert. Que ho revisi una altra parella:

- [ ] Cap contingut d'exemple («Hello world!», pàgina d'exemple).
- [ ] Títol, descripció, icona i idioma.
- [ ] Portada, notícies i menú funcionen al mòbil.
- [ ] Totes les imatges tenen text alternatiu, i es pot navegar amb el teclat.
- [ ] Avís legal i política de privacitat. Banner de galetes **només** si n'hi ha que no siguin necessàries.
- [ ] Un error 404 surt amb la imatge del lloc.
- [ ] `comprova.sh` sense cap MAL.
- [ ] *Configuració → Lectura*: els cercadors el poden indexar. Al laboratori, no.
- [ ] Hi ha una còpia (A3).

## 10. Lliurament

**Pt2:** comparativa i tria raonada; ordres de les dues instal·lacions, amb els resums comprovats; registre de canvis; captures del contingut i de la personalització; `comprova.sh`; la prova que el servidor web no pot escriure a `plugins/`; la prova
que un visitant sense compte no veu la wiki; mediana del temps de resposta; i la llista de publicació signada per una altra parella.

## Autoavaluació

??? question "Quina diferència hi ha entre una pàgina i una entrada?"
    L'entrada té data, categories i surt al canal i a l'arxiu. La pàgina és contingut fix, i pot tenir pàgines filles.

??? question "Has perdut `wp-config.php` però tens la base i `wp-content/`. Has perdut el lloc?"
    No. Es torna a crear amb les dades de connexió. Es tancaran les sessions, perquè les claus seran noves.

??? question "Per què es bloqueja `xmlrpc.php`?"
    És una API antiga que es fa servir sobretot per provar contrasenyes en massa. L'API REST la substitueix. Si una aplicació la necessita, es torna a obrir només per a ella.

??? question "El programari lliure és gratuït. Quin cost té aquest web?"
    Servidor, domini, còpies i, sobretot, les hores de qui l'actualitza i en crea el contingut.

## Criteris d'avaluació treballats

| Criteri | Apartat |
| --- | --- |
| 2a Valora l'ús i utilitat dels gestors de continguts. | 1 |
| 2b Classifica segons la funcionalitat principal del lloc web que permeten gestionar. | 1, 7 |
| 2c Instal·la diferents tipus de gestors de continguts. | 2, 3, 7 |
| 2d Diferencia les seves característiques (ús, llicència, entre d'altres). | 1, 7 |
| 2e Personalitza i configura gestors de continguts. | 4, 5 |
| 2f Activa i configura els mecanismes de seguretat proporcionats pels mateixos gestors de continguts. | 6, 7 |
| 2g Realitza proves de funcionament. | 8 |
| 2h Publica els gestors de continguts. | 9 |
