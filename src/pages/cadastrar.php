<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/helpers.php';

$erro = trim((string) ($_GET['erro'] ?? ''));
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Novo livro | Lost Mind Books</title>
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
            <a class="nav-link" href="livros.php">▤ <span>Acervo de livros</span></a>
            <a class="nav-link active" href="cadastrar.php">＋ <span>Cadastrar livro</span></a>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <span class="eyebrow">EXPANDA SUA BIBLIOTECA</span>
                    <h1>Cadastrar livro</h1>
                </div>
            </header>

            <section class="panel form-panel">
                <?php if ($erro !== ''): ?>
                    <p class="alert"><?= e($erro) ?></p>
                <?php endif; ?>

                <form
                    action="../actions/salvar.php"
                    method="post"
                    enctype="multipart/form-data"
                    class="book-form"
                    id="bookForm"
                >
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                    <label>
                        Título *
                        <input type="text" name="titulo" maxlength="180" required>
                    </label>

                    <label>
                        Autor *
                        <input type="text" name="autor" maxlength="150" required>
                    </label>

                    <label>
                        Categoria *
                        <input
                            type="text"
                            name="categoria"
                            maxlength="100"
                            required
                            placeholder="Ex.: Fantasia, Romance, Terror"
                        >
                    </label>

                    <label>
                        Editora
                        <input type="text" name="editora" maxlength="120">
                    </label>

                    <label>
                        Ano de publicação
                        <input type="number" name="ano_publicacao" min="1" max="2100">
                    </label>

                    <label>
                        Preço (R$) *
                        <input type="number" name="preco" min="0" step="0.01" required>
                    </label>

                    <label>
                        Quantidade em estoque *
                        <input type="number" name="quantidade" min="0" step="1" required>
                    </label>

                    <label class="full">
                        Capa do livro (JPG, PNG ou WEBP; até 2 MB)
                        <input type="file" name="capa" accept=".jpg,.jpeg,.png,.webp">
                    </label>

                    <div class="form-actions">
                        <a class="button button-ghost" href="livros.php">Cancelar</a>
                        <button class="button button-primary" type="submit">Salvar livro</button>
                    </div>
                </form>
            </section>
        </main>
    </div>
</body>
</html>