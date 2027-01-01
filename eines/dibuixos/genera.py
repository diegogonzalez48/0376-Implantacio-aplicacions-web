"""Genera els dibuixos del web.

    python3 eines/dibuixos/genera.py    ->  docs/assets/images/*.svg

Els SVG es desen al repositori: el web no carrega cap script ni cap CDN.
Per canviar un dibuix, edita aquest fitxer i torna'l a executar; no retoquis
els SVG a mà. L'estil (estil.py) és el mateix a tots els mòduls.
"""
from estil import *


def cami():
    d = Dibuix("cami-peticio", 452, "Què passa quan algú obre una pàgina",
        "El navegador demana una pàgina per HTTPS. El servidor web respon directament els fitxers estàtics i passa els PHP a PHP-FPM, que executa el codi i consulta la base de dades.")
    d.pc(80, 130, BLAU); d.text(80, 174, "Navegador", 15, pes=700); d.text(80, 193, "HTML, CSS, JS", 13, SUAU)
    d.zona(190, 62, 582, 238, "Servidor", "g")
    d.bloc(290, 130, 150, 72, "Servidor web", "Apache o Nginx", c="t", ple=True); d.bloc(486, 130, 150, 72, "PHP-FPM", "executa el codi", c="l", ple=True)
    d.disc(686, 130, 86, 62, "o"); d.text(686, 182, "MariaDB", 15, TARONJA, pes=700); d.text(686, 201, "127.0.0.1:3306", 13, SUAU, mono=True)
    d.linia([(114, 130), (212, 130)], BLAU, 3, doble=True); d.text(152, 118, "443", 13, BLAU, pes=700); d.linia([(367, 130), (408, 130)], LILA, 3, doble=True); d.text(388, 106, ".php", 13, LILA, pes=700, mono=True); d.linia([(563, 130), (640, 130)], TARONJA, 3, doble=True); d.text(602, 118, "SQL", 13, TARONJA, pes=700)
    for x, t, s in ((290, "Estàtics", "imatges, CSS: sense PHP"), (486, "Pujats i memòria cau", "fora del directori públic")): d.linia([(x, 168), (x, 208)], SUAU, 2.4, doble=True); d.caixa(x - 92, 212, 184, 66, FONS, SUAU, 8, 1.6); d.text(x, 240, t, 14, pes=700); d.text(x, 261, s, 13, SUAU)
    for i, (k, t, c) in enumerate((("502 o 503", "PHP-FPM no respon", "v"), ("504", "PHP-FPM triga massa", "v"), ("500", "el codi ha fallat", "o"), ("404", "el fitxer no hi és", "g"))): x = 28 + i * 189; d.caixa(x, 314, 177, 50, C[c][1], C[c][0], 8, 1.6); d.text(x + 88, 335, k, 16, C[c][0], pes=700, mono=True); d.text(x + 88, 354, t, 13)
    d.nota(378, "Amb PHP-FPM aturat, Nginx respon 502 i Apache, 503. El 500 es mira al registre de PHP; el 404, a la ruta.", "La base no ha d'escoltar a la xarxa si l'aplicació és a la mateixa màquina.")
    return d


