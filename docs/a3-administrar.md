# A3 · Administrar el gestor de continguts

<!-- carpeta: wordpress -->

> **RA3.** Administra gestors de continguts adaptant-los als requeriments i garantint la integritat de la informació.

!!! tip "Teoria general"
    La teoria completa, amb els títols del currículum, és a [3. Administració de gestors de continguts](teoria/3-administracio-gestors.md).

!!! abstract "A3 · Administrar el gestor de continguts (8 h, setmanes 10–13)"
    - **Pt3** Rols comprovats, extensions, còpia **restaurada**, actualització amb marxa enrere, exportació i informe d'accés.
    - **Q3** Qüestionari i prova **Pe1** (setmana 13), del RA1, el RA2 i el RA3.

El web ja té gent que hi escriu. Ara el que compta és que cadascú pugui fer la seva feina, i que res no es perdi.

En aquesta pàgina, `wp` vol dir `sudo -u www-data wp --path=/srv/www/wordpress`. Fes-te'n un àlies:

```bash
$ alias wp='sudo -u www-data wp --path=/srv/www/wordpress'
```

## 1. Rols

| Persona | Feina | Rol |
| --- | --- | --- |
| Elna | Responsable de comunicació | Editora |
| Aleix | Redactor | Autor |
| Carla | Estudiant en pràctiques | Col·laboradora |
| Tu | Sistemes | Administrador |

```bash
$ wp user create elna elna@empresa.lab --role=editor --prompt=user_pass
$ wp user create aleix aleix@empresa.lab --role=author --prompt=user_pass
$ wp user create carla carla@empresa.lab --role=contributor --prompt=user_pass
```

Un rol és un conjunt de **capacitats**. Compara'ls amb `wp user list-caps elna`:

| Capacitat | Administrador | Editora | Autor | Col·laboradora |
| --- | --- | --- | --- | --- |
| `publish_posts` | sí | sí | sí | **no** |
| `edit_others_posts` | sí | sí | no | no |
| `upload_files` | sí | sí | sí | **no** |
| `edit_others_pages` | sí | sí | no | no |
| `unfiltered_html` | sí | sí | no | no |
| `manage_options`, `install_plugins` | sí | no | no | no |

**Prova-ho.** Amb una finestra privada per persona: la Carla escriu una entrada. La pot publicar? L'Aleix pot corregir-la? Què veu l'Aleix a `/wp-admin/plugins.php`?

!!! danger "🔒 Seguretat: els noms d'usuari es veuen"
    ```bash
    $ curl -s 'https://www.empresa.lab/wp-json/wp/v2/users?_fields=id,slug'
    [{"id":1,"slug":"gestio"}]
    ```

    WordPress publica el nom de qui té entrades. Per tant, el nom d'usuari no és cap secret, i la contrasenya ha d'aguantar sola. El compte d'administració no signa entrades, i porta **segon factor** (apartat 2).

Una persona marxa: `wp user delete aleix --reassign=2`. Què passaria amb els seus textos sense `--reassign`?

## 2. Extensions

Una extensió és codi d'una altra persona executant-se amb tots els permisos del teu web. Abans d'instal·lar-ne cap:

| Pregunta | On es mira |
| --- | --- |
| Quan es va actualitzar? És compatible amb la 7.2? | Fitxa a wordpress.org |
| Quantes instal·lacions, i quines queixes? | Fitxa i fòrum |
| Ha tingut vulnerabilitats? Quant va trigar a corregir-les? | Bases de vulnerabilitats de WordPress |
| La necessito, o ho fa el nucli? | Documentació |

Tria'n una de **segon factor** i una altra de formularis de contacte. Omple la taula per a dues candidates de cada.

Com que el servidor web no pot escriure a `plugins/`, la instal·lació es fa obrint els permisos un moment:

```bash title="Instal·lar amb els permisos tancats"
$ sudo chown -R www-data /srv/www/wordpress/wp-content/{plugins,upgrade}
$ wp plugin install NOM --activate
$ sudo ~/0376-Implantacio-aplicacions-web/exemples/wordpress/permisos.sh /srv/www/wordpress
$ wp plugin list
```

Si `upgrade/` no existeix, crea'l abans. Configura-les, prova-les, i desinstal·la la que hagis descartat: **desactivar no n'hi ha prou**, perquè el codi continua al servidor. `wp plugin uninstall NOM --deactivate`.

## 3. Temes i plantilles

*Aparença → Editor → Plantilles*. Una plantilla decideix com es veu un tipus de pàgina:

| Plantilla | Quan es fa servir |
| --- | --- |
| `index` | Quan no n'hi ha cap de més concreta |
| `single` | Una entrada |
| `page` | Una pàgina |
| `archive` | Categories i dates |
| `404` | No existeix |

1. Fes una plantilla *Pàgina sense títol* i aplica-la a la portada.
2. Personalitza la `404` amb un cercador i un enllaç a l'inici.
3. Desa com a **patró** un bloc d'avís que comunicació farà servir sovint.

