<?php
$host = getenv('KOSTKU_DB_HOST') ?: '127.0.0.1';
$db = getenv('KOSTKU_DB_NAME') ?: 'kostku';
$user = getenv('KOSTKU_DB_USER') ?: 'root';
$pass = getenv('KOSTKU_DB_PASS') ?: '';
$pdo = new PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
