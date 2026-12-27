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

try {
    $pdo = dckdevConfiguredDatabase($config);
    $result = dckdevTelegramSendReport($config, $pdo);
    if ($result['ok']) {
        echo "Rapport Telegram envoyé.\n";
        exit(0);
    }
    fwrite(STDERR, 'Envoi impossible : ' . ($result['error'] ?? 'erreur inconnue') . "\n");
    exit(1);
} catch (Throwable $error) {
    fwrite(STDERR, 'Erreur : ' . $error->getMessage() . "\n");
    exit(1);
}
