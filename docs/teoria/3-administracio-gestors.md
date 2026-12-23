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
