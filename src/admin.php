<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

/**
 * Escapa caracteres especiais de LIKE (% e _) para busca literal.
 */
function adminEscapeLike(string $value): string
{
    return strtr($value, [
        '\\' => '\\\\',
        '%' => '\\%',
        '_' => '\\_',
    ]);
}

/**
 * Formata datas de pedidos com segurança para pt-BR.
 */
function adminFormatDate(?string $dateValue): string
{
    if (!$dateValue) {
        return '-';
    }

    try {
        return (new DateTimeImmutable($dateValue))->format('d/m/Y H:i');
    } catch (Throwable) {
        $timestamp = strtotime($dateValue);

        return $timestamp !== false ? date('d/m/Y H:i', $timestamp) : $dateValue;
    }
}

$view = (string) ($_GET['view'] ?? (current_user() ? 'dashboard' : 'login'));

if ($view === 'logout') {
    session_destroy();
    redirect('admin.php?view=login');
}

if ($view === 'login' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();

    $lockUntil = (int) ($_SESSION['login_lock_until'] ?? 0);
    if ($lockUntil > time()) {
        flash('error', 'Muitas tentativas. Aguarde alguns minutos e tente novamente.');
        redirect('admin.php?view=login');
    }

    $code = strtoupper(trim((string) ($_POST['codigo'] ?? '')));
    $password = (string) ($_POST['senha'] ?? '');

    $stmt = db()->prepare('SELECT * FROM usuarios WHERE codigo_acesso = ? AND ativo = 1');
    $stmt->execute([$code]);
    $staffUser = $stmt->fetch();

    if ($staffUser && password_verify($password, (string) ($staffUser['senha_hash'] ?? ''))) {
        unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $staffUser['id'],
            'nome' => $staffUser['nome'],
            'codigo_acesso' => $staffUser['codigo_acesso'],
            'perfil' => $staffUser['perfil'],
        ];
        redirect('admin.php');
    }

    $attempts = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
    $_SESSION['login_attempts'] = $attempts;
    if ($attempts >= 5) {
        $_SESSION['login_lock_until'] = time() + 900;
        $_SESSION['login_attempts'] = 0;
    }

    flash('error', 'Código de acesso ou senha inválidos.');
    redirect('admin.php?view=login');
}

if ($view === 'login') {
    ?>
    <!doctype html>
    <html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Acesso da equipe · Lost Mind Books</title>
        <link rel="stylesheet" href="assets/css/admin.css">
    </head>
    <body class="login-body">
        <form class="login-card" method="post">
            <img src="assets/img/logo.png" alt="Lost Mind Books">
            <span class="eyebrow">ÁREA RESTRITA</span>
            <h1>Acesso da equipe</h1>

            <?php show_flash(); ?>

            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <label>
                Código de acesso
                <input required name="codigo" placeholder="Ex.: ADM001" autocomplete="username">
            </label>

            <label>
                Senha
                <input required type="password" name="senha" autocomplete="current-password">
            </label>

            <button class="button button-primary" type="submit">Entrar no painel</button>
            <a href="index.php">Voltar para a loja</a>
            <small>Acesso inicial de demonstração: ADM001 / Admin@12345. Altere a senha antes de publicar.</small>
        </form>
    </body>
    </html>
    <?php
    exit;
}

