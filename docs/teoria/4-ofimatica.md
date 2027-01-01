# 4. Implantació d'aplicacions d'ofimàtica web

!!! abstract "Resultat d'aprenentatge"
    **RA4.** Gestiona aplicacions d'ofimàtica web integrant funcionalitats i assegurant l'accés a la informació.

    A la pràctica: [Guia del laboratori · A4](../a4-nextcloud.md).

L'**ofimàtica web** porta al navegador els documents, el correu, l'agenda i la feina en equip. El canvi important no és on s'escriu, sinó que hi ha **un sol document** i tothom hi treballa.

| Avantatges | Inconvenients |
| --- | --- |
| Una sola versió, amb historial | Depèn de la xarxa |
| Edició simultània | Menys funcions que un programa d'escriptori |
| Accés des de qualsevol equip | Accés des de qualsevol equip… també des d'un de robat |
| Permisos per document | Compartir massa és molt fàcil |
| Còpies i actualitzacions en un sol lloc | Concentra tota la informació de l'empresa |

## 4.1 Tipus d'aplicacions

### Segons la funció

| Tipus | Per a | Exemples |
| --- | --- | --- |
| **Emmagatzematge i sincronització** | Fitxers en diversos equips | Nextcloud, Seafile, OneDrive, Google Drive, Dropbox |
| **Edició de documents** | Text, càlcul i presentacions | Collabora Online, ONLYOFFICE, Euro-Office, Microsoft 365, Google Docs |
| **Correu i agenda** (*groupware*) | Missatges, calendari, contactes | Zimbra, SOGo, Exchange, Gmail |
| **Comunicació** | Xat i videotrucada | Nextcloud Talk, Mattermost, Jitsi, Teams, Slack |
| **Projectes i tasques** | Taulers, terminis | OpenProject, Redmine, Trello |
| **Notes i coneixement** | Wikis, apunts | BookStack, Notion |
| **Formularis i enquestes** | Recollir dades | LimeSurvey, Google Forms |
| **Diagrames** | Esquemes | draw.io |

Les **suites** en combinen diverses amb un sol usuari.

### Segons qui les allotja

| | Servei al núvol (SaaS) | Servidor propi | Allotjat per un proveïdor, amb programari lliure |
| --- | --- | --- | --- |
| Posada en marxa | Minuts | Dies | Hores |
| Cost | Quota per usuari | Servidor i hores | Quota |
| Actualitzacions | El proveïdor | Nosaltres | El proveïdor |
| Control de les dades | Contracte | Total | Contracte, i es pot canviar de proveïdor |
| Risc principal | Dependència, canvis de preu i de condicions | Que ningú en tingui cura | Triar bé el proveïdor |

### Preguntes abans de triar

1. Quins **formats** fan servir clients i proveïdors? OpenDocument (`.odt`, `.ods`) és una norma ISO; `.docx` i `.xlsx`, també, però cada programa els interpreta una mica diferent. S'ha de provar amb **documents reals**, dels complicats.
2. On són les dades i quina llei s'hi aplica?
3. S'integra amb el directori d'usuaris?
4. Com se surt? En quin format i en quant de temps es recupera tot?
5. Funciona amb lector de pantalla i teclat?

## 4.2 Instal·lació

### Arquitectura

```text
 navegador ───► proxy invers ───► plataforma (fitxers, usuaris) ───► base de dades
     │                                 │        └──► emmagatzematge
     │                                 ▼
     └──────────────────────────► servidor d'edició (documents)
                                       └── memòria cau (Redis)
```

L'editor és una peça **separada**: consumeix molta més CPU i memòria que la resta, perquè cada document obert és un procés.

### Requisits

| Recurs | Orientació |
| --- | --- |
| Memòria | 2 GB per a la plataforma i uns quants més per a l'editor |
| Disc | Quota × usuaris × percentatge d'ús, més versions i paperera |
| Xarxa | La pujada és el coll d'ampolla si el servidor és a l'oficina |
| HTTPS | Obligatori: molts clients no accepten res més |

**Exemple.** 40 persones amb 10 GB de quota, un ús mitjà del 40 % i un 30 % més per a versions i paperera:

```text
40 × 10 × 0,4 × 1,3 = 208 GB
```

I la còpia n'ocupa, com a mínim, tants altres.

### Maneres d'instal·lar

| Manera | Quan |
| --- | --- |
| Paquet sobre un servidor web existent | Control total, aprendre |
| Contenidors separats | Entorns reproduïbles |
| Paquet «tot en un» del projecte | Poc personal: porta editor, cau i còpies integrades |

