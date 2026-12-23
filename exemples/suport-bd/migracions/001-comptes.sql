-- Qui pot entrar a l'aplicació. Les persones ja són a empleats.
CREATE TABLE comptes (
    empleat_id INTEGER      PRIMARY KEY,
    resum      VARCHAR(255) NOT NULL,
    rol        VARCHAR(10)  NOT NULL CHECK (rol IN ('empleat', 'tecnic')),
    actiu      INTEGER      NOT NULL DEFAULT 1 CHECK (actiu IN (0, 1)),
    FOREIGN KEY (empleat_id) REFERENCES empleats (id)
);
CREATE TABLE intents (
    id       INTEGER     AUTO_INCREMENT PRIMARY KEY,
    usuari   VARCHAR(30) NOT NULL,
    ip       VARCHAR(45) NOT NULL,
    moment   DATETIME    NOT NULL,
    resultat VARCHAR(5)  NOT NULL CHECK (resultat IN ('ok', 'error')),
    INDEX (usuari, ip, moment)
);
