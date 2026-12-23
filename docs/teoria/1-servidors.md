# 1. Instal·lació de servidors d'aplicacions web

!!! abstract "Resultat d'aprenentatge"
    **RA1.** Prepara l'entorn de desenvolupament i els servidors d'aplicacions web instal·lant i integrant les funcionalitats necessàries.

    A la pràctica: [Guia del laboratori · A1](../a1-servidor.md).

Una **aplicació web** és un programa que s'executa en un servidor i es fa servir amb un navegador. L'usuari no instal·la res, i tothom té sempre la mateixa versió. A canvi, si el servidor s'atura, s'atura per a tothom.

## 1.1 Anàlisi de requeriments

### L'arquitectura

| Capa | Funció | Exemples |
| --- | --- | --- |
| **Presentació** | El que es veu, al navegador | HTML, CSS, JavaScript |
| **Lògica** | Regles i processos, al servidor | PHP, Python, Java, Node.js |
| **Dades** | El que es conserva | MariaDB, PostgreSQL |

```text
 navegador ──HTTPS──► servidor web ──► intèrpret ──► base de dades
                          │                └── fitxers pujats, memòria cau
                          └── fitxers estàtics (imatges, CSS)
```

Les tres capes poden ser en una sola màquina o en tres. Separar-les permet créixer i aïllar, però afegeix xarxa, configuració i punts de fallada.

### Les piles

Una **pila** és un conjunt de programari que se sol fer servir junt:

| Pila | Components |
| --- | --- |
| **LAMP** | Linux, Apache, MariaDB o MySQL, PHP |
| **LEMP** | Linux, Nginx (*engine-x*), MariaDB o MySQL, PHP |
| **MEAN**, **MERN** | MongoDB, Express, Angular o React, Node.js |
| **WISA** | Windows Server, IIS, SQL Server, ASP.NET |
| Java | Tomcat o WildFly, amb qualsevol base de dades |

### Què cal preguntar

| Pregunta | Per què |
| --- | --- |
| Quines versions de llenguatge i de base de dades demana? | És el que descarta més opcions |
| Quines extensions? | Sense una sola, no arrenca |
| Fins quan té suport cada peça? | El conjunt val el que val la peça que caduca abans |
| Quantes persones, i quantes **alhora**? | CPU i memòria |
| Quant ocuparan les dades en tres anys? | Disc i còpies |
| Des d'on s'hi ha d'accedir? | Xarxa, tallafocs, VPN |
| Quina aturada és acceptable? I quantes dades es poden perdre? | Còpies i alta disponibilitat |
| Hi ha dades personals? | Mesures legals i on s'allotja |

### Un càlcul de memòria

El límit d'un servidor PHP sol ser la memòria. Si cada procés n'ocupa 80 MB i en queden 2.000 MB lliures després del sistema i la base de dades:

```text
2000 / 80 = 25 processos alhora
```

Si una pàgina triga 0,2 s, 25 processos en serveixen unes 125 per segon. No és el mateix «mil visites al dia» que «mil visites en un minut».

### Entorns

| Entorn | Per a què | Dades |
| --- | --- | --- |
| **Desenvolupament** | Programar | Inventades |
| **Proves** (*staging*) | Comprovar abans de publicar; igual que producció | Còpia anonimitzada |
| **Producció** | L'ús real | Reals |

Els canvis van sempre en el mateix sentit: desenvolupament → proves → producció.

## 1.2 Servidor web: instal·lació i configuració

Un **servidor web** rep peticions HTTP i torna una resposta: un fitxer, el resultat d'un programa o un error.

### HTTP en un minut

```http
GET /llibres?tema=xarxes HTTP/1.1
Host: www.example.com
Accept-Language: ca

HTTP/1.1 200 OK
Content-Type: text/html; charset=utf-8
Content-Length: 5120
```

