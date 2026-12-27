<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/telegram-service.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}

$config = dckdevLoadConfig();
$secret = trim((string)($config['telegram']['webhook_secret'] ?? ''));
$receivedSecret = (string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
if ($secret === '' || !hash_equals($secret, $receivedSecret)) {
    http_response_code(403);
    exit;
}

$raw = file_get_contents('php://input');
$update = is_string($raw) ? json_decode($raw, true) : null;
if (!is_array($update)) {
    http_response_code(200);
    exit;
}

ignore_user_abort(true);
http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
echo '{"ok":true}';
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}

$message = $update['message'] ?? null;
if (!is_array($message)) {
    exit;
}
$chatId = (string)($message['chat']['id'] ?? '');
$text = trim((string)($message['text'] ?? ''));
if ($chatId === '' || $text === '' || !dckdevTelegramIsAuthorizedChat($config, $chatId)) {
    exit;
}

try {
    $pdo = dckdevConfiguredDatabase($config);
    $reply = dckdevTelegramHandleDirective($pdo, $config, $text, $chatId);
    if ($reply !== '') {
        dckdevTelegramSendMessage($config, $reply, $chatId);
    }
} catch (Throwable $error) {
    error_log('DCKDEV Telegram webhook failed: ' . $error->getMessage());
}
