# 3. Administració de gestors de continguts

!!! abstract "Resultat d'aprenentatge"
    **RA3.** Administra gestors de continguts adaptant-los als requeriments i garantint la integritat de la informació.

    A la pràctica: [Guia del laboratori · A3](../a3-administrar.md).

Instal·lar un gestor és feina d'una tarda. Administrar-lo dura anys: hi entra i en surt gent, s'hi afegeixen funcions, surten versions noves i, algun dia, alguna cosa falla.

## 3.1 Usuaris i grups

| Concepte | Descripció |
| --- | --- |
| **Usuari** | Una persona, o un altre programa, amb un identificador propi |
| **Grup** | Conjunt d'usuaris: *Comunicació*, *Vendes* |
| **Rol** | Conjunt de permisos: *editor*, *autor* |

Molts gestors, com WordPress, no tenen grups: assignen un rol a cada usuari. D'altres, com Joomla o Moodle, combinen grups, rols i contextos.

### Cicle de vida d'un compte

| Moment | Què cal fer |
| --- | --- |
| **Alta** | Compte nominal, rol mínim, contrasenya que tria la persona, segon factor si administra |
| **Canvi de feina** | Treure els permisos vells, no només afegir-ne de nous |
| **Baixa** | El mateix dia: bloquejar, tancar sessions, revocar claus, **reassignar** el contingut |
| **Revisió** | Cada trimestre: qui hi ha, què pot fer, quan ha entrat per última vegada |

Un compte **compartit** («comunicacio», amb la contrasenya en un paper) no permet saber qui ha fet què, ni treure l'accés a una sola persona.

### D'on venen els usuaris

| Origen | Quan |
| --- | --- |
| Locals del gestor | Pocs usuaris |
| Directori (LDAP, Active Directory) | Empreses: una sola alta i una sola baixa |
| Inici de sessió únic (SAML, OpenID Connect) | Moltes aplicacions, segon factor centralitzat |
| Registre obert | Comunitats i botigues. Cal verificar el correu i limitar abusos |

## 3.2 Perfils

Un **perfil** respon a una funció de la feina. Els de WordPress:

| Rol | Pot |
| --- | --- |
| **Subscriptor** | Tenir compte i llegir |
| **Col·laborador** | Escriure els seus esborranys. No publica ni puja fitxers |
| **Autor** | Escriure i publicar els seus, i pujar fitxers |
| **Editor** | Tot el contingut, de tothom |
| **Administrador** | Tot, també extensions, temes i usuaris |

Un rol no és res més que una llista de **capacitats**: `publish_posts`, `edit_others_posts`, `install_plugins`… El programa no pregunta «ets editor?», sinó «tens `edit_others_posts`?». Per això es poden crear rols propis.

### Triar el rol

1. Escriure què **necessita fer** la persona.
2. Triar el rol més petit que ho inclogui.
3. Si no n'hi ha cap, crear-ne un; no donar-ne un de més gran.
4. **Provar el que no ha de poder fer.**

L'error habitual és donar *Administrador* «perquè no es queixi». Cada administrador és una contrasenya que pot obrir tot el lloc.

## 3.3 Control d'accés

```text
 qui ets?            què pots fer?             ho has fet?
 autenticació  ───►  autorització  ───►  registre d'activitat
```

### Autenticació

| Mesura | Per què |
| --- | --- |
| Contrasenyes llargues, úniques i comparades amb filtracions conegudes | La reutilització és l'atac més barat |
| **Segon factor**: aplicació de codis, clau física o clau d'accés (*passkey*) | Una contrasenya robada no n'hi ha prou |
| Límit d'intents | Força bruta |
| Missatge d'error únic | No confirmar quins usuaris existeixen |
| Accés d'administració limitat per xarxa | Redueix qui ho pot provar |

### Autorització

- **Per funció**: qui pot instal·lar extensions.
- **Per contingut**: l'autor modifica els seus textos, no els dels altres.
- **Per secció** o idioma: en gestors grans.
- **Per visibilitat**: públic, amb contrasenya, privat.

