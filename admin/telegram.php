<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/../api/crm.php';
require_once __DIR__ . '/../api/telegram-service.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
requireAdminAuth();

$config = dckdevLoadConfig();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!validateCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        adminRedirectWithMessage('/admin/telegram.php', 'error', 'Le formulaire a expiré. Réessayez.');
    }
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'add_directive') {
        $directive = dckdevCleanText($_POST['directive'] ?? '', 1000);
        if ($directive === '') {
            adminRedirectWithMessage('/admin/telegram.php', 'error', 'La directive est vide.');
        }
        try {
            $pdo = dckdevConfiguredDatabase($config);
            addAgentDirective($pdo, $directive);
            adminRedirectWithMessage('/admin/telegram.php', 'notice', 'Directive ajoutée. Chris l’applique dans le chat et les relances.');
        } catch (Throwable $error) {
            adminRedirectWithMessage('/admin/telegram.php', 'error', 'Impossible d’enregistrer la directive.');
        }
    }
    if ($action === 'clear_directives') {
        try {
            $pdo = dckdevConfiguredDatabase($config);
            $count = clearAgentDirectives($pdo);
            adminRedirectWithMessage('/admin/telegram.php', 'notice', 'Directives effacées (' . $count . ').');
        } catch (Throwable $error) {
            adminRedirectWithMessage('/admin/telegram.php', 'error', 'Impossible d’effacer les directives.');
        }
    }
    if ($action === 'send_report') {
        if (!dckdevTelegramIsConfigured($config)) {
            adminRedirectWithMessage('/admin/telegram.php', 'error', 'Token ou chat Telegram manquant.');
        }
        try {
            $pdo = dckdevConfiguredDatabase($config);
            $result = dckdevTelegramSendReport($config, $pdo);
            adminRedirectWithMessage('/admin/telegram.php', $result['ok'] ? 'notice' : 'error', $result['ok'] ? 'Rapport envoyé sur Telegram.' : (string)($result['error'] ?? 'Envoi impossible.'));
        } catch (Throwable $error) {
            adminRedirectWithMessage('/admin/telegram.php', 'error', 'Rapport impossible à envoyer.');
        }
    }
    adminRedirectWithMessage('/admin/telegram.php', 'error', 'Action inconnue.');
}

$pdo = null;
$storageError = null;
$directives = [];
try {
    $pdo = dckdevConfiguredDatabase($config);
    $directives = listAgentDirectives($pdo);
} catch (Throwable $error) {
    $storageError = 'Base de données indisponible.';
}

$configured = dckdevTelegramIsConfigured($config);
$me = null;
$webhookInfo = null;
$telegramError = null;
if ($configured) {
    $meResult = dckdevTelegramApi($config, 'getMe', [], [], 10);
    if ($meResult['ok']) {
        $me = $meResult['result'];
    } else {
        $telegramError = (string)($meResult['error'] ?? 'Connexion Telegram impossible.');
    }
    $webhookResult = dckdevTelegramApi($config, 'getWebhookInfo', [], [], 10);
    if ($webhookResult['ok']) {
        $webhookInfo = $webhookResult['result'];
    }
}

$csrfToken = createCsrfToken();
adminPageStart('Telegram', 'telegram', $csrfToken);
?>
<div class="admin-head">
  <div><p class="admin-eyebrow">Agent Chris</p><h1>Telegram</h1><p class="admin-sub">Rapports, relances et directives permanentes depuis ton bot Telegram.</p></div>
  <div class="admin-actions">
    <?php if ($me !== null): ?><a class="button button-ghost" href="<?= escapeHtml('https://t.me/' . (string)($me['username'] ?? 'dckdev_bot')) ?>" target="_blank" rel="noopener">Ouvrir @<?= escapeHtml((string)($me['username'] ?? 'dckdev_bot')) ?> ↗</a><?php endif; ?>
    <?php if ($configured): ?><form method="post" action="/admin/telegram.php" style="display:inline"><input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>"><input type="hidden" name="action" value="send_report"><button class="button" type="submit">Envoyer le rapport sur Telegram</button></form><?php endif; ?>
  </div>
</div>

<?php if ($storageError !== null): ?><div class="alert alert-error" role="alert"><?= escapeHtml($storageError) ?></div><?php endif; ?>

