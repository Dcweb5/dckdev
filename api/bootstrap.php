<?php
declare(strict_types=1);

require_once __DIR__ . '/chat-store.php';

function dckdevLoadConfig(): array
{
    $configuredPath = getenv('DCKDEV_CONFIG_PATH');
    $configPath = is_string($configuredPath) && $configuredPath !== ''
        ? $configuredPath
        : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'config.php';

    if (!is_file($configPath) || !is_readable($configPath)) {
        return [];
    }
    $config = require $configPath;
    return is_array($config) ? $config : [];
}

function dckdevConfiguredDatabase(array $config): PDO
{
    $path = $config['database_path'] ?? null;
    if (!is_string($path) || $path === '') {
        throw new RuntimeException('Database path is not configured.');
    }
    $pdo = openDatabase($path);
    initializeSchema($pdo);
    return $pdo;
}

function dckdevJsonResponse(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
