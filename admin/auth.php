<?php
declare(strict_types=1);

function startAdminSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('DCKDEV_ADMIN');
    $isHttps = isset($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/admin',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function verifyAdminPassword(string $password, string $hash): bool
{
    return $hash !== '' && password_verify($password, $hash);
}

function createCsrfToken(): string
{
    startAdminSession();
    $token = bin2hex(random_bytes(32));
    $_SESSION['dckdev_admin_csrf'] = $token;
    return $token;
}

function validateCsrfToken(string $candidate): bool
{
    startAdminSession();
    $stored = $_SESSION['dckdev_admin_csrf'] ?? '';
    return is_string($stored) && $stored !== '' && hash_equals($stored, $candidate);
}

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function safeCsvCell(string $value): string
{
    if (preg_match('/\A[\s\x00-\x1f]*[=+\-@]/u', $value) === 1) {
        return "'" . $value;
    }
    return $value;
}

function adminIsAuthenticated(): bool
{
    startAdminSession();
    return ($_SESSION['dckdev_admin_authenticated'] ?? false) === true;
}

function requireAdminAuth(): void
{
    if (adminIsAuthenticated()) {
        return;
    }
    header('Location: /admin/login.php', true, 303);
    exit;
}
