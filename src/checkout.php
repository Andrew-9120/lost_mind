<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$cart = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
if ($cart === []) {
    redirect('cart.php');
}

$pdo = db();
$customer = current_customer();
$error = '';

$ids = [];
foreach (array_keys($cart) as $rawId) {
    $id = (int) $rawId;
    if ($id > 0) {
        $ids[] = $id;
    }
}

$items = [];
$subtotal = 0.0;

if ($ids !== []) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM livros WHERE ativo = 1 AND id IN ({$placeholders})");
    $stmt->execute($ids);
    $items = $stmt->fetchAll();

    foreach ($items as $book) {
        $bookId = (int) $book['id'];
        $qty = min(max(0, (int) ($cart[$bookId] ?? 0)), max(0, (int) ($book['quantidade'] ?? 0)));
        $subtotal += $qty * (float) ($book['preco'] ?? 0);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();

    try {
        $name = trim((string) ($_POST['nome'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['telefone'] ?? ''));
        $address = trim((string) ($_POST['endereco'] ?? ''));
        $city = trim((string) ($_POST['cidade'] ?? ''));
        $state = strtoupper(trim((string) ($_POST['estado'] ?? '')));
        $cep = trim((string) ($_POST['cep'] ?? ''));
        $payment = (string) ($_POST['pagamento'] ?? 'pix');
        $notes = trim((string) ($_POST['observacoes'] ?? ''));

        if (
            $name === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || $phone === ''
            || $address === ''
            || $city === ''
            || $state === ''
            || $cep === ''
        ) {
            throw new RuntimeException('Preencha todos os campos corretamente.');
        }

        $allowedPayments = ['pix', 'dinheiro', 'cartao_na_entrega'];
        if (!in_array($payment, $allowedPayments, true)) {
            throw new RuntimeException('Forma de pagamento inválida.');
        }

        $pdo->beginTransaction();

        $freshStmt = $pdo->prepare('SELECT * FROM livros WHERE id = ? AND ativo = 1 FOR UPDATE');
        $lines = [];
        $sum = 0.0;

        foreach ($cart as $rawBookId => $rawQty) {
            $bookId = (int) $rawBookId;
            $qty = (int) $rawQty;

            $freshStmt->execute([$bookId]);
            $book = $freshStmt->fetch();

            if (!$book || $qty < 1 || $qty > (int) ($book['quantidade'] ?? 0)) {
                throw new RuntimeException('Estoque alterado para um dos livros. Revise o carrinho.');
            }

            $lineTotal = $qty * (float) ($book['preco'] ?? 0);
            $sum += $lineTotal;
            $lines[] = [$book, $qty, $lineTotal];
        }

        $shipping = $sum >= 150.0 ? 0.0 : 12.90;
        $total = $sum + $shipping;
        $code = 'LMB-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $insertOrderSql = 'INSERT INTO pedidos (
                cliente_id, codigo, cliente_nome, cliente_email, cliente_telefone,
                endereco, cidade, estado, cep, subtotal, frete, total,
                forma_pagamento, observacoes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';

        $insertOrder = $pdo->prepare($insertOrderSql);
        $insertOrder->execute([
            $customer['id'] ?? null,
            $code,
            $name,
            $email,
            $phone,
            $address,
            $city,
            $state,
            $cep,
            $sum,
            $shipping,
            $total,
            $payment,
            $notes !== '' ? $notes : null,
        ]);

        $orderId = (int) $pdo->lastInsertId();

        $insertItemSql = 'INSERT INTO pedido_itens (
                pedido_id, livro_id, titulo_livro, autor_livro,
                quantidade, preco_unitario, total_item
            ) VALUES (?, ?, ?, ?, ?, ?, ?)';
        $insertItem = $pdo->prepare($insertItemSql);

        $decrementStock = $pdo->prepare('UPDATE livros SET quantidade = quantidade - ? WHERE id = ?');

        foreach ($lines as [$book, $qty, $lineTotal]) {
            $insertItem->execute([
                $orderId,
                $book['id'],
                $book['titulo'],
                $book['autor'],
                $qty,
                $book['preco'],
                $lineTotal,
            ]);
            $decrementStock->execute([$qty, $book['id']]);
        }

        $pdo->commit();

        $_SESSION['cart'] = [];
        $_SESSION['last_order'] = $code;

        redirect('order.php?codigo=' . urlencode($code));
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $exception instanceof RuntimeException
            ? $exception->getMessage()
            : 'Não foi possível concluir o pedido. Tente novamente.';
    }
}

$shippingPreview = $subtotal >= 150.0 ? 0.0 : 12.90;
$totalPreview = $subtotal + $shippingPreview;
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Finalizar pedido · Lost Mind Books</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="store-body">
    <header class="store-header">
        <a class="store-brand" href="index.php">LOST MIND <small>BOOKS & STORIES</small></a>
        <nav>
            <a href="cart.php">Voltar ao carrinho</a>
            <?php if ($customer): ?>
                <a href="account.php">Minha conta</a>
            <?php else: ?>
                <a href="customer.php?view=login">Entrar</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="checkout-wrap">
        <span class="eyebrow">ÚLTIMO CAPÍTULO</span>

        <?php if (!$customer): ?>
            <p class="notice">
                Você pode finalizar como visitante ou <a href="customer.php?view=login">entrar na sua conta</a> para acompanhar seus pedidos.
            </p>
        <?php endif; ?>

        <h1>Finalizar pedido</h1>

        <?php if ($error !== ''): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="checkout-form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <div class="checkout-fields">
                <label>
                    Nome completo
                    <input
                        required
                        name="nome"
                        value="<?= e((string) ($_POST['nome'] ?? ($customer['nome'] ?? ''))) ?>"
                    >
                </label>

                <label>
                    E-mail
                    <input
                        required
                        type="email"
                        name="email"
                        value="<?= e((string) ($_POST['email'] ?? ($customer['email'] ?? ''))) ?>"
                    >
                </label>

                <label>
                    Telefone
                    <input
                        required
                        name="telefone"
                        value="<?= e((string) ($_POST['telefone'] ?? ($customer['telefone'] ?? ''))) ?>"
                    >
                </label>

                <label>
                    CEP
                    <input
                        required
                        name="cep"
                        value="<?= e((string) ($_POST['cep'] ?? '')) ?>"
                    >
                </label>

                <label class="wide">
                    Endereço e número
                    <input
                        required
                        name="endereco"
                        value="<?= e((string) ($_POST['endereco'] ?? '')) ?>"
                    >
                </label>

                <label>
                    Cidade
                    <input
                        required
                        name="cidade"
                        value="<?= e((string) ($_POST['cidade'] ?? '')) ?>"
                    >
                </label>

                <label>
                    Estado
                    <input
                        required
                        name="estado"
                        value="<?= e((string) ($_POST['estado'] ?? '')) ?>"
                    >
                </label>

                <label class="wide">
                    Forma de pagamento
                    <select name="pagamento">
                        <option value="pix">PIX (confirmação manual)</option>
                        <option value="dinheiro">Dinheiro na entrega/retirada</option>
                        <option value="cartao_na_entrega">Cartão na entrega/retirada</option>
                    </select>
                </label>

                <label class="wide">
                    Observações
                    <textarea name="observacoes" rows="3"><?= e((string) ($_POST['observacoes'] ?? '')) ?></textarea>
                </label>
            </div>

            <aside class="order-summary">
                <h2>Resumo</h2>

                <?php foreach ($items as $book): ?>
                    <?php
                    $bookId = (int) $book['id'];
                    $qty = min(max(0, (int) ($cart[$bookId] ?? 0)), max(0, (int) ($book['quantidade'] ?? 0)));
                    ?>
                    <p><?= e((string) ($book['titulo'] ?? '')) ?> × <?= $qty ?></p>
                <?php endforeach; ?>

                <hr>

                <p>Subtotal: <?= e(money($subtotal)) ?></p>
                <p>Frete: <?= e(money($shippingPreview)) ?></p>
                <h2>Total: <?= e(money($totalPreview)) ?></h2>
                <small>O pedido será registrado como recebido. Pagamentos são confirmados pela equipe; não há gateway financeiro integrado.</small>
                <button class="button button-primary" type="submit">Confirmar pedido</button>
            </aside>
        </form>
    </main>
</body>
</html>