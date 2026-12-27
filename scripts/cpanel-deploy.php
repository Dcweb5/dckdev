<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

const PROJECT_ROOT = __DIR__ . '/..';

function cliArgs(array $argv): array
{
    $result = ['_'=>[]];
    foreach (array_slice($argv, 1) as $argument) {
        if (str_starts_with($argument, '--')) {
            $argument = substr($argument, 2);
            if (str_contains($argument, '=')) {
                [$key, $value] = explode('=', $argument, 2);
                $result[$key] = $value;
            } else {
                $result[$argument] = true;
            }
        } else {
            $result['_'][] = $argument;
        }
    }
    return $result;
}

function credentialsPath(array $args): string
{
    if (!empty($args['credentials']) && is_string($args['credentials'])) {
        return $args['credentials'];
    }
    $configured = getenv('DCKDEV_CPANEL_CREDENTIALS');
    if (is_string($configured) && $configured !== '') {
        return $configured;
    }
    $home = getenv('USERPROFILE') ?: getenv('HOME') ?: '';
    return $home . DIRECTORY_SEPARATOR . '.config' . DIRECTORY_SEPARATOR . 'dckdev-cpanel.json';
}

function loadCredentials(string $path): array
{
    if (!is_file($path) || !is_readable($path)) {
        throw new RuntimeException('Fichier d’identifiants cPanel introuvable : ' . $path);
    }
    $data = json_decode((string)file_get_contents($path), true);
    if (!is_array($data)) {
        throw new RuntimeException('Le fichier d’identifiants cPanel n’est pas un JSON valide.');
    }
    foreach (['host', 'username', 'api_token'] as $key) {
        if (!isset($data[$key]) || trim((string)$data[$key]) === '') {
            throw new RuntimeException('Champ cPanel manquant : ' . $key);
        }
    }
    $host = trim((string)$data['host']);
    $host = preg_replace('#^https?://#i', '', $host);
    $host = rtrim((string)$host, '/');
    return [
        'host' => $host,
        'port' => (int)($data['port'] ?? 2083),
        'username' => trim((string)$data['username']),
        'api_token' => trim((string)$data['api_token']),
        'document_root' => trim((string)($data['document_root'] ?? '')),
    ];
}

function cpanelRequest(array $credentials, string $endpoint, array $params = [], array $files = [], bool $requireUapiStatus = true): array
{
    $curl = curl_init('https://' . $credentials['host'] . ':' . $credentials['port'] . $endpoint);
    if ($curl === false) {
        throw new RuntimeException('Initialisation cURL impossible.');
    }
    $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    if ($query !== '') {
        curl_setopt($curl, CURLOPT_URL, 'https://' . $credentials['host'] . ':' . $credentials['port'] . $endpoint . '?' . $query);
    }
    $headers = [
        'Authorization: cpanel ' . $credentials['username'] . ':' . $credentials['api_token'],
        'Accept: application/json',
    ];
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 300,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT => 'DCKDEV-Deploy/1.0',
    ]);
    $caFile = realpath(PROJECT_ROOT . '/private/cacert.pem');
    if ($caFile !== false) {
        curl_setopt($curl, CURLOPT_CAINFO, $caFile);
    }
    if ($files !== []) {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $files);
    } elseif ($params !== []) {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($params, '', '&', PHP_QUERY_RFC3986));
    }
    $body = curl_exec($curl);
    $error = curl_error($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    if ($body === false) {
        throw new RuntimeException('Requête cPanel impossible : ' . $error);
    }
    $decoded = json_decode((string)$body, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Réponse cPanel invalide (HTTP ' . $status . ').');
    }
    if ($requireUapiStatus && (int)($decoded['status'] ?? 0) !== 1) {
        $errors = $decoded['errors'] ?? [];
        $message = is_array($errors) ? implode(' ; ', array_map('strval', $errors)) : (string)$errors;
        throw new RuntimeException('API cPanel : ' . ($message ?: 'échec de la requête'));
    }
    return $decoded;
}

function uapi(array $credentials, string $module, string $function, array $params = [], array $files = []): array
{
    return cpanelRequest($credentials, '/execute/' . $module . '/' . $function, $params, $files);
}

