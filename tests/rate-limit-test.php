<?php
require __DIR__ . '/../api/rate-limit.php';

function assertRateLimit(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$timestamps = [];
for ($now = 1000; $now < 1003; $now++) {
    $result = dckdevConsumeRateLimit($timestamps, $now, 3, 60);
    assertRateLimit($result['allowed'], 'requests inside the limit are allowed');
    $timestamps = $result['timestamps'];
}
$limited = dckdevConsumeRateLimit($timestamps, 1003, 3, 60);
assertRateLimit(!$limited['allowed'], 'the next request is rate limited');
assertRateLimit($limited['retry_after'] === 57, 'retry time reflects the oldest request expiry');
$expiredWindow = dckdevConsumeRateLimit($limited['timestamps'], 1060, 3, 60);
assertRateLimit($expiredWindow['allowed'], 'expired timestamps no longer count');
echo "rate-limit tests passed\n";
