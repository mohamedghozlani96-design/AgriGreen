<?php
declare(strict_types=1);

// Called by the CLI installer only. The source database is never modified.
function importLegacy(PDO $db, string $path): void
{
    $name = 'validation-sqlite-v1';
    $db->exec('CREATE TABLE IF NOT EXISTS agrigreen_migrations (name VARCHAR(80) PRIMARY KEY, applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
    $db->beginTransaction();
    try {
        $check = $db->prepare('SELECT name FROM agrigreen_migrations WHERE name = ? FOR UPDATE');
        $check->execute([$name]);
        if ($check->fetchColumn()) {
            $db->commit();
            return;
        }
        $source = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $source->exec('PRAGMA query_only = ON');
        $source->beginTransaction();
        $tables = [
            'users' => ['id, username, email, password, role, created_at, session_version',
                        "id, name, email, password_hash, CASE role WHEN 'agriculteur' THEN 'user' ELSE role END, created_at, session_version"],
            'parcelles' => ['id, proprietaire_id, nom, superficie, localisation, archived_at'],
            'cultures' => ['id, parcelle_id, nom, superficie, plantation, archived_at'],
        ];
        foreach ($tables as $table => $columns) {
            if ($db->query("SELECT id FROM $table LIMIT 1 FOR UPDATE")->fetchColumn() !== false) {
                throw new RuntimeException("Import interrompu : la table MySQL $table contient déjà des données.");
            }
            $fields = $columns[0];
            $rows = $source->query('SELECT ' . ($columns[1] ?? $fields) . " FROM $table ORDER BY id");
            $params = implode(', ', array_fill(0, count(explode(',', $fields)), '?'));
            $insert = $db->prepare("INSERT INTO $table ($fields) VALUES ($params)");
            while ($row = $rows->fetch(PDO::FETCH_NUM)) {
                $insert->execute($row);
            }
        }
        $source->commit();
        $db->prepare('INSERT INTO agrigreen_migrations (name) VALUES (?)')->execute([$name]);
        $db->commit();
        echo "Transfert des utilisateurs, parcelles et cultures terminé.\\n";
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}
