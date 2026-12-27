<?php
declare(strict_types=1);

function dckdevSmtpRead($connection): string
{
    $response = '';
    while (($line = fgets($connection, 4096)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }
    if ($response === '') {
        throw new RuntimeException('Réponse SMTP vide.');
    }
    return $response;
}

function dckdevSmtpCommand($connection, string $command, array $expectedCodes): string
{
    if ($command !== '' && fwrite($connection, $command . "\r\n") === false) {
        throw new RuntimeException('Écriture SMTP impossible.');
    }
    $response = dckdevSmtpRead($connection);
    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        throw new RuntimeException('SMTP ' . $code . ' : ' . trim(substr($response, 0, 180)));
    }
    return $response;
}

function dckdevEncodeHeader(string $value): string
{
    return '=?UTF-8?B?' . base64_encode($value) . '?=';
}

function dckdevSmtpSend(array $config, string $to, string $subject, string $body, string $replyTo = ''): array
{
    $smtp = is_array($config['smtp'] ?? null) ? $config['smtp'] : [];
    $host = trim((string)($smtp['host'] ?? ''));
    $port = (int)($smtp['port'] ?? 465);
    $secure = strtolower(trim((string)($smtp['secure'] ?? 'ssl')));
    $user = trim((string)($smtp['user'] ?? ''));
    $pass = (string)($smtp['pass'] ?? '');
    $from = trim((string)($smtp['from'] ?? $user));
    $fromName = trim((string)($smtp['from_name'] ?? 'DCKDEV'));

    if ($host === '' || $from === '' || $user === '' || $pass === '' || !filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Configuration SMTP incomplète.'];
    }

    $contextOptions = [];
    if ($secure === 'ssl' || $secure === 'tls') {
        $contextOptions['ssl'] = [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ];
        $ca = trim((string)($config['curl_cainfo'] ?? ''));
        if ($ca !== '' && is_file($ca)) {
            $contextOptions['ssl']['cafile'] = $ca;
        }
    }
    $connection = @stream_socket_client(
        ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port,
        $errno,
        $errstr,
        15,
        STREAM_CLIENT_CONNECT,
        stream_context_create($contextOptions)
    );
    if ($connection === false) {
        return ['ok' => false, 'error' => 'Connexion SMTP impossible : ' . $errstr];
    }
    stream_set_timeout($connection, 15);

    try {
        dckdevSmtpCommand($connection, '', [220]);
        $ehloHost = parse_url('https://dckdev.com', PHP_URL_HOST) ?: 'localhost';
        dckdevSmtpCommand($connection, 'EHLO ' . $ehloHost, [250]);
        if ($secure === 'tls') {
            dckdevSmtpCommand($connection, 'STARTTLS', [220]);
            if (!stream_socket_enable_crypto($connection, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('TLS SMTP impossible.');
            }
            dckdevSmtpCommand($connection, 'EHLO ' . $ehloHost, [250]);
        }
        dckdevSmtpCommand($connection, 'AUTH LOGIN', [334]);
        dckdevSmtpCommand($connection, base64_encode($user), [334]);
        dckdevSmtpCommand($connection, base64_encode($pass), [235]);
        dckdevSmtpCommand($connection, 'MAIL FROM:<' . $from . '>', [250]);
        dckdevSmtpCommand($connection, 'RCPT TO:<' . $to . '>', [250, 251]);
        dckdevSmtpCommand($connection, 'DATA', [354]);

        $domain = substr(strrchr($from, '@') ?: '@dckdev.com', 1) ?: 'dckdev.com';
        $headers = [
            'From: ' . dckdevEncodeHeader($fromName) . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . dckdevEncodeHeader($subject),
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: <' . $replyTo . '>';
        }
        $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
        $lines = explode("\n", $normalizedBody);
        foreach ($lines as &$line) {
            if (str_starts_with($line, '.')) {
                $line = '.' . $line;
            }
        }
        unset($line);
        $data = implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $lines) . "\r\n.\r\n";
        if (fwrite($connection, $data) === false) {
            throw new RuntimeException('Envoi SMTP interrompu.');
        }
        dckdevSmtpCommand($connection, '', [250]);
        dckdevSmtpCommand($connection, 'QUIT', [221]);
        fclose($connection);
        return ['ok' => true, 'error' => ''];
    } catch (Throwable $error) {
        @fclose($connection);
        return ['ok' => false, 'error' => $error->getMessage()];
    }
}
