# 2. Instal·lació de gestors de continguts

!!! abstract "Resultat d'aprenentatge"
    **RA2.** Implanta gestors de continguts seleccionant-los i establint la configuració dels paràmetres.

    A la pràctica: [Guia del laboratori · A2](../a2-gestors.md).

Un **gestor de continguts** (CMS, *content management system*) és una aplicació web que permet publicar sense escriure codi. Separa tres coses que en una web feta a mà van barrejades:

| Què | Qui se n'ocupa | On és |
| --- | --- | --- |
| **Contingut** | Qui redacta | Base de dades |
| **Aparença** | Qui dissenya | Tema |
| **Funcions** | Qui administra | Nucli i extensions |

Per això es pot canviar l'aspecte de mil pàgines sense tocar-ne cap.

## 2.1 Tipus de gestors de continguts

### Segons la funció principal

| Tipus | Per a | Exemples |
| --- | --- | --- |
| **Generalista** o portal | Webs corporatives, institucions | WordPress, Drupal, Joomla, TYPO3 |
| **Blog** o publicació | Articles per data | WordPress, Ghost |
| **Wiki** | Coneixement escrit entre molts | MediaWiki, DokuWiki, BookStack |
| **Botiga** | Catàleg, cistella, pagaments | PrestaShop, WooCommerce, Magento, Shopify |
| **Aula virtual** (LMS) | Cursos, lliuraments, notes | Moodle, Canvas |
| **Fòrum** o comunitat | Converses | Discourse, phpBB |
| **Gestor documental** | Documents, versions, aprovacions | Alfresco, Nextcloud |
| **Galeria** o mediateca | Imatges, vídeo | Piwigo, PeerTube |

### Segons l'arquitectura

| Tipus | Com va | Avantatge | Inconvenient |
| --- | --- | --- | --- |
| **Tradicional** | El mateix programa administra i mostra | Tot fet | Superfície d'atac gran |
| **Sense cap** (*headless*) | Dona el contingut per API; una altra aplicació el mostra | El mateix contingut a la web, al mòbil i a les pantalles | Cal programar la part visible |
| **Generador estàtic** (Hugo, MkDocs) | Converteix fitxers en HTML abans de publicar | Molt ràpid i segur: no hi ha res a atacar | Poc còmode per a qui no és tècnic |
| **Constructor allotjat** (Wix, Squarespace) | Tot al proveïdor | Cap manteniment | Dependència: és difícil marxar-ne |

WordPress és, amb diferència, el més estès. Això té dues cares: molta documentació, extensions i professionals, i també molts atacs automàtics.

### Quan no cal un gestor

Una pàgina que canvia un cop l'any no necessita base de dades, usuaris ni actualitzacions setmanals. Un generador estàtic, o tres fitxers HTML, són més barats i més segurs.

## 2.2 Llicències d'ús

| Llicència | Puc modificar-lo? | Si el distribueixo modificat | Si l'ofereixo com a servei | Exemples |
| --- | --- | --- | --- | --- |
| **GPL** | Sí | He de donar el codi | No hi estic obligat | WordPress, Drupal, Joomla, Moodle |
| **AGPL** | Sí | He de donar el codi | També | Nextcloud |
| **MIT**, BSD, Apache | Sí | Puc tancar-lo | — | Ghost |
| **Propietària** | No, o molt limitat | No | Segons contracte | Shopify, Adobe Experience Manager |

- **Lliure no vol dir gratuït.** Vol dir que es pot usar, estudiar, modificar i compartir. El cost és l'allotjament, el manteniment i les hores.
- **Doble producte.** Molts projectes tenen una edició comunitària i una de comercial. Cal mirar quina funció és a cada una **abans** de triar.
- **Extensions i temes** tenen la seva pròpia llicència, i de vegades una quota anual: si no es paga, s'acaben les actualitzacions.
- **El contingut** també té llicència: les fotos i les tipografies no són lliures perquè surtin en un cercador.

## 2.3 Requeriments de funcionament