Els canvis són a la base. Es poden desfer amb *Restableix*, i exportar amb *Eines → Exporta*.

## 4. Còpia

Un WordPress és en **tres llocs**: la base, `wp-content/` i `wp-config.php`. El nucli es torna a baixar, però cal saber-ne la versió.

<!-- exemple: copia.sh -->
```bash title="copia.sh"
#!/usr/bin/env bash
# Còpia completa d'un WordPress: base de dades, contingut i configuració.
#   sudo copia.sh /srv/www/wordpress /srv/copies
set -euo pipefail
lloc=${1:?Falta el directori de WordPress}; desti=${2:?Falta el directori de destí}
umask 077
nom="wp-$(date +%F-%H%M%S)"
feina=$(mktemp -d); trap 'rm -rf "$feina"' EXIT
chown www-data: "$feina"
wp() { sudo -u www-data wp --path="$lloc" "$@"; }

wp core version > "$feina/versio.txt"
wp db export - --single-transaction --skip-add-locks > "$feina/base.sql"
tail -n 3 "$feina/base.sql" | grep -q 'Dump completed' || { echo "La còpia de la base és incompleta" >&2; exit 1; }
cp "$lloc/wp-config.php" "$feina/"

mkdir -p "$desti"
tar -czf "$desti/$nom.tar.gz" -C "$feina" versio.txt base.sql wp-config.php -C "$lloc" wp-content
( cd "$desti" && sha256sum "$nom.tar.gz" > "$nom.tar.gz.sha256" )
echo "$desti/$nom.tar.gz"
```

```bash
$ cd ~/0376-Implantacio-aplicacions-web/exemples/wordpress
$ sudo ./copia.sh /srv/www/wordpress /srv/copies
$ sudo ls -l /srv/copies
```

Troba-hi:

1. Com sap que la còpia de la base és sencera?
2. Per què `umask 077`? Què hi ha a dins?
3. Què fa `trap`?

