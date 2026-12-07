<?php
declare(strict_types=1);

/**
 * Contrôleur Front Office dédié au module Irrigation (agriculteur connecté).
 * - CRUD complet sur `irrigation_plans` et `arrosages` (liés par jointure).
 * - Règles métiers (IrrigationRules + IrrigationModel).
 * - Fonctionnalités avancées : Tableau de bord KPI avec double jointure + Filtres & Export CSV.
 */
final class IrrigationController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $ownerId = (int)$_SESSION['user_id'];
        $model = new IrrigationModel(database());
        $_SESSION['irrigation_csrf'] ??= bin2hex(random_bytes(32));

        $filters = IrrigationRules::parseFilters($_GET);

        // Export Excel (.xlsx) ou CSV des arrosages de l'agriculteur (filtrés).
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $export = $_GET['export'] ?? '';
            if ($export === 'xlsx') {
                $rows = $model->arrosages($ownerId, $filters);
                $kpis = $model->kpis($ownerId);
                IrrigationExcelExporter::sendXlsxResponse(
                    $rows,
                    $kpis,
                    false,
                    'rapport-irrigation-' . date('Y-m-d') . '.xlsx',
                    $filters,
                    'Espace Agriculteur'
                );
            }
            if ($export === 'csv') {
                $rows = $model->arrosages($ownerId, $filters);
                $filename = 'historique-arrosages-' . date('Y-m-d') . '.csv';
                IrrigationModel::sendCsvResponse($rows, false, $filename);
            }
        }

        $context = [
            'page' => $page,
            'title' => $title,
            'data' => [],
            'error' => '',
            'notice' => $_SESSION['irrigation_notice'] ?? '',
            'csrf' => $_SESSION['irrigation_csrf'],
        ];
        unset($_SESSION['irrigation_notice']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $sentToken = $_POST['csrf'] ?? null;
            if (!is_string($sentToken) || !hash_equals($context['csrf'], $sentToken)) {
                stopPage(403, 'Formulaire expiré.');
            }
            try {
                $action = InputValidator::choice(
                    InputValidator::post('action'),
                    ['create', 'update', 'delete', 'child_create', 'child_update', 'child_delete'],
                    'Action'
                );
                $needsId = in_array($action, ['update', 'delete', 'child_update', 'child_delete'], true);
                $id = $needsId ? InputValidator::integer(InputValidator::post('id'), 'Identifiant') : 0;

                if ($action === 'create') {
                    $planData = IrrigationRules::validatePlan([
                        'parcelle_id' => InputValidator::post('parcelle_id'),
                        'nom' => InputValidator::post('nom'),
                        'methode' => InputValidator::post('methode'),
                        'frequence' => InputValidator::post('frequence'),
                        'statut' => InputValidator::post('statut'),
                    ]);
                    $model->createPlan($planData['parcelle_id'], $planData, $ownerId);
                    $_SESSION['irrigation_notice'] = 'Plan d’irrigation enregistré.';
                } elseif ($action === 'update') {
                    $planData = IrrigationRules::validatePlan([
                        'parcelle_id' => InputValidator::post('parcelle_id'),
                        'nom' => InputValidator::post('nom'),
                        'methode' => InputValidator::post('methode'),
                        'frequence' => InputValidator::post('frequence'),
                        'statut' => InputValidator::post('statut'),
                    ]);
                    $model->updatePlan($id, $planData, $ownerId);
                    $_SESSION['irrigation_notice'] = 'Plan d’irrigation mis à jour.';
                } elseif ($action === 'delete') {
                    $model->deletePlan($id, $ownerId);
                    $_SESSION['irrigation_notice'] = 'Plan d’irrigation supprimé.';
                } elseif ($action === 'child_create') {
                    $arrosageData = IrrigationRules::validateArrosage([
                        'plan_id' => InputValidator::post('plan_id'),
                        'date_arrosage' => InputValidator::post('date_arrosage'),
                        'quantite_eau' => InputValidator::post('quantite_eau'),
                        'duree_minutes' => InputValidator::post('duree_minutes'),
                    ]);
                    $model->createArrosage($arrosageData, $ownerId);
                    $_SESSION['irrigation_notice'] = 'Arrosage enregistré.';
                } elseif ($action === 'child_update') {
                    $arrosageData = IrrigationRules::validateArrosage([
                        'plan_id' => InputValidator::post('plan_id'),
                        'date_arrosage' => InputValidator::post('date_arrosage'),
                        'quantite_eau' => InputValidator::post('quantite_eau'),
                        'duree_minutes' => InputValidator::post('duree_minutes'),
                    ]);
                    $model->updateArrosage($id, $arrosageData, $ownerId);
                    $_SESSION['irrigation_notice'] = 'Arrosage modifié.';
                } else {
                    $model->deleteArrosage($id, $ownerId);
                    $_SESSION['irrigation_notice'] = 'Arrosage supprimé.';
                }

                redirectPage($page);
            } catch (DomainException $ex) {
                http_response_code(422);
                $context['error'] = $ex->getMessage();
            } catch (PDOException $ex) {
                error_log('IrrigationController: PDOException [' . $ex->getCode() . ']');
                http_response_code(409);
                $context['error'] = 'Opération impossible : vérifiez les éléments liés ou la base de données.';
            }
        }

        $plans = $model->plans($ownerId);
        $context['data'] = [
            'plans' => $plans,
            'parcels' => $model->parcels($ownerId),
            'arrosages' => $model->arrosages($ownerId, $filters),
            'kpis' => $model->kpis($ownerId, $plans),
            'filters' => $filters,
        ];

        $file = 'irrigation-crud';
        require __DIR__ . '/../Views/front/layout.php';
    }
}
