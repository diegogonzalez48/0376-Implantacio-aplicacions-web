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

Les plataformes d'ofimàtica es mouen de pressa. Nextcloud, per exemple, publica diverses versions principals l'any, amb un any de suport cada una, i **no permet saltar-ne cap**. Endarrerir-se dues versions vol dir fer dues actualitzacions seguides, amb dues còpies.

### Glossari

| Terme | Definició |
| --- | --- |
| **Groupware** | Programari per treballar en equip: correu, agenda, contactes |
| **Quota** | Espai màxim per usuari |
| **Testimoni** (*token*) | Clau temporal que dona accés a una sola cosa |
| **Federació** | Compartir entre servidors de diferents organitzacions |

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