Un contingut «amagat» amb una adreça difícil no està protegit: l'adreça surt en un historial, un correu o un registre.

### Accés de programes

Un programa no ha de fer servir la contrasenya d'una persona. Les **contrasenyes d'aplicació** i les claus d'API es creen una per ús i es revoquen soles, sense afectar res més.

### Registre d'activitat

Qui ha entrat, des d'on, què ha publicat, quina extensió ha instal·lat. Ha de quedar **fora** del gestor, o qui el controli l'esborrarà.

## 3.4 Integració de mòduls

Un **mòdul**, extensió o *plugin* afegeix funcions al nucli. És el que fa útils els gestors, i també la principal font de vulnerabilitats: el codi s'executa amb els mateixos permisos que el nucli.

### Abans d'instal·lar

| Pregunta | Bon senyal | Mal senyal |
| --- | --- | --- |
| Ho necessito? | El nucli no ho fa | «Per si de cas» |
| Qui el manté? | Equip conegut, historial | Una persona, sense resposta |
| Última actualització | Fa poc | Fa més d'un any |
| Compatible amb la meva versió? | Provat | Sense dada |
| Vulnerabilitats passades | Corregides en dies | Mesos, o mai |
| Què passa si el trec? | El contingut queda net | Queda ple de codis que ningú no interpreta |
| Envia dades a fora? | No, o ho documenta | No ho diu |

### La cadena de subministrament

Un mòdul bo avui pot ser dolent demà: el compren, o roben el compte de qui el manté, i l'actualització següent porta codi maliciós. Defenses: **pocs** mòduls, còpies prèvies, mirar què canvia i vigilar els fitxers.

### Cicle

```text
 triar ─► provar en un altre entorn ─► instal·lar ─► configurar ─► actualitzar ─► retirar
```

| Estat | El codi s'executa? | Els fitxers hi són? | Les dades? |
| --- | --- | --- | --- |
| Actiu | Sí | Sí | Sí |
| Desactivat | No, si no es demana directament | Sí | Sí |
| Desinstal·lat | No | No | Depèn del mòdul |

### Conflictes

Quan el lloc es trenca després d'instal·lar alguna cosa: es desactiven **tots** els mòduls, es comprova, i s'activen d'un en un. Si no es pot entrar a l'administració, es fa des de la línia d'ordres o canviant el nom del directori.

## 3.5 Gestió de temes

- Un sol tema actiu, i un altre de reserva del mateix projecte per poder diagnosticar.
- Els altres s'eliminen.
- Els canvis propis van en un **tema fill**, mai al tema original.
- Canviar de tema pot fer perdre menús, ginys i tot el que el tema desava a la seva manera. Es prova en una còpia.

| Tipus de tema | Plantilles | Es personalitza amb |
| --- | --- | --- |
| **Clàssic** | Fitxers PHP | Personalitzador, ginys |
| **De blocs** | Fitxers HTML amb blocs, i `theme.json` | Editor del lloc |

## 3.6 Plantilles

Una **plantilla** diu quines parts té una pàgina i en quin ordre. El gestor la tria seguint una **jerarquia**, de la més concreta a la més general:

```text
 categoria «xarxes»:   category-xarxes ─► category ─► archive ─► index
 una entrada:          single-post ─► single ─► singular ─► index
 una pàgina:           plantilla triada ─► page-qui-som ─► page ─► singular ─► index
```

| Peça | Què és |
| --- | --- |
| **Part de plantilla** | Tros compartit: capçalera, peu. Es canvia un cop |
| **Patró** | Conjunt de blocs a punt per inserir. Si és **sincronitzat**, canviar-lo el canvia a tot arreu |
| **Plantilla personalitzada** | La tria qui edita per a una pàgina concreta |

Les plantilles estalvien feina i, sobretot, donen coherència: ningú no s'inventa un botó nou.

