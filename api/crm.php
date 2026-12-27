<?php
declare(strict_types=1);

require_once __DIR__ . '/chat-store.php';

function dckdevLeadStatusLabels(): array
{
    return [
        'new' => 'Nouveau',
        'qualified' => 'Qualifié',
        'follow_up' => 'En relance',
        'won' => 'Gagné',
        'lost' => 'Perdu',
    ];
}

function dckdevFollowUpStateLabels(): array
{
    return [
        'no_contact' => 'Sans contact',
        'pending' => 'Relance en attente',
        'sent' => 'Relancé',
        'appointment' => 'Rendez-vous demandé',
        'cancelled' => 'Relance annulée',
    ];
}

function dckdevAppointmentStatusLabels(): array
{
    return [
        'requested' => 'Demandé',
        'confirmed' => 'Confirmé',
        'rescheduled' => 'À replanifier',
        'cancelled' => 'Annulé',
        'no_show' => 'Absent',
        'completed' => 'Terminé',
    ];
}

function dckdevAppointmentSlots(): array
{
    return ['09:00', '10:00', '11:00', '14:00', '15:00', '16:00', '17:00'];
}

function dckdevFollowUpKindLabel(string $kind): string
{
    return match ($kind) {
        'no_booking' => 'Relance sans rendez-vous',
        'no_show' => 'Relance après absence',
        'appointment_followup' => 'Relance rendez-vous',
        'appointment_confirm' => 'Confirmation de rendez-vous',
        default => 'Relance',
    };
}

function addAgentDirective(PDO $pdo, string $directive, ?DateTimeImmutable $now = null): int
{
    $directive = dckdevCleanText($directive, 1000);
    if ($directive === '') {
        throw new InvalidArgumentException('La directive est vide.');
    }
    $existing = $pdo->prepare('SELECT id FROM agent_directives WHERE lower(directive) = lower(:directive) LIMIT 1');
    $existing->execute([':directive' => $directive]);
    $existingId = $existing->fetchColumn();
    if ($existingId !== false) {
        return (int)$existingId;
    }
    $insert = $pdo->prepare('INSERT INTO agent_directives (directive, created_at) VALUES (:directive, :created_at)');
    $insert->execute([
        ':directive' => $directive,
        ':created_at' => formatUtcTimestamp($now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'))),
    ]);
    return (int)$pdo->lastInsertId();
}

function listAgentDirectives(PDO $pdo, int $limit = 40): array
{
    $limit = max(1, min(100, $limit));
    $statement = $pdo->prepare('SELECT directive FROM agent_directives ORDER BY id DESC LIMIT :limit');
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return array_map(static fn(array $row): string => (string)$row['directive'], $statement->fetchAll());
}

function clearAgentDirectives(PDO $pdo): int
{
    $deleted = $pdo->exec('DELETE FROM agent_directives');
    return $deleted === false ? 0 : (int)$deleted;
}

function dckdevCleanText(mixed $value, int $maxLength = 2000): string
{
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength, 'UTF-8');
    }
    return substr($value, 0, $maxLength);
}

function dckdevExtractEmail(string $text): string
{
    if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $matches) !== 1) {
        return '';
    }
    return strtolower($matches[0]);
}

function dckdevExtractPhone(string $text): string
{
    if (preg_match('/(?:\+?\d[\d\s().\-]{6,}\d)/', $text, $matches) !== 1) {
        return '';
    }
    $digits = preg_replace('/\D+/', '', $matches[0]);
    if (!is_string($digits) || strlen($digits) < 8 || strlen($digits) > 15) {
        return '';
    }
    return $matches[0];
}

