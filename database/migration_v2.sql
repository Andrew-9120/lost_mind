-- Migração para quem já tinha o banco da versão inicial do Lost Mind Books.
-- Faça backup antes. Execute no banco lost_mind_books pelo phpMyAdmin.
ALTER TABLE livros
  ADD COLUMN descricao TEXT NULL AFTER quantidade,
  ADD COLUMN ativo TINYINT(1) NOT NULL DEFAULT 1 AFTER capa;

-- Depois de executar este arquivo, execute também database/init.sql para criar
-- usuarios, pedidos e pedido_itens e inserir o administrador de demonstração.
