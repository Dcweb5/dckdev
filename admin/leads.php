<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/../api/crm.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
requireAdminAuth();

$config = dckdevLoadConfig();
$leadStatuses = dckdevLeadStatusLabels();
$followUpStates = dckdevFollowUpStateLabels();
$pdo = null;
$storageError = null;
try {
    $pdo = dckdevConfiguredDatabase($config);
} catch (Throwable $error) {
    http_response_code(503);
    $storageError = 'La base SQLite n’est pas disponible.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo !== null) {
    if (!validateCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        adminRedirectWithMessage('/admin/leads.php', 'error', 'Le formulaire a expiré. Réessayez.');
    }
    $leadId = (int)($_POST['id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    $return = adminReturnPath('/admin/leads.php?id=' . $leadId);
    if ($action === 'update' && $leadId > 0) {
        $status = (string)($_POST['status'] ?? 'new');
        if (!array_key_exists($status, $leadStatuses)) {
            adminRedirectWithMessage($return, 'error', 'Statut invalide.');
        }
        updateLead($pdo, $leadId, [
            'status' => $status,
            'notes' => dckdevCleanText($_POST['notes'] ?? '', 5000),
        ]);
        adminRedirectWithMessage($return, 'notice', 'Prospect mis à jour.');
    }
    adminRedirectWithMessage($return, 'error', 'Action inconnue.');
}

$csrfToken = createCsrfToken();
$search = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$source = (string)($_GET['source'] ?? '');
$leads = [];
$selectedId = (int)($_GET['id'] ?? 0);
$selectedLead = null;
$followUps = [];
$leadAppointments = [];
if ($pdo !== null) {
    try {
        $leads = listLeads($pdo, $search, array_key_exists($status, $leadStatuses) ? $status : '', in_array($source, ['chat', 'form'], true) ? $source : '', 200);
        if ($selectedId > 0) {
            $selectedLead = getLeadById($pdo, $selectedId);
            if ($selectedLead !== null) {
                $followUps = listFollowUpsForLead($pdo, $selectedId);
                $leadAppointments = listAppointmentsForLead($pdo, $selectedId);
            }
        }
    } catch (Throwable $error) {
        $storageError = 'Lecture des prospects impossible.';
    }
}
adminPageStart('Prospects', 'leads', $csrfToken);
?>
<div class="admin-head">
  <div><p class="admin-eyebrow">Pipeline commercial</p><h1>Prospects</h1><p class="admin-sub">Les contacts issus du chat et du formulaire de devis, avec leur besoin, leur budget et leur suivi.</p></div>
  <div class="admin-actions">
    <form method="post" action="/admin/relance.php" style="display:inline"><input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>"><input type="hidden" name="target" value="auto"><input type="hidden" name="return" value="/admin/leads.php"><button class="button button-ghost" type="submit">Relances dues (IA) ↗</button></form>
    <a class="button button-ghost" href="/admin/conversations.php">Conversations</a>
    <a class="button" href="/admin/appointments.php">Rendez-vous</a>
  </div>
</div>
<?php if ($storageError !== null): ?><div class="alert alert-error" role="alert"><?= escapeHtml($storageError) ?></div><?php endif; ?>
<form class="search" method="get" action="/admin/leads.php">
  <label class="visually-hidden" for="q">Rechercher un prospect</label>
  <input id="q" name="q" value="<?= escapeHtml($search) ?>" placeholder="Nom, e-mail, besoin, entreprise…">
  <label class="visually-hidden" for="status">Statut</label>
  <select id="status" name="status"><option value="">Tous les statuts</option><?php foreach ($leadStatuses as $key => $label): ?><option value="<?= escapeHtml($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= escapeHtml($label) ?></option><?php endforeach; ?></select>
  <label class="visually-hidden" for="source">Source</label>
  <select id="source" name="source"><option value="">Toutes les sources</option><option value="chat" <?= $source === 'chat' ? 'selected' : '' ?>>Chat</option><option value="form" <?= $source === 'form' ? 'selected' : '' ?>>Formulaire</option></select>
  <button class="button button-small" type="submit">Filtrer</button>
</form>

<section class="panel" style="margin-top:18px" aria-label="Liste des prospects">
  <div class="panel-head"><h2><?= count($leads) ?> prospect(s)</h2><span class="muted">les plus récents en premier</span></div>
  <?php if ($leads === []): ?><p class="empty">Aucun prospect pour le moment.</p><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Prospect</th><th>Source</th><th>Besoin</th><th>Budget</th><th>Relance</th><th>Statut</th><th></th></tr></thead><tbody>
      <?php foreach ($leads as $lead): ?><tr><td><b><?= escapeHtml((string)($lead['name'] ?: 'Sans nom')) ?></b><small><?= escapeHtml((string)($lead['email'] ?: $lead['phone'] ?: 'Sans contact')) ?><?= $lead['company'] ? ' · ' . escapeHtml((string)$lead['company']) : '' ?></small></td><td><?= escapeHtml((string)$lead['source']) ?></td><td><?= escapeHtml((string)($lead['project_type'] ?: $lead['need'] ?: '—')) ?> <?= $lead['need'] && $lead['project_type'] ? '<small>' . escapeHtml(dckdevUtf8Preview((string)$lead['need'], 60)) . '</small>' : '' ?></td><td><?= escapeHtml((string)($lead['budget'] ?: '—')) ?></td><td><span class="badge"><?= escapeHtml($followUpStates[(string)$lead['follow_up_state']] ?? (string)$lead['follow_up_state']) ?></span><?php if ($lead['next_follow_up_at']): ?><small>prochaine : <?= escapeHtml((string)$lead['next_follow_up_at']) ?></small><?php endif; ?></td><td><span class="badge badge-<?= escapeHtml((string)$lead['status']) ?>"><?= escapeHtml($leadStatuses[(string)$lead['status']] ?? (string)$lead['status']) ?></span></td><td><a class="open" href="/admin/leads.php?id=<?= (int)$lead['id'] ?><?= $search !== '' ? '&q=' . rawurlencode($search) : '' ?>">Ouvrir →</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</section>

<?php if ($selectedLead !== null): ?>
  <section class="panel" style="margin-top:18px" aria-label="Détail du prospect">
    <div class="panel-head"><h2><?= escapeHtml((string)($selectedLead['name'] ?: 'Prospect')) ?> <span class="badge badge-<?= escapeHtml((string)$selectedLead['status']) ?>"><?= escapeHtml($leadStatuses[(string)$selectedLead['status']] ?? (string)$selectedLead['status']) ?></span></h2><a href="/admin/leads.php">Fermer ×</a></div>
    <div class="panel-body">
      <div class="detail-grid">
        <div><small>E-mail</small><span><?= escapeHtml((string)($selectedLead['email'] ?: '—')) ?></span></div>
        <div><small>Téléphone / WhatsApp</small><span><?= escapeHtml((string)($selectedLead['phone'] ?: '—')) ?></span></div>
        <div><small>Entreprise</small><span><?= escapeHtml((string)($selectedLead['company'] ?: '—')) ?></span></div>
        <div><small>Source</small><span><?= escapeHtml((string)$selectedLead['source']) ?><?= $selectedLead['conversation_id'] ? ' · <a href="/admin/conversations.php?id=' . rawurlencode((string)$selectedLead['conversation_id']) . '">voir la conversation</a>' : '' ?></span></div>
        <div><small>Type de projet</small><span><?= escapeHtml((string)($selectedLead['project_type'] ?: '—')) ?></span></div>
        <div><small>Budget indicatif</small><span><?= escapeHtml((string)($selectedLead['budget'] ?: '—')) ?></span></div>
        <div><small>Délai</small><span><?= escapeHtml((string)($selectedLead['timeline'] ?: '—')) ?></span></div>
        <div><small>Site existant</small><span><?= escapeHtml((string)($selectedLead['has_website'] ?: '—')) ?></span></div>
        <div class="detail-wide"><small>Besoin</small><span><?= nl2br(escapeHtml((string)($selectedLead['need'] ?: $selectedLead['message'] ?: '—'))) ?></span></div>
        <div><small>Relance</small><span><?= escapeHtml($followUpStates[(string)$selectedLead['follow_up_state']] ?? (string)$selectedLead['follow_up_state']) ?> · <?= (int)$selectedLead['follow_up_attempts'] ?> envoi(s)</span></div>
        <div><small>Créé le</small><span><?= escapeHtml((string)$selectedLead['created_at']) ?></span></div>
      </div>
      <form method="post" action="/admin/leads.php" style="margin-top:18px">
        <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$selectedLead['id'] ?>"><input type="hidden" name="return" value="<?= escapeHtml('/admin/leads.php?id=' . (int)$selectedLead['id']) ?>">
        <div class="form-grid">
          <label class="field">Statut<select name="status"><?php foreach ($leadStatuses as $key => $label): ?><option value="<?= escapeHtml($key) ?>" <?= $selectedLead['status'] === $key ? 'selected' : '' ?>><?= escapeHtml($label) ?></option><?php endforeach; ?></select></label>
          <label class="field">Notes internes<textarea name="notes" rows="2" maxlength="5000"><?= escapeHtml((string)$selectedLead['notes']) ?></textarea></label>
        </div>
        <div class="inline-actions"><button class="button button-small" type="submit">Enregistrer</button></div>
      </form>
      <?php if ($selectedLead['email'] !== ''): ?>
        <form method="post" action="/admin/relance.php" style="margin-top:10px">
          <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>"><input type="hidden" name="target" value="lead"><input type="hidden" name="id" value="<?= (int)$selectedLead['id'] ?>"><input type="hidden" name="return" value="<?= escapeHtml('/admin/leads.php?id=' . (int)$selectedLead['id']) ?>"><button class="button button-ghost" type="submit">Relancer avec l’IA (e-mail personnalisé) ↗</button>
        </form>
      <?php endif; ?>
      <?php if ($leadAppointments !== []): ?>
        <h3 style="margin:22px 0 0;font-size:12px">Rendez-vous liés</h3>
        <div class="table-wrap"><table><thead><tr><th>Créneau</th><th>Type</th><th>Statut</th></tr></thead><tbody><?php foreach ($leadAppointments as $appointment): ?><tr><td><?= escapeHtml((string)$appointment['slot_date']) ?> <?= escapeHtml((string)$appointment['slot_time']) ?></td><td><?= escapeHtml((string)$appointment['meet_type']) ?></td><td><span class="badge badge-<?= escapeHtml((string)$appointment['status']) ?>"><?= escapeHtml(dckdevAppointmentStatusLabels()[(string)$appointment['status']] ?? (string)$appointment['status']) ?></span></td></tr><?php endforeach; ?></tbody></table></div>
      <?php endif; ?>
      <?php if ($followUps !== []): ?>
        <h3 style="margin:22px 0 0;font-size:12px">Historique des relances</h3>
        <div class="follow-list"><?php foreach ($followUps as $followUp): ?><div class="follow-item"><b><?= escapeHtml((string)$followUp['subject']) ?></b><small><?= escapeHtml(dckdevFollowUpKindLabel((string)$followUp['kind'])) ?> · <?= escapeHtml((string)$followUp['status']) ?> · <?= escapeHtml((string)($followUp['sent_at'] ?: $followUp['created_at'])) ?><?= $followUp['error'] ? ' · ' . escapeHtml((string)$followUp['error']) : '' ?></small></div><?php endforeach; ?></div>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>
<?php adminPageEnd(); ?>