| Mètode | Per a | | Codi | Vol dir |
| --- | --- | --- | --- | --- |
| `GET` | Demanar | | 2xx | Correcte: 200, 201, 204 |
| `POST` | Enviar, crear | | 3xx | Redirecció: 301, 302, 303, 304 |
| `PUT`, `PATCH` | Substituir, modificar | | 4xx | Error del client: 400, 401, 403, 404, 422, 429 |
| `DELETE` | Eliminar | | 5xx | Error del servidor: 500, 502, 503, 504 |

- **401**: no sé qui ets. **403**: sé qui ets, o tant és, i no pots.
- **502** i **504**: el servidor web funciona, i el que hi ha al darrere no respon bé o no respon a temps.

HTTP/2 envia moltes peticions per una sola connexió. HTTP/3 fa el mateix sobre QUIC, que va per UDP. L'aplicació no canvia.

### Els servidors

| | Apache HTTP Server | Nginx | IIS | Caddy |
| --- | --- | --- | --- | --- |
| Llicència | Apache 2.0 | BSD | Propietària, amb Windows | Apache 2.0 |
| Punt fort | Mòduls i configuració per directori | Moltes connexions, proxy invers | Integració amb Windows | HTTPS automàtic |
| Configuració | Fitxers i `.htaccess` | Fitxers | Gràfica i XML | Un fitxer breu |
| PHP | FPM (recomanat) o mòdul | FPM | FastCGI | FPM |

Apache treballa amb un **mòdul de multiprocés** (MPM). `event` reparteix les connexions entre pocs processos amb fils i és el que s'ha de fer servir amb PHP-FPM. `prefork` fa un procés per petició i només cal amb el mòdul PHP antic.

### Configuració bàsica

| Concepte | Apache | Nginx |
| --- | --- | --- |
| Lloc | `<VirtualHost>` | `server { }` |
| Nom | `ServerName`, `ServerAlias` | `server_name` |
| Directori públic | `DocumentRoot` | `root` |
| Pàgina inicial | `DirectoryIndex` | `index` |
| Regles per a una ruta | `<Directory>`, `<Location>` | `location { }` |
| Comprovar | `apache2ctl configtest` | `nginx -t` |

```nginx title="El mateix lloc PHP, amb Nginx"
server {
    listen 443 ssl;
    server_name www.example.com;
    root /srv/www/exemple/public;

    ssl_certificate     /etc/ssl/exemple/www.crt;
    ssl_certificate_key /etc/ssl/exemple/www.key;

    location / {
        try_files $uri /index.php$is_args$args;
    }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
    }
    location ~ /\. { deny all; }
}
```

**Hosts virtuals.** Un sol servidor allotja molts llocs. Es distingeixen pel **nom** que el navegador envia a la capçalera `Host`. Amb HTTPS, el nom també va al principi de la connexió (**SNI**), perquè el servidor pugui triar el certificat. Si el
nom no coincideix amb cap, respon el **lloc per defecte**: convé que sigui un que no ensenyi res.

### HTTPS

TLS dona tres coses: **confidencialitat** (ningú no ho llegeix), **integritat** (ningú no ho canvia) i **autenticitat** (parles amb qui et penses). No diu res de si l'aplicació és segura.

| Autoritat | Quan |
| --- | --- |
| Pública, amb renovació automàtica (protocol ACME) | Llocs amb nom públic |
| Pròpia de l'organització | Serveis interns; cal instal·lar-la als equips |
| Autosignat | Proves d'una estona |

La vida màxima dels certificats públics s'escurça per calendari: 200 dies des del 15 de març de 2026, 100 des del 15 de març de 2027 i 47 des del 15 de març de 2029. La renovació ha de ser automàtica.

### Els registres

| Registre | Què diu |
| --- | --- |
| **Accés** | Una línia per petició: qui, quan, què, codi, mida, navegador |
| **Errors** | Què ha anat malament i a quin fitxer |