| Requisit | WordPress | Drupal | DokuWiki |
| --- | --- | --- | --- |
| Llenguatge | PHP | PHP | PHP |
| Base de dades | MariaDB o MySQL | MariaDB, MySQL, PostgreSQL o SQLite | Cap |
| Adreces netes | Reescriptura del servidor web | Reescriptura | Opcional |
| Tasques programades | Sí | Sí | No |
| Correu sortint | Per recuperar contrasenyes | Sí | Opcional |

Les versions concretes s'han de consultar **el dia** de la instal·lació, a la pàgina de requisits del projecte. Hi ha tres nombres diferents:

| Nombre | Vol dir |
| --- | --- |
| **Mínim** | Arrenca. Sovint és una versió ja sense suport |
| **Recomanat** | El que prova el projecte |
| **Màxim compatible** | Una versió de PHP massa nova també pot fallar, sobretot per les extensions |

A més: memòria per procés, espai per a les imatges (que creix sempre), HTTPS i sortida a internet per rebre actualitzacions.

## 2.4 Instal·lació

### Maneres

| Manera | Quan |
| --- | --- |
| Paquet oficial, amb l'assistent web | Aprendre, un sol lloc |
| **Línia d'ordres** (WP-CLI, Drush) | Repetible i documentada |
| Contenidors | Molts entorns iguals |
| Instal·lador del proveïdor | Allotjament compartit |
| Paquet de la distribució | Poc freqüent: les versions van endarrerides |

### Procés

1. **Preparar**: nom DNS, certificat, base de dades i compte.
2. **Baixar del lloc oficial** i comprovar-ne el resum o la signatura.
3. **Desplegar** els fitxers amb els permisos correctes.
4. **Configurar** la connexió i les claus.
5. **Executar** l'instal·lador i crear el primer compte.
6. **Eliminar** l'instal·lador si el gestor no ho fa sol.
7. **Tancar** permisos i comprovar.

Un instal·lador accessible és una porta oberta: el primer que hi arriba decideix la contrasenya d'administració. Entre el pas 3 i el 6, el lloc ha d'estar limitat a la xarxa pròpia.

### Mai de fonts no oficials

Els temes i extensions de pagament que es troben «gratis» acostumen a portar codi afegit: enllaços amagats, comptes d'administració o portes del darrere.

## 2.5 Creació de la base de dades

Una base i un compte **propis**. Els gestors amb extensions necessiten crear i modificar taules, i per això el compte porta més permisos que el d'una aplicació a mida:

```sql
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX ON web.* TO 'web'@'localhost';
```

| Paràmetre | Recomanació |
| --- | --- |
| Codificació | `utf8mb4` |
| Prefix de les taules | Permet dos llocs en una sola base. No és una mesura de seguretat seriosa |
| Contrasenya | Generada, llarga i només en aquest lloc |

Els gestors sense base de dades desen fitxers de text: es copien amb qualsevol eina i es poden versionar, però cerquen pitjor quan n'hi ha molts milers.

## 2.6 Estructura

Tots els gestors separen el que es pot substituir del que és únic:

| Part | Es pot tornar a baixar? | WordPress | Drupal |
| --- | --- | --- | --- |
| **Nucli** | Sí | `wp-admin/`, `wp-includes/` | `core/` |
| **Extensions** | Les de tercers, sí; les pròpies, no | `wp-content/plugins/` | `modules/` |
| **Temes** | Igual | `wp-content/themes/` | `themes/` |
| **Fitxers pujats** | **No** | `wp-content/uploads/` | `sites/default/files/` |
| **Configuració** | **No** | `wp-config.php` | `sites/default/settings.php` |
| **Contingut** | **No** | Base de dades | Base de dades |

El que respon «no» és el que ha d'anar a la còpia.

### Les taules de WordPress

| Taula | Contingut |
| --- | --- |
| `wp_posts` | Entrades, pàgines, menús, revisions i fitxers pujats |
| `wp_postmeta` | Dades extra de cada un |
| `wp_users`, `wp_usermeta` | Comptes i rols |
| `wp_terms`, `wp_term_taxonomy`, `wp_term_relationships` | Categories i etiquetes |
| `wp_options` | Configuració del lloc i de les extensions |
| `wp_comments` | Comentaris |

