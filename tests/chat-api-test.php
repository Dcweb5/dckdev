<?php
require __DIR__ . '/../api/chat-store.php';
require __DIR__ . '/../api/chat-service.php';

function same(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ': ' . var_export($actual, true));
    }
}

$pdo = openDatabase(':memory:');
initializeSchema($pdo);
$config = [
    'deepseek_api_key' => 'test-key',
    'deepseek_api_url' => 'https://api.deepseek.com/chat/completions',
    'deepseek_model' => 'deepseek-chat',
];
$transport = static function (string $url, array $headers, array $payload): array {
    same('https://api.deepseek.com/chat/completions', $url, 'provider URL is configured');
    same('Bearer test-key', $headers['Authorization'] ?? null, 'key is sent only in server-side transport');
    same('system', $payload['messages'][0]['role'] ?? null, 'fixed system context is first');
    return [
        'status' => 200,
        'body' => json_encode(['choices' => [['message' => ['content' => 'Réponse test']]]], JSON_THROW_ON_ERROR),
    ];
};

$valid = handleChatRequest(['message' => 'Bonjour'], $config, $pdo, $transport);
same(200, $valid['status'], 'valid chat returns HTTP 200');
same('Réponse test', $valid['body']['reply'], 'provider reply is returned');
same(2, count(loadMessages($pdo, $valid['body']['conversation_id'])), 'both turns persist');
same(400, handleChatRequest([], $config, $pdo, $transport)['status'], 'missing text is rejected');
same(400, handleChatRequest(['message' => str_repeat('x', 5001)], $config, $pdo, $transport)['status'], 'oversized text is rejected');
same(400, handleChatRequest(['message' => 'hi', 'conversation_id' => '../bad'], $config, $pdo, $transport)['status'], 'invalid conversation id is rejected');
$unconfigured = handleChatRequest(['message' => 'Message pendant la configuration'], ['deepseek_api_key' => ''], $pdo, $transport);
same(503, $unconfigured['status'], 'missing key fails closed');
same(1, count(loadMessages($pdo, $unconfigured['body']['conversation_id'])), 'unconfigured user message is still saved');
$failedTransport = static fn(string $url, array $headers, array $payload): array => ['status' => 502, 'body' => '{}'];
$failed = handleChatRequest(['message' => 'Je réessaierai'], $config, $pdo, $failedTransport);
same(502, $failed['status'], 'provider failure is converted to a controlled response');
same(1, count(loadMessages($pdo, $failed['body']['conversation_id'])), 'user message remains saved after provider failure');

$captured = [];
$captureTransport = static function (string $url, array $headers, array $payload) use (&$captured): array {
    $captured[] = $payload;
    return ['status' => 200, 'body' => json_encode(['choices' => [['message' => ['content' => 'Réponse courte']]]], JSON_THROW_ON_ERROR)];
};
$first = handleChatRequest(['message' => 'Je veux un tunnel de vente, mon budget est de 100 euro, mon WhatsApp est 69955666.'], $config, $pdo, $captureTransport);
$second = handleChatRequest(['message' => 'Est-ce faisable avec 100 euro ?', 'conversation_id' => $first['body']['conversation_id']], $config, $pdo, $captureTransport);
same(200, $second['status'], 'second turn succeeds');
$secondSystem = (string)($captured[1]['messages'][0]['content'] ?? '');
same(true, str_contains($secondSystem, '100 euro'), 'known budget is kept in the agent context');
same(true, str_contains($secondSystem, '69955666'), 'known WhatsApp number is kept in the agent context');
same(true, str_contains(strtolower($secondSystem), 'tunnel de vente'), 'known need is kept in the agent context');
same(true, count($captured[1]['messages']) >= 4, 'conversation history is sent with the new turn');
echo "chat-api tests passed\n";
