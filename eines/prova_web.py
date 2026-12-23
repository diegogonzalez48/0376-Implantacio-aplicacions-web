#!/usr/bin/env python3
"""Prova les dues versions de l'aplicació de suport amb el servidor intern de PHP.

  python3 eines/prova_web.py            la de l'A5, sense base de dades
  python3 eines/prova_web.py --bd       i la de l'A6: cal un MariaDB accessible amb «mariadb» (compte que pugui crear
                                        bases i usuaris) i la base empresa a ../SQL-Segur (o a SQL_SEGUR)
Crea i esborra la base empresa i els comptes suport_*: no el passis en un servidor que els tingui.
"""
import http.cookiejar, os, re, secrets, subprocess, sys, tempfile, time, urllib.error, urllib.parse, urllib.request
from pathlib import Path

ARREL = Path(__file__).resolve().parent.parent
errors = 0


def be(cert, que):
    global errors
    errors += not cert
    print(("bé   " if cert else "MAL  ") + que)


class Navegador:
    def __init__(self, port):
        self.base = f"http://127.0.0.1:{port}/"
        self.galetes = http.cookiejar.CookieJar()
        self.o = urllib.request.build_opener(urllib.request.ProxyHandler({}), urllib.request.HTTPCookieProcessor(self.galetes))

    def demana(self, pagina, dades=None):
        cos = urllib.parse.urlencode(dades).encode() if dades is not None else None
        try:
            r = self.o.open(self.base + pagina, cos, timeout=20)
        except urllib.error.HTTPError as e:
            r = e
        text = r.read().decode()
        return r.status, r.url.removeprefix(self.base), text

    def envia(self, pagina, dades, desti=None):
        """Obre la pàgina, n'agafa el valor csrf i envia el formulari."""
        csrf = re.search(r'name="csrf" value="(\w+)"', self.demana(pagina)[2])
        return self.demana(desti or pagina, {**dades, "csrf": csrf[1] if csrf else ""})

    def entra(self, usuari, clau):
        return self.envia("entra.php", {"usuari": usuari, "contrasenya": clau})

    def id_sessio(self):
        return next((g.value for g in self.galetes if g.name == "PHPSESSID"), None)


class Servidor:
    def __init__(self, app, port, entorn=None):
        self.p = subprocess.Popen(["php", "-d", "display_errors=0", "-S", f"127.0.0.1:{port}", "-t", str(ARREL / "exemples" / app / "public")],
                                  env={**os.environ, **(entorn or {})}, stdout=subprocess.DEVNULL, stderr=subprocess.PIPE, text=True)
        time.sleep(1)

    def __enter__(self):
        return self

    def __exit__(self, *_):
        self.p.terminate()
        self.registre = self.p.stderr.read()


def comuns(port, joan, anna):
    n = Navegador(port)
    be(n.demana("index.php")[1] == "entra.php", "sense entrar, index.php porta a entra.php")
    be("incorrectes" in n.entra("joan.serra", "dolenta")[2], "contrasenya dolenta, rebutjada")
    a = n.entra("joan.serra", "dolenta")[2]
    b = n.entra("no.existeix", "dolenta")[2]
    be(re.search("role=.alert.>(.*?)<", a)[1] == re.search("role=.alert.>(.*?)<", b)[1], "el missatge no diu si l'usuari existeix")
    abans = n.id_sessio()
    be(n.entra("joan.serra", joan)[1] == "index.php", "en Joan entra")
    be(n.id_sessio() != abans, "l'identificador de sessió canvia en entrar")
    be(n.demana("nou.php", {"assumpte": "Sense valor csrf", "prioritat": 3})[0] == 403, "formulari sense csrf: 403")
    be(n.envia("nou.php", {"assumpte": "ei", "prioritat": 3})[0] == 422, "assumpte curt: 422")
    be(n.envia("nou.php", {"assumpte": "Prioritat inventada", "prioritat": 9})[0] == 422, "prioritat 9: 422")
    be(n.envia("nou.php", {"assumpte[]": "vector", "prioritat": 3})[0] == 422, "un vector en lloc d'un text: 422")
    n.envia("nou.php", {"assumpte": "<script>alert(1)</script>", "prioritat": 5})
    t = n.demana("index.php")[2]
    be("&lt;script&gt;" in t and "<script>" not in t, "un assumpte amb codi surt com a text")
    m = Navegador(port)
    be(m.entra("anna.puig", anna)[1] == "index.php", "l'Anna entra des d'un altre navegador")
    return n, m


def a5():
    with Servidor("suport", 8395):
        n, m = comuns(8395, "lab-joan-0376", "lab-anna-0376")
        be("script" not in m.demana("index.php")[2], "l'Anna no veu els tiquets d'en Joan")
        vell = n.id_sessio()
        be(n.envia("index.php", {}, "surt.php")[1] == "entra.php" and n.id_sessio() != vell, "en sortir, sessió nova i buida")
        be(n.demana("index.php")[1] == "entra.php", "després de sortir, torna a demanar entrar")


def sql(text, base=""):
    subprocess.run(["mariadb", "--default-character-set=utf8mb4", "--batch", *([base] if base else [])], input=text, text=True, check=True)