## 2.7 Creació de continguts

| Concepte | Descripció |
| --- | --- |
| **Entrada** | Contingut amb data; surt a l'arxiu i al canal |
| **Pàgina** | Contingut fix i jeràrquic |
| **Tipus propi** | Un altre contingut amb camps: *llibre*, *esdeveniment* |
| **Taxonomia** | Classificació: **categories** (jeràrquiques) i **etiquetes** (lliures) |
| **Mitjans** | Imatges i documents |
| **Revisió** | Cada versió desada, que es pot recuperar |
| **Estat** | Esborrany, pendent de revisió, programat, publicat, privat |

### Un circuit editorial

```text
 esborrany ─► pendent de revisió ─► programat ─► publicat ─► arxivat
 (qui redacta)   (qui edita)                      (es revisa cada any)
```

### Escriure per a la web

- El més important, a la primera frase.
- Títols jeràrquics (`h1`, `h2`, `h3`), no text en negreta.
- Enllaços amb un text que digui on porten, no «clica aquí».
- Imatges amb **text alternatiu**, i de la mida que es mostraran. Una foto de 6 MB és la causa més freqüent d'una web lenta.
- Adreces curtes i estables. Si una canvia, una redirecció 301.

## 2.8 Personalització de la interfície

| Nivell | Què es canvia | On queda |
| --- | --- | --- |
| Opcions del tema | Logotip, colors, menús | Base de dades |
| **Editor del lloc** | Capçalera, peu, plantilles, amb blocs | Base de dades |
| CSS addicional | Detalls | Base de dades |
| **Tema fill** | Qualsevol cosa de l'aparença | Fitxers |

Els **temes de blocs** defineixen l'aspecte en un fitxer (`theme.json`) i plantilles HTML. Els **temes clàssics** ho fan amb plantilles PHP. Molts llocs existents encara són clàssics.

### Triar un tema

| Criteri | Senyal dolent |
| --- | --- |
| Manteniment | Fa més d'un any que no s'actualitza |
| Pes | Carrega vint fitxers per mostrar un text |
| Accessibilitat | El menú no funciona amb el teclat |
| Dependències | Obliga a instal·lar un constructor propi: canviar de tema farà malbé el contingut |

## 2.9 Mecanismes de seguretat integrats

| Mecanisme | Protegeix de |
| --- | --- |
| Rols i capacitats | Que tothom ho pugui fer tot |
| Resums de contrasenya | Que una filtració doni les contrasenyes |
| *Nonces* als formularis | CSRF |
| Claus que signen les galetes | Falsificar sessions |
| Actualitzacions automàtiques | Vulnerabilitats conegudes |
| Diagnòstic integrat | Configuracions dolentes |
| Comprovació de la integritat del nucli | Fitxers alterats |

### El que cal afegir-hi

1. **Segon factor** per a qui administra.
2. Límit d'intents d'inici de sessió.
3. Desactivar l'edició de codi des del navegador.
4. Desactivar el que no es fa servir: registre obert, comentaris, API antigues.
5. Permisos de fitxers: el servidor web escriu només on es pugen mitjans.

### Actualitzar: qui guanya la cursa?

Quan es publica un pedaç, també es publica on era la fallada. Els atacs automàtics arriben en hores. Hi ha dues estratègies raonables, i no fer-ne cap no ho és:

| Estratègia | Avantatge | Inconvenient |
| --- | --- | --- |
| Actualitzacions automàtiques | Ràpides | El servidor web ha de poder modificar el codi; una actualització dolenta s'instal·la sola |
| Codi de només lectura i desplegament controlat | Un atacant no pot modificar l'aplicació | Exigeix algú pendent cada dia |

## 2.10 Verificació del funcionament i rendiment

### Funcionament

| Prova | Eina |
| --- | --- |
| Pàgines, enllaços, cerca i formularis | Navegador, comprovador d'enllaços |
| Correu sortint | Recuperar una contrasenya |
| Diversos navegadors i mides | Inspector |
| Accessibilitat | Teclat, lector de pantalla, Lighthouse |
| El que ha de ser inaccessible | `curl` |

