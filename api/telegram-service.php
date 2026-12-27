<?php
declare(strict_types=1);

require_once __DIR__ . '/crm.php';
require_once __DIR__ . '/chat-service.php';
require_once __DIR__ . '/follow-up-service.php';

function dckdevTelegramToken(array $config): string
{
    return trim((string)($config['telegram']['token'] ?? ''));
}

function dckdevTelegramChatId(array $config): string
{
    return trim((string)($config['telegram']['chat'] ?? ''));
}

function dckdevTelegramIsConfigured(array $config): bool
{
    return dckdevTelegramToken($config) !== '' && dckdevTelegramChatId($config) !== '';
}

function dckdevTelegramAuthorizedChats(array $config): array
{
    $raw = (string)($config['telegram']['chat'] ?? '');
    return array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $raw) ?: []), static fn(string $value): bool => $value !== ''));
}

function dckdevTelegramIsAuthorizedChat(array $config, string $chatId): bool
{
    return in_array(trim($chatId), dckdevTelegramAuthorizedChats($config), true);
}

function dckdevTelegramApi(array $config, string $method, array $params = [], array $files = [], int $timeout = 30): array
{
    $token = dckdevTelegramToken($config);
    if ($token === '') {
        return ['ok' => false, 'error' => 'Token Telegram manquant dans la configuration privée.'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'L’extension PHP cURL est requise pour Telegram.'];
    }
    $url = 'https://api.telegram.org/bot' . $token . '/' . $method;
    $curl = curl_init($url);
    if ($curl === false) {
        return ['ok' => false, 'error' => 'Initialisation Telegram impossible.'];
    }
    $fields = [];
    foreach ($params as $key => $value) {
        if ($value === null) {
            continue;
        }
        if (is_array($value) || is_object($value)) {
            $fields[$key] = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } elseif (is_bool($value)) {
            $fields[$key] = $value ? 'true' : 'false';
        } else {
            $fields[$key] = (string)$value;
        }
    }
    foreach ($files as $field => $path) {
        if (!is_file($path)) {
            curl_close($curl);
            return ['ok' => false, 'error' => 'Fichier Telegram introuvable : ' . basename((string)$path)];
        }
        $fields[$field] = new CURLFile($path);
    }
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => max(5, $timeout),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT => 'DCKDEV-Telegram/1.0',
    ]);
    $caFile = trim((string)($config['curl_cainfo'] ?? ''));
    if ($caFile !== '' && is_file($caFile)) {
        curl_setopt($curl, CURLOPT_CAINFO, $caFile);
    }
    if ($fields === []) {
        curl_setopt($curl, CURLOPT_HTTPGET, true);
    } else {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $files === [] ? http_build_query($fields) : $fields);
    }
    $body = curl_exec($curl);
    $curlError = curl_error($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    if ($body === false) {
        return ['ok' => false, 'error' => 'Connexion à Telegram impossible.', 'status' => $status];
    }
    $decoded = json_decode((string)$body, true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'error' => 'Réponse Telegram invalide.', 'status' => $status];
    }
    if (!($decoded['ok'] ?? false)) {
        $description = trim((string)($decoded['description'] ?? 'Erreur Telegram.'));
        return ['ok' => false, 'error' => $description, 'status' => $status];
    }
    return ['ok' => true, 'result' => $decoded['result'] ?? null, 'status' => $status];
}

function dckdevTelegramSendMessage(array $config, string $text, ?string $chatId = null, array $options = []): array
{
    $chatId = trim((string)($chatId ?? dckdevTelegramChatId($config)));
    if ($chatId === '') {
        return ['ok' => false, 'error' => 'Chat Telegram administrateur manquant.'];
    }
    if ($text === '') {
        return ['ok' => false, 'error' => 'Message Telegram vide.'];
    }
    if (function_exists('mb_substr')) {
        $text = mb_substr($text, 0, 4096, 'UTF-8');
    } elseif (strlen($text) > 4096) {
        $text = substr($text, 0, 4096);
    }
    $params = [
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true,
    ];
    if ($options !== []) {
        foreach ($options as $key => $value) {
            $params[$key] = $value;
        }
    }
    return dckdevTelegramApi($config, 'sendMessage', $params);
}

function dckdevTelegramEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dckdevTelegramBuildReport(PDO $pdo): string
{
    $now = new DateTimeImmutable('now', new DateTimeZone('Africa/Douala'));
    $stats = crmDashboardStats($pdo);
    $leads = listLeads($pdo, '', '', '', 5);
    $appointments = listAppointments($pdo, 'upcoming', 5);
    $leadStatuses = dckdevLeadStatusLabels();
    $appointmentStatuses = dckdevAppointmentStatusLabels();
    $lines = [
        '<b>Rapport DCKDEV — ' . $now->format('d/m/Y') . '</b>',
        '',
        '<b>Conversations :</b> ' . (int)$stats['conversations'],
        '<b>Prospects :</b> ' . (int)$stats['leads'] . ' (dont ' . (int)$stats['new_leads_week'] . ' nouveaux sur 7 jours)',
        '<b>Rendez-vous à venir :</b> ' . (int)$stats['appointments_upcoming'],
        '<b>Absences :</b> ' . (int)$stats['appointments_no_show'],
        '<b>Relances envoyées :</b> ' . (int)$stats['followups_sent'],
        '<b>Relances en attente :</b> ' . (int)$stats['followups_pending'],
        '',
        '<b>Derniers prospects</b>',
    ];
    if ($leads === []) {
        $lines[] = 'Aucun prospect.';
    } else {
        foreach ($leads as $lead) {
            $name = (string)($lead['name'] ?: 'Sans nom');
            $need = (string)($lead['need'] ?: $lead['project_type'] ?: 'Besoin non précisé');
            $status = $leadStatuses[(string)$lead['status']] ?? (string)$lead['status'];
            $budget = (string)($lead['budget'] ?? '');
            $lines[] = '• #' . (int)$lead['id'] . ' ' . dckdevTelegramEscape($name) . ' — ' . dckdevTelegramEscape($need)
                . ($budget !== '' ? ' — ' . dckdevTelegramEscape($budget) : '') . ' — ' . dckdevTelegramEscape($status);
        }
    }
    $lines[] = '';
    $lines[] = '<b>Prochains rendez-vous</b>';
    if ($appointments === []) {
        $lines[] = 'Aucun rendez-vous à venir.';
    } else {
        foreach ($appointments as $appointment) {
            $status = $appointmentStatuses[(string)$appointment['status']] ?? (string)$appointment['status'];
            $lines[] = '• ' . dckdevTelegramEscape((string)$appointment['slot_date']) . ' ' . dckdevTelegramEscape((string)$appointment['slot_time'])
                . ' — ' . dckdevTelegramEscape((string)($appointment['name'] ?: 'Sans nom')) . ' — ' . dckdevTelegramEscape($status);
        }
    }
    return implode("\n", $lines);
}

function dckdevTelegramSendReport(array $config, PDO $pdo, ?string $chatId = null): array
{
    try {
        $report = dckdevTelegramBuildReport($pdo);
    } catch (Throwable $error) {
        return ['ok' => false, 'error' => 'Impossible de construire le rapport.'];
    }
    return dckdevTelegramSendMessage($config, $report, $chatId);
}

function dckdevTelegramHelpText(): string
{
    return "<b>Chris — agent IA DCKDEV</b>\n\n"
        . "Commandes disponibles :\n"
        . "/rapport — rapport commercial du jour\n"
        . "/prospects [recherche] — derniers prospects\n"
        . "/rdv — prochains rendez-vous\n"
        . "/relances — relances et absents à traiter\n"
        . "/relance — envoyer les relances IA dues\n"
        . "/relance &lt;nom, e-mail ou #id&gt; — relancer un prospect précis\n"
        . "/relance absents — relancer les rendez-vous manqués\n"
        . "/directive &lt;texte&gt; — ajouter une directive permanente à Chris\n"
        . "/directives — voir les directives actives\n"
        . "/effacer_directives — effacer toutes les directives\n\n"
        . "Tu peux aussi écrire naturellement : « fais-moi le point », « relance les prospects sans rendez-vous », « à partir de maintenant mets en avant l’audit gratuit ».";
}