$u = require_login();
$pdo = db();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'book-save') {
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim((string) ($_POST['titulo'] ?? ''));
            $author = trim((string) ($_POST['autor'] ?? ''));
            $category = trim((string) ($_POST['categoria'] ?? ''));
            $publisher = trim((string) ($_POST['editora'] ?? ''));
            $description = trim((string) ($_POST['descricao'] ?? ''));

            $priceRaw = str_replace(',', '.', (string) ($_POST['preco'] ?? '0'));
            $price = filter_var($priceRaw, FILTER_VALIDATE_FLOAT);

            $qty = filter_var($_POST['quantidade'] ?? null, FILTER_VALIDATE_INT);

            $yearRaw = trim((string) ($_POST['ano_publicacao'] ?? ''));
            $year = null;
            if ($yearRaw !== '') {
                $yearValidated = filter_var($yearRaw, FILTER_VALIDATE_INT);
                $maxYear = (int) date('Y') + 1;
                if ($yearValidated === false || $yearValidated < 1000 || $yearValidated > $maxYear) {
                    throw new RuntimeException('Revise os campos obrigatórios, preço, quantidade e ano.');
                }
                $year = $yearValidated;
            }

            if (
                $title === ''
                || $author === ''
                || $category === ''
                || $price === false
                || !is_finite($price)
                || $price <= 0
                || $qty === false
                || $qty < 0
            ) {
                throw new RuntimeException('Revise os campos obrigatórios, preço, quantidade e ano.');
            }

            $oldCover = null;
            if ($id > 0) {
                $existingStmt = $pdo->prepare('SELECT capa FROM livros WHERE id = ?');
                $existingStmt->execute([$id]);
                $oldCover = $existingStmt->fetchColumn();
                if ($oldCover === false) {
                    throw new RuntimeException('Livro não encontrado.');
                }
            }

            $newCover = upload_cover($_FILES['capa'] ?? null);
            $bookData = [
                $title,
                $author,
                $category,
                $publisher !== '' ? $publisher : null,
                $year,
                $price,
                $qty,
                $description !== '' ? $description : null,
            ];

            if ($id > 0) {
                $sql = 'UPDATE livros SET titulo = ?, autor = ?, categoria = ?, editora = ?, ano_publicacao = ?, preco = ?, quantidade = ?, descricao = ?';
                $params = $bookData;

                if ($newCover !== null) {
                    $sql .= ', capa = ?';
                    $params[] = $newCover;
                }

                $sql .= ' WHERE id = ?';
                $params[] = $id;

                $pdo->prepare($sql)->execute($params);

                if ($newCover !== null) {
                    delete_cover($oldCover ?: null);
                }

                flash('success', 'Livro atualizado com sucesso.');
            } else {
                $insertSql = 'INSERT INTO livros (titulo, autor, categoria, editora, ano_publicacao, preco, quantidade, descricao, capa) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
                $pdo->prepare($insertSql)->execute([...$bookData, $newCover]);
                flash('success', 'Livro cadastrado com sucesso.');
            }

            redirect('admin.php?view=books');
        }

        if ($action === 'book-delete') {
            require_role('admin');
            $id = (int) ($_POST['id'] ?? 0);

            $coverStmt = $pdo->prepare('SELECT capa FROM livros WHERE id = ?');
            $coverStmt->execute([$id]);
            $cover = $coverStmt->fetchColumn();

            $pdo->prepare('DELETE FROM livros WHERE id = ?')->execute([$id]);
            delete_cover($cover ?: null);

            flash('success', 'Livro excluído do acervo.');
            redirect('admin.php?view=books');
        }

        if ($action === 'order-update') {
            $id = (int) ($_POST['id'] ?? 0);
            $status = (string) ($_POST['status'] ?? '');
            $pay = (string) ($_POST['pagamento_status'] ?? '');

            $allowedStatuses = ['recebido', 'em_separacao', 'enviado', 'concluido', 'cancelado'];
            $allowedPayments = ['pendente', 'confirmado', 'estornado'];

            if (!in_array($status, $allowedStatuses, true) || !in_array($pay, $allowedPayments, true)) {
                throw new RuntimeException('Status inválido.');
            }

            $pdo->beginTransaction();

            $currentStmt = $pdo->prepare('SELECT status FROM pedidos WHERE id = ? FOR UPDATE');
            $currentStmt->execute([$id]);
            $oldStatus = $currentStmt->fetchColumn();

            if ($oldStatus === false) {
                throw new RuntimeException('Pedido não encontrado.');
            }

            if ($status === 'cancelado' && $oldStatus !== 'cancelado') {
                $linesStmt = $pdo->prepare('SELECT livro_id, quantidade FROM pedido_itens WHERE pedido_id = ? AND livro_id IS NOT NULL');
                $linesStmt->execute([$id]);
                $restoreStmt = $pdo->prepare('UPDATE livros SET quantidade = quantidade + ? WHERE id = ?');

                foreach ($linesStmt->fetchAll() as $line) {
                    $restoreStmt->execute([$line['quantidade'], $line['livro_id']]);
                }
            }

            if ($oldStatus === 'cancelado' && $status !== 'cancelado') {
                throw new RuntimeException('Pedido cancelado não pode ser reaberto automaticamente; crie um novo pedido.');
            }

            $pdo->prepare('UPDATE pedidos SET status = ?, pagamento_status = ? WHERE id = ?')->execute([
                $status,
                $pay,
                $id,
            ]);

            $pdo->commit();
            flash('success', 'Pedido atualizado.');
            redirect('admin.php?view=orders&id=' . $id);
        }

        if ($action === 'staff-create') {
            require_role('admin');
            $name = trim((string) ($_POST['nome'] ?? ''));
            $code = strtoupper(trim((string) ($_POST['codigo'] ?? '')));
            if ($code === '') {
                $code = 'FUNC' . strtoupper(bin2hex(random_bytes(3)));
            }
            $email = trim((string) ($_POST['email'] ?? ''));
            $pass = (string) ($_POST['senha'] ?? '');

            if (
                $name === ''
                || !preg_match('/^[A-Z0-9_-]{4,30}$/', $code)
                || strlen($pass) < 10
                || !filter_var($email, FILTER_VALIDATE_EMAIL)
            ) {
                throw new RuntimeException('Informe nome, e-mail válido, código válido e senha com ao menos 10 caracteres.');
            }

            $insertStaff = $pdo->prepare(
                "INSERT INTO usuarios (nome, codigo_acesso, email, senha_hash, perfil) VALUES (?, ?, ?, ?, 'funcionario')"
            );
            $insertStaff->execute([$name, $code, $email, password_hash($pass, PASSWORD_DEFAULT)]);

            flash('success', 'Funcionário criado. Código de acesso: ' . $code . '. Entregue a senha por canal seguro.');
            redirect('admin.php?view=staff');
        }

        if ($action === 'staff-toggle') {
            require_role('admin');
            $id = (int) ($_POST['id'] ?? 0);

            if ($id === (int) ($u['id'] ?? 0)) {
                throw new RuntimeException('Você não pode desativar seu próprio acesso.');
            }

            $pdo->prepare("UPDATE usuarios SET ativo = 1 - ativo WHERE id = ? AND perfil = 'funcionario'")->execute([$id]);
            flash('success', 'Acesso do funcionário atualizado.');
            redirect('admin.php?view=staff');
        }

        if ($action === 'change-password') {
            $oldPass = (string) ($_POST['senha_atual'] ?? '');
            $newPass = (string) ($_POST['senha_nova'] ?? '');

            $passStmt = $pdo->prepare('SELECT senha_hash FROM usuarios WHERE id = ?');
            $passStmt->execute([$u['id']]);
            $currentHash = $passStmt->fetchColumn();

            if (
                !is_string($currentHash)
                || !password_verify($oldPass, $currentHash)
                || strlen($newPass) < 10
            ) {
                throw new RuntimeException('Senha atual incorreta ou nova senha menor que 10 caracteres.');
            }

            $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([
                password_hash($newPass, PASSWORD_DEFAULT),
                $u['id'],
            ]);

            flash('success', 'Senha alterada.');
            redirect('admin.php');
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $message = $exception instanceof RuntimeException
            ? $exception->getMessage()
            : 'Não foi possível concluir a operação. Verifique os dados e tente novamente.';

        flash('error', $message);
        redirect('admin.php?view=' . urlencode($view));
    }
}