### Rendiment

| Mesura | Què diu | Bon valor |
| --- | --- | --- |
| **TTFB** | Temps fins al primer byte: feina del servidor | < 0,8 s |
| **LCP** | Quan es veu el contingut principal | ≤ 2,5 s |
| **INP** | Quant triga a respondre a una acció | ≤ 200 ms |
| **CLS** | Si el contingut salta mentre es carrega | ≤ 0,1 |

LCP, INP i CLS són els *Core Web Vitals*. Es mesuren al percentil 75 de les visites.

### Memòria cau

| Nivell | Què desa |
| --- | --- |
| OPcache | Codi compilat |
| Objectes (Redis, APCu) | Resultats de consultes |
| **Pàgina** | L'HTML sencer |
| Navegador i CDN | Fitxers estàtics |

La cau de pàgina és la que més es nota, i la que dona més ensurts: una pàgina **personal** no s'hi pot desar mai, o un usuari veurà les dades d'un altre.

## 2.11 Publicació

1. Contingut d'exemple eliminat; títol, idioma i icona correctes.
2. Domini i HTTPS, amb redirecció des d'HTTP i una sola versió del nom (amb `www` o sense).
3. Indexació activada. Durant les proves era al revés: és l'oblit més típic.
4. Mapa del lloc (`sitemap.xml`) i `robots.txt`. Aquest últim **no** amaga res: al contrari, ho llista.
5. Còpies programades i una restauració feta.
6. Vigilància: que avisi si cau.
7. Requisits legals.

| Obligació | Quan |
| --- | --- |
| **Avís legal** (LSSI) | Activitat econòmica |
| **Política de privacitat** (RGPD) | Es recull qualsevol dada personal, també en un formulari de contacte |
| **Consentiment de galetes** | Galetes que no siguin estrictament necessàries. S'han de poder rebutjar tan fàcilment com acceptar |
| **Accessibilitat** | Sector públic (RD 1112/2018) i molts serveis a consumidors, com el comerç electrònic (Llei 11/2023) |

## Complements

### Una matriu de decisió

Es pondera cada criteri abans de mirar els productes, no després:

| Criteri | Pes | Producte A | Producte B |
| --- | --- | --- | --- |
| Cobreix les funcions sense programar | 30 % | 8 | 6 |
| Seguretat i ritme de pedaços | 25 % | 7 | 9 |
| Facilitat per a qui publica | 20 % | 9 | 5 |
| Cost en tres anys | 15 % | 7 | 7 |
| Sortida: exportar el contingut | 10 % | 6 | 8 |
| **Total** | 100 % | **7,60** | **6,90** |

### Glossari

| Terme | Definició |
| --- | --- |
| **Nucli** | El programa base, sense extensions |
| **Bloc** | Unitat de contingut a l'editor: paràgraf, imatge, columna |
| **Permalink** | Adreça permanent d'un contingut |
| **Slug** | La part de l'adreça que identifica un contingut: `qui-som` |
| **Multilloc** | Una instal·lació amb diversos webs |

## Aprofundiment

Les dades d'aquest apartat són d'un **WordPress 7.2** acabat d'instal·lar en un servidor de proves.

### Què hi ha en un gestor buit?

| Element | Quantitat |
| --- | --- |
| Fitxers | Uns 3 700, dels quals 1 490 són PHP |
| Taules | 12 |
| Files a `wp_options` | 128 |
| Usuaris | 1 |
| Entrades i pàgines d'exemple | 3 |

Són milers de fitxers de codi que no hem escrit i que cal **mantenir al dia**, encara que només es publiqui una pàgina.

### Cada vegada que es desa

Es crea una pàgina i es modifica quatre vegades:

| `post_type` | Files |
| --- | --- |
| `page` o `post` | 1 |
| `revision` | **4** |

Les revisions són útils per tornar enrere i fan créixer la base sense que ningú ho noti. Es limiten amb una línia a la configuració:

