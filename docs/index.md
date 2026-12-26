# 0376 · Implantació d'aplicacions web

Apunts de teoria del mòdul **0376 (MP09) Implantació d'aplicacions web** del CFGS **Administració de Sistemes Informàtics en Xarxa (ASIX)**, perfil professional en ciberseguretat, 1r curs. Curs 2026-27.

!!! info "Què és aquest mòdul"
    Gairebé totes les aplicacions d'una empresa són webs. Aquí aprens a **muntar el servidor** que les allotja, a **instal·lar-les i administrar-les**, a **programar-ne** una de petita per entendre com funcionen per dins i a **adaptar** les
    que han fet altres sense trencar-les. Els apunts s'organitzen per resultats d'aprenentatge (RA), sense unitats formatives.

| Camp | Valor |
| --- | --- |
| Durada | 66 h al centre (2 h/setmana, setmanes 1–33) + 33 h d'estada a l'empresa |
| Entorn | Ubuntu 26.04 LTS, Apache 2.4, PHP 8.5, MariaDB 11.8, WordPress 7.2, DokuWiki i Nextcloud 35 |
| Abans has de saber | Paquets, serveis i permisos bàsics de Linux. Per a l'A5, HTML i formularis de [0373](https://diegogonzalez48.github.io/0373-Llenguatges-marques-SGI/). Per a l'A6, SQL de [0372](https://diegogonzalez48.github.io/0372-Gestio-bases-dades/) |
| Referència | RD 1629/2009 (títol ASIX), RD 500/2024 i currículum de Catalunya, perfil de ciberseguretat (promocions 2024-2026 i posteriors) |

!!! note "Calendari provisional"
    Les setmanes són una proposta i poden canviar segons l'horari i el calendari de l'estada.

## Resultats d'aprenentatge

| RA | Enunciat | Activitat | Pes |
| --- | --- | --- | --- |
| RA1 | Prepara l'entorn de desenvolupament i els servidors d'aplicacions web instal·lant i integrant les funcionalitats necessàries. | A1 | 15 % |
| RA2 | Implanta gestors de continguts seleccionant-los i establint la configuració dels paràmetres. | A2 | 12 % |
| RA3 | Administra gestors de continguts adaptant-los als requeriments i garantint la integritat de la informació. | A3 | 12 % |
| RA4 | Gestiona aplicacions d'ofimàtica web integrant funcionalitats i assegurant l'accés a la informació. | A4 | 12 % |
| RA5 | Genera documents web utilitzant llenguatges de guions de servidor. | A5 | 22 % |
| RA6 | Genera documents web amb accés a bases de dades utilitzant llenguatges de guions de servidors. | A6 | 15 % |
| RA7 | Realitza modificacions en gestors de continguts adaptant-ne l'aparença i les funcionalitats. | A7 | 12 % |

## Activitats i calendari

| Setmanes | Activitat | RA | Hores |
| --- | --- | --- | --- |
| 1–5 | [A1 · El servidor d'aplicacions](a1-servidor.md) | RA1 | 10 |
| 6–9 | [A2 · Instal·lar gestors de continguts](a2-gestors.md) | RA2 | 8 |
| 10–13 | [A3 · Administrar el gestor de continguts](a3-administrar.md) (Pe1) | RA3 | 8 |
| 14–17 | [A4 · Ofimàtica web: Nextcloud](a4-nextcloud.md) | RA4 | 8 |
| 18–24 | [A5 · PHP: formularis i sessions](a5-php.md) (Pe2) | RA5 | 14 |
| 25–29 | [A6 · PHP i bases de dades](a6-php-bd.md) | RA6 | 10 |
| 30–33 | [A7 · Adaptar el gestor de continguts](a7-adaptar.md) (Pe3) | RA7 | 8 |

Totes passen al mateix servidor, `web01`, que creix d'activitat en activitat:

```text
                    ┌─ www.empresa.lab     WordPress    A2 ─► A3 ─► A7
 navegador ─HTTPS─► │  wiki.empresa.lab    DokuWiki     A2
             web01  │  nuvol.empresa.lab   Nextcloud    A4
              (A1)  └─ suport.empresa.lab  PHP propi    A5 ─► A6
```

## Com s'avalua

Cada RA es qualifica de 0 a 10 i se supera amb un 5. Amb tots els RA superats:

**QMP = 0,9 · (0,15 · RA1 + 0,12 · RA2 + 0,12 · RA3 + 0,12 · RA4 + 0,22 · RA5 + 0,15 · RA6 + 0,12 · RA7) + 0,1 · Estada**

| Instrument | Què és | Quan |
| --- | --- | --- |
| **Pt1–Pt7** · Pràctiques amb configuració o codi i informe tècnic | 55 % de cada RA | A cada activitat |
| **Pe1–Pe3** · Proves individuals teoricopràctiques | 25 % del RA | Setmanes 13, 24 i 33 |
| **Q1–Q7** · Qüestionaris a Moodle | 10 % del RA | Al final de cada activitat |
| **G** · Graella d'observació | 10 % | A totes les sessions |

Un servei sense la prova del que **no** ha de deixar fer no està acabat.

## Com fer servir aquests apunts

- **[Teoria del currículum](teoria/index.md)**: els continguts oficials del mòdul, amb els mateixos títols i la mateixa numeració, explicats de manera general. És la referència per estudiar i preparar les proves.
- **Guia del laboratori** (les pàgines A1–A7): com es fa amb les eines de l'aula, activitat per activitat.

Cada pàgina de la guia té l'explicació amb ordres reals, el lliurament, preguntes d'autoavaluació i els criteris d'avaluació. Els criteris marcats amb un asterisc (*) estan contextualitzats o afegits a la programació.

!!! tip "Convencions"
    - A la guia, l'empresa fictícia `empresa.lab`; a la teoria, una biblioteca. Totes les persones i les dades són inventades.
    - Una línia que comença per `$` és una ordre; la resta és el que respon.
    - L'ús d'IA generativa es permet per entendre codi i errors, però s'ha de declarar a l'informe i cal provar cada resultat. No hi enganxis mai dades personals, contrasenyes ni claus.

!!! note "Llicència i autoria"
    Material docent de Diego González (curs 2026-27), amb llicència [CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/deed.ca). Les marques són dels seus propietaris. Els textos oficials del currículum (resultats d'aprenentatge, criteris i títols dels continguts) són de la Generalitat de Catalunya.
