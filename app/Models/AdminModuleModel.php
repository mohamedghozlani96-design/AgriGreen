<?php
declare(strict_types=1);

/** Outils d'administration pour la nomenclature et la modération. */
final class AdminModuleModel
{
    public function __construct(private PDO $db) {}

    public function categories(): array
    {
        return $this->db->query('SELECT id,nom,description FROM depense_categories ORDER BY nom')->fetchAll();
    }

    /** Dynamic category usage analytics, with optional display-only search/filter. */
    public function categoryAnalytics(string $search = '', string $usage = 'all'): array
    {
        $rows = $this->db->query("SELECT c.id,c.nom,c.description,COUNT(d.id) AS expense_count,
            COALESCE(SUM(d.montant),0) AS total_amount,COALESCE(AVG(d.montant),0) AS average_amount,
            MAX(d.date_depense) AS last_used
            FROM depense_categories c LEFT JOIN depenses d ON d.categorie_id=c.id
            GROUP BY c.id,c.nom,c.description ORDER BY expense_count DESC,total_amount DESC,c.nom ASC")->fetchAll();
        $expenseTotal = array_sum(array_map(static fn(array $r): float => (float)$r['total_amount'], $rows));
        $used = 0; $expenseCount = 0; $frequent = null; $highest = null;
        foreach ($rows as &$row) {
            $row['expense_count'] = (int)$row['expense_count'];
            $row['total_amount'] = (float)$row['total_amount'];
            $row['average_amount'] = (float)$row['average_amount'];
            $row['share_percent'] = $expenseTotal > 0 ? round($row['total_amount'] * 100 / $expenseTotal, 1) : 0.0;
            $row['usage_status'] = $row['expense_count'] === 0 ? 'unused' : ($row['expense_count'] >= 10 ? 'frequent' : 'rare');
            if ($row['expense_count'] > 0) $used++;
            $expenseCount += $row['expense_count'];
            if ($row['expense_count'] > 0 && $frequent === null) $frequent = ['nom'=>$row['nom'],'expense_count'=>$row['expense_count']];
            if ($row['expense_count'] > 0 && ($highest === null || $row['total_amount'] > $highest['total_amount']))
                $highest = ['nom'=>$row['nom'],'total_amount'=>$row['total_amount']];
        }
        unset($row);
        $allRows = $rows;
        if ($search !== '') {
            $matches=$this->db->prepare('SELECT id FROM depense_categories WHERE LOCATE(LOWER(?),LOWER(nom))>0');
            $matches->execute([$search]);
            $ids=array_fill_keys(array_map('intval',$matches->fetchAll(PDO::FETCH_COLUMN)),true);
            $rows = array_values(array_filter($rows, static fn(array $r): bool => isset($ids[(int)$r['id']])));
        }
        if ($usage === 'used') $rows = array_values(array_filter($rows, static fn(array $r): bool => $r['expense_count'] > 0));
        if ($usage === 'unused') $rows = array_values(array_filter($rows, static fn(array $r): bool => $r['expense_count'] === 0));
        if ($usage === 'rare') $rows = array_values(array_filter($rows, static fn(array $r): bool => $r['expense_count'] > 0 && $r['expense_count'] < 10));
        return ['rows'=>$rows,'all_rows'=>$allRows,'stats'=>[
            'total_categories'=>count($allRows),'used_categories'=>$used,'unused_categories'=>count($allRows)-$used,
            'expense_count'=>$expenseCount,'expense_total'=>$expenseTotal,'most_used'=>$frequent,'highest_total'=>$highest,
        ]];
    }

    /** Details deliberately exclude expense owner identity and unrelated user fields. */
    public function categoryDetails(int $id): ?array
    {
        $q=$this->db->prepare('SELECT c.id,c.nom,c.description,COUNT(d.id) AS expense_count,
            COALESCE(SUM(d.montant),0) AS total_amount,COALESCE(AVG(d.montant),0) AS average_amount
            FROM depense_categories c LEFT JOIN depenses d ON d.categorie_id=c.id WHERE c.id=?
            GROUP BY c.id,c.nom,c.description');
        $q->execute([$id]); $category=$q->fetch();
        if(!$category) return null;
        $recent=$this->db->prepare('SELECT date_depense,description,montant FROM depenses
            WHERE categorie_id=? ORDER BY date_depense DESC,id DESC LIMIT 10');
        $recent->execute([$id]);
        $category['recent_expenses']=$recent->fetchAll();
        $end=new DateTimeImmutable('first day of this month');
        $start=$end->modify('-11 months');
        $evolution=$this->db->prepare("SELECT DATE_FORMAT(date_depense,'%Y-%m') AS ym,COUNT(*) AS expense_count,SUM(montant) AS total_amount
            FROM depenses WHERE categorie_id=? AND date_depense>=? AND date_depense<? GROUP BY ym");
        $evolution->execute([$id,$start->format('Y-m-d'),$end->modify('+1 month')->format('Y-m-d')]);
        $byMonth=array_column($evolution->fetchAll(),null,'ym');
        $abbr=[1=>'janv.',2=>'févr.',3=>'mars',4=>'avr.',5=>'mai',6=>'juin',7=>'juil.',8=>'août',9=>'sept.',10=>'oct.',11=>'nov.',12=>'déc.'];
        $category['evolution']=[];
        for($i=0;$i<12;$i++){
            $date=$start->modify("+$i months"); $key=$date->format('Y-m'); $row=$byMonth[$key]??[];
            $category['evolution'][]=['key'=>$key,'label'=>$abbr[(int)$date->format('n')].' '.$date->format('y'),'full'=>BudgetRules::MONTHS[(int)$date->format('n')].' '.$date->format('Y'),
                'expense_count'=>(int)($row['expense_count']??0),'total'=>(float)($row['total_amount']??0)];
        }
        $category['expense_count']=(int)$category['expense_count'];
        $category['total_amount']=(float)$category['total_amount'];
        $category['average_amount']=(float)$category['average_amount'];
        return $category;
    }

    public function saveCategory(string $action, int $id, string $name, string $description): void
    {
        if (!in_array($action, ['create', 'update', 'delete'], true)) {
            throw new DomainException('Action inconnue.');
        }
        if ($action !== 'create') InputValidator::integer((string)$id, 'Catégorie');
        if ($action === 'delete') {
            $usage=$this->db->prepare('SELECT COUNT(*) FROM depenses WHERE categorie_id=?');
            $usage->execute([$id]); $count=(int)$usage->fetchColumn();
            if($count>0) throw new DomainException('Suppression refusée : cette catégorie est associée à ' . $count . ' dépense(s). Réaffectez ces dépenses avant de supprimer la catégorie.');
            $q = $this->db->prepare('DELETE FROM depense_categories WHERE id=?');
            $q->execute([$id]);
            if (!$q->rowCount()) throw new DomainException('Catégorie introuvable.');
            return;
        }
        $name = InputValidator::text($name, 'Nom de catégorie', 80);
        $description = InputValidator::text($description, 'Description', 250, false);
        $duplicate=$this->db->prepare('SELECT id FROM depense_categories WHERE LOWER(TRIM(nom))=LOWER(?) AND id<>? LIMIT 1');
        $duplicate->execute([$name,$action==='update'?$id:0]);
        if($duplicate->fetchColumn()) throw new DomainException('Une catégorie portant ce nom existe déjà (les majuscules et espaces en bordure ne changent pas le nom).');
        if ($action === 'create') {
            $q = $this->db->prepare('INSERT INTO depense_categories(nom, description) VALUES (?,?)');
            $q->execute([$name, $description]);
        } else {
            $q = $this->db->prepare('UPDATE depense_categories SET nom=?,description=? WHERE id=?');
            $q->execute([$name, $description, $id]);
            if (!$q->rowCount()) {
                $q = $this->db->prepare('SELECT 1 FROM depense_categories WHERE id=?');
                $q->execute([$id]);
                if (!$q->fetchColumn()) throw new DomainException('Catégorie introuvable.');
            }
        }
    }

    public function annonces(): array
    {
        return $this->db->query('SELECT r.*, u.username AS auteur FROM residu_annonces r JOIN users u ON u.id = r.user_id ORDER BY r.id DESC')->fetchAll();
    }

    public function moderate(string $action, int $id): void
    {
        InputValidator::integer((string)$id, 'Annonce');
        $status = match($action) {
            'hide' => 'Suspendue',
            'show' => 'Publiée',
            default => throw new DomainException('Action inconnue.'),
        };
        $q = $this->db->prepare('UPDATE residu_annonces SET statut=? WHERE id=?');
        $q->execute([$status, $id]);
        if (!$q->rowCount()) {
            $q = $this->db->prepare('SELECT 1 FROM residu_annonces WHERE id=?');
            $q->execute([$id]);
            if (!$q->fetchColumn()) throw new DomainException('Annonce introuvable.');
        }
    }
}