```text
192.0.2.7 - - [12/Oct/2026:09:14:02 +0200] "GET /llibres HTTP/2.0" 200 5120 "-" "Mozilla/5.0 …"
```

## 1.3 Sistema gestor de base de dades: instal·lació i configuració

| | MariaDB, MySQL | PostgreSQL | SQLite |
| --- | --- | --- | --- |
| Arquitectura | Client i servidor | Client i servidor | Biblioteca: un fitxer |
| On es troba | La majoria d'aplicacions PHP | Aplicacions amb dades complexes | Llocs petits, mòbils, proves |
| Escriptures alhora | Moltes | Moltes | Una |

### Decisions d'instal·lació

1. **On escolta.** Si l'aplicació és a la mateixa màquina, un sòcol o `127.0.0.1`. Mai a internet.
2. **Codificació.** `utf8mb4`, que inclou tots els caràcters. L'antic `utf8` de MySQL n'és un subconjunt.
3. **Un compte per aplicació**, amb permisos només sobre la seva base.
4. **Cap aplicació amb el compte d'administració.**
5. **Còpies** des del primer dia.

```sql
CREATE DATABASE biblioteca CHARACTER SET utf8mb4;
CREATE USER 'biblioteca'@'localhost' IDENTIFIED BY '…';
GRANT SELECT, INSERT, UPDATE, DELETE ON biblioteca.* TO 'biblioteca'@'localhost';
```

| Paràmetre de MariaDB | Decideix |
| --- | --- |
| `innodb_buffer_pool_size` | Quantes dades es tenen en memòria. És el que més es nota |
| `max_connections` | Connexions alhora. Ha de ser més que els processos de l'aplicació |
| `slow_query_log`, `long_query_time` | Apuntar les consultes lentes |
| `bind_address` | On escolta |

La connexió pel **sòcol** del sistema (`localhost`) és més ràpida i no passa per la xarxa. `127.0.0.1` sí que és una connexió de xarxa, encara que no surti de la màquina.

## 1.4 Processament de codi: llenguatges de guions en client i servidor

| | Al client | Al servidor |
| --- | --- | --- |
| On s'executa | Navegador | Servidor |
| Llenguatges | JavaScript, WebAssembly | PHP, Python, Java, C#, JavaScript (Node.js), Ruby, Go |
| Es veu el codi? | Sí, sempre | No |
| Té accés a la base de dades? | No directament | Sí |
| Serveix per a | Respondre de seguida, animar, validar per comoditat | Decidir, desar, validar **per seguretat** |
| Es pot manipular? | Sí: l'equip és de l'usuari | No, si el servidor està ben protegit |

**Regla:** el que passa al client és una comoditat; el que passa al servidor és una garantia.

### Com es construeix la pàgina

| Model | Com va |
| --- | --- |
| **Estàtic** | El fitxer ja està fet |
| **Generat al servidor** (SSR) | El servidor fa l'HTML a cada petició |
| **Aplicació d'una sola pàgina** (SPA) | El servidor dona dades en JSON i el navegador dibuixa |
| **Mixt** | HTML del servidor, amb parts vives al client |

### Com s'executa el codi al servidor

| Manera | Descripció |
| --- | --- |
| **CGI** | Un procés nou per petició. Simple i lent |
| **Mòdul** | L'intèrpret és dins del servidor web. Tot amb el mateix usuari |
| **FastCGI (PHP-FPM)** | Processos a part, sempre engegats, amb usuari propi per a cada lloc |
| **Servidor d'aplicacions** | L'aplicació és un servei que ja parla HTTP (Node.js, Tomcat, Gunicorn) darrere d'un proxy invers |

Amb PHP, cada petició comença de zero i en acabar s'oblida tot. Amb un servidor d'aplicacions, el programa queda en memòria: és més ràpid, i un error pot afectar les peticions següents.

## 1.5 Mòduls i components necessaris

### Mòduls del servidor web

