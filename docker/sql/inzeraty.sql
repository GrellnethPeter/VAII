SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS pouzivatelia (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    meno VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    heslo VARCHAR(255) NOT NULL,
    rola VARCHAR(10) NOT NULL DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS kategorie (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nazov VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS inzeraty (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nazov VARCHAR(100) NOT NULL,
    popis TEXT NOT NULL,
    cena DECIMAL(10,2) NOT NULL,
    mesto VARCHAR(60) NOT NULL,
    stav VARCHAR(20) NOT NULL DEFAULT 'aktivny',
    obrazok VARCHAR(255) NULL,
    datum DATETIME NOT NULL,
    kategoriaId INT UNSIGNED NULL,
    pouzivatelId INT UNSIGNED NOT NULL,
    CONSTRAINT fk_inzeraty_kategoria FOREIGN KEY (kategoriaId)
        REFERENCES kategorie (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_inzeraty_pouzivatel FOREIGN KEY (pouzivatelId)
        REFERENCES pouzivatelia (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- testovacie účty: admin / admin123, user / user123, user2 / user123
INSERT INTO pouzivatelia (meno, email, heslo, rola) VALUES
('admin', 'admin@bazar.test', '$2y$10$hF1im0RTvqlbfVWHMAY4m.3LtfkOUmSNpMF.DnjdLVqeP6S2HaPSW', 'admin'),
('user',  'user@bazar.test',  '$2y$10$z3yXPbp4.uy8FOZ.kDko7uwHFtl5K0sulMJxlxEq9hkNjHptKK8OW', 'user'),
('user2', 'user2@bazar.test', '$2y$10$z3yXPbp4.uy8FOZ.kDko7uwHFtl5K0sulMJxlxEq9hkNjHptKK8OW', 'user');

INSERT INTO kategorie (nazov) VALUES
('Elektronika'), ('Oblečenie'), ('Nábytok'), ('Šport'), ('Iné');

INSERT INTO inzeraty (nazov, popis, cena, mesto, stav, datum, kategoriaId, pouzivatelId) VALUES
('Horský bicykel', 'Málo používaný, 26 palcov.', 150.00, 'Žilina', 'aktivny', NOW(), 4, 2),
('Herný notebook', 'Dobrý stav, nová batéria.', 450.00, 'Martin', 'aktivny', NOW(), 1, 2),
('Kreslo', 'Kožené, drobné škrabance.', 45.00, 'Bratislava', 'ukonceny', NOW(), 3, 3);

CREATE TABLE IF NOT EXISTS spravy (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    text VARCHAR(1000) NOT NULL,
    datum DATETIME NOT NULL,
    inzeratId INT UNSIGNED NOT NULL,
    odosielatelId INT UNSIGNED NOT NULL,
    prijemcaId INT UNSIGNED NOT NULL,
    CONSTRAINT fk_spravy_inzerat FOREIGN KEY (inzeratId)
        REFERENCES inzeraty (id) ON DELETE CASCADE,
    CONSTRAINT fk_spravy_odosielatel FOREIGN KEY (odosielatelId)
        REFERENCES pouzivatelia (id) ON DELETE CASCADE,
    CONSTRAINT fk_spravy_prijemca FOREIGN KEY (prijemcaId)
        REFERENCES pouzivatelia (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO spravy (text, datum, inzeratId, odosielatelId, prijemcaId) VALUES
('Dobrý deň, je bicykel ešte dostupný?', NOW(), 1, 3, 2),
('Áno, je. Môžete si ho prísť pozrieť.', NOW(), 1, 2, 3);