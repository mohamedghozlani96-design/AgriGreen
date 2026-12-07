<?php
declare(strict_types=1);

/** MySQL integration check. All temporary rows are rolled back at the end. */
require dirname(__DIR__) . '/app/bootstrap.php';
$db = database();
$userId = (int)$db->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
if (!$userId) throw new RuntimeException('Create at least one user before running this integration check.');

$period = null;
$find = $db->prepare('SELECT 1 FROM depense_budgets_utilisateurs WHERE user_id=? AND annee=? AND mois=?');
for ($year=2000; $year<=2100 && $period===null; $year++) {
    for ($month=1; $month<=12; $month++) {
        $find->execute([$userId,$year,$month]);
        if (!$find->fetchColumn()) { $period=[$year,$month]; break; }
    }
}
if ($period===null) throw new RuntimeException('No unused user budget period found.');
[$year,$month]=$period;
$day=sprintf('%04d-%02d-15',$year,$month);
$db->beginTransaction();
try {
    $budget=$db->prepare('INSERT INTO depense_budgets_utilisateurs(user_id,annee,mois,montant) VALUES(?,?,?,1000)');
    $budget->execute([$userId,$year,$month]);
    $categoryName='TEMP-NOTIFICATION-' . bin2hex(random_bytes(4));
    $expenseDescription='Temporary notification test ' . bin2hex(random_bytes(4));
    $db->prepare('INSERT INTO depense_categories(nom,description) VALUES(?,?)')->execute([$categoryName,'Temporary notification integration test']);
    $expenses=new TeamModuleModel($db);
    $values=['categorie'=>$categoryName,'description'=>$expenseDescription,'montant'=>'700.00','date_depense'=>$day];
    $expenses->save('depenses',$userId,'create',0,$values);
    $findExpense=$db->prepare('SELECT id FROM depenses WHERE user_id=? AND description=?');
    $findExpense->execute([$userId,$expenseDescription]); $expenseId=(int)$findExpense->fetchColumn();
    $model=new NotificationModel($db);
    $model->syncBudgetStatus($userId,$year,$month);
    $model->syncBudgetStatus($userId,$year,$month); // Refresh is idempotent.
    $counts=static function(string $type) use($db,$userId,$year,$month): int {
        $q=$db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND budget_year=? AND budget_month=? AND type=?');
        $q->execute([$userId,$year,$month,$type]); return (int)$q->fetchColumn();
    };
    if($counts('warning')!==1) throw new RuntimeException('70% warning should be created once.');
    $values['montant']='900.00'; $expenses->save('depenses',$userId,'update',$expenseId,$values);
    if($counts('critical')!==1) throw new RuntimeException('90% critical alert missing.');
    $values['montant']='1000.00'; $expenses->save('depenses',$userId,'update',$expenseId,$values);
    if($counts('exceeded')!==0) throw new RuntimeException('Exactly 100% must remain critical, not exceeded.');
    $values['montant']='1050.00'; $expenses->save('depenses',$userId,'update',$expenseId,$values);
    if($counts('exceeded')!==1) throw new RuntimeException('Over budget alert missing.');
    $values['montant']='600.00'; $expenses->save('depenses',$userId,'update',$expenseId,$values);
    $values['montant']='700.00'; $expenses->save('depenses',$userId,'update',$expenseId,$values);
    if($counts('warning')!==2) throw new RuntimeException('Crossing 70% again should create a new alert cycle.');
    $warningLookup=$db->prepare('SELECT id FROM notifications WHERE user_id=? AND budget_year=? AND budget_month=? AND type=? ORDER BY cycle LIMIT 1');
    $warningLookup->execute([$userId,$year,$month,'warning']); $warningId=(int)$warningLookup->fetchColumn();
    $otherId=(int)$db->query('SELECT id FROM users WHERE id <> ' . $userId . ' ORDER BY id LIMIT 1')->fetchColumn();
    if($otherId && $model->markRead($otherId,$warningId)) throw new RuntimeException('Another account marked this notification as read.');
    if(!$model->markRead($userId,$warningId)) throw new RuntimeException('Owner could not mark notification as read.');
    $model->markAllRead($userId);
    if($model->unreadCount($userId)!==0) throw new RuntimeException('Mark all as read did not clear unread count.');
    $expenses->save('depenses',$userId,'delete',$expenseId,[]);
    if($counts('warning')!==2 || $counts('critical')!==1 || $counts('exceeded')!==1)
        throw new RuntimeException('Deleting an expense created an unwanted threshold alert.');
    echo "OK: threshold alerts, refresh deduplication, recross cycle, ownership and read actions.\n";
} finally {
    if($db->inTransaction()) $db->rollBack();
}