function dckdevDetectNeed(string $text): string
{
    $haystack = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    $map = [
        'Community manager IA' => ['community manager', 'réseaux sociaux', 'reseaux sociaux', 'publication', 'contenu', 'instagram', 'facebook', 'tiktok', 'linkedin'],
        'Site web / e-commerce' => ['site web', 'site internet', 'e-commerce', 'ecommerce', 'boutique en ligne', 'boutique', 'wordpress', 'shopify'],
        'Application web / mobile' => ['application', 'appli', 'mobile', 'webapp', 'saas'],
        'Chatbot IA' => ['chatbot', 'chat bot', 'assistant virtuel', 'assistant ia', 'agent ia'],
        'Automatisation IA' => ['automatisation', 'automatiser', 'workflow', 'tâche', 'tache', 'jarvis', 'relance', 'agent ia'],
        'Tunnel de vente' => ['tunnel', 'landing', 'prospect', 'conversion'],
        'SEO / référencement' => ['seo', 'référencement', 'referencement'],
    ];
    $needs = [];
    foreach ($map as $label => $keywords) {
        foreach ($keywords as $keyword) {
            if (str_contains($haystack, $keyword)) {
                $needs[] = $label;
                break;
            }
        }
    }
    return implode(', ', array_unique($needs));
}

function dckdevDetectBudget(string $text): string
{
    if (preg_match('/(\d[\d\s.,]{2,})\s*(?:€|\b(?:euros?|eur|xaf|fcfa|f\s*cfa)\b)/iu', $text, $matches) === 1) {
        return trim(preg_replace('/\s+/', ' ', $matches[0]) ?? $matches[0]);
    }
    return '';
}

function dckdevDetectName(string $text): string
{
    if (preg_match('/(?:je m[' . "'" . ']appelle|mon nom est|je me nomme)\s+([\p{L}][\p{L}\-\' ]{1,60})/iu', $text, $matches) === 1) {
        return trim($matches[1]);
    }
    return '';
}

function dckdevDetectWebsiteStatus(string $text): string
{
    $haystack = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    if (preg_match('/(pas de site|aucun site|sans site|je n[' . "'" . ']ai pas de site)/u', $haystack) === 1) {
        return 'non';
    }
    if (preg_match('/(j[' . "'" . ']ai (déjà|deja) un site|j[' . "'" . ']ai un site|mon site existe)/u', $haystack) === 1) {
        return 'oui';
    }
    return '';
}

function createLead(PDO $pdo, array $data, ?DateTimeImmutable $now = null): int
{
    $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $nowText = formatUtcTimestamp($now);
    $columns = [
        'source', 'conversation_id', 'name', 'email', 'phone', 'company', 'need', 'project_type',
        'budget', 'timeline', 'has_website', 'message', 'status', 'appointment_requested',
        'follow_up_state', 'follow_up_attempts', 'last_follow_up_at', 'next_follow_up_at',
        'notes', 'consent_at', 'created_at', 'updated_at',
    ];
    $defaults = [
        'source' => 'chat', 'conversation_id' => null, 'name' => '', 'email' => '', 'phone' => '', 'company' => '',
        'need' => '', 'project_type' => '', 'budget' => '', 'timeline' => '', 'has_website' => '', 'message' => '',
        'status' => 'new', 'appointment_requested' => 0, 'follow_up_state' => 'no_contact', 'follow_up_attempts' => 0,
        'last_follow_up_at' => null, 'next_follow_up_at' => null, 'notes' => '', 'consent_at' => '',
        'created_at' => $nowText, 'updated_at' => $nowText,
    ];
    $fields = $defaults;
    foreach ($columns as $column) {
        if (array_key_exists($column, $data)) {
            $fields[$column] = $data[$column];
        }
    }
    if ($fields['conversation_id'] === '') {
        $fields['conversation_id'] = null;
    }
    $placeholders = implode(', ', array_map(static fn(string $column): string => ':' . $column, $columns));
    $statement = $pdo->prepare('INSERT INTO leads (' . implode(', ', $columns) . ') VALUES (' . $placeholders . ')');
    $statement->execute(array_combine(array_map(static fn(string $column): string => ':' . $column, $columns), array_map(static fn(string $column) => $fields[$column], $columns)));
    return (int) $pdo->lastInsertId();
}