## 3.7 Còpies de seguretat

### Què s'hi posa

| Element | Freqüència | Per què |
| --- | --- | --- |
| **Base de dades** | Diària, o més | Hi ha el contingut |
| **Fitxers pujats** | Diària, incremental | No es poden recuperar de cap altre lloc |
| **Configuració** | Quan canvia | Connexió i claus |
| Temes i extensions propis | Al repositori | Són codi |
| Nucli | Només la **versió** | Es torna a baixar |

### Dues xifres

| | Pregunta | Exemple |
| --- | --- | --- |
| **RPO** | Quanta feina puc perdre? | Còpia cada nit: fins a 24 h |
| **RTO** | Quant puc estar aturat? | 2 h |

Una botiga i un blog no poden tenir la mateixa resposta.

### Regles

1. **3-2-1**: tres còpies, dos suports, una fora.
2. **Automàtica**, i que avisi si falla.
3. **Coherent**: base i fitxers del mateix moment.
4. **Protegida**: hi ha contrasenyes i dades personals. Xifrada, i fora de l'abast del servidor web. Una còpia dins del directori públic es pot baixar.
5. **Provada**: es restaura en un altre lloc cada trimestre, i es mesura.

Una extensió que fa còpies **al mateix servidor** no protegeix de perdre el servidor.

### Restaurar

Tornar els fitxers, tornar la base, ajustar la connexió i, si canvia el nom, **substituir l'adreça** a la base amb una eina que entengui les dades serialitzades. Després: comptar continguts, provar enllaços i entrar.

## 3.8 Sindicació de continguts

La **sindicació** permet que altres programes llegeixin les novetats sense visitar la pàgina.

| Format | Base |
| --- | --- |
| **RSS 2.0** | XML |
| **Atom** | XML, norma RFC 4287 |
| **JSON Feed** | JSON |

| Ús | Exemple |
| --- | --- |
| **Oferir** | `/feed/`, i un canal per categoria |
| **Consumir** | Mostrar els avisos d'un altre lloc |
| Automatitzar | Enviar un butlletí o un missatge quan es publica |
| Pòdcasts | RSS amb un adjunt d'àudio |

Decisions: text sencer o resum, quants elements, i què no ha de sortir-hi. Un contingut extern és una **dada no fiable**: es mostra com a text, amb un límit de temps i una memòria cau, perquè si l'altre lloc cau no caigui el nostre.

## 3.9 Importació i exportació de la informació

| Format | Porta | No porta | Per a |
| --- | --- | --- | --- |
| **Propi del gestor** (WXR a WordPress) | Continguts, categories, comentaris | Configuració, extensions, sovint els fitxers | Moure contingut entre llocs |
| **CSV** | Files | Relacions, format | Llistats, usuaris, productes |
| **JSON per API** | El que es demani | — | Altres programes |
| **SQL** | Tota la base | Fitxers | Còpies i migracions completes |
| **HTML estàtic** | El que es veu | Formularis, cerca | Arxivar un web que ja no canviarà |

### Procés d'importació

1. Mirar què hi ha i netejar-ho: duplicats, formats, codificació.
2. Fer la correspondència de camps.
3. Provar amb **deu** elements en un altre entorn.
4. Còpia.
5. Importar-ho tot.
6. **Comptar** i mirar-ne uns quants a l'atzar.
7. Redireccions 301 de les adreces antigues.

L'exportació completa i periòdica també és una garantia: demostra que, si cal, es pot canviar de producte.

## Complements

### Actualitzacions

| Tipus | Exemple | Risc | Ritme |
| --- | --- | --- | --- |
| **Pedaç** | 7.2.0 → 7.2.1 | Baix | El mateix dia |
| **Versió nova** | 7.1 → 7.2 | Mitjà | En setmanes, provada |
| **Canvi gran** | Un gestor que trenca compatibilitat | Alt | Projecte planificat |

