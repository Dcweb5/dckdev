<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function adminPageStart(string $title, string $active, string $csrfToken): void
{
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
    $nav = [
        'dashboard' => ['Tableau de bord', '/admin/'],
        'conversations' => ['Conversations', '/admin/conversations.php'],
        'leads' => ['Prospects', '/admin/leads.php'],
        'appointments' => ['Rendez-vous', '/admin/appointments.php'],
        'telegram' => ['Telegram', '/admin/telegram.php'],
    ];
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . escapeHtml($title) . ' — DCKDEV Admin</title>';
    echo '<style>
      :root{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;color:#151923;background:#f4f3ef;--ink:#151923;--muted:#6e7480;--line:#dcdcd7;--paper:#fbfaf7;--blue:#244fca;--green:#1f8a5b;--red:#b4372a;--amber:#a86a16}*{box-sizing:border-box}body{margin:0;background:#f4f3ef;color:var(--ink)}a{color:var(--blue);text-decoration:none}.visually-hidden{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
      .admin-top{min-height:68px;display:flex;align-items:center;gap:26px;padding:12px 4vw;border-bottom:1px solid var(--line);background:var(--paper);position:sticky;top:0;z-index:20}.admin-brand{font-size:11px;font-weight:800;letter-spacing:.14em;color:var(--blue);white-space:nowrap}.admin-brand span{color:var(--muted)}.admin-nav{display:flex;align-items:center;gap:4px;overflow-x:auto}.admin-nav a{padding:10px 13px;border-radius:999px;color:var(--muted);font-size:11px;font-weight:700;white-space:nowrap}.admin-nav a:hover{color:var(--ink)}.admin-nav a.is-on{background:#151923;color:#fff}.admin-user{display:flex;align-items:center;gap:14px;margin-left:auto;font-size:10px;white-space:nowrap}.admin-user form{margin:0}.logout{border:0;background:transparent;color:var(--blue);font:inherit;font-size:10px;font-weight:700;cursor:pointer;padding:0}
      .admin-layout{width:min(1440px,92vw);margin:34px auto 80px}.admin-head{display:flex;align-items:end;justify-content:space-between;gap:22px;margin-bottom:22px}.admin-eyebrow{color:var(--blue);font-size:9px;font-weight:800;letter-spacing:.16em;text-transform:uppercase;margin:0 0 8px}.admin-head h1{margin:0 0 6px;font-size:clamp(30px,4vw,46px);letter-spacing:-.07em;line-height:1}.admin-sub{color:var(--muted);font-size:12px;margin:0;line-height:1.6}.admin-actions{display:flex;flex-wrap:wrap;align-items:center;gap:9px}
      .button{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:38px;padding:0 15px;border:1px solid transparent;border-radius:999px;background:var(--blue);color:#fff;font:inherit;font-size:10px;font-weight:700;cursor:pointer;white-space:nowrap}.button:hover{filter:brightness(1.06)}.button-ghost{border-color:var(--line);background:var(--paper);color:var(--ink)}.button-danger{background:var(--red)}.button-small{min-height:31px;padding:0 11px;font-size:9px}
      .alert{margin:0 0 18px;padding:14px 16px;border:1px solid var(--line);border-left:3px solid var(--blue);background:var(--paper);font-size:11px;line-height:1.6}.alert-success{border-left-color:var(--green)}.alert-error{border-left-color:var(--red)}
      .stat-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:11px;margin:22px 0}.stat-card{padding:17px;border:1px solid var(--line);background:var(--paper);border-radius:6px}.stat-card small{display:block;color:var(--muted);font-size:9px;line-height:1.35}.stat-card b{display:block;margin-top:11px;font-size:29px;letter-spacing:-.06em;line-height:1}.stat-card span{display:block;margin-top:8px;color:var(--blue);font-size:9px;font-weight:600}
      .admin-grid{display:grid;grid-template-columns:1.25fr .75fr;gap:16px;align-items:start}.panel{border:1px solid var(--line);background:var(--paper);border-radius:5px}.panel-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid var(--line);font-size:10px;font-weight:700}.panel-body{padding:18px}.panel-head h2{font-size:14px;margin:0;letter-spacing:-.03em}.panel-head a{font-size:10px}
      .table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;text-align:left}th,td{padding:13px 16px;border-bottom:1px solid #e5e5e0;font-size:11px;vertical-align:top}th{color:#7a7f89;font-size:8px;letter-spacing:.1em;text-transform:uppercase;white-space:nowrap}tr:last-child td{border-bottom:0}td small{display:block;margin-top:4px;color:var(--muted);line-height:1.5}.empty{padding:22px 18px;color:var(--muted);font-size:11px;line-height:1.6;margin:0}
      .badge{display:inline-flex;align-items:center;padding:5px 8px;border:1px solid var(--line);border-radius:999px;color:var(--muted);font-size:8px;font-weight:700;letter-spacing:.03em;white-space:nowrap}.badge-new,.badge-requested{color:var(--blue);border-color:#c7d2f2}.badge-qualified,.badge-confirmed{color:var(--green);border-color:#b7dcc8}.badge-follow_up,.badge-rescheduled{color:var(--amber);border-color:#ead2a6}.badge-won,.badge-completed{color:var(--green);border-color:#b7dcc8}.badge-lost,.badge-cancelled,.badge-no_show{color:var(--red);border-color:#e7c0ba}
      .search{display:flex;flex-wrap:wrap;gap:8px;align-items:center}.search input,.search select,.field input,.field select,.field textarea{min-height:38px;padding:9px 11px;border:1px solid #d7d8d5;border-radius:3px;background:#fff;color:var(--ink);font:inherit;font-size:11px;outline:none}.search input:focus,.search select:focus,.field input:focus,.field select:focus,.field textarea:focus{border-color:var(--blue)}.search input{width:min(280px,55vw)}.field{display:grid;gap:6px;font-size:10px;font-weight:600;color:var(--muted)}.field textarea{min-height:90px;resize:vertical;line-height:1.5;font-weight:400}.field input,.field select,.field textarea{width:100%;color:var(--ink)}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.inline-actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:10px}.muted{color:var(--muted)}.mono{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:10px}.detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1px;background:var(--line);border:1px solid var(--line)}.detail-grid > div{padding:13px 15px;background:var(--paper)}.detail-grid small{display:block;color:var(--muted);font-size:8px;letter-spacing:.08em;text-transform:uppercase}.detail-grid b,.detail-grid span{display:block;margin-top:5px;font-size:11px;line-height:1.5;font-weight:600;overflow-wrap:anywhere}.detail-grid .detail-wide{grid-column:1/-1}.follow-list{display:grid;gap:8px;margin-top:12px}.follow-item{padding:11px 12px;border:1px solid var(--line);background:#fff;font-size:10px;line-height:1.5}.follow-item b{display:block}.follow-item small{display:block;margin-top:4px;color:var(--muted)}
      .messages{display:grid;gap:9px;margin-top:14px}.message{max-width:92%;padding:12px 14px;border:1px solid var(--line);background:#fff;border-radius:0 8px 8px 8px;font-size:11px;line-height:1.65}.message.assistant{background:#f1f4ff;border-color:#d3dcf5}.message b{display:block;margin-bottom:5px;color:var(--muted);font-size:8px;letter-spacing:.06em;text-transform:uppercase}.actions{display:flex;flex-wrap:wrap;align-items:center;gap:14px;margin-top:16px}.actions form{display:flex;flex-wrap:wrap;align-items:center;gap:10px}.actions label{display:flex;align-items:center;gap:6px;color:var(--muted);font-size:10px}.danger{border:0;background:var(--red);color:#fff;border-radius:999px;padding:10px 14px;font-size:10px;font-weight:700;cursor:pointer}.open{font-weight:700;font-size:10px}
      @media(max-width:1000px){.stat-grid{grid-template-columns:repeat(3,1fr)}.admin-grid{grid-template-columns:1fr}.admin-top{flex-wrap:wrap;gap:10px}.admin-user{margin-left:auto}}
      @media(max-width:650px){.admin-layout{width:min(94vw,1440px);margin-top:22px}.stat-grid{grid-template-columns:repeat(2,1fr)}.admin-head{display:block}.admin-actions{margin-top:14px}.form-grid,.detail-grid{grid-template-columns:1fr}.admin-user{width:100%;justify-content:space-between}.admin-top{padding:10px 14px}.panel-head{padding:13px 14px}.search input{width:100%}}
    </style></head><body>';
    echo '<header class="admin-top"><a class="admin-brand" href="/admin/">DCKDEV <span>/ ADMIN</span></a><nav class="admin-nav" aria-label="Administration">';
    foreach ($nav as $key => [$label, $href]) {
        echo '<a class="' . ($active === $key ? 'is-on' : '') . '" href="' . $href . '">' . escapeHtml($label) . '</a>';
    }
    echo '</nav><div class="admin-user"><a href="/" target="_blank" rel="noopener">Voir le site ↗</a><form method="post" action="/admin/logout.php"><input type="hidden" name="csrf_token" value="' . escapeHtml($csrfToken) . '"><button class="logout" type="submit">Déconnexion ↗</button></form></div></header><main class="admin-layout">';
    if (isset($_GET['notice']) && is_string($_GET['notice']) && $_GET['notice'] !== '') {
        echo '<div class="alert alert-success" role="status">' . escapeHtml($_GET['notice']) . '</div>';
    }
    if (isset($_GET['error']) && is_string($_GET['error']) && $_GET['error'] !== '') {
        echo '<div class="alert alert-error" role="alert">' . escapeHtml($_GET['error']) . '</div>';
    }
}

function adminPageEnd(): void
{
    echo '</main></body></html>';
}

function adminRedirectWithMessage(string $path, string $key, string $message): never
{
    $separator = str_contains($path, '?') ? '&' : '?';
    header('Location: ' . $path . $separator . rawurlencode($key) . '=' . rawurlencode($message), true, 303);
    exit;
}

function adminReturnPath(string $fallback): string
{
    $candidate = (string)($_POST['return'] ?? '');
    if ($candidate === '' || !str_starts_with($candidate, '/admin/') || str_contains($candidate, '..') || preg_match('#[^A-Za-z0-9_\-./?=&%]#', $candidate) === 1) {
        return $fallback;
    }
    return $candidate;
}