La còpia és al mateix disc que el servidor: encara no és una còpia de debò. Porta-la a un altre equip amb `scp`. La política 3-2-1 és de [0378](https://diegogonzalez48.github.io/0378-Seguretat-alta-disponibilitat/).

## 5. Restaurar

Una còpia que no s'ha restaurat mai és una esperança. La restaurarem en un **altre** lloc, `prova.empresa.lab`, que després farà d'entorn de proves.

```bash title="Preparar el lloc de proves"
$ cd ~/ca && ~/0376-Implantacio-aplicacions-web/exemples/servidor/certificats.sh prova.empresa.lab
$ sudo cp certs/prova.* /etc/ssl/empresa/
$ sudo mariadb -e "CREATE DATABASE wordpress_prova CHARACTER SET utf8mb4;
    GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX ON wordpress_prova.* TO 'wordpress'@'localhost'"
$ sudo install -d -o www-data /srv/www/prova
$ sudo -u www-data wp --path=/srv/www/prova core download --locale=ca --version=7.2
$ sudo sed 's/www\.empresa\.lab/prova.empresa.lab/g; s#/srv/www/wordpress#/srv/www/prova#g; s#/www-#/prova-#g' \
    /etc/apache2/sites-available/www.conf | sudo tee /etc/apache2/sites-available/prova.conf >/dev/null
$ sudo a2ensite prova && sudo apache2ctl configtest && sudo systemctl reload apache2
```

```bash title="Restaurar"
$ sudo ./restaura.sh /srv/copies/wp-….tar.gz /srv/www/prova wordpress_prova https://prova.empresa.lab
Success: Imported from 'STDIN'.
Table	Column	Replacements	Type
wp_options	option_value	2	PHP
wp_posts	guid	3	PHP
Success: Made 5 replacements.
Success: Updated 'blog_public' option.
Restaurat a https://prova.empresa.lab. Continguts: 3
```

L'adreça del lloc és escrita a la base, a moltes files. `wp search-replace` la canvia bé fins i tot dins de les dades **serialitzades**, on hi ha escrita la llargada de cada text; un `sed` sobre el fitxer SQL les trencaria.

Comprova-ho i apunta **quant has trigat**: és el teu temps de recuperació. Compara el nombre de continguts, obre tres pàgines i mira que cap enllaç no torni a `www`.

!!! warning "Un entorn de proves amb dades de debò"
    Té els mateixos usuaris i les mateixes contrasenyes. S'ha de protegir igual que l'original, no s'ha d'indexar i no ha d'enviar correus als clients.

## 6. Actualitzar i tornar enrere

| Pas | Ordre |
| --- | --- |
| 1. Què hi ha pendent? | `wp core check-update`, `wp plugin list --update=available`, `wp theme list --update=available` |
| 2. Llegir què canvia | Notes de la versió |
| 3. Còpia | `copia.sh` |
| 4. Provar-ho a `prova` | Els passos 5 a 7, allà |
| 5. Manteniment i permisos | `wp maintenance-mode activate`, i obrir els permisos |
| 6. Actualitzar | `wp core update && wp core update-db`, `wp plugin update --all` |
| 7. Comprovar | `wp core verify-checksums`, `comprova.sh`, i navegar-hi |
| 8. Tancar | `permisos.sh`, `wp maintenance-mode deactivate`, registre de canvis |

**Practica la marxa enrere** a `prova`: instal·la-hi una versió anterior d'una extensió amb `wp plugin install NOM --version=X --force`, actualitza-la i torna-la a la d'abans. Si el que ha fallat és el nucli, la marxa enrere és la còpia: una actualització pot canviar les taules, i el codi vell potser ja no les entén.

Les tasques programades de WordPress només s'executen quan algú visita el web. Millor el rellotge del sistema:

```bash
$ wp config set DISABLE_WP_CRON true --raw
$ echo '*/10 * * * * www-data /usr/local/bin/wp --path=/srv/www/wordpress cron event run --due-now --quiet' | sudo tee /etc/cron.d/wordpress
```

`wp-config.php` és de `root`: `wp config set` necessita que hi obris els permisos un moment, com abans.

## 7. Exportar, importar i sindicar

| Format | Ordre | Què porta |
| --- | --- | --- |
| **WXR** (XML) | `wp export --dir=/tmp` | Entrades, pàgines, categories i comentaris; de les imatges, només l'enllaç |
| **CSV** | `wp post list --format=csv --fields=ID,post_title,post_date` | Un llistat per al full de càlcul |
| **JSON** | `curl 'https://www.empresa.lab/wp-json/wp/v2/posts?_fields=id,title,link'` | Per a altres programes |
| **RSS** | `https://www.empresa.lab/feed/` | Les últimes entrades |

Una exportació WXR **no és una còpia**: no hi ha usuaris, ni extensions, ni configuració.

Obre l'XML exportat: reconeixeràs els espais de noms de [0373](https://diegogonzalez48.github.io/0373-Llenguatges-marques-SGI/a1-marques/). Importa'l a `prova` amb l'extensió *WordPress Importer*.

Per a la sindicació, fes les dues direccions:

1. Subscriu un lector de canals a `https://www.empresa.lab/feed/`.
2. Amb el bloc **RSS**, mostra a la wiki o a una pàgina les últimes publicacions de seguretat de WordPress.

## 8. Qui visita el web?

No cal cap servei extern ni cap galeta: ho diu el registre d'Apache.

```bash
$ sudo apt install goaccess
$ sudo goaccess /var/log/apache2/www-access.log --log-format=COMBINED --anonymize-ip -o /tmp/informe.html
```

Respon amb l'informe: les tres pàgines més vistes, quants 404 hi ha i cap a on, i a quina hora hi ha més visites. Després, amb el terminal:

```bash title="Recompte per codi de resposta"
$ sudo awk '{print $9}' /var/log/apache2/www-access.log | sort | uniq -c | sort -rn
```

Un IP és una dada personal. Per això s'anonimitza, l'informe no es publica i els registres s'esborren al cap d'un temps (mira `/etc/logrotate.d/apache2`: quant?).

## 9. Lliurament

**Pt3:** matriu de rols amb una prova del que **no** pot fer cadascun; taula de tria de les extensions; plantilla i patró; còpia, amb el resum; restauració a `prova`, amb el recompte i el temps; una actualització i la marxa enrere; els quatre formats
d'exportació i què no porta cadascun; informe d'accés amb les tres respostes; i registre de canvis.

## Autoavaluació

??? question "La Carla diu que no pot pujar imatges. És una avaria?"
    No: les col·laboradores no tenen `upload_files`. O les puja una altra persona, o es decideix que ha de ser autora, sabent que llavors també podrà publicar.

??? question "Tens una còpia de la base i cap de `uploads/`. Què veuràs en restaurar?"
    Tots els textos, i les imatges trencades.

??? question "Has desactivat una extensió amb una vulnerabilitat. Ja estàs segur?"
    No sempre: els seus fitxers continuen al servidor i es poden demanar directament. S'ha d'eliminar o actualitzar.

??? question "Per què s'actualitza primer a `prova` i no directament, si tens còpia?"
    Perquè la còpia t'arregla l'avaria, però no t'estalvia l'estona amb el web caigut ni el que s'hagi escrit des de la còpia.

## Criteris d'avaluació treballats

| Criteri | Apartat |
| --- | --- |
| 3a Adapta i configura els mòduls del gestor de continguts. | 2 |
| 3b Crea i gestiona usuaris amb diferents perfils. | 1 |
| 3c Integra mòduls atenent a requeriments de funcionalitat. | 2 |
| 3d Realitza còpies de seguretat dels continguts. | 4, 5 |
| 3e Importa i exporta continguts en diferents formats. | 7 |
| 3f Gestiona plantilles. | 3 |
| 3g Integra funcionalitats de sindicació. | 7 |
| 3h* Realitza actualitzacions, amb còpia prèvia i manera de tornar enrere. | 6 |
| 3i Obté informes d'accés. | 8 |
