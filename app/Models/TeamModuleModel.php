<?php
declare(strict_types=1);
/** CRUD générique des modules par agriculteur: tables/colonnes de la liste blanche. */
final class TeamModuleModel {
    private const TABLES = [
        'depenses' => ['table'=>'depenses','fields'=>['categorie','description','montant','date_depense']],
        'equipements' => ['table'=>'equipements','fields'=>['nom','type','etat','date_acquisition']],
        'irrigation' => ['table'=>'irrigation_plans','fields'=>['parcelle_id','nom','methode','frequence','statut']],
        'residus' => ['table'=>'residu_annonces','fields'=>['titre','type','quantite','localisation','statut']],
    ];
    public function __construct(private PDO $db) {}
    private function config(string $module): array {
        return self::TABLES[$module] ?? throw new DomainException('Module inconnu');
    }
    private function syncExpenseBudget(int $user, string $date): void {
        if (!preg_match('/^(\d{4})-(\d{2})-\d{2}$/', $date, $matches)) return;
        try {
            (new NotificationModel($this->db))->syncBudgetStatus($user, (int)$matches[1], (int)$matches[2]);
        } catch (Throwable $error) {
            // The expense CRUD has already succeeded; the next dashboard load retries reconciliation.
            error_log('Expense budget notification sync failed: ' . $error->getMessage());
        }
    }
    public function rows(string $module,int $user): array {
        $table=$this->config($module)['table'];
        if ($module === 'depenses') {
            // Relation des entités Dépenses/Catégories par LEFT JOIN ; anciens noms conservés.
            $stmt=$this->db->prepare('SELECT d.id,d.user_id,d.description,d.montant,d.date_depense,d.categorie_id,
              COALESCE(c.nom,d.categorie) AS categorie, c.description AS categorie_description
              FROM depenses d LEFT JOIN depense_categories c ON c.id=d.categorie_id
              WHERE d.user_id=? ORDER BY d.id DESC');
        } else {
            $stmt=$this->db->prepare("SELECT * FROM `$table` WHERE user_id=? ORDER BY id DESC");
        }
        $stmt->execute([$user]); return $stmt->fetchAll();
    }
    public function parcels(int $user): array {
        $stmt=$this->db->prepare('SELECT id,nom FROM parcelles WHERE proprietaire_id=? AND archived_at IS NULL ORDER BY nom');
        $stmt->execute([$user]); return $stmt->fetchAll();
    }
    public function save(string $module,int $user,string $action,int $id,array $values): void {
        $cfg=$this->config($module); $table=$cfg['table']; $fields=$cfg['fields'];
        if(!in_array($action,['create','update','delete'],true)) throw new DomainException('Action inconnue.');
        if($action!=='create') {
            if($id<1) throw new DomainException('Identifiant invalide.');
            $check=$this->db->prepare($module === 'depenses'
                ? "SELECT id,date_depense FROM `$table` WHERE id=? AND user_id=?"
                : "SELECT id FROM `$table` WHERE id=? AND user_id=?");
            $check->execute([$id,$user]);
            $existing=$check->fetch();
            if(!$existing) throw new DomainException('Élément introuvable ou non autorisé.');
            if($module==='depenses') $affectedDates[]=(string)$existing['date_depense'];
        }
        if($action==='delete') {
            $stmt=$this->db->prepare("DELETE FROM `$table` WHERE id=? AND user_id=?");
            $stmt->execute([$id,$user]);
            foreach(array_unique($affectedDates ?? []) as $date) if($module==='depenses') $this->syncExpenseBudget($user,$date);
            return;
        }
        if($module==='irrigation') {
            $parcels=array_column($this->parcels($user),'id');
            if(!in_array((int)($values['parcelle_id']??0),array_map('intval',$parcels),true))
                throw new DomainException('Choisissez une parcelle active qui vous appartient.');
        }
        if ($module==='depenses') {
            $category=$this->db->prepare('SELECT id FROM depense_categories WHERE nom=?');
            $category->execute([$values['categorie']??'']);
            $catId=(int)$category->fetchColumn();
            if (!$catId) throw new DomainException('Choisissez une catégorie de dépenses définie dans le Back Office.');
            $fields[]='categorie_id';
            $values['categorie_id']=$catId;
        }
        $data=[];
        foreach($fields as $field){if(!array_key_exists($field,$values))throw new DomainException('Champ manquant.');$data[$field]=$values[$field];}
        if($action==='create') {
            $columns=implode(',',array_map(fn($s)=>"`$s`",$fields));
            $ph=implode(',',array_fill(0,count($fields),'?'));
            $stmt=$this->db->prepare("INSERT INTO `$table` (user_id,$columns) VALUES (?,$ph)");
            $stmt->execute(array_merge([$user],array_values($data)));
            if($module==='depenses') $affectedDates[]=(string)$values['date_depense'];
        } else {
            $set=implode(',',array_map(fn($s)=>"`$s`=?",$fields));
            $stmt=$this->db->prepare("UPDATE `$table` SET $set WHERE id=? AND user_id=?");
            $stmt->execute(array_merge(array_values($data),[$id,$user]));
            if($module==='depenses') $affectedDates[]=(string)$values['date_depense'];
        }
        foreach(array_unique($affectedDates ?? []) as $date) if($module==='depenses') $this->syncExpenseBudget($user,$date);
    }
    public function children(string $type,int $user): array {
        if($type==='arrosages') {
            $sql='SELECT a.*,p.nom AS parent_name FROM arrosages a JOIN irrigation_plans p ON a.plan_id=p.id WHERE p.user_id=? ORDER BY a.date_arrosage DESC,a.id DESC';
        } elseif($type==='maintenances') {
            $sql='SELECT m.*,e.nom AS parent_name FROM maintenances m JOIN equipements e ON m.equipement_id=e.id WHERE e.user_id=? ORDER BY m.date_maintenance DESC,m.id DESC';
        } else throw new DomainException('Type inconnu');
        $stmt=$this->db->prepare($sql);$stmt->execute([$user]);return $stmt->fetchAll();
    }
    public function childSave(string $type,int $user,string $action,int $id,array $values): void {
        $plan=$type==='arrosages';
        if(!$plan && $type!=='maintenances')throw new DomainException('Type inconnu.');
        $table=$plan?'arrosages':'maintenances';$parent=$plan?'irrigation_plans':'equipements';$fk=$plan?'plan_id':'equipement_id';
        if(!in_array($action,['create','update','delete'],true))throw new DomainException('Action inconnue.');
        if($action==='delete') {
            $s=$this->db->prepare("DELETE c FROM `$table` c INNER JOIN `$parent` p ON c.`$fk`=p.id WHERE c.id=? AND p.user_id=?");
            $s->execute([$id,$user]);if(!$s->rowCount())throw new DomainException('Introuvable ou non autorisé.');return;
        }
        $parentId=(int)($values[$fk]??0);
        $stmt=$this->db->prepare("SELECT id FROM `$parent` WHERE id=? AND user_id=?");
        $stmt->execute([$parentId,$user]);if(!$stmt->fetchColumn())throw new DomainException('Élément non autorisé.');
        $fields=$plan?['date_arrosage','quantite_eau','duree_minutes']:['date_maintenance','description','cout'];
        if($action==='update'){
            if($id<1)throw new DomainException('Identifiant invalide.');
            $check=$this->db->prepare("SELECT c.id FROM `$table` c JOIN `$parent` p ON c.`$fk`=p.id WHERE c.id=? AND p.user_id=?");
            $check->execute([$id,$user]);if(!$check->fetchColumn())throw new DomainException('Introuvable ou non autorisé.');
            $columns=array_merge([$fk],$fields);
            $set=implode(',',array_map(static fn($name)=>"`$name`=?",$columns));
            $stmt=$this->db->prepare("UPDATE `$table` SET $set WHERE id=?");
            $stmt->execute(array_merge([$parentId],array_map(static fn($name)=>$values[$name],$fields),[$id]));return;
        }
        $columns=array_merge([$fk],$fields);
        $sqlColumns=implode(',',array_map(static fn($name)=>"`$name`",$columns));
        $placeholders=implode(',',array_fill(0,count($columns),'?'));
        $stmt=$this->db->prepare("INSERT INTO `$table`($sqlColumns) VALUES ($placeholders)");
        $stmt->execute(array_merge([$parentId],array_map(static fn($name)=>$values[$name],$fields)));
    }
    public function publicListings(): array {
        return $this->db->query("SELECT r.*,u.username AS auteur FROM residu_annonces r JOIN users u ON u.id=r.user_id WHERE r.statut='Publiée' ORDER BY r.id DESC")->fetchAll();
    }
    public function requests(int $user): array {
        $q=$this->db->prepare('SELECT d.*,r.titre,r.user_id AS annonce_owner FROM residu_demandes d JOIN residu_annonces r ON d.annonce_id=r.id WHERE d.demandeur_id=? OR r.user_id=? ORDER BY d.id DESC');
        $q->execute([$user,$user]);return $q->fetchAll();
    }
    public function requestAction(int $user,string $action,int $id,int $annonceId,string $quantity): void {
        if($action==='request') {
            $quantity = InputValidator::decimal($quantity, 'Quantité demandée', false, 9);
            $q=$this->db->prepare("SELECT user_id,quantite FROM residu_annonces WHERE id=? AND statut='Publiée'");
            $q->execute([$annonceId]);$record=$q->fetch();
            if(!$record || (int)$record['user_id']===$user || (float)$quantity>(float)$record['quantite'])
                throw new DomainException('Annonce indisponible ou quantité supérieure au stock.');
            $q=$this->db->prepare('INSERT INTO residu_demandes(annonce_id,demandeur_id,quantite,statut) VALUES (?,?,?,?)');
            $q->execute([$annonceId,$user,$quantity,'En attente']);return;
        }
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('SELECT d.*,r.user_id AS owner,r.quantite AS stock,r.statut AS annonce_statut FROM residu_demandes d JOIN residu_annonces r ON r.id=d.annonce_id WHERE d.id=? FOR UPDATE');
            $q->execute([$id]);$row=$q->fetch();
            if(!$row)throw new DomainException('Demande introuvable.');
            $status=match($action){'cancel'=>'Annulée','accept'=>'Acceptée','reject'=>'Refusée',default=>throw new DomainException('Action inconnue.')};
            $allowed=$action==='cancel'?(int)$row['demandeur_id']===$user:(int)$row['owner']===$user;
            if(!$allowed || $row['statut']!=='En attente')throw new DomainException('Action non autorisée.');
            if($action==='accept'){
                if($row['annonce_statut']!=='Publiée')throw new DomainException('Annonce non disponible.');
                $q=$this->db->prepare("SELECT COALESCE(SUM(quantite),0) FROM residu_demandes WHERE annonce_id=? AND statut='Acceptée'");
                $q->execute([(int)$row['annonce_id']]);
                $used=(float)$q->fetchColumn();
                if($used+(float)$row['quantite']>(float)$row['stock']+0.00001)throw new DomainException('Stock insuffisant.');
            }
            $q=$this->db->prepare('UPDATE residu_demandes SET statut=? WHERE id=?');$q->execute([$status,$id]);
            $this->db->commit();
        }catch(Throwable $e){$this->db->rollBack();throw $e;}
    }
}