```php
define( 'WP_POST_REVISIONS', 10 );
```

### Què ensenya sense que li ho preguntin

| Es demana, sense cap sessió | Respon |
| --- | --- |
| `/?rest_route=/wp/v2/users` | `{"id":1,"name":"gestio","slug":"gestio"}` |
| Entrar amb `gestio` i una clau dolenta | *The password you entered for the username **gestio** is incorrect* |
| Entrar amb `ningu` | *The username **ningu** is not registered on this site* |
| L'HTML de la portada | `<meta name="generator" content="WordPress 7.2" />` |
| `/readme.html` | 200 |

Els dos missatges d'entrada són **diferents**: provant noms se sap quins existeixen. Conèixer l'usuari no és entrar, però estalvia mitja feina. Per això calen contrasenyes llargues, segon factor i límit d'intents, i no confiar que ningú no sàpiga el nom.

### La còpia que publica la contrasenya

Algú, abans de tocar la configuració, en fa una còpia: `wp-config.php.bak`.

| Es demana | Què es veu |
| --- | --- |
| `/wp-config.php` | Res: PHP l'executa i no escriu cap text |
| `/wp-config.php.bak` | **Tot el fitxer**, amb `DB_PASSWORD` |

L'extensió ja no és `.php`, i el servidor l'envia com a text. El mateix passa amb `.old`, `.save`, `~`, `.zip` i `.sql`. Tres defenses: no fer còpies **dins** del directori públic, denegar aquestes extensions, i guardar la configuració fora.

### Quant guanya la cau de pàgina

| | Peticions per segon | Primer byte |
| --- | --- | --- |
| Portada feta per WordPress | 47 | 52 ms |
| La mateixa portada, desada com a fitxer | **13 956** | 0,4 ms |

Unes 300 vegades més. És el motiu pel qual un web petit pot aguantar que el citin a la televisió, i una botiga, on cada persona veu la seva cistella, no pot fer el mateix a totes les pàgines.

### El pes de les imatges

Una imatge amb molts matisos, com una foto:

| Versió | Pes |
| --- | --- |
| 4 000 px, JPEG, tal com surt de la càmera | 2 051 KB |
| 1 600 px, JPEG | 193 KB |
| 1 600 px, WebP | 102 KB |
| 800 px, WebP (mòbil) | **46 KB** |

Amb deu fotos, la pàgina passa de 20 MB a mig. En un mòbil amb 10 Mbit/s: de 16 segons a menys de mig.

### Tres tipus, tres superfícies d'atac

| Pregunta | WordPress | DokuWiki | Generador estàtic |
| --- | --- | --- | --- |
| Hi ha base de dades? | Sí | No | No |
| Hi ha codi al servidor? | Sí | Sí | **No** |
| Hi ha pàgina d'entrada? | Sí | Sí | No |
| Què pot fallar? | Nucli, extensions, tema, claus, base | Nucli, extensions, claus | El servidor web i el repositori |
| Qui hi pot publicar? | Qualsevol, amb un editor visual | Qualsevol, amb una sintaxi senzilla | Qui sàpiga fer servir Git |

Més funcions volen dir més coses per vigilar. La pregunta no és quin és el més segur, sinó quin és el **més senzill que fa el que cal**.

### El cost de debò

Web corporatiu durant tres anys:

| Concepte | Càlcul | Total |
| --- | --- | --- |
| Allotjament | 15 € × 36 | 540 € |
| Domini | 12 € × 3 | 36 € |
| Dues extensions de pagament | 2 × 60 € × 3 | 360 € |
| Disseny inicial | 20 h × 35 € | 700 € |
| **Manteniment** | 2 h al mes × 36 × 35 € | **2 520 €** |
| | | **4 156 €** |

El programa costa zero i el 60 % de la despesa és **manteniment**. Un pressupost que no l'inclou és un web abandonat d'aquí a un any.

### Checklist abans de publicar

