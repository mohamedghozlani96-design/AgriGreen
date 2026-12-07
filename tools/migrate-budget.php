<?php
declare(strict_types=1);
/** Installation idempotente des tables de budgets Back Office et Front Office. */
function migrateBudget(PDO $db): void
{
    foreach (['budget-depenses.sql', 'budget-utilisateurs.sql', 'notifications.sql'] as $file) {
        $sql = file_get_contents(dirname(__DIR__) . '/docs/' . $file);
        if ($sql === false) {
            throw new RuntimeException('docs/' . $file . ' introuvable.');
        }
        $db->exec($sql);
    }
}
