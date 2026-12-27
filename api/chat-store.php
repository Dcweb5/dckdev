<?php
declare(strict_types=1);

function openDatabase(string $path): PDO
{
    if ($path !== ':memory:') {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the private database directory.');
        }
    }

    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    return $pdo;
}

function initializeSchema(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS conversations (
            id TEXT PRIMARY KEY,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        )'
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            conversation_id TEXT NOT NULL,
            role TEXT NOT NULL CHECK (role IN ('user', 'assistant')),
            content TEXT NOT NULL,
            created_at TEXT NOT NULL,
            FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_conversations_updated_at ON conversations(updated_at)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_messages_conversation_id_id ON messages(conversation_id, id)');
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS leads (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            source TEXT NOT NULL DEFAULT 'chat',
            conversation_id TEXT,
            name TEXT NOT NULL DEFAULT '',
            email TEXT NOT NULL DEFAULT '',
            phone TEXT NOT NULL DEFAULT '',
            company TEXT NOT NULL DEFAULT '',
            need TEXT NOT NULL DEFAULT '',
            project_type TEXT NOT NULL DEFAULT '',
            budget TEXT NOT NULL DEFAULT '',
            timeline TEXT NOT NULL DEFAULT '',
            has_website TEXT NOT NULL DEFAULT '',
            message TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'new',
            appointment_requested INTEGER NOT NULL DEFAULT 0,
            follow_up_state TEXT NOT NULL DEFAULT 'no_contact',
            follow_up_attempts INTEGER NOT NULL DEFAULT 0,
            last_follow_up_at TEXT,
            next_follow_up_at TEXT,
            notes TEXT NOT NULL DEFAULT '',
            consent_at TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_leads_email ON leads(email)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_leads_conversation ON leads(conversation_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_leads_status ON leads(status)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_leads_follow_up ON leads(follow_up_state, next_follow_up_at)');
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS appointments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            lead_id INTEGER,
            conversation_id TEXT,
            name TEXT NOT NULL DEFAULT '',
            email TEXT NOT NULL DEFAULT '',
            phone TEXT NOT NULL DEFAULT '',
            company TEXT NOT NULL DEFAULT '',
            need TEXT NOT NULL DEFAULT '',
            slot_date TEXT NOT NULL DEFAULT '',
            slot_time TEXT NOT NULL DEFAULT '',
            timezone TEXT NOT NULL DEFAULT 'Africa/Douala',
            meet_type TEXT NOT NULL DEFAULT 'visio',
            status TEXT NOT NULL DEFAULT 'requested',
            meet_link TEXT NOT NULL DEFAULT '',
            notes TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE SET NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_appointments_slot ON appointments(slot_date, slot_time)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_appointments_status ON appointments(status)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_appointments_lead ON appointments(lead_id)');
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS follow_ups (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            lead_id INTEGER NOT NULL,
            appointment_id INTEGER,
            kind TEXT NOT NULL DEFAULT 'no_booking',
            subject TEXT NOT NULL DEFAULT '',
            body TEXT NOT NULL DEFAULT '',
            to_email TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'queued',
            error TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL,
            sent_at TEXT,
            FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_follow_ups_lead ON follow_ups(lead_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_follow_ups_appointment ON follow_ups(appointment_id)');
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS agent_directives (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            directive TEXT NOT NULL,
            created_at TEXT NOT NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_agent_directives_created ON agent_directives(created_at)');
}

function formatUtcTimestamp(DateTimeImmutable $timestamp): string
{
    return $timestamp->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
}

function dckdevTextLength(string $text): int
{
    $length = preg_match_all('/./us', $text, $matches);
    if ($length === false) {
        throw new InvalidArgumentException('Message must be valid UTF-8.');
    }
    return $length;
}

function dckdevUtf8Preview(string $text, int $limit = 110): string
{
    $limit = max(1, $limit);
    $count = preg_match_all('/./us', $text, $characters);
    if ($count === false) {
        return '[Texte non valide]';
    }
    if ($count <= $limit) {
        return $text;
    }
    return implode('', array_slice($characters[0], 0, $limit)) . '…';
}

function createConversation(PDO $pdo, string $id, DateTimeImmutable $createdAt): void
{
    if (!preg_match('/\A[a-f0-9-]{16,64}\z/i', $id)) {
        throw new InvalidArgumentException('Invalid conversation identifier.');
    }
    $time = formatUtcTimestamp($createdAt);
    $statement = $pdo->prepare('INSERT INTO conversations (id, created_at, updated_at) VALUES (:id, :created, :updated)');
    $statement->execute([':id' => $id, ':created' => $time, ':updated' => $time]);
}

function saveMessage(PDO $pdo, string $conversationId, string $role, string $content, DateTimeImmutable $createdAt): void
{
    if (!in_array($role, ['user', 'assistant'], true)) {
        throw new InvalidArgumentException('Unsupported message role.');
    }
    $content = trim($content);
    if ($content === '' || dckdevTextLength($content) > 12000) {
        throw new InvalidArgumentException('Message content is empty or too long.');
    }

    $time = formatUtcTimestamp($createdAt);
    $statement = $pdo->prepare('INSERT INTO messages (conversation_id, role, content, created_at) VALUES (:conversation, :role, :content, :created)');
    $statement->execute([
        ':conversation' => $conversationId,
        ':role' => $role,
        ':content' => $content,
        ':created' => $time,
    ]);

    $updated = $pdo->prepare('UPDATE conversations SET updated_at = :updated WHERE id = :id');
    $updated->execute([':updated' => $time, ':id' => $conversationId]);
    if ($updated->rowCount() !== 1) {
        throw new RuntimeException('Conversation not found.');
    }
}

function loadMessages(PDO $pdo, string $conversationId, int $limit = 20): array
{
    $limit = max(1, min($limit, 100));
    $statement = $pdo->prepare(
        'SELECT role, content, created_at FROM (
            SELECT id, role, content, created_at FROM messages
            WHERE conversation_id = :conversation
            ORDER BY id DESC LIMIT :limit
        ) ORDER BY id ASC'
    );
    $statement->bindValue(':conversation', $conversationId, PDO::PARAM_STR);
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function listConversations(PDO $pdo, string $search = '', int $limit = 100): array
{
    $limit = max(1, min($limit, 250));
    $search = trim($search);
    $like = '%' . strtr($search, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']) . '%';
    $statement = $pdo->prepare(
        'SELECT c.id, c.created_at, c.updated_at,
            COUNT(m.id) AS message_count,
            (SELECT last_message.content FROM messages AS last_message
             WHERE last_message.conversation_id = c.id ORDER BY last_message.id DESC LIMIT 1) AS last_message
         FROM conversations AS c
         LEFT JOIN messages AS m ON m.conversation_id = c.id
         WHERE :search = \'\'
            OR c.id LIKE :like_id ESCAPE \'\\\'
            OR EXISTS (SELECT 1 FROM messages AS match_message
                       WHERE match_message.conversation_id = c.id
                         AND match_message.content LIKE :like_message ESCAPE \'\\\')
         GROUP BY c.id
         ORDER BY c.updated_at DESC
         LIMIT :limit'
    );
    $statement->bindValue(':search', $search, PDO::PARAM_STR);
    $statement->bindValue(':like_id', $like, PDO::PARAM_STR);
    $statement->bindValue(':like_message', $like, PDO::PARAM_STR);
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function getConversationMessages(PDO $pdo, string $conversationId): array
{
    $statement = $pdo->prepare('SELECT id, role, content, created_at FROM messages WHERE conversation_id = :id ORDER BY id ASC');
    $statement->execute([':id' => $conversationId]);
    return $statement->fetchAll();
}

function deleteConversation(PDO $pdo, string $conversationId): bool
{
    $statement = $pdo->prepare('DELETE FROM conversations WHERE id = :id');
    $statement->execute([':id' => $conversationId]);
    return $statement->rowCount() === 1;
}

function purgeExpired(PDO $pdo, DateTimeImmutable $now): int
{
    $cutoff = formatUtcTimestamp($now->modify('-90 days'));
    $statement = $pdo->prepare('DELETE FROM conversations WHERE updated_at < :cutoff');
    $statement->execute([':cutoff' => $cutoff]);
    return $statement->rowCount();
}
