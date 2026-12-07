<?php
declare(strict_types=1);

/**
 * Modèle POO/PDO dédié au module Irrigation :
 * - CRUD complet sur deux entités liées par jointure : `irrigation_plans` et `arrosages` (Front Office & Back Office).
 * - Règles métiers (parcelle active du propriétaire, plan actif requis pour arroser, date non future, débit cohérent, intégrité RESTRICT).
 * - Statistiques KPI avec double INNER JOIN (`arrosages` -> `irrigation_plans` -> `parcelles`).
 * - Export CSV compatible Excel (UTF-8 BOM + séparateur `;` + protection anti-injection de formules).
 */
final class IrrigationModel
{
    public function __construct(private PDO $db) {}

    /** Liste des agriculteurs disponibles (utilisé par le Back Office pour la création d'un plan). */
    public function owners(): array
    {
        return $this->db->query(
            "SELECT id, username, email FROM users WHERE role IN ('agriculteur', 'user') ORDER BY username"
        )->fetchAll();
    }

    /** Parcelles actives (non archivées), filtrées par propriétaire en Front Office ou globales en Back Office. */
    public function parcels(?int $userId = null): array
    {
        if ($userId !== null) {
            $stmt = $this->db->prepare(
                'SELECT p.id, p.nom, p.localisation, p.superficie, p.proprietaire_id, u.username AS proprietaire
                 FROM parcelles p
                 INNER JOIN users u ON u.id = p.proprietaire_id
                 WHERE p.proprietaire_id = ? AND p.archived_at IS NULL
                 ORDER BY p.nom'
            );
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        }

        return $this->db->query(
            'SELECT p.id, p.nom, p.localisation, p.superficie, p.proprietaire_id, u.username AS proprietaire
             FROM parcelles p
             INNER JOIN users u ON u.id = p.proprietaire_id
             WHERE p.archived_at IS NULL
             ORDER BY u.username, p.nom'
        )->fetchAll();
    }

