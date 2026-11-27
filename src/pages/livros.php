<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/database.php';
require dirname(__DIR__) . '/includes/helpers.php';

/**
 * Escapa caracteres especiais de LIKE (% e _) para busca literal.
 */
function escapeBooksLike(string $value): string
{
    return strtr($value, [
        '\\' => '\\\\',
        '%' => '\\%',
        '_' => '\\_',
    ]);
}

/**
 * Gera a URL de ordenação preservando a busca atual.
 */
function buildSortUrl(string $field, string $currentSort, string $currentDir, string $query): string
{
    $nextDir = ($field === $currentSort && $currentDir === 'ASC') ? 'DESC' : 'ASC';

    return '?' . http_build_query([
        'q' => $query,
        'sort' => $field,
        'dir' => $nextDir,
    ]);
}

/**
 * Gera a URL de paginação preservando busca, ordenação e direção.
 */
function buildPageUrl(int $pageNumber, string $query, string $sort, string $dir): string
{
    return '?' . http_build_query([
        'q' => $query,
        'sort' => $sort,
        'dir' => $dir,
        'page' => $pageNumber,
    ]);
}

$pdo = db();
$query = trim((string) ($_GET['q'] ?? ''));

$allowedSort = ['titulo', 'autor', 'preco', 'quantidade'];
$sort = (string) ($_GET['sort'] ?? 'titulo');
if (!in_array($sort, $allowedSort, true)) {
    $sort = 'titulo';
}

$dir = strtoupper((string) ($_GET['dir'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$whereClause = '';
$likePattern = null;

if ($query !== '') {
    $whereClause = ' WHERE titulo LIKE :q ESCAPE \'\\\\\'';
    $likePattern = '%' . escapeBooksLike($query) . '%';
}

$countSql = "SELECT COUNT(*) FROM livros{$whereClause}";
$countStmt = $pdo->prepare($countSql);
if ($likePattern !== null) {
    $countStmt->bindValue(':q', $likePattern, PDO::PARAM_STR);
}
$countStmt->execute();
$total = (int) $countStmt->fetchColumn();

$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$listSql = "SELECT * FROM livros{$whereClause} ORDER BY {$sort} {$dir} LIMIT :limit OFFSET :offset";
$listStmt = $pdo->prepare($listSql);
if ($likePattern !== null) {
    $listStmt->bindValue(':q', $likePattern, PDO::PARAM_STR);
}
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$books = $listStmt->fetchAll();

$csrf = csrf_token();
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acervo | Lost Mind Books</title>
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

            <div class="sidebar-foot">
                LOST MIND BOOKS<br>
                <small>GESTÃO DO ACERVO</small>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <span class="eyebrow">CATÁLOGO LITERÁRIO</span>
                    <h1>Acervo de livros</h1>
                </div>
                <a class="button button-primary" href="cadastrar.php">＋ Novo livro</a>
            </header>

            <section class="panel">
                <form class="search-form" method="get">
                    <input
                        type="search"
                        name="q"
                        id="searchInput"
                        value="<?= e($query) ?>"
                        placeholder="Pesquisar por título..."
                        autocomplete="off"
                    >
                    <button class="button button-secondary" type="submit">Pesquisar</button>
                </form>

                <p class="muted" id="searchFeedback"><?= $total ?> registro(s) encontrado(s).</p>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th><a href="<?= e(buildSortUrl('titulo', $sort, $dir, $query)) ?>">TÍTULO ↕</a></th>
                                <th><a href="<?= e(buildSortUrl('autor', $sort, $dir, $query)) ?>">AUTOR ↕</a></th>
                                <th>CATEGORIA</th>
                                <th><a href="<?= e(buildSortUrl('preco', $sort, $dir, $query)) ?>">PREÇO ↕</a></th>
                                <th><a href="<?= e(buildSortUrl('quantidade', $sort, $dir, $query)) ?>">ESTOQUE ↕</a></th>
                                <th>AÇÕES</th>
                            </tr>
                        </thead>
                        <tbody id="bookRows">
                            <?php foreach ($books as $book): ?>
                                <tr>
                                    <td class="book-title"><?= e((string) ($book['titulo'] ?? '')) ?></td>
                                    <td><?= e((string) ($book['autor'] ?? '')) ?></td>
                                    <td><?= e((string) ($book['categoria'] ?? '')) ?></td>
                                    <td><?= e(money((float) ($book['preco'] ?? 0))) ?></td>
                                    <td><?= (int) ($book['quantidade'] ?? 0) ?></td>
                                    <td class="actions">
                                        <a href="editar.php?id=<?= (int) $book['id'] ?>">Editar</a>
                                        <form
                                            action="../actions/excluir.php"
                                            method="post"
                                            onsubmit="return confirm('Deseja realmente excluir este livro?')"
                                        >
                                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
                                            <button class="link-danger" type="submit">Excluir</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (!$books): ?>
                                <tr>
                                    <td colspan="6">Nenhum livro encontrado.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <nav class="pagination">
                    <span>Página <?= $page ?> de <?= $pages ?></span>
                    <div>
                        <?php if ($page > 1): ?>
                            <a href="<?= e(buildPageUrl($page - 1, $query, $sort, $dir)) ?>">← Anterior</a>
                        <?php endif; ?>
                        <?php if ($page < $pages): ?>
                            <a href="<?= e(buildPageUrl($page + 1, $query, $sort, $dir)) ?>">Próxima →</a>
                        <?php endif; ?>
                    </div>
                </nav>
            </section>

            <footer class="footer">
                LOST MIND BOOKS <span>·</span> Sistema de gerenciamento de acervo
            </footer>
        </main>
    </div>

    <script src="../assets/js/search.js"></script>
</body>
</html>