El directori de **dades** sempre fora del directori que publica el servidor web.

## 4.3 Configuració

| Paràmetre | Per què |
| --- | --- |
| **Dominis de confiança** | L'aplicació només respon als noms previstos: evita atacs amb la capçalera `Host` |
| Adreça pública | Enllaços correctes als correus, sobretot darrere d'un proxy |
| **Proxy de confiança** | Saber l'adreça real de cada client. Si no, tothom sembla el mateix |
| Idioma, zona horària, regió telefònica | Dates i contactes |
| **Tasques en segon pla** | Notificacions, neteja, indexació. Amb el rellotge del sistema, no amb les visites |
| **Memòria cau** i bloqueig de fitxers | Velocitat, i que dues persones no es trepitgin |
| Límits de pujada | A **tots** els punts: proxy, servidor web, PHP i aplicació. Mana el més petit |
| Correu sortint | Avisos i recuperació de contrasenyes |

Un cop configurada, l'eina de diagnòstic de l'aplicació i una comprovació des de **fora** de la xarxa.

## 4.4 Integració d'aplicacions heterogènies

Una **intranet** reuneix aplicacions diferents. L'objectiu és que la persona no ho noti: un sol usuari, un sol menú, i les dades passen d'una a l'altra.

### Els protocols

| Necessitat | Protocol |
| --- | --- |
| Usuaris i grups | **LDAP** |
| Un sol inici de sessió | **SAML 2.0**, **OpenID Connect** |
| Fitxers | **WebDAV**, SMB, S3 |
| Calendari | **CalDAV** (format iCalendar) |
| Contactes | **CardDAV** (format vCard) |
| Obrir documents en un editor extern | **WOPI** |
| Avisar un altre sistema | *Webhooks* |
| La resta | API REST |

Com més estàndard és el protocol, més fàcil és canviar una peça sense tocar les altres.

### Com funciona l'editor extern

[![El navegador parla amb la plataforma i amb l'editor, i l'editor demana el fitxer directament a la plataforma](../assets/images/editor-extern.svg){ width="800" loading=lazy }](../assets/images/editor-extern.svg)

1. La persona obre un document a la plataforma.
2. La plataforma dona al navegador un **testimoni** temporal, només per a aquell fitxer.
3. El navegador obre l'editor amb el testimoni.
4. L'editor demana el fitxer a la plataforma, i l'hi torna en desar.

D'aquí surten les tres avaries típiques: l'editor no **resol** el nom de la plataforma, no **confia** en el seu certificat, o un tallafoc els separa.

### Editar alhora

Dues tècniques permeten que dues persones escriguin al mateix paràgraf: la **transformació operacional** (OT) i els **tipus de dades replicats sense conflicte** (CRDT). En tots dos casos s'envien operacions petites («insereix *a* a la posició 14») i no el document sencer.

La **sincronització** de fitxers és diferent: si dues persones modifiquen el mateix fitxer sense connexió, no es poden fusionar i es crea una **còpia en conflicte**.

## 4.5 Gestió d'usuaris

| Tasca | Bona pràctica |
| --- | --- |
| Alta | Des del directori. A mà, només si són pocs |
| **Grups** | Per departament o projecte. Els permisos es donen al grup, no a la persona |
| **Quota** | Una per defecte i excepcions justificades |
| Administració delegada | Cada departament gestiona el seu grup |
| Convidats | Compte limitat, amb data de fi |
| **Baixa** | Bloquejar, tancar sessions i dispositius, i **transferir els fitxers** abans d'eliminar |

La baixa és on es perden més coses: si s'elimina el compte, s'eliminen els documents que havia compartit amb tothom. Els documents d'equip han de ser en **carpetes de grup**, no de cap persona.

## 4.6 Control d'accessos

### Nivells de compartició

| Nivell | Qui hi arriba | Quan |
| --- | --- | --- |
| Privat | Només jo | Per defecte |
| Persona o grup, lectura | Els que dic | Consultar |
| Persona o grup, edició | Els que dic | Treballar-hi |
| **Enllaç** amb contrasenya i caducitat | Qui té totes dues coses | Client o proveïdor |
| Enllaç obert | Qualsevol que el rebi, i a qui el reenviï | Només el que ja és públic |

### Polítiques

- Els enllaços porten contrasenya i caduquen, i **ho imposa el sistema**: no depèn que cadascú se'n recordi.
- La contrasenya s'envia per un altre canal.
- Es revisen les comparticions externes cada trimestre.
- **Segon factor** per a tothom, i obligatori per a qui administra.
- Els dispositius perduts es desconnecten a distància.

