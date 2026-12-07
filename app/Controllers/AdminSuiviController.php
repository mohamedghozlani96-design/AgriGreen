<?php
declare(strict_types=1);
/** BO : tableaux de suivi des CRUD FO, sans élargir les permissions des agriculteurs. */
final class AdminSuiviController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $db = database();
        $irrigation = new IrrigationModel($db);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $export = $_GET['export'] ?? '';
            if ($export === 'irrigation-xlsx') {
                $rows = $irrigation->arrosages(null);
                $kpis = $irrigation->kpis(null);
                IrrigationExcelExporter::sendXlsxResponse(
                    $rows,
                    $kpis,
                    true,
                    'suivi-irrigation-rapport-' . date('Y-m-d') . '.xlsx',
                    [],
                    'Administration — Suivi global'
                );
            }
            if ($export === 'irrigation-csv') {
                $rows = $irrigation->arrosages(null);
                IrrigationModel::sendCsvResponse($rows, true, 'suivi-irrigation-arrosages-' . date('Y-m-d') . '.csv');
            }
        }
        $context = [
            'page' => $page,
            'title' => $title,
            'data' => [
                'modules' => (new AdminSuiviModel($db))->all(),
                'irrigation_kpis' => $irrigation->kpis(null),
            ],
        ];
        require __DIR__ . '/../Views/back/layout.php';
    }
}
