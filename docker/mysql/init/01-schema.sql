CREATE DATABASE IF NOT EXISTS csv_app
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE csv_app;

CREATE TABLE IF NOT EXISTS registros (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(150) NOT NULL,
  cpf VARCHAR(20) NOT NULL,
  endereco VARCHAR(255) NOT NULL,
  data_nascimento DATE NULL,
  valor DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY registros_cpf_unique (cpf),
  KEY registros_nome_index (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