function api2(array $credentials, string $module, string $function, array $params = []): array
{
    $query = array_merge([
        'cpanel_jsonapi_user' => $credentials['username'],
        'cpanel_jsonapi_apiversion' => '2',
        'cpanel_jsonapi_module' => $module,
        'cpanel_jsonapi_func' => $function,
    ], $params);
    $decoded = cpanelRequest($credentials, '/json-api/cpanel', $query, [], false);
    $result = $decoded['cpanelresult'] ?? null;
    $ok = is_array($result) && (int)($result['event']['result'] ?? $result['result'] ?? 0) === 1;
    if (!$ok) {
        $reason = is_array($result) ? (string)($result['reason'] ?? 'échec API 2') : 'réponse API 2 invalide';
        $detail = is_array($result) ? json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
        throw new RuntimeException('API 2 : ' . $reason . ($detail !== '' ? ' | ' . $detail : ''));
    }
    return $result;
}

function collectDomainEntries(mixed $value, array &$entries): void
{
    if (!is_array($value)) {
        return;
    }
    if (isset($value['domain']) && isset($value['documentroot'])) {
        $entries[] = $value;
        return;
    }
    foreach ($value as $child) {
        collectDomainEntries($child, $entries);
    }
}

function resolveDomain(array $credentials): array
{
    $domains = uapi($credentials, 'DomainInfo', 'domains_data', ['format' => 'list', 'hide_temporary_domains' => 0]);
    $entries = [];
    collectDomainEntries($domains['data'] ?? [], $entries);
    $domain = null;
    $home = '/home/' . $credentials['username'];
    foreach ($entries as $entry) {
        $name = strtolower((string)($entry['domain'] ?? ''));
        if ($name === 'dckdev.com' || $name === 'www.dckdev.com') {
            $domain = $entry;
            break;
        }
    }
    if ($domain === null && $entries !== []) {
        $domain = $entries[0];
    }
    $resolvedRoot = $domain !== null ? (string)($domain['documentroot'] ?? '') : '';
    $documentRoot = $resolvedRoot !== ''
        ? $resolvedRoot
        : ($credentials['document_root'] !== '' ? $credentials['document_root'] : ($home . '/public_html'));
    if ($domain !== null && isset($domain['homedir']) && $domain['homedir'] !== '') {
        $home = (string)$domain['homedir'];
    } elseif ($credentials['document_root'] !== '' && preg_match('#^(/home/[^/]+)/#', $credentials['document_root'], $matches) === 1) {
        $home = $matches[1];
    }
    return ['document_root' => $documentRoot, 'homedir' => $home, 'domain' => (string)($domain['domain'] ?? '')];
}

function relativeFromHome(string $path, string $home): string
{
    $path = rtrim($path, '/');
    $home = rtrim($home, '/');
    if (str_starts_with($path . '/', $home . '/')) {
        return ltrim(substr($path, strlen($home)), '/');
    }
    return $path;
}

