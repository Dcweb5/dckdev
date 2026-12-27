<?php
declare(strict_types=1);
require __DIR__ . '/../api/chat-store.php';
require __DIR__ . '/../api/crm.php';
require __DIR__ . '/../api/follow-up-service.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = openDatabase(':memory:');
initializeSchema($pdo);
$now = new DateTimeImmutable('2026-12-15T10:00:00Z');

$lead = dckdevSyncChatLead($pdo, '123e4567-e89b-12d3-a456-426614174000', "Bonjour, je m'appelle Ada, je cherche un community manager IA. Mon budget est de 500 000 FCFA et mon e-mail est ada@example.com.", $now);
check($lead !== null, 'chat message with a need creates a lead');
check($lead['name'] === 'Ada', 'the name is extracted from the conversation');
check($lead['email'] === 'ada@example.com', 'the email is extracted from the conversation');
check(str_contains($lead['need'], 'Community manager IA'), 'the need is classified');
check(str_contains($lead['budget'], 'FCFA'), 'the budget is extracted');
check($lead['follow_up_state'] === 'pending', 'a lead with an email is queued for follow-up');

$due = dckdevDueFollowUpLeads($pdo, $now->modify('+25 hours'));
check(count($due) === 1, 'leads without an appointment become due after 24 hours');
createAppointment($pdo, [
    'lead_id' => 1, 'name' => 'Ada', 'email' => 'ada@example.com', 'need' => $lead['need'],
    'slot_date' => '2026-12-20', 'slot_time' => '10:00', 'status' => 'requested',
], $now);
check(!leadHasOpenAppointment($pdo, 1) === false, 'an appointment suppresses automatic follow-up');
check(dckdevAppointmentSlotTaken($pdo, '2026-12-20', '10:00'), 'an appointment slot is detected as taken');
check(!dckdevAppointmentSlotTaken($pdo, '2026-12-20', '11:00'), 'a free slot stays available');
check(dckdevDueFollowUpLeads($pdo, $now->modify('+25 hours')) === [], 'an open appointment removes the lead from the due list');

$fallbackLead = ['id' => 1, 'name' => 'Ada', 'need' => 'Community manager IA', 'status' => 'new', 'follow_up_attempts' => 0, 'email' => 'ada@example.com'];
$config = ['deepseek_api_key' => 'test', 'deepseek_api_url' => 'https://api.deepseek.com/chat/completions', 'deepseek_model' => 'deepseek-chat', 'owner_email' => 'bonjour@dckdev.com', 'site_url' => 'https://dckdev.com'];
$transport = static fn(string $url, array $headers, array $payload): array => [
    'status' => 200,
    'body' => json_encode(['choices' => [['message' => ['content' => "Objet: Votre projet, on avance ?\n\nBonjour Ada, votre community manager IA peut démarrer sans site. Réservez un créneau ici : https://dckdev.com/onboarding.html\n\nL'équipe DCKDEV"]]]], JSON_THROW_ON_ERROR),
];
$email = dckdevGenerateFollowUpEmail($config, $fallbackLead, null, 'no_booking', $transport);
check($email['subject'] === 'Votre projet, on avance ?', 'the AI subject is parsed');
check(str_contains($email['body'], 'onboarding.html'), 'the AI email keeps the booking link');
check(dckdevFollowUpKindLabel('no_show') === 'Relance après absence', 'follow-up kinds are labelled');

$pdo->exec('DELETE FROM appointments');
check(count(dckdevDueFollowUpLeads($pdo, $now->modify('+25 hours'))) === 1, 'removing the appointment makes the lead due again');
echo "crm tests passed\n";
