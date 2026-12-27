<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/auth.php';
requireAdminAuth();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !validateCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('Requête non autorisée.');
}
if (($_POST['confirm_delete'] ?? '') !== '1') {
    http_response_code(400);
    exit('Confirmez la suppression avant de continuer.');
}
$id = (string)($_POST['conversation_id'] ?? '');
if (preg_match('/\A[0-9a-f-]{36}\z/i', $id) !== 1) {
    http_response_code(400);
    exit('Identifiant invalide.');
}
try {
    $config = dckdevLoadConfig();
    $pdo = dckdevConfiguredDatabase($config);
    deleteConversation($pdo, $id);
} catch (Throwable $error) {
    http_response_code(503);
    exit('Suppression indisponible.');
}
header('Location: /admin/conversations.php', true, 303);
exit;
