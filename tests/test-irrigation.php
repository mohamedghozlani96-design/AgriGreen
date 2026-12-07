<?php
declare(strict_types=1);
/**
 * Suite de tests dédiée au module Irrigation :
 * - Validation PHP & règles métiers (IrrigationRules)
 * - Calcul de suivi/retard, filtres, sécurité CSV (UTF-8 BOM, fputcsv, neutralisation formules)
 * - Tests PDO réels en mémoire (CRUD 2 entités liées, double INNER JOIN, KPI, règles métiers) si pdo_sqlite est disponible
 * - Rendu des vues Front Office (irrigation-crud.php) et Back Office (back/pages/irrigation.php & suivi-modules.php)
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

$passed = 0;
function check(bool $condition, string $label): void
{
    global $passed;
    if (!$condition) {
        throw new RuntimeException('Échec : ' . $label);
    }
    $passed++;
}
function checkRejects(callable $fn, string $label): void
{
    try {
        $fn();
    } catch (DomainException) {
        check(true, $label);
        return;
    }
    throw new RuntimeException('Aucune DomainException : ' . $label);
}

// 1. Validation Plan d'irrigation
$plan = IrrigationRules::validatePlan([
    'parcelle_id' => '4',
    'nom' => '  Plan Oliveraie  ',
    'methode' => 'Goutte-à-goutte',
    'frequence' => '3',
    'statut' => 'Actif',
]);
check($plan['parcelle_id'] === 4 && $plan['nom'] === 'Plan Oliveraie' && $plan['frequence'] === 3, 'plan valide');
checkRejects(fn() => IrrigationRules::validatePlan(['parcelle_id' => '0', 'nom' => 'A', 'methode' => 'Aspersion', 'frequence' => '3', 'statut' => 'Actif']), 'parcelle_id 0 refusé');
checkRejects(fn() => IrrigationRules::validatePlan(['parcelle_id' => '1', 'nom' => 'A', 'methode' => 'Inconnue', 'frequence' => '3', 'statut' => 'Actif']), 'méthode invalide');
checkRejects(fn() => IrrigationRules::validatePlan(['parcelle_id' => '1', 'nom' => 'A', 'methode' => 'Aspersion', 'frequence' => '400', 'statut' => 'Actif']), 'fréquence > 365 refusée');
checkRejects(fn() => IrrigationRules::validatePlan(['parcelle_id' => '1', 'nom' => 'A', 'methode' => 'Aspersion', 'frequence' => '3', 'statut' => 'Supprimé']), 'statut invalide');

// 2. Validation Arrosage & règles métiers
$arr = IrrigationRules::validateArrosage([
    'plan_id' => '2',
    'date_arrosage' => '2026-11-20',
    'quantite_eau' => '18,50',
    'duree_minutes' => '45',
], '2026-12-01');
check($arr['quantite_eau'] === '18.50' && $arr['duree_minutes'] === 45, 'arrosage valide');
checkRejects(fn() => IrrigationRules::validateArrosage([
    'plan_id' => '2', 'date_arrosage' => '2026-12-05', 'quantite_eau' => '10', 'duree_minutes' => '20',
], '2026-12-01'), 'date future refusée');
$arrHighFlow = IrrigationRules::validateArrosage([
    'plan_id' => '2', 'date_arrosage' => '2026-11-20', 'quantite_eau' => '600', 'duree_minutes' => '5',
], '2026-12-01');
check($arrHighFlow['quantite_eau'] === '600' && $arrHighFlow['duree_minutes'] === 5, 'quantité élevée acceptée sans restriction de débit');
checkRejects(fn() => IrrigationRules::validateArrosage([
    'plan_id' => '2', 'date_arrosage' => '2026-11-20', 'quantite_eau' => '0', 'duree_minutes' => '10',
], '2026-12-01'), 'quantité 0 refusée');

// 3. Calcul statut de suivi / retard
$sOverdue = IrrigationRules::scheduleStatus('2026-11-20', 3, 'Actif', '2026-11-26');
check($sOverdue['code'] === 'overdue' && $sOverdue['overdue_days'] === 3, 'plan en retard détecté');
$sDue = IrrigationRules::scheduleStatus('2026-11-23', 3, 'Actif', '2026-11-26');
check($sDue['code'] === 'due', 'plan à arroser aujourd’hui');
$sOk = IrrigationRules::scheduleStatus('2026-11-25', 3, 'Actif', '2026-11-26');
check($sOk['code'] === 'ok' && $sOk['next_date'] === '2026-11-28', 'plan à jour');
$sInactive = IrrigationRules::scheduleStatus('2026-11-20', 3, 'Inactif', '2026-11-26');
check($sInactive['code'] === 'inactive', 'plan inactif');

// 4. Filtres GET (inversion automatique date_debut > date_fin)
$parsed = IrrigationRules::parseFilters(['parcelle_id' => '3', 'date_debut' => '2026-12-10', 'date_fin' => '2026-11-01']);
check($parsed['parcelle_id'] === 3 && $parsed['date_debut'] === '2026-11-01' && $parsed['date_fin'] === '2026-12-10', 'filtres normalisés');

// 5. Export CSV (UTF-8 BOM + séparateur `;` + neutralisation formules)
$csv = IrrigationModel::buildCsv([[
    'id' => 7,
    'date_arrosage' => '2026-11-20',
    'proprietaire' => 'alice',
    'plan_nom' => '=SUM(A1:A2)',
    'parcelle_nom' => 'Oliveraie Nord',
    'methode' => 'Goutte-à-goutte',
    'quantite_eau' => '15.50',
    'duree_minutes' => 30,
]], true);
check(str_starts_with($csv, "\xEF\xBB\xBF"), 'BOM UTF-8 présent pour Excel');
check(str_contains($csv, "Agriculteur;") && str_contains($csv, "'=SUM(A1:A2)") && str_contains($csv, 'Oliveraie Nord'), 'CSV complet et sécurisé');

// 6. Test PDO réel en mémoire (CRUD + double INNER JOIN + KPI + règles métiers) si pdo_sqlite est actif
if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT, email TEXT, role TEXT)');
    $pdo->exec('CREATE TABLE parcelles (id INTEGER PRIMARY KEY AUTOINCREMENT, proprietaire_id INTEGER, nom TEXT, localisation TEXT, superficie REAL, archived_at TEXT NULL)');
    $pdo->exec('CREATE TABLE irrigation_plans (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, parcelle_id INTEGER, nom TEXT, methode TEXT, frequence INTEGER, statut TEXT)');
    $pdo->exec('CREATE TABLE arrosages (id INTEGER PRIMARY KEY AUTOINCREMENT, plan_id INTEGER, date_arrosage TEXT, quantite_eau REAL, duree_minutes INTEGER)');
    $pdo->exec("INSERT INTO users (username, email, role) VALUES ('alice', 'alice@example.com', 'agriculteur'), ('bob', 'bob@example.com', 'agriculteur')");
    $pdo->exec("INSERT INTO parcelles (proprietaire_id, nom, localisation, superficie, archived_at) VALUES (1, 'Oliveraie Nord', 'Sfax', 4.5, NULL), (1, 'Verger Sud', 'Sousse', 2.0, NULL), (2, 'Champ Bob', 'Bizerte', 3.0, NULL)");

    $model = new IrrigationModel($pdo);
    $plan1 = $model->createPlan(1, ['nom' => 'Plan Nord', 'methode' => 'Goutte-à-goutte', 'frequence' => 3, 'statut' => 'Actif'], 1);
    $plan2 = $model->createPlan(2, ['nom' => 'Plan Sud', 'methode' => 'Aspersion', 'frequence' => 5, 'statut' => 'Inactif'], 1);

    // Règle métier : impossible de créer un plan sur une parcelle d'un autre agriculteur
    checkRejects(fn() => $model->createPlan(3, ['nom' => 'Vol', 'methode' => 'Surface', 'frequence' => 2, 'statut' => 'Actif'], 1), 'parcelle autre utilisateur refusée');

    // Règle métier : impossible d'enregistrer un arrosage sur un plan inactif
    checkRejects(fn() => $model->createArrosage(['plan_id' => $plan2, 'date_arrosage' => '2026-11-20', 'quantite_eau' => '10.00', 'duree_minutes' => 30], 1), 'arrosage sur plan inactif refusé');

    $arr1 = $model->createArrosage(['plan_id' => $plan1, 'date_arrosage' => '2026-11-20', 'quantite_eau' => '25.50', 'duree_minutes' => 50], 1);
    $arr2 = $model->createArrosage(['plan_id' => $plan1, 'date_arrosage' => '2026-11-24', 'quantite_eau' => '14.50', 'duree_minutes' => 30], 1);

    // KPI & statistiques avancées
    $kpis = $model->kpis(1);
    check(abs($kpis['total_water'] - 40.0) < 0.001, 'KPI SUM(quantite_eau) exact');
    check($kpis['total_arrosages'] === 2, 'KPI COUNT(*) exact');
    check($kpis['total_duration'] === 80, 'durée totale cumulée exacte');
    check(abs($kpis['avg_water_per_arrosage'] - 20.0) < 0.001, 'volume moyen par arrosage exact');
    check(abs($kpis['avg_flow'] - 0.5) < 0.001, 'débit moyen global exact');
    check($kpis['top_parcel'] !== null && $kpis['top_parcel']['nom'] === 'Oliveraie Nord', 'KPI parcelle la plus irriguée exact');
    check(count($kpis['by_method']) === 1 && $kpis['by_method'][0]['methode'] === 'Goutte-à-goutte', 'statistiques par méthode');
    check(count($kpis['monthly']) === 6, 'série mensuelle 6 mois générée');

    // Filtre par période
    $filtered = $model->arrosages(1, ['date_debut' => '2026-11-22', 'date_fin' => '2026-11-30']);
    check(count($filtered) === 1 && (int)$filtered[0]['id'] === $arr2, 'filtre période sur arrosages');

    // Règle métier : suppression plan refusée tant qu'il a des arrosages
    checkRejects(fn() => $model->deletePlan($plan1, 1), 'suppression plan avec arrosages refusée');

    // Update & Delete arrosages puis Delete plan
    $model->updateArrosage($arr1, ['plan_id' => $plan1, 'date_arrosage' => '2026-11-21', 'quantite_eau' => '20.00', 'duree_minutes' => 40], 1);
    check(abs($model->totalWaterVolume(1) - 34.5) < 0.001, 'mise à jour arrosage reflétée dans KPI');
    $model->deleteArrosage($arr1, 1);
    $model->deleteArrosage($arr2, 1);
    $model->deletePlan($plan1, 1);
    check(count($model->plans(1)) === 1, 'suppression plan après suppression des arrosages');
}

// 7. Rendu des vues FO et BO
$samplePlan = [
    'id' => 1, 'user_id' => 2, 'parcelle_id' => 3, 'nom' => 'Plan Nord', 'methode' => 'Goutte-à-goutte',
    'frequence' => 3, 'statut' => 'Actif', 'parcelle_nom' => 'Oliveraie Nord', 'parcelle_localisation' => 'Sfax',
    'proprietaire' => 'alice', 'nb_arrosages' => 2, 'total_eau' => 40.0, 'dernier_arrosage' => '2026-11-20',
    'suivi' => IrrigationRules::scheduleStatus('2026-11-20', 3, 'Actif', '2026-11-26'),
];
$sampleArr = [
    'id' => 10, 'plan_id' => 1, 'date_arrosage' => '2026-11-20', 'quantite_eau' => '25.50', 'duree_minutes' => 50,
    'plan_nom' => 'Plan Nord', 'methode' => 'Goutte-à-goutte', 'plan_statut' => 'Actif', 'parcelle_id' => 3,
    'user_id' => 2, 'parcelle_nom' => 'Oliveraie Nord', 'proprietaire' => 'alice',
];
$sampleKpis = [
    'total_plans' => 1, 'active_plans' => 1, 'inactive_plans' => 0, 'overdue_plans' => 1, 'due_plans' => 0, 'ok_plans' => 0,
    'total_water' => 40.0, 'total_arrosages' => 2, 'total_duration' => 80, 'avg_duration' => 40.0,
    'avg_water_per_arrosage' => 20.0, 'avg_flow' => 0.5,
    'top_parcel' => ['id' => 3, 'nom' => 'Oliveraie Nord', 'total_eau' => 40.0, 'nb_arrosages' => 2],
    'by_parcel' => [['id' => 3, 'nom' => 'Oliveraie Nord', 'total_eau' => 40.0, 'nb_arrosages' => 2, 'share_pct' => 100.0]],
    'by_method' => [['methode' => 'Goutte-à-goutte', 'total_eau' => 40.0, 'nb_arrosages' => 2, 'avg_duree' => 40.0, 'share_pct' => 100.0]],
    'monthly' => [
        ['ym' => '2026-07', 'label' => 'Juil 26', 'nb_arrosages' => 0, 'total_eau' => 0.0, 'total_duree' => 0],
        ['ym' => '2026-08', 'label' => 'Août 26', 'nb_arrosages' => 0, 'total_eau' => 0.0, 'total_duree' => 0],
        ['ym' => '2026-09', 'label' => 'Sept 26', 'nb_arrosages' => 0, 'total_eau' => 0.0, 'total_duree' => 0],
        ['ym' => '2026-10', 'label' => 'Oct 26', 'nb_arrosages' => 0, 'total_eau' => 0.0, 'total_duree' => 0],
        ['ym' => '2026-11', 'label' => 'Nov 26', 'nb_arrosages' => 2, 'total_eau' => 40.0, 'total_duree' => 80],
        ['ym' => '2026-12', 'label' => 'Déc 26', 'nb_arrosages' => 0, 'total_eau' => 0.0, 'total_duree' => 0],
    ],
];

// 7. Export Excel (.xlsx) natif multi-onglets
$xlsx = IrrigationExcelExporter::buildXlsx([$sampleArr], $sampleKpis, true, [], 'Administration');
check(str_starts_with($xlsx, "PK\x03\x04") && strlen($xlsx) > 1500, 'archive XLSX valide générée');
check(str_contains($xlsx, 'xl/worksheets/sheet1.xml') && str_contains($xlsx, 'xl/worksheets/sheet2.xml') && str_contains($xlsx, 'xl/styles.xml'), 'classeur XLSX multi-onglets et stylé');

// 8. Rendu des vues FO et BO (avec statistiques et sans texte technique visible)
$context = [
    'page' => 'irrigation', 'title' => 'Irrigation', 'csrf' => 'tok', 'error' => '', 'notice' => '',
    'data' => [
        'plans' => [$samplePlan],
        'parcels' => [['id' => 3, 'nom' => 'Oliveraie Nord', 'localisation' => 'Sfax', 'proprietaire_id' => 2, 'proprietaire' => 'alice']],
        'arrosages' => [$sampleArr],
        'kpis' => $sampleKpis,
        'filters' => ['parcelle_id' => null, 'plan_id' => null, 'date_debut' => null, 'date_fin' => null],
    ],
];
ob_start();
require dirname(__DIR__) . '/app/Views/front/pages/irrigation-crud.php';
$foHtml = ob_get_clean();
check(str_contains($foHtml, 'id="statistiques-irrigation"') && str_contains($foHtml, 'export=xlsx') && str_contains($foHtml, 'Répartition par méthode'), 'vue Front Office Irrigation + statistiques + Excel');
check(!str_contains($foHtml, 'Règles métiers appliquées') && !str_contains($foHtml, 'Agrégation PDO par double jointure'), 'aucun texte technique visible en FO');

$context['page'] = 'admin-irrigation';
ob_start();
require dirname(__DIR__) . '/app/Views/back/pages/irrigation.php';
$boHtml = ob_get_clean();
check(str_contains($boHtml, 'id="statistiques-irrigation"') && str_contains($boHtml, 'export=xlsx') && str_contains($boHtml, 'Oliveraie Nord'), 'vue Back Office Irrigation + statistiques + Excel');
check(!str_contains($boHtml, 'Règles métiers appliquées') && !str_contains($boHtml, 'Agrégation PDO') && !str_contains($boHtml, 'Double jointure'), 'aucun texte technique visible en BO');

$routesSource = file_get_contents(dirname(__DIR__) . '/app/routes.php');
check(is_string($routesSource) && str_contains($routesSource, "'admin-irrigation'"), 'route admin-irrigation déclarée');

echo "OK : $passed contrôles Irrigation (validation, règles métiers, KPI, CSV, FO & BO).\n";
