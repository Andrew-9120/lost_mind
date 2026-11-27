<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

/**
 * Escapa caracteres especiais de LIKE (% e _) para busca literal.
 */
function escapeCatalogLike(string $value): string
{
    return strtr($value, [
        '\\' => '\\\\',
        '%' => '\\%',
        '_' => '\\_',
    ]);
}

try {
    $query = trim((string) ($_GET['q'] ?? ''));
    $category = trim((string) ($_GET['categoria'] ?? ''));

    $sql = 'SELECT id, titulo, autor, categoria, preco, quantidade, capa
            FROM livros
            WHERE ativo = 1 AND quantidade > 0';
    $params = [];

    if ($query !== '') {
        $pattern = '%' . escapeCatalogLike($query) . '%';
        $sql .= ' AND (titulo LIKE ? ESCAPE \'\\\\\' OR autor LIKE ? ESCAPE \'\\\\\' OR categoria LIKE ? ESCAPE \'\\\\\')';
        $params[] = $pattern;
        $params[] = $pattern;
        $params[] = $pattern;
    }

    if ($category !== '') {
        $sql .= ' AND categoria = ?';
        $params[] = $category;
    }

    $sql .= ' ORDER BY criado_em DESC LIMIT 100';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    $books = $stmt->fetchAll();

    echo json_encode($books, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $exception) {
    error_log('Erro ao carregar catálogo: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(
        ['error' => 'Não foi possível carregar o catálogo no momento.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
}
