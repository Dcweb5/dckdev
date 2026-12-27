<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/../api/crm.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
requireAdminAuth();

$config = dckdevLoadConfig();
$statusLabels = dckdevAppointmentStatusLabels();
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
        adminRedirectWithMessage('/admin/appointments.php', 'error', 'Le formulaire a expiré. Réessayez.');
    }
    $appointmentId = (int)($_POST['id'] ?? 0);
    $return = adminReturnPath('/admin/appointments.php?id=' . $appointmentId);
    if (($action = (string)($_POST['action'] ?? '')) === 'update' && $appointmentId > 0) {
        $existing = getAppointmentById($pdo, $appointmentId);
        if ($existing === null) {
            adminRedirectWithMessage('/admin/appointments.php', 'error', 'Rendez-vous introuvable.');
        }
        $status = (string)($_POST['status'] ?? 'requested');
        if (!array_key_exists($status, $statusLabels)) {
            adminRedirectWithMessage($return, 'error', 'Statut invalide.');
        }
        $slotDate = dckdevCleanText($_POST['slot_date'] ?? $existing['slot_date'], 10);
        $slotTime = dckdevCleanText($_POST['slot_time'] ?? $existing['slot_time'], 5);
        $slotDateTime = $slotDate !== '' ? DateTimeImmutable::createFromFormat('!Y-m-d', $slotDate, new DateTimeZone('Africa/Douala')) : false;
        if ($slotDate !== '' && ($slotDateTime === false || $slotDateTime->format('Y-m-d') !== $slotDate)) {
            adminRedirectWithMessage($return, 'error', 'Date de rendez-vous invalide.');
        }
        if ($slotTime !== '' && !in_array($slotTime, dckdevAppointmentSlots(), true)) {
            adminRedirectWithMessage($return, 'error', 'Horaire de rendez-vous invalide.');
        }
        if ($slotDate !== '' && $slotTime !== '' && !in_array($status, ['cancelled', 'no_show'], true) && dckdevAppointmentSlotTaken($pdo, $slotDate, $slotTime, $appointmentId)) {
            adminRedirectWithMessage($return, 'error', 'Ce créneau est déjà pris par un autre rendez-vous.');
        }
        $meetLink = dckdevCleanText($_POST['meet_link'] ?? '', 500);
        if ($meetLink !== '' && !filter_var($meetLink, FILTER_VALIDATE_URL)) {
            adminRedirectWithMessage($return, 'error', 'Lien de visio invalide.');
        }
        updateAppointment($pdo, $appointmentId, [
            'status' => $status,
            'slot_date' => $slotDate,
            'slot_time' => $slotTime,
            'meet_link' => $meetLink,
            'notes' => dckdevCleanText($_POST['notes'] ?? '', 3000),
        ]);
        if (in_array($status, ['cancelled'], true)) {
            $lead = getLeadById($pdo, (int)($existing['lead_id'] ?? 0));
            if ($lead !== null && !leadHasOpenAppointment($pdo, (int)$lead['id']) && (string)$lead['email'] !== '') {
                updateLead($pdo, (int)$lead['id'], [
                    'follow_up_state' => 'pending',
                    'next_follow_up_at' => formatUtcTimestamp(new DateTimeImmutable('now', new DateTimeZone('UTC'))->modify('+24 hours')),
                ]);
            }
        }
        adminRedirectWithMessage($return, 'notice', 'Rendez-vous mis à jour.');
    }
    adminRedirectWithMessage($return, 'error', 'Action inconnue.');
}