def sessio():
    d = Dibuix("sessio-prg", 560, "Entrar, desar i recarregar sense duplicar",
        "El navegador envia el formulari d'entrada. El servidor comprova la contrasenya, crea un identificador nou i l'envia en una galeta. Cada petició següent porta la galeta. Després de desar, el servidor respon 303 i el navegador demana la llista.")
    for x, n, s, c in ((120, "Navegador", "té la galeta", BLAU), (680, "Servidor", "té les dades de la sessió", TEAL)): (d.pc if c == BLAU else d.servidor)(x, 92, c); d.text(x, 134, n, 15, pes=700); d.text(x, 152, s, 13, SUAU); d.linia([(x, 162), (x, 474)], VORA, 2, "5 5")
    for i, (a, t, s, c) in enumerate(((1, "POST /entra · usuari i contrasenya", "", BLAU), (0, "Set-Cookie: identificador NOU", "HttpOnly · Secure · SameSite: un guió no la pot llegir", TEAL), (1, "POST /prestecs · galeta i testimoni CSRF", "sense el testimoni correcte, es rebutja", BLAU), (0, "303 → /prestecs", "desat. No torna cap pàgina", TARONJA), (1, "GET /prestecs · galeta", "si ara es recarrega, es repeteix això i no l'alta", BLAU), (0, "200 · la llista", "", TEAL))):
        y = 190 + i * 50; x1, x2 = (122, 676) if a else (678, 124); d.linia([(x1, y), (x2, y)], c, 2.8, fletxa=True); d.etiqueta(400, y - 1, t, c, FONS, 14); d.numero(156 if a else 644, y, i + 1, c); d.text(400, y + 27, s, 13, SUAU)
    d.nota(488, "Identificador nou en entrar: si algú n'havia plantat un de conegut, ja no li serveix.", "En sortir, la sessió es destrueix al servidor. Esborrar la galeta no és suficient.")
    return d


def injeccio():
    d = Dibuix("injeccio-preparada", 440, "Concatenar o preparar: la diferència és qui decideix",
        "Si el text de l'usuari s'enganxa a la consulta, pot canviar-ne el sentit i tornar tots els socis. Amb una consulta preparada, l'ordre i la dada viatgen separades i la dada no es pot convertir en ordre.")
    d.text(28, 76, "Algú escriu al camp del nom:", 14, anc="start"); d.caixa(234, 58, 150, 28, FONS, TINTA, 5, 1.6); d.text(309, 77, "' OR '1'='1", 14, pes=700, mono=True)
    d.zona(28, 100, 744, 126, "Concatenada", "v"); d.text(44, 152, "SELECT * FROM soci WHERE nom = '", 14, anc="start", mono=True); d.caixa(318, 136, 104, 24, FONS, VERMELL, 4, 1.8); d.text(370, 153, "' OR '1'='1", 13, VERMELL, pes=700, mono=True); d.text(426, 152, "'", 14, anc="start", mono=True)
    d.text(44, 184, "El text s'ha convertit en part de l'ordre.", 14, anc="start"); d.creu(58, 207); d.text(80, 212, "Torna tots els socis.", 15, VERMELL, "start", 700)
    d.zona(28, 240, 744, 126, "Preparada", "t"); d.text(44, 292, "SELECT * FROM soci WHERE nom = ?", 14, anc="start", mono=True); d.text(400, 292, "+", 18, pes=700); d.caixa(424, 276, 150, 24, FONS, TEAL, 4, 1.8); d.text(499, 293, "' OR '1'='1", 13, TEAL, pes=700, mono=True); d.text(590, 292, "a part, com a dada", 13, SUAU, "start")
    d.text(44, 324, "L'ordre ja està decidida abans que arribi la dada.", 14, anc="start"); d.be(58, 347); d.text(80, 352, "Busca algú que es digui literalment així: zero files.", 15, TEAL, "start", 700)
    d.nota(380, "Un nom de taula o de columna no es pot passar com a paràmetre: es tria d'una llista tancada.")
    return d


def nmesu():
    d = Dibuix("problema-n-mes-1", 400, "51 viatges o un de sol",
        "Mostrar 50 llibres amb els seus préstecs fent una consulta per llibre són 51 viatges a la base. Amb una composició és una sola consulta.")
    for x, t, c in ((28, "Una consulta per llibre", "v"), (412, "Una composició", "t")):
        d.zona(x, 62, 360, 236, t, c); d.caixa(x + 20, 100, 90, 130, FONS, C[c][0], 8, 1.8); d.text(x + 65, 170, "Aplicació", 14, pes=700); d.disc(x + 300, 165, 84, 120, c); d.text(x + 300, 172, "Base", 14, pes=700)
    for i in range(8): d.linia([(142, 108 + i * 15), (282, 108 + i * 15)], VERMELL, 1.8, doble=True)
    d.linia([(526, 165), (666, 165)], TEAL, 4, doble=True); d.text(596, 150, "JOIN", 14, TEAL, pes=700, mono=True)
    d.text(208, 252, "1 + 50 = 51 consultes", 18, VERMELL, pes=700); d.text(208, 280, "a 2 ms per viatge: 102 ms", 14); d.text(592, 252, "1 consulta", 18, TEAL, pes=700); d.text(592, 280, "a 2 ms per viatge: 2 ms", 14)
    d.nota(314, "Només es compta el viatge, no la feina de la base. Amb 1.000 llibres, la primera passa de dos segons.", "Amb cent llibres de prova no es nota. Per això es mira el nombre de consultes, no només el temps.")
    return d


