<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/database.php';

/**
 * Faz o upload seguro da capa do livro e retorna o nome do arquivo salvo.
 */
function uploadCapa(?array $file): ?string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $maxSize = 2 * 1024 * 1024;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > $maxSize) {
        throw new InvalidArgumentException('A capa deve ter até 2 MB.');
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new InvalidArgumentException('Arquivo de capa inválido.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!is_string($mime) || !isset($allowedTypes[$mime])) {
        throw new InvalidArgumentException('Formato de capa inválido. Use JPG, PNG ou WEBP.');
    }

    $uploadDir = dirname(__DIR__) . '/uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Não foi possível preparar a pasta de uploads.');
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
    $destination = $uploadDir . '/' . $fileName;

    if (!move_uploaded_file($tmpName, $destination)) {
        throw new RuntimeException('Não foi possível salvar a capa.');
    }

    return $fileName;
}

function renderRegisterError(int $statusCode, string $message): never
{
    http_response_code($statusCode);
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo 'Não foi possível cadastrar: ' . $safeMessage . ' <a href="../pages/cadastrar.php">Voltar</a>';
    exit;
}

$uploadedFileName = null;

try {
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
        $titulo === ''
        || $autor === ''
        || $categoria === ''
        || $preco === false
        || !is_finite($preco)
        || $preco < 0
        || $quantidade === false
        || $quantidade < 0
    ) {
        throw new InvalidArgumentException('Preencha os campos obrigatórios com valores válidos.');
    }

    $uploadedFileName = uploadCapa($_FILES['capa'] ?? null);

    $sql = 'INSERT INTO livros
                (titulo, autor, categoria, editora, ano_publicacao, preco, quantidade, capa)
            VALUES
                (:titulo, :autor, :categoria, :editora, :ano, :preco, :quantidade, :capa)';

    $stmt = db()->prepare($sql);
    $stmt->execute([
        'titulo' => $titulo,
        'autor' => $autor,
        'categoria' => $categoria,
        'editora' => $editora,
        'ano' => $anoPublicacao,
        'preco' => $preco,
        'quantidade' => $quantidade,
        'capa' => $uploadedFileName,
    ]);

    header('Location: ../pages/livros.php?salvo=1');
    exit;
} catch (InvalidArgumentException $exception) {
    if ($uploadedFileName !== null) {
        @unlink(dirname(__DIR__) . '/uploads/' . $uploadedFileName);
    }
    renderRegisterError(400, $exception->getMessage());
} catch (Throwable $exception) {
    if ($uploadedFileName !== null) {
        @unlink(dirname(__DIR__) . '/uploads/' . $uploadedFileName);
    }
    error_log('Erro ao cadastrar livro: ' . $exception->getMessage());
    renderRegisterError(500, 'Erro interno ao cadastrar o livro.');
}