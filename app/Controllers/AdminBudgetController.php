<?php
declare(strict_types=1);

/**
 * Back Office > Dépenses : tableau de bord statistique + budget mensuel intelligent.
 * Contrôleur mince : validation (BudgetRules / InputValidator), accès données (BudgetModel),
 * préparation du contexte pour la vue app/Views/back/pages/budget.php.
 */
final class AdminBudgetController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $model = new BudgetModel(database());
        $_SESSION['admin_budget_csrf'] ??= bin2hex(random_bytes(32));
        $context = [
            'page' => $page, 'title' => $title, 'error' => '',
            'notice' => $_SESSION['admin_budget_notice'] ?? '',
            'csrf' => $_SESSION['admin_budget_csrf'], 'data' => [],
        ];
        unset($_SESSION['admin_budget_notice']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $token = $_POST['csrf'] ?? null;
            if (!is_string($token) || !hash_equals($context['csrf'], $token)) {
                stopPage(403, 'Formulaire expiré.');
            }
            try {
                InputValidator::choice(InputValidator::post('action'), ['save_budget'], 'Action');
                $data = BudgetRules::validateBudget([
                    'annee' => InputValidator::post('annee'), 'mois' => InputValidator::post('mois'),
                    'montant' => InputValidator::post('montant'),
                    'seuil_alerte' => InputValidator::post('seuil_alerte'),
                    'seuil_critique' => InputValidator::post('seuil_critique'),
                ]);
                $result = $model->save($data, (int)$_SESSION['user_id']);
                $_SESSION['admin_budget_notice'] = ($result === 'created' ? 'Budget créé' : 'Budget modifié')
                    . ' pour ' . BudgetRules::MONTHS[$data['mois']] . ' ' . $data['annee'] . '.';
                header('Location: ' . route($page) . '&annee=' . $data['annee'] . '&mois=' . $data['mois'], true, 303);
                exit;
            } catch (DomainException $error) {
                http_response_code(422);
                $context['error'] = $error->getMessage();
                // Réafficher la saisie invalide dans le formulaire.
                $context['data']['form_input'] = [
                    'montant' => (string)($_POST['montant'] ?? ''), 'seuil_alerte' => (string)($_POST['seuil_alerte'] ?? ''),
                    'seuil_critique' => (string)($_POST['seuil_critique'] ?? ''),
                ];
            } catch (PDOException $error) {
                error_log('AdminBudget: PDOException [' . $error->getCode() . '] ' . $error->getMessage());
                http_response_code(422);
                $context['error'] = 'Enregistrement impossible : base de données non prête ou valeurs refusées.';
            }
        }

        // Période affichée (GET, ou mois courant si absente / invalide ; jamais d'erreur fatale).
        $now = new DateTimeImmutable('today');
        $year = (int)$now->format('Y');
        $month = (int)$now->format('n');
        if (isset($_GET['annee']) || isset($_GET['mois'])) {
            try {
                [$year, $month] = BudgetRules::validatePeriod(
                    is_string($_GET['annee'] ?? null) ? $_GET['annee'] : '',
                    is_string($_GET['mois'] ?? null) ? $_GET['mois'] : ''
                );
            } catch (DomainException) {
                $context['error'] = $context['error'] ?: 'Période invalide : affichage du mois courant.';
            }
        }
        $scope = ($_GET['portee'] ?? 'mois') === 'total' ? 'total' : 'mois';

        $context['data'] += $this->dashboard($model, $year, $month, $scope);
        require __DIR__ . '/../Views/back/layout.php';
    }

    /** Agrège toutes les données de la vue. */
    private function dashboard(BudgetModel $model, int $year, int $month, string $scope): array
    {
        $current = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $previous = $current->modify('-1 month');
        $next = $current->modify('+1 month');

        $monthTotal = $model->monthTotal($year, $month);
        $previousTotal = $model->monthTotal((int)$previous->format('Y'), (int)$previous->format('n'));
        $overview = $model->overview();
        $budget = $model->find($year, $month);
        $status = BudgetRules::evaluate(
            $monthTotal['total'],
            $budget['montant'] ?? null,
            $budget['seuil_alerte'] ?? BudgetRules::DEFAULT_ALERT,
            $budget['seuil_critique'] ?? BudgetRules::DEFAULT_CRITICAL
        );
        $average = $overview['active_months'] > 0 ? round((float)$overview['total'] / $overview['active_months'], 2) : 0.0;
        $categories = $scope === 'total' ? $model->categoryBreakdown() : $model->categoryBreakdown($year, $month);
        $categoriesTotal = array_sum(array_column($categories, 'total'));
        foreach ($categories as &$row) {
            $row['percent'] = $categoriesTotal > 0 ? round($row['total'] * 100 / $categoriesTotal, 1) : 0.0;
        }
        unset($row);

        $evolution = $model->evolution($year, $month, 12);
        $months = BudgetRules::MONTHS;
        $abbr = [1 => 'janv.', 2 => 'févr.', 3 => 'mars', 4 => 'avr.', 5 => 'mai', 6 => 'juin',
            7 => 'juil.', 8 => 'août', 9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.'];
        $short = static fn(int $m, int $y): string => $abbr[$m] . ' ' . substr((string)$y, 2);
        $chart = [
            'currency' => 'DT',
            'selectedKey' => $current->format('Y-m'),
            'evolution' => array_map(static fn(array $p): array => [
                'key' => $p['key'], 'label' => $short($p['month'], $p['year']),
                'full' => $months[$p['month']] . ' ' . $p['year'],
                'total' => $p['total'], 'budget' => $p['budget'],
            ], $evolution),
            'categories' => $categories,
            'scope' => $scope,
        ];

        return [
            'year' => $year, 'month' => $month, 'monthLabel' => $months[$month] . ' ' . $year,
            'prev' => ['annee' => (int)$previous->format('Y'), 'mois' => (int)$previous->format('n')],
            'next' => ['annee' => (int)$next->format('Y'), 'mois' => (int)$next->format('n')],
            'scope' => $scope,
            'kpis' => [
                'total' => (float)$overview['total'], 'count' => $overview['count'],
                'month_total' => (float)$monthTotal['total'], 'month_count' => $monthTotal['count'],
                'average' => $average, 'active_months' => $overview['active_months'],
                'top_category' => $model->topCategory(),
            ],
            'comparison' => BudgetRules::compare($monthTotal['total'], $previousTotal['total']),
            'previousLabel' => $months[(int)$previous->format('n')] . ' ' . $previous->format('Y'),
            'budget' => $budget,
            'status' => $status,
            'categories' => $categories,
            'chart' => $chart,
            'minYear' => BudgetRules::MIN_YEAR, 'maxYear' => BudgetRules::MAX_YEAR,
        ];
    }
}