function dckdevTelegramLeadsList(array $leads): string
{
    if ($leads === []) {
        return 'Aucun prospect trouvé.';
    }
    $statuses = dckdevLeadStatusLabels();
    $followStates = dckdevFollowUpStateLabels();
    $lines = [];
    foreach ($leads as $lead) {
        $name = dckdevTelegramEscape((string)($lead['name'] ?: 'Sans nom'));
        $contact = dckdevTelegramEscape((string)($lead['email'] ?: $lead['phone'] ?: 'sans contact'));
        $need = dckdevTelegramEscape((string)($lead['need'] ?: $lead['project_type'] ?: '—'));
        $status = dckdevTelegramEscape($statuses[(string)$lead['status']] ?? (string)$lead['status']);
        $follow = dckdevTelegramEscape($followStates[(string)$lead['follow_up_state']] ?? (string)$lead['follow_up_state']);
        $lines[] = '• #' . (int)$lead['id'] . ' <b>' . $name . '</b> — ' . $contact . ' — ' . $need . ' — ' . $status . ' — ' . $follow;
    }
    return implode("\n", $lines);
}

function dckdevTelegramAppointmentsList(array $appointments): string
{
    if ($appointments === []) {
        return 'Aucun rendez-vous trouvé.';
    }
    $statuses = dckdevAppointmentStatusLabels();
    $lines = [];
    foreach ($appointments as $appointment) {
        $status = dckdevTelegramEscape($statuses[(string)$appointment['status']] ?? (string)$appointment['status']);
        $lines[] = '• ' . dckdevTelegramEscape((string)$appointment['slot_date']) . ' ' . dckdevTelegramEscape((string)$appointment['slot_time'])
            . ' — <b>' . dckdevTelegramEscape((string)($appointment['name'] ?: 'Sans nom')) . '</b> — '
            . dckdevTelegramEscape((string)$appointment['email']) . ' — ' . $status;
    }
    return implode("\n", $lines);
}

function dckdevTelegramGenerateDirective(PDO $pdo, string $text): string
{
    try {
        addAgentDirective($pdo, $text);
        return 'Directive enregistrée. Chris l’appliquera dans le chat public et dans les relances IA.';
    } catch (Throwable $error) {
        return 'Directive non enregistrée : ' . $error->getMessage();
    }
}

function dckdevTelegramAdminContext(PDO $pdo): string
{
    $stats = crmDashboardStats($pdo);
    $directives = listAgentDirectives($pdo, 20);
    $lines = [
        'Statistiques CRM : ' . json_encode($stats, JSON_UNESCAPED_UNICODE),
    ];
    $leads = listLeads($pdo, '', '', '', 5);
    if ($leads !== []) {
        $lines[] = 'Derniers prospects : ' . json_encode(array_map(static fn(array $lead): array => [
            'id' => (int)$lead['id'], 'name' => (string)$lead['name'], 'email' => (string)$lead['email'],
            'phone' => (string)$lead['phone'], 'need' => (string)$lead['need'], 'budget' => (string)$lead['budget'],
            'status' => (string)$lead['status'],
        ], $leads), JSON_UNESCAPED_UNICODE);
    }
    $appointments = listAppointments($pdo, 'upcoming', 5);
    if ($appointments !== []) {
        $lines[] = 'Prochains rendez-vous : ' . json_encode(array_map(static fn(array $appointment): array => [
            'date' => (string)$appointment['slot_date'], 'time' => (string)$appointment['slot_time'],
            'name' => (string)$appointment['name'], 'status' => (string)$appointment['status'],
        ], $appointments), JSON_UNESCAPED_UNICODE);
    }
    if ($directives !== []) {
        $lines[] = 'Directives actives : ' . implode(' | ', $directives);
    }
    return implode("\n", $lines);
}

