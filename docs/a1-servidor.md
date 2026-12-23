# A1 · El servidor d'aplicacions

<!-- carpeta: servidor -->

> **RA1.** Prepara l'entorn de desenvolupament i els servidors d'aplicacions web instal·lant i integrant les funcionalitats necessàries.

!!! tip "Teoria general"
    La teoria completa, amb els títols del currículum, és a [1. Instal·lació de servidors d'aplicacions web](teoria/1-servidors.md).

!!! abstract "A1 · El servidor d'aplicacions (10 h, setmanes 1–5)"
    - **Pt1** `web01` amb Apache, PHP-FPM i MariaDB, tres llocs amb HTTPS i les proves del que es denega.
    - **Q1** Qüestionari. La prova **Pe1** (setmana 13) també avalua el RA1.

`empresa.lab` vol allotjar les seves webs en un servidor propi. Has de muntar-lo, i has de poder demostrar que el que no s'ha de veure no es veu.

## 1. Què passa quan obres una web

Al navegador, obre les eines de desenvolupament (F12), la pestanya *Xarxa*, i carrega qualsevol pàgina. Després, al terminal:

```bash
$ curl -sv https://example.org/ -o /dev/null
```

Localitza-hi la resolució del nom, el certificat, la petició (`GET / HTTP/…`), el codi de resposta i les capçaleres.

| Pas | Qui el fa |
| --- | --- |
| Demanar `/index.php` | Navegador |
| Rebre la petició i triar el lloc pel nom | Apache |
| Executar el codi | PHP-FPM |
| Buscar les dades | MariaDB |
| Dibuixar la pàgina i executar el JavaScript | Navegador |

Amb *Veure codi font* no veuràs mai PHP: només el que PHP ha escrit.

## 2. Requisits

Abans d'instal·lar, omple aquesta taula per a les tres aplicacions del curs, amb l'enllaç d'on surt cada dada:

| Aplicació | PHP | Base de dades | Extensions | Fi de suport |
| --- | --- | --- | --- | --- |
| WordPress 7.2 | 7.4 o superior; se'n recomana 8.3 o superior | MariaDB o MySQL | … | Només l'última versió té garantit el suport |
| Nextcloud 35 | 8.3, 8.4 o 8.5 | MariaDB, PostgreSQL… | … | Setembre de 2027 |
| DokuWiki | 8.2 o superior | Cap | … | … |

Ubuntu 26.04 porta PHP 8.5 i MariaDB 11.8: serveix per a les tres. Si una aplicació demanés una versió que la distribució no té, què faries? Escriu dues opcions i un inconvenient de cadascuna.

## 3. Apache

```bash
$ sudo apt update && sudo apt install apache2
$ systemctl status apache2 --no-pager
$ curl -I http://localhost/
```

| On | Què hi ha |
| --- | --- |
| `sites-available/`, `sites-enabled/` | Llocs disponibles i activats |
| `mods-available/`, `mods-enabled/` | Mòduls |
| `conf-available/`, `conf-enabled/` | Trossos de configuració general |
| `/var/log/apache2/` | Registres d'accés i d'errors |

S'activen amb `a2ensite`, `a2enmod` i `a2enconf`, i es desactiven amb `a2dissite`, `a2dismod` i `a2disconf`. El cicle és sempre el mateix:

```bash title="Primer comprovar, després recarregar"
$ sudo apache2ctl configtest
$ sudo systemctl reload apache2
```

`configtest` t'estalvia deixar totes les webs caigudes per una lletra.

## 4. PHP-FPM

```bash
$ sudo apt install php8.5-fpm php8.5-{mysql,curl,gd,intl,mbstring,xml,zip,bcmath,gmp} php-apcu
$ sudo a2enmod proxy_fcgi setenvif ssl rewrite headers
$ sudo a2enconf php8.5-fpm
$ php -v && php -m
```

PHP-FPM és un servei a part: Apache li passa els `.php` per un sòcol (`/run/php/`). Per això hi ha **dues** configuracions, i és un error clàssic canviar la que no és:

| Fitxer | S'aplica a |
| --- | --- |
| `/etc/php/8.5/fpm/` | Les webs |
| `/etc/php/8.5/cli/` | Les ordres del terminal |

No editis `php.ini`: posa els teus canvis en un fitxer propi, que sobreviu a les actualitzacions.

<!-- exemple: 90-empresa.ini -->
```ini title="/etc/php/8.5/fpm/conf.d/90-empresa.ini"
; /etc/php/8.5/fpm/conf.d/90-empresa.ini
expose_php = Off
display_errors = Off
log_errors = On
memory_limit = 512M
upload_max_filesize = 64M
post_max_size = 70M
session.cookie_httponly = On
session.cookie_secure = On
session.cookie_samesite = Lax
session.use_strict_mode = On
date.timezone = Europe/Madrid
```

```bash
$ sudo cp servidor/90-empresa.ini /etc/php/8.5/fpm/conf.d/
$ sudo php-fpm8.5 -t && sudo systemctl restart php8.5-fpm
```

!!! danger "🔒 Seguretat: PHP també s'actualitza"
    L'octubre de 2026 es van corregir a PHP dues vulnerabilitats crítiques (PHP2Shell, CVE-2026-109618 i CVE-2026-109619) que permetien executar codi al servidor **sense iniciar sessió**, fos quina fos l'aplicació. Ubuntu
    publica el pedaç sense canviar de versió: el número que diu `php -v` no n'hi ha prou per saber si el tens.

    ```bash
    $ dpkg-query -W php8.5-fpm
    $ systemctl status unattended-upgrades --no-pager
    ```

    A Ubuntu 26.04 el paquet corregit és el `8.5.4-0ubuntu1.5` o un de posterior ([avís d'Ubuntu](https://ubuntu.com/blog/php2shell-vulnerability-fixes-available)).
    No és l'última: el 17 de desembre de 2026 PHP va publicar una altra tanda de correccions crítiques. `apt list --upgradable` ha de sortir buit **avui**.

    Després d'actualitzar cal reiniciar PHP-FPM: els processos vells continuen amb el codi vell.

## 5. MariaDB

```bash
$ sudo apt install mariadb-server
$ sudo mariadb-secure-installation
$ ss -ltn | grep 3306
```

Ha d'escoltar a `127.0.0.1`: les aplicacions són al mateix servidor. **Una base i un compte per a cada aplicació**, perquè si n'entren a una no arribin a les altres:

```sql title="sudo mariadb"
CREATE DATABASE wordpress CHARACTER SET utf8mb4;
CREATE USER 'wordpress'@'localhost' IDENTIFIED BY 'POSA-N''HI-UNA-DE-GENERADA';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX ON wordpress.* TO 'wordpress'@'localhost';
```

Per generar la contrasenya: `openssl rand -base64 24`. Comprova que el compte pot el que ha de poder, i **res més**:

```bash
$ mariadb -u wordpress -p -e 'SHOW DATABASES'
$ mariadb -u wordpress -p -e 'SELECT user FROM mysql.user'
```

La segona ha de donar `ERROR 1142` o `1044`: accés denegat.

## 6. Els certificats

Al laboratori no hi ha una autoritat pública: en farem una de pròpia. El guió crea l'autoritat el primer cop i un certificat per a cada nom.

```bash
$ mkdir -p ~/ca && cd ~/ca
$ ~/0376-Implantacio-aplicacions-web/exemples/servidor/certificats.sh www.empresa.lab wiki.empresa.lab nuvol.empresa.lab suport.empresa.lab
$ sudo install -d -m 750 /etc/ssl/empresa
$ sudo cp certs/* /etc/ssl/empresa/
$ sudo cp ca/ca.crt /usr/local/share/ca-certificates/empresa-lab.crt && sudo update-ca-certificates
```

Importa `ca.crt` (mai `ca.key`) al navegador del teu equip: *Certificats → Autoritats*. Si acceptes l'avís de certificat dolent en lloc d'importar-la, t'acostumes a fer just el que un atacant espera.

En un servidor amb nom públic es fa amb Let's Encrypt i un client ACME, que renova sol. Els certificats públics duren cada cop menys: a partir del 15 de març de 2027, 100 dies com a màxim. Renovar a mà ja no és una opció.

## 7. Els llocs

Un **host virtual** per a cada nom. Aquest n'és un; els altres són a `servidor/`.

<!-- exemple: www.conf -->
```apache title="sites-available/www.conf"
# /etc/apache2/sites-available/www.conf
<VirtualHost *:443>
    ServerName www.empresa.lab
    DocumentRoot /srv/www/wordpress

    SSLEngine on
    SSLCertificateFile    /etc/ssl/empresa/www.empresa.lab.crt
    SSLCertificateKeyFile /etc/ssl/empresa/www.empresa.lab.key

    <Directory /srv/www/wordpress>
        Options -Indexes +FollowSymLinks
        AllowOverride None
        Require all granted
        DirectoryIndex index.php
        FallbackResource /index.php
    </Directory>

    # El que es puja no s'executa mai.
    <Directory /srv/www/wordpress/wp-content/uploads>
        <FilesMatch "\.(php|phar|phtml)$">
            Require all denied
        </FilesMatch>
    </Directory>

    # Fitxers i directoris que no ha de llegir ningú.
    <FilesMatch "^(wp-config\.php|readme\.html|license\.txt|xmlrpc\.php)$">
        Require all denied
    </FilesMatch>
    <LocationMatch "/\.(?!well-known/)">
        Require all denied
    </LocationMatch>

    ErrorLog  ${APACHE_LOG_DIR}/www-error.log
    CustomLog ${APACHE_LOG_DIR}/www-access.log combined
</VirtualHost>
```

Troba-hi i explica:

1. Com sap Apache que ha de servir aquest lloc i no un altre?
2. Què passaria sense `-Indexes`?
3. `AllowOverride None` ignora els fitxers `.htaccess`. Quins dos avantatges té?
4. Per què un `.php` pujat a `uploads` no s'ha d'executar?

<!-- exemple: 000-redirigeix.conf -->
```apache title="sites-available/000-redirigeix.conf"
# /etc/apache2/sites-available/000-redirigeix.conf
# Tot el que arriba per HTTP va a HTTPS. És el lloc per defecte del port 80.
<VirtualHost *:80>
    ServerName web01.empresa.lab
    RewriteEngine On
    RewriteCond %{HTTP_HOST} ^(www|wiki|nuvol|suport)\.empresa\.lab$ [NC]
    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]
    RewriteRule ^ - [F]
</VirtualHost>
```

El port 80 només serveix per enviar a HTTPS. I si algú demana un nom que no és nostre, 403.

```bash
$ cd ~/0376-Implantacio-aplicacions-web/exemples/servidor
$ sudo cp {000-redirigeix,www,wiki,suport}.conf /etc/apache2/sites-available/
$ sudo cp zz-empresa.conf /etc/apache2/conf-available/
$ sudo mkdir -p /srv/www/{wordpress,wiki,suport/public}
$ sudo a2dissite 000-default && sudo a2ensite 000-redirigeix www wiki
$ sudo a2enconf zz-empresa
$ sudo apache2ctl configtest && sudo systemctl reload apache2
```

El lloc `suport` s'activa a l'A5, quan tingui el seu propi conjunt de processos PHP.

!!! warning "L'ordre alfabètic importa"
    Apache llegeix els fitxers de `conf-enabled/` per ordre alfabètic, i mana l'últim. Si el nostre es digués `90-empresa.conf`, el `security.conf` d'Ubuntu el sobreescriuria i la capçalera `Server` continuaria dient la versió. Comprova-ho
    sempre des de fora: `curl -sI https://www.empresa.lab/ | grep Server`.

## 8. Permisos

| Què | Propietari | Per què |
| --- | --- | --- |
| Codi | `root`, i `www-data` només llegeix | Qui entri per la web no pot modificar l'aplicació |
| Fitxers pujats | `www-data` | L'aplicació hi ha d'escriure |
| Claus privades | `root`, 600 | Apache les llegeix abans de deixar de ser `root` |

`chmod 777` no és una solució: és la vulnerabilitat. Si alguna cosa no es pot llegir, mira **quin usuari** ho intenta i a quin directori s'atura:

```bash
$ namei -l /srv/www/wordpress/index.php
$ sudo -u www-data cat /srv/www/wordpress/index.php
```

## 9. Trobar una avaria

| Símptoma | On mires |
| --- | --- |
| No connecta | `ss -ltnp`, tallafocs, `/etc/hosts` |
| Avís de certificat | `openssl s_client -connect web01:443 -servername www.empresa.lab </dev/null` |
| Surt un altre lloc | `sudo apache2ctl -S` |
| 403 | Registre d'errors: `AH01630` és una regla; `Permission denied`, permisos |
| 404 | `DocumentRoot` |
| 500 | Registre d'errors del lloc i de PHP |
| 503 | PHP-FPM aturat, o un altre sòcol |
| Es descarrega el `.php` | No hi ha res que executi PHP en aquest lloc |

```bash title="Mirar el registre mentre proves"
$ sudo tail -f /var/log/apache2/*error.log
```

En parelles: un provoca una avaria de la llista, l'altre la troba **sense** mirar la configuració primer, només amb els símptomes i els registres.

## 10. Demostrar que és segur

`comprova.sh` demana adreces i compara el codi amb l'esperat:

<!-- tros: comprova.sh -->
```bash title="comprova.sh (fragment)"
espera 301 http://www.empresa.lab/
espera 200 https://www.empresa.lab/
espera 403 https://www.empresa.lab/wp-config.php
espera 403 https://www.empresa.lab/.git/config
espera 403 https://www.empresa.lab/wp-content/uploads/prova.php
```

Encara no hi ha WordPress, i algunes línies fallaran. Posa-hi un `index.php` de prova, fes que passin les tres primeres, i torna-l'hi a passar a l'A2. **Afegeix-hi dues proves teves.**

```php title="/srv/www/wordpress/index.php, provisional"
<?php echo 'Hola des de ', PHP_VERSION;
```

!!! danger "phpinfo() no es deixa mai publicat"
    Ensenya versions, rutes i variables d'entorn, on de vegades hi ha contrasenyes. Fes-lo servir al terminal: `php -i`.

## 11. Plataformes integrades

Per provar una idea no cal un servidor. Compara tres maneres:

| Eina | Ordre | Per a què |
| --- | --- | --- |
| Servidor intern de PHP | `php -S 127.0.0.1:8000 -t public` | Programar. **Mai** en producció |
| XAMPP i similars | Instal·lador gràfic | Provar sense saber com va per dins |
| Contenidors | `docker compose up -d` | El mateix entorn per a tot l'equip |

<!-- exemple: compose.yaml -->
```yaml title="compose.yaml"
# Plataforma integrada de prova: Apache + PHP 8.5 i MariaDB 11.8 en contenidors.
# La carpeta ./codi es veu a http://127.0.0.1:8080
name: prova-web

services:
  web:
    image: php:8.5-apache
    ports:
      - "127.0.0.1:8080:80"        # només des d'aquest equip
    volumes:
      - ./codi:/var/www/html:ro
    networks: [interna, sortida]

  bd:
    image: mariadb:11.8
    environment:
      MARIADB_RANDOM_ROOT_PASSWORD: "1"
      MARIADB_DATABASE: prova
      MARIADB_USER: prova
      MARIADB_PASSWORD_FILE: /run/secrets/bd
    secrets: [bd]
    volumes:
      - bd:/var/lib/mysql
    networks: [interna]            # cap port publicat

networks:
  interna:
    internal: true
  sortida:

volumes:
  bd:

secrets:
  bd:
    file: ./secret-bd
```

```bash
$ cd ~/0376-Implantacio-aplicacions-web/exemples/servidor
$ mkdir -p codi && echo '<?php echo "Contenidor amb ", PHP_VERSION;' > codi/index.php
$ openssl rand -base64 24 > secret-bd
$ docker compose up -d
$ curl http://127.0.0.1:8080
$ docker compose down -v
```

Escriu, en una taula, què has hagut de fer a `web01` que aquí ja venia fet, i què **no** saps d'aquest contenidor.

## 12. Lliurament

**Pt1:** taula de requisits; registre de canvis; sortida d'`apache2ctl -S`, `ss -ltnp` i `comprova.sh` amb les teves dues proves; prova del compte de MariaDB denegat; una avaria trobada amb els registres, explicada pas a pas; comparació de les
plataformes; i un resum en anglès de la pàgina d'[Apache sobre hosts virtuals per nom](https://httpd.apache.org/docs/2.4/vhosts/name-based.html).

## Autoavaluació

??? question "Has canviat `memory_limit` a `/etc/php/8.5/cli/php.ini` i la web continua igual. Per què?"
    Perquè les webs fan servir PHP-FPM, que té la seva configuració a `/etc/php/8.5/fpm/`. I després cal reiniciar-lo.

??? question "Dos llocs amb la mateixa adreça IP i el mateix port. Com els distingeix Apache?"
    Pel nom: el navegador l'envia a la capçalera `Host` i, amb HTTPS, també al principi de la connexió (SNI), perquè el servidor sàpiga quin certificat ha d'ensenyar.

??? question "La pàgina mostra el codi PHP en lloc d'executar-lo. Què ha passat i per què és greu?"
    Que cap mòdul no gestiona els `.php` d'aquell lloc. És greu perquè el codi pot portar contrasenyes.

??? question "Per què no es fa servir el mateix compte de base de dades per a WordPress i Nextcloud?"
    Perquè una vulnerabilitat a WordPress donaria accés a tots els documents de Nextcloud.

??? question "Per què el codi és de `root` i no de `www-data`?"
    Perquè si algú aconsegueix executar codi com a `www-data`, no podrà modificar l'aplicació ni deixar-hi una porta oberta.

## Criteris d'avaluació treballats

| Criteri | Apartat |
| --- | --- |
| 1a Identifica el programari necessari per al seu funcionament. | 1, 2 |
| 1b Identifica les diferents tecnologies emprades. | 1, 4 |
| 1c Instal·la i configura servidors web i de bases de dades. | 3, 5, 7 |
| 1d Reconeix les possibilitats de processament en els entorns client i servidor. | 1 |
| 1e Afegeix i configura els components i mòduls necessaris per al processament de codi al servidor. | 4 |
| 1f Instal·la i configura l'accés a bases de dades. | 5 |
| 1g* Estableix i verifica la seguretat en els accessos al servidor, amb HTTPS i proves del que s'ha de denegar. | 6, 7, 8, 10 |
| 1h Utilitza plataformes integrades orientades a la prova i desenvolupament d'aplicacions web. | 11 |
| 1i Documenta els procediments realitzats. | 9, 12 |
| 1j* Interpreta documentació professional en llengua anglesa. | 12 |