### Classificar la informació

| Classe | Exemple | Compartició |
| --- | --- | --- |
| **Pública** | Catàleg | Lliure |
| **Interna** | Procediments | Treballadors |
| **Confidencial** | Contractes, nòmines | Persones concretes, sense enllaços |

Sense una classificació, cada persona aplica la seva.

## 4.7 Assegurament de la informació

### Tres coses que semblen el mateix

| | Protegeix de | No protegeix de |
| --- | --- | --- |
| **Versions** | «Ahir estava millor» | Perdre el servidor |
| **Paperera** | Esborrar per error | Que passin 30 dies, o que algú la buidi |
| **Còpia de seguretat** | Avaria, atac, error massiu | No haver-la provat |

La **sincronització no és una còpia**: si un programari de segrest xifra els fitxers d'un equip, els xifrats se sincronitzen a tots.

### Una còpia coherent

Base de dades i fitxers han de correspondre al mateix instant.

| Mètode | Aturada |
| --- | --- |
| Mode de manteniment, i copiar | Tot el temps de la còpia |
| **Instantània** del volum, i copiar des de la instantània | Segons |
| Rèplica i còpia des de la rèplica | Cap |

Es copia també la **configuració**: hi ha claus sense les quals els fitxers xifrats no s'obren.

### Xifratge

| On | Protegeix de |
| --- | --- |
| En trànsit (HTTPS) | Escoltes a la xarxa |
| En repòs, al servidor | Robatori del disc |
| **D'extrem a extrem** | També de qui administra el servidor. A canvi: sense edició en línia ni cerca, i si es perd la clau, es perd tot |

### Dades personals

- Contracte d'**encarregat del tractament** amb qui allotgi les dades.
- Terminis de conservació, i esborrat de debò quan s'acaben, també a les còpies.
- Registre d'accessos a la informació sensible.

## Complements

### Treball cooperatiu

L'eina no organitza la feina sola. Cal acordar:

| Acord | Exemple |
| --- | --- |
| On va cada cosa | Una carpeta per projecte, amb la mateixa estructura |
| Com es diu | `2027-03-acta-direccio`, sense `final2` |
| Qui decideix | Una persona responsable de cada document |
| Com es proposa un canvi | Comentaris i control de canvis, no reescriure |
| Quan es tanca | Es passa a només lectura |

### Documentació

| Document | Per a qui | Ha de respondre |
| --- | --- | --- |
| **Guia d'ús** | Tothom | Com ho faig? Dues pàgines, amb captures |
| **Normes** | Tothom | Què puc compartir i què no |
| **Manual d'administració** | Sistemes | Alta, baixa, còpia, restauració, actualització, avaries |

### Suport de versions

Les plataformes d'ofimàtica es mouen de pressa. Nextcloud, per exemple, publica tres versions principals l'any, amb un any de suport cada una, i **no permet saltar-ne cap**. Endarrerir-se dues versions vol dir fer dues actualitzacions seguides, amb dues còpies.

### Glossari

| Terme | Definició |
| --- | --- |
| **Groupware** | Programari per treballar en equip: correu, agenda, contactes |
| **Quota** | Espai màxim per usuari |
| **Testimoni** (*token*) | Clau temporal que dona accés a una sola cosa |
| **Federació** | Compartir entre servidors de diferents organitzacions |

## Aprofundiment

Les proves són amb **Nextcloud 35.0.4** en un servidor de laboratori, amb dues persones inventades, la Núria i en Marc, del grup *vendes*.

### Què contesta la plataforma

| Situació | Codi | Missatge o efecte |
| --- | --- | --- |
| Entrar amb un nom de servidor no previst | 400 | *Access through untrusted domain* |
| Pujar un fitxer nou | 201 | Creat |
| Pujar-ne una versió nova | 204 | L'anterior passa a **versions** |
| Desar sobre una versió que ja ha canviat | **412** | *none of the specified ETags matched* |
| En Marc puja més del que té de quota | **507** | *Insufficient space* |
| En Marc obre un fitxer compartit de només lectura | 200 | El llegeix |
| En Marc el vol modificar | **403** | |
| Mode de manteniment | 503 | |

El **412** és el que evita que una persona trepitgi la feina d'una altra. Cada versió d'un fitxer té una etiqueta (**ETag**). El client diu «desa això, si el fitxer encara és el que jo tenia». Si no ho és, el servidor s'hi nega i el client crea una còpia en conflicte.

