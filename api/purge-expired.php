<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

try {
    $config = dckdevLoadConfig();
    if ($config === []) {
        throw new RuntimeException('Private DCKDEV config is missing.');
    }
    $pdo = dckdevConfiguredDatabase($config);
    $removed = purgeExpired($pdo, new DateTimeImmutable('now', new DateTimeZone('UTC')));
    fwrite(STDOUT, sprintf("Purged %d expired conversation(s).\n", $removed));
} catch (Throwable $error) {
    error_log('DCKDEV conversation retention purge failed.');
    fwrite(STDERR, "Conversation purge failed. Check private configuration and SQLite permissions.\n");
    exit(1);
}