<div class="admin-grid">
  <section class="panel">
    <div class="panel-head"><h2>Connexion du bot</h2><span class="badge <?= $configured ? 'badge-won' : 'badge-lost' ?>"><?= $configured ? 'configuré' : 'non configuré' ?></span></div>
    <div class="panel-body">
      <?php if (!$configured): ?>
        <p class="empty">Token ou chat administrateur manquant dans <code>private/config.php</code>.</p>
      <?php else: ?>
        <div class="detail-grid">
          <div><small>Bot</small><span><?= $me !== null ? '@' . escapeHtml((string)($me['username'] ?? '')) . ' — ' . escapeHtml((string)($me['first_name'] ?? '')) : '—' ?></span></div>
          <div><small>Commandes</small><span>/rapport · /prospects · /rdv · /relance · /directive</span></div>
          <div><small>Webhook</small><span><?= $webhookInfo !== null && (string)($webhookInfo['url'] ?? '') !== '' ? escapeHtml((string)$webhookInfo['url']) : 'Aucun webhook — mode polling local' ?></span></div>
          <div><small>Messages en attente</small><span><?= $webhookInfo !== null ? (int)($webhookInfo['pending_update_count'] ?? 0) : '—' ?></span></div>
        </div>
        <?php if ($telegramError !== null): ?><p class="empty">Erreur de connexion : <?= escapeHtml($telegramError) ?></p><?php endif; ?>
        <?php if ($webhookInfo !== null && (string)($webhookInfo['last_error_message'] ?? '') !== ''): ?><p class="empty">Dernière erreur webhook : <?= escapeHtml((string)$webhookInfo['last_error_message']) ?></p><?php endif; ?>
        <p class="empty">Photo, nom et commandes : <code>php api/telegram-setup.php</code>. Webhook de production : <code>php api/telegram-setup.php --webhook</code>, à lancer après le déploiement. En local, le bot écoute avec <code>php api/telegram-poll.php</code>.</p>
      <?php endif; ?>
    </div>
  </section>

  <section class="panel">
    <div class="panel-head"><h2>Commandes Telegram</h2><span class="muted">depuis ton chat admin</span></div>
    <div class="panel-body">
      <p class="empty" style="padding:0">Envoie ces commandes directement au bot :</p>
      <div class="follow-list">
        <div class="follow-item"><b>/rapport</b><small>Reçoit le rapport commercial du jour</small></div>
        <div class="follow-item"><b>/prospects [recherche]</b><small>Liste les prospects et leur statut</small></div>
        <div class="follow-item"><b>/rdv</b><small>Prochains rendez-vous</small></div>
        <div class="follow-item"><b>/relance</b><small>Envoie les relances IA dues, ou /relance &lt;nom&gt;</small></div>
        <div class="follow-item"><b>/directive &lt;texte&gt;</b><small>Ajoute une directive permanente à Chris</small></div>
      </div>
    </div>
  </section>
</div>

<section class="panel" style="margin-top:18px">
  <div class="panel-head"><h2>Directives actives</h2><span class="muted"><?= count($directives) ?> directive(s)</span></div>
  <div class="panel-body">
    <?php if ($directives === []): ?><p class="empty" style="padding:0">Aucune directive active. Chris suit son comportement par défaut.</p><?php else: ?>
      <div class="follow-list"><?php foreach ($directives as $index => $directive): ?><div class="follow-item"><b><?= $index + 1 ?>. <?= escapeHtml($directive) ?></b></div><?php endforeach; ?></div>
    <?php endif; ?>
    <form method="post" action="/admin/telegram.php" style="margin-top:16px">
      <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>"><input type="hidden" name="action" value="add_directive">
      <label class="field">Nouvelle directive<textarea name="directive" rows="2" maxlength="1000" placeholder="Ex. : Mets en avant l’audit gratuit dans chaque échange."></textarea></label>
      <div class="inline-actions"><button class="button button-small" type="submit">Ajouter la directive</button></div>
    </form>
    <?php if ($directives !== []): ?>
      <form method="post" action="/admin/telegram.php" style="margin-top:8px"><input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>"><input type="hidden" name="action" value="clear_directives"><button class="button button-small button-ghost" type="submit">Effacer toutes les directives</button></form>
    <?php endif; ?>
  </div>
</section>
<?php adminPageEnd(); ?>
