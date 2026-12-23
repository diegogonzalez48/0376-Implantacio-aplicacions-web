# A4 · Ofimàtica web: Nextcloud

<!-- carpeta: nextcloud -->

> **RA4.** Gestiona aplicacions d'ofimàtica web integrant funcionalitats i assegurant l'accés a la informació.

!!! tip "Teoria general"
    La teoria completa, amb els títols del currículum, és a [4. Implantació d'aplicacions d'ofimàtica web](teoria/4-ofimatica.md).

!!! abstract "A4 · Ofimàtica web: Nextcloud (8 h, setmanes 14–17)"
    - **Pt4** Núvol de l'empresa amb grups, quotes, comparticions controlades, edició cooperativa, còpia i guia d'ús.
    - **Q4** Qüestionari. La prova **Pe2** (setmana 24) també avalua el RA4.

El pressupost va per correu, amb cinc noms: `final`, `final2`, `final_bo`… Ningú no sap quin és el bo. `empresa.lab` vol un sol lloc per als documents, i decidir qui hi arriba.

## 1. Triar

En grups de tres, compareu un servei al núvol (Microsoft 365 o Google Workspace) amb Nextcloud en un servidor propi:

| Criteri | Servei al núvol | Servidor propi |
| --- | --- | --- |
| Qui actualitza i fa còpies | Proveïdor (i les còpies, segons el contracte) | Nosaltres |
| On són les dades i sota quina llei | … | Al nostre CPD |
| Cost per a 20 persones en 3 anys | … | Servidor, disc i **hores** |
| Si cau internet | … | A l'oficina, funciona |
| Com en surts | … | Són fitxers |

No hi ha una resposta única: escriu en quin cas recomanaries cadascun.

## 2. Instal·lar

```bash title="Base de dades"
$ sudo mariadb -e "CREATE DATABASE nextcloud CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
$ sudo mariadb -e "CREATE USER 'nextcloud'@'localhost' IDENTIFIED BY 'POSA-HI-LA-TEVA'; GRANT ALL ON nextcloud.* TO 'nextcloud'@'localhost'"
```

```bash title="Baixar, comprovar i desplegar"
$ cd /tmp
$ curl -LO https://github.com/nextcloud-releases/server/releases/download/v35.0.4/nextcloud-35.0.4.tar.bz2
$ curl -LO https://github.com/nextcloud-releases/server/releases/download/v35.0.4/nextcloud-35.0.4.tar.bz2.sha256
$ sha256sum --check --ignore-missing nextcloud-35.0.4.tar.bz2.sha256
$ sudo tar xjf nextcloud-35.0.4.tar.bz2 -C /srv/www
$ sudo chown -R www-data: /srv/www/nextcloud
$ sudo install -d -o www-data -g www-data -m 750 /srv/nextcloud-dades
```

Les dades van **fora** del directori que publica Apache. Si un dia falla la configuració del servidor web, els documents no queden a la vista.

`occ` és l'ordre d'administració. Fes-te'n un àlies:

```bash
$ alias occ='sudo -u www-data php -d apc.enable_cli=1 /srv/www/nextcloud/occ'
$ occ maintenance:install --database mysql --database-name nextcloud --database-user nextcloud \
    --admin-user gestio --data-dir /srv/nextcloud-dades
$ occ status
```

Et demana les dues contrasenyes. Després, el lloc:

```bash
$ sudo cp ~/0376-Implantacio-aplicacions-web/exemples/servidor/nuvol.conf /etc/apache2/sites-available/
$ sudo a2ensite nuvol && sudo apache2ctl configtest && sudo systemctl reload apache2
$ curl -s -o /dev/null -w '%{http_code}\n' https://nuvol.empresa.lab/
400
```

Un 400? Nextcloud només respon als noms que coneix. És una protecció, i t'hi has d'afegir:

## 3. Configurar

```bash
$ occ config:system:set trusted_domains 0 --value=nuvol.empresa.lab
$ occ config:system:set overwrite.cli.url --value=https://nuvol.empresa.lab
$ occ config:system:set default_language --value=ca
$ occ config:system:set default_phone_region --value=ES
$ occ config:system:set memcache.local --value='\OC\Memcache\APCu'
$ occ config:system:set maintenance_window_start --type=integer --value=1
$ occ background:cron
$ echo '*/5 * * * * www-data php -d apc.enable_cli=1 -f /srv/www/nextcloud/cron.php' | sudo tee /etc/cron.d/nextcloud
```

