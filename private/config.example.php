<?php
declare(strict_types=1);

return [
    // Copie ce fichier vers config.php dans le dossier private et renseigne les valeurs sur le serveur.
    'deepseek_api_key' => '',
    'deepseek_api_url' => 'https://api.deepseek.com/chat/completions',
    'deepseek_model' => 'deepseek-chat',
    'database_path' => __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'dckdev.sqlite',
    'curl_cainfo' => __DIR__ . DIRECTORY_SEPARATOR . 'cacert.pem',
    'site_url' => 'https://dckdev.com',
    'admin_password_hash' => '',
    // Ces blocs optionnels servent aux notifications / intégrations ; le site actuel utilise surtout DeepSeek.
    'smtp' => ['host' => '', 'port' => 465, 'secure' => 'ssl', 'user' => '', 'pass' => '', 'from' => '', 'from_name' => ''],
    'imap' => ['host' => '', 'port' => 993, 'secure' => 'ssl', 'user' => '', 'pass' => '', 'folder' => 'INBOX'],
    'owner_email' => '',
    'telegram' => [
        'token' => '',
        'chat' => '',
        'webhook_secret' => '',
        'profile_photo' => __DIR__ . DIRECTORY_SEPARATOR . 'telegram-profile.jpg',
    ],
    'whatsapp' => ['number' => '', 'intro' => ''],
];
