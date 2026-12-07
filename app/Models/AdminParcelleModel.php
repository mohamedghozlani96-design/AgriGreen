<?php
declare(strict_types=1);
/** Supervision POO des entités liées, avec des jointures explicites. */
final class AdminParcelleModel
{
    public function __construct(private PDO $db) {}

    public function owners(): array
    {
        return $this->db->query("SELECT id,username,email FROM users WHERE role='user' ORDER BY username")->fetchAll();
    }

    public function parcelles(): array
    {
        return $this->db->query("SELECT p.*,u.username AS proprietaire,u.email AS email_proprietaire,
            (SELECT COUNT(*) FROM cultures c WHERE c.parcelle_id=p.id AND c.archived_at IS NULL) AS nb_cultures,
            (SELECT COALESCE(SUM(c.superficie),0) FROM cultures c WHERE c.parcelle_id=p.id AND c.archived_at IS NULL) AS surface_occupee
            FROM parcelles p JOIN users u ON u.id=p.proprietaire_id ORDER BY p.id DESC")->fetchAll();
    }

    public function cultures(): array
    {
        return $this->db->query("SELECT c.*,p.nom AS parcelle,p.superficie AS surface_parcelle,
            p.archived_at AS parcelle_archivee,u.username AS proprietaire,u.id AS proprietaire_id
            FROM cultures c JOIN parcelles p ON p.id=c.parcelle_id
            JOIN users u ON u.id=p.proprietaire_id ORDER BY c.id DESC")->fetchAll();
    }

    /** L'administration ne fait jamais confiance à un propriétaire soumis par un formulaire pour une édition. */
    public function change(string $table, string $action, int $id, array $data, int $requestedOwner = 0): void
    {
        if (!in_array($table, ['parcelles','cultures'], true) ||
            !in_array($action, ['create','update','archive','restore','delete','delete-active'], true)) {
            throw new DomainException('Action ou entité inconnue.');
        }
        if ($action === 'create') {
            if ($table === 'parcelles') {
                $statement = $this->db->prepare("SELECT id FROM users WHERE id=? AND role='user'");
                $statement->execute([$requestedOwner]);
                $owner = (int)$statement->fetchColumn();
            } else {
                $statement = $this->db->prepare('SELECT proprietaire_id FROM parcelles WHERE id=? AND archived_at IS NULL');
                $statement->execute([$data['parcelle_id'] ?? 0]);
                $owner = (int)$statement->fetchColumn();
            }
        } else {
            if ($id < 1) throw new DomainException('Identifiant invalide.');
            $statement = $this->db->prepare($table === 'parcelles'
                ? 'SELECT proprietaire_id FROM parcelles WHERE id=?'
                : 'SELECT p.proprietaire_id FROM cultures c JOIN parcelles p ON p.id=c.parcelle_id WHERE c.id=?');
            $statement->execute([$id]);
            $owner = (int)$statement->fetchColumn();
        }
        if ($owner < 1) throw new DomainException('Agriculteur ou enregistrement introuvable.');
        (new ParcelleModel($this->db))->change($table, $action, $id, $owner, $data);
    }
}
