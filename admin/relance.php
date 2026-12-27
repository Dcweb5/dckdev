<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/../api/crm.php';
require_once __DIR__ . '/../api/follow-up-service.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
requireAdminAuth();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !validateCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('Requête non autorisée.');
}

$config = dckdevLoadConfig();
if ($config === []) {
    adminRedirectWithMessage('/admin/', 'error', 'Configuration privée manquante.');
}
$pdo = null;
try {
    $pdo = dckdevConfiguredDatabase($config);
} catch (Throwable $error) {
    adminRedirectWithMessage('/admin/', 'error', 'Base de données indisponible.');
}

$target = (string)($_POST['target'] ?? '');
$return = adminReturnPath('/admin/');
$name = dckdevCleanText($_POST['name'] ?? '', 120);
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$phone = dckdevCleanText($_POST['phone'] ?? '', 40);
$company = dckdevCleanText($_POST['company'] ?? '', 120);
$need = dckdevCleanText($_POST['need'] ?? '', 2000);

if ($target === 'auto') {
    try {
        $summary = dckdevProcessDueFollowUps($pdo, $config, null, null, 10);
        if ($summary['processed'] === 0) {
            adminRedirectWithMessage($return, 'notice', 'Aucune relance à envoyer pour le moment.');
        }
        $message = $summary['sent'] . ' relance(s) envoyée(s)' . ($summary['failed'] > 0 ? ', ' . $summary['failed'] . ' échec(s).' : '.');
        adminRedirectWithMessage($return, $summary['failed'] > 0 ? 'error' : 'notice', $message);
    } catch (Throwable $error) {
        adminRedirectWithMessage($return, 'error', 'Relances impossibles : ' . $error->getMessage());
    }
}

$kind = (string)($_POST['kind'] ?? '');
if ($target === 'appointment') {
    $appointment = getAppointmentById($pdo, (int)($_POST['id'] ?? 0));
    if ($appointment === null) {
        adminRedirectWithMessage($return, 'error', 'Rendez-vous introuvable.');
    }
    $lead = getLeadById($pdo, (int)($appointment['lead_id'] ?? 0));
    if ($lead === null && trim((string)$appointment['email']) !== '') {
        $lead = getLeadByEmail($pdo, (string)$appointment['email']);
        if ($lead === null) {
            $leadId = createLead($pdo, [
                'source' => 'appointment',
                'name' => (string)$appointment['name'],
                'email' => (string)$appointment['email'],
                'phone' => (string)$appointment['phone'],
                'company' => (string)$appointment['company'],
                'need' => (string)$appointment['need'],
                'status' => 'qualified',
                'follow_up_state' => 'appointment',
                'appointment_requested' => 1,
            ]);
            $lead = getLeadById($pdo, $leadId);
            updateAppointment($pdo, (int)$appointment['id'], ['lead_id' => $leadId]);
        } else {
            updateAppointment($pdo, (int)$appointment['id'], ['lead_id' => (int)$lead['id']]);
        }
    }
    if ($lead === null) {
        adminRedirectWithMessage($return, 'error', 'Prospect introuvable pour ce rendez-vous.');
    }
    $kind = in_array($kind, ['appointment_confirm', 'no_show', 'appointment_followup'], true) ? $kind : ((string)$appointment['status'] === 'no_show' ? 'no_show' : 'appointment_followup');
    if ($kind === 'appointment_confirm') {
        $result = dckdevSendAppointmentConfirmation($pdo, $config, $appointment, $lead);
    } else {
        $result = dckdevSendFollowUpEmail($pdo, $config, $lead, $appointment, $kind);
    }
    adminRedirectWithMessage($return, $result['ok'] ? 'notice' : 'error', $result['ok'] ? 'E-mail envoyé au prospect.' : (string)($result['error'] ?? 'Envoi impossible.'));
}

if ($target === 'lead') {
    $lead = getLeadById($pdo, (int)($_POST['id'] ?? 0));
    if ($lead === null) {
        adminRedirectWithMessage($return, 'error', 'Prospect introuvable.');
    }
    $result = dckdevSendFollowUpEmail($pdo, $config, $lead, null, 'no_booking');
    adminRedirectWithMessage($return, $result['ok'] ? 'notice' : 'error', $result['ok'] ? 'Relance IA envoyée.' : (string)($result['error'] ?? 'Envoi impossible.'));
}

adminRedirectWithMessage($return, 'error', 'Action inconnue.');