### On van els fitxers

Es modifica `oferta.txt` una vegada i després s'elimina. Al disc del servidor:

```text
abans    nuria/files/oferta.txt
         nuria/files_versions/oferta.txt.v1798117862

després  nuria/files_trashbin/files/oferta.txt.d1798117868
         nuria/files_trashbin/versions/oferta.txt.v1798117862.d1798117868
```

- Res no s'ha esborrat: per això el disc no baixa quan la gent «fa neteja».
- En Marc, que hi tenia accés, rep un **404** des del mateix instant.
- Tot és al **mateix disc**. Ni les versions ni la paperera són una còpia.

### Enllaços: quan el sistema ho imposa

La Núria demana un enllaç públic sense posar-hi contrasenya:

| Política del servidor | Resultat |
| --- | --- |
| Per defecte | Enllaç creat, **sense contrasenya ni data de fi** |
| Contrasenya i caducitat obligatòries | *Passwords are enforced for link and mail shares* |
| La mateixa, i ara en posa una | Creat, caduca en 14 dies |

```bash title="Les quatre ordres"
occ config:app:set core shareapi_enforce_links_password --value=yes
occ config:app:set core shareapi_default_expire_date    --value=yes
occ config:app:set core shareapi_enforce_expire_date    --value=yes
occ config:app:set core shareapi_expire_after_n_days    --value=14
```

La política val per als enllaços **nous**. Els que ja existien s'han de revisar a part. I una política s'ha de **provar**: a la primera prova l'enllaç es va crear igualment, perquè la configuració triga uns segons a aplicar-se.

### El bloqueig que atrapa tothom

Dotze intents seguits amb una contrasenya dolenta:

```text
401  401  401  401  401  401  401  401  401  401  401  429
```

A partir d'aquí el servidor respon **429** a tot el que ve d'aquella adreça… també a en Marc, que té la contrasenya bona. Es bloqueja l'**adreça IP**, no l'usuari.

Conseqüència pràctica: si el servidor és darrere d'un proxy invers i no s'ha configurat el **proxy de confiança**, tothom sembla venir de la mateixa adreça i un sol atacant deixa fora l'empresa sencera.

```bash
occ security:bruteforce:attempts 192.0.2.50
occ security:bruteforce:reset    192.0.2.50
```

### Donar de baixa, en ordre

| Pas | Ordre | Resultat comprovat |
| --- | --- | --- |
| 1. Bloquejar | `occ user:disable nuria` | Ja no pot entrar |
| 2. Transferir | `occ files:transfer-ownership nuria marc` | Els fitxers passen a una carpeta «Transferred from nuria…» |
| 3. Revisar amb el departament | — | Què es queda i què no |
| 4. Eliminar | `occ user:delete nuria` | El directori desapareix del disc |

Si el pas 4 es fa primer, no hi ha pas 2. Compte: transferir tampoc vol dir que tothom pugui llegir la feina de l'altre. Si hi ha carpetes personals, cal una norma escrita, coneguda abans.

### Dimensionar una suite

120 persones, quota de 20 GB, 35 % d'ús, 25 % per a versions i paperera:

```text
120 × 20 × 0,35 × 1,25 = 1 050 GB
```

Creixement del 20 % l'any: en tres anys, 1 050 × 1,2³ = **1 814 GB**. Còpies: com a mínim el mateix, i en un altre lloc.

Per a l'edició en línia, es compten els documents oberts **alhora**, no les persones. Si en són 25, a uns 100 MB cadascun, 2,5 GB només per a l'editor, a part de la plataforma. És una xifra per començar: la bona surt de mesurar-ho amb els documents propis.

### La pujada de l'oficina

El servidor és a l'oficina, amb 600 Mbit/s de baixada i **50 de pujada**. Vint persones que treballen des de casa obren alhora un document de 10 MB:

- 20 × 10 MB = 200 MB = 1 600 Mbit.
- 1 600 / 50 = **32 segons**.

La baixada de casa seva no hi té res a veure: el coll d'ampolla és la **pujada** del servidor.

### Migrar d'un servei a un altre

| Fase | Què es fa | Error típic |
| --- | --- | --- |
| 1. Inventari | Quines dades, de qui, quines comparticions | Oblidar formularis, macros i calendaris |
| 2. Neteja | Esborrar duplicats i el que ja no cal | Traslladar deu anys de porqueria |
| 3. Prova pilot | Un departament, dues setmanes | Triar els que mai es queixen |
| 4. Trasllat | Per grups, amb l'origen en **només lectura** | Dos llocs editables: dues versions de tot |
| 5. Suport | Guia, formació, algú a qui trucar | Un correu i prou |
| 6. Tancament | Còpia final, baixa i **esborrat** a l'origen | Continuar pagant, o deixar-hi les dades |

