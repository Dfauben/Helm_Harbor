<?php
$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '3306';
$db   = getenv('DB_DATABASE') ?: '';
$user = getenv('DB_USERNAME') ?: '';
$pass = getenv('DB_PASSWORD') ?: '';

$info = [
    'status' => 'ok',
    'db' => 'down',
    'db_error' => '',
    'tables' => 0,
    'users' => 0,
    'now' => date('c'),
    'php' => PHP_VERSION,
    'project' => 'helm-weekly',
];

try {
    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [
        PDO::ATTR_TIMEOUT => 2,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $info['db'] = 'up';
    $info['tables'] = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='{$db}'")->fetchColumn();
    $info['users'] = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
} catch (Throwable $e) {
    $info['status'] = 'degraded';
    $info['db_error'] = $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
