<?php
require __DIR__ . '/../api/chat-store.php';

function check(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = openDatabase(':memory:');
initializeSchema($pdo);
$now = new DateTimeImmutable('2026-12-10T12:00:00Z');
$conversationId = '123e4567-e89b-12d3-a456-426614174000';
$expiredId = '123e4567-e89b-12d3-a456-426614174001';
createConversation($pdo, $conversationId, $now);
saveMessage($pdo, $conversationId, 'user', 'Bonjour', $now);
saveMessage($pdo, $conversationId, 'assistant', 'Bonjour !', $now);
check(count(loadMessages($pdo, $conversationId)) === 2, 'conversation messages persist');
check(dckdevUtf8Preview('é' . str_repeat('x', 120), 2) === 'éx…', 'message previews preserve UTF-8 boundaries');
check(count(getConversationMessages($pdo, $conversationId)) === 2, 'admin can read conversation details');
check(count(listConversations($pdo, 'Bonjour')) === 1, 'admin search matches message content');
createConversation($pdo, $expiredId, $now->modify('-91 days'));
check(purgeExpired($pdo, $now) === 1, '90-day retention removes expired conversations');
check(count(loadMessages($pdo, $conversationId)) === 2, 'active conversation remains');
check(deleteConversation($pdo, $conversationId), 'admin can delete a conversation');
check(count(loadMessages($pdo, $conversationId)) === 0, 'deletion cascades to messages');
echo "chat-store tests passed\n";