function dckdevTelegramAdminAnswer(PDO $pdo, array $config, string $text): string
{
    $instructions = "Tu es Chris, l'agent IA de DCKDEV. L'administrateur te parle via le bot Telegram. Réponds en français, de façon concise et concrète, sans Markdown. Tu peux t'appuyer sur le contexte CRM suivant, sans inventer de données absentes :\n"
        . dckdevTelegramAdminContext($pdo)
        . "\nTu ne peux pas modifier le CRM toi-même depuis cette réponse : indique la commande adaptée (/rapport, /prospects, /rdv, /relances, /relance <nom>, /directive <texte>) si l'administrateur demande une action.";
    try {
        $reply = requestDeepSeek([
            ['role' => 'system', 'content' => $instructions],
            ['role' => 'user', 'content' => $text],
        ], $config, null, 450, 0.4);
        return trim($reply) !== '' ? dckdevTelegramEscape(trim($reply)) : 'Je n’ai pas de réponse à te donner pour le moment.';
    } catch (Throwable $error) {
        return "Je ne peux pas interroger l’IA maintenant. Commandes utiles : /rapport, /prospects, /rdv, /relances, /relance, /directive.";
    }
}

function dckdevTelegramHandleDirective(PDO $pdo, array $config, string $text, string $chatId): string
{
    if (!dckdevTelegramIsAuthorizedChat($config, $chatId)) {
        return '⛔ Ce bot est réservé à l’administration DCKDEV.';
    }
    $text = trim($text);
    if ($text === '') {
        return dckdevTelegramHelpText();
    }
    $command = '';
    $args = '';
    if (str_starts_with($text, '/')) {
        $parts = preg_split('/\s+/u', $text, 2) ?: [];
        $command = strtolower(ltrim((string)($parts[0] ?? ''), '/'));
        $args = trim((string)($parts[1] ?? ''));
    }
    if (in_array($command, ['start', 'aide', 'help'], true)) {
        return ($command === 'start' ? "Le bot Chris est connecté. Voici ce que tu peux me demander :\n\n" : '') . dckdevTelegramHelpText();
    }
    if (in_array($command, ['rapport', 'report', 'bilan'], true)) {
        return dckdevTelegramBuildReport($pdo);
    }
    if ($command === 'directive') {
        if ($args === '') {
            return 'Utilise /directive [texte]. Exemple : /directive Mets en avant l’audit gratuit dans chaque échange.';
        }
        if (in_array(strtolower($args), ['effacer', 'clear', 'reset', 'supprimer'], true)) {
            $count = clearAgentDirectives($pdo);
            return 'Directives effacées (' . $count . '). Chris revient à son comportement par défaut.';
        }
        return dckdevTelegramGenerateDirective($pdo, $args);
    }
    if ($command === 'directives') {
        $directives = listAgentDirectives($pdo);
        if ($directives === []) {
            return 'Aucune directive active. Utilise /directive <texte> pour en ajouter une.';
        }
        $lines = ['<b>Directives actives</b>'];
        foreach ($directives as $index => $directive) {
            $lines[] = ($index + 1) . '. ' . dckdevTelegramEscape($directive);
        }
        return implode("\n", $lines);
    }
    if (in_array($command, ['effacer_directives', 'reset_directives'], true)) {
        $count = clearAgentDirectives($pdo);
        return 'Directives effacées (' . $count . ').';
    }
    if (in_array($command, ['prospects', 'leads', 'contacts'], true)) {
        $leads = listLeads($pdo, $args, '', '', 10);
        return '<b>Prospects</b>' . ($args !== '' ? ' — recherche : ' . dckdevTelegramEscape($args) : '') . "\n" . dckdevTelegramLeadsList($leads);
    }
    if (in_array($command, ['rdv', 'rendezvous', 'rendez-vous', 'agenda'], true)) {
        return '<b>Prochains rendez-vous</b>' . "\n" . dckdevTelegramAppointmentsList(listAppointments($pdo, 'upcoming', 10));
    }
    if (in_array($command, ['relances', 'suivi'], true)) {
        $due = dckdevDueFollowUpLeads($pdo, new DateTimeImmutable('now', new DateTimeZone('UTC')), 20);
        $absents = listAppointments($pdo, 'no_show', 10);
        $lines = ['<b>Relances dues</b> (' . count($due) . ')', dckdevTelegramLeadsList($due), '', '<b>Absents</b> (' . count($absents) . ')', dckdevTelegramAppointmentsList($absents)];
        return implode("\n", $lines);
    }
    if ($command === 'relance') {
        return dckdevTelegramRunRelance($pdo, $config, $args);
    }

    $lower = strtolower($text);
    if (preg_match('/^(?:à partir de maintenant|a partir de maintenant|désormais|desormais|dorénavant|dorenavant|directive|consigne|nouvelle consigne)\b[:\s-]*(.+)$/isu', $text, $matches) === 1) {
        return dckdevTelegramGenerateDirective($pdo, trim($matches[1]));
    }
    if (preg_match('/^(?:tu dois|tu devras|vous devez|ne (?:dis|parle|mentionne|propose|demande|relance) plus|change (?:ton|le|la)|mets en avant|mets l[\'’]accent|ajoute dans|propose toujours)\b/iu', $text) === 1) {
        return dckdevTelegramGenerateDirective($pdo, $text);
    }
    if (preg_match('/\b(rapport|bilan|point commercial|le point|statut|resume|résumé)\b/iu', $lower) === 1) {
        return dckdevTelegramBuildReport($pdo);
    }
    if (preg_match('/\brelances?\b/iu', $lower) === 1) {
        $target = trim((string)preg_replace('/^.*?\brelances?\b/iu', '', $text));
        $target = trim($target, " \t\n\r\0\x0B:,-");
        return dckdevTelegramRunRelance($pdo, $config, $target);
    }
    if (preg_match('/\b(prospects?|leads?|contacts?)\b/iu', $lower) === 1) {
        $query = trim((string)preg_replace('/^.*?\b(prospects?|leads?|contacts?)\b/iu', '', $text));
        return '<b>Prospects</b>' . "\n" . dckdevTelegramLeadsList(listLeads($pdo, $query, '', '', 10));
    }
    if (preg_match('/\b(rendez-vous|rdv|agenda)\b/iu', $lower) === 1) {
        return '<b>Prochains rendez-vous</b>' . "\n" . dckdevTelegramAppointmentsList(listAppointments($pdo, 'upcoming', 10));
    }
    return dckdevTelegramAdminAnswer($pdo, $config, $text);
}

