<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/database.php';
require dirname(__DIR__) . '/includes/helpers.php';

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$stmt = db()->prepare('SELECT * FROM livros WHERE id = ?');
$stmt->execute([$id ?: 0]);
$livro = $stmt->fetch();

if (!$livro) {
    http_response_code(404);
    exit('Livro não encontrado. <a href="livros.php">Voltar</a>');
}

$anoValue = $livro['ano_publicacao'] !== null ? (string) $livro['ano_publicacao'] : '';
$precoValue = $livro['preco'] !== null ? (string) $livro['preco'] : '';
$quantidadeValue = (int) ($livro['quantidade'] ?? 0);
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar livro | Lost Mind Books</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="../index.php">
                <img src="../assets/img/logo.png" alt="" onerror="this.style.display='none'">
                <span>
                    <strong>LOST MIND</strong>
                    <small>BOOKS · ACERVO DIGITAL</small>
                </span>
            </a>

            <p class="nav-caption">BIBLIOTECA</p>
            <a class="nav-link" href="../index.php">▦ <span>Dashboard</span></a>
            <a class="nav-link active" href="livros.php">▤ <span>Acervo de livros</span></a>
            <a class="nav-link" href="cadastrar.php">＋ <span>Cadastrar livro</span></a>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <span class="eyebrow">ATUALIZAÇÃO DO CATÁLOGO</span>
                    <h1>Editar livro</h1>
                </div>
            </header>

            <section class="panel form-panel">
                <form
                    action="../actions/atualizar.php"
                    method="post"
                    enctype="multipart/form-data"
                    class="book-form"
                >
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $livro['id'] ?>">

                    <label>
                        Título *
                        <input
                            type="text"
                            name="titulo"
                            required
                            maxlength="180"
                            value="<?= e((string) ($livro['titulo'] ?? '')) ?>"
                        >
                    </label>

                    <label>
                        Autor *
                        <input
                            type="text"
                            name="autor"
                            required
                            maxlength="150"
                            value="<?= e((string) ($livro['autor'] ?? '')) ?>"
                        >
                    </label>

                    <label>
                        Categoria *
                        <input
                            type="text"
                            name="categoria"
                            required
                            maxlength="100"
                            value="<?= e((string) ($livro['categoria'] ?? '')) ?>"
                        >
                    </label>

                    <label>
                        Editora
                        <input
                            type="text"
                            name="editora"
                            maxlength="120"
                            value="<?= e((string) ($livro['editora'] ?? '')) ?>"
                        >
                    </label>

                    <label>
                        Ano
                        <input
                            type="number"
                            name="ano_publicacao"
                            min="1"
                            max="2100"
                            value="<?= e($anoValue) ?>"
                        >
                    </label>

                    <label>
                        Preço *
                        <input
                            type="number"
                            name="preco"
                            min="0"
                            step="0.01"
                            required
                            value="<?= e($precoValue) ?>"
                        >
                    </label>

                    <label>
                        Quantidade *
                        <input
                            type="number"
                            name="quantidade"
                            min="0"
                            required
                            value="<?= $quantidadeValue ?>"
                        >
                    </label>

                    <label class="full">
                        Substituir capa
                        <input type="file" name="capa" accept=".jpg,.jpeg,.png,.webp">
                    </label>

                    <div class="form-actions">
                        <a class="button button-ghost" href="livros.php">Cancelar</a>
                        <button class="button button-primary" type="submit">Salvar alterações</button>
                    </div>
                </form>
            </section>
        </main>
    </div>
</body>
</html>