$csrfToken = createCsrfToken();
$filter = (string)($_GET['filter'] ?? 'all');
if (!in_array($filter, ['all', 'upcoming', 'past', 'no_show'], true)) {
    $filter = 'all';
}
$appointments = [];
$selectedId = (int)($_GET['id'] ?? 0);
$selected = null;
$lead = null;
if ($pdo !== null) {
    try {
        $appointments = listAppointments($pdo, $filter, 250);
        if ($selectedId > 0) {
            $selected = getAppointmentById($pdo, $selectedId);
            if ($selected !== null) {
                $lead = getLeadById($pdo, (int)($selected['lead_id'] ?? 0));
            }
        }
    } catch (Throwable $error) {
        $storageError = 'Lecture des rendez-vous impossible.';
    }
}
adminPageStart('Rendez-vous', 'appointments', $csrfToken);
?>
<div class="admin-head">
  <div><p class="admin-eyebrow">Visios & appels</p><h1>Rendez-vous</h1><p class="admin-sub">Demandes du formulaire, confirmation des créneaux, lien Meet et relances après absence.</p></div>
  <div class="admin-actions"><a class="button button-ghost" href="/admin/leads.php">Prospects</a><a class="button" href="/admin/index.php">Tableau de bord</a></div>
</div>
<?php if ($storageError !== null): ?><div class="alert alert-error" role="alert"><?= escapeHtml($storageError) ?></div><?php endif; ?>
<div class="search" role="group" aria-label="Filtrer les rendez-vous">
  <a class="button button-small <?= $filter === 'all' ? '' : 'button-ghost' ?>" href="/admin/appointments.php?filter=all">Tous</a>
  <a class="button button-small <?= $filter === 'upcoming' ? '' : 'button-ghost' ?>" href="/admin/appointments.php?filter=upcoming">À venir</a>
  <a class="button button-small <?= $filter === 'no_show' ? '' : 'button-ghost' ?>" href="/admin/appointments.php?filter=no_show">Absents</a>
  <a class="button button-small <?= $filter === 'past' ? '' : 'button-ghost' ?>" href="/admin/appointments.php?filter=past">Passés</a>
</div>
<section class="panel" style="margin-top:18px" aria-label="Liste des rendez-vous">
  <div class="panel-head"><h2><?= count($appointments) ?> rendez-vous</h2><span class="muted">filtre : <?= escapeHtml($filter) ?></span></div>
  <?php if ($appointments === []): ?><p class="empty">Aucun rendez-vous dans cette vue.</p><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Prospect</th><th>Besoin</th><th>Créneau</th><th>Statut</th><th>Lien</th><th></th></tr></thead><tbody>
      <?php foreach ($appointments as $appointment): ?><tr><td><b><?= escapeHtml((string)($appointment['name'] ?: 'Sans nom')) ?></b><small><?= escapeHtml((string)$appointment['email']) ?><?= $appointment['phone'] ? ' · ' . escapeHtml((string)$appointment['phone']) : '' ?></small></td><td><?= escapeHtml(dckdevUtf8Preview((string)($appointment['need'] ?: '—'), 70)) ?></td><td><?= escapeHtml((string)$appointment['slot_date']) ?><small><?= escapeHtml((string)$appointment['slot_time']) ?> · <?= escapeHtml((string)$appointment['meet_type']) ?> · <?= escapeHtml((string)$appointment['timezone']) ?></small></td><td><span class="badge badge-<?= escapeHtml((string)$appointment['status']) ?>"><?= escapeHtml($statusLabels[(string)$appointment['status']] ?? (string)$appointment['status']) ?></span></td><td><?= $appointment['meet_link'] ? '<a href="' . escapeHtml((string)$appointment['meet_link']) . '" target="_blank" rel="noopener">Ouvrir ↗</a>' : '<span class="muted">—</span>' ?></td><td><a class="open" href="/admin/appointments.php?id=<?= (int)$appointment['id'] ?>&amp;filter=<?= escapeHtml($filter) ?>">Gérer →</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</section>