function updateLead(PDO $pdo, int $id, array $data, ?DateTimeImmutable $now = null): bool
{
    $allowed = [
        'name', 'email', 'phone', 'company', 'need', 'project_type', 'budget', 'timeline', 'has_website',
        'message', 'status', 'appointment_requested', 'follow_up_state', 'follow_up_attempts',
        'last_follow_up_at', 'next_follow_up_at', 'notes', 'consent_at',
    ];
    $sets = [];
    $params = [':id' => $id, ':updated_at' => formatUtcTimestamp($now ?? new DateTimeImmutable('now', new DateTimeZone('UTC')))];
    foreach ($allowed as $column) {
        if (!array_key_exists($column, $data)) {
            continue;
        }
        $setKey = 'set_' . $column;
        $sets[] = $column . ' = :' . $setKey;
        $params[':' . $setKey] = $data[$column];
    }
    if ($sets === []) {
        return false;
    }
    $sets[] = 'updated_at = :updated_at';
    $statement = $pdo->prepare('UPDATE leads SET ' . implode(', ', $sets) . ' WHERE id = :id');
    $statement->execute($params);
    return $statement->rowCount() > 0;
}

function getLeadById(PDO $pdo, int $id): ?array
{
    $statement = $pdo->prepare('SELECT * FROM leads WHERE id = :id LIMIT 1');
    $statement->execute([':id' => $id]);
    $lead = $statement->fetch();
    return $lead === false ? null : $lead;
}

function getLeadByConversation(PDO $pdo, string $conversationId): ?array
{
    $statement = $pdo->prepare('SELECT * FROM leads WHERE conversation_id = :conversation_id ORDER BY id DESC LIMIT 1');
    $statement->execute([':conversation_id' => $conversationId]);
    $lead = $statement->fetch();
    return $lead === false ? null : $lead;
}

function getLeadByEmail(PDO $pdo, string $email): ?array
{
    $statement = $pdo->prepare('SELECT * FROM leads WHERE lower(email) = lower(:email) ORDER BY id DESC LIMIT 1');
    $statement->execute([':email' => trim($email)]);
    $lead = $statement->fetch();
    return $lead === false ? null : $lead;
}

