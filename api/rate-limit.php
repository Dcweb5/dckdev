<?php
declare(strict_types=1);

function dckdevConsumeRateLimit(array $timestamps, int $now, int $limit = 12, int $windowSeconds = 60): array
{
    $limit = max(1, $limit);
    $windowSeconds = max(1, $windowSeconds);
    $cutoff = $now - $windowSeconds;
    $recent = array_values(array_filter(
        $timestamps,
        static fn(mixed $timestamp): bool => is_int($timestamp) && $timestamp > $cutoff
    ));

    if (count($recent) >= $limit) {
        return [
            'allowed' => false,
            'timestamps' => $recent,
            'retry_after' => max(1, $recent[0] + $windowSeconds - $now),
        ];
    }

    $recent[] = $now;
    return ['allowed' => true, 'timestamps' => $recent, 'retry_after' => 0];
}
