<?php
require __DIR__ . '/../admin/auth.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$hash = password_hash('admin-test-password', PASSWORD_DEFAULT);
check(verifyAdminPassword('admin-test-password', $hash), 'valid admin password authenticates');
check(!verifyAdminPassword('wrong-password', $hash), 'wrong admin password is rejected');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$token = createCsrfToken();
check(validateCsrfToken($token), 'issued CSRF token is accepted');
check(!validateCsrfToken('not-the-token'), 'wrong CSRF token is rejected');
check(escapeHtml('<script>') === '&lt;script&gt;', 'HTML is escaped');
check(safeCsvCell('=2+2') === "'=2+2", 'CSV formula prefix is neutralized');
echo "admin tests passed\n";
