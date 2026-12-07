<?php
declare(strict_types=1);

/**
 * Accès aux données du budget mensuel et des statistiques de dépenses (PDO, requêtes préparées).
 * Aucune valeur calculée n'est stockée : tout est agrégé en SQL à partir de `depenses`,
 * ce qui garantit des chiffres à jour après chaque ajout / modification / suppression.
 */
final class BudgetModel
{
    public function __construct(private PDO $db) {}

    private static function bounds(int $year, int $month): array
    {
        $start = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        return [$start->format('Y-m-d'), $start->modify('+1 month')->format('Y-m-d')];
    }

    public function find(int $year, int $month): ?array
    {
        $q = $this->db->prepare('SELECT id, annee, mois, montant, seuil_alerte, seuil_critique, updated_at
            FROM depense_budgets WHERE annee = ? AND mois = ?');
        $q->execute([$year, $month]);
        return $q->fetch() ?: null;
    }

    /** Budget mensuel privé à un agriculteur. */
    public function findForUser(int $year, int $month, int $userId): ?array
    {
        $q = $this->db->prepare('SELECT id, annee, mois, montant, seuil_alerte, seuil_critique, updated_at
            FROM depense_budgets_utilisateurs WHERE user_id = ? AND annee = ? AND mois = ?');
        $q->execute([$userId, $year, $month]);
        return $q->fetch() ?: null;
    }

    public function saveForUser(array $data, int $userId): string
    {
        $existing = $this->findForUser((int)$data['annee'], (int)$data['mois'], $userId);
        $q = $this->db->prepare('INSERT INTO depense_budgets_utilisateurs
            (user_id, annee, mois, montant, seuil_alerte, seuil_critique) VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE montant = VALUES(montant), seuil_alerte = VALUES(seuil_alerte), seuil_critique = VALUES(seuil_critique)');
        $q->execute([$userId, $data['annee'], $data['mois'], $data['montant'], $data['seuil_alerte'], $data['seuil_critique']]);
        return $existing ? 'updated' : 'created';
    }

    public function monthTotalForUser(int $year, int $month, int $userId): array
    {
        [$from, $to] = self::bounds($year, $month);
        $q = $this->db->prepare('SELECT COALESCE(SUM(montant), 0) AS total, COUNT(*) AS n
            FROM depenses WHERE user_id = ? AND date_depense >= ? AND date_depense < ?');
        $q->execute([$userId, $from, $to]);
        $row = $q->fetch();
        return ['total' => (string)$row['total'], 'count' => (int)$row['n']];
    }

    public function overviewForUser(int $userId): array
    {
        $q = $this->db->prepare("SELECT COALESCE(SUM(montant), 0) AS total, COUNT(*) AS n,
            COUNT(DISTINCT DATE_FORMAT(date_depense, '%Y-%m')) AS months FROM depenses WHERE user_id = ?");
        $q->execute([$userId]);
        $row = $q->fetch();
        return ['total' => (string)$row['total'], 'count' => (int)$row['n'], 'active_months' => (int)$row['months']];
    }

    public function topCategoryForUser(int $userId): ?array
    {
        $q = $this->db->prepare("SELECT COALESCE(c.nom, d.categorie, 'Sans catégorie') AS label, SUM(d.montant) AS total
            FROM depenses d LEFT JOIN depense_categories c ON c.id = d.categorie_id WHERE d.user_id = ?
            GROUP BY COALESCE(c.nom, d.categorie, 'Sans catégorie') ORDER BY total DESC, label ASC LIMIT 1");
        $q->execute([$userId]);
        $row = $q->fetch();
        return $row ? ['label' => (string)$row['label'], 'total' => (string)$row['total']] : null;
    }

    public function categoryBreakdownForUser(int $userId, ?int $year = null, ?int $month = null): array
    {
        $sql = "SELECT COALESCE(c.nom, d.categorie, 'Sans catégorie') AS label, SUM(d.montant) AS total
            FROM depenses d LEFT JOIN depense_categories c ON c.id = d.categorie_id WHERE d.user_id = ?";
        $params = [$userId];
        if ($year !== null && $month !== null) {
            [$from, $to] = self::bounds($year, $month);
            $sql .= ' AND d.date_depense >= ? AND d.date_depense < ?';
            array_push($params, $from, $to);
        }
        $sql .= " GROUP BY COALESCE(c.nom, d.categorie, 'Sans catégorie') ORDER BY total DESC, label ASC";
        $q = $this->db->prepare($sql);
        $q->execute($params);
        return array_map(static fn(array $r): array => ['label' => (string)$r['label'], 'total' => (float)$r['total']], $q->fetchAll());
    }

    public function evolutionForUser(int $endYear, int $endMonth, int $userId, int $months = 12): array
    {
        $end = new DateTimeImmutable(sprintf('%04d-%02d-01', $endYear, $endMonth));
        $start = $end->modify('-' . ($months - 1) . ' months');
        $q = $this->db->prepare("SELECT DATE_FORMAT(date_depense, '%Y-%m') AS ym, SUM(montant) AS total
            FROM depenses WHERE user_id = ? AND date_depense >= ? AND date_depense < ? GROUP BY ym");
        $q->execute([$userId, $start->format('Y-m-d'), $end->modify('+1 month')->format('Y-m-d')]);
        $totals = array_column($q->fetchAll(), 'total', 'ym');
        $b = $this->db->prepare('SELECT annee, mois, montant FROM depense_budgets_utilisateurs
            WHERE user_id = ? AND (annee * 100 + mois) BETWEEN ? AND ?');
        $b->execute([$userId, (int)$start->format('Ym'), (int)$end->format('Ym')]);
        $budgets = [];
        foreach ($b->fetchAll() as $row) $budgets[sprintf('%04d-%02d', $row['annee'], $row['mois'])] = (float)$row['montant'];
        $points = [];
        for ($i = 0; $i < $months; $i++) {
            $d = $start->modify("+$i months"); $key = $d->format('Y-m');
            $points[] = ['key'=>$key,'year'=>(int)$d->format('Y'),'month'=>(int)$d->format('n'),
                'total'=>(float)($totals[$key] ?? 0),'budget'=>$budgets[$key] ?? null];
        }
        return $points;
    }

    /** Crée ou modifie le budget d'un mois. @return string 'created'|'updated' */
    public function save(array $data, int $userId): string
    {
        $existing = $this->find((int)$data['annee'], (int)$data['mois']);
        if ($existing) {
            $q = $this->db->prepare('UPDATE depense_budgets SET montant = ?, seuil_alerte = ?, seuil_critique = ? WHERE id = ?');
            $q->execute([$data['montant'], $data['seuil_alerte'], $data['seuil_critique'], $existing['id']]);
            return 'updated';
        }
        $q = $this->db->prepare('INSERT INTO depense_budgets (annee, mois, montant, seuil_alerte, seuil_critique, created_by)
            VALUES (?, ?, ?, ?, ?, ?)');
        $q->execute([$data['annee'], $data['mois'], $data['montant'], $data['seuil_alerte'], $data['seuil_critique'], $userId]);
        return 'created';
    }

    /** @return array{total:string,count:int} dépenses d'un mois donné */
    public function monthTotal(int $year, int $month): array
    {
        [$from, $to] = self::bounds($year, $month);
        $q = $this->db->prepare('SELECT COALESCE(SUM(montant), 0) AS total, COUNT(*) AS n
            FROM depenses WHERE date_depense >= ? AND date_depense < ?');
        $q->execute([$from, $to]);
        $row = $q->fetch();
        return ['total' => (string)$row['total'], 'count' => (int)$row['n']];
    }

    /** @return array{total:string,count:int,active_months:int} indicateurs globaux */
    public function overview(): array
    {
        $row = $this->db->query("SELECT COALESCE(SUM(montant), 0) AS total, COUNT(*) AS n,
            COUNT(DISTINCT DATE_FORMAT(date_depense, '%Y-%m')) AS months FROM depenses")->fetch();
        return ['total' => (string)$row['total'], 'count' => (int)$row['n'], 'active_months' => (int)$row['months']];
    }

    /** Catégorie la plus coûteuse (global). Les anciennes dépenses sans catégorie_id gardent leur libellé libre. */
    public function topCategory(): ?array
    {
        $row = $this->db->query("SELECT COALESCE(c.nom, d.categorie, 'Sans catégorie') AS label, SUM(d.montant) AS total
            FROM depenses d LEFT JOIN depense_categories c ON c.id = d.categorie_id
            GROUP BY COALESCE(c.nom, d.categorie, 'Sans catégorie')
            ORDER BY total DESC, label ASC LIMIT 1")->fetch();
        return $row ? ['label' => (string)$row['label'], 'total' => (string)$row['total']] : null;
    }

    /**
     * Répartition par catégorie, sur un mois (year+month) ou sur toute la période (year = null).
     * @return list<array{label:string,total:float}>
     */
    public function categoryBreakdown(?int $year = null, ?int $month = null): array
    {
        $sql = "SELECT COALESCE(c.nom, d.categorie, 'Sans catégorie') AS label, SUM(d.montant) AS total
            FROM depenses d LEFT JOIN depense_categories c ON c.id = d.categorie_id";
        $params = [];
        if ($year !== null && $month !== null) {
            [$from, $to] = self::bounds($year, $month);
            $sql .= ' WHERE d.date_depense >= ? AND d.date_depense < ?';
            $params = [$from, $to];
        }
        $sql .= " GROUP BY COALESCE(c.nom, d.categorie, 'Sans catégorie') ORDER BY total DESC, label ASC";
        $q = $this->db->prepare($sql);
        $q->execute($params);
        return array_map(static fn(array $r): array => ['label' => (string)$r['label'], 'total' => (float)$r['total']], $q->fetchAll());
    }

    /**
     * Évolution mensuelle sur $months mois se terminant au mois donné (mois sans dépense = 0),
     * avec le budget du mois quand il existe.
     * @return list<array{key:string,year:int,month:int,total:float,budget:?float}>
     */
    public function evolution(int $endYear, int $endMonth, int $months = 12): array
    {
        $end = new DateTimeImmutable(sprintf('%04d-%02d-01', $endYear, $endMonth));
        $start = $end->modify('-' . ($months - 1) . ' months');
        $q = $this->db->prepare("SELECT DATE_FORMAT(date_depense, '%Y-%m') AS ym, SUM(montant) AS total
            FROM depenses WHERE date_depense >= ? AND date_depense < ? GROUP BY ym");
        $q->execute([$start->format('Y-m-d'), $end->modify('+1 month')->format('Y-m-d')]);
        $totals = array_column($q->fetchAll(), 'total', 'ym');

        $b = $this->db->prepare('SELECT annee, mois, montant FROM depense_budgets
            WHERE (annee * 100 + mois) BETWEEN ? AND ?');
        $b->execute([(int)$start->format('Ym'), (int)$end->format('Ym')]);
        $budgets = [];
        foreach ($b->fetchAll() as $row) {
            $budgets[sprintf('%04d-%02d', $row['annee'], $row['mois'])] = (float)$row['montant'];
        }

        $points = [];
        for ($i = 0; $i < $months; $i++) {
            $d = $start->modify("+$i months");
            $key = $d->format('Y-m');
            $points[] = [
                'key' => $key, 'year' => (int)$d->format('Y'), 'month' => (int)$d->format('n'),
                'total' => (float)($totals[$key] ?? 0), 'budget' => $budgets[$key] ?? null,
            ];
        }
        return $points;
    }
}
