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

$webhookUrl = null;
$siteUrl = rtrim((string)($config['site_url'] ?? 'https://dckdev.com'), '/');
foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--webhook') {
        $webhookUrl = $siteUrl . '/api/telegram-webhook.php';
    } elseif (str_starts_with($argument, '--webhook=')) {
        $webhookUrl = substr($argument, strlen('--webhook='));
    } elseif ($argument === '--delete-webhook') {
        $result = dckdevTelegramApi($config, 'deleteWebhook', ['drop_pending_updates' => false]);
        echo 'delete_webhook: ' . ($result['ok'] ? 'OK' : 'ERREUR — ' . ($result['error'] ?? 'inconnue')) . "\n";
    }
}

if ($webhookUrl !== null && !filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
    fwrite(STDERR, "URL de webhook invalide.\n");
    exit(1);
}

$results = dckdevTelegramSetup($config, $webhookUrl);
$failed = false;
foreach ($results as $name => $result) {
    if ($result['ok']) {
        echo $name . ': OK' . "\n";
    } else {
        $failed = true;
        echo $name . ': ERREUR — ' . ($result['error'] ?? 'inconnue') . "\n";
    }
}
exit($failed ? 1 : 0);
