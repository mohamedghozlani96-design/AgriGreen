<?php
declare(strict_types=1);

/**
 * Règles de validation et règles métiers du module Irrigation (Plans d'irrigation + Arrosages).
 * Partagées entre le Front Office (agriculteur) et le Back Office (administrateur).
 */
final class IrrigationRules
{
    public const METHODES = ['Goutte-à-goutte', 'Aspersion', 'Surface', 'Autre'];
    public const STATUTS = ['Actif', 'Inactif'];
    /** Débit maximal cohérent en m³ par minute pour prévenir les erreurs de saisie aberrantes. */
    public const MAX_FLOW_M3_PER_MIN = 50.0;

    /**
     * Valide les données d'un plan d'irrigation (entité parent).
     *
     * @param array<string, string> $raw
     * @return array{parcelle_id:int,nom:string,methode:string,frequence:int,statut:string}
     */
    public static function validatePlan(array $raw): array
    {
        return [
            'parcelle_id' => InputValidator::integer($raw['parcelle_id'] ?? '', 'Parcelle'),
            'nom' => InputValidator::text($raw['nom'] ?? '', 'Nom du plan', 100),
            'methode' => InputValidator::choice($raw['methode'] ?? '', self::METHODES, 'Méthode'),
            'frequence' => InputValidator::integer($raw['frequence'] ?? '', 'Fréquence (jours)', 1, 365),
            'statut' => InputValidator::choice($raw['statut'] ?? '', self::STATUTS, 'Statut'),
        ];
    }

    /**
     * Valide les données d'un arrosage (entité enfant) et applique les règles métiers :
     * - Date d'arrosage valide et non future.
     * - Quantité d'eau strictement positive et durée strictement positive.
     *
     * @param array<string, string> $raw
     * @return array{plan_id:int,date_arrosage:string,quantite_eau:string,duree_minutes:int}
     */
    public static function validateArrosage(array $raw, ?string $today = null): array
    {
        $planId = InputValidator::integer($raw['plan_id'] ?? '', 'Plan d’irrigation');
        $date = InputValidator::date($raw['date_arrosage'] ?? '', 'Date d’arrosage');
        $quantite = InputValidator::decimal($raw['quantite_eau'] ?? '', 'Quantité d’eau (m³)', false, 9, 999999999.99);
        $duree = InputValidator::integer($raw['duree_minutes'] ?? '', 'Durée (minutes)', 1, 100000);

        $referenceDay = $today ?? date('Y-m-d');
        if (!self::isDateNotFuture($date, $referenceDay)) {
            throw new DomainException('Règle métier : la date d’arrosage ne peut pas être dans le futur.');
        }

        return [
            'plan_id' => $planId,
            'date_arrosage' => $date,
            'quantite_eau' => $quantite,
            'duree_minutes' => $duree,
        ];
    }

    /** Vérifie que la date d'arrosage ne dépasse pas la date du jour. */
    public static function isDateNotFuture(string $date, ?string $today = null): bool
    {
        $referenceDay = $today ?? date('Y-m-d');
        return $date <= $referenceDay;
    }

    /** Vérifie la cohérence du débit moyen (m³ par minute). */
    public static function isCoherentFlow(float $quantiteEau, int $dureeMinutes): bool
    {
        if ($quantiteEau <= 0 || $dureeMinutes < 1) {
            return false;
        }
        return ($quantiteEau / $dureeMinutes) <= (self::MAX_FLOW_M3_PER_MIN + 0.000001);
    }

    /**
     * Valide les filtres GET optionnels (parcelle, plan, période).
     *
     * @param array<string, mixed> $query
     * @return array{parcelle_id:?int,plan_id:?int,date_debut:?string,date_fin:?string}
     */
    public static function parseFilters(array $query): array
    {
        $parcelleId = null;
        if (isset($query['parcelle_id']) && is_string($query['parcelle_id']) && trim($query['parcelle_id']) !== '') {
            try {
                $parcelleId = InputValidator::integer($query['parcelle_id'], 'Parcelle');
            } catch (DomainException) {
                $parcelleId = null;
            }
        }
        $planId = null;
        if (isset($query['plan_id']) && is_string($query['plan_id']) && trim($query['plan_id']) !== '') {
            try {
                $planId = InputValidator::integer($query['plan_id'], 'Plan');
            } catch (DomainException) {
                $planId = null;
            }
        }
        $dateDebut = null;
        if (isset($query['date_debut']) && is_string($query['date_debut']) && trim($query['date_debut']) !== '') {
            try {
                $dateDebut = InputValidator::date(trim($query['date_debut']), 'Date de début');
            } catch (DomainException) {
                $dateDebut = null;
            }
        }
        $dateFin = null;
        if (isset($query['date_fin']) && is_string($query['date_fin']) && trim($query['date_fin']) !== '') {
            try {
                $dateFin = InputValidator::date(trim($query['date_fin']), 'Date de fin');
            } catch (DomainException) {
                $dateFin = null;
            }
        }
        if ($dateDebut !== null && $dateFin !== null && $dateDebut > $dateFin) {
            [$dateDebut, $dateFin] = [$dateFin, $dateDebut];
        }

        return [
            'parcelle_id' => $parcelleId,
            'plan_id' => $planId,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
        ];
    }

    /**
     * Calcule l'état de suivi d'un plan d'irrigation à partir de sa fréquence et du dernier arrosage.
     *
     * @return array{code:string,label:string,next_date:?string,overdue_days:int}
     */
    public static function scheduleStatus(?string $lastDate, int $frequence, string $statut, ?string $today = null): array
    {
        if ($statut !== 'Actif') {
            return ['code' => 'inactive', 'label' => 'Plan inactif', 'next_date' => null, 'overdue_days' => 0];
        }
        if ($lastDate === null || $lastDate === '') {
            return ['code' => 'pending', 'label' => 'Aucun arrosage enregistré', 'next_date' => null, 'overdue_days' => 0];
        }
        $last = DateTimeImmutable::createFromFormat('!Y-m-d', $lastDate);
        $now = DateTimeImmutable::createFromFormat('!Y-m-d', $today ?? date('Y-m-d'));
        if (!$last || !$now) {
            return ['code' => 'pending', 'label' => 'Date indisponible', 'next_date' => null, 'overdue_days' => 0];
        }
        $next = $last->modify('+' . max(1, $frequence) . ' days');
        $nextStr = $next->format('Y-m-d');
        $todayStr = $now->format('Y-m-d');

        if ($todayStr > $nextStr) {
            $days = (int)$next->diff($now)->days;
            return [
                'code' => 'overdue',
                'label' => 'En retard de ' . $days . ' j (prévu le ' . $nextStr . ')',
                'next_date' => $nextStr,
                'overdue_days' => $days,
            ];
        }
        if ($todayStr === $nextStr) {
            return [
                'code' => 'due',
                'label' => 'À arroser aujourd’hui',
                'next_date' => $nextStr,
                'overdue_days' => 0,
            ];
        }
        return [
            'code' => 'ok',
            'label' => 'À jour (prochain : ' . $nextStr . ')',
            'next_date' => $nextStr,
            'overdue_days' => 0,
        ];
    }

    /** Neutralise les préfixes de formules tableur pour sécuriser les exports CSV. */
    public static function csvSafeCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }
}
