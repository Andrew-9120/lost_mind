USE lost_mind_books;

CREATE TABLE IF NOT EXISTS clientes (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nome VARCHAR(140) NOT NULL,
 email VARCHAR(160) NOT NULL UNIQUE,
 telefone VARCHAR(30) NULL,
 senha_hash VARCHAR(255) NOT NULL,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Execute este arquivo uma única vez em bancos que já tinham a tabela pedidos.
ALTER TABLE pedidos
 ADD COLUMN cliente_id INT NULL AFTER id,
 ADD INDEX idx_pedidos_cliente (cliente_id),
 ADD CONSTRAINT fk_pedido_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL;

INSERT IGNORE INTO clientes (nome,email,telefone,senha_hash)
VALUES ('Cliente Demonstração','cliente@lostmindbooks.local','(00) 90000-0000','$2y$12$NBBBTS4RXCzQuMtbDR8fPOlKveFM6cS5vZVFjFyezwMnxCt7Zyyke');
