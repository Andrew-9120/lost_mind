<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/database.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

try {
    $id = filter_var(
        $_POST['id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($id !== false && $id !== null) {
        $stmt = db()->prepare('DELETE FROM livros WHERE id = ?');
        $stmt->execute([$id]);
    }

    header('Location: ../pages/livros.php?excluido=1');
    exit;
} catch (Throwable $exception) {
    error_log('Erro ao excluir livro: ' . $exception->getMessage());
    http_response_code(500);
    exit('Não foi possível excluir o livro no momento.');
}