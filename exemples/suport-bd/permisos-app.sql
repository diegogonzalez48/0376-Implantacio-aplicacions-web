-- Després de les migracions: l'aplicació només pot fer això.
GRANT SELECT (id, nom, usuari)          ON empresa.empleats  TO 'suport_app'@'localhost';
GRANT SELECT                            ON empresa.comptes   TO 'suport_app'@'localhost';
GRANT SELECT, INSERT                    ON empresa.intents   TO 'suport_app'@'localhost';
GRANT SELECT, INSERT, UPDATE (estat, tancat_el) ON empresa.tiquets TO 'suport_app'@'localhost';
GRANT INSERT                            ON empresa.historial TO 'suport_app'@'localhost';
