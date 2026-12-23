-- Com a root de MariaDB. Canvia les dues contrasenyes abans d'executar-lo.
CREATE USER 'suport_migra'@'localhost' IDENTIFIED BY 'CANVIA-LA-1';
GRANT SELECT, INSERT, UPDATE, CREATE, ALTER, INDEX, REFERENCES ON empresa.* TO 'suport_migra'@'localhost';

CREATE USER 'suport_app'@'localhost' IDENTIFIED BY 'CANVIA-LA-2';