I ara, el diagnòstic. És la manera més ràpida de saber què falta:

```bash
$ occ setupchecks
```

Resol o justifica **cada** avís. «No aplica perquè…» és una resposta vàlida; no llegir-lo, no.

| Avís habitual | Causa |
| --- | --- |
| Última execució del *cron* fa molt | No hi ha tasca programada, o s'executa amb un altre usuari |
| Memòria insuficient | El límit de PHP-FPM, no el del terminal |
| Migracions de tipus MIME | `occ maintenance:repair --include-expensive`, fora d'hores |
| Capçalera HSTS | Falta `Strict-Transport-Security` al lloc |

## 4. Usuaris, grups i quotes

```bash
$ occ group:add vendes
$ occ group:add direccio
$ occ user:add --display-name="Joan Serra" --group=vendes joan.serra
$ occ user:add --display-name="Clara Font" --group=vendes clara.font
$ occ user:add --display-name="Marta Roca" --group=direccio marta.roca
$ occ config:app:set files default_quota --value="1 GB"
$ occ user:setting joan.serra files quota "2 GB"
```

Prova una contrasenya dolenta: `Password needs to be at least 10 characters long`. La política ve activada.

L'administració es pot **delegar**: a la pantalla de comptes, fes la Marta administradora del grup `direccio`. Què veu i què no?

En una empresa, els comptes no es creen a mà: venen del directori (LDAP o Active Directory). Ho veuràs a 2n, a 0374.

## 5. Què es pot compartir

Compartir és fàcil; per això cal decidir-ho abans.

| Decisió | Ordre |
| --- | --- |
| Els enllaços públics porten contrasenya | `occ config:app:set core shareapi_enforce_links_password --value=yes` |
| I caduquen al cap de 7 dies | `shareapi_default_expire_date`, `shareapi_enforce_expire_date` a `yes` i `shareapi_expire_after_n_days` a `7` |
| Ningú de fora no pot pujar fitxers | `shareapi_allow_public_upload` a `no` |
| Cadascú comparteix només amb el seu grup | `shareapi_only_share_with_group_members` a `yes` |

Ara comprova-ho, **amb un usuari i no amb el compte d'administració**. L'API dona respostes que es poden enganxar a l'informe:

```bash
$ read -rsp "Contrasenya d'en Joan: " P; echo
$ A=https://nuvol.empresa.lab
$ echo "Pressupost 2027" > pressupost.md
$ curl -s -u "joan.serra:$P" -T pressupost.md $A/remote.php/dav/files/joan.serra/pressupost.md -w '%{http_code}\n'
$ compartir() { curl -s -u "joan.serra:$P" -H 'OCS-APIRequest: true' -d "path=/pressupost.md&$1" \
    "$A/ocs/v2.php/apps/files_sharing/api/v1/shares?format=json" | jq -c .ocs.meta; }
$ compartir "shareType=3"
$ compartir "shareType=0&shareWith=marta.roca"
$ compartir "shareType=0&shareWith=clara.font&permissions=3"
```

| Prova | Ha de respondre |
| --- | --- |
| Enllaç públic (`3`) sense contrasenya | 403, demana una contrasenya |
| Amb la Marta, d'un altre grup | 403, només amb membres del grup |
| Amb la Clara, per editar (`permissions=3`) | 200 |

`curl -u` deixa la contrasenya a la llista de processos mentre s'executa: aquí és el teu laboratori. En un guió s'hi posa una **contrasenya d'aplicació**, que es pot revocar, i es llegeix d'un fitxer.

!!! danger "🔒 Seguretat: segon factor i auditoria"
    ```bash
    $ occ twofactorauth:enforce --on --group=admin
    $ occ app:enable admin_audit
    ```

    Entra amb `gestio`: et farà configurar l'aplicació d'autenticació. Desa els codis de recuperació fora del servidor. `admin_audit` apunta qui ha obert, compartit o esborrat cada fitxer a `audit.log`, dins del directori de dades.

## 6. Editar alhora

Per editar textos plans ja n'hi ha prou. Per a documents d'ofimàtica cal un **servidor d'edició** a part, que es comunica amb Nextcloud:

