<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

if (!current_user()) {
    http_response_code(401);
    echo json_encode(['error' => 'Acesso não autorizado.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));
$sort = (string) ($_GET['sort'] ?? 'id');
$dir = strtolower((string) ($_GET['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

$allowedSorts = [
    'id' => 'id',
    'titulo' => 'titulo',
    'autor' => 'autor',
    'preco' => 'preco',
    'quantidade' => 'quantidade',
];
$sortColumn = $allowedSorts[$sort] ?? 'id';

$escaped = strtr($q, [
    '\\' => '\\\\',
    '%' => '\\%',
    '_' => '\\_',
]);
$likePattern = '%' . $escaped . '%';

$pdo = db();
$sql = "SELECT id, titulo, autor, categoria, preco, quantidade, capa
        FROM livros
        WHERE ativo = 1
          AND (
              titulo LIKE ? ESCAPE '\\\\'
              OR autor LIKE ? ESCAPE '\\\\'
              OR categoria LIKE ? ESCAPE '\\\\'
          )
        ORDER BY {$sortColumn} {$dir}
        LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute([$likePattern, $likePattern, $likePattern]);
$rows = $stmt->fetchAll();

$user = current_user();
$isAdmin = (($user['perfil'] ?? '') === 'admin');

$books = array_map(static function (array $book) use ($isAdmin): array {
    return [
        'id' => (int) ($book['id'] ?? 0),
        'titulo' => (string) ($book['titulo'] ?? ''),
        'autor' => (string) ($book['autor'] ?? ''),
        'categoria' => (string) ($book['categoria'] ?? ''),
        'preco_formatado' => money((float) ($book['preco'] ?? 0)),
        'quantidade' => (int) ($book['quantidade'] ?? 0),
        'capa_url' => cover_url($book['capa'] ?? null),
        'can_delete' => $isAdmin,
    ];
}, $rows);

echo json_encode([
    'total' => count($books),
    'csrf' => csrf_token(),
    'books' => $books,
], JSON_UNESCAPED_UNICODE);