```text
 llegir notes ─► còpia ─► provar en un altre entorn ─► manteniment ─► actualitzar ─► comprovar ─► registrar
                    ▲                                                                  │
                    └──────────────── si falla: tornar enrere ─────────────────────────┘
```

**Tornar enrere** no sempre és posar els fitxers vells: si l'actualització ha canviat les taules, cal restaurar també la base. Per això es decideix **abans** quin és el moment límit per fer-ho.

### Informes d'accés

| Font | Avantatge | Límit |
| --- | --- | --- |
| **Registre del servidor** (GoAccess) | Ja hi és, sense galetes, inclou errors i robots | Costa separar persones de robots |
| **Analítica pròpia** (Matomo) | Dades a casa, més detall | Una altra aplicació |
| **Analítica de tercers** | Molt detall | Transferència de dades, consentiment |

Indicadors útils: pàgines més vistes, cerques sense resultat, errors 404 i d'on venen, dispositiu, hores. Una xifra sola no diu res: «500 visites» és molt o poc segons el mes passat.

L'adreça IP és una **dada personal**. S'anonimitza o es conserva poc temps, amb una finalitat escrita.

### Incidents: què cal fer si han entrat

1. Aïllar el lloc sense esborrar res: els fitxers i registres són proves.
2. Canviar totes les contrasenyes i claus, i tancar sessions.
3. Trobar **per on** han entrat.
4. Reconstruir des d'una còpia **anterior** a l'atac, amb tot actualitzat.
5. Si hi ha dades personals afectades, valorar la notificació a l'autoritat de protecció de dades: el termini és de 72 hores.

Esborrar el fitxer dolent i continuar no serveix: gairebé sempre n'hi ha un altre.

## Aprofundiment

Tot el que surt aquí s'ha provat amb **WordPress 7.2**.

### Els rols, comprovats

| Rol | Capacitats | Editar un text d'altri | Publicar-ne un de propi |
| --- | --- | --- | --- |
| Subscriptor | 2 | — | — |
| Col·laborador | 5 | **403** | **403** |
| Autor | 10 | **403** | 201, creat |
| Editor | 34 | 200, canviat | 201, creat |
| Administrador | 61 | Sí | Sí |

De l'editor a l'administrador hi ha 27 capacitats més, i són les que permeten **executar codi**: `install_plugins`, `edit_themes`. Un compte d'administració robat dona el servidor. Un d'edició tampoc és innocent: té `unfiltered_html`, i pot posar JavaScript en una pàgina i esperar que hi entri l'administradora.

### Quan una extensió tomba el lloc

S'activa una extensió que crida una funció inexistent:

| Es demana | Resposta |
| --- | --- |
| La portada | 500, *There has been a critical error on this website* |
| La pàgina d'entrada | **500**: tampoc s'hi pot entrar |

No es pot desactivar des del navegador, perquè no hi ha navegador que valgui. Des del servidor:

```bash
$ wp plugin deactivate trencada --skip-plugins
Success: Deactivated 1 of 1 plugins.
```

`--skip-plugins` és la clau: sense, WP-CLI carregaria també l'extensió trencada. Si no hi ha WP-CLI, es canvia el nom de la carpeta. WordPress també envia un enllaç de **recuperació** al correu de l'administrador… si el correu funciona.

### Eliminar no vol dir netejar

Una extensió crea una taula i una opció. Es desactiva i **s'elimina**:

```bash
$ wp plugin delete deixalla
Deleted 'deixalla' plugin.
$ wp option get deixalla_conf
clau
$ wp db query "SHOW TABLES LIKE '%deixalla%'"
wp_deixalla
```

La configuració i la taula hi continuen, amb les dades personals que poguessin tenir. Abans de provar una extensió es fa en un altre entorn; després d'eliminar-la, es mira què ha deixat.

### Canviar de domini: l'error clàssic

WordPress desa algunes opcions **serialitzades**, amb la llargada de cada text al davant:

```text
s:34:"http://www.example.com:8081/horari"      34 caràcters
```

