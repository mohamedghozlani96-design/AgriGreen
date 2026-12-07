<?php
declare(strict_types=1);

/** Tableau de bord personnel : toutes les statistiques et le budget sont limités au compte connecté. */
final class UserBudgetController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $userId = (int)$_SESSION['user_id'];
        $model = new BudgetModel(database());
        $_SESSION['user_budget_csrf'] ??= bin2hex(random_bytes(32));
        $context = ['page'=>$page,'title'=>$title,'csrf'=>$_SESSION['user_budget_csrf'],
            'error'=>'','notice'=>$_SESSION['user_budget_notice'] ?? '', 'data'=>[]];
        unset($_SESSION['user_budget_notice']);

        $now = new DateTimeImmutable('today');
        $year = (int)$now->format('Y'); $month = (int)$now->format('n');
        if (isset($_GET['annee']) || isset($_GET['mois'])) {
            try {
                [$year,$month] = BudgetRules::validatePeriod(
                    is_string($_GET['annee'] ?? null) ? $_GET['annee'] : '',
                    is_string($_GET['mois'] ?? null) ? $_GET['mois'] : ''
                );
            } catch (DomainException) { $context['error'] = 'Période invalide : affichage du mois courant.'; }
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $sent = $_POST['csrf'] ?? null;
            if (!is_string($sent) || !hash_equals($context['csrf'], $sent)) stopPage(403, 'Formulaire expiré.');
            try {
                InputValidator::choice(InputValidator::post('action'), ['save_budget'], 'Action');
                $budgetData = BudgetRules::validateBudget([
                    'annee'=>InputValidator::post('annee'), 'mois'=>InputValidator::post('mois'),
                    'montant'=>InputValidator::post('montant'),
                    'seuil_alerte'=>BudgetRules::DEFAULT_ALERT, 'seuil_critique'=>BudgetRules::DEFAULT_CRITICAL,
                ]);
                $result = $model->saveForUser($budgetData, $userId);
                $_SESSION['user_budget_notice'] = ($result === 'created' ? 'Budget créé' : 'Budget modifié') . ' pour '
                    . BudgetRules::MONTHS[$budgetData['mois']] . ' ' . $budgetData['annee'] . '.';
                header('Location: ' . route($page) . '&annee=' . $budgetData['annee'] . '&mois=' . $budgetData['mois'], true, 303);
                exit;
            } catch (DomainException $error) { http_response_code(422); $context['error'] = $error->getMessage(); }
            catch (PDOException $error) {
                error_log('UserBudget: PDOException [' . $error->getCode() . ']');
                http_response_code(422); $context['error'] = 'Enregistrement impossible. Vérifiez votre budget puis réessayez.';
            }
        }

        $current = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        (new NotificationModel(database()))->syncBudgetStatus($userId,$year,$month);
        $previous = $current->modify('-1 month');
        $total = $model->monthTotalForUser($year, $month, $userId);
        $prevTotal = $model->monthTotalForUser((int)$previous->format('Y'), (int)$previous->format('n'), $userId);
        $overview = $model->overviewForUser($userId);
        $budget = $model->findForUser($year, $month, $userId);
        $status = BudgetRules::evaluate($total['total'], $budget['montant'] ?? null);
        $categories = $model->categoryBreakdownForUser($userId, $year, $month);
        $sum = array_sum(array_column($categories, 'total'));
        foreach ($categories as &$category) $category['percent'] = $sum > 0 ? round($category['total'] * 100 / $sum, 1) : 0.0;
        unset($category);
        $months = BudgetRules::MONTHS;
        $abbreviations = [1=>'janv.',2=>'févr.',3=>'mars',4=>'avr.',5=>'mai',6=>'juin',7=>'juil.',8=>'août',9=>'sept.',10=>'oct.',11=>'nov.',12=>'déc.'];
        $evolution = $model->evolutionForUser($year, $month, $userId);
        $chart = ['currency'=>'DT','selectedKey'=>$current->format('Y-m'),'scope'=>'mois',
            'evolution'=>array_map(static fn(array $p): array => [
                'key'=>$p['key'],'label'=>$abbreviations[$p['month']] . ' ' . substr((string)$p['year'],2),
                'full'=>$months[$p['month']] . ' ' . $p['year'],'total'=>$p['total'],'budget'=>$p['budget'],
            ], $evolution), 'categories'=>$categories];
        $context['data'] = [
            'year'=>$year,'month'=>$month,'monthLabel'=>$months[$month] . ' ' . $year,
            'prev'=>['annee'=>(int)$previous->format('Y'),'mois'=>(int)$previous->format('n')],
            'next'=>['annee'=>(int)$current->modify('+1 month')->format('Y'),'mois'=>(int)$current->modify('+1 month')->format('n')],
            'kpis'=>['total'=>(float)$overview['total'],'count'=>$overview['count'],'month_total'=>(float)$total['total'],
                'month_count'=>$total['count'],'average'=>$overview['active_months'] ? round((float)$overview['total']/$overview['active_months'],2) : 0,
                'active_months'=>$overview['active_months'],'top_category'=>$model->topCategoryForUser($userId)],
            'comparison'=>BudgetRules::compare($total['total'],$prevTotal['total']),
            'previousLabel'=>$months[(int)$previous->format('n')] . ' ' . $previous->format('Y'),
            'budget'=>$budget,'status'=>$status,'categories'=>$categories,'chart'=>$chart,
            'minYear'=>BudgetRules::MIN_YEAR,'maxYear'=>BudgetRules::MAX_YEAR,
        ];
        require __DIR__ . '/../Views/front/layout.php';
    }
}
