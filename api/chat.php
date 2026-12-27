<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/chat-service.php';
require_once __DIR__ . '/rate-limit.php';

header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    dckdevJsonResponse(405, ['error' => 'Méthode non autorisée.']);
}

$contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
if (!str_contains($contentType, 'application/json')) {
    dckdevJsonResponse(415, ['error' => 'Le format attendu est JSON.']);
}

$contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > 12000) {
    dckdevJsonResponse(413, ['error' => 'La requête est trop volumineuse.']);
}

$rawBody = file_get_contents('php://input');
if (!is_string($rawBody) || $rawBody === '' || strlen($rawBody) > 12000) {
    dckdevJsonResponse(400, ['error' => 'Requête vide ou invalide.']);
}
try {
    $input = json_decode($rawBody, true, 32, JSON_THROW_ON_ERROR);
} catch (JsonException $error) {
    dckdevJsonResponse(400, ['error' => 'Le JSON envoyé est invalide.']);
}
if (!is_array($input)) {
    dckdevJsonResponse(400, ['error' => 'Requête invalide.']);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('DCKDEV_CHAT');
    $isHttps = isset($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/api',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (!session_start()) {
        dckdevJsonResponse(503, ['error' => 'La session du chatbot est indisponible. Réessayez dans un instant.']);
    }
}
$rateLimit = dckdevConsumeRateLimit($_SESSION['dckdev_chat_attempts'] ?? [], time(), 12, 60);
$_SESSION['dckdev_chat_attempts'] = $rateLimit['timestamps'];
if (!$rateLimit['allowed']) {
    header('Retry-After: ' . $rateLimit['retry_after']);
    dckdevJsonResponse(429, ['error' => 'Vous avez envoyé plusieurs messages rapidement. Réessayez dans un instant.']);
}

$config = dckdevLoadConfig();
if ($config === []) {
    dckdevJsonResponse(503, ['error' => 'Le chatbot DeepSeek n’est pas encore configuré. Contactez DCKDEV directement.']);
}

try {
    $pdo = dckdevConfiguredDatabase($config);
    purgeExpired($pdo, new DateTimeImmutable('now', new DateTimeZone('UTC')));
} catch (Throwable $error) {
    error_log('DCKDEV chat storage is unavailable.');
    dckdevJsonResponse(503, ['error' => 'Le stockage des conversations est momentanément indisponible.']);
}

$result = handleChatRequest($input, $config, $pdo);
dckdevJsonResponse($result['status'], $result['body']);
