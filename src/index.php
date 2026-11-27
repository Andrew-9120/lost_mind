<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

/**
 * Escapa caracteres especiais de LIKE (% e _) para busca literal.
 */
function escapeStoreLike(string $value): string
{
    return strtr($value, [
        '\\' => '\\\\',
        '%' => '\\%',
        '_' => '\\_',
    ]);
}

$pdo = db();
$query = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['categoria'] ?? ''));

$sql = 'SELECT * FROM livros WHERE ativo = 1 AND quantidade > 0';
$params = [];

if ($query !== '') {
    $pattern = '%' . escapeStoreLike($query) . '%';
    $sql .= " AND (titulo LIKE ? ESCAPE '\\\\' OR autor LIKE ? ESCAPE '\\\\' OR categoria LIKE ? ESCAPE '\\\\')";
    $params[] = $pattern;
    $params[] = $pattern;
    $params[] = $pattern;
}

if ($category !== '') {
    $sql .= ' AND categoria = ?';
    $params[] = $category;
}

$sql .= ' ORDER BY criado_em DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$categories = $pdo->query(
    'SELECT DISTINCT categoria FROM livros WHERE ativo = 1 ORDER BY categoria'
)->fetchAll(PDO::FETCH_COLUMN);

$cartSession = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
$cartCount = array_sum(array_map('intval', $cartSession));
$csrf = csrf_token();
$isCustomerLoggedIn = current_customer() !== null;
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lost Mind Books · Livraria</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="store-body">
    <header class="store-header">
        <a class="store-brand" href="index.php">
            <img src="assets/img/logo.png" alt="Lost Mind Books">
            <span>LOST MIND <small>BOOKS & STORIES</small></span>
        </a>

        <nav>
            <a href="index.php">Início</a>
            <a href="#catalogo">Catálogo</a>
            <a href="cart.php">Carrinho (<?= $cartCount ?>)</a>

            <?php if ($isCustomerLoggedIn): ?>
                <a href="account.php">Minha conta</a>
            <?php else: ?>
                <a href="customer.php?view=login">Entrar / Cadastrar</a>
            <?php endif; ?>

            <a class="button button-secondary" href="admin.php">Acesso da equipe</a>
        </nav>
    </header>

    <main class="store-main">
        <section class="store-hero">
            <div>
                <span class="eyebrow">UM UNIVERSO ENTRE PÁGINAS</span>
                <h1>Encontre sua próxima <em>obsessão literária.</em></h1>
                <p>Histórias que permanecem com você muito depois da última página.</p>
                <a class="button button-primary" href="#catalogo">Explorar catálogo</a>
            </div>
            <div class="hero-orbit">✦<span>LM</span>✧</div>
        </section>

        <section id="catalogo" class="catalog-section">
            <div class="section-heading">
                <div>
                    <span class="eyebrow">CURADORIA LITERÁRIA</span>
                    <h2>Nosso catálogo</h2>
                </div>
                <span class="muted"><?= count($books) ?> livro(s) disponíveis</span>
            </div>

            <form class="store-filter" method="get" id="storeFilter">
                <input
                    name="q"
                    id="storeSearch"
                    value="<?= e($query) ?>"
                    placeholder="Buscar por título, autor ou categoria"
                >

                <select name="categoria" id="storeCategory">
                    <option value="">Todas as categorias</option>
                    <?php foreach ($categories as $catOption): ?>
                        <?php $catName = (string) $catOption; ?>
                        <option value="<?= e($catName) ?>" <?= $category === $catName ? 'selected' : '' ?>>
                            <?= e($catName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button class="button button-primary" type="submit">Buscar</button>
            </form>

            <div class="product-grid" id="productGrid" data-csrf="<?= e($csrf) ?>">
                <?php foreach ($books as $book): ?>
                    <?php
                    $bookId = (int) $book['id'];
                    $bookTitle = (string) ($book['titulo'] ?? '');
                    $bookAuthor = (string) ($book['autor'] ?? '');
                    $bookCategory = (string) ($book['categoria'] ?? '');
                    $bookPrice = (float) ($book['preco'] ?? 0);
                    $bookStock = (int) ($book['quantidade'] ?? 0);
                    $bookUrl = 'book.php?id=' . $bookId;
                    ?>
                    <article class="product-card">
                        <a href="<?= e($bookUrl) ?>">
                            <img
                                src="<?= e(cover_url($book['capa'] ?? null)) ?>"
                                alt="Capa de <?= e($bookTitle) ?>"
                                loading="lazy"
                            >
                        </a>

                        <div class="product-info">
                            <span class="category-pill"><?= e($bookCategory) ?></span>
                            <h3><a href="<?= e($bookUrl) ?>"><?= e($bookTitle) ?></a></h3>
                            <p><?= e($bookAuthor) ?></p>
                            <strong><?= e(money($bookPrice)) ?></strong>
                            <small><?= $bookStock ?> em estoque</small>

                            <form method="post" action="cart.php">
                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="livro_id" value="<?= $bookId ?>">
                                <button
                                    class="button button-primary"
                                    type="submit"
                                    <?= $bookStock < 1 ? 'disabled' : '' ?>
                                >
                                    Adicionar ao carrinho
                                </button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>

                <?php if (!$books): ?>
                    <div class="empty-state">Nenhum livro encontrado. Tente outra busca.</div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer class="store-footer">
        © <?= date('Y') ?> LOST MIND BOOKS · Uma livraria para mentes curiosas.
    </footer>

    <script src="assets/js/catalog.js" defer></script>
</body>
</html>