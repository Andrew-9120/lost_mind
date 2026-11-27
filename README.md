# Lost Mind Books

**Sistema Web de Vendas e Gestão de Pedidos com Autenticação por Perfil (RBAC)** — catálogo online, carrinho, checkout e painel administrativo para uma livraria fictícia.

## Funcionalidades

### Loja / Front-office (cliente)
- Catálogo público com compra como visitante ou com conta de cliente.
- Cadastro, login e logout do comprador com senha protegida por hash.
- Área **Minha Conta** para editar nome, telefone e senha.
- Histórico dos pedidos associados à conta do comprador.
- Busca por título, autor ou categoria e filtro por categoria.
- Página de detalhes do livro, carrinho com atualização e remoção de itens.
- Checkout com dados de entrega e seleção de forma de pagamento.
- Cálculo demonstrativo de frete: **R$ 12,90**; gratuito a partir de **R$ 150,00**.
- Reserva/baixa de estoque dentro de transação e confirmação de pedido.

### Painel / Backoffice (equipe)
- Login por código exclusivo e senha armazenada com `password_hash`.
- Sessão regenerada após login, proteção CSRF e consultas PDO preparadas.
- Dashboard, cadastro/edição de livros, capas (`JPG`/`PNG`/`WEBP` até 2 MB) e busca de acervo.
- Gestão de pedidos: visualizar itens e dados, atualizar separação, envio, conclusão e pagamento.
- Cancelamento de pedido repõe o estoque uma única vez.

### Perfis de acesso (RBAC)
| Recurso | Funcionário | Administradora |
|---|---:|---:|
| Dashboard | Sim | Sim |
| Consultar e cadastrar/editar livros | Sim | Sim |
| Excluir livros | Não | Sim |
| Consultar e atualizar pedidos/pagamentos | Sim | Sim |
| Criar/desativar funcionários | Não | Sim |
| Relatórios financeiros | Não | Sim |

## Tecnologias
PHP 8.3, MySQL 8.4, PDO, HTML5, CSS3 responsivo, JavaScript (ES Modules, busca dinâmica e pré-visualização de capa), Apache e Docker Compose.

## Executar localmente

1. Instale e inicie o Docker Desktop.
2. Extraia o projeto e abra a pasta raiz no terminal.
3. Execute:

```bash
docker compose up -d --build