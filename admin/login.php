<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/auth.php';

header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

$config = dckdevLoadConfig();
$passwordHash = (string)($config['admin_password_hash'] ?? '');
$error = '';
$notice = $passwordHash === '' ? 'L’accès admin n’est pas encore configuré sur le serveur.' : '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!validateCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        $error = 'Le formulaire a expiré. Rechargez la page et réessayez.';
    } elseif ($passwordHash === '') {
        http_response_code(503);
        $error = $notice;
    } elseif (verifyAdminPassword((string)($_POST['password'] ?? ''), $passwordHash)) {
        startAdminSession();
        session_regenerate_id(true);
        $_SESSION['dckdev_admin_authenticated'] = true;
        createCsrfToken();
        header('Location: /admin/', true, 303);
        exit;
    } else {
        http_response_code(401);
        $error = 'Mot de passe incorrect.';
    }
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET, POST');
    http_response_code(405);
    $error = 'Méthode non autorisée.';
}

$csrfToken = createCsrfToken();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion admin — DCKDEV</title>
  <style>
    :root{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;color:#151923;background:#f4f3ef}*{box-sizing:border-box}body{min-height:100vh;margin:0;display:grid;place-items:center;padding:22px}.login{width:min(100%,410px);padding:34px;border:1px solid #d9d9d4;background:#fbfaf7}a{color:#244fca;text-decoration:none;font-weight:700}.mark{font-size:11px;font-weight:800;letter-spacing:.14em;color:#244fca;text-transform:uppercase}h1{margin:28px 0 8px;font-size:30px;letter-spacing:-.06em}p{color:#6e7480;font-size:13px;line-height:1.6}.alert{margin:20px 0;padding:12px;background:#f3e8dc;color:#6d3e21;font-size:12px}label{display:block;margin:24px 0 7px;font-size:11px;font-weight:700}input{width:100%;padding:13px;border:1px solid #d9d9d4;background:white;font:inherit}button{width:100%;margin-top:14px;padding:14px;border:0;background:#244fca;color:#fff;font:inherit;font-size:12px;font-weight:700;cursor:pointer}button:disabled{opacity:.5;cursor:not-allowed}.back{display:inline-block;margin-top:22px;font-size:11px}
  </style>
</head>
<body>
  <main class="login">
    <a class="mark" href="/">DCKDEV / ADMIN</a>
    <h1>Connexion</h1>
    <p>Accédez aux conversations du chatbot DCKDEV.</p>
    <?php if ($error !== ''): ?><div class="alert" role="alert"><?= escapeHtml($error) ?></div><?php elseif ($notice !== ''): ?><div class="alert" role="status"><?= escapeHtml($notice) ?></div><?php endif; ?>
    <form method="post" action="/admin/login.php">
      <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>">
      <label for="password">Mot de passe administrateur</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required <?= $passwordHash === '' ? 'disabled' : '' ?>>
      <button type="submit" <?= $passwordHash === '' ? 'disabled' : '' ?>>Ouvrir l’espace admin</button>
    </form>
    <a class="back" href="/">← Retour au site</a>
  </main>
</body>
</html>
