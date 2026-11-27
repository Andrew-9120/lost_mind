<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$code = trim((string) ($_GET['codigo'] ?? ''));

$stmt = db()->prepare('SELECT * FROM pedidos WHERE codigo = ?');
$stmt->execute([$code]);
$order = $stmt->fetch();

$lastOrder = $_SESSION['last_order'] ?? '';
$hasSessionMatch = is_string($lastOrder) && $lastOrder !== '' && hash_equals($lastOrder, $code);

if (!$order || !$hasSessionMatch) {
    http_response_code(404);
    exit('Pedido não encontrado nesta sessão.');
}

$orderCode = (string) ($order['codigo'] ?? '');
$orderTotal = (float) ($order['total'] ?? 0);
$orderStatus = (string) ($order['status'] ?? '');
$paymentStatus = (string) ($order['pagamento_status'] ?? '');
$customerEmail = (string) ($order['cliente_email'] ?? '');
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pedido recebido · Lost Mind Books</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="store-body">
    <main class="success-wrap">
        <div class="success-symbol">✦</div>
        <span class="eyebrow">PEDIDO REGISTRADO</span>
        <h1>Obrigado por escolher a Lost Mind Books.</h1>
        <p>Seu pedido <strong><?= e($orderCode) ?></strong> foi recebido e está aguardando processamento.</p>
        <h2><?= e(money($orderTotal)) ?></h2>
        <p>
            Status: <span class="category-pill"><?= e($orderStatus) ?></span> ·
            Pagamento: <?= e($paymentStatus) ?>
        </p>
        <p>
            Enviamos os detalhes para <?= e($customerEmail) ?> (simulação acadêmica: sem envio automático de e-mail).
        </p>
        <a class="button button-primary" href="index.php">Voltar à loja</a>
    </main>
</body>
</html>