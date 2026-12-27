<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Ce script ne peut être lancé qu’en ligne de commande.');
}

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/telegram-service.php';

$config = dckdevLoadConfig();
if (!dckdevTelegramIsConfigured($config)) {
    fwrite(STDERR, "Token ou chat Telegram manquant dans private/config.php.\n");
    exit(1);
}

$pdo = dckdevConfiguredDatabase($config);
$delete = dckdevTelegramApi($config, 'deleteWebhook', ['drop_pending_updates' => false]);
if (!$delete['ok']) {
    fwrite(STDERR, 'Impossible de désactiver le webhook : ' . ($delete['error'] ?? 'erreur inconnue') . "\n");
    exit(1);
}
echo "Bot Telegram Chris en écoute (long polling).\n";
flush();

$offset = 0;
while (true) {
    $response = dckdevTelegramApi($config, 'getUpdates', [
        'offset' => $offset,
        'timeout' => 20,
        'limit' => 100,
        'allowed_updates' => ['message'],
    ], [], 35);
    if (!$response['ok']) {
        fwrite(STDERR, 'getUpdates : ' . ($response['error'] ?? 'erreur inconnue') . "\n");
        sleep(3);
        continue;
    }
    $updates = is_array($response['result']) ? $response['result'] : [];
    foreach ($updates as $update) {
        if (!is_array($update)) {
            continue;
        }
        $offset = max($offset, (int)($update['update_id'] ?? 0) + 1);
        $message = $update['message'] ?? null;
        if (!is_array($message)) {
            continue;
        }
        $chatId = (string)($message['chat']['id'] ?? '');
        $text = trim((string)($message['text'] ?? ''));
        if ($chatId === '' || $text === '' || !dckdevTelegramIsAuthorizedChat($config, $chatId)) {
            continue;
        }
        try {
            $reply = dckdevTelegramHandleDirective($pdo, $config, $text, $chatId);
            if ($reply !== '') {
                dckdevTelegramSendMessage($config, $reply, $chatId);
            }
        } catch (Throwable $error) {
            fwrite(STDERR, 'Traitement message : ' . $error->getMessage() . "\n");
        }
    }
    if ($updates === []) {
        usleep(300000);
    }
}
