<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

function beginSession(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'path' => '/']);
    session_name('agrigreen_mysql_session');
    useWritableSessionPath();
    session_start();
    if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] >= 1800) {
        clearIdentity();
    }
    $_SESSION['last_seen'] = time();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

/** Si le dossier de sessions configuré n'existe pas ou n'est pas inscriptible, en utiliser un valide. */
function useWritableSessionPath(): void
{
    $configured = session_save_path();
    $parts = explode(';', $configured);
    $current = end($parts);
    if ($current !== '' && is_dir($current) && is_writable($current)) {
        return;
    }
    $dir = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'agrigreen-sessions';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    if (is_dir($dir) && is_writable($dir)) {
        session_save_path($dir);
    }
}

function clearIdentity(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function redirectPage(string $page): never
{
    header('Location: ' . route($page), true, 303);
    exit;
}

function currentAccount(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $account = (new UserController(database()))->byId((int) $_SESSION['user_id']);
    if (!$account || (int) $account['session_version'] !== ($_SESSION['session_version'] ?? null)) {
        clearIdentity();
        return null;
    }
    return $account;
}

function stopPage(int $status, string $message): never
{
    http_response_code($status);
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>AgriGreen</title><main><h1>AgriGreen</h1><p>'
        . e($message) . '</p><a href="' . route('accueil') . '">Accueil</a></main></html>';
    exit;
}
