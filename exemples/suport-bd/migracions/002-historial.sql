-- El número de tiquet el posa la base, i cada canvi d'estat queda apuntat.
ALTER TABLE tiquets MODIFY id INTEGER NOT NULL AUTO_INCREMENT;
CREATE TABLE historial (
    id         INTEGER     AUTO_INCREMENT PRIMARY KEY,
    tiquet_id  INTEGER     NOT NULL,
    empleat_id INTEGER     NOT NULL,
    abans      VARCHAR(10) NOT NULL,
    despres    VARCHAR(10) NOT NULL,
    moment     DATETIME    NOT NULL,
    FOREIGN KEY (tiquet_id) REFERENCES tiquets (id),
    FOREIGN KEY (empleat_id) REFERENCES empleats (id)
);
