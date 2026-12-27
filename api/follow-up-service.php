<?php
declare(strict_types=1);

require_once __DIR__ . '/crm.php';
require_once __DIR__ . '/chat-service.php';
require_once __DIR__ . '/mailer.php';

function dckdevSiteUrl(array $config): string
{
    return rtrim((string)($config['site_url'] ?? 'https://dckdev.com'), '/');
}

function dckdevFallbackFollowUpEmail(array $lead, ?array $appointment, string $kind, array $config): array
{
    $name = trim((string)($lead['name'] ?? '')) ?: 'Bonjour';
    $greeting = str_contains($name, 'Bonjour') ? $name : 'Bonjour ' . $name . ',';
    $need = trim((string)($lead['need'] ?? '')) ?: 'votre projet digital';
    $site = dckdevSiteUrl($config);
    $signature = "\n\nL'équipe DCKDEV\n" . $site . "\nRépondre à cet e-mail : " . (string)($config['owner_email'] ?? 'bonjour@dckdev.com');

    if ($kind === 'no_show') {
        $when = trim((string)($appointment['slot_date'] ?? '')) . ' à ' . trim((string)($appointment['slot_time'] ?? ''));
        $when = trim(str_replace(' à ', ' ', $when));
        return [
            'subject' => 'On se retrouve pour votre projet ?',
            'body' => $greeting . "\n\nNous avions prévu un échange" . ($when !== '' ? ' le ' . $when : '') . " au sujet de " . $need . ", et vous n'avez pas pu être disponible. Aucun souci : je vous propose simplement de choisir un nouveau créneau, ou de répondre à une question si quelque chose a changé.\n\nQuel moment vous conviendrait cette semaine ?" . $signature,
        ];
    }

    if ($kind === 'appointment_confirm') {
        $when = trim((string)($appointment['slot_date'] ?? '')) . ' à ' . trim((string)($appointment['slot_time'] ?? ''));
        $link = trim((string)($appointment['meet_link'] ?? ''));
        return [
            'subject' => 'Votre rendez-vous DCKDEV est confirmé',
            'body' => $greeting . "\n\nVotre échange avec DCKDEV est confirmé" . ($when !== '' ? ' le ' . $when : '') . ".\n" . ($link !== '' ? "Lien de la visio : " . $link . "\n" : '') . "\nNous reviendrons sur " . $need . " et sur la suite à donner." . $signature,
        ];
    }

    return [
        'subject' => 'Votre projet digital — on en parle ?',
        'body' => $greeting . "\n\nVous nous avez parlé de " . $need . " et nous serions ravis de vous proposer une piste concrète. Un échange de 20 minutes suffit pour valider le besoin, le budget et la prochaine étape.\n\nRéservez votre créneau ici : " . $site . "/onboarding.html" . $signature,
    ];
}