- [ ] Cap `readme.html`, còpia ni instal·lador accessible.
- [ ] `DISALLOW_FILE_EDIT` activat i depuració desactivada.
- [ ] Segon factor per a administració.
- [ ] El servidor només pot escriure a `uploads/`, i allà no s'executa PHP.
- [ ] Temes i extensions que no es fan servir, eliminats.
- [ ] Còpia programada, i **restaurada** una vegada.
- [ ] Correu de recuperació provat.
- [ ] Indexació activada.
- [ ] Avís legal, privacitat i galetes.

## Exercicis resolts

??? example "1. Triar el tipus"
    a) Documentació tècnica d'un departament, escrita per vuit tècnics que fan servir Git. b) Una botiga amb 300 productes. c) El reglament d'un club, que canvia un cop l'any. d) Apunts, tasques i notes d'una escola.

    a) **Generador estàtic** o wiki. b) **Botiga** (PrestaShop, WooCommerce). c) Una **pàgina estàtica**: un gestor seria manteniment per res. d) **LMS** (Moodle): un generalista no té lliuraments ni qualificacions.

??? example "2. El fitxer oblidat"
    Al registre veus `GET /wp-config.php.bak … 200 3214`. Què fas i en quin ordre?

    1. **Eliminar** el fitxer. 2. Canviar la contrasenya de la base i les claus de les galetes: s'ha de suposar que les tenen. 3. Buscar al registre qui l'ha demanat, des de quan, i què més ha fet aquella adreça. 4. Comprovar que la base **no** és accessible des de fora. 5. Revisar usuaris administradors i fitxers modificats. 6. Regla que denegui aquestes extensions. Si hi ha indicis que han arribat a dades personals, s'avalua com a bretxa.

??? example "3. La portada és lenta"
    LCP de 6 s. TTFB de 0,2 s. L'inspector mostra 9 MB en cinc imatges. Instal·les una extensió de cau?

    No és el problema: el servidor respon en 0,2 s. Cal **reduir les imatges**: mida que es mostra, WebP, i carregar més tard les que no es veuen d'entrada (la principal, no). La cau ajudaria si el TTFB fos de 2 segons.

??? example "4. Llicències"
    Una empresa modifica una extensió GPL de WordPress. a) La fa servir al seu web. b) La ven a un client. c) Vol prohibir al client que la comparteixi.

    a) Pot, sense publicar res. b) Pot **vendre-la**: ha de donar-li també el codi i la llicència GPL. c) **No pot**: la GPL dona al client el dret de redistribuir-la. El que pot vendre és el suport i les actualitzacions.

## Preguntes de repàs

??? question "Un ajuntament vol publicar notícies, tràmits en tres idiomes i dades obertes, amb circuits d'aprovació. Quin tipus de gestor miraries?"
    Un de generalista amb bona gestió de tipus de contingut, idiomes i permisos, com Drupal o TYPO3. WordPress també podria, amb més extensions.

??? question "Què passa si hi ha una vulnerabilitat a un tema desactivat?"
    Que pot ser explotable: els fitxers són al servidor. El que no es fa servir s'elimina.

??? question "`robots.txt` diu `Disallow: /privat/`. Està protegit?"
    No. És una petició educada als cercadors, i de passada diu a tothom que `/privat/` existeix.

??? question "Per què una versió nova de PHP pot espatllar un web que funcionava?"
    Perquè una extensió fa servir funcions retirades. Per això es prova abans en un altre entorn.

## Criteris d'avaluació

| Criteri | Apartat |
| --- | --- |
| 2a Valora l'ús i utilitat dels gestors de continguts. | Introducció, 2.1 |
| 2b Classifica segons la funcionalitat principal del lloc web que permeten gestionar. | 2.1 |
| 2c Instal·la diferents tipus de gestors de continguts. | 2.3, 2.4, 2.5 |
| 2d Diferencia les seves característiques (ús, llicència, entre d'altres). | 2.2, 2.3, Complements |
| 2e Personalitza i configura gestors de continguts. | 2.7, 2.8 |
| 2f Activa i configura els mecanismes de seguretat proporcionats pels mateixos gestors de continguts. | 2.9 |
| 2g Realitza proves de funcionament. | 2.10 |
| 2h Publica els gestors de continguts. | 2.11 |