if ($view === 'dashboard') {
    $stats = $pdo->query(
        'SELECT COUNT(*) AS books, COALESCE(SUM(quantidade), 0) AS stock, COALESCE(SUM(preco * quantidade), 0) AS inventory FROM livros WHERE ativo = 1'
    )->fetch();

    $ordersSummary = $pdo->query(
        "SELECT COUNT(*) AS total, COALESCE(SUM(total), 0) AS revenue FROM pedidos WHERE status <> 'cancelado'"
    )->fetch();

    $recentOrders = $pdo->query('SELECT * FROM pedidos ORDER BY criado_em DESC LIMIT 6')->fetchAll();

    admin_header('Visão geral', 'dashboard');
    ?>
    <section class="welcome">
        <div>
            <span class="eyebrow">BEM-VINDA DE VOLTA</span>
            <h2>O universo da <em>Lost Mind Books</em></h2>
            <p>Acompanhe o acervo, os pedidos e a operação da livraria.</p>
        </div>
        <a class="button button-primary" href="admin.php?view=book-form">+ Novo livro</a>
    </section>

    <div class="stats-grid">
        <article class="stat-card">
            <span class="stat-icon">▤</span>
            <span class="stat-label">TÍTULOS ATIVOS</span>
            <strong><?= (int) ($stats['books'] ?? 0) ?></strong>
            <small>Livros cadastrados</small>
        </article>

        <article class="stat-card">
            <span class="stat-icon">▣</span>
            <span class="stat-label">UNIDADES EM ESTOQUE</span>
            <strong><?= (int) ($stats['stock'] ?? 0) ?></strong>
            <small>Disponibilidade atual</small>
        </article>

        <article class="stat-card">
            <span class="stat-icon">✦</span>
            <span class="stat-label">PEDIDOS REGISTRADOS</span>
            <strong><?= (int) ($ordersSummary['total'] ?? 0) ?></strong>
            <small>Pedidos não cancelados</small>
        </article>

        <article class="stat-card highlight">
            <span class="stat-icon">◈</span>
            <span class="stat-label">VALOR EM ESTOQUE</span>
            <strong><?= e(money((float) ($stats['inventory'] ?? 0))) ?></strong>
            <small>Preço × quantidade</small>
        </article>
    </div>

    <section class="panel">
        <div class="section-heading">
            <h2>Pedidos recentes</h2>
            <a class="text-link" href="admin.php?view=orders">Ver todos →</a>
        </div>

        <?php if (!$recentOrders): ?>
            <p class="muted">Ainda não há pedidos.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>CÓDIGO</th>
                            <th>CLIENTE</th>
                            <th>DATA</th>
                            <th>TOTAL</th>
                            <th>STATUS</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td><?= e((string) ($order['codigo'] ?? '')) ?></td>
                                <td><?= e((string) ($order['cliente_nome'] ?? '')) ?></td>
                                <td><?= e(adminFormatDate($order['criado_em'] ?? null)) ?></td>
                                <td><?= e(money((float) ($order['total'] ?? 0))) ?></td>
                                <td><span class="category-pill"><?= e((string) ($order['status'] ?? '')) ?></span></td>
                                <td><a class="text-link" href="admin.php?view=orders&amp;id=<?= (int) $order['id'] ?>">Abrir</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Segurança da conta</h2>
        <form method="post" class="inline-form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="change-password">
            <label>
                Senha atual
                <input type="password" name="senha_atual" required>
            </label>
            <label>
                Nova senha (mínimo 10 caracteres)
                <input type="password" name="senha_nova" minlength="10" required>
            </label>
            <button class="button button-secondary" type="submit">Alterar senha</button>
        </form>
    </section>
    <?php
    admin_footer();
    exit;
}