function listLeads(PDO $pdo, string $search = '', string $status = '', string $source = '', int $limit = 200): array
{
    $where = [];
    $params = [];
    if ($search !== '') {
        $where[] = '(name LIKE :search OR email LIKE :search OR phone LIKE :search OR need LIKE :search OR company LIKE :search OR message LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }
    if ($status !== '') {
        $where[] = 'status = :status';
        $params[':status'] = $status;
    }
    if ($source !== '') {
        $where[] = 'source = :source';
        $params[':source'] = $source;
    }
    $sql = 'SELECT * FROM leads' . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY created_at DESC, id DESC LIMIT :limit';
    $statement = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $statement->bindValue($key, $value, PDO::PARAM_STR);
    }
    $statement->bindValue(':limit', max(1, min($limit, 500)), PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function createAppointment(PDO $pdo, array $data, ?DateTimeImmutable $now = null): int
{
    $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $nowText = formatUtcTimestamp($now);
    $columns = [
        'lead_id', 'conversation_id', 'name', 'email', 'phone', 'company', 'need',
        'slot_date', 'slot_time', 'timezone', 'meet_type', 'status', 'meet_link', 'notes',
        'created_at', 'updated_at',
    ];
    $defaults = [
        'lead_id' => null, 'conversation_id' => null, 'name' => '', 'email' => '', 'phone' => '', 'company' => '', 'need' => '',
        'slot_date' => '', 'slot_time' => '', 'timezone' => 'Africa/Douala', 'meet_type' => 'visio',
        'status' => 'requested', 'meet_link' => '', 'notes' => '', 'created_at' => $nowText, 'updated_at' => $nowText,
    ];
    $fields = $defaults;
    foreach ($columns as $column) {
        if (array_key_exists($column, $data)) {
            $fields[$column] = $data[$column];
        }
    }
    $placeholders = implode(', ', array_map(static fn(string $column): string => ':' . $column, $columns));
    $statement = $pdo->prepare('INSERT INTO appointments (' . implode(', ', $columns) . ') VALUES (' . $placeholders . ')');
    $statement->execute(array_combine(array_map(static fn(string $column): string => ':' . $column, $columns), array_map(static fn(string $column) => $fields[$column], $columns)));
    return (int) $pdo->lastInsertId();
}

function updateAppointment(PDO $pdo, int $id, array $data, ?DateTimeImmutable $now = null): bool
{
    $allowed = ['lead_id', 'name', 'email', 'phone', 'company', 'need', 'slot_date', 'slot_time', 'timezone', 'meet_type', 'status', 'meet_link', 'notes'];
    $sets = [];
    $params = [':id' => $id, ':updated_at' => formatUtcTimestamp($now ?? new DateTimeImmutable('now', new DateTimeZone('UTC')))];
    foreach ($allowed as $column) {
        if (!array_key_exists($column, $data)) {
            continue;
        }
        $setKey = 'set_' . $column;
        $sets[] = $column . ' = :' . $setKey;
        $params[':' . $setKey] = $data[$column];
    }
    if ($sets === []) {
        return false;
    }
    $sets[] = 'updated_at = :updated_at';
    $statement = $pdo->prepare('UPDATE appointments SET ' . implode(', ', $sets) . ' WHERE id = :id');
    $statement->execute($params);
    return $statement->rowCount() > 0;
}

function getAppointmentById(PDO $pdo, int $id): ?array
{
    $statement = $pdo->prepare('SELECT * FROM appointments WHERE id = :id LIMIT 1');
    $statement->execute([':id' => $id]);
    $appointment = $statement->fetch();
    return $appointment === false ? null : $appointment;
}

function listAppointmentsForLead(PDO $pdo, int $leadId): array
{
    $statement = $pdo->prepare('SELECT * FROM appointments WHERE lead_id = :lead_id ORDER BY slot_date DESC, slot_time DESC LIMIT 50');
    $statement->execute([':lead_id' => $leadId]);
    return $statement->fetchAll();
}

function listAppointments(PDO $pdo, string $filter = 'all', int $limit = 200): array
{
    $dateToday = (new DateTimeImmutable('today', new DateTimeZone('Africa/Douala')))->format('Y-m-d');
    $where = '';
    if ($filter === 'upcoming') {
        $where = "WHERE slot_date >= :today AND status IN ('requested', 'confirmed', 'rescheduled')";
    } elseif ($filter === 'past') {
        $where = "WHERE slot_date < :today OR status IN ('completed', 'no_show', 'cancelled')";
    } elseif ($filter === 'no_show') {
        $where = "WHERE status = 'no_show'";
    }
    $sql = 'SELECT * FROM appointments ' . $where . ' ORDER BY slot_date ' . ($filter === 'upcoming' ? 'ASC' : 'DESC') . ', slot_time ' . ($filter === 'upcoming' ? 'ASC' : 'DESC') . ' LIMIT :limit';
    $statement = $pdo->prepare($sql);
    if (str_contains($where, ':today')) {
        $statement->bindValue(':today', $dateToday, PDO::PARAM_STR);
    }
    $statement->bindValue(':limit', max(1, min($limit, 500)), PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function dckdevAppointmentSlotTaken(PDO $pdo, string $date, string $time, ?int $excludeId = null): bool
{
    $sql = "SELECT COUNT(*) FROM appointments WHERE slot_date = :date AND slot_time = :time AND status NOT IN ('cancelled', 'no_show')";
    $params = [':date' => $date, ':time' => $time];
    if ($excludeId !== null) {
        $sql .= ' AND id <> :exclude_id';
        $params[':exclude_id'] = $excludeId;
    }
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return (int) $statement->fetchColumn() > 0;
}

function leadHasOpenAppointment(PDO $pdo, int $leadId): bool
{
    $statement = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE lead_id = :lead_id AND status IN ('requested', 'confirmed', 'rescheduled')");
    $statement->execute([':lead_id' => $leadId]);
    return (int) $statement->fetchColumn() > 0;
}

function dckdevSyncChatLead(PDO $pdo, string $conversationId, string $message, ?DateTimeImmutable $now = null): ?array
{
    $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $nowText = formatUtcTimestamp($now);
    $email = dckdevExtractEmail($message);
    $phone = dckdevExtractPhone($message);
    $need = dckdevDetectNeed($message);
    $budget = dckdevDetectBudget($message);
    $name = dckdevDetectName($message);
    $website = dckdevDetectWebsiteStatus($message);
    $existing = getLeadByConversation($pdo, $conversationId);

    if ($existing === null) {
        if ($email === '' && $phone === '' && $need === '' && $name === '') {
            return null;
        }
        $hasEmail = $email !== '';
        $leadId = createLead($pdo, [
            'source' => 'chat',
            'conversation_id' => $conversationId,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'need' => $need,
            'budget' => $budget,
            'has_website' => $website,
            'message' => dckdevCleanText($message, 2000),
            'follow_up_state' => $hasEmail ? 'pending' : 'no_contact',
            'next_follow_up_at' => $hasEmail ? formatUtcTimestamp($now->modify('+24 hours')) : null,
        ], $now);
        return getLeadById($pdo, $leadId);
    }

    $updates = ['updated_at' => $nowText];
    foreach (['name' => $name, 'phone' => $phone, 'budget' => $budget, 'has_website' => $website] as $field => $value) {
        if ($value !== '' && $value !== trim((string)($existing[$field] ?? ''))) {
            $updates[$field] = $value;
        }
    }
    if ($email !== '' && strtolower(trim((string)($existing['email'] ?? ''))) !== $email) {
        $updates['email'] = $email;
    }
    if ($need !== '') {
        $existingNeeds = array_filter(array_map('trim', explode(',', (string)($existing['need'] ?? ''))));
        foreach (array_filter(array_map('trim', explode(',', $need))) as $newNeed) {
            if (!in_array($newNeed, $existingNeeds, true)) {
                $existingNeeds[] = $newNeed;
            }
        }
        $updates['need'] = implode(', ', $existingNeeds);
    }
    $updates['message'] = dckdevCleanText($message, 2000);
    $emailNow = (string)($updates['email'] ?? $existing['email'] ?? '');
    if ($emailNow !== '' && in_array((string)($existing['follow_up_state'] ?? 'no_contact'), ['no_contact', ''], true) && !leadHasOpenAppointment($pdo, (int)$existing['id'])) {
        $updates['follow_up_state'] = 'pending';
        $updates['next_follow_up_at'] = formatUtcTimestamp($now->modify('+24 hours'));
    }
    if (preg_match('/\b(rendez-vous|rdv|meet|visio|appel)\b/iu', $message) === 1) {
        $updates['appointment_requested'] = 1;
    }
    updateLead($pdo, (int)$existing['id'], $updates, $now);
    return getLeadById($pdo, (int)$existing['id']);
}

function recordFollowUp(PDO $pdo, array $data, ?DateTimeImmutable $now = null): int
{
    $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $statement = $pdo->prepare(
        'INSERT INTO follow_ups (lead_id, appointment_id, kind, subject, body, to_email, status, error, created_at, sent_at)
         VALUES (:lead_id, :appointment_id, :kind, :subject, :body, :to_email, :status, :error, :created_at, :sent_at)'
    );
    $statement->execute([
        ':lead_id' => (int)($data['lead_id'] ?? 0),
        ':appointment_id' => isset($data['appointment_id']) && $data['appointment_id'] !== null ? (int)$data['appointment_id'] : null,
        ':kind' => (string)($data['kind'] ?? 'no_booking'),
        ':subject' => (string)($data['subject'] ?? ''),
        ':body' => (string)($data['body'] ?? ''),
        ':to_email' => (string)($data['to_email'] ?? ''),
        ':status' => (string)($data['status'] ?? 'queued'),
        ':error' => (string)($data['error'] ?? ''),
        ':created_at' => formatUtcTimestamp($now),
        ':sent_at' => isset($data['sent_at']) ? $data['sent_at'] : null,
    ]);
    return (int) $pdo->lastInsertId();
}

function updateFollowUpStatus(PDO $pdo, int $id, string $status, string $error = '', ?DateTimeImmutable $now = null): void
{
    $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $statement = $pdo->prepare('UPDATE follow_ups SET status = :status, error = :error, sent_at = :sent_at WHERE id = :id');
    $statement->execute([
        ':status' => $status,
        ':error' => $error,
        ':sent_at' => $status === 'sent' ? formatUtcTimestamp($now) : null,
        ':id' => $id,
    ]);
}

function listFollowUpsForLead(PDO $pdo, int $leadId): array
{
    $statement = $pdo->prepare('SELECT * FROM follow_ups WHERE lead_id = :lead_id ORDER BY id DESC LIMIT 50');
    $statement->execute([':lead_id' => $leadId]);
    return $statement->fetchAll();
}

function listFollowUps(PDO $pdo, int $limit = 50): array
{
    $statement = $pdo->prepare('SELECT f.*, l.name AS lead_name FROM follow_ups f LEFT JOIN leads l ON l.id = f.lead_id ORDER BY f.id DESC LIMIT :limit');
    $statement->bindValue(':limit', max(1, min($limit, 200)), PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function dckdevDueFollowUpLeads(PDO $pdo, ?DateTimeImmutable $now = null, int $limit = 20): array
{
    $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $statement = $pdo->prepare(
        "SELECT l.* FROM leads l
         WHERE l.email <> ''
           AND l.follow_up_state = 'pending'
           AND l.follow_up_attempts < 2
           AND (l.next_follow_up_at IS NULL OR l.next_follow_up_at <= :now)
           AND NOT EXISTS (
               SELECT 1 FROM appointments a
               WHERE a.lead_id = l.id AND a.status IN ('requested', 'confirmed', 'rescheduled')
           )
         ORDER BY l.created_at ASC
         LIMIT :limit"
    );
    $statement->bindValue(':now', formatUtcTimestamp($now), PDO::PARAM_STR);
    $statement->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function crmDashboardStats(PDO $pdo): array
{
    $today = (new DateTimeImmutable('today', new DateTimeZone('Africa/Douala')))->format('Y-m-d');
    $weekAgo = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('-7 days');
    $stats = [
        'conversations' => (int) $pdo->query('SELECT COUNT(*) FROM conversations')->fetchColumn(),
        'leads' => (int) $pdo->query('SELECT COUNT(*) FROM leads')->fetchColumn(),
        'new_leads_week' => 0,
        'appointments_upcoming' => 0,
        'appointments_no_show' => 0,
        'followups_sent' => (int) $pdo->query("SELECT COUNT(*) FROM follow_ups WHERE status = 'sent'")->fetchColumn(),
        'followups_pending' => (int) $pdo->query("SELECT COUNT(*) FROM leads WHERE follow_up_state = 'pending' AND email <> ''")->fetchColumn(),
    ];
    $statement = $pdo->prepare('SELECT COUNT(*) FROM leads WHERE created_at >= :week_ago');
    $statement->execute([':week_ago' => formatUtcTimestamp($weekAgo)]);
    $stats['new_leads_week'] = (int) $statement->fetchColumn();
    $statement = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE slot_date >= :today AND status IN ('requested', 'confirmed', 'rescheduled')");
    $statement->execute([':today' => $today]);
    $stats['appointments_upcoming'] = (int) $statement->fetchColumn();
    $stats['appointments_no_show'] = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'no_show'")->fetchColumn();
    return $stats;
}
