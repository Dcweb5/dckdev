<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/../api/crm.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
requireAdminAuth();

$config = dckdevLoadConfig();
$stats = [
    'conversations' => 0, 'leads' => 0, 'new_leads_week' => 0, 'appointments_upcoming' => 0,
    'appointments_no_show' => 0, 'followups_sent' => 0, 'followups_pending' => 0,
];
$leads = [];
$appointments = [];
$followUps = [];
$storageError = null;
try {
    $pdo = dckdevConfiguredDatabase($config);
    $stats = crmDashboardStats($pdo);
    $leads = listLeads($pdo, '', '', '', 6);
    $appointments = listAppointments($pdo, 'upcoming', 6);
    $followUps = listFollowUps($pdo, 6);
} catch (Throwable $error) {
    http_response_code(503);
    $storageError = 'La base SQLite n’est pas disponible. Vérifiez la configuration privée et les droits du dossier de données.';
}
$csrfToken = createCsrfToken();
$leadStatuses = dckdevLeadStatusLabels();
$appointmentStatuses = dckdevAppointmentStatusLabels();
adminPageStart('Tableau de bord', 'dashboard', $csrfToken);
?>
<div class="admin-head">
  <div><p class="admin-eyebrow">Pilotage commercial</p><h1>Tableau de bord</h1><p class="admin-sub">Prospects, rendez-vous et relances IA au même endroit. <?= $stats['conversations'] ?> conversation(s) enregistrée(s).</p></div>
  <div class="admin-actions">
    <a class="button button-ghost" href="/admin/conversations.php">Conversations</a>
    <a class="button button-ghost" href="/admin/leads.php">Prospects</a>
    <a class="button" href="/admin/appointments.php">Rendez-vous</a>
  </div>
</div>
<?php if ($storageError !== null): ?><div class="alert alert-error" role="alert"><?= escapeHtml($storageError) ?></div><?php else: ?>
  <section class="stat-grid" aria-label="Indicateurs">
    <div class="stat-card"><small>Prospects</small><b><?= (int)$stats['leads'] ?></b><span>total enregistré</span></div>
    <div class="stat-card"><small>Nouveaux (7 jours)</small><b><?= (int)$stats['new_leads_week'] ?></b><span>à qualifier</span></div>
    <div class="stat-card"><small>Rendez-vous à venir</small><b><?= (int)$stats['appointments_upcoming'] ?></b><span>demandés ou confirmés</span></div>
    <div class="stat-card"><small>Absences</small><b><?= (int)$stats['appointments_no_show'] ?></b><span>à relancer</span></div>
    <div class="stat-card"><small>Relances envoyées</small><b><?= (int)$stats['followups_sent'] ?></b><span>par l’agent IA</span></div>
    <div class="stat-card"><small>Relances en attente</small><b><?= (int)$stats['followups_pending'] ?></b><span>prospects sans rendez-vous</span></div>
  </section>

  <div class="admin-grid">
    <section class="panel">
      <div class="panel-head"><h2>Derniers prospects</h2><a href="/admin/leads.php">Tout voir →</a></div>
      <?php if ($leads === []): ?><p class="empty">Aucun prospect pour le moment. Les demandes du chat et du formulaire apparaîtront ici.</p><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Prospect</th><th>Besoin</th><th>Statut</th><th></th></tr></thead><tbody>
          <?php foreach ($leads as $lead): ?><tr><td><b><?= escapeHtml((string)($lead['name'] ?: 'Sans nom')) ?></b><small><?= escapeHtml((string)($lead['email'] ?: $lead['phone'])) ?> · <?= escapeHtml((string)$lead['source']) ?></small></td><td><?= escapeHtml((string)($lead['project_type'] ?: $lead['need'] ?: '—')) ?></td><td><span class="badge badge-<?= escapeHtml((string)$lead['status']) ?>"><?= escapeHtml($leadStatuses[(string)$lead['status']] ?? (string)$lead['status']) ?></span></td><td><a class="open" href="/admin/leads.php?id=<?= (int)$lead['id'] ?>">Ouvrir →</a></td></tr><?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>
    </section>

    <section class="panel">
      <div class="panel-head"><h2>Prochains rendez-vous</h2><a href="/admin/appointments.php">Gérer →</a></div>
      <?php if ($appointments === []): ?><p class="empty">Aucun rendez-vous à venir.</p><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Candidat</th><th>Créneau</th><th>Statut</th></tr></thead><tbody>
          <?php foreach ($appointments as $appointment): ?><tr><td><b><?= escapeHtml((string)($appointment['name'] ?: 'Sans nom')) ?></b><small><?= escapeHtml((string)$appointment['email']) ?></small></td><td><?= escapeHtml((string)$appointment['slot_date']) ?><small><?= escapeHtml((string)$appointment['slot_time']) ?> · <?= escapeHtml((string)$appointment['meet_type']) ?></small></td><td><span class="badge badge-<?= escapeHtml((string)$appointment['status']) ?>"><?= escapeHtml($appointmentStatuses[(string)$appointment['status']] ?? (string)$appointment['status']) ?></span></td></tr><?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>
    </section>
  </div>

  <section class="panel" style="margin-top:16px">
    <div class="panel-head"><h2>Dernières relances IA</h2><span class="muted">suivi des e-mails envoyés</span></div>
    <?php if ($followUps === []): ?><p class="empty">Aucune relance envoyée pour le moment.</p><?php else: ?>
      <div class="table-wrap"><table><thead><tr><th>Prospect</th><th>Type</th><th>Objet</th><th>Statut</th><th>Date</th></tr></thead><tbody>
        <?php foreach ($followUps as $followUp): ?><tr><td><b><?= escapeHtml((string)($followUp['lead_name'] ?: '—')) ?></b><small><?= escapeHtml((string)$followUp['to_email']) ?></small></td><td><?= escapeHtml(dckdevFollowUpKindLabel((string)$followUp['kind'])) ?></td><td><?= escapeHtml((string)$followUp['subject']) ?></td><td><span class="badge badge-<?= $followUp['status'] === 'sent' ? 'won' : ($followUp['status'] === 'failed' ? 'lost' : 'new') ?>"><?= escapeHtml((string)$followUp['status']) ?></span></td><td><?= escapeHtml((string)($followUp['sent_at'] ?: $followUp['created_at'])) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </section>
<?php endif; ?>
<?php adminPageEnd(); ?>
