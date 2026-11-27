<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/database.php';

function renderError(int $statusCode, string $message): void
{
    http_response_code($statusCode);
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo 'Não foi possível atualizar: ' . $safeMessage . ' <a href="../pages/livros.php">Voltar</a>';
    exit;
}

try {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $titulo = trim((string) ($_POST['titulo'] ?? ''));
    $autor = trim((string) ($_POST['autor'] ?? ''));
    $categoria = trim((string) ($_POST['categoria'] ?? ''));
    $editoraRaw = trim((string) ($_POST['editora'] ?? ''));
    $editora = $editoraRaw !== '' ? $editoraRaw : null;

    $anoRaw = trim((string) ($_POST['ano_publicacao'] ?? ''));
    $anoPublicacao = null;
    if ($anoRaw !== '') {
        $anoValidado = filter_var($anoRaw, FILTER_VALIDATE_INT);
        if ($anoValidado === false || $anoValidado < 0 || $anoValidado > 9999) {
            throw new InvalidArgumentException('Ano de publicação inválido.');
        }
        $anoPublicacao = $anoValidado;
    }

    $preco = filter_var($_POST['preco'] ?? null, FILTER_VALIDATE_FLOAT);
    $quantidade = filter_var($_POST['quantidade'] ?? null, FILTER_VALIDATE_INT);

    if (
        !$id
        || $titulo === ''
        || $autor === ''
        || $categoria === ''
        || $preco === false
        || !is_finite($preco)
        || $preco < 0
        || $quantidade === false
        || $quantidade < 0
    ) {
        throw new InvalidArgumentException('Dados inválidos.');
    }

    $sql = 'UPDATE livros
            SET titulo = ?, autor = ?, categoria = ?, editora = ?, ano_publicacao = ?, preco = ?, quantidade = ?
            WHERE id = ?';

    $stmt = db()->prepare($sql);
    $stmt->execute([
        $titulo,
        $autor,
        $categoria,
        $editora,
        $anoPublicacao,
        $preco,
        $quantidade,
        $id,
    ]);

    header('Location: ../pages/livros.php?atualizado=1');
    exit;
} catch (InvalidArgumentException $exception) {
    renderError(400, $exception->getMessage());
} catch (Throwable $exception) {
    error_log('Erro ao atualizar livro: ' . $exception->getMessage());
    renderError(500, 'Erro interno ao salvar as alterações.');
}