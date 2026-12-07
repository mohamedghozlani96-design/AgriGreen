<?php
declare(strict_types=1);
/** Test rapide des vues sans dépendance à MySQL ; ne remplace pas les tests de CRUD. */
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__).'/app/bootstrap.php';
set_error_handler(static function(int $severity,string $message): never { throw new ErrorException($message,0,$severity); });
$_SESSION['user_id']=15;
$fixtures=[
 'depenses'=>['id'=>1,'categorie'=>'Carburant','description'=>'Gazole','montant'=>'30.25','date_depense'=>'2026-11-23'],
 'equipements'=>['id'=>2,'nom'=>'Tracteur','type'=>'Machine','etat'=>'Opérationnel','date_acquisition'=>'2026-01-01'],
 'irrigation'=>['id'=>3,'nom'=>'Plan A','parcelle_id'=>1,'methode'=>'Aspersion','frequence'=>3,'statut'=>'Actif'],
 'residus'=>['id'=>4,'user_id'=>15,'titre'=>'Paille','type'=>'Paille','quantite'=>'60.00','localisation'=>'Sfax','statut'=>'Publiée'],
];
foreach($fixtures as $module=>$record){
    $children=match($module){
        'irrigation'=>[['id'=>6,'plan_id'=>3,'parent_name'=>'Plan A','date_arrosage'=>'2026-11-23','quantite_eau'=>'2.50','duree_minutes'=>30]],
        'equipements'=>[['id'=>7,'equipement_id'=>2,'parent_name'=>'Tracteur','date_maintenance'=>'2026-11-23','description'=>'Vidange','cout'=>'120.00']],
        default=>[],
    };
    $context=['module'=>$module,'page'=>$module,'title'=>'Test','csrf'=>'token','notice'=>'','error'=>'',
        'data'=>['records'=>[$record],'parcels'=>[['id'=>1,'nom'=>'Champ']],
        'categories'=>[['id'=>1,'nom'=>'Carburant']],'children'=>$children,
        'public'=>[['id'=>8,'user_id'=>99,'titre'=>'Compost','type'=>'Compost','quantite'=>'20.00','localisation'=>'Sfax','auteur'=>'Autre']],
        'requests'=>[['id'=>9,'annonce_owner'=>15,'demandeur_id'=>99,'titre'=>'Paille','quantite'=>'2.00','statut'=>'En attente']]]];
    ob_start();require dirname(__DIR__).'/app/Views/front/pages/team-module.php';$html=ob_get_clean();
    if(!str_contains($html,'name="action" value="create"') || !str_contains($html,'name="action" value="update"')) throw new RuntimeException("Formulaires absents : $module");
    if($children && !str_contains($html,'name="action" value="child_update"')) throw new RuntimeException("Édition enfant absente : $module");
    echo "OK affichage $module\n";
}
$data=['articles'=>[['titre'=>'Conseil','categorie'=>'Sol','contenu'=>'Prendre soin du sol','auteur'=>'Admin']]];
ob_start();require dirname(__DIR__).'/app/Views/front/pages/conseils.php';ob_end_clean();
$context=['csrf'=>'token','error'=>'','notice'=>'','data'=>['article_records'=>[['id'=>1,'titre'=>'Conseil','categorie'=>'Sol','contenu'=>'Texte','statut'=>'Publié']]]];
ob_start();require dirname(__DIR__).'/app/Views/back/pages/articles.php';ob_end_clean();
$data=['annonce_records'=>[['id'=>1,'titre'=>'Paille','type'=>'Paille','localisation'=>'Sfax','auteur'=>'Alice','quantite'=>'1.00','statut'=>'Publiée']]];
ob_start();require dirname(__DIR__).'/app/Views/back/pages/annonces.php';ob_end_clean();
echo "OK vues conseils et administration\n";

$context=['csrf'=>'token','error'=>'','notice'=>'','data'=>[
    'year'=>2026,'month'=>12,'monthLabel'=>'Décembre 2026','prev'=>['annee'=>2026,'mois'=>11],
    'next'=>['annee'=>2027,'mois'=>1],'minYear'=>2000,'maxYear'=>2100,
    'kpis'=>['total'=>500.0,'count'=>2,'month_total'=>200.0,'month_count'=>1,'average'=>250.0,'active_months'=>2,
        'top_category'=>['label'=>'Carburant','total'=>'300.00']],
    'comparison'=>['trend'=>'up','percent'=>100.0,'current'=>200.0,'previous'=>100.0],
    'previousLabel'=>'Novembre 2026','budget'=>null,
    'status'=>['level'=>'none','label'=>'Aucun budget','message'=>'Aucun budget défini','budget'=>null,
        'spent'=>200.0,'remaining'=>0.0,'over'=>0.0,'percent'=>0.0],
    'categories'=>[['label'=>'Carburant','total'=>200.0,'percent'=>100.0]],
    'chart'=>['currency'=>'DT','selectedKey'=>'2026-12','evolution'=>[],'categories'=>[]],
]];
ob_start(); require dirname(__DIR__).'/app/Views/front/pages/budget-depenses.php'; $html=ob_get_clean();
if(!str_contains($html,'Mon budget &amp; mes dépenses') || !str_contains($html,'chart-evolution') || !str_contains($html,'budget-depenses'))
    throw new RuntimeException('Le tableau de bord personnel des dépenses ne s’affiche pas correctement.');
echo "OK affichage dashboard budget utilisateur\n";

$categoryEvolution=[];
for($i=0;$i<12;$i++) $categoryEvolution[]=['key'=>'2026-'.str_pad((string)($i+1),2,'0',STR_PAD_LEFT),'label'=>'mois','full'=>'Mois 2026','expense_count'=>$i===11?2:0,'total'=>$i===11?120.0:0.0];
$detail=['id'=>4,'nom'=>'Carburant','description'=>'Gazole','expense_count'=>2,'total_amount'=>120.0,'average_amount'=>60.0,
    'recent_expenses'=>[['date_depense'=>'2026-12-01','description'=>'Test','montant'=>'60.00']], 'evolution'=>$categoryEvolution];
$data=['category_stats'=>['total_categories'=>2,'used_categories'=>1,'unused_categories'=>1,'expense_count'=>2,'expense_total'=>120.0,
        'most_used'=>['nom'=>'Carburant','expense_count'=>2],'highest_total'=>['nom'=>'Carburant','total_amount'=>120.0]],
    'category_filter'=>['q'=>'','usage'=>'all'],'category_detail'=>$detail,
    'category_chart'=>[['label'=>'Carburant','total'=>120.0,'count'=>2]],
    'usage_chart'=>[['label'=>'Utilisées','total'=>1],['label'=>'Inutilisées','total'=>1]],
    'category_records'=>[['id'=>4,'nom'=>'Carburant','description'=>'Gazole','expense_count'=>2,'total_amount'=>120.0,'average_amount'=>60.0,
        'share_percent'=>100.0,'last_used'=>'2026-12-01','usage_status'=>'rare']]];
$context=['error'=>'','notice'=>'','csrf'=>'token','data'=>$data];
ob_start(); require dirname(__DIR__).'/app/Views/back/pages/categories.php'; $html=ob_get_clean();
if(!str_contains($html,'Gestion intelligente des catégories') || !str_contains($html,'category-detail-evolution') || !str_contains($html,'Dernière utilisation'))
    throw new RuntimeException('Le dashboard administrateur des catégories ne s’affiche pas correctement.');
echo "OK affichage dashboard administrateur des catégories\n";
