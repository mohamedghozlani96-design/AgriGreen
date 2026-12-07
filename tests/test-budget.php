<?php
declare(strict_types=1);

/** Tests autonomes des règles de gestion budgétaire, sans connexion MySQL. */
require dirname(__DIR__) . '/app/Validation/InputValidator.php';
require dirname(__DIR__) . '/app/Validation/BudgetRules.php';

$passed = 0;
function budgetSame(mixed $expected, mixed $actual, string $label): void
{
    global $passed;
    if ($expected !== $actual) {
        throw new RuntimeException($label . ': attendu ' . var_export($expected, true) . ', reçu ' . var_export($actual, true));
    }
    $passed++;
}

function budgetRejects(callable $callback, string $label): void
{
    global $passed;
    try {
        $callback();
    } catch (DomainException) {
        $passed++;
        return;
    }
    throw new RuntimeException($label . ': la valeur invalide a été acceptée.');
}

budgetSame([2026, 12], BudgetRules::validatePeriod('2026', '12'), 'période valide');
budgetRejects(fn() => BudgetRules::validatePeriod('1999', '12'), 'année hors limite');
budgetRejects(fn() => BudgetRules::validatePeriod('2026', '13'), 'mois hors limite');
budgetSame('1250.50', BudgetRules::validateBudget([
    'annee' => '2026', 'mois' => '12', 'montant' => '1250.50', 'seuil_alerte' => '70', 'seuil_critique' => '90',
])['montant'], 'budget positif valide');
budgetRejects(fn() => BudgetRules::validateBudget([
    'annee' => '2026', 'mois' => '12', 'montant' => '0', 'seuil_alerte' => '70', 'seuil_critique' => '90',
]), 'budget nul');
budgetRejects(fn() => BudgetRules::validateBudget([
    'annee' => '2026', 'mois' => '12', 'montant' => '100', 'seuil_alerte' => '90', 'seuil_critique' => '90',
]), 'seuils identiques');

budgetSame('normal', BudgetRules::evaluate('699.99', '1000')['level'], 'sous 70 %');
budgetSame('warning', BudgetRules::evaluate('700.00', '1000')['level'], 'seuil 70 %');
budgetSame('warning', BudgetRules::evaluate('899.99', '1000')['level'], 'sous 90 %');
budgetSame('critical', BudgetRules::evaluate('900.00', '1000')['level'], 'seuil 90 %');
budgetSame('critical', BudgetRules::evaluate('1000.00', '1000')['level'], 'budget consommé à 100 %');
$over = BudgetRules::evaluate('1050.25', '1000');
budgetSame('exceeded', $over['level'], 'budget dépassé');
budgetSame(50.25, $over['over'], 'montant de dépassement');
budgetSame(-50.25, $over['remaining'], 'solde restant négatif après dépassement');

$comparison = BudgetRules::compare('150', '100');
budgetSame('up', $comparison['trend'], 'tendance hausse');
budgetSame(50.0, $comparison['percent'], 'pourcentage de variation');
budgetSame(null, BudgetRules::compare('10', '0')['percent'], 'variation sans mois de référence');

echo "OK : $passed contrôles de budget valides et invalides.\n";
