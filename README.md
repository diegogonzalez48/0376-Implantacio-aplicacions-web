# 0376 · Implantació d'aplicacions web (ASIX1)

**🌐 Web dels apunts: <https://diegogonzalez48.github.io/0376-Implantacio-aplicacions-web/>**

Apunts de teoria del mòdul **0376 (MP09) Implantació d'aplicacions web** del CFGS ASIX, perfil professional en ciberseguretat, 1r curs, organitzats per resultats d'aprenentatge (RA1–RA7) i activitats (A1–A7).

Els apunts tenen dues parts: la [Teoria del currículum](docs/teoria/index.md), amb els títols oficials dels set blocs de continguts, i la guia del laboratori:

| Activitat | Tema | RA |
| --- | --- | --- |
| [Laboratori i normes](docs/laboratori.md) | Servidor `web01`, noms i normes | — |
| [A1](docs/a1-servidor.md) | El servidor d'aplicacions: Apache, PHP-FPM i MariaDB | RA1 |
| [A2](docs/a2-gestors.md) | Instal·lar gestors: WordPress i DokuWiki | RA2 |
| [A3](docs/a3-administrar.md) | Administrar el gestor de continguts | RA3 |
| [A4](docs/a4-nextcloud.md) | Ofimàtica web: Nextcloud | RA4 |
| [A5](docs/a5-php.md) | PHP: formularis i sessions | RA5 |
| [A6](docs/a6-php-bd.md) | PHP i bases de dades | RA6 |
| [A7](docs/a7-adaptar.md) | Adaptar el gestor: tema fill i extensió | RA7 |
| [Annex](docs/annex-historic.md) | De l'antic MP09 a 2026-27 | — |

Els fitxers de les pràctiques són a [`exemples/`](exemples/).

## Web

El web es genera amb [Zensical](https://zensical.org/) (successor de Material for MkDocs, que llegeix el mateix
`mkdocs.yml`) i es publica a GitHub Pages automàticament amb cada `push` a `main`.

Per activar-ho la primera vegada: **Settings → Pages → Build and deployment → Source: GitHub Actions**.

## Treballar en local

```bash
python3 -m venv .venv && . .venv/bin/activate
pip install --require-hashes -r requirements.txt
zensical serve          # http://127.0.0.1:8000
```

Les pàgines són fitxers Markdown a `docs/`; el menú es defineix a `mkdocs.yml`.

## Provar els exemples

Un comentari abans de cada bloc de les pàgines (`<!-- prova -->`, `<!-- exemple: www.conf -->`…) diu què s'ha de comprovar: que l'ordre dona la sortida mostrada, o que el codi és el del fitxer.

```bash
sudo apt install php-cli php-mysql php-sqlite3 php-mbstring sqlite3
python3 eines/prova.py            # comprova les pàgines
python3 eines/prova.py --escriu   # i torna a escriure les sortides mostrades
python3 eines/prova_web.py        # l'aplicació de l'A5, amb el servidor intern de PHP
```

`sudo SQL_SEGUR=../SQL-Segur python3 eines/prova_web.py --bd` prova també la de l'A6. Crea i esborra la base `empresa` i els comptes `suport_*`: **no el passis en un servidor que els tingui**.

Les instal·lacions de WordPress, DokuWiki i Nextcloud no entren en aquesta prova automàtica. `exemples/servidor/comprova.sh` comprova el servidor del laboratori.

## Manteniment

El web és estàtic: el risc és a la cadena de construcció (Python, Zensical i les actions), no al servidor.
Aquest repositori comparteix la plantilla de manteniment amb la resta de mòduls.

| Component | Versió | Fi de suport |
| --- | --- | --- |
| Ubuntu, Apache, PHP 8.5 i MariaDB 11.8 (contingut) | les d'Ubuntu 26.04 LTS | abril de 2031 |
| WordPress (contingut) | 7.2 | en sortir la següent |
| Nextcloud (contingut) | 35 | setembre de 2027 |
| DokuWiki (contingut) | 2026-07-14d | en sortir la següent |
| Zensical (generador) | 0.1.8 (beta, MIT) | sense data; manté `mkdocs.yml` |
| Python (CI) | 3.14 | 31/10/2030 |
| Runner de GitHub Actions | `ubuntu-26.04` | 29/05/2031 |
| Actions (checkout, setup-python, pages) | fixades per SHA | Node 24: 30/04/2028 |

**Automàtic**

- Dependabot obre cada dilluns una PR agrupada si hi ha versions noves (amb 7 dies d'espera).
- El workflow *Auditoria de seguretat* passa `pip-audit` (PyPI i OSV) a cada *push*, PR i l'1 de cada mes, i revisa els enllaços externs.
- El workflow *Exemples dels apunts* executa el codi de les pàgines i les dues versions de l'aplicació a cada canvi i l'1 de cada mes.
- Cal tenir actives les alertes de Dependabot i el *secret scanning* amb *push protection* a *Settings → Advanced Security*.

**Revisions manuals**: cada setembre, fusionar les PR pendents, revisar aquesta taula i actualitzar les versions de WordPress, WP-CLI, DokuWiki, Nextcloud i Collabora a l'A2, l'A3 i l'A4; abans de l'octubre de 2030, passar a Python 3.15; abans del maig de 2031, canviar el
runner a la següent LTS d'Ubuntu.

### Actualitzar les dependències a mà

```bash
pip install pip-tools
pip-compile --generate-hashes --strip-extras --allow-unsafe -o requirements.txt requirements.in
pip-compile --generate-hashes --strip-extras --allow-unsafe -o .github/audit/requirements.txt .github/audit/requirements.in
```

Els dibuixos són a `docs/assets/images/` i es generen amb `python3 eines/dibuixos/genera.py` (només biblioteca estàndard). No es retoquen a mà.

Contingut: [CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/deed.ca). Els textos oficials del currículum són de la Generalitat de Catalunya.