| Editor | Aplicació de Nextcloud | Notes |
| --- | --- | --- |
| Euro-Office | *Nextcloud Office* | L'opció per defecte de la versió 35. Se centra en els formats de Microsoft |
| **Collabora Online** | *Nextcloud Office (Collabora)*, `richdocuments` | Basat en LibreOffice: OpenDocument i formats de Microsoft |
| ONLYOFFICE | *ONLYOFFICE* | Se centra en els formats de Microsoft |

Farem servir Collabora (edició CODE, per a proves i ús petit) en un contenidor:

<!-- exemple: collabora/compose.yaml -->
```yaml title="collabora/compose.yaml"
# Collabora Online (edició de desenvolupament, CODE) per a l'editor en línia de l'A4.
# Tria una etiqueta concreta a https://hub.docker.com/r/collabora/code/tags i posa-la al fitxer .env:
#   CODE_VERSIO=26.04.…
name: ofimatica

services:
  collabora:
    image: collabora/code:${CODE_VERSIO:?Posa CODE_VERSIO al fitxer .env}
    ports:
      - "127.0.0.1:9980:9980"      # només hi arriba Apache, que fa de proxy
    environment:
      aliasgroup1: https://nuvol.empresa.lab:443
      extra_params: --o:ssl.enable=false --o:ssl.termination=true
    extra_hosts:
      - "nuvol.empresa.lab:host-gateway"
    volumes:
      - /usr/local/share/ca-certificates/empresa-lab.crt:/etc/coolwsd/ca-chain.cert.pem:ro
    cap_add: [MKNOD]
    restart: unless-stopped
```

```bash
$ cd ~/ca && ~/0376-Implantacio-aplicacions-web/exemples/servidor/certificats.sh ofimatica.empresa.lab && sudo cp certs/ofimatica.* /etc/ssl/empresa/
$ cd ~/0376-Implantacio-aplicacions-web/exemples/nextcloud/collabora
$ echo 'CODE_VERSIO=…' > .env
$ docker compose up -d
$ sudo cp ofimatica.conf /etc/apache2/sites-available/ && sudo a2enmod proxy proxy_http proxy_wstunnel && sudo a2ensite ofimatica
$ sudo apache2ctl configtest && sudo systemctl restart apache2
$ curl -s https://ofimatica.empresa.lab/hosting/discovery | head -c 200
```

```bash title="Connectar-los"
$ occ app:install richdocuments
$ occ config:app:set richdocuments wopi_url --value=https://ofimatica.empresa.lab
$ occ richdocuments:activate-config
```

```text
 navegador ──────► nuvol.empresa.lab       «obre pressupost.odt»
     │                    ▲
     │                    │ WOPI: llegir i desar el fitxer
     └────► ofimatica.empresa.lab (editor)
```

El navegador parla amb tots dos, i **l'editor ha de poder arribar al núvol**: és on falla gairebé sempre. Mira `docker compose logs`: un error de certificat vol dir que el contenidor no coneix la teva autoritat.

!!! note "Necessita memòria"
    Collabora demana un parell de GB. Si el teu equip no hi arriba, segueix la demostració del professorat i fes l'apartat següent amb un fitxer Markdown, que s'edita sense servidor a part.

**En grups de tres**, amb tres comptes de `vendes`: obriu el mateix document alhora i escriviu l'acta d'una reunió. Un deixa comentaris, un altre activa el control de canvis. Després recupereu una **versió** anterior i un fitxer de la **paperera**.

## 7. Integrar-lo a la intranet

| Què | Com |
| --- | --- |
| Carpeta al teu equip | Client d'escriptori, o WebDAV: `https://nuvol.empresa.lab/remote.php/dav/files/USUARI/` |
| Calendari i contactes al mòbil | CalDAV i CardDAV, amb una contrasenya d'aplicació |
| Enllaç des del web | Al menú del WordPress, només per a la xarxa interna |
| Imatge de l'empresa | *Administració → Tematització* |

Munta la carpeta per WebDAV i copia-hi un fitxer. Surt al navegador?

## 8. Còpia coherent

Base i fitxers han de ser **del mateix moment**: si entre l'una i els altres algú puja un document, la còpia té un fitxer que la base no coneix. Per això es fa en mode de manteniment.

