DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS secrets;

CREATE TABLE users (
    id       INTEGER PRIMARY KEY,
    username TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    role     TEXT NOT NULL
);

INSERT INTO users (username, password, role) VALUES
    ('admin', 'S3cr3t-Adm1n-P@ss', 'admin'),
    ('alice', 'wonderland',        'user'),
    ('bob',   'builder',           'user');

CREATE TABLE secrets (
    id    INTEGER PRIMARY KEY,
    name  TEXT NOT NULL,
    value TEXT NOT NULL
);

INSERT INTO secrets (name, value) VALUES
    ('flag', 'flag{bl1nd_sqli_ftw}');