function buildReleaseZip(string $destination): string
{
    $excludedDirectories = ['.git', '.verify', '.playwright-cli', 'ad', 'docs', 'tests', 'scripts', 'release', 'private/data'];
    $excludedFiles = [
        'code.txt',
        'README-DEPLOYMENT.md',
        'references/Coffee scroll 3D.zip',
        'references/application_mobile.html',
    ];
    $root = realpath(PROJECT_ROOT);
    if ($root === false) {
        throw new RuntimeException('Racine du projet introuvable.');
    }
    $zip = new ZipArchive();
    if ($zip->open($destination, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Impossible de créer l’archive de release.');
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            static function (SplFileInfo $file) use ($root, $excludedDirectories): bool {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                $top = explode('/', $relative, 2)[0];
                if ($file->isDir() && in_array($top, $excludedDirectories, true)) {
                    return false;
                }
                if ($file->isDir() && $relative === 'private/data') {
                    return false;
                }
                return true;
            }
        ),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    foreach ($iterator as $file) {
        if (!$file instanceof SplFileInfo || !$file->isFile()) {
            continue;
        }
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        if (in_array($relative, $excludedFiles, true) || preg_match('/^video_\d+\.mp4$/i', $relative) === 1 || preg_match('/^gemini-code-.*\.html$/i', $relative) === 1) {
            continue;
        }
        $zip->addFile($file->getPathname(), $relative);
    }
    $zip->close();
    return $destination;
}

function createStagingDirectory(array $credentials, string $name, string $home): void
{
    uapi($credentials, 'Fileman', 'mkdir', ['name' => $name, 'path' => $home, 'permissions' => '0700']);
}

function filemanCompress(array $credentials, string $source, string $destination, string $type): array
{
    try {
        return uapi($credentials, 'Fileman', 'compress_files', [
            'source-1' => $source,
            'destination' => $destination,
            'type' => $type,
        ]);
    } catch (Throwable $error) {
        if (!str_contains($error->getMessage(), 'compress_files')) {
            throw $error;
        }
        return api2($credentials, 'Fileman', 'fileop', [
            'op' => 'compress',
            'sourcefiles' => $source,
            'destfiles' => $destination,
            'metadata' => $type,
            'doubledecode' => '1',
        ]);
    }
}

function filemanExtract(array $credentials, string $source, string $destination): array
{
    try {
        return uapi($credentials, 'Fileman', 'extract_file', [
            'source' => $source,
            'destination' => $destination,
            'ignore_unicode_names' => 0,
        ]);
    } catch (Throwable $error) {
        if (!str_contains($error->getMessage(), 'extract_file')) {
            throw $error;
        }
        return api2($credentials, 'Fileman', 'fileop', [
            'op' => 'extract',
            'sourcefiles' => $source,
            'destfiles' => $destination,
            'doubledecode' => '1',
        ]);
    }
}

function filemanDelete(array $credentials, string $path): array
{
    try {
        return uapi($credentials, 'Fileman', 'delete_file', ['path' => $path]);
    } catch (Throwable $error) {
        if (!str_contains($error->getMessage(), 'delete_file')) {
            throw $error;
        }
        return api2($credentials, 'Fileman', 'fileop', [
            'op' => 'trash',
            'sourcefiles' => $path,
            'doubledecode' => '1',
        ]);
    }
}

function setPermissionsLoose(array $credentials, string $path, string $permissions): void
{
    try {
        uapi($credentials, 'Fileman', 'set_permissions', ['path' => $path, 'permissions' => $permissions]);
    } catch (Throwable $error) {
        try {
            api2($credentials, 'Fileman', 'fileop', ['op' => 'chmod', 'sourcefiles' => $path, 'metadata' => $permissions, 'doubledecode' => '1']);
        } catch (Throwable $fallbackError) {
            fwrite(STDERR, 'chmod ' . $path . ' (' . $permissions . ') : ' . $fallbackError->getMessage() . "\n");
        }
    }
}

function loadCredentialOrFail(array $args): array
{
    $credentials = loadCredentials(credentialsPath($args));
    return $credentials;
}

function listDocumentEntries(array $credentials, string $relativeDocumentRoot): array
{
    $listing = uapi($credentials, 'Fileman', 'list_files', ['dir' => $relativeDocumentRoot, 'include_permissions' => 1]);
    return is_array($listing['data'] ?? null) ? $listing['data'] : [];
}

function commandPreflight(array $args): int
{
    $credentials = loadCredentialOrFail($args);
    $domains = resolveDomain($credentials);
    echo "cPanel : {$credentials['host']}:" . $credentials['port'] . " ({$credentials['username']})\n";
    echo 'Domaine : ' . ($domains['domain'] ?: 'non détecté') . "\n";
    echo 'Document root : ' . $domains['document_root'] . "\n";
    echo 'Home : ' . $domains['homedir'] . "\n";
    $files = listDocumentEntries($credentials, relativeFromHome($domains['document_root'], $domains['homedir']));
    echo 'Fichiers/dossiers dans public_html : ' . count($files) . "\n";
    foreach (array_slice($files, 0, 50) as $entry) {
        if (is_array($entry) && isset($entry['file'])) {
            $details = [];
            if (isset($entry['type'])) {
                $details[] = (string)$entry['type'];
            }
            if (isset($entry['size'])) {
                $details[] = (string)$entry['size'];
            }
            echo '  - ' . (string)$entry['file'] . ($details !== [] ? ' (' . implode(', ', $details) . ')' : '') . "\n";
        }
    }
    return 0;
}

function commandRead(array $args): int
{
    $credentials = loadCredentialOrFail($args);
    $path = (string)($args['path'] ?? '');
    if ($path === '') {
        throw new RuntimeException('Utilise --path=public_html/index.php');
    }
    $dir = isset($args['dir']) ? (string)$args['dir'] : str_replace('\\', '/', dirname($path));
    $file = basename($path);
    $result = uapi($credentials, 'Fileman', 'get_file_content', [
        'dir' => $dir === '.' && !isset($args['dir']) ? 'public_html' : $dir,
        'file' => $file,
        'to_charset' => 'utf-8',
        'update_html_document_encoding' => 0,
    ]);
    echo (string)($result['data']['content'] ?? '');
    return 0;
}

function commandList(array $args): int
{
    $credentials = loadCredentialOrFail($args);
    $path = (string)($args['path'] ?? 'public_html');
    $result = uapi($credentials, 'Fileman', 'list_files', ['dir' => $path, 'include_permissions' => 1]);
    foreach (($result['data'] ?? []) as $entry) {
        if (is_array($entry) && isset($entry['file'])) {
            echo (string)$entry['file'];
            if (isset($entry['type'])) echo ' [' . $entry['type'] . ']';
            if (isset($entry['size'])) echo ' ' . $entry['size'];
            echo "\n";
        }
    }
    return 0;
}

function commandDomains(array $args): int
{
    $credentials = loadCredentialOrFail($args);
    $response = uapi($credentials, 'DomainInfo', 'domains_data', ['format' => 'list', 'hide_temporary_domains' => 0]);
    echo json_encode($response['data'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    return 0;
}

function commandApps(array $args): int
{
    $credentials = loadCredentialOrFail($args);
    foreach ([['PassengerApps', 'list_applications'], ['WebApp', 'list']] as [$module, $function]) {
        echo "--- {$module}::{$function} ---\n";
        try {
            $response = uapi($credentials, $module, $function);
            echo json_encode($response['data'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        } catch (Throwable $error) {
            echo 'Erreur : ' . $error->getMessage() . "\n";
        }
    }
    return 0;
}

function commandDelete(array $args): int
{
    $credentials = loadCredentialOrFail($args);
    $path = (string)($args['path'] ?? '');
    if ($path === '') {
        throw new RuntimeException('Utilise --path=chemin');
    }
    filemanDelete($credentials, $path);
    echo "Supprimé : {$path}\n";
    return 0;
}

function commandPut(array $args): int
{
    $credentials = loadCredentialOrFail($args);
    $local = (string)($args['local'] ?? '');
    $remote = (string)($args['remote'] ?? '');
    if ($local === '' || $remote === '' || !is_file($local)) {
        throw new RuntimeException('Utilise --local=chemin --remote=public_html/fichier');
    }
    $upload = uapi($credentials, 'Fileman', 'upload_files', [
        'dir' => dirname($remote),
        'overwrite' => 1,
    ], [
        'file-0' => new CURLFile($local, 'application/octet-stream', basename($remote)),
    ]);
    echo 'Upload : ' . (($upload['status'] ?? 0) ? 'OK' : 'échec') . "\n";
    return 0;
}

function commandBuild(array $args): int
{
    $releaseDir = PROJECT_ROOT . '/.verify/release';
    if (!is_dir($releaseDir)) {
        mkdir($releaseDir, 0775, true);
    }
    $destination = $releaseDir . '/dckdev-release-' . date('Ymd-His') . '.zip';
    buildReleaseZip($destination);
    echo 'Release : ' . $destination . ' (' . number_format(filesize($destination) / 1048576, 2) . " Mo)\n";
    return 0;
}

function commandDeploy(array $args): int
{
    $credentials = loadCredentialOrFail($args);
    $domains = resolveDomain($credentials);
    $documentRoot = $domains['document_root'];
    $home = $domains['homedir'];
    $relativeDocumentRoot = relativeFromHome($documentRoot, $home);
    $timestamp = date('Ymd-His');
    $existingEntries = listDocumentEntries($credentials, $relativeDocumentRoot);

    if ($existingEntries === []) {
        echo "public_html est vide : aucune sauvegarde nécessaire.\n";
    } elseif (empty($args['skip-backup'])) {
        $backup = 'backups/dckdev-pre-deploy-' . $timestamp . '.tar.gz';
        echo 'Sauvegarde de ' . $documentRoot . ' vers ' . $backup . "…\n";
        filemanCompress($credentials, $relativeDocumentRoot, $backup, 'tar.gz');
        echo "Sauvegarde créée.\n";
    }

    $releaseDir = PROJECT_ROOT . '/.verify/release';
    if (!is_dir($releaseDir)) {
        mkdir($releaseDir, 0775, true);
    }
    $release = $releaseDir . '/dckdev-release-' . $timestamp . '.zip';
    buildReleaseZip($release);
    $zipName = 'dckdev-release-' . $timestamp . '.zip';

    echo "Envoi de l’archive…\n";
    $upload = uapi($credentials, 'Fileman', 'upload_files', ['dir' => $home, 'overwrite' => 1], [
        'file-0' => new CURLFile($release, 'application/zip', $zipName),
    ]);
    if (!($upload['status'] ?? 0)) {
        throw new RuntimeException('Upload cPanel échoué.');
    }

    echo "Extraction dans {$relativeDocumentRoot}…\n";
    filemanExtract($credentials, $zipName, $relativeDocumentRoot);

    $privateBase = $relativeDocumentRoot . '/private';
    setPermissionsLoose($credentials, $privateBase, '0750');
    setPermissionsLoose($credentials, $privateBase . '/config.php', '0600');
    setPermissionsLoose($credentials, $privateBase . '/cacert.pem', '0600');
    setPermissionsLoose($credentials, $privateBase . '/telegram-profile.jpg', '0600');
    setPermissionsLoose($credentials, $privateBase . '/.htaccess', '0644');

    try {
        filemanDelete($credentials, $zipName);
    } catch (Throwable $error) {
        fwrite(STDERR, 'Nettoyage archive : ' . $error->getMessage() . "\n");
    }
    echo "Déploiement terminé dans {$documentRoot}.\n";
    return 0;
}

function commandCronList(array $args): int
{
    $credentials = loadCredentialOrFail($args);
    $existing = api2($credentials, 'Cron', 'listcron');
    foreach (($existing['data'] ?? []) as $row) {
        if (is_array($row) && isset($row['command'])) {
            echo (string)$row['command'] . "\n";
        }
    }
    return 0;
}

function commandCron(array $args): int
{
    $credentials = loadCredentialOrFail($args);
    $domains = resolveDomain($credentials);
    $documentRoot = $domains['document_root'];
    $home = $domains['homedir'];
    $lines = [
        ['minute' => '5', 'hour' => '*', 'day' => '*', 'month' => '*', 'weekday' => '*', 'command' => '/usr/local/bin/php ' . $documentRoot . '/api/follow-up.php > ' . $home . '/dckdev-followup.log 2>&1'],
        ['minute' => '15', 'hour' => '3', 'day' => '*', 'month' => '*', 'weekday' => '*', 'command' => '/usr/local/bin/php ' . $documentRoot . '/api/purge-expired.php > ' . $home . '/dckdev-purge.log 2>&1'],
        ['minute' => '30', 'hour' => '8', 'day' => '*', 'month' => '*', 'weekday' => '*', 'command' => '/usr/local/bin/php ' . $documentRoot . '/api/telegram-report.php > ' . $home . '/dckdev-telegram-report.log 2>&1'],
    ];
    $existing = api2($credentials, 'Cron', 'listcron');
    $existingCommands = [];
    foreach (($existing['data'] ?? []) as $row) {
        if (is_array($row) && isset($row['command'])) {
            $existingCommands[] = (string)$row['command'];
        }
    }
    foreach ($lines as $line) {
        if (in_array($line['command'], $existingCommands, true)) {
            echo 'Déjà présente : ' . $line['command'] . "\n";
            continue;
        }
        api2($credentials, 'Cron', 'add_line', $line);
        echo 'Ajoutée : ' . $line['command'] . "\n";
    }
    return 0;
}

function main(array $argv): int
{
    $args = cliArgs($argv);
    $command = $args['_'][0] ?? 'help';
    try {
        if ($command === 'preflight') return commandPreflight($args);
        if ($command === 'domains') return commandDomains($args);
        if ($command === 'apps') return commandApps($args);
        if ($command === 'read') return commandRead($args);
        if ($command === 'list') return commandList($args);
        if ($command === 'put') return commandPut($args);
        if ($command === 'delete') return commandDelete($args);
        if ($command === 'build') return commandBuild($args);
        if ($command === 'deploy') return commandDeploy($args);
        if ($command === 'cron') return commandCron($args);
        if ($command === 'cronlist') return commandCronList($args);
    } catch (Throwable $error) {
        fwrite(STDERR, 'Erreur : ' . $error->getMessage() . "\n");
        return 1;
    }
    echo "Commandes : preflight, domains, apps, read, list, put, delete, build, deploy, cron, cronlist\n";
    return 0;
}

exit(main($argv));
