<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/rate-limit.php';
require_once __DIR__ . '/crm.php';

header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

function leadResponse(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    leadResponse(405, ['error' => 'Méthode non autorisée.']);
}
$contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
if (!str_contains($contentType, 'application/json')) {
    leadResponse(415, ['error' => 'Le format attendu est JSON.']);
}
$contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > 20000) {
    leadResponse(413, ['error' => 'La demande est trop volumineuse.']);
}
$rawBody = file_get_contents('php://input');
if (!is_string($rawBody) || $rawBody === '' || strlen($rawBody) > 20000) {
    leadResponse(400, ['error' => 'Requête vide ou invalide.']);
}
try {
    $input = json_decode($rawBody, true, 32, JSON_THROW_ON_ERROR);
} catch (JsonException $error) {
    leadResponse(400, ['error' => 'Le JSON envoyé est invalide.']);
}
if (!is_array($input)) {
    leadResponse(400, ['error' => 'Requête invalide.']);
}

$honeypot = trim((string)($input['website_url'] ?? ''));
if ($honeypot !== '') {
    leadResponse(200, ['success' => true, 'message' => 'Votre demande a bien été reçue.']);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('DCKDEV_LEAD');
    $isHttps = isset($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/api',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
$rate = dckdevConsumeRateLimit($_SESSION['dckdev_lead_attempts'] ?? [], time(), 6, 60);
$_SESSION['dckdev_lead_attempts'] = $rate['timestamps'];
if (!$rate['allowed']) {
    header('Retry-After: ' . $rate['retry_after']);
    leadResponse(429, ['error' => 'Plusieurs demandes ont été envoyées rapidement. Réessayez dans un instant.']);
}

$name = dckdevCleanText($input['name'] ?? '', 100);
$email = strtolower(trim((string)($input['email'] ?? '')));
$phone = dckdevCleanText($input['phone'] ?? '', 40);
$company = dckdevCleanText($input['company'] ?? '', 120);
$projectType = dckdevCleanText($input['project_type'] ?? '', 120);
$need = dckdevCleanText($input['need'] ?? '', 3000);
$hasWebsite = dckdevCleanText($input['has_website'] ?? '', 20);
$budget = dckdevCleanText($input['budget'] ?? '', 80);
$timeline = dckdevCleanText($input['timeline'] ?? '', 80);
$appointmentRequested = ($input['appointment_requested'] ?? false) === true;
$slotDate = dckdevCleanText($input['slot_date'] ?? '', 10);
$slotTime = dckdevCleanText($input['slot_time'] ?? '', 5);
$meetType = dckdevCleanText($input['meet_type'] ?? 'visio', 20);
$consent = ($input['consent'] ?? false) === true;

if (dckdevTextLength($name) < 2) {
    leadResponse(422, ['error' => 'Merci d’indiquer votre nom.']);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    leadResponse(422, ['error' => 'Merci d’indiquer une adresse e-mail valide.']);
}
if ($projectType === '') {
    leadResponse(422, ['error' => 'Choisissez le type de projet qui vous intéresse.']);
}
if ($budget === '') {
    leadResponse(422, ['error' => 'Indiquez votre budget indicatif.']);
}
if (!in_array($hasWebsite, ['', 'oui', 'non', 'inconnu'], true)) {
    $hasWebsite = 'inconnu';
}
if (!in_array($meetType, ['visio', 'appel', 'presentiel'], true)) {
    $meetType = 'visio';
}
if (!$consent) {
    leadResponse(422, ['error' => 'Merci d’accepter la politique de confidentialité pour envoyer votre demande.']);
}

$timezone = new DateTimeZone('Africa/Douala');
if ($appointmentRequested) {
    if (!in_array($slotTime, dckdevAppointmentSlots(), true)) {
        leadResponse(422, ['error' => 'Choisissez un horaire de rendez-vous valide.']);
    }
    $slotDateTime = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $slotDate . ' ' . $slotTime, $timezone);
    $today = new DateTimeImmutable('today', $timezone);
    if ($slotDateTime === false || $slotDateTime < $today || $slotDateTime > $today->modify('+90 days')) {
        leadResponse(422, ['error' => 'Choisissez une date de rendez-vous entre aujourd’hui et les 90 prochains jours.']);
    }
    if ($slotDateTime <= (new DateTimeImmutable('now', $timezone))->modify('+2 hours')) {
        leadResponse(422, ['error' => 'Ce créneau est trop proche. Choisissez un horaire à partir de maintenant + 2 h.']);
    }
}

$config = dckdevLoadConfig();
if ($config === []) {
    leadResponse(503, ['error' => 'Le service de demande est momentanément indisponible.']);
}

try {
    $pdo = dckdevConfiguredDatabase($config);
    if ($appointmentRequested && dckdevAppointmentSlotTaken($pdo, $slotDate, $slotTime)) {
        leadResponse(409, ['error' => 'Ce créneau vient d’être réservé. Merci d’en choisir un autre.']);
    }
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $pdo->beginTransaction();
    $existingLead = getLeadByEmail($pdo, $email);
    $hasOpenAppointment = $existingLead !== null && leadHasOpenAppointment($pdo, (int)$existingLead['id']);
    $followUpState = $appointmentRequested || $hasOpenAppointment ? 'appointment' : 'pending';
    $nextFollowUpAt = $appointmentRequested || $hasOpenAppointment ? null : formatUtcTimestamp($now->modify('+24 hours'));
    $leadFields = [
        'source' => 'form',
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'company' => $company,
        'need' => $need,
        'project_type' => $projectType,
        'budget' => $budget,
        'timeline' => $timeline,
        'has_website' => $hasWebsite,
        'message' => $need,
        'status' => $appointmentRequested ? 'qualified' : 'new',
        'appointment_requested' => $appointmentRequested ? 1 : 0,
        'follow_up_state' => $followUpState,
        'next_follow_up_at' => $nextFollowUpAt,
        'consent_at' => formatUtcTimestamp($now),
    ];
    if ($existingLead !== null) {
        $leadId = (int)$existingLead['id'];
        updateLead($pdo, $leadId, $leadFields, $now);
    } else {
        $leadId = createLead($pdo, $leadFields, $now);
    }
    $appointmentId = null;
    if ($appointmentRequested) {
        $appointmentId = createAppointment($pdo, [
            'lead_id' => $leadId,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'company' => $company,
            'need' => trim(($projectType !== '' ? $projectType . ' — ' : '') . $need),
            'slot_date' => $slotDate,
            'slot_time' => $slotTime,
            'timezone' => 'Africa/Douala',
            'meet_type' => $meetType,
            'status' => 'requested',
        ], $now);
    }
    $pdo->commit();
    leadResponse(201, [
        'success' => true,
        'message' => $appointmentRequested ? 'Votre demande de rendez-vous a bien été enregistrée. Nous vous confirmons le créneau par e-mail.' : 'Votre demande de devis a bien été enregistrée. Nous revenons vers vous rapidement.',
        'lead_id' => $leadId,
        'appointment_id' => $appointmentId,
        'appointment_requested' => $appointmentRequested,
    ]);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('DCKDEV lead submission failed: ' . $error->getMessage());
    leadResponse(503, ['error' => 'La demande n’a pas pu être enregistrée. Réessayez dans un instant.']);
}
