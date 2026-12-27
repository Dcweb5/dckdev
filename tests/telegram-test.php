<?php
declare(strict_types=1);
require __DIR__ . '/../api/chat-store.php';
require __DIR__ . '/../api/crm.php';
require __DIR__ . '/../api/telegram-service.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = openDatabase(':memory:');
initializeSchema($pdo);
$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$config = [
    'telegram' => ['token' => 'test-token', 'chat' => '1456558495', 'webhook_secret' => 'secret'],
    'deepseek_api_key' => '',
];

check(dckdevTelegramIsAuthorizedChat($config, '1456558495'), 'configured chat is authorized');
check(!dckdevTelegramIsAuthorizedChat($config, '42'), 'unknown chat is rejected');
check(str_contains(dckdevTelegramHandleDirective($pdo, $config, '/rapport', '42'), 'réservé'), 'unknown chat cannot run commands');

$leadId = createLead($pdo, [
    'source' => 'form', 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'phone' => '69955666',
    'need' => 'Tunnel de vente', 'project_type' => 'Tunnel de vente', 'budget' => '100 euro', 'status' => 'new',
    'follow_up_state' => 'pending', 'next_follow_up_at' => formatUtcTimestamp($now->modify('-1 hour')),
], $now);
$tomorrow = (new DateTimeImmutable('now', new DateTimeZone('Africa/Douala')))->modify('+2 days')->format('Y-m-d');
createAppointment($pdo, [
    'lead_id' => $leadId, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com',
    'slot_date' => $tomorrow, 'slot_time' => '10:00', 'meet_type' => 'visio', 'status' => 'requested',
], $now);

$report = dckdevTelegramHandleDirective($pdo, $config, '/rapport', '1456558495');
check(str_contains($report, 'Rapport DCKDEV'), 'report command produces a report');
check(str_contains($report, 'Ada Lovelace'), 'report lists recent leads');
check(str_contains($report, 'Prochains rendez-vous'), 'report lists appointments');

$prospects = dckdevTelegramHandleDirective($pdo, $config, '/prospects', '1456558495');
check(str_contains($prospects, 'Ada Lovelace') && str_contains($prospects, '#1'), 'prospects command lists leads with ids');
$rdv = dckdevTelegramHandleDirective($pdo, $config, '/rdv', '1456558495');
check(str_contains($rdv, 'Ada Lovelace') && str_contains($rdv, '10:00'), 'rdv command lists appointments');
$relances = dckdevTelegramHandleDirective($pdo, $config, '/relances', '1456558495');
check(str_contains($relances, 'Relances dues'), 'relances command lists the queue');

$directiveReply = dckdevTelegramHandleDirective($pdo, $config, '/directive Mets en avant l’audit gratuit', '1456558495');
check(str_contains($directiveReply, 'Directive enregistrée'), 'directive command stores a directive');
check(in_array('Mets en avant l’audit gratuit', listAgentDirectives($pdo), true), 'directive is persisted');
check(str_contains(dckdevSystemPrompt([], listAgentDirectives($pdo)), 'Mets en avant l’audit gratuit'), 'public agent receives directives');
$listed = dckdevTelegramHandleDirective($pdo, $config, '/directives', '1456558495');
check(str_contains($listed, 'Mets en avant l’audit gratuit'), 'directives command lists directives');
dckdevTelegramHandleDirective($pdo, $config, 'À partir de maintenant propose toujours un audit gratuit', '1456558495');
check(count(listAgentDirectives($pdo)) === 2, 'natural language directives are stored');
$cleared = dckdevTelegramHandleDirective($pdo, $config, '/effacer_directives', '1456558495');
check(str_contains($cleared, 'effacées') && listAgentDirectives($pdo) === [], 'directives can be cleared');
check(str_contains(dckdevTelegramHelpText(), '/directive'), 'help documents directives');
echo "telegram tests passed\n";