<!-- exemple: copia-nuvol.sh -->
```bash title="copia-nuvol.sh"
#!/usr/bin/env bash
# Còpia coherent de Nextcloud: base, dades, configuració i aplicacions, amb el servei en manteniment.
#   sudo copia-nuvol.sh /srv/www/nextcloud /srv/copies
set -euo pipefail
lloc=${1:?Falta el directori de Nextcloud}; desti=${2:?Falta el directori de destí}
umask 077
occ() { sudo -u www-data php "$lloc/occ" "$@"; }
nom="nuvol-$(date +%F-%H%M%S)"; dir="$desti/$nom"; mkdir -p "$dir"
dades=$(occ config:system:get datadirectory); base=$(occ config:system:get dbname)

occ maintenance:mode --on
trap 'occ maintenance:mode --off' EXIT       # passi el que passi, el servei torna
mariadb-dump --single-transaction --default-character-set=utf8mb4 "$base" | gzip > "$dir/base.sql.gz"
gzip -t "$dir/base.sql.gz"
tar -czf "$dir/dades.tar.gz" -C "$dades" .
tar -czf "$dir/config.tar.gz" -C "$lloc" config themes apps
( cd "$dir" && sha256sum -- * > SHA256SUMS )
du -sh "$dir"
```

```bash
$ sudo ./copia-nuvol.sh /srv/www/nextcloud /srv/copies
$ sudo sh -c 'cd /srv/copies/nuvol-* && sha256sum --check SHA256SUMS && zcat base.sql.gz | tail -1'
```

Quant de temps ha estat aturat el servei? Amb 500 GB de dades, seria acceptable? Proposa una alternativa.

Prova-la: esborra un usuari i un fitxer, i restaura. Després d'una restauració, executa `occ maintenance:data-fingerprint`, perquè els clients sincronitzats no esborrin el que creuen que sobra.

## 9. La guia d'ús

Dues pàgines, per a algú que no és informàtic:

1. Entrar i activar el segon factor.
2. On es posa cada document, i com es diu.
3. Compartir: amb qui sí, amb qui no, i què s'ha de fer per a algú de fora.
4. He esborrat un fitxer. I ara?
5. A qui s'avisa, i què s'ha de dir.

I una altra per a sistemes: alta i **baixa** d'una persona (què passa amb els seus fitxers? `occ files:transfer-ownership`), còpia, restauració i actualització. Nextcloud només permet pujar **d'una versió principal a la següent**, i cada una té un any de
suport: posa la data al calendari.

## 10. Lliurament

**Pt4:** comparativa i recomanació; `occ status` i `occ setupchecks` amb cada avís resolt o justificat; llista de grups i quotes; les tres proves de compartició; segon factor actiu; l'acta feta entre tres, amb una versió recuperada; còpia comprovada i restaurada, amb
el temps; i les dues guies.

## Autoavaluació

??? question "Has copiat fitxers directament a `/srv/nextcloud-dades/joan.serra/files/` i en Joan no els veu. Per què?"
    Perquè la base no ho sap. Cal `occ files:scan joan.serra`. És el mateix problema que té una còpia incoherent.

??? question "Un client necessita un pressupost. Li crees un usuari?"
    No: un enllaç de només lectura, amb contrasenya i caducitat, i la contrasenya per un altre canal.

??? question "Tens la paperera i les versions activades. Et cal còpia?"
    Sí. Totes dues són al mateix servidor i les pot buidar qui tingui el compte.

??? question "Vols passar de la versió 33 a la 35. Com ho fas?"
    33 → 34 → 35, amb còpia abans de cada pas.

## Criteris d'avaluació treballats

| Criteri | Apartat |
| --- | --- |
| 4a Reconeix la utilitat de les aplicacions d'ofimàtica Web. | 1 |
| 4b Classifica segons la funcionalitat i prestacions específiques. | 1, 6 |
| 4c Instal·la aplicacions d'ofimàtica web. | 2, 6 |
| 4d Configura les aplicacions per integrar-les a una intranet. | 3, 7 |
| 4e Gestiona els comptes d'usuari. | 4 |
| 4f Aplica criteris de seguretat en l'accés dels usuaris. | 5 |
| 4g Utilitza les aplicacions de forma cooperativa. | 6 |
| 4h Elabora documentació relativa a l'ús i la gestió de les aplicacions. | 9 |
