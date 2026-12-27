<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
startAdminSession();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !validateCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('Requête non autorisée.');
}
$_SESSION = [];
$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 42000,
    'path' => $params['path'] ?? '/admin',
    'secure' => (bool)($params['secure'] ?? false),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_destroy();
header('Location: /admin/login.php', true, 303);
exit;
