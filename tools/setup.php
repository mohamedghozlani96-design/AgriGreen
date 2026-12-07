<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $install = ($argv[1] ?? '') === 'install';
    $defaultDatabase = !getenv('AGRIGREEN_DSN') || str_starts_with(getenv('AGRIGREEN_DSN'), 'sqlite:');
    if ($install && $defaultDatabase) {
        try {
            $db = database();
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1049) {
                throw $error;
            }
            Database::connect('mysql:host=127.0.0.1;port=3306;charset=utf8mb4')->exec(
                'CREATE DATABASE IF NOT EXISTS agrigreen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
            );
        }
    }
    $db = database();
    if (($argv[1] ?? '') === 'admin') {
        if (!isset($argv[2])) {
            echo 'E-mail du compte à promouvoir : ';
        }
        $email = trim($argv[2] ?? (string) fgets(STDIN));
        $query = $db->prepare("UPDATE users SET role = 'admin', session_version = session_version + 1 WHERE email = ? AND role <> 'admin'");
        $query->execute([$email]);
        if (!$query->rowCount()) {
            throw new RuntimeException('Compte introuvable ou déjà administrateur.');
        }
        echo "Rôle administrateur activé. Reconnectez-vous.\n";
    } elseif (($argv[1] ?? '') === 'parcelles') {
        $db->exec(file_get_contents(dirname(__DIR__) . '/docs/parcelles-media.sql'));
        require_once __DIR__ . '/migrate-crop-library.php';
        migrateCropLibrary($db);
        echo "Fiches de parcelles et cultures prêtes.\n";
    } elseif (($argv[1] ?? '') === 'install') {
        foreach (['users.sql', 'module-a.sql', 'modules-equipe.sql'] as $file) {
            $db->exec(file_get_contents(dirname(__DIR__) . '/docs/' . $file));
        }
        require_once __DIR__ . '/migrate-suivi2.php';
        migrateSuivi2($db);
        require_once __DIR__ . '/migrate-budget.php';
        migrateBudget($db);
        $db->exec(file_get_contents(dirname(__DIR__) . '/docs/parcelles-media.sql'));
        require_once __DIR__ . '/migrate-crop-library.php';
        migrateCropLibrary($db);
        $db->query('SELECT id, username, email, password, role, session_version FROM users LIMIT 0');
        $source = dirname(__DIR__, 2) . '/.agrigreen-local/validation.sqlite';
        if ($defaultDatabase && is_file($source)) {
            require_once __DIR__ . '/import-legacy.php';
            importLegacy($db, $source);
        }
        echo "Base AgriGreen prête.\n";
    } else {
        throw new RuntimeException('Utilisez install, parcelles ou admin.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
