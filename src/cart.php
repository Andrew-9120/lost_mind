<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

csrf_check();

$pdo = db();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $bookId = (int) ($_POST['livro_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add') {
        $stmt = $pdo->prepare('SELECT id, quantidade FROM livros WHERE id = ? AND ativo = 1');
        $stmt->execute([$bookId]);
        $book = $stmt->fetch();

        if ($book) {
            $stock = max(0, (int) ($book['quantidade'] ?? 0));
            $currentQty = max(0, (int) ($_SESSION['cart'][$bookId] ?? 0));

            if ($stock <= 0) {
                flash('error', 'Livro sem estoque disponível no momento.');
            } elseif ($currentQty < $stock) {
                $_SESSION['cart'][$bookId] = $currentQty + 1;
            } else {
                flash('error', 'Quantidade máxima em estoque atingida.');
            }
        }
    } elseif ($action === 'remove') {
        if ($bookId > 0) {
            unset($_SESSION['cart'][$bookId]);
        }
    } elseif ($action === 'update') {
        $quantities = $_POST['qty'] ?? [];
        if (is_array($quantities)) {
            $stockStmt = $pdo->prepare('SELECT quantidade FROM livros WHERE id = ? AND ativo = 1');

            foreach ($quantities as $rawId => $rawQty) {
                $itemId = (int) $rawId;
                if ($itemId <= 0) {
                    continue;
                }

                $desiredQty = max(0, (int) $rawQty);
                $stockStmt->execute([$itemId]);
                $stockValue = $stockStmt->fetchColumn();

                if ($stockValue === false || $desiredQty === 0) {
                    unset($_SESSION['cart'][$itemId]);
                    continue;
                }

                $availableStock = max(0, (int) $stockValue);
                if ($availableStock <= 0) {
                    unset($_SESSION['cart'][$itemId]);
                } else {
                    $_SESSION['cart'][$itemId] = min($desiredQty, $availableStock);
                }
            }
        }
    }

    redirect('cart.php');
}

$cart = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
$items = [];
$subtotal = 0.0;

if ($cart !== []) {
    $ids = [];
    foreach (array_keys($cart) as $rawId) {
        $id = (int) $rawId;
        if ($id > 0) {
            $ids[] = $id;
        }
    }

    if ($ids !== []) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT * FROM livros WHERE ativo = 1 AND id IN ({$placeholders})");
        $stmt->execute($ids);

        foreach ($stmt->fetchAll() as $book) {
            $id = (int) $book['id'];
            $stock = max(0, (int) ($book['quantidade'] ?? 0));
            $requestedQty = max(0, (int) ($cart[$id] ?? 0));
            $qty = min($requestedQty, $stock);

            if ($qty <= 0) {
                unset($_SESSION['cart'][$id]);
                continue;
            }

            $_SESSION['cart'][$id] = $qty;
            $unitPrice = (float) ($book['preco'] ?? 0);
            $lineTotal = $qty * $unitPrice;

            $book['qty'] = $qty;
            $book['line'] = $lineTotal;
            $subtotal += $lineTotal;
            $items[] = $book;
        }
    }
}

$csrf = csrf_token();
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Carrinho · Lost Mind Books</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="store-body">
    <header class="store-header">
        <a class="store-brand" href="index.php">LOST MIND <small>BOOKS & STORIES</small></a>
        <nav>
            <a href="index.php">Continuar comprando</a>
        </nav>
    </header>

    <main class="checkout-wrap">
        <span class="eyebrow">SUA SELEÇÃO</span>
        <h1>Carrinho de compras</h1>

        <?php show_flash(); ?>

        <?php if (!$items): ?>
            <p>Seu carrinho está vazio.</p>
            <a class="button button-primary" href="index.php">Explorar livros</a>
        <?php else: ?>
            <form method="post" id="cartForm">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" id="cartAction" value="update">
                <input type="hidden" name="livro_id" id="removeId" value="">

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Livro</th>
                                <th>Preço</th>
                                <th>Quantidade</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <?php $itemId = (int) $item['id']; ?>
                                <tr>
                                    <td><?= e((string) ($item['titulo'] ?? '')) ?></td>
                                    <td><?= e(money((float) ($item['preco'] ?? 0))) ?></td>
                                    <td>
                                        <input
                                            class="qty-input"
                                            type="number"
                                            min="0"
                                            max="<?= (int) ($item['quantidade'] ?? 0) ?>"
                                            name="qty[<?= $itemId ?>]"
                                            value="<?= (int) ($item['qty'] ?? 0) ?>"
                                        >
                                    </td>
                                    <td><?= e(money((float) ($item['line'] ?? 0))) ?></td>
                                    <td>
                                        <button
                                            class="link-danger"
                                            type="submit"
                                            formaction="cart.php"
                                            formmethod="post"
                                            name="remove_id"
                                            value="<?= $itemId ?>"
                                            onclick="document.getElementById('cartAction').value='remove';document.getElementById('removeId').value=this.value;"
                                        >
                                            Remover
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="cart-bottom">
                    <button class="button button-ghost" type="submit">Atualizar carrinho</button>
                    <h2>Total: <?= e(money($subtotal)) ?></h2>
                    <a class="button button-primary" href="checkout.php">Finalizar pedido</a>
                </div>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>