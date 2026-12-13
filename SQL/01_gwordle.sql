--
-- Database: `gwordle`
--
-- --------------------------------------------------------

START TRANSACTION;

--
-- Create database `gwordle`
--
DROP DATABASE IF EXISTS gwordle;
CREATE DATABASE gwordle;
USE gwordle;

--
-- Create `words` table
--
CREATE TABLE words (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  word   CHAR(5) NOT NULL,
  wordle CHAR(5) DEFAULT NULL,
  day    DATE DEFAULT NULL,
  ext    BOOLEAN DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Create `user` table
--
CREATE TABLE user (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nick       VARCHAR(50) NOT NULL,
  oauth_id   VARCHAR(50) NOT NULL,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(100) NOT NULL,
  img        VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Create `ranking` system
--
CREATE TABLE championship (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    month      CHAR(7) NOT NULL,         -- es. 2023-11
    start_id   INT UNSIGNED NOT NULL,    -- id della prima partita del mese
    end_id     INT UNSIGNED NOT NULL,    -- id dell'ultima partita del mese
    first      TEXT NULL DEFAULT NULL,   -- nick del vincitore del mese
    second     TEXT NULL DEFAULT NULL,   -- nick del secondo classificato del mese
    third      TEXT NULL DEFAULT NULL,   -- nick del terzo classificato del mese
    note       TEXT NULL DEFAULT NULL,   -- note aggiuntive sul campionato
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_month (month),
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE games (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    play_date     DATE NOT NULL,
    wordle_num    INT UNSIGNED NOT NULL,       -- es. 1991
    solution_word CHAR(5) NULL DEFAULT NULL,   -- per salvare la parola del giorno
    UNIQUE KEY uq_play_date  (play_date),
    UNIQUE KEY uq_wordle_num (wordle_num)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE scores (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    game_id    INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,
    tries      TINYINT UNSIGNED NULL,   -- 1..6 = risolto in N tentativi | NULL = 'X' (not solved)
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_game_user (game_id, user_id),
    INDEX idx_user_game (user_id, game_id),

    CONSTRAINT fk_scores_game FOREIGN KEY (game_id)
        REFERENCES games (id) ON DELETE CASCADE,
    CONSTRAINT fk_scores_user FOREIGN KEY (user_id)
        REFERENCES user (id) ON DELETE RESTRICT,
    CONSTRAINT chk_tries CHECK (tries IS NULL OR tries BETWEEN 0 AND 6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Create `gwordle` user
--
DROP USER IF EXISTS `gwordle`@`localhost`;
CREATE USER `gwordle`@`localhost` IDENTIFIED BY '<insert your password here>';
GRANT SELECT,INSERT,UPDATE ON `gwordle`.* TO `gwordle`@`localhost`;

COMMIT;
-- --------------------------------------------------------