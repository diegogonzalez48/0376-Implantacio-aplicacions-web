# Laboratori i normes

Cada alumne administra **un servidor**, `web01`, que creix d'activitat en activitat. El que trenques a l'A2, ho trobes trencat a l'A3: per això es fan instantànies.

## 1. Què necessites

| Element | Per a què | Activitats |
| --- | --- | --- |
| MV `web01`: Ubuntu 26.04 LTS servidor, 2 GB de RAM (4 GB per a l'A4), 25 GB de disc, **sense cap servidor web** | El servidor que administres | A1–A7 |
| El teu equip, amb `curl`, `ssh`, Firefox i un navegador basat en Chromium | Client | A1–A7 |
| Docker CE, al teu equip o a `web01` | Plataforma integrada i editor en línia | A1, A4 |
| [Visual Studio Code](https://code.visualstudio.com/) o [VSCodium](https://vscodium.com/), amb una extensió de PHP | Editar | A5–A7 |
| [SQL-Segur](https://github.com/diegogonzalez48/SQL-Segur) clonat | Base `empresa` | A6 |

A l'aula, la MV la dona el professorat a Proxmox. A casa pots fer-la amb VirtualBox o KVM.

```bash title="A web01, un sol cop"
$ git clone https://github.com/diegogonzalez48/0376-Implantacio-aplicacions-web.git
$ cd 0376-Implantacio-aplicacions-web/exemples
```

## 2. Noms i adreces

| Nom | Adreça | Què hi ha |
| --- | --- | --- |
| `web01.empresa.lab` | `10.10.10.21` | El servidor |
| `www`, `wiki`, `nuvol`, `suport`, `ofimatica` i `prova` `.empresa.lab` | `10.10.10.21` | Els llocs |

Canvia l'adreça per la teva. Si no tens DNS, posa els noms a `/etc/hosts`, tant a `web01` com al teu equip:

```text title="/etc/hosts"
10.10.10.21  web01.empresa.lab www.empresa.lab wiki.empresa.lab nuvol.empresa.lab
10.10.10.21  suport.empresa.lab ofimatica.empresa.lab prova.empresa.lab
```

## 3. Els fitxers

| Carpeta de `exemples/` | Què hi ha | Activitat |
| --- | --- | --- |
| `servidor/` | Llocs d'Apache, configuració de PHP, certificats, comprovacions | A1 |
| `wordpress/` | Permisos, còpia, restauració, tema fill i extensió | A2, A3, A7 |
| `nextcloud/` | Còpia i editor en línia | A4 |
| `suport/` | Aplicació de suport sense base de dades | A5 |
| `suport-bd/` | La mateixa, amb MariaDB | A6 |
| `biblioteca/` | Exemples de la teoria | — |

Llegeix cada fitxer abans de copiar-lo. Si no saps dir què fa una línia, pregunta-ho.

## 4. Instantànies

Una instantània **al començament** de cada activitat, amb el nom `abans-A2`, `abans-A3`… Serveix per desfer una pràctica; **no és una còpia de seguretat**: és al mateix disc que la màquina.

## 5. Registre de canvis

Cada canvi al servidor s'anota abans de passar al següent. És el mateix format de 0377, 0378 i C037:

| Data i hora | Què | Per què | Comprovació | Com es desfà |
| --- | --- | --- | --- | --- |
| 12/10 10:20 | `a2ensite www` | Publicar el web corporatiu | `curl -I https://www.empresa.lab/` respon 200 | `a2dissite www` i recarregar |

Si no saps omplir l'última columna, encara no estàs a punt per fer el canvi.

## 6. Normes

!!! danger "Dades i ètica"
    1. **Cap dada personal real** als llocs, a les bases ni a les captures. Correus `@empresa.lab` o `@example.org`.
    2. Cap contrasenya ni clau privada en un fitxer que es lliura o es puja a un repositori.
    3. El servidor **no** es publica a internet. Una aplicació web oberta i sense actualitzar dura hores.
    4. Els atacs dels apartats de seguretat (injecció SQL, XSS, CSRF) es proven **només** al teu servidor.
    5. No entris al servidor d'un company sense permís, encara que puguis.

## 7. Plantilla de l'informe

Objectiu, entorn i versions, procediment (pas, ordre, comprovació), proves del que **ha de fallar**, incidències, registre de canvis, documentació consultada i declaració d'ús d'IA. L'informe de l'A1 i el de l'A5 porten un resum en
anglès de cinc a deu línies.