| Mòdul d'Apache | Per a |
| --- | --- |
| `ssl` | HTTPS |
| `rewrite` | Redireccions i adreces netes |
| `headers` | Capçaleres de seguretat |
| `proxy`, `proxy_fcgi`, `proxy_http` | Passar peticions a un altre procés |
| `http2` | HTTP/2 |

Un mòdul que no es fa servir es desactiva: menys memòria i menys superfície d'atac.

### Extensions de PHP

| Extensió | Per a |
| --- | --- |
| `pdo_mysql`, `pdo_pgsql` | Bases de dades |
| `mbstring`, `intl` | Textos amb accents i formats locals |
| `gd`, `imagick` | Imatges |
| `curl` | Demanar dades a altres serveis |
| `xml`, `zip` | Documents i paquets |
| `apcu`, `redis` | Memòria cau |

**OPcache** desa el codi ja compilat i evita llegir-lo a cada petició. Des de PHP 8.5 forma part de l'intèrpret.

### `php.ini`

| Directiva | Desenvolupament | Producció |
| --- | --- | --- |
| `display_errors` | `On` | `Off` |
| `log_errors` | `On` | `On` |
| `expose_php` | — | `Off` |
| `memory_limit` | Segons l'aplicació | Segons l'aplicació |
| `upload_max_filesize`, `post_max_size` | — | La segona, més gran que la primera |
| `session.cookie_secure`, `session.cookie_httponly` | — | `On` |

### PHP-FPM

Un **conjunt** (*pool*) és un grup de processos amb usuari, límits i sòcol propis.

| `pm` | Comportament | Quan |
| --- | --- | --- |
| `static` | Sempre els mateixos | Servidor dedicat |
| `dynamic` | Entre un mínim i un màxim | Cas general |
| `ondemand` | Només quan en calen | Molts llocs amb poques visites |

`pm.max_children` és el nombre de pàgines que es poden fer **alhora**. Si s'acaba, les peticions esperen; si és massa alt, s'acaba la memòria, que és pitjor.

### Gestors de dependències

Les aplicacions porten biblioteques de tercers. Composer (PHP), npm (JavaScript) i pip (Python) les instal·len i en desen les versions exactes en un **fitxer de bloqueig** (`composer.lock`, `package-lock.json`). En producció s'instal·la exactament
el que diu el fitxer, i es revisa amb `composer audit` o `npm audit`.

## 1.6 Utilitats de prova i instal·lació integrada

| Eina | Què porta | Bona per a | Límit |
| --- | --- | --- | --- |
| **Servidor intern** del llenguatge (`php -S`) | Només l'intèrpret | Programar | Un procés; cap seguretat |
| **XAMPP**, WampServer, MAMP, Laragon | Servidor, base i PHP en un instal·lador | Començar en un PC | Obert i sense contrasenyes; no és per a producció |
| **Contenidors** amb Compose | El que es digui en un fitxer | Que tothom tingui el mateix | S'ha d'aprendre; les imatges també s'actualitzen |
| **Màquina virtual** (Vagrant) | Un sistema sencer | Imitar un servidor real | Més recursos |
| **Panells** (cPanel, Plesk) | Administració gràfica | Allotjament compartit | Una altra peça per mantenir |

### Eines de comprovació

| Eina | Respon |
| --- | --- |
| Inspector del navegador | Què s'ha demanat, què ha respost, quant ha trigat |
| `curl` | El mateix, en un guió |
| `ab`, `wrk`, k6 | Quantes peticions aguanta |
| Lighthouse | Rendiment i accessibilitat |
| `openssl s_client` | Quin certificat ensenya |

## Complements

### Permisos i aïllament

```text
root        ─► propietari del codi
www-data    ─► llegeix el codi, escriu només on es pugen fitxers
suport      ─► un altre lloc, un altre usuari: no veu res del primer
```

