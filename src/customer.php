<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = db();
$view = (string) ($_GET['view'] ?? (current_customer() ? 'account' : 'login'));

if ($view === 'logout') {
    unset($_SESSION['customer']);
    session_regenerate_id(true);
    flash('success', 'Você saiu da sua conta.');
    redirect('customer.php?view=login');
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();

    try {
        if ($view === 'register') {
            $name = trim((string) ($_POST['nome'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $phone = trim((string) ($_POST['telefone'] ?? ''));
            $pass = (string) ($_POST['senha'] ?? '');
            $confirm = (string) ($_POST['confirmar_senha'] ?? '');

            if (
                mb_strlen($name) < 3
                || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || strlen($pass) < 10
                || $pass !== $confirm
            ) {
                throw new RuntimeException(
                    'Confira nome, e-mail e senha. A senha precisa ter 10 caracteres e as duas senhas devem ser iguais.'
                );
            }

            $phoneOrNull = $phone !== '' ? $phone : null;
            $passwordHash = password_hash($pass, PASSWORD_DEFAULT);

            $insertStmt = $pdo->prepare(
                'INSERT INTO clientes (nome, email, telefone, senha_hash) VALUES (?, ?, ?, ?)'
            );
            $insertStmt->execute([$name, $email, $phoneOrNull, $passwordHash]);

            $newCustomerId = (int) $pdo->lastInsertId();
            session_regenerate_id(true);
            $_SESSION['customer'] = [
                'id' => $newCustomerId,
                'nome' => $name,
                'email' => $email,
                'telefone' => $phoneOrNull,
            ];

            flash('success', 'Conta criada! Você já está conectado.');
            redirect('account.php');
        }

        if ($view === 'login') {
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['senha'] ?? '');

            $loginStmt = $pdo->prepare(
                'SELECT id, nome, email, telefone, senha_hash FROM clientes WHERE email = ? AND ativo = 1'
            );
            $loginStmt->execute([$email]);
            $customer = $loginStmt->fetch();

            if (
                !$customer
                || !password_verify($password, (string) ($customer['senha_hash'] ?? ''))
            ) {
                throw new RuntimeException('E-mail ou senha inválidos.');
            }

            session_regenerate_id(true);
            $_SESSION['customer'] = [
                'id' => (int) $customer['id'],
                'nome' => (string) $customer['nome'],
                'email' => (string) $customer['email'],
                'telefone' => $customer['telefone'] ?? null,
            ];

            redirect('account.php');
        }
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            $error = 'Este e-mail já possui cadastro.';
        } else {
            error_log('Erro em customer.php: ' . $exception->getMessage());
            $error = 'Não foi possível concluir a operação.';
        }
    } catch (Throwable $exception) {
        $error = $exception instanceof RuntimeException
            ? $exception->getMessage()
            : 'Não foi possível concluir a operação.';
    }
}

if (current_customer() && $view === 'login') {
    redirect('account.php');
}

$pageTitle = $view === 'register' ? 'Criar minha conta' : 'Entrar como cliente';
$submittedName = (string) ($_POST['nome'] ?? '');
$submittedEmail = (string) ($_POST['email'] ?? '');
$submittedPhone = (string) ($_POST['telefone'] ?? '');
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · Lost Mind Books</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
    <form class="login-card" method="post">
        <a href="index.php">
            <img src="assets/img/logo.png" alt="Lost Mind Books">
        </a>

        <span class="eyebrow">ÁREA DO LEITOR</span>
        <h1><?= e($pageTitle) ?></h1>

        <?php show_flash(); ?>

        <?php if ($error !== ''): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <?php if ($view === 'register'): ?>
            <label>
                Nome completo
                <input name="nome" required minlength="3" value="<?= e($submittedName) ?>">
            </label>

            <label>
                E-mail
                <input type="email" name="email" required value="<?= e($submittedEmail) ?>">
            </label>

            <label>
                Telefone (opcional)
                <input name="telefone" value="<?= e($submittedPhone) ?>">
            </label>

            <label>
                Senha
                <input type="password" name="senha" required minlength="10" autocomplete="new-password">
            </label>

            <label>
                Confirmar senha
                <input type="password" name="confirmar_senha" required minlength="10" autocomplete="new-password">
            </label>

            <button class="button button-primary" type="submit">Criar conta</button>
            <a href="customer.php?view=login">Já tenho uma conta</a>
        <?php else: ?>
            <label>
                E-mail
                <input type="email" name="email" required autocomplete="username" value="<?= e($submittedEmail) ?>">
            </label>

            <label>
                Senha
                <input type="password" name="senha" required autocomplete="current-password">
            </label>

            <button class="button button-primary" type="submit">Entrar na minha conta</button>
            <a href="customer.php?view=register">Ainda não tenho cadastro · Criar conta</a>
        <?php endif; ?>

        <a href="index.php">Voltar para a loja</a>
        <small>Conta de demonstração: cliente@lostmindbooks.local / Cliente@12345</small>
    </form>
</body>
</html>