function dckdevTelegramRunRelance(PDO $pdo, array $config, string $target = ''): string
{
    $target = trim($target);
    $lowerTarget = strtolower($target);
    if ($target === '' || preg_match('/\b(sans (?:rendez-vous|rdv)|tous|toutes|des|les|dues?|en attente|automatiques?)\b/iu', $lowerTarget) === 1) {
        if (preg_match('/\b(absent|absents|no[- ]?show|pas venu)\b/iu', $lowerTarget) === 1) {
            return dckdevTelegramRelanceAbsents($pdo, $config);
        }
        $summary = dckdevProcessDueFollowUps($pdo, $config, null, null, 10);
        if ((int)$summary['processed'] === 0) {
            return 'Aucune relance due pour le moment.';
        }
        return 'Relances traitées : ' . (int)$summary['processed'] . ' — envoyées : ' . (int)$summary['sent'] . ' — échecs : ' . (int)$summary['failed'] . '.'
            . ($summary['errors'] !== [] ? "\n" . dckdevTelegramEscape(implode(' | ', array_slice($summary['errors'], 0, 3))) : '');
    }
    if (preg_match('/\b(absent|absents|no[- ]?show|pas venu)\b/iu', $lowerTarget) === 1) {
        return dckdevTelegramRelanceAbsents($pdo, $config);
    }
    $lead = null;
    if (preg_match('/^#?(\d+)$/', $target, $matches) === 1) {
        $lead = getLeadById($pdo, (int)$matches[1]);
    } else {
        $leads = listLeads($pdo, $target, '', '', 5);
        if (count($leads) === 0) {
            return 'Aucun prospect trouvé pour « ' . dckdevTelegramEscape($target) . ' ».';
        }
        if (count($leads) > 1) {
            return "Plusieurs prospects correspondent :\n" . dckdevTelegramLeadsList($leads) . "\nPrécise avec /relance #id.";
        }
        $lead = $leads[0];
    }
    if ($lead === null) {
        return 'Prospect introuvable.';
    }
    $appointment = null;
    $kind = 'no_booking';
    foreach (listAppointmentsForLead($pdo, (int)$lead['id']) as $candidate) {
        if ((string)$candidate['status'] === 'no_show') {
            $appointment = $candidate;
            $kind = 'no_show';
            break;
        }
    }
    $result = dckdevSendFollowUpEmail($pdo, $config, $lead, $appointment, $kind);
    if (!$result['ok']) {
        return 'Relance impossible : ' . dckdevTelegramEscape((string)($result['error'] ?? 'erreur inconnue')) . '.';
    }
    return 'Relance IA envoyée à ' . dckdevTelegramEscape((string)($lead['email'] ?: 'ce prospect')) . '.';
}

