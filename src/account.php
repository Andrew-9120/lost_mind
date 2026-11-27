<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$customer = require_customer();
$customerId = (int) ($customer['id'] ?? 0);

/**
 * Formata datas de pedidos com segurança para pt-BR.
 */
function formatOrderDate(?string $dateValue): string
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

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();

    $name = trim((string) ($_POST['nome'] ?? ''));
    $phone = trim((string) ($_POST['telefone'] ?? ''));
    $newPassword = (string) ($_POST['senha_nova'] ?? '');
    $phoneOrNull = $phone !== '' ? $phone : null;

    if (mb_strlen($name) < 3) {
        flash('error', 'Informe seu nome completo.');
        redirect('account.php');
    }

    if ($newPassword !== '') {
        if (strlen($newPassword) < 10) {
            flash('error', 'A nova senha deve ter pelo menos 10 caracteres.');
            redirect('account.php');
        }

        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = db()->prepare('UPDATE clientes SET nome = ?, telefone = ?, senha_hash = ? WHERE id = ?');
        $stmt->execute([$name, $phoneOrNull, $passwordHash, $customerId]);

        $_SESSION['customer']['nome'] = $name;
        $_SESSION['customer']['telefone'] = $phoneOrNull;
        flash('success', 'Dados e senha atualizados.');
        redirect('account.php');
    }

    $stmt = db()->prepare('UPDATE clientes SET nome = ?, telefone = ? WHERE id = ?');
    $stmt->execute([$name, $phoneOrNull, $customerId]);

    $_SESSION['customer']['nome'] = $name;
    $_SESSION['customer']['telefone'] = $phoneOrNull;
    flash('success', 'Dados atualizados.');
    redirect('account.php');
}

$ordersStmt = db()->prepare('SELECT * FROM pedidos WHERE cliente_id = ? ORDER BY criado_em DESC');
$ordersStmt->execute([$customerId]);
$orders = $ordersStmt->fetchAll();
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Minha conta · Lost Mind Books</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="store-body">
    <header class="store-header">
        <a class="store-brand" href="index.php">
            <img src="assets/img/logo.png" alt="">
            <span>LOST MIND <small>BOOKS & STORIES</small></span>
        </a>
        <nav>
            <a href="index.php">Continuar comprando</a>
            <a href="cart.php">Carrinho</a>
            <a href="customer.php?view=logout">Sair</a>
        </nav>
    </header>

    <main class="checkout-wrap">
        <span class="eyebrow">ÁREA DO LEITOR</span>
        <h1>Olá, <?= e((string) ($customer['nome'] ?? '')) ?>!</h1>

        <?php show_flash(); ?>

        <section class="panel">
            <h2>Meus dados</h2>
            <form method="post" class="checkout-fields">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <label>
                    Nome
                    <input
                        type="text"
                        name="nome"
                        required
                        value="<?= e((string) ($customer['nome'] ?? '')) ?>"
                    >
                </label>

                <label>
                    E-mail
                    <input
                        type="email"
                        value="<?= e((string) ($customer['email'] ?? '')) ?>"
                        disabled
                    >
                </label>

                <label>
                    Telefone
                    <input
                        type="text"
                        name="telefone"
                        value="<?= e((string) ($customer['telefone'] ?? '')) ?>"
                    >
                </label>

                <label>
                    Nova senha (opcional)
                    <input
                        type="password"
                        name="senha_nova"
                        minlength="10"
                        placeholder="Mínimo de 10 caracteres"
                    >
                </label>

                <button class="button button-primary" type="submit">Salvar dados</button>
            </form>
        </section>

        <section class="panel">
            <h2>Meu histórico de pedidos</h2>

            <?php if (!$orders): ?>
                <p class="muted">Você ainda não realizou pedidos com esta conta.</p>
                <a class="button button-primary" href="index.php#catalogo">Encontrar livros</a>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Pedido</th>
                                <th>Data</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Pagamento</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><?= e((string) ($order['codigo'] ?? '')) ?></td>
                                    <td><?= e(formatOrderDate($order['criado_em'] ?? null)) ?></td>
                                    <td><?= e(money((float) ($order['total'] ?? 0))) ?></td>
                                    <td><?= e(str_replace('_', ' ', (string) ($order['status'] ?? ''))) ?></td>
                                    <td><?= e((string) ($order['pagamento_status'] ?? '')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>