function dckdevGenerateFollowUpEmail(array $config, array $lead, ?array $appointment, string $kind = 'no_booking', ?callable $transport = null, array $directives = []): array
{
    $site = dckdevSiteUrl($config);
    $leadContext = [
        'name' => (string)($lead['name'] ?? ''),
        'company' => (string)($lead['company'] ?? ''),
        'need' => (string)($lead['need'] ?? ''),
        'project_type' => (string)($lead['project_type'] ?? ''),
        'budget' => (string)($lead['budget'] ?? ''),
        'timeline' => (string)($lead['timeline'] ?? ''),
        'has_website' => (string)($lead['has_website'] ?? ''),
        'message' => (string)($lead['message'] ?? ''),
    ];
    $appointmentContext = $appointment === null ? null : [
        'date' => (string)($appointment['slot_date'] ?? ''),
        'time' => (string)($appointment['slot_time'] ?? ''),
        'type' => (string)($appointment['meet_type'] ?? ''),
        'link' => (string)($appointment['meet_link'] ?? ''),
        'status' => (string)($appointment['status'] ?? ''),
    ];
    $instructions = "Tu es l'agent marketing de DCKDEV, studio digital et IA. Écris un e-mail de relance personnalisé en français, professionnel et chaleureux.\n"
        . "Contraintes : 90 à 140 mots maximum, texte simple sans Markdown, sans liste, un seul appel à l'action, aucune promesse de prix, de délai ou de résultat inventé. Signe « L'équipe DCKDEV » et rappelle le site " . $site . ".\n"
        . "Réponds exactement au format suivant, sans rien d'autre :\nObjet: [objet court]\n\n[corps de l'e-mail]";
    if ($kind === 'no_show') {
        $instructions .= "\nContexte : le prospect avait un rendez-vous et ne s'est pas présenté. Ne le culpabilise pas ; propose de choisir un nouveau créneau ou de répondre à ses questions.";
    } elseif ($kind === 'appointment_followup') {
        $instructions .= "\nContexte : le prospect a demandé un rendez-vous ; fais une relance courte pour l'aider à confirmer ou à poser ses questions.";
    } else {
        $instructions .= "\nContexte : le prospect a laissé ses coordonnées mais n'a pas encore réservé de rendez-vous. Pousse vers la prise de rendez-vous via le formulaire.";
    }
    if ($directives !== []) {
        $instructions .= "\nDirectives permanentes de l'administration à respecter dans cet e-mail : " . implode(' | ', $directives);
    }
    $userContent = "Prospect :\n" . json_encode($leadContext, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        . "\nRendez-vous :\n" . json_encode($appointmentContext, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        . "\nType de relance : " . $kind;
    $messages = [
        ['role' => 'system', 'content' => $instructions],
        ['role' => 'user', 'content' => $userContent],
    ];

    $fallback = dckdevFallbackFollowUpEmail($lead, $appointment, $kind, $config);
    try {
        $response = requestDeepSeek($messages, $config, $transport, 450, 0.4);
        $lines = preg_split('/\R/u', trim($response)) ?: [];
        $subject = '';
        $bodyLines = [];
        foreach ($lines as $line) {
            if ($subject === '' && preg_match('/^(?:objet|subject)\s*:\s*(.+)$/iu', trim($line), $matches) === 1) {
                $subject = trim($matches[1], " \t\n\r\0\x0B\"'");
                continue;
            }
            if ($subject !== '') {
                $bodyLines[] = $line;
            }
        }
        $body = trim(implode("\n", $bodyLines));
        if ($subject === '' || strlen($body) < 80) {
            return $fallback;
        }
        return ['subject' => dckdevCleanText($subject, 140), 'body' => dckdevCleanText($body, 5000)];
    } catch (Throwable $error) {
        error_log('DCKDEV follow-up generation failed: ' . $error->getMessage());
        return $fallback;
    }
}

function dckdevSendFollowUpEmail(PDO $pdo, array $config, array $lead, ?array $appointment, string $kind = 'no_booking', ?callable $aiTransport = null): array
{
    $leadId = (int)($lead['id'] ?? 0);
    $email = trim((string)($lead['email'] ?? ''));
    if ($leadId <= 0 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Ce prospect n’a pas d’adresse e-mail valide.'];
    }
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $content = dckdevGenerateFollowUpEmail($config, $lead, $appointment, $kind, $aiTransport, listAgentDirectives($pdo));
    $followUpId = recordFollowUp($pdo, [
        'lead_id' => $leadId,
        'appointment_id' => isset($appointment['id']) ? (int)$appointment['id'] : null,
        'kind' => $kind,
        'subject' => $content['subject'],
        'body' => $content['body'],
        'to_email' => $email,
        'status' => 'queued',
    ], $now);
    $result = dckdevSmtpSend($config, $email, $content['subject'], $content['body'], (string)($config['owner_email'] ?? 'bonjour@dckdev.com'));
    if (!$result['ok']) {
        updateFollowUpStatus($pdo, $followUpId, 'failed', (string)($result['error'] ?? 'Erreur SMTP'), $now);
        if ($kind === 'no_booking') {
            updateLead($pdo, $leadId, ['next_follow_up_at' => formatUtcTimestamp($now->modify('+6 hours'))], $now);
        }
        return ['ok' => false, 'error' => (string)($result['error'] ?? 'Envoi impossible.'), 'follow_up_id' => $followUpId];
    }

    updateFollowUpStatus($pdo, $followUpId, 'sent', '', $now);
    $updates = ['last_follow_up_at' => formatUtcTimestamp($now), 'updated_at' => formatUtcTimestamp($now)];
    if ($kind === 'no_booking') {
        $attempts = (int)($lead['follow_up_attempts'] ?? 0) + 1;
        $updates['follow_up_attempts'] = $attempts;
        $updates['status'] = in_array((string)($lead['status'] ?? 'new'), ['new', 'qualified'], true) ? 'follow_up' : (string)$lead['status'];
        if ($attempts >= 2) {
            $updates['follow_up_state'] = 'sent';
            $updates['next_follow_up_at'] = null;
        } else {
            $updates['follow_up_state'] = 'pending';
            $updates['next_follow_up_at'] = formatUtcTimestamp($now->modify('+7 days'));
        }
    } elseif ($kind === 'no_show' || $kind === 'appointment_followup') {
        $updates['follow_up_state'] = 'sent';
        $updates['follow_up_attempts'] = (int)($lead['follow_up_attempts'] ?? 0) + 1;
        $updates['next_follow_up_at'] = null;
        $updates['status'] = in_array((string)($lead['status'] ?? 'new'), ['new', 'qualified'], true) ? 'follow_up' : (string)$lead['status'];
    }
    updateLead($pdo, $leadId, $updates, $now);
    return ['ok' => true, 'error' => '', 'follow_up_id' => $followUpId, 'subject' => $content['subject']];
}

function dckdevProcessDueFollowUps(PDO $pdo, array $config, ?DateTimeImmutable $now = null, ?callable $aiTransport = null, int $limit = 10): array
{
    $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $leads = dckdevDueFollowUpLeads($pdo, $now, $limit);
    $summary = ['processed' => 0, 'sent' => 0, 'failed' => 0, 'errors' => []];
    foreach ($leads as $lead) {
        $summary['processed']++;
        $result = dckdevSendFollowUpEmail($pdo, $config, $lead, null, 'no_booking', $aiTransport);
        if ($result['ok']) {
            $summary['sent']++;
        } else {
            $summary['failed']++;
            $summary['errors'][] = (string)($result['error'] ?? 'Erreur inconnue');
        }
    }
    return $summary;
}

function dckdevSendAppointmentConfirmation(PDO $pdo, array $config, array $appointment, ?array $lead = null): array
{
    $email = trim((string)($appointment['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Aucune adresse e-mail valide pour ce rendez-vous.'];
    }
    $lead = $lead ?? getLeadById($pdo, (int)($appointment['lead_id'] ?? 0));
    if ($lead === null) {
        return ['ok' => false, 'error' => 'Prospect introuvable pour ce rendez-vous.'];
    }
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $content = dckdevFallbackFollowUpEmail($lead, $appointment, 'appointment_confirm', $config);
    $followUpId = recordFollowUp($pdo, [
        'lead_id' => (int)$lead['id'],
        'appointment_id' => (int)$appointment['id'],
        'kind' => 'appointment_confirm',
        'subject' => $content['subject'],
        'body' => $content['body'],
        'to_email' => $email,
        'status' => 'queued',
    ], $now);
    $result = dckdevSmtpSend($config, $email, $content['subject'], $content['body'], (string)($config['owner_email'] ?? 'bonjour@dckdev.com'));
    if (!$result['ok']) {
        updateFollowUpStatus($pdo, $followUpId, 'failed', (string)($result['error'] ?? 'Erreur SMTP'), $now);
        return ['ok' => false, 'error' => (string)($result['error'] ?? 'Envoi impossible.'), 'follow_up_id' => $followUpId];
    }
    updateFollowUpStatus($pdo, $followUpId, 'sent', '', $now);
    return ['ok' => true, 'error' => '', 'follow_up_id' => $followUpId];
}
