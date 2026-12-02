-- Banco de dados da COPA ETEC
CREATE DATABASE IF NOT EXISTS copa_etec CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE copa_etec;

-- Uma equipe inscrita. "posicao" guarda o resultado do sorteio (1 a 8) no chaveamento.
CREATE TABLE IF NOT EXISTS equipes (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome          VARCHAR(40)  NOT NULL UNIQUE,
  capitao       VARCHAR(60)  NOT NULL,
  turma         VARCHAR(40)  NOT NULL,
  num_jogadores TINYINT UNSIGNED NOT NULL,
  posicao       TINYINT UNSIGNED NULL UNIQUE,
  criada_em     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT ck_num_jogadores CHECK (num_jogadores BETWEEN 5 AND 22),
  CONSTRAINT ck_posicao CHECK (posicao IS NULL OR posicao BETWEEN 1 AND 8)
) ENGINE=InnoDB;

-- Jogadores de cada equipe (o jogador 1 é sempre o capitão).
CREATE TABLE IF NOT EXISTS jogadores (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  equipe_id INT UNSIGNED NOT NULL,
  numero    TINYINT UNSIGNED NOT NULL,
  nome      VARCHAR(60) NOT NULL,
  UNIQUE (equipe_id, numero),
  FOREIGN KEY (equipe_id) REFERENCES equipes(id) ON DELETE CASCADE
) ENGINE=InnoDB;
