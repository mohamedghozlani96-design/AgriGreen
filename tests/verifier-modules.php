<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/config/database.php';
$tables = ['users','parcelles','cultures','depenses','irrigation_plans','arrosages','equipements',
    'maintenances','residu_annonces','residu_demandes','articles','depense_categories'];
try {
    $db = database();
    foreach ($tables as $table) {
        $db->query('SELECT 1 FROM `' . $table . '` LIMIT 0');
        echo "OK : $table\n";
    }
    echo "Toutes les tables requises sont présentes.\n";
} catch (PDOException $error) {
    fwrite(STDERR, "Échec de la connexion ou table manquante : " . $error->getMessage() . "\n");
    exit(1);
}