El **mínim privilegi** s'aplica a tres llocs: el sistema de fitxers, la base de dades i la xarxa. La pregunta és sempre la mateixa: si algú entra per aquí, fins on arriba?

### Superfície d'atac d'un servidor web

| Mesura | Contra què |
| --- | --- |
| Actualitzar sistema, intèrpret i aplicació | Vulnerabilitats conegudes, la causa més freqüent |
| No publicar versions, llistats ni fitxers ocults | Reconeixement |
| No executar codi als directoris de pujades | Pujar un programa disfressat d'imatge |
| Capçaleres (`X-Content-Type-Options`, HSTS, CSP) | Interpretacions perilloses, baixada a HTTP, codi injectat |
| Base de dades tancada a la xarxa | Accés directe a les dades |

Un avís recent: l'octubre de 2026 es van corregir a PHP dues vulnerabilitats, conegudes com a PHP2Shell, que permetien executar codi sense iniciar sessió. Afectaven qualsevol aplicació, ben programada o no. Mantenir la plataforma és tan important com
programar bé.

### Documentar una instal·lació

Ha de permetre **repetir-la** a una altra persona: versions, ordres, fitxers modificats, comptes creats (sense contrasenyes), ports, comprovacions i manera de desfer cada canvi.

### Anglès dels registres i de la documentació

| Missatge o paraula | Vol dir |
| --- | --- |
| *client denied by server configuration* | Una regla d'Apache ho prohibeix |
| *Permission denied* | Permisos del sistema de fitxers |
| *Address already in use* | Un altre programa ja escolta en aquell port |
| *server reached pm.max_children* | S'han acabat els processos de PHP |
| *upstream timed out* (Nginx) | El programa del darrere no ha respost a temps |
| *Context: server config, virtual host* (manual d'Apache) | En quins llocs es pot posar la directiva |

## Preguntes de repàs

??? question "Què diferencia un error 502 d'un 404?"
    El 404 vol dir que el servidor ha buscat el recurs i no existeix. El 502, que el servidor web no ha rebut una resposta vàlida del programa que hi ha al darrere.

??? question "Una pàgina valida un formulari amb JavaScript. És suficient?"
    No. L'usuari controla el navegador i pot enviar el que vulgui sense passar per aquell JavaScript. S'ha de tornar a validar al servidor.

??? question "Per què PHP-FPM és preferible al mòdul integrat?"
    Perquè cada lloc pot tenir el seu usuari i els seus límits, i perquè el servidor web no ha de carregar PHP per servir una imatge.

??? question "Tens 4 GB de RAM: 1 GB per al sistema, 1 GB per a la base de dades. Cada procés PHP n'ocupa 100 MB. Quin `pm.max_children` hi posaries?"
    Queden 2 GB: uns 20. Convé una mica menys, per tenir marge.

??? question "Què guanyes amb un entorn de proves igual que producció?"
    Que les avaries surtin allà. Si és diferent, les proves no demostren res.

## Criteris d'avaluació

| Criteri | Apartat |
| --- | --- |
| 1a Identifica el programari necessari per al seu funcionament. | 1.1 |
| 1b Identifica les diferents tecnologies emprades. | 1.1, 1.4 |
| 1c Instal·la i configura servidors web i de bases de dades. | 1.2, 1.3 |
| 1d Reconeix les possibilitats de processament en els entorns client i servidor. | 1.4 |
| 1e Afegeix i configura els components i mòduls necessaris per al processament de codi al servidor. | 1.5 |
| 1f Instal·la i configura l'accés a bases de dades. | 1.3 |
| 1g* Estableix i verifica la seguretat en els accessos al servidor, amb HTTPS i proves del que s'ha de denegar. | 1.2, Complements |
| 1h Utilitza plataformes integrades orientades a la prova i desenvolupament d'aplicacions web. | 1.6 |
| 1i Documenta els procediments realitzats. | Complements |
| 1j* Interpreta documentació professional en llengua anglesa. | Complements |