def a6():
    app, segur = ARREL / "exemples/suport-bd", Path(os.environ.get("SQL_SEGUR", ARREL.parent / "SQL-Segur"))
    host = os.environ.get("SUPORT_CLIENT", "localhost")
    dsn = os.environ.get("SUPORT_DSN", "mysql:unix_socket=/run/mysqld/mysqld.sock;dbname=empresa;charset=utf8mb4")
    neteja = f"DROP DATABASE IF EXISTS empresa; DROP USER IF EXISTS 'suport_app'@'{host}', 'suport_migra'@'{host}';"
    claus = {"suport_migra": secrets.token_hex(12), "suport_app": secrets.token_hex(12)}
    joan, anna = secrets.token_hex(8), secrets.token_hex(8)
    with tempfile.TemporaryDirectory() as t:
        try:
            sql(neteja + "CREATE DATABASE empresa CHARACTER SET utf8mb4;")
            for f in ("esquema.sql", "dades.sql"):
                sql((segur / "exemples/base" / f).read_text(), "empresa")
            sql((app / "permisos.sql").read_text().replace("'localhost'", f"'{host}'")
                .replace("CANVIA-LA-1", claus["suport_migra"]).replace("CANVIA-LA-2", claus["suport_app"]))
            for u, c in claus.items():
                Path(t, u + ".php").write_text(f"<?php return ['dsn' => '{dsn}', 'usuari' => '{u}', 'contrasenya' => '{c}'];")
            e = {u: {**os.environ, "SUPORT_CONFIG": f"{t}/{u}.php"} for u in claus}

            def php(guio, *a, usuari="suport_migra", entrada=""):
                r = subprocess.run(["php", str(app / guio), *a], env=e[usuari], input=entrada, text=True, capture_output=True)
                return r.returncode, r.stdout + r.stderr
            print("--- A6")
            be(php("migra.php")[1].count("aplicada ") == 2, "dues migracions aplicades")
            be(php("migra.php")[1].count("ja hi era") == 2, "la segona vegada no fa res")
            sql((app / "permisos-app.sql").read_text().replace("'localhost'", f"'{host}'"))
            be(php("compte.php", "joan.serra", "empleat", entrada="curta\n")[0] == 1, "contrasenya curta, rebutjada")
            be(php("compte.php", "joan.serra", "empleat", entrada=joan + "\n")[0] == 0, "compte d'en Joan")
            be(php("compte.php", "anna.puig", "tecnic", entrada=anna + "\n")[0] == 0, "compte de l'Anna")
            be("denied" in php("migra.php", usuari="suport_app")[1], "el compte de l'aplicació no pot crear taules")

            atac = "x' OR '1'='1"
            be(php("vulnerable.php", atac, usuari="suport_app")[1].count("\n") == 9, "injecció: el guió dolent dona els 9 tiquets")
            be(php("corregit.php", atac, usuari="suport_app")[1] == "", "injecció: el corregit no en dona cap")
            r = php("vulnerable.php", "x' UNION SELECT id, sou FROM empleats -- ", usuari="suport_app")
            be("denied" in r[1], "ni amb el guió dolent es poden llegir els sous")

            with Servidor("suport-bd", 8396, e["suport_app"]) as s:
                n, m = comuns(8396, joan, anna)
                t_joan, t_anna = n.demana("index.php")[2], m.demana("index.php")[2]
                be("Lluís Gil" not in t_joan and "Lluís Gil" in t_anna + m.demana("index.php?pagina=2")[2], "en Joan veu els seus; l'Anna, tots")
                be(n.envia("index.php", {"id": 7, "estat": "tancat"})[0] == 403, "en Joan no pot canviar cap estat")
                be(m.envia("index.php", {"id": 7, "estat": "inventat"})[0] == 403, "un estat inventat es rebutja")
                be(m.envia("index.php", {"id": 7, "estat": "tancat"})[1] == "index.php", "l'Anna tanca el tiquet 7")
                r = subprocess.run(["mariadb", "-N", "empresa", "-e", "SELECT abans, despres FROM historial; SELECT estat, tancat_el IS NOT NULL FROM tiquets WHERE id = 7"],
                                   text=True, capture_output=True).stdout.split()
                be(r == ["en_curs", "tancat", "tancat", "1"], "el canvi i l'historial queden desats")
                f = Navegador(8396)
                for _ in range(5):
                    f.entra("joan.serra", "dolenta")
                be("incorrectes" in f.entra("joan.serra", joan)[2], "després de 5 errors, ni la contrasenya bona")
                sql("RENAME TABLE tiquets TO amagada", "empresa")
                codi, _, cos = m.demana("index.php")
                be(codi == 500 and "tiquets" not in cos and "codi:" in cos, "amb un error, 500 i sense detalls a la pàgina")
            be("[" + cos.split("codi: ")[1][:8] + "]" in s.registre, "el detall de l'error és al registre, amb el mateix codi")
        finally:
            sql(neteja)


a5()
if "--bd" in sys.argv:
    a6()
print(f"{errors} errors")
sys.exit(errors > 0)