function dckdevTelegramRelanceAbsents(PDO $pdo, array $config): string
{
    $appointments = listAppointments($pdo, 'no_show', 10);
    if ($appointments === []) {
        return 'Aucun rendez-vous manqué à relancer.';
    }
    $sent = 0;
    $failed = 0;
    foreach ($appointments as $appointment) {
        $lead = getLeadById($pdo, (int)($appointment['lead_id'] ?? 0));
        if ($lead === null) {
            $failed++;
            continue;
        }
        $result = dckdevSendFollowUpEmail($pdo, $config, $lead, $appointment, 'no_show');
        if ($result['ok']) {
            $sent++;
        } else {
            $failed++;
        }
    }
    return 'Relances après absence : ' . $sent . ' envoyée(s), ' . $failed . ' échec(s).';
}

function dckdevTelegramSetup(array $config, ?string $webhookUrl = null): array
{
    $results = [];
    $results['name'] = dckdevTelegramApi($config, 'setMyName', ['name' => 'Chris — DCKDEV']);
    $results['short_description'] = dckdevTelegramApi($config, 'setMyShortDescription', ['short_description' => 'Agent commercial et IA de DCKDEV']);
    $results['description'] = dckdevTelegramApi($config, 'setMyDescription', ['description' => 'Chris, l’agent IA de DCKDEV : rapports commerciaux, prospects, rendez-vous, relances et directives de l’administrateur.']);
    $commands = [
        ['command' => 'rapport', 'description' => 'Recevoir le rapport commercial'],
        ['command' => 'prospects', 'description' => 'Voir les derniers prospects'],
        ['command' => 'rdv', 'description' => 'Voir les prochains rendez-vous'],
        ['command' => 'relances', 'description' => 'Voir les relances et absents à traiter'],
        ['command' => 'relance', 'description' => 'Envoyer les relances IA dues'],
        ['command' => 'directive', 'description' => 'Ajouter une directive permanente'],
        ['command' => 'directives', 'description' => 'Voir les directives actives'],
        ['command' => 'aide', 'description' => 'Aide et vocabulaire du bot'],
    ];
    $results['commands'] = dckdevTelegramApi($config, 'setMyCommands', ['commands' => $commands]);
    $photo = trim((string)($config['telegram']['profile_photo'] ?? ''));
    if ($photo === '') {
        $photo = dckdevTelegramDefaultPhoto();
    }
    if ($photo !== '' && is_file($photo)) {
        $results['photo'] = dckdevTelegramApi(
            $config,
            'setMyProfilePhoto',
            ['photo' => json_encode(['type' => 'static', 'photo' => 'attach://profile'], JSON_UNESCAPED_SLASHES)],
            ['profile' => $photo]
        );
    } else {
        $results['photo'] = ['ok' => false, 'error' => 'Photo de profil Telegram introuvable.'];
    }
    if ($webhookUrl !== null && $webhookUrl !== '') {
        $results['webhook'] = dckdevTelegramApi($config, 'setWebhook', [
            'url' => $webhookUrl,
            'secret_token' => (string)($config['telegram']['webhook_secret'] ?? ''),
            'allowed_updates' => ['message'],
        ]);
    }
    return $results;
}

function dckdevTelegramDefaultPhoto(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'telegram-profile.jpg';
}
