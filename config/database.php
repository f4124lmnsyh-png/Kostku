<?php
declare(strict_types=1);

/**
 * KostKu database connection.
 * Set KOSTKU_DB_HOST, KOSTKU_DB_NAME, KOSTKU_DB_USER and KOSTKU_DB_PASS
 * as environment variables on the production server.
 */
$host = getenv('KOSTKU_DB_HOST') ?: '127.0.0.1';
$db   = getenv('KOSTKU_DB_NAME') ?: 'kostku';
$user = getenv('KOSTKU_DB_USER') ?: 'root';
$pass = getenv('KOSTKU_DB_PASS') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$db};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('[KostKu database] ' . $exception->getMessage());
    http_response_code(503);
    exit('Database KostKu belum terhubung. Pastikan MySQL aktif dan database kostku sudah diimpor.');
}
