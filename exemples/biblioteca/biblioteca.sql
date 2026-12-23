-- La biblioteca de la teoria (SQLite, per no necessitar cap servidor).
CREATE TABLE llibres (
    id        INTEGER PRIMARY KEY,
    titol     TEXT NOT NULL,
    any       INTEGER NOT NULL CHECK (any BETWEEN 1450 AND 2100),
    exemplars INTEGER NOT NULL CHECK (exemplars >= 0)
);
CREATE TABLE prestecs (
    id        INTEGER PRIMARY KEY,
    llibre_id INTEGER NOT NULL REFERENCES llibres (id),
    soci      TEXT NOT NULL,
    dia       TEXT NOT NULL
);
INSERT INTO llibres (id, titol, any, exemplars) VALUES
    (1, 'Xarxes per a tothom',     2024, 3),
    (2, 'Linux de cap a peus',     2025, 1),
    (3, 'Criptografia pas a pas',  2023, 2),
    (4, 'Bases de dades <i> SQL',  2022, 0);
