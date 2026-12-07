<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        $dsn = getenv('AGRIGREEN_DSN') ?: '';
        // Older Windows launchers may still export the retired local-file setting.
        if ($dsn === '' || str_starts_with($dsn, 'sqlite:')) {
            $dsn = 'mysql:host=127.0.0.1;port=3306;dbname=agrigreen;charset=utf8mb4';
        }
        if (!str_starts_with($dsn, 'mysql:')) {
            throw new RuntimeException('AgriGreen requiert PDO MySQL.');
        }
        if (self::$connection === null) {
            self::$connection = self::connect($dsn);
            self::ensureSchema(self::$connection);
        }
        return self::$connection;
    }

    /**
     * Répare automatiquement une base locale ancienne (Dépenses -> Catégories).
     * Idempotent, silencieux si les tables n'existent pas encore (avant install),
     * et ne bloque jamais le site si l'utilisateur MySQL n'a pas le droit ALTER.
     */
    private static function ensureSchema(PDO $db): void
    {
        try {
            $flags = $db->query("SELECT
                (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='depenses') AS depenses,
                (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='depense_categories') AS categories,
                (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='depenses' AND column_name='categorie_id') AS categorie_id,
                (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='depense_budgets') AS budgets,
                (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='depense_budgets_utilisateurs') AS user_budgets,
                (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='notifications') AS notifications,
                (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='budget_notification_states') AS notification_states")->fetch();
            if (!(int) $flags['depenses']) {
                return; // base pas encore installée : tools/setup.php install s'en charge
            }
            if (!(int) $flags['categories'] || !(int) $flags['categorie_id']) {
                $db->exec('CREATE TABLE IF NOT EXISTS depense_categories (
                    id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(80) NOT NULL UNIQUE,
                    description VARCHAR(250) NOT NULL DEFAULT \'\'
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
                if (!function_exists('migrateSuivi2')) {
                    require_once dirname(__DIR__) . '/tools/migrate-suivi2.php';
                }
                migrateSuivi2($db);
            }
            if (!(int) $flags['budgets'] || !(int) $flags['user_budgets'] || !(int) $flags['notifications'] || !(int) $flags['notification_states']) {
                if (!function_exists('migrateBudget')) {
                    require_once dirname(__DIR__) . '/tools/migrate-budget.php';
                }
                migrateBudget($db);
            }
        } catch (Throwable $error) {
            error_log('AgriGreen auto-migration: ' . $error->getMessage());
        }
    }

    public static function connect(string $dsn): PDO
    {
        return new PDO($dsn, getenv('AGRIGREEN_DB_USER') ?: 'root', getenv('AGRIGREEN_DB_PASSWORD') ?: '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}

function database(): PDO
{
    return Database::getConnection();
}
