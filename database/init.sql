CREATE DATABASE IF NOT EXISTS lost_mind_books CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lost_mind_books;

CREATE TABLE IF NOT EXISTS usuarios (
 id INT AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(120) NOT NULL,
 codigo_acesso VARCHAR(30) NOT NULL UNIQUE, email VARCHAR(160) NULL UNIQUE,
 senha_hash VARCHAR(255) NOT NULL, perfil ENUM('admin','funcionario') NOT NULL DEFAULT 'funcionario',
 ativo TINYINT(1) NOT NULL DEFAULT 1, criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS clientes (
 id INT AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(140) NOT NULL, email VARCHAR(160) NOT NULL UNIQUE,
 telefone VARCHAR(30) NULL, senha_hash VARCHAR(255) NOT NULL, ativo TINYINT(1) NOT NULL DEFAULT 1,
 criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP, atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS livros (
 id INT AUTO_INCREMENT PRIMARY KEY, titulo VARCHAR(180) NOT NULL, autor VARCHAR(140) NOT NULL,
 categoria VARCHAR(90) NOT NULL, editora VARCHAR(140) NULL, ano_publicacao SMALLINT NULL,
 preco DECIMAL(10,2) NOT NULL, quantidade INT NOT NULL DEFAULT 0, descricao TEXT NULL,
 capa VARCHAR(255) NULL, ativo TINYINT(1) NOT NULL DEFAULT 1,
 criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP, atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_livros_titulo(titulo), INDEX idx_livros_autor(autor), INDEX idx_livros_categoria(categoria)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS pedidos (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, cliente_id INT NULL, codigo VARCHAR(24) NOT NULL UNIQUE,
 cliente_nome VARCHAR(140) NOT NULL, cliente_email VARCHAR(160) NOT NULL,
 cliente_telefone VARCHAR(30) NOT NULL, endereco VARCHAR(255) NOT NULL,
 cidade VARCHAR(100) NOT NULL, estado VARCHAR(80) NOT NULL, cep VARCHAR(15) NOT NULL,
 subtotal DECIMAL(10,2) NOT NULL, frete DECIMAL(10,2) NOT NULL DEFAULT 0,
 total DECIMAL(10,2) NOT NULL, forma_pagamento ENUM('pix','dinheiro','cartao_na_entrega') NOT NULL,
 status ENUM('recebido','em_separacao','enviado','concluido','cancelado') NOT NULL DEFAULT 'recebido',
 pagamento_status ENUM('pendente','confirmado','estornado') NOT NULL DEFAULT 'pendente',
 observacoes TEXT NULL, criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP, atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_pedidos_status(status), INDEX idx_pedidos_data(criado_em), INDEX idx_pedidos_cliente(cliente_id),
 CONSTRAINT fk_pedido_cliente FOREIGN KEY(cliente_id) REFERENCES clientes(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS pedido_itens (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, pedido_id BIGINT NOT NULL, livro_id INT NULL,
 titulo_livro VARCHAR(180) NOT NULL, autor_livro VARCHAR(140) NOT NULL,
 quantidade INT NOT NULL, preco_unitario DECIMAL(10,2) NOT NULL, total_item DECIMAL(10,2) NOT NULL,
 CONSTRAINT fk_item_pedido FOREIGN KEY(pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
 CONSTRAINT fk_item_livro FOREIGN KEY(livro_id) REFERENCES livros(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO usuarios (nome,codigo_acesso,email,senha_hash,perfil) VALUES
('Administradora','ADM001','admin@lostmindbooks.local','$2y$12$0.CRoq7wCiOTlDMjiQGR7uYsv1xeKQduYCuj84F7/jrdgc.OJjJUK','admin');
INSERT INTO livros (titulo,autor,categoria,editora,ano_publicacao,preco,quantidade,descricao) VALUES
('A Biblioteca da Meia-Noite','Matt Haig','Fantasia','Bertrand Brasil',2021,49.90,12,'Entre a vida e a morte existe uma biblioteca onde cada livro oferece uma nova possibilidade.'),
('O Nome do Vento','Patrick Rothfuss','Fantasia','Arqueiro',2009,59.90,8,'Uma narrativa de fantasia sobre música, magia e memória.'),
('Coraline','Neil Gaiman','Fantasia','Intrínseca',2003,39.90,15,'Uma menina encontra uma porta para uma versão inquietante de sua própria casa.')
ON DUPLICATE KEY UPDATE titulo=VALUES(titulo);

INSERT IGNORE INTO clientes (nome,email,telefone,senha_hash) VALUES ('Cliente Demonstração','cliente@lostmindbooks.local','(00) 90000-0000','$2y$12$NBBBTS4RXCzQuMtbDR8fPOlKveFM6cS5vZVFjFyezwMnxCt7Zyyke');
