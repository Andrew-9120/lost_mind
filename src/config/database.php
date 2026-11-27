<?php

declare(strict_types=1);

/**
 * Retorna uma instância única (singleton) de PDO configurada para o MySQL.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'db';
    $port = getenv('DB_PORT') ?: '3306';
    $dbName = getenv('DB_NAME') ?: 'lost_mind_books';
    $username = getenv('DB_USER') ?: 'lostmind';
    $password = getenv('DB_PASS') ?: 'lostmind_dev';

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $dbName
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, $username, $password, $options);
    } catch (PDOException $exception) {
        throw new RuntimeException(
            'Não foi possível conectar ao banco de dados.',
            (int) $exception->getCode(),
            $exception
        );
    }

    return $pdo;
}