Es canvia l'adreça de dues maneres:

| | Com queda | WordPress hi llegeix |
| --- | --- | --- |
| `UPDATE … REPLACE()` amb SQL | `s:34:"https://www.example.org/horari"` | `false`: **dada perduda** |
| `wp search-replace` | `s:30:"https://www.example.org/horari"` | L'opció, correcta |

La nova adreça té 30 caràcters i l'SQL ha deixat escrit 34. No surt cap error: simplement, el menú, el giny o la configuració **desapareixen**. Primer sempre `--dry-run`, que diu quants canvis farà i a quines taules.

### Què surt d'una exportació

Un lloc de prova exportat a WXR: 16 KB, cinc elements (entrades, pàgines i el menú). No hi havia ni opcions, ni usuaris amb contrasenya, ni extensions, ni cap imatge, només les seves adreces. És un **trasllat de textos**, no una còpia.

### Llegir el registre d'accés

```text
203.0.113.9 - - [08/Mar/2027:03:12:01 +0100] "GET /?author=1 HTTP/1.1" 200 8120 "-" "curl/8.5"
203.0.113.9 - - [08/Mar/2027:03:12:02 +0100] "POST /wp-login.php HTTP/1.1" 200 4310 "-" "curl/8.5"
203.0.113.9 - - [08/Mar/2027:03:12:03 +0100] "POST /wp-login.php HTTP/1.1" 200 4310 "-" "curl/8.5"
203.0.113.9 - - [08/Mar/2027:03:19:44 +0100] "POST /wp-login.php HTTP/1.1" 302 0 "-" "curl/8.5"
203.0.113.9 - - [08/Mar/2027:03:19:51 +0100] "POST /wp-admin/update.php?action=upload-plugin HTTP/1.1" 200 5120 "-" "curl/8.5"
203.0.113.9 - - [08/Mar/2027:03:20:02 +0100] "GET /wp-content/plugins/ajuda/x.php HTTP/1.1" 200 12 "-" "curl/8.5"
```

| Línia | Què explica |
| --- | --- |
| 1 | Busca el nom de l'administrador |
| 2–3 | Prova contrasenyes. Un **200** al login vol dir que ha fallat: torna a mostrar el formulari |
| 4 | **302**: ha entrat |
| 5 | Puja una extensió pròpia |
| 6 | Ja executa codi al servidor |

Vuit minuts. Tres mesures haurien trencat la cadena en punts diferents: el límit d'intents (2), el segon factor (4) i el codi de només lectura (5).

```bash title="Ordres que ajuden"
awk '$9 == 404 {print $7}' access.log | sort | uniq -c | sort -rn | head     # enllaços trencats
grep 'POST /wp-login.php' access.log | awk '{print $1}' | sort | uniq -c | sort -rn | head
```

### Un pla de còpies amb números

Botiga amb 400 MB de base i 20 GB d'imatges, que creixen 1 GB al mes. Es pot perdre una hora de comandes i estar aturada quatre hores.

| Element | Freqüència | Es conserva |
| --- | --- | --- |
| Base | **Cada hora** (RPO d'1 h) | 24 d'horàries i 30 de diàries |
| Imatges | Diària, incremental | 30 dies |
| Tot, fora | Diària | 12 mensuals |

Espai de la base, comprimida a uns 80 MB: 54 × 80 = 4,3 GB. Restauració: 20 GB a 50 MB/s són **7 minuts** de còpia, i la resta és feina humana: muntar el servidor, importar, comprovar. Per això el RTO es **mesura** fent un simulacre, no dividint.

### Actualitzar sense patir

```bash
$ wp core version && wp plugin list --update=available
$ copia.sh /srv/www/wordpress /srv/copies
$ wp maintenance-mode activate        # els visitants reben un 503
$ wp plugin update --all && wp core update && wp core update-db
$ wp maintenance-mode deactivate
```

En mode de manteniment el lloc respon **503**, que diu als cercadors «torna més tard». Amb un 200 i un text d'«estem de reformes», indexarien aquell text.

## Exercicis resolts

??? example "1. Triar rols"
    a) Una becària escriu notícies que revisa la responsable. b) La responsable publica i corregeix les de tothom. c) Un proveïdor ha d'actualitzar les extensions una vegada. d) Un programa publica l'agenda cada dia.

    a) **Col·laboradora**; si ha de pujar imatges, cal un rol propi amb `upload_files`. b) **Editora**. c) **Administrador** amb un compte nominal, segon factor i **data de baixa**. d) Un usuari propi amb rol **Autor** i una contrasenya d'aplicació.

