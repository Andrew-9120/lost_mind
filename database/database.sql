CREATE DATABASE IF NOT EXISTS lost_mind_books
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE lost_mind_books;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  codigo_acesso VARCHAR(30) NOT NULL UNIQUE,
  email VARCHAR(160) NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NOT NULL,
  perfil ENUM('admin', 'funcionario') NOT NULL DEFAULT 'funcionario',
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS livros (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(180) NOT NULL,
  autor VARCHAR(140) NOT NULL,
  categoria VARCHAR(100) NOT NULL,
  editora VARCHAR(120) NULL,
  ano_publicacao SMALLINT NULL,
  preco DECIMAL(10, 2) NOT NULL,
  quantidade INT NOT NULL DEFAULT 0,
  descricao TEXT NULL,
  capa VARCHAR(255) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_livros_titulo (titulo),
  INDEX idx_livros_autor (autor),
  INDEX idx_livros_categoria (categoria)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pedidos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(40) NOT NULL UNIQUE,
  cliente_nome VARCHAR(140) NOT NULL,
  cliente_email VARCHAR(160) NOT NULL,
  cliente_telefone VARCHAR(40) NULL,
  endereco VARCHAR(200) NOT NULL,
  cidade VARCHAR(100) NOT NULL,
  estado CHAR(2) NOT NULL,
  cep VARCHAR(20) NOT NULL,
  forma_pagamento VARCHAR(40) NOT NULL,
  pagamento_status ENUM('pendente', 'confirmado', 'estornado') NOT NULL DEFAULT 'pendente',
  status ENUM('recebido', 'em_separacao', 'enviado', 'concluido', 'cancelado') NOT NULL DEFAULT 'recebido',
  total DECIMAL(10, 2) NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pedido_itens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT UNSIGNED NOT NULL,
  livro_id INT UNSIGNED NULL,
  titulo_livro VARCHAR(180) NOT NULL,
  quantidade INT NOT NULL,
  preco_unitario DECIMAL(10, 2) NOT NULL,
  total_item DECIMAL(10, 2) NOT NULL,
  CONSTRAINT fk_itens_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  CONSTRAINT fk_itens_livro FOREIGN KEY (livro_id) REFERENCES livros(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO livros (titulo, autor, categoria, editora, ano_publicacao, preco, quantidade, descricao, capa, ativo)
VALUES
  ('Arquitetura Limpa na Prática', 'Robert C. Martin', 'Tecnologia', 'Alta Books', 2023, 89.90, 12, 'Princípios de organização de sistemas e separação de responsabilidades.', NULL, 1),
  ('Noites de Nevoeiro e Cinzas', 'Helena Vasconcelos', 'Ficção', 'Aurora Editorial', 2024, 54.00, 8, 'Romance contemporâneo ambientado em uma livraria antiga.', NULL, 1),
  ('Fundamentos de Banco de Dados Relacionais', 'Carlos Alberto Silva', 'Computação', 'Novatec', 2022, 74.50, 15, 'Modelagem, normalização e consultas seguras com SQL.', NULL, 1)
ON DUPLICATE KEY UPDATE titulo = VALUES(titulo);
