<?php
declare(strict_types=1);

/**
 * Règles métier du budget mensuel (Back Office > Dépenses).
 * Classe sans accès base : validation des saisies et évaluation du statut financier.
 */
final class BudgetRules
{
    public const DEFAULT_ALERT = '70.00';
    public const DEFAULT_CRITICAL = '90.00';
    public const MIN_YEAR = 2000;
    public const MAX_YEAR = 2100;

    public const MONTHS = [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai', 6 => 'Juin',
        7 => 'Juillet', 8 => 'Août', 9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
    ];

    /** Valide une période (année + mois) ; lève DomainException si invalide. @return array{0:int,1:int} */
    public static function validatePeriod(string $year, string $month): array
    {
        $y = InputValidator::integer($year, 'Année', self::MIN_YEAR, self::MAX_YEAR);
        $m = InputValidator::integer($month, 'Mois', 1, 12);
        if (!checkdate($m, 1, $y)) {
            throw new DomainException('Période budgétaire invalide.');
        }
        return [$y, $m];
    }

    /**
     * Valide le formulaire de budget.
     * @param array<string,string> $input annee, mois, montant, seuil_alerte, seuil_critique
     * @return array{annee:int,mois:int,montant:string,seuil_alerte:string,seuil_critique:string}
     */
    public static function validateBudget(array $input): array
    {
        [$year, $month] = self::validatePeriod($input['annee'] ?? '', $input['mois'] ?? '');
        // Montant strictement positif (zéro et négatif refusés), 2 décimales maximum.
        $amount = InputValidator::decimal($input['montant'] ?? '', 'Budget mensuel', false, 9);
        $alertRaw = trim($input['seuil_alerte'] ?? '') === '' ? self::DEFAULT_ALERT : $input['seuil_alerte'];
        $criticalRaw = trim($input['seuil_critique'] ?? '') === '' ? self::DEFAULT_CRITICAL : $input['seuil_critique'];
        $alert = InputValidator::decimal($alertRaw, 'Seuil d’alerte', false, 3, 100);
        $critical = InputValidator::decimal($criticalRaw, 'Seuil critique', false, 3, 100);
        if ((float)$alert >= (float)$critical) {
            throw new DomainException('Le seuil d’alerte doit être strictement inférieur au seuil critique.');
        }
        return [
            'annee' => $year, 'mois' => $month, 'montant' => $amount,
            'seuil_alerte' => $alert, 'seuil_critique' => $critical,
        ];
    }

    /** Montant décimal (chaîne SQL) -> centimes entiers, pour éviter les erreurs de flottants. */
    public static function cents(string|float|int $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /**
     * Évalue le statut financier d'un mois.
     * Niveaux : none (pas de budget), normal (< alerte), warning (>= alerte),
     * critical (>= critique), exceeded (> 100 %).
     *
     * @return array{level:string,label:string,message:string,percent:float,remaining:float,over:float,spent:float,budget:?float}
     */
    public static function evaluate(string|float|int $spent, string|float|int|null $budget, string|float|int $alert = self::DEFAULT_ALERT, string|float|int $critical = self::DEFAULT_CRITICAL): array
    {
        $spentCents = self::cents($spent);
        if ($budget === null || self::cents($budget) <= 0) {
            return [
                'level' => 'none', 'label' => 'Aucun budget',
                'message' => 'Aucun budget n’est défini pour ce mois.',
                'percent' => 0.0, 'remaining' => 0.0, 'over' => 0.0,
                'spent' => $spentCents / 100, 'budget' => null,
            ];
        }
        $budgetCents = self::cents($budget);
        $alertBp = self::cents($alert);       // pourcentage en centièmes de %, ex. 70,00 % -> 7000
        $criticalBp = self::cents($critical);
        // Comparaisons exactes en entiers : dépense*10000 >= seuil*budget.
        if ($spentCents > $budgetCents) {
            $level = 'exceeded';
            $label = 'Budget dépassé';
            $message = 'Le budget du mois est dépassé.';
        } elseif ($spentCents * 10000 >= $criticalBp * $budgetCents) {
            $level = 'critical';
            $label = 'Niveau critique';
            $message = 'Alerte critique : au moins ' . self::trimPercent($criticalBp) . ' % du budget est consommé.';
        } elseif ($spentCents * 10000 >= $alertBp * $budgetCents) {
            $level = 'warning';
            $label = 'Attention';
            $message = 'Avertissement : au moins ' . self::trimPercent($alertBp) . ' % du budget est consommé.';
        } else {
            $level = 'normal';
            $label = 'Situation normale';
            $message = 'Les dépenses sont sous contrôle.';
        }
        return [
            'level' => $level, 'label' => $label, 'message' => $message,
            'percent' => round($spentCents * 100 / $budgetCents, 1),
            'remaining' => ($budgetCents - $spentCents) / 100,
            'over' => max(0, $spentCents - $budgetCents) / 100,
            'spent' => $spentCents / 100, 'budget' => $budgetCents / 100,
        ];
    }

    private static function trimPercent(int $basisPoints): string
    {
        return rtrim(rtrim(number_format($basisPoints / 100, 2, ',', ''), '0'), ',');
    }

    /** Variation entre deux totaux mensuels ; pourcentage null si le mois de référence est à 0. */
    public static function compare(string|float|int $current, string|float|int $previous): array
    {
        $cur = self::cents($current);
        $prev = self::cents($previous);
        $delta = $cur - $prev;
        return [
            'current' => $cur / 100, 'previous' => $prev / 100, 'delta' => $delta / 100,
            'percent' => $prev > 0 ? round($delta * 100 / $prev, 1) : null,
            'trend' => $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat'),
        ];
    }
}
