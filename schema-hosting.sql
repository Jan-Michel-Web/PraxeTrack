-- PraxeTrack database schema for shared hosting
-- Import this file into the database created in the hosting control panel.
-- Do NOT add CREATE DATABASE or USE here: the host assigns the database name.

CREATE TABLE IF NOT EXISTS uzivatele (
    id_uzivatel INT UNSIGNED NOT NULL AUTO_INCREMENT,
    role VARCHAR(20) NOT NULL DEFAULT 'zak',
    jmeno VARCHAR(80) NOT NULL,
    prijmeni VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL,
    heslo_hash VARCHAR(255) NOT NULL,
    vytvoreno TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_uzivatel),
    UNIQUE KEY uq_uzivatele_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS praxe (
    id_praxe INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_uzivatel_zak INT UNSIGNED NOT NULL,
    skolni_rok CHAR(9) NOT NULL,
    trida VARCHAR(20) NOT NULL,
    firma VARCHAR(190) NOT NULL,
    datum_od DATE NOT NULL,
    datum_do DATE NOT NULL,
    poznamka TEXT NULL,
    vytvoreno TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    naposledy_upraven TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_praxe),
    KEY idx_praxe_user (id_uzivatel_zak),
    CONSTRAINT fk_praxe_uzivatel FOREIGN KEY (id_uzivatel_zak)
        REFERENCES uzivatele (id_uzivatel) ON DELETE CASCADE,
    CONSTRAINT chk_praxe_dates CHECK (datum_do >= datum_od)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS praxe_lokace (
    id_lokace INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_praxe INT UNSIGNED NOT NULL,
    ulice VARCHAR(160) NOT NULL,
    popisne_cislo VARCHAR(30) NOT NULL,
    mesto VARCHAR(100) NOT NULL,
    psc VARCHAR(10) NOT NULL,
    poznamka TEXT NULL,
    PRIMARY KEY (id_lokace),
    KEY idx_lokace_praxe (id_praxe),
    CONSTRAINT fk_lokace_praxe FOREIGN KEY (id_praxe)
        REFERENCES praxe (id_praxe) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS praxe_kontakty (
    id_kontakt INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_praxe INT UNSIGNED NOT NULL,
    jmeno VARCHAR(80) NOT NULL,
    prijmeni VARCHAR(80) NOT NULL,
    telefon VARCHAR(30) NOT NULL,
    email VARCHAR(190) NOT NULL,
    poznamka TEXT NULL,
    PRIMARY KEY (id_kontakt),
    KEY idx_kontakty_praxe (id_praxe),
    CONSTRAINT fk_kontakty_praxe FOREIGN KEY (id_praxe)
        REFERENCES praxe (id_praxe) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS praxe_casy (
    id_cas INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_praxe INT UNSIGNED NOT NULL,
    den_datum DATE NOT NULL,
    cas_od TIME NOT NULL,
    cas_do TIME NOT NULL,
    celkem_min INT GENERATED ALWAYS AS ((TIME_TO_SEC(TIMEDIFF(cas_do, cas_od)) DIV 60)) STORED,
    poznamka TEXT NULL,
    PRIMARY KEY (id_cas),
    UNIQUE KEY uq_praxe_den (id_praxe, den_datum),
    CONSTRAINT fk_casy_praxe FOREIGN KEY (id_praxe)
        REFERENCES praxe (id_praxe) ON DELETE CASCADE,
    CONSTRAINT chk_casy_delka CHECK (cas_do > cas_od AND (TIME_TO_SEC(TIMEDIFF(cas_do, cas_od)) DIV 60) >= 360)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
