<?php
declare(strict_types=1);
/** Tests sans SGBD : validation réutilisée FO/BO, règles métier cumulées, vues MVC. */
require dirname(__DIR__) . '/app/bootstrap.php';
$ok = 0;
function insist(bool $condition, string $message): void {
    global $ok;
    if (!$condition) throw new RuntimeException('Échec : '.$message);
    $ok++;
}
function mustReject(callable $f, string $message): void {
    try { $f(); } catch (DomainException) { insist(true, $message); return; }
    throw new RuntimeException('Aucune erreur : '.$message);
}
$p = ParcelleInput::validate('parcelles', ['nom'=>'Verger', 'superficie'=>'5,25','localisation'=>'Sfax']);
insist($p['superficie']==='5.25', 'surface parcelle normalisée');
$c = ParcelleInput::validate('cultures', ['nom'=>'Blé', 'superficie'=>'2.25','parcelle_id'=>'9','plantation'=>'2026-10-20']);
insist($c['parcelle_id']===9, 'clé étrangère culture');
insist(ParcellePresentation::cropName('tomate', '') === 'Tomate', 'choix de culture du catalogue');
insist(ParcellePresentation::cropName('autre', '  Courgette  ') === 'Courgette', 'nom de culture personnalisé');
insist(ParcellePresentation::cropKey('Blé dur') === 'ble' && ParcellePresentation::cropKey('Blé dur', true) === null, 'illustration proposée sans modifier le nom existant');
mustReject(fn()=>ParcellePresentation::cropName('invalide', 'Tomate'), 'choix de culture hors catalogue');
mustReject(fn()=>ParcellePresentation::cropName('autre', ''), 'nom personnalisé obligatoire');
mustReject(fn()=>ParcelleInput::validate('parcelles',['nom'=>'', 'superficie'=>'2','localisation'=>'Sfax']), 'nom vide');
mustReject(fn()=>ParcelleInput::validate('cultures',['nom'=>'Blé','superficie'=>'-3','parcelle_id'=>'9','plantation'=>'2026-10-20']), 'surface négative');
mustReject(fn()=>ParcelleInput::validate('cultures',['nom'=>'Blé','superficie'=>'3','parcelle_id'=>'0','plantation'=>'2026-10-20']), 'clé étrangère 0');
mustReject(fn()=>ParcelleInput::validate('cultures',['nom'=>'Blé','superficie'=>'3','parcelle_id'=>'4','plantation'=>'2026-02-31']), 'date invalide');
mustReject(fn()=>ParcelleInput::validate('autre',[]), 'entité non autorisée');
insist(AreaRules::fits('5.00','2.00','3.00'), 'cumul égal superficie');
insist(!AreaRules::fits('5.00','3.00','3.00'), 'cumul supérieur rejeté');
insist(AreaRules::fits('5.00','0.00','5.00'), 'parcelle libre');
insist(!AreaRules::fits('5.00','0.00','0.00'), 'surface nulle refusée');
insist(!AreaRules::fits('5.00','4.50','0.51'), 'centi-hectares exacts');
insist(AreaRules::fits('5.00','4.50','0.50'), 'centi-hectares limite');
$context=['page'=>'admin-exploitations','title'=>'Test Suivi 2','error'=>'','notice'=>'','csrf'=>'token','data'=>[
  'owners'=>[['id'=>2,'username'=>'test_user','email'=>'example@example.com']],
  'parcelles'=>[['id'=>3,'proprietaire_id'=>2,'proprietaire'=>'test_user','email_proprietaire'=>'example@example.com','nom'=>'Verger','localisation'=>'Sfax','superficie'=>'5.00','archived_at'=>null,'nb_cultures'=>1,'surface_occupee'=>'2.00']],
  'cultures'=>[['id'=>4,'parcelle_id'=>3,'proprietaire_id'=>2,'parcelle'=>'Verger','proprietaire'=>'test_user','nom'=>'Blé','superficie'=>'2.00','plantation'=>'2026-01-10','archived_at'=>null,'parcelle_archivee'=>null]],
]];
ob_start(); require dirname(__DIR__) . '/app/Views/back/pages/exploitations.php'; $markup=ob_get_clean();
insist(str_contains($markup, 'name="table" value="parcelles"') && str_contains($markup, 'name="table" value="cultures"'), 'formulaires BO pour deux entités');
insist(str_contains($markup, 'data-used="2.00"'), 'données cumul pour JS');
insist(str_contains($markup, 'name="action" value="update"') && str_contains($markup, 'value="archive"') && str_contains($markup, 'value="restore"')===false, 'actions visibles sur les actifs');
insist(str_contains($markup, 'data-validation-kind="culture"'), 'contrôle JS culture');
insist(str_contains($markup, 'test_user') && str_contains($markup, 'Verger'), 'jointure et propriété en BO');
$context['data']['parcelles'][0]['archived_at']='2026-10-10 00:00:00';
$context['data']['cultures'][0]['archived_at']='2026-10-10 00:00:00';
ob_start();require dirname(__DIR__) . '/app/Views/back/pages/exploitations.php';$archived=ob_get_clean();
insist(str_contains($archived, 'value="restore"') && str_contains($archived, 'value="delete"'), 'restauration et suppression sur archives');
$source=file_get_contents(dirname(__DIR__).'/app/routes.php');
insist(str_contains($source,"'admin-exploitations'") && str_contains($source,"'admin-suivi-modules'"),'routes Back Office déclarées');
echo "OK : $ok contrôles Suivi 2, règles métiers, vues et routage.\n";
