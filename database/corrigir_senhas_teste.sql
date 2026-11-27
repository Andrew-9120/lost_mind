-- Garante que o usuário inicial ADM001 esteja ativo e com senha válida (Admin@12345)
USE lost_mind_books;

INSERT INTO usuarios (nome, codigo_acesso, email, senha_hash, perfil, ativo)
VALUES (
  'Administrador Principal',
  'ADM001',
  'admin@lostmindbooks.local',
  '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm',
  'admin',
  1
)
ON DUPLICATE KEY UPDATE
  ativo = 1,
  perfil = 'admin';
