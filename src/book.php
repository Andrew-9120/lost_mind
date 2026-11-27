<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$bookId = (int) ($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM livros WHERE id = ? AND ativo = 1');
$stmt->execute([$bookId]);
$book = $stmt->fetch();

if (!$book) {
    http_response_code(404);
    exit('Livro não encontrado.');
}

$title = (string) ($book['titulo'] ?? '');
$author = (string) ($book['autor'] ?? '');
$category = (string) ($book['categoria'] ?? '');
$description = (string) ($book['descricao'] ?? '');
$price = (float) ($book['preco'] ?? 0);
$stock = (int) ($book['quantidade'] ?? 0);
$coverSrc = cover_url($book['capa'] ?? null);
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Lost Mind Books</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="store-body">
    <header class="store-header">
        <a class="store-brand" href="index.php">LOST MIND <small>BOOKS & STORIES</small></a>
        <nav>
            <a href="index.php">Voltar ao catálogo</a>
            <a href="cart.php">Carrinho</a>
        </nav>
    </header>

    <main class="detail-wrap">
        <img src="<?= e($coverSrc) ?>" alt="Capa de <?= e($title) ?>">

        <div>
            <span class="category-pill"><?= e($category) ?></span>
            <h1><?= e($title) ?></h1>
            <p class="muted">Por <?= e($author) ?></p>

            <p>
                <?= nl2br(e($description !== '' ? $description : 'Uma nova leitura espera por você.')) ?>
            </p>

            <h2><?= e(money($price)) ?></h2>
            <p><?= $stock ?> unidade(s) disponíveis</p>

            <form method="post" action="cart.php">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="livro_id" value="<?= (int) $book['id'] ?>">
                <button
                    class="button button-primary"
                    type="submit"
                    <?= $stock <= 0 ? 'disabled' : '' ?>
                >
                    <?= $stock > 0 ? 'Adicionar ao carrinho' : 'Sem estoque' ?>
                </button>
            </form>
        </div>
    </main>
</body>
</html>