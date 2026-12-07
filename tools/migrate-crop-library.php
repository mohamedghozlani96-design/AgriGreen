<?php
declare(strict_types=1);

function migrateCropLibrary(PDO $db): void
{
    $type = $db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'culture_presentation' AND COLUMN_NAME = 'illustration'")
        ->fetchColumn();
    if ($type === "enum('olivier','ble')") {
        $db->exec("ALTER TABLE culture_presentation
            MODIFY illustration ENUM('olivier','ble','tomate','piment','laitue') NULL");
    }
}