<?php if ($selected !== null): ?>
  <section class="panel" style="margin-top:18px" aria-label="Gestion du rendez-vous">
    <div class="panel-head"><h2><?= escapeHtml((string)($selected['name'] ?: 'Rendez-vous')) ?> <span class="badge badge-<?= escapeHtml((string)$selected['status']) ?>"><?= escapeHtml($statusLabels[(string)$selected['status']] ?? (string)$selected['status']) ?></span></h2><a href="/admin/appointments.php?filter=<?= escapeHtml($filter) ?>">Fermer ×</a></div>
    <div class="panel-body">
      <div class="detail-grid">
        <div><small>E-mail</small><span><?= escapeHtml((string)($selected['email'] ?: '—')) ?></span></div>
        <div><small>Téléphone</small><span><?= escapeHtml((string)($selected['phone'] ?: '—')) ?></span></div>
        <div><small>Entreprise</small><span><?= escapeHtml((string)($selected['company'] ?: '—')) ?></span></div>
        <div><small>Type</small><span><?= escapeHtml((string)$selected['meet_type']) ?> · <?= escapeHtml((string)$selected['timezone']) ?></span></div>
        <div class="detail-wide"><small>Besoin</small><span><?= nl2br(escapeHtml((string)($selected['need'] ?: '—'))) ?></span></div>
      </div>
      <form method="post" action="/admin/appointments.php" style="margin-top:18px">
        <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="return" value="<?= escapeHtml('/admin/appointments.php?id=' . (int)$selected['id'] . '&filter=' . $filter) ?>">
        <div class="form-grid">
          <label class="field">Date<input type="date" name="slot_date" value="<?= escapeHtml((string)$selected['slot_date']) ?>"></label>
          <label class="field">Heure<select name="slot_time"><?php foreach (dckdevAppointmentSlots() as $slot): ?><option value="<?= escapeHtml($slot) ?>" <?= $selected['slot_time'] === $slot ? 'selected' : '' ?>><?= escapeHtml($slot) ?></option><?php endforeach; ?></select></label>
          <label class="field">Statut<select name="status"><?php foreach ($statusLabels as $key => $label): ?><option value="<?= escapeHtml($key) ?>" <?= $selected['status'] === $key ? 'selected' : '' ?>><?= escapeHtml($label) ?></option><?php endforeach; ?></select></label>
          <label class="field">Lien Google Meet / visio<input type="url" name="meet_link" value="<?= escapeHtml((string)$selected['meet_link']) ?>" placeholder="https://meet.google.com/…"></label>
          <label class="field" style="grid-column:1/-1">Notes internes<textarea name="notes" rows="2"><?= escapeHtml((string)$selected['notes']) ?></textarea></label>
        </div>
        <div class="inline-actions"><button class="button button-small" type="submit">Enregistrer</button></div>
      </form>
      <div class="inline-actions">
        <?php if ((string)$selected['email'] !== ''): ?>
          <form method="post" action="/admin/relance.php"><input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>"><input type="hidden" name="target" value="appointment"><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="kind" value="<?= $selected['status'] === 'no_show' ? 'no_show' : 'appointment_followup' ?>"><input type="hidden" name="return" value="<?= escapeHtml('/admin/appointments.php?id=' . (int)$selected['id'] . '&filter=' . $filter) ?>"><button class="button button-ghost" type="submit">Relancer avec l’IA (<?= $selected['status'] === 'no_show' ? 'absence' : 'rendez-vous' ?>) ↗</button></form>
        <?php endif; ?>
        <?php if ((string)$selected['email'] !== '' && (string)$selected['meet_link'] !== ''): ?>
          <form method="post" action="/admin/relance.php"><input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>"><input type="hidden" name="target" value="appointment"><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="kind" value="appointment_confirm"><input type="hidden" name="return" value="<?= escapeHtml('/admin/appointments.php?id=' . (int)$selected['id'] . '&filter=' . $filter) ?>"><button class="button" type="submit">Envoyer la confirmation Meet ↗</button></form>
        <?php endif; ?>
        <?php if ($lead !== null): ?><a class="button button-ghost" href="/admin/leads.php?id=<?= (int)$lead['id'] ?>">Voir le prospect</a><?php endif; ?>
      </div>
    </div>
  </section>
<?php endif; ?>
<?php adminPageEnd(); ?>
