<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']),
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float|string $value): string
{
    return 'R$ ' . number_format((float) $value, 2, ',', '.');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    $sessionToken = $_SESSION['csrf'] ?? '';
    $submittedToken = (string) ($_POST['csrf'] ?? '');

    if (
        !is_string($sessionToken)
        || $sessionToken === ''
        || !hash_equals($sessionToken, $submittedToken)
    ) {
        http_response_code(419);
        exit('Sessão expirada. Atualize a página e tente novamente.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function show_flash(): void
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return;
    }

    $flashData = $_SESSION['flash'];
    $type = (string) ($flashData['type'] ?? 'info');
    $message = (string) ($flashData['message'] ?? '');

    echo '<div class="notice ' . e($type) . '">' . e($message) . '</div>';
    unset($_SESSION['flash']);
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user'])
        ? $_SESSION['user']
        : null;
}

function current_customer(): ?array
{
    return isset($_SESSION['customer']) && is_array($_SESSION['customer'])
        ? $_SESSION['customer']
        : null;
}

function require_customer(): array
{
    $customer = current_customer();
    if (!$customer) {
        redirect('customer.php?view=login');
    }

    return $customer;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('admin.php?view=login');
    }

    return $user;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    $role = (string) ($user['perfil'] ?? '');

    if (!in_array($role, $roles, true)) {
        http_response_code(403);
        exit('Acesso não autorizado para este perfil.');
    }

    return $user;
}

function upload_cover(?array $file): ?string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Falha no envio da capa.');
    }

    $maxSize = 2 * 1024 * 1024;
    if (($file['size'] ?? 0) > $maxSize) {
        throw new RuntimeException('A capa deve ter no máximo 2 MB.');
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new RuntimeException('Arquivo de envio inválido.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!is_string($mime) || !isset($allowed[$mime]) || getimagesize($tmpName) === false) {
        throw new RuntimeException('Formato inválido. Use JPG, PNG ou WEBP.');
    }

    $uploadDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Não foi possível preparar a pasta de capas.');
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $destination = $uploadDir . $fileName;

    if (!move_uploaded_file($tmpName, $destination)) {
        throw new RuntimeException('Não foi possível salvar a capa.');
    }

    return $fileName;
}

function delete_cover(?string $name): void
{
    if (!$name || basename($name) !== $name) {
        return;
    }

    $path = __DIR__ . '/../uploads/' . $name;
    if (is_file($path)) {
        @unlink($path);
    }
}

function cover_url(?string $name): string
{
    if (!$name) {
        return 'assets/img/cover-placeholder.svg';
    }

    return 'uploads/' . rawurlencode(basename($name));
}

function admin_header(string $title, string $active = 'dashboard'): void
{
    $user = current_user() ?? [
        'nome' => 'Usuário',
        'perfil' => 'operador',
        'codigo_acesso' => '',
    ];

    $userRole = (string) ($user['perfil'] ?? '');
    $menuItems = [
        'dashboard' => '▦ Visão geral',
        'books' => '▤ Acervo',
        'orders' => '▣ Pedidos',
        'staff' => '♙ Funcionários',
        'reports' => '◷ Relatórios',
    ];
    ?>
    <!doctype html>
    <html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> · Lost Mind Books</title>
        <link rel="stylesheet" href="assets/css/style.css">
    </head>
    <body class="admin-body">
        <div class="app-shell">
            <aside class="sidebar">
                <a class="brand" href="admin.php">
                    <img src="assets/img/logo.png" alt="">
                    <span>
                        <strong>LOST MIND</strong>
                        <small>BOOKS · GESTÃO</small>
                    </span>
                </a>

                <p class="nav-caption">PAINEL ADMINISTRATIVO</p>

                <?php foreach ($menuItems as $key => $label): ?>
                    <?php if ($key === 'staff' && $userRole !== 'admin') continue; ?>
                    <a class="nav-link <?= $active === $key ? 'active' : '' ?>" href="admin.php?view=<?= e($key) ?>">
                        <?= e($label) ?>
                    </a>
                <?php endforeach; ?>

                <div class="sidebar-note">“Cada livro é uma porta. Cada leitor, uma nova jornada.”</div>

                <div class="sidebar-foot">
                    <?= e((string) ($user['nome'] ?? '')) ?><br>
                    <small><?= e(strtoupper($userRole)) ?> · <?= e((string) ($user['codigo_acesso'] ?? '')) ?></small><br>
                    <a href="admin.php?view=logout">Sair do painel</a>
                </div>
            </aside>

            <main class="main-content">
                <div class="topbar">
                    <div>
                        <span class="eyebrow">LOST MIND BOOKS / BACKOFFICE</span>
                        <h1><?= e($title) ?></h1>
                    </div>
                    <a class="button button-ghost" href="index.php" target="_blank">Ver loja ↗</a>
                </div>
                <?php show_flash(); ?>
    <?php
}

function admin_footer(): void
{
    ?>
            </main>
        </div>
    </body>
    </html>
    <?php
}