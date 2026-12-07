<?php
declare(strict_types=1);

/** MySQL integration test for admin category analytics. All fixtures are rolled back. */
require dirname(__DIR__) . '/app/bootstrap.php';
$db=database(); $userId=(int)$db->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
if(!$userId) throw new RuntimeException('Create a user before running this integration test.');
$suffix=bin2hex(random_bytes(5));
$usedName='TEST-CAT-' . $suffix; $unusedName='TEST-UNUSED-' . $suffix;
$db->beginTransaction();
try {
    $model=new AdminModuleModel($db);
    $model->saveCategory('create',0,$usedName,'Analytics test category');
    $model->saveCategory('create',0,$unusedName,'Unused test category');
    $find=$db->prepare('SELECT id FROM depense_categories WHERE nom=?');
    $find->execute([$usedName]); $usedId=(int)$find->fetchColumn();
    $find->execute([$unusedName]); $unusedId=(int)$find->fetchColumn();
    $previous=(new DateTimeImmutable('first day of this month'))->modify('-1 month')->format('Y-m-12');
    $current=(new DateTimeImmutable('today'))->format('Y-m-d');
    $expense=$db->prepare('INSERT INTO depenses(user_id,categorie,categorie_id,description,montant,date_depense) VALUES(?,?,?,?,?,?)');
    $expense->execute([$userId,$usedName,$usedId,'Category test recent',120.00,$current]);
    $expense->execute([$userId,$usedName,$usedId,'Category test previous',80.00,$previous]);

    try { $model->saveCategory('create',0,'  ' . strtolower($usedName) . '  ','Duplicate'); throw new RuntimeException('Case/space duplicate was accepted.'); }
    catch(DomainException $expected) {}
    $model->saveCategory('update',$usedId,$usedName,'Updated test description'); // Same row may keep its name.

    $detail=$model->categoryDetails($usedId);
    if(!$detail || $detail['expense_count']!==2 || abs($detail['total_amount']-200.0)>0.001 || abs($detail['average_amount']-100.0)>0.001)
        throw new RuntimeException('Category detail totals are incorrect.');
    if(count($detail['recent_expenses'])!==2 || isset($detail['recent_expenses'][0]['user_id']) || $detail['recent_expenses'][0]['date_depense']!==$current)
        throw new RuntimeException('Recent expense details are missing or expose user identity.');
    if(count(array_filter($detail['evolution'],static fn(array $m):bool=>$m['expense_count']>0))!==2)
        throw new RuntimeException('Monthly usage evolution is incorrect.');

    $analytics=$model->categoryAnalytics($suffix,'all');
    $testRows=array_values(array_filter($analytics['rows'],static fn(array $r):bool=>str_contains($r['nom'],$suffix)));
    if(count($testRows)!==2) throw new RuntimeException('Category search did not return both fixtures.');
    if($analytics['stats']['total_categories']!==$analytics['stats']['used_categories']+$analytics['stats']['unused_categories'])
        throw new RuntimeException('Used and unused category counts do not add up.');
    $expectedShare=round(200.0*100/$analytics['stats']['expense_total'],1);
    if(abs($testRows[0]['share_percent']-$expectedShare)>0.11) throw new RuntimeException('Category percentage share is incorrect.');
    $usedRows=$model->categoryAnalytics($suffix,'used')['rows'];
    $rareRows=$model->categoryAnalytics($suffix,'rare')['rows'];
    $unusedRows=$model->categoryAnalytics($suffix,'unused')['rows'];
    if(count($usedRows)!==1 || $usedRows[0]['usage_status']!=='rare' || count($rareRows)!==1 || count($unusedRows)!==1 || $unusedRows[0]['usage_status']!=='unused')
        throw new RuntimeException('Category usage filters/status are incorrect.');

    try { $model->saveCategory('delete',$usedId,'',''); throw new RuntimeException('Category with linked expenses was deleted.'); }
    catch(DomainException $expected) { if(!str_contains($expected->getMessage(),'2 dépense')) throw $expected; }
    $model->saveCategory('delete',$unusedId,'','');
    echo "OK: category analytics, detail, search/filter, duplicate and safe-delete rules.\n";
} finally { if($db->inTransaction()) $db->rollBack(); }
