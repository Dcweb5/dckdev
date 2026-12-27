<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/auth.php';
requireAdminAuth();

$id = (string)($_GET['id'] ?? '');
if (preg_match('/\A[0-9a-f-]{36}\z/i', $id) !== 1) {
    http_response_code(400);
    exit('Identifiant invalide.');
}

try {
    $config = dckdevLoadConfig();
    $pdo = dckdevConfiguredDatabase($config);
    $messages = getConversationMessages($pdo, $id);
} catch (Throwable $error) {
    http_response_code(503);
    exit('Export indisponible.');
}
if ($messages === []) {
    http_response_code(404);
    exit('Conversation introuvable.');
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="dckdev-conversation-' . substr($id, 0, 8) . '.csv"');
header('Cache-Control: no-store, private');
$output = fopen('php://output', 'wb');
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, ['Date UTC', 'Rôle', 'Message']);
foreach ($messages as $message) {
    fputcsv($output, [
        safeCsvCell((string)$message['created_at']),
        safeCsvCell((string)$message['role']),
        safeCsvCell((string)$message['content']),
    ]);
}
fclose($output);