def capes_gestor():
    d = Dibuix("capes-gestor", 420, "Què es pot tocar en un WordPress",
        "El nucli no s'edita mai perquè cada actualització el sobreescriu. Els canvis van en una extensió pròpia o en un tema fill. El contingut és a la base de dades i els fitxers pujats a uploads.")
    for y, t, s, r, c, ok in ((66, "Nucli", "wp-admin, wp-includes", "no es toca: l'actualització ho esborraria", "v", 0), (122, "Tema i extensions d'altri", "themes, plugins", "no s'editen: s'adapten amb ganxos o tema fill", "o", 0), (178, "Extensió pròpia", "plugins/empresa-…", "el que ha de continuar si canvia el tema", "t", 1), (234, "Tema fill", "themes/empresa", "l'aspecte: theme.json i plantilles", "t", 1)):
        d.caixa(28, y, 744, 48, C[c][1], C[c][0], 8, 1.7); d.text(44, y + 30, t, 15, C[c][0], "start", 700); d.text(246, y + 30, s, 13, anc="start", mono=True); d.text(734, y + 30, r, 13, anc="end"); (d.be if ok else d.creu)(754, y + 24)
    d.disc(150, 320, 90, 50, "b"); d.text(206, 316, "Base de dades", 15, BLAU, "start", 700); d.text(206, 335, "contingut, opcions i canvis de l'editor", 13, SUAU, "start"); d.full(510, 318, BLAU); d.text(534, 316, "wp-content/uploads", 14, BLAU, "start", 700, True); d.text(534, 335, "els fitxers pujats", 13, SUAU, "start")
    d.nota(360, "«He canviat el fitxer i no passa res»: el que s'ha desat des de l'editor és a la base, i guanya.")
    return d


def editor():
    d = Dibuix("editor-extern", 440, "Tres màquines que s'han de poder parlar",
        "El navegador obre un document a la plataforma i rep un testimoni. Amb el testimoni obre l'editor. L'editor demana el fitxer directament a la plataforma i l'hi torna quan es desa.")
    d.pc(110, 210, BLAU); d.text(110, 254, "Navegador", 15, pes=700)
    d.bloc(600, 110, 250, 72, "Plataforma", "fitxers i usuaris", c="t", ple=True); d.bloc(600, 318, 250, 72, "Editor de documents", "només edita", c="l", ple=True)
    d.linia([(146, 190), (472, 104)], BLAU, 3, doble=True); d.numero(176, 176, 1, BLAU); d.etiqueta(324, 142, "obre el document → testimoni", TEAL, FONS, 13)
    d.linia([(146, 230), (472, 320)], BLAU, 3, doble=True); d.numero(176, 244, 2, LILA); d.etiqueta(318, 280, "obre l'editor amb el testimoni", LILA, FONS, 13)
    d.linia([(600, 148), (600, 280)], TARONJA, 3.4, doble=True); d.numero(600, 190, 3, TARONJA); d.text(620, 195, "demana el fitxer", 14, TARONJA, "start", 600); d.numero(600, 238, 4, TARONJA); d.text(620, 243, "el torna quan es desa", 14, TARONJA, "start", 600)
    d.nota(370, "El camí 3 és el que s'oblida. Si falla: l'editor resol el nom de la plataforma? Confia en el certificat?", "Hi ha un tallafocs al mig? Es prova des de la màquina de l'editor, no des del navegador.")
    return d


desa(cami, sessio, injeccio, nmesu, capes_gestor, editor)