if ($view === 'books') {
    $q = trim((string) ($_GET['q'] ?? ''));
    $sort = (string) ($_GET['sort'] ?? 'id');
    $dir = strtolower((string) ($_GET['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

    $sorts = [
        'id' => 'id',
        'titulo' => 'titulo',
        'autor' => 'autor',
        'preco' => 'preco',
        'quantidade' => 'quantidade',
    ];
    $sortColumn = $sorts[$sort] ?? 'id';

    $likePattern = '%' . adminEscapeLike($q) . '%';
    $whereSql = " WHERE titulo LIKE ? ESCAPE '\\\\' OR autor LIKE ? ESCAPE '\\\\' OR categoria LIKE ? ESCAPE '\\\\'";

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM livros' . $whereSql);
    $countStmt->execute([$likePattern, $likePattern, $likePattern]);
    $totalBooks = (int) $countStmt->fetchColumn();

    $perPage = 10;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $pages = max(1, (int) ceil($totalBooks / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;

    $listSql = 'SELECT * FROM livros' . $whereSql . " ORDER BY {$sortColumn} {$dir} LIMIT ? OFFSET ?";
    $listStmt = $pdo->prepare($listSql);
    $listStmt->bindValue(1, $likePattern, PDO::PARAM_STR);
    $listStmt->bindValue(2, $likePattern, PDO::PARAM_STR);
    $listStmt->bindValue(3, $likePattern, PDO::PARAM_STR);
    $listStmt->bindValue(4, $perPage, PDO::PARAM_INT);
    $listStmt->bindValue(5, $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $books = $listStmt->fetchAll();

    $csrf = csrf_token();
    $lowerDir = strtolower($dir);

    admin_header('Gestão do acervo', 'books');
    ?>
    <section class="panel">
        <div class="section-heading">
            <h2>Livros cadastrados</h2>
            <a class="button button-primary" href="admin.php?view=book-form">+ Cadastrar livro</a>
        </div>

        <form class="search-form" method="get">
            <input type="hidden" name="view" value="books">
            <input name="q" value="<?= e($q) ?>" placeholder="Buscar título, autor ou categoria">
            <input type="hidden" name="sort" value="<?= e($sortColumn) ?>">
            <input type="hidden" name="dir" value="<?= e($lowerDir) ?>">
            <button class="button button-secondary" type="submit">Buscar</button>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><a href="admin.php?view=books&amp;q=<?= urlencode($q) ?>&amp;sort=titulo&amp;dir=<?= ($sortColumn === 'titulo' && $dir === 'ASC') ? 'desc' : 'asc' ?>">LIVRO ↕</a></th>
                        <th><a href="admin.php?view=books&amp;q=<?= urlencode($q) ?>&amp;sort=autor&amp;dir=<?= ($sortColumn === 'autor' && $dir === 'ASC') ? 'desc' : 'asc' ?>">AUTOR ↕</a></th>
                        <th>CATEGORIA</th>
                        <th><a href="admin.php?view=books&amp;q=<?= urlencode($q) ?>&amp;sort=preco&amp;dir=<?= ($sortColumn === 'preco' && $dir === 'ASC') ? 'desc' : 'asc' ?>">PREÇO ↕</a></th>
                        <th><a href="admin.php?view=books&amp;q=<?= urlencode($q) ?>&amp;sort=quantidade&amp;dir=<?= ($sortColumn === 'quantidade' && $dir === 'ASC') ? 'desc' : 'asc' ?>">ESTOQUE ↕</a></th>
                        <th>AÇÕES</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($books as $book): ?>
                        <tr>
                            <td>
                                <div class="book-cell">
                                    <img src="<?= e(cover_url($book['capa'] ?? null)) ?>" alt="">
                                    <span class="book-title"><?= e((string) ($book['titulo'] ?? '')) ?></span>
                                </div>
                            </td>
                            <td><?= e((string) ($book['autor'] ?? '')) ?></td>
                            <td><span class="category-pill"><?= e((string) ($book['categoria'] ?? '')) ?></span></td>
                            <td><?= e(money((float) ($book['preco'] ?? 0))) ?></td>
                            <td><?= (int) ($book['quantidade'] ?? 0) ?></td>
                            <td class="actions">
                                <a href="admin.php?view=book-form&amp;id=<?= (int) $book['id'] ?>">Editar</a>
                                <?php if (($u['perfil'] ?? '') === 'admin'): ?>
                                    <form method="post" onsubmit="return confirm('Excluir este livro?')">
                                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="action" value="book-delete">
                                        <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
                                        <button class="link-danger" type="submit">Excluir</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <span>Exibindo <?= count($books) ?> de <?= $totalBooks ?> registro(s) · Página <?= $page ?>/<?= $pages ?></span>
            <span>
                <?php if ($page > 1): ?>
                    <a href="admin.php?view=books&amp;q=<?= urlencode($q) ?>&amp;sort=<?= e($sortColumn) ?>&amp;dir=<?= e($lowerDir) ?>&amp;page=<?= $page - 1 ?>">← Anterior</a>
                <?php endif; ?>
                <?php if ($page < $pages): ?>
                    <a href="admin.php?view=books&amp;q=<?= urlencode($q) ?>&amp;sort=<?= e($sortColumn) ?>&amp;dir=<?= e($lowerDir) ?>&amp;page=<?= $page + 1 ?>">Próxima →</a>
                <?php endif; ?>
            </span>
        </div>
    </section>
    <script src="assets/js/busca-acervo.js"></script>
    <?php
    admin_footer();
    exit;
}

if ($view === 'book-form') {
    $id = (int) ($_GET['id'] ?? 0);
    $book = [
        'id' => 0,
        'titulo' => '',
        'autor' => '',
        'categoria' => '',
        'editora' => '',
        'ano_publicacao' => '',
        'preco' => '',
        'quantidade' => 0,
        'descricao' => '',
        'capa' => null,
    ];

    if ($id > 0) {
        $bookStmt = $pdo->prepare('SELECT * FROM livros WHERE id = ?');
        $bookStmt->execute([$id]);
        $book = $bookStmt->fetch() ?: $book;
    }

    admin_header($id ? 'Editar livro' : 'Cadastrar livro', 'books');
    ?>
    <section class="panel form-panel">
        <form method="post" enctype="multipart/form-data" class="book-form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="book-save">
            <input type="hidden" name="id" value="<?= $id ?>">

            <label>
                Título *
                <input required maxlength="180" name="titulo" value="<?= e((string) ($book['titulo'] ?? '')) ?>">
            </label>

            <label>
                Autor *
                <input required name="autor" value="<?= e((string) ($book['autor'] ?? '')) ?>">
            </label>

            <label>
                Categoria *
                <input required name="categoria" value="<?= e((string) ($book['categoria'] ?? '')) ?>">
            </label>

            <label>
                Editora
                <input name="editora" value="<?= e((string) ($book['editora'] ?? '')) ?>">
            </label>

            <label>
                Ano de publicação
                <input
                    type="number"
                    min="1000"
                    max="<?= (int) date('Y') + 1 ?>"
                    name="ano_publicacao"
                    value="<?= e((string) ($book['ano_publicacao'] ?? '')) ?>"
                >
            </label>

            <label>
                Preço (R$) *
                <input
                    required
                    type="number"
                    min="0.01"
                    step="0.01"
                    name="preco"
                    value="<?= e((string) ($book['preco'] ?? '')) ?>"
                >
            </label>

            <label>
                Quantidade *
                <input
                    required
                    type="number"
                    min="0"
                    name="quantidade"
                    value="<?= e((string) ($book['quantidade'] ?? 0)) ?>"
                >
            </label>

            <label class="full">
                Descrição
                <textarea name="descricao" rows="4"><?= e((string) ($book['descricao'] ?? '')) ?></textarea>
            </label>

            <label class="full">
                Capa do livro (JPG, PNG ou WEBP · até 2 MB)
                <input type="file" name="capa" accept="image/jpeg,image/png,image/webp" id="coverInput">
                <small>Ao editar, deixe vazio para manter a capa atual.</small>
            </label>

            <?php if (!empty($book['capa'])): ?>
                <div class="cover-preview">
                    <img src="<?= e(cover_url($book['capa'])) ?>" id="coverPreview" alt="Capa atual">
                    <span>Capa atual</span>
                </div>
            <?php else: ?>
                <div class="cover-preview">
                    <img src="assets/img/cover-placeholder.svg" id="coverPreview" alt="Prévia da capa">
                    <span>Pré-visualização</span>
                </div>
            <?php endif; ?>

            <div class="form-actions">
                <a class="button button-ghost" href="admin.php?view=books">Cancelar</a>
                <button class="button button-primary" type="submit">Salvar livro</button>
            </div>
        </form>
    </section>

    <script>
      document.getElementById('coverInput').addEventListener('change', (event) => {
        const file = event.target.files[0];
        if (!file) return;
        if (file.size > 2097152) {
          alert('A imagem deve ter até 2 MB.');
          event.target.value = '';
          return;
        }
        document.getElementById('coverPreview').src = URL.createObjectURL(file);
      });
    </script>
    <?php
    admin_footer();
    exit;
}

if ($view === 'orders') {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id > 0) {
        $orderStmt = $pdo->prepare('SELECT * FROM pedidos WHERE id = ?');
        $orderStmt->execute([$id]);
        $order = $orderStmt->fetch();

        if (!$order) {
            flash('error', 'Pedido não encontrado.');
            redirect('admin.php?view=orders');
        }

        $itemsStmt = $pdo->prepare('SELECT * FROM pedido_itens WHERE pedido_id = ?');
        $itemsStmt->execute([$id]);
        $items = $itemsStmt->fetchAll();

        admin_header('Pedido ' . (string) ($order['codigo'] ?? ''), 'orders');
        ?>
        <section class="panel">
            <div class="section-heading">
                <h2>Dados do pedido</h2>
                <span class="category-pill"><?= e((string) ($order['status'] ?? '')) ?></span>
            </div>

            <div class="detail-grid">
                <p><b>Cliente</b><br><?= e((string) ($order['cliente_nome'] ?? '')) ?></p>
                <p><b>Contato</b><br><?= e((string) ($order['cliente_email'] ?? '')) ?><br><?= e((string) ($order['cliente_telefone'] ?? '')) ?></p>
                <p><b>Entrega</b><br><?= e((string) ($order['endereco'] ?? '')) ?><br><?= e((string) ($order['cidade'] ?? '')) ?> / <?= e((string) ($order['estado'] ?? '')) ?> · <?= e((string) ($order['cep'] ?? '')) ?></p>
                <p><b>Pagamento</b><br><?= e((string) ($order['forma_pagamento'] ?? '')) ?> · <?= e((string) ($order['pagamento_status'] ?? '')) ?></p>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>LIVRO</th>
                            <th>QTD.</th>
                            <th>UNITÁRIO</th>
                            <th>TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= e((string) ($item['titulo_livro'] ?? '')) ?></td>
                                <td><?= (int) ($item['quantidade'] ?? 0) ?></td>
                                <td><?= e(money((float) ($item['preco_unitario'] ?? 0))) ?></td>
                                <td><?= e(money((float) ($item['total_item'] ?? 0))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <h2>Total: <?= e(money((float) ($order['total'] ?? 0))) ?></h2>

            <form method="post" class="inline-form">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="order-update">
                <input type="hidden" name="id" value="<?= $id ?>">

                <label>
                    Status
                    <select name="status">
                        <?php foreach (['recebido', 'em_separacao', 'enviado', 'concluido', 'cancelado'] as $statusOption): ?>
                            <option value="<?= e($statusOption) ?>" <?= (($order['status'] ?? '') === $statusOption) ? 'selected' : '' ?>>
                                <?= e($statusOption) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label>
                    Pagamento
                    <select name="pagamento_status">
                        <?php foreach (['pendente', 'confirmado', 'estornado'] as $paymentOption): ?>
                            <option value="<?= e($paymentOption) ?>" <?= (($order['pagamento_status'] ?? '') === $paymentOption) ? 'selected' : '' ?>>
                                <?= e($paymentOption) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <button class="button button-primary" type="submit">Atualizar pedido</button>
            </form>

            <a class="text-link" href="admin.php?view=orders">← Voltar aos pedidos</a>
        </section>
        <?php
        admin_footer();
        exit;
    }

    $ordersList = $pdo->query('SELECT * FROM pedidos ORDER BY criado_em DESC')->fetchAll();
    admin_header('Gestão de pedidos', 'orders');
    ?>
    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>CÓDIGO</th>
                        <th>CLIENTE</th>
                        <th>DATA</th>
                        <th>TOTAL</th>
                        <th>STATUS</th>
                        <th>PAGAMENTO</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ordersList as $orderRow): ?>
                        <tr>
                            <td><?= e((string) ($orderRow['codigo'] ?? '')) ?></td>
                            <td><?= e((string) ($orderRow['cliente_nome'] ?? '')) ?></td>
                            <td><?= e(adminFormatDate($orderRow['criado_em'] ?? null)) ?></td>
                            <td><?= e(money((float) ($orderRow['total'] ?? 0))) ?></td>
                            <td><?= e((string) ($orderRow['status'] ?? '')) ?></td>
                            <td><?= e((string) ($orderRow['pagamento_status'] ?? '')) ?></td>
                            <td><a class="text-link" href="admin.php?view=orders&amp;id=<?= (int) $orderRow['id'] ?>">Gerenciar</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (!$ordersList): ?>
            <p class="muted">Nenhum pedido registrado.</p>
        <?php endif; ?>
    </section>
    <?php
    admin_footer();
    exit;
}

if ($view === 'staff') {
    require_role('admin');
    $staffList = $pdo->query('SELECT id, nome, codigo_acesso, email, perfil, ativo, criado_em FROM usuarios ORDER BY perfil, nome')->fetchAll();
    admin_header('Equipe e acessos', 'staff');
    ?>
    <section class="panel">
        <div class="section-heading">
            <h2>Cadastrar funcionário</h2>
        </div>

        <form method="post" class="staff-form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="staff-create">

            <label>
                Nome
                <input required name="nome">
            </label>

            <label>
                E-mail
                <input required type="email" name="email">
            </label>

            <label>
                Código de acesso (opcional)
                <input name="codigo" placeholder="Em branco = gerar automaticamente" minlength="4" maxlength="30">
            </label>

            <label>
                Senha inicial
                <input required type="password" name="senha" minlength="10">
            </label>

            <button class="button button-primary" type="submit">Gerar acesso</button>
        </form>

        <p class="muted">Funcionários podem gerenciar pedidos e acervo. Apenas administradores podem excluir livros, criar/desativar funcionários e acessar relatórios financeiros.</p>
    </section>

    <section class="panel">
        <h2>Usuários cadastrados</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>NOME</th>
                        <th>CÓDIGO</th>
                        <th>E-MAIL</th>
                        <th>PERFIL</th>
                        <th>STATUS</th>
                        <th>AÇÃO</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($staffList as $staffRow): ?>
                        <tr>
                            <td><?= e((string) ($staffRow['nome'] ?? '')) ?></td>
                            <td><?= e((string) ($staffRow['codigo_acesso'] ?? '')) ?></td>
                            <td><?= e((string) ($staffRow['email'] ?? '')) ?></td>
                            <td><?= e((string) ($staffRow['perfil'] ?? '')) ?></td>
                            <td><?= !empty($staffRow['ativo']) ? 'Ativo' : 'Inativo' ?></td>
                            <td>
                                <?php if (($staffRow['perfil'] ?? '') === 'funcionario'): ?>
                                    <form method="post">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="staff-toggle">
                                        <input type="hidden" name="id" value="<?= (int) $staffRow['id'] ?>">
                                        <button class="link-danger" type="submit">
                                            <?= !empty($staffRow['ativo']) ? 'Desativar' : 'Ativar' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php
    admin_footer();
    exit;
}

if ($view === 'reports') {
    require_role('admin');

    $monthly = $pdo->query(
        "SELECT DATE_FORMAT(criado_em, '%Y-%m') AS mes, COUNT(*) AS pedidos, SUM(total) AS faturamento FROM pedidos WHERE status <> 'cancelado' GROUP BY DATE_FORMAT(criado_em, '%Y-%m') ORDER BY mes DESC LIMIT 12"
    )->fetchAll();

    $totalReport = $pdo->query(
        "SELECT COALESCE(SUM(total), 0) AS valor, COUNT(*) AS qtd FROM pedidos WHERE status <> 'cancelado'"
    )->fetch();

    admin_header('Relatórios financeiros', 'reports');
    ?>
    <section class="stats-grid">
        <article class="stat-card">
            <span class="stat-label">PEDIDOS NÃO CANCELADOS</span>
            <strong><?= (int) ($totalReport['qtd'] ?? 0) ?></strong>
        </article>

        <article class="stat-card highlight">
            <span class="stat-label">FATURAMENTO REGISTRADO</span>
            <strong><?= e(money((float) ($totalReport['valor'] ?? 0))) ?></strong>
        </article>
    </section>

    <section class="panel">
        <h2>Resumo mensal</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>MÊS</th>
                        <th>PEDIDOS</th>
                        <th>VALOR BRUTO</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($monthly as $monthRow): ?>
                        <tr>
                            <td><?= e((string) ($monthRow['mes'] ?? '')) ?></td>
                            <td><?= (int) ($monthRow['pedidos'] ?? 0) ?></td>
                            <td><?= e(money((float) ($monthRow['faturamento'] ?? 0))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="muted">Valores representam pedidos registrados, não lucro líquido. Taxas, custos e conciliação de pagamento não são calculados.</p>
    </section>
    <?php
    admin_footer();
    exit;
}

redirect('admin.php');
