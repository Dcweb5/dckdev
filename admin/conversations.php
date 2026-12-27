<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
requireAdminAuth();

$config = dckdevLoadConfig();
$query = '';
$selectedId = '';
$conversations = [];
$messages = [];
$storageError = null;
try {
    $pdo = dckdevConfiguredDatabase($config);
    $query = trim(substr((string)($_GET['q'] ?? ''), 0, 100));
    $conversations = listConversations($pdo, $query);
    $selectedId = (string)($_GET['id'] ?? '');
    $messages = $selectedId !== '' && preg_match('/\A[0-9a-f-]{36}\z/i', $selectedId) === 1
        ? getConversationMessages($pdo, $selectedId)
        : [];
} catch (Throwable $error) {
    http_response_code(503);
    $storageError = 'La base SQLite n’est pas disponible. Vérifiez la configuration privée et les droits du dossier de données.';
}
$csrfToken = createCsrfToken();
adminPageStart('Conversations', 'conversations', $csrfToken);
?>
<div class="admin-head">
  <div><p class="admin-eyebrow">Historique du chatbot</p><h1>Conversations</h1><p class="admin-sub">Les échanges sont purgés après 90 jours et reliés aux prospects détectés.</p></div>
  <form class="search" method="get" action="/admin/conversations.php"><label class="visually-hidden" for="q">Rechercher</label><input id="q" name="q" value="<?= escapeHtml($query) ?>" placeholder="Rechercher un message ou un identifiant"><button class="button button-small" type="submit">Rechercher</button></form>
</div>
<?php if ($storageError !== null): ?><div class="alert alert-error" role="alert"><?= escapeHtml($storageError) ?></div><?php else: ?>
  <section class="panel" aria-label="Liste des conversations">
    <div class="panel-head"><span><?= count($conversations) ?> conversation(s)</span><span class="muted">plus récentes en premier</span></div>
    <?php if ($conversations === []): ?><p class="empty">Aucune conversation trouvée.</p><?php else: ?>
      <div class="table-wrap"><table><thead><tr><th>Conversation</th><th>Dernier message</th><th>Messages</th><th>Dernière activité</th><th></th></tr></thead><tbody>
      <?php foreach ($conversations as $conversation): ?><tr><td><code class="mono"><?= escapeHtml(substr((string)$conversation['id'], 0, 8)) ?>…</code><small>Début : <?= escapeHtml((string)$conversation['created_at']) ?></small></td><td><?= escapeHtml(dckdevUtf8Preview((string)($conversation['last_message'] ?? ''), 110)) ?></td><td><?= (int)$conversation['message_count'] ?></td><td><?= escapeHtml((string)$conversation['updated_at']) ?></td><td><a class="open" href="/admin/conversations.php?id=<?= rawurlencode((string)$conversation['id']) ?><?= $query !== '' ? '&amp;q=' . rawurlencode($query) : '' ?>">Ouvrir →</a></td></tr><?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </section>
  <?php if ($selectedId !== ''): ?>
    <section class="panel" style="margin-top:18px" aria-label="Détail de la conversation">
      <div class="panel-head"><h2>Conversation <span class="mono"><?= escapeHtml($selectedId) ?></span></h2><span class="muted"><?= count($messages) ?> message(s)</span></div>
      <div class="panel-body">
        <?php if ($messages === []): ?><p class="empty">Conversation introuvable ou déjà purgée.</p><?php else: ?>
          <div class="messages"><?php foreach ($messages as $message): ?><article class="message <?= $message['role'] === 'assistant' ? 'assistant' : '' ?>"><b><?= $message['role'] === 'assistant' ? 'DCKDEV / Chris' : 'Visiteur' ?> · <?= escapeHtml((string)$message['created_at']) ?></b><?= nl2br(escapeHtml((string)$message['content'])) ?></article><?php endforeach; ?></div>
          <div class="actions">
            <a class="button button-small" href="/admin/export.php?id=<?= rawurlencode($selectedId) ?>">Exporter en CSV</a>
            <form method="post" action="/admin/delete.php"><input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>"><input type="hidden" name="conversation_id" value="<?= escapeHtml($selectedId) ?>"><label><input type="checkbox" name="confirm_delete" value="1" required> Je confirme la suppression définitive</label><button class="danger" type="submit">Supprimer</button></form>
          </div>
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>
<?php endif; ?>
<?php adminPageEnd(); ?>
