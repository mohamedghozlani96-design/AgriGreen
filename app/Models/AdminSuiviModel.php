<?php
declare(strict_types=1);
/** Tableaux Back Office de suivi global : requêtes PDO explicites avec JOIN. */
final class AdminSuiviModel
{
    public function __construct(private PDO $db) {}
    public function all(): array
    {
        $queries = [
            'depenses' => "SELECT d.id,d.date_depense,d.montant,COALESCE(c.nom,d.categorie) AS libelle,
                u.username AS proprietaire FROM depenses d
                JOIN users u ON u.id=d.user_id
                LEFT JOIN depense_categories c ON c.id=d.categorie_id ORDER BY d.id DESC LIMIT 100",
            'irrigation' => "SELECT i.id,i.nom AS libelle,i.statut,p.nom AS parcelle,u.username AS proprietaire,
                (SELECT COUNT(*) FROM arrosages a WHERE a.plan_id=i.id) AS enfants
                FROM irrigation_plans i JOIN users u ON u.id=i.user_id
                JOIN parcelles p ON p.id=i.parcelle_id ORDER BY i.id DESC LIMIT 100",
            'equipements' => "SELECT e.id,e.nom AS libelle,e.etat,u.username AS proprietaire,
                (SELECT COUNT(*) FROM maintenances m WHERE m.equipement_id=e.id) AS enfants
                FROM equipements e JOIN users u ON u.id=e.user_id ORDER BY e.id DESC LIMIT 100",
            'residus' => "SELECT r.id,r.titre AS libelle,r.statut,u.username AS proprietaire,
                (SELECT COUNT(*) FROM residu_demandes d WHERE d.annonce_id=r.id) AS enfants
                FROM residu_annonces r JOIN users u ON u.id=r.user_id ORDER BY r.id DESC LIMIT 100",
        ];
        $result = [];
        foreach ($queries as $module => $sql) $result[$module]=$this->db->query($sql)->fetchAll();
        return $result;
    }
}