??? example "2. Investigar una entrada"
    Trobes un administrador que ningú ha creat. Què mires i què fas?

    1. Còpia de fitxers, base i registres tal com estan, i lloc aïllat. 2. Data d'alta (`user_registered`) i què hi ha als registres en aquell moment. 3. Fitxers modificats després, sobretot PHP a `uploads/`. 4. Restaurar d'una còpia **anterior**, actualitzar i tancar el forat. 5. Canviar totes les claus. Eliminar només l'usuari no serveix: qui l'ha creat pot tornar a fer-ho.

??? example "3. RPO i RTO"
    La còpia es fa a les 2 h i triga 40 minuts. El servidor cau a les 13 h i es detecta a les 13.30. Restaurar porta tres hores. Què s'ha perdut i quant ha durat l'aturada?

    Dades: d'ençà de les **2 h**, 11 hores. Aturada: de les 13 h a les 16.30, **3,5 hores**. La detecció també compta. Per millorar l'aturada, primer es posa una alarma; per millorar la pèrdua, més freqüència.

??? example "4. El feed extern"
    La portada mostra les notícies d'un altre web. Un dia la portada triga 30 segons. Per què, i com s'evita?

    L'altre web no respon i cada visita espera. Cal un **límit de temps** curt (3 s), una **cau** d'una hora, mostrar l'última versió desada si falla, i demanar-lo en una **tasca programada** i no durant la visita. El text que arriba es mostra escapat: si l'altre lloc és atacat, no ha d'injectar res al nostre.

## Preguntes de repàs

??? question "Quina diferència hi ha entre un rol i una capacitat?"
    La capacitat és un permís concret. El rol és un conjunt de capacitats amb un nom.

??? question "La còpia es fa cada nit a les 3. A les 17 h s'espatlla el disc. Quina feina s'ha perdut?"
    La de les 14 hores des de la còpia. El RPO és de 24 hores en el pitjor cas.

??? question "Una extensió porta dos anys sense actualitzar-se i funciona perfectament. La deixes?"
    No sense pensar-hi: ningú no corregirà la pròxima vulnerabilitat. Es busca una alternativa abans que calgui córrer.

??? question "Has exportat el WXR cada setmana durant un any i se t'ha cremat el servidor. Què has perdut?"
    Usuaris, configuració, extensions, tema i, molt probablement, totes les imatges.

??? question "Quina plantilla es fa servir per a una categoria si el tema només té `index`?"
    `index`: és l'últim esglaó de la jerarquia.

## Criteris d'avaluació

| Criteri | Apartat |
| --- | --- |
| 3a Adapta i configura els mòduls del gestor de continguts. | 3.4 |
| 3b Crea i gestiona usuaris amb diferents perfils. | 3.1, 3.2, 3.3 |
| 3c Integra mòduls atenent a requeriments de funcionalitat. | 3.4 |
| 3d Realitza còpies de seguretat dels continguts. | 3.7 |
| 3e Importa i exporta continguts en diferents formats. | 3.9 |
| 3f Gestiona plantilles. | 3.5, 3.6 |
| 3g Integra funcionalitats de sindicació. | 3.8 |
| 3h* Realitza actualitzacions, amb còpia prèvia i manera de tornar enrere. | Complements |
| 3i Obté informes d'accés. | Complements |
