<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Ce script s’exécute uniquement en ligne de commande.');
}

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/follow-up-service.php';

$config = dckdevLoadConfig();
if ($config === []) {
    fwrite(STDERR, "Configuration privée manquante.\n");
    exit(1);
}

try {
    $pdo = dckdevConfiguredDatabase($config);
    $summary = dckdevProcessDueFollowUps($pdo, $config, null, null, 20);
    echo json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), PHP_EOL;
    exit($summary['failed'] > 0 ? 2 : 0);
} catch (Throwable $error) {
    fwrite(STDERR, 'Relances indisponibles : ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
