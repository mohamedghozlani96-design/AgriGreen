<?php
declare(strict_types=1);

/**
 * Contrôleur Back Office dédié au module Irrigation (administrateur).
 * - CRUD complet sur les deux entités liées (`irrigation_plans` et `arrosages`) pour tous les agriculteurs.
 * - Mêmes règles métiers et validations que le Front Office (`IrrigationRules` + `IrrigationModel`).
 * - Fonctionnalités avancées : KPI globaux par double INNER JOIN + Filtres + Export CSV global (Excel).
 */
final class AdminIrrigationController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $model = new IrrigationModel(database());
        $_SESSION['admin_irrigation_csrf'] ??= bin2hex(random_bytes(32));

        $filters = IrrigationRules::parseFilters($_GET);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $export = $_GET['export'] ?? '';
            if ($export === 'xlsx') {
                $rows = $model->arrosages(null, $filters);
                $kpis = $model->kpis(null);
                IrrigationExcelExporter::sendXlsxResponse(
                    $rows,
                    $kpis,
                    true,
                    'admin-rapport-irrigation-' . date('Y-m-d') . '.xlsx',
                    $filters,
                    'Administration — Vue globale'
                );
            }
            if ($export === 'csv') {
                $rows = $model->arrosages(null, $filters);
                $filename = 'admin-historique-arrosages-' . date('Y-m-d') . '.csv';
                IrrigationModel::sendCsvResponse($rows, true, $filename);
            }
        }

        $context = [
            'page' => $page,
            'title' => $title,
            'error' => '',
            'notice' => $_SESSION['admin_irrigation_notice'] ?? '',
            'csrf' => $_SESSION['admin_irrigation_csrf'],
            'data' => [],
        ];
        unset($_SESSION['admin_irrigation_notice']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $receivedCsrf = $_POST['csrf'] ?? null;
            if (!is_string($receivedCsrf) || !hash_equals($context['csrf'], $receivedCsrf)) {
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
                    $model->createPlan($planData['parcelle_id'], $planData, null);
                    $_SESSION['admin_irrigation_notice'] = 'Plan d’irrigation créé.';
                } elseif ($action === 'update') {
                    $planData = IrrigationRules::validatePlan([
                        'parcelle_id' => InputValidator::post('parcelle_id'),
                        'nom' => InputValidator::post('nom'),
                        'methode' => InputValidator::post('methode'),
                        'frequence' => InputValidator::post('frequence'),
                        'statut' => InputValidator::post('statut'),
                    ]);
                    $model->updatePlan($id, $planData, null);
                    $_SESSION['admin_irrigation_notice'] = 'Plan d’irrigation mis à jour.';
                } elseif ($action === 'delete') {
                    $model->deletePlan($id, null);
                    $_SESSION['admin_irrigation_notice'] = 'Plan d’irrigation supprimé.';
                } elseif ($action === 'child_create') {
                    $arrosageData = IrrigationRules::validateArrosage([
                        'plan_id' => InputValidator::post('plan_id'),
                        'date_arrosage' => InputValidator::post('date_arrosage'),
                        'quantite_eau' => InputValidator::post('quantite_eau'),
                        'duree_minutes' => InputValidator::post('duree_minutes'),
                    ]);
                    $model->createArrosage($arrosageData, null);
                    $_SESSION['admin_irrigation_notice'] = 'Arrosage enregistré.';
                } elseif ($action === 'child_update') {
                    $arrosageData = IrrigationRules::validateArrosage([
                        'plan_id' => InputValidator::post('plan_id'),
                        'date_arrosage' => InputValidator::post('date_arrosage'),
                        'quantite_eau' => InputValidator::post('quantite_eau'),
                        'duree_minutes' => InputValidator::post('duree_minutes'),
                    ]);
                    $model->updateArrosage($id, $arrosageData, null);
                    $_SESSION['admin_irrigation_notice'] = 'Arrosage mis à jour.';
                } else {
                    $model->deleteArrosage($id, null);
                    $_SESSION['admin_irrigation_notice'] = 'Arrosage supprimé.';
                }

                redirectPage('admin-irrigation');
            } catch (DomainException $error) {
                http_response_code(422);
                $context['error'] = $error->getMessage();
            } catch (PDOException $error) {
                error_log('AdminIrrigationController: PDOException [' . $error->getCode() . ']');
                http_response_code(409);
                $context['error'] = 'Opération impossible : vérifiez les enregistrements liés ou la base de données.';
            }
        }

        $plans = $model->plans(null);
        $context['data'] = [
            'parcels' => $model->parcels(null),
            'plans' => $plans,
            'arrosages' => $model->arrosages(null, $filters),
            'kpis' => $model->kpis(null, $plans),
            'filters' => $filters,
        ];
        require __DIR__ . '/../Views/back/layout.php';
    }
}