Les **comparticions** gairebé mai es traslladen soles: cal tornar-les a fer, i és un bon moment per tancar les que sobren.

## Exercicis resolts

??? example "1. Per què no puja?"
    Un fitxer de 900 MB falla. Límits: proxy 1 GB, `LimitRequestBody` 1 GB, `upload_max_filesize` 2 GB, `post_max_size` 512 MB, quota lliure 5 GB. Quin és?

    `post_max_size`: el cos sencer de la petició supera els 512 MB. Ha de ser **més gran** que `upload_max_filesize`. El client d'escriptori potser sí que el puja, perquè envia els fitxers a trossos: per això «a mi em va».

??? example "2. Quina manera de compartir?"
    a) El pressupost amb un client. b) Els horaris amb tota l'empresa. c) Les nòmines amb la gestoria, cada mes. d) El catàleg al web.

    a) **Enllaç** amb contrasenya i caducitat, només lectura. b) Carpeta de **grup**, només lectura. c) **Compte de convidat** amb segon factor sobre una carpeta: un enllaç nou cada mes acaba reenviat. d) Enllaç obert, o millor, publicar-lo al web.

??? example "3. Dues persones, un document"
    L'Anna edita `pla.odt` amb el programa d'escriptori, sense connexió, al tren. En Pau l'edita al navegador. Què passa quan l'Anna es connecta?

    El client veu que la versió del servidor ha canviat i en crea una **còpia en conflicte**. No es perd res, i algú ha d'ajuntar els canvis a mà. Si tots dos haguessin fet servir l'editor en línia, s'haurien fusionat sols.

??? example "4. Segrest de fitxers"
    A les 10 h un portàtil comença a xifrar la carpeta sincronitzada. A les 10.20 algú avisa. Hi ha versions, paperera i còpia nocturna. Ordena la resposta.

    1. **Aïllar** el portàtil de la xarxa. 2. Bloquejar el compte i tancar-ne les sessions. 3. Veure quins fitxers s'han modificat entre les 10 i les 10.20. 4. Recuperar-ne la **versió anterior**; el que no surti, de la còpia, amb pèrdua de la feina del matí. 5. Reinstal·lar el portàtil. 6. Canviar la contrasenya. No s'engega cap client fins que el servidor estigui net.

## Preguntes de repàs

??? question "Una empresa amb deu persones i cap informàtic. Servidor propi o servei?"
    Un servei, propietari o amb programari lliure allotjat per un proveïdor. Un servidor propi sense ningú que l'actualitzi és pitjor que qualsevol dels dos.

??? question "Pugen un fitxer de 200 MB i falla, tot i que l'aplicació en permet 1 GB. On mires?"
    Als límits de les altres capes: proxy, servidor web i PHP (`upload_max_filesize`, `post_max_size` i temps màxim).

??? question "Per què els permisos es donen a grups?"
    Perquè quan una persona canvia de feina n'hi ha prou amb canviar-la de grup, sense repassar mil carpetes.

??? question "Marxa la responsable de vendes i s'elimina el seu compte. L'endemà, ningú no troba les ofertes. Què ha fallat?"
    Eren a la seva carpeta personal i compartides des d'allà. S'havien de transferir abans, o tenir-les en una carpeta de grup.

??? question "El programari de segrest ha xifrat la carpeta sincronitzada. Com es recupera?"
    Es desconnecta l'equip, i es recuperen les versions anteriors al servidor o la còpia. Abans de tornar-lo a connectar, s'ha de netejar.

## Criteris d'avaluació

| Criteri | Apartat |
| --- | --- |
| 4a Reconeix la utilitat de les aplicacions d'ofimàtica Web. | Introducció, 4.1 |
| 4b Classifica segons la funcionalitat i prestacions específiques. | 4.1 |
| 4c Instal·la aplicacions d'ofimàtica web. | 4.2 |
| 4d Configura les aplicacions per integrar-les a una intranet. | 4.3, 4.4 |
| 4e Gestiona els comptes d'usuari. | 4.5 |
| 4f Aplica criteris de seguretat en l'accés dels usuaris. | 4.6, 4.7 |
| 4g Utilitza les aplicacions de forma cooperativa. | 4.4, Complements |
| 4h Elabora documentació relativa a l'ús i la gestió de les aplicacions. | Complements |
