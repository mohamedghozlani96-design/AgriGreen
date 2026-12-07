<?php
declare(strict_types=1);
/** Install idempotent de la liaison Dépenses -> Catégories, sans effacer les lignes. */
function migrateSuivi2(PDO $db): void
{
    $db->exec("INSERT IGNORE INTO depense_categories(nom,description) VALUES
    ('Carburant','Carburants et déplacements'),('Semences','Achats de semences'),
    ('Engrais','Fertilisation'),('Irrigation','Eau et énergie'),
    ('Équipements','Matériel agricole'),('Autres','Dépenses diverses')");
    $check = $db->query("SELECT COUNT(*) FROM information_schema.columns
       WHERE table_schema=DATABASE() AND table_name='depenses' AND column_name='categorie_id'");
    if (!(int)$check->fetchColumn()) {
        $db->exec('ALTER TABLE depenses ADD COLUMN categorie_id INT NULL');
    }
    // Préserver les anciennes dépenses, y compris catégories libres historiques.
    $db->exec('UPDATE depenses d JOIN depense_categories c ON c.nom=d.categorie
               SET d.categorie_id=c.id WHERE d.categorie_id IS NULL');
    $check = $db->query("SELECT COUNT(*) FROM information_schema.key_column_usage
       WHERE table_schema=DATABASE() AND table_name='depenses'
         AND column_name='categorie_id' AND referenced_table_name='depense_categories'");
    if (!(int)$check->fetchColumn()) {
        $db->exec('ALTER TABLE depenses ADD CONSTRAINT fk_depenses_categorie_id
                   FOREIGN KEY(categorie_id) REFERENCES depense_categories(id) ON DELETE RESTRICT');
    }
}
