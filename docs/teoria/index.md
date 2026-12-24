# Teoria del currículum

Aquesta secció desenvolupa els **continguts oficials** del mòdul 0376 *Implantació d'aplicacions web* (currículum del CFGS ASIX, perfil professional en ciberseguretat). Hi trobaràs els mateixos títols i la mateixa numeració que el
currículum, explicats de manera general.

- **Teoria del currículum** (aquesta secció): conceptes, comparacions i criteris per triar. Serveix per estudiar i per preparar les proves.
- **Guia del laboratori** (secció següent del menú): com es fa tot això amb les eines de l'aula, activitat per activitat.

Cada pàgina indica el resultat d'aprenentatge (RA) que treballa. Al final hi ha un apartat de **complements**, amb temes que ajuden a entendre els criteris d'avaluació però que no surten a la llista de continguts; un **aprofundiment** amb proves i mesures reals; **exercicis resolts**, i unes preguntes per repassar.

| Bloc de continguts | Resultat d'aprenentatge | Guia del laboratori |
| --- | --- | --- |
| [1. Instal·lació de servidors d'aplicacions web](1-servidors.md) | RA1 | [A1](../a1-servidor.md) |
| [2. Instal·lació de gestors de continguts](2-installacio-gestors.md) | RA2 | [A2](../a2-gestors.md) |
| [3. Administració de gestors de continguts](3-administracio-gestors.md) | RA3 | [A3](../a3-administrar.md) |
| [4. Implantació d'aplicacions d'ofimàtica web](4-ofimatica.md) | RA4 | [A4](../a4-nextcloud.md) |
| [5. Programació de documents web utilitzant llenguatges de guions de servidor](5-guions-servidor.md) | RA5 | [A5](../a5-php.md) |
| [6. Accés a bases de dades des de llenguatges de guions de servidor](6-bases-dades.md) | RA6 | [A6](../a6-php-bd.md) |
| [7. Adaptació de gestors de continguts](7-adaptacio.md) | RA7 | [A7](../a7-adaptar.md) |

## Els exemples

Els blocs 5 i 6 fan servir una **biblioteca** inventada, com la teoria de 0372, 0373 i 0377, i el llenguatge PHP. La base és SQLite: un fitxer, sense cap servidor. Tot és a
[`exemples/biblioteca/`](https://github.com/diegogonzalez48/0376-Implantacio-aplicacions-web/tree/main/exemples/biblioteca), i només cal PHP:

```bash
$ sudo apt install php-cli php-sqlite3 php-mbstring sqlite3
$ sqlite3 biblioteca.db < biblioteca.sql
```

## Convencions

- Una línia que comença per `$` és una ordre. La resta és el que respon.
- Un bloc amb títol i extensió, com `llista.php`, és un fitxer que pots copiar tal com és.
- Les sortides mostrades als blocs 5 i 6 s'han obtingut executant els exemples.
- Els noms i les adreces són els reservats per a documentació: `example.com`, `example.org`, `192.0.2.0/24`.