    /**
     * Liste des plans d'irrigation avec jointures (`parcelles`, `users`) et statistiques agrégées des arrosages.
     */
    public function plans(?int $userId = null): array
    {
        $sql = 'SELECT i.id, i.user_id, i.parcelle_id, i.nom, i.methode, i.frequence, i.statut,
                       p.nom AS parcelle_nom, p.localisation AS parcelle_localisation,
                       u.username AS proprietaire,
                       COUNT(a.id) AS nb_arrosages,
                       COALESCE(SUM(a.quantite_eau), 0) AS total_eau,
                       MAX(a.date_arrosage) AS dernier_arrosage
                FROM irrigation_plans i
                INNER JOIN parcelles p ON p.id = i.parcelle_id
                INNER JOIN users u ON u.id = i.user_id
                LEFT JOIN arrosages a ON a.plan_id = i.id';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE i.user_id = ?';
            $params[] = $userId;
        }
        $sql .= ' GROUP BY i.id, i.user_id, i.parcelle_id, i.nom, i.methode, i.frequence, i.statut,
                           p.nom, p.localisation, u.username
                  ORDER BY i.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['suivi'] = IrrigationRules::scheduleStatus(
                $row['dernier_arrosage'] !== null ? (string)$row['dernier_arrosage'] : null,
                (int)$row['frequence'],
                (string)$row['statut']
            );
        }
        unset($row);
        return $rows;
    }

    /**
     * Historique des arrosages avec double INNER JOIN (`arrosages` -> `irrigation_plans` -> `parcelles` -> `users`)
     * et filtres optionnels (parcelle, plan, période).
     *
     * @param array{parcelle_id?:?int,plan_id?:?int,date_debut?:?string,date_fin?:?string} $filters
     */
    public function arrosages(?int $userId = null, array $filters = []): array
    {
        $sql = 'SELECT a.id, a.plan_id, a.date_arrosage, a.quantite_eau, a.duree_minutes,
                       i.nom AS plan_nom, i.methode, i.statut AS plan_statut, i.parcelle_id, i.user_id,
                       p.nom AS parcelle_nom, u.username AS proprietaire
                FROM arrosages a
                INNER JOIN irrigation_plans i ON i.id = a.plan_id
                INNER JOIN parcelles p ON p.id = i.parcelle_id
                INNER JOIN users u ON u.id = i.user_id';
        $where = [];
        $params = [];

        if ($userId !== null) {
            $where[] = 'i.user_id = ?';
            $params[] = $userId;
        }
        if (!empty($filters['parcelle_id'])) {
            $where[] = 'i.parcelle_id = ?';
            $params[] = (int)$filters['parcelle_id'];
        }
        if (!empty($filters['plan_id'])) {
            $where[] = 'a.plan_id = ?';
            $params[] = (int)$filters['plan_id'];
        }
        if (!empty($filters['date_debut'])) {
            $where[] = 'a.date_arrosage >= ?';
            $params[] = (string)$filters['date_debut'];
        }
        if (!empty($filters['date_fin'])) {
            $where[] = 'a.date_arrosage <= ?';
            $params[] = (string)$filters['date_fin'];
        }

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY a.date_arrosage DESC, a.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** KPI #1 : Volume total d'eau utilisé (SUM(quantite_eau)) via INNER JOIN. */
    public function totalWaterVolume(?int $userId = null): float
    {
        $sql = 'SELECT COALESCE(SUM(a.quantite_eau), 0)
                FROM arrosages a
                INNER JOIN irrigation_plans i ON i.id = a.plan_id';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE i.user_id = ?';
            $params[] = $userId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (float)$stmt->fetchColumn();
    }

    /** KPI #2 : Nombre total d'arrosages effectués (COUNT(*)) via INNER JOIN. */
    public function totalArrosagesCount(?int $userId = null): int
    {
        $sql = 'SELECT COUNT(a.id)
                FROM arrosages a
                INNER JOIN irrigation_plans i ON i.id = a.plan_id';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE i.user_id = ?';
            $params[] = $userId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /** KPI #3 : Parcelle la plus irriguée via double INNER JOIN + GROUP BY + ORDER BY SUM DESC LIMIT 1. */
    public function mostIrrigatedParcel(?int $userId = null): ?array
    {
        $sql = 'SELECT p.id, p.nom, COALESCE(SUM(a.quantite_eau), 0) AS total_eau, COUNT(a.id) AS nb_arrosages
                FROM arrosages a
                INNER JOIN irrigation_plans i ON i.id = a.plan_id
                INNER JOIN parcelles p ON p.id = i.parcelle_id';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE i.user_id = ?';
            $params[] = $userId;
        }
        $sql .= ' GROUP BY p.id, p.nom ORDER BY total_eau DESC, nb_arrosages DESC LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Durée moyenne d'un arrosage en minutes. */
    public function averageDuration(?int $userId = null): float
    {
        $sql = 'SELECT COALESCE(AVG(a.duree_minutes), 0)
                FROM arrosages a
                INNER JOIN irrigation_plans i ON i.id = a.plan_id';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE i.user_id = ?';
            $params[] = $userId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (float)$stmt->fetchColumn();
    }

    /** Durée totale cumulée des arrosages en minutes. */
    public function totalDurationMinutes(?int $userId = null): int
    {
        $sql = 'SELECT COALESCE(SUM(a.duree_minutes), 0)
                FROM arrosages a
                INNER JOIN irrigation_plans i ON i.id = a.plan_id';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE i.user_id = ?';
            $params[] = $userId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /** Répartition du volume d'eau par parcelle (double INNER JOIN) pour les statistiques. */
    public function waterByParcel(?int $userId = null): array
    {
        $sql = 'SELECT p.id, p.nom, COALESCE(SUM(a.quantite_eau), 0) AS total_eau, COUNT(a.id) AS nb_arrosages
                FROM arrosages a
                INNER JOIN irrigation_plans i ON i.id = a.plan_id
                INNER JOIN parcelles p ON p.id = i.parcelle_id';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE i.user_id = ?';
            $params[] = $userId;
        }
        $sql .= ' GROUP BY p.id, p.nom ORDER BY total_eau DESC, p.nom ASC LIMIT 8';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Répartition de la consommation d'eau par méthode d'irrigation. */
    public function waterByMethod(?int $userId = null): array
    {
        $sql = 'SELECT i.methode, COUNT(a.id) AS nb_arrosages,
                       COALESCE(SUM(a.quantite_eau), 0) AS total_eau,
                       COALESCE(AVG(a.duree_minutes), 0) AS avg_duree
                FROM arrosages a
                INNER JOIN irrigation_plans i ON i.id = a.plan_id';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE i.user_id = ?';
            $params[] = $userId;
        }
        $sql .= ' GROUP BY i.methode ORDER BY total_eau DESC, i.methode ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Évolution mensuelle de la consommation d'eau sur les N derniers mois. */
    public function monthlyWaterUsage(?int $userId = null, int $months = 6, ?string $today = null): array
    {
        $sql = 'SELECT SUBSTR(a.date_arrosage, 1, 7) AS ym,
                       COUNT(a.id) AS nb_arrosages,
                       COALESCE(SUM(a.quantite_eau), 0) AS total_eau,
                       COALESCE(SUM(a.duree_minutes), 0) AS total_duree
                FROM arrosages a
                INNER JOIN irrigation_plans i ON i.id = a.plan_id';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE i.user_id = ?';
            $params[] = $userId;
        }
        $sql .= ' GROUP BY ym ORDER BY ym ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $byYm = [];
        foreach ($stmt->fetchAll() as $row) {
            $byYm[(string)$row['ym']] = [
                'nb_arrosages' => (int)$row['nb_arrosages'],
                'total_eau' => (float)$row['total_eau'],
                'total_duree' => (int)$row['total_duree'],
            ];
        }

        $monthNames = [
            '01' => 'Jan', '02' => 'Fév', '03' => 'Mar', '04' => 'Avr',
            '05' => 'Mai', '06' => 'Juin', '07' => 'Juil', '08' => 'Août',
            '09' => 'Sept', '10' => 'Oct', '11' => 'Nov', '12' => 'Déc',
        ];
        $ref = DateTimeImmutable::createFromFormat('!Y-m-d', $today ?? date('Y-m-d')) ?: new DateTimeImmutable();
        $firstOfMonth = $ref->modify('first day of this month');
        $series = [];
        for ($i = max(1, $months) - 1; $i >= 0; $i--) {
            $dt = $firstOfMonth->modify('-' . $i . ' months');
            $ym = $dt->format('Y-m');
            $mm = $dt->format('m');
            $entry = $byYm[$ym] ?? ['nb_arrosages' => 0, 'total_eau' => 0.0, 'total_duree' => 0];
            $series[] = [
                'ym' => $ym,
                'label' => ($monthNames[$mm] ?? $mm) . ' ' . $dt->format('y'),
                'nb_arrosages' => $entry['nb_arrosages'],
                'total_eau' => $entry['total_eau'],
                'total_duree' => $entry['total_duree'],
            ];
        }
        return $series;
    }

    /** Agrège l'ensemble des indicateurs KPI et statistiques du module Irrigation. */
    public function kpis(?int $userId = null, ?array $plans = null): array
    {
        $plansList = $plans ?? $this->plans($userId);
        $overdueCount = 0;
        $dueCount = 0;
        $okCount = 0;
        $activePlans = 0;
        foreach ($plansList as $plan) {
            if (($plan['statut'] ?? '') === 'Actif') {
                $activePlans++;
            }
            $code = (string)($plan['suivi']['code'] ?? '');
            if ($code === 'overdue') {
                $overdueCount++;
            } elseif ($code === 'due') {
                $dueCount++;
            } elseif ($code === 'ok') {
                $okCount++;
            }
        }

        $totalWater = $this->totalWaterVolume($userId);
        $totalArrosages = $this->totalArrosagesCount($userId);
        $totalDuration = $this->totalDurationMinutes($userId);
        $avgDuration = $this->averageDuration($userId);
        $avgWater = $totalArrosages > 0 ? ($totalWater / $totalArrosages) : 0.0;
        $avgFlow = $totalDuration > 0 ? ($totalWater / $totalDuration) : 0.0;

        $byParcel = $this->waterByParcel($userId);
        foreach ($byParcel as &$item) {
            $item['share_pct'] = $totalWater > 0 ? round(((float)$item['total_eau'] / $totalWater) * 100, 1) : 0.0;
        }
        unset($item);

        $byMethod = $this->waterByMethod($userId);
        foreach ($byMethod as &$method) {
            $method['share_pct'] = $totalWater > 0 ? round(((float)$method['total_eau'] / $totalWater) * 100, 1) : 0.0;
        }
        unset($method);

        return [
            'total_plans' => count($plansList),
            'active_plans' => $activePlans,
            'inactive_plans' => max(0, count($plansList) - $activePlans),
            'overdue_plans' => $overdueCount,
            'due_plans' => $dueCount,
            'ok_plans' => $okCount,
            'total_water' => $totalWater,
            'total_arrosages' => $totalArrosages,
            'total_duration' => $totalDuration,
            'avg_duration' => $avgDuration,
            'avg_water_per_arrosage' => $avgWater,
            'avg_flow' => $avgFlow,
            'top_parcel' => $this->mostIrrigatedParcel($userId),
            'by_parcel' => $byParcel,
            'by_method' => $byMethod,
            'monthly' => $this->monthlyWaterUsage($userId, 6),
        ];
    }

    /** Crée un plan d'irrigation après validation métier de la parcelle et de son propriétaire. */
    public function createPlan(int $parcelleId, array $data, ?int $expectedOwnerId = null): int
    {
        $parcel = $this->requireActiveParcel($parcelleId, $expectedOwnerId);
        $ownerId = (int)$parcel['proprietaire_id'];

        $stmt = $this->db->prepare(
            'INSERT INTO irrigation_plans (user_id, parcelle_id, nom, methode, frequence, statut)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $ownerId,
            $parcelleId,
            $data['nom'],
            $data['methode'],
            $data['frequence'],
            $data['statut'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    /** Met à jour un plan d'irrigation existant (FO : vérifie le propriétaire ; BO : parcelle du même propriétaire). */
    public function updatePlan(int $planId, array $data, ?int $expectedOwnerId = null): void
    {
        $existing = $this->requirePlan($planId, $expectedOwnerId);
        $ownerId = (int)$existing['user_id'];
        $this->requireActiveParcel((int)$data['parcelle_id'], $ownerId);

        $stmt = $this->db->prepare(
            'UPDATE irrigation_plans
             SET parcelle_id = ?, nom = ?, methode = ?, frequence = ?, statut = ?
             WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([
            $data['parcelle_id'],
            $data['nom'],
            $data['methode'],
            $data['frequence'],
            $data['statut'],
            $planId,
            $ownerId,
        ]);
    }

    /** Supprime un plan d'irrigation s'il ne possède plus d'arrosages liés. */
    public function deletePlan(int $planId, ?int $expectedOwnerId = null): void
    {
        $existing = $this->requirePlan($planId, $expectedOwnerId);
        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM arrosages WHERE plan_id = ?');
        $countStmt->execute([$planId]);
        $linked = (int)$countStmt->fetchColumn();
        if ($linked > 0) {
            throw new DomainException(
                'Règle métier : supprimez d’abord les ' . $linked . ' arrosage(s) rattaché(s) à ce plan.'
            );
        }

        $stmt = $this->db->prepare('DELETE FROM irrigation_plans WHERE id = ? AND user_id = ?');
        $stmt->execute([$planId, (int)$existing['user_id']]);
    }

    /**
     * Crée un arrosage rattaché à un plan d'irrigation.
     * Règle métier : le plan cible doit être au statut `Actif`.
     */
    public function createArrosage(array $data, ?int $expectedOwnerId = null): int
    {
        $plan = $this->requirePlan((int)$data['plan_id'], $expectedOwnerId);
        if ($plan['statut'] !== 'Actif') {
            throw new DomainException(
                'Règle métier : impossible d’enregistrer un arrosage sur un plan inactif. Activez le plan d’abord.'
            );
        }

        $stmt = $this->db->prepare(
            'INSERT INTO arrosages (plan_id, date_arrosage, quantite_eau, duree_minutes)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['plan_id'],
            $data['date_arrosage'],
            $data['quantite_eau'],
            $data['duree_minutes'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Met à jour un arrosage existant.
     * Règle métier : si l'arrosage est déplacé vers un autre plan, le nouveau plan doit appartenir au même propriétaire et être `Actif`.
     */
    public function updateArrosage(int $arrosageId, array $data, ?int $expectedOwnerId = null): void
    {
        $existing = $this->requireArrosage($arrosageId, $expectedOwnerId);
        $targetPlanId = (int)$data['plan_id'];
        $targetPlan = $this->requirePlan($targetPlanId, $expectedOwnerId ?? (int)$existing['user_id']);
        if ($targetPlanId !== (int)$existing['plan_id'] && $targetPlan['statut'] !== 'Actif') {
            throw new DomainException(
                'Règle métier : impossible de réaffecter un arrosage vers un plan inactif.'
            );
        }

        $stmt = $this->db->prepare(
            'UPDATE arrosages
             SET plan_id = ?, date_arrosage = ?, quantite_eau = ?, duree_minutes = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $targetPlanId,
            $data['date_arrosage'],
            $data['quantite_eau'],
            $data['duree_minutes'],
            $arrosageId,
        ]);
    }

    /** Supprime un arrosage existant (vérifie la propriété en Front Office). */
    public function deleteArrosage(int $arrosageId, ?int $expectedOwnerId = null): void
    {
        $this->requireArrosage($arrosageId, $expectedOwnerId);
        $stmt = $this->db->prepare('DELETE FROM arrosages WHERE id = ?');
        $stmt->execute([$arrosageId]);
    }

    /**
     * Construit le contenu CSV compatible Excel (UTF-8 BOM + séparateur `;` + fputcsv natif PHP).
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public static function buildCsv(array $rows, bool $includeOwner = false): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('Impossible de créer le flux CSV.');
        }
        // BOM UTF-8 pour une ouverture directe dans Microsoft Excel avec accents conservés.
        fwrite($stream, "\xEF\xBB\xBF");

        $headers = ['ID', 'Date arrosage'];
        if ($includeOwner) {
            $headers[] = 'Agriculteur';
        }
        $headers = array_merge($headers, [
            'Plan d\'irrigation',
            'Parcelle',
            'Méthode',
            'Quantité eau (m³)',
            'Durée (min)',
            'Débit moyen (m³/min)',
        ]);
        fputcsv($stream, $headers, ';', '"', '\\');

        foreach ($rows as $row) {
            $qty = (float)($row['quantite_eau'] ?? 0);
            $dur = max(1, (int)($row['duree_minutes'] ?? 1));
            $flow = number_format($qty / $dur, 3, ',', '');

            $line = [
                (string)(int)($row['id'] ?? 0),
                IrrigationRules::csvSafeCell((string)($row['date_arrosage'] ?? '')),
            ];
            if ($includeOwner) {
                $line[] = IrrigationRules::csvSafeCell((string)($row['proprietaire'] ?? ''));
            }
            $line = array_merge($line, [
                IrrigationRules::csvSafeCell((string)($row['plan_nom'] ?? '')),
                IrrigationRules::csvSafeCell((string)($row['parcelle_nom'] ?? '')),
                IrrigationRules::csvSafeCell((string)($row['methode'] ?? '')),
                number_format($qty, 2, ',', ''),
                (string)$dur,
                $flow,
            ]);
            fputcsv($stream, $line, ';', '"', '\\');
        }

        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);
        return $content === false ? '' : $content;
    }

    /** Envoie la réponse HTTP CSV en téléchargement direct. */
    public static function sendCsvResponse(array $rows, bool $includeOwner, string $filename): never
    {
        $csv = self::buildCsv($rows, $includeOwner);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $csv;
        exit;
    }

    private function requireActiveParcel(int $parcelleId, ?int $expectedOwnerId): array
    {
        $sql = 'SELECT id, proprietaire_id, nom FROM parcelles WHERE id = ? AND archived_at IS NULL';
        $params = [$parcelleId];
        if ($expectedOwnerId !== null) {
            $sql .= ' AND proprietaire_id = ?';
            $params[] = $expectedOwnerId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $parcel = $stmt->fetch();
        if (!$parcel) {
            throw new DomainException('Choisissez une parcelle active autorisée.');
        }
        return $parcel;
    }

    private function requirePlan(int $planId, ?int $expectedOwnerId): array
    {
        $sql = 'SELECT id, user_id, parcelle_id, nom, statut FROM irrigation_plans WHERE id = ?';
        $params = [$planId];
        if ($expectedOwnerId !== null) {
            $sql .= ' AND user_id = ?';
            $params[] = $expectedOwnerId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $plan = $stmt->fetch();
        if (!$plan) {
            throw new DomainException('Plan d’irrigation introuvable ou non autorisé.');
        }
        return $plan;
    }

    private function requireArrosage(int $arrosageId, ?int $expectedOwnerId): array
    {
        $sql = 'SELECT a.id, a.plan_id, i.user_id
                FROM arrosages a
                INNER JOIN irrigation_plans i ON i.id = a.plan_id
                WHERE a.id = ?';
        $params = [$arrosageId];
        if ($expectedOwnerId !== null) {
            $sql .= ' AND i.user_id = ?';
            $params[] = $expectedOwnerId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        if (!$row) {
            throw new DomainException('Arrosage introuvable ou non autorisé.');
        }
        return $row;
